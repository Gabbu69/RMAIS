<?php

namespace Tests\Feature;

use App\Models\FarmerDecision;
use App\Models\FarmerSaleOutcome;
use App\Models\MarketSource;
use App\Models\PriceRecord;
use App\Models\RiceVariety;
use App\Models\Role;
use App\Models\User;
use App\Services\FarmerDecisionService;
use App\Services\MarketIntelligenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FarmerDecisionJournalTest extends TestCase
{
    use RefreshDatabase;

    private Role $farmerRole;

    private RiceVariety $variety;

    /** @var array<int, MarketSource> */
    private array $sources;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-07-22 09:00:00');
        $this->farmerRole = Role::create(['slug' => 'farmer', 'name' => 'Farmer']);
        $this->variety = $this->variety('Dry Palay');
        $this->sources = [
            $this->source('North Mill'),
            $this->source('Town Buyer'),
        ];

        foreach ($this->sources as $source) {
            $this->price($this->variety, $source, 20, now()->subDays(3));
            $this->price($this->variety, $source, 22, now());
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_farmer_can_save_a_reproducible_server_calculated_snapshot(): void
    {
        $farmer = User::factory()->create(['role_id' => $this->farmerRole->id]);

        $payload = $this->decisionPayload($farmer, $this->variety, $this->sources[0], 1000, 500, 250);
        $this->actingAs($farmer)->post(route('farmer.decisions.store'), array_merge($payload, [
            'research_consent' => '1',
            'price_per_kg' => 999,
            'estimated_net_income' => 1,
        ]))->assertRedirect(route('farmer.outcomes.index'));

        $decision = FarmerDecision::firstOrFail();

        $this->assertSame($farmer->id, $decision->user_id);
        $this->assertSame('22.00', $decision->price_per_kg);
        $this->assertSame('21250.00', $decision->estimated_net_income);
        $this->assertSame('Wait and Monitor', $decision->advice_action);
        $this->assertSame('wait_and_monitor', $decision->advice_code);
        $this->assertSame('Medium', $decision->advice_confidence);
        $this->assertSame('buyer-net-v1+market-intelligence-v1', $decision->algorithm_version);
        $this->assertSame($payload['calculation_version'], $decision->calculation_version);
        $this->assertSame('real', $decision->data_scope);
        $this->assertTrue($decision->research_consent);
        $this->assertSame(FarmerDecision::RESEARCH_CONSENT_VERSION, $decision->research_consent_version);
        $this->assertNotNull($decision->research_consented_at);
        $this->assertSame('North Mill', $decision->evidence_snapshot['chosen_offer']['source_name']);
        $this->assertSame(22.0, (float) $decision->evidence_snapshot['chosen_offer']['price_per_kg']);
        $this->assertSame('2026-07-22', $decision->evidence_snapshot['chosen_offer']['recorded_on']);
        $this->assertIsInt($decision->evidence_snapshot['chosen_offer']['price_record_id']);
        $this->assertSame('approved', $decision->evidence_snapshot['chosen_offer']['verification_status']);
        $this->assertCount(4, $decision->evidence_snapshot['market_summary']['evidence_records']);
        $this->assertCount(2, $decision->evidence_snapshot['market_summary']['daily_averages']);
        $this->assertSame('2026-07-19', $decision->evidence_snapshot['market_summary']['comparison_start']);
        $this->assertSame('Wait and Monitor', $decision->evidence_snapshot['advice']['action']);
        $this->assertSame('wait_and_monitor', $decision->evidence_snapshot['advice']['action_code']);

        $this->get(route('farmer.outcomes.index'))
            ->assertOk()
            ->assertSee('Saved selling decisions')
            ->assertSee('North Mill')
            ->assertSee('21,250.00');
    }

    public function test_demo_buyer_snapshot_cannot_mix_in_real_market_advice(): void
    {
        $farmer = User::factory()->create(['role_id' => $this->farmerRole->id]);
        $variety = $this->variety('Scope Palay');
        $demoBuyers = [
            $this->source('Demo Mill', demo: true),
            $this->source('Demo Buyer', demo: true),
        ];
        $realBulletin = $this->source('Real Bulletin', type: 'government');

        foreach ($demoBuyers as $buyer) {
            $this->price($variety, $buyer, 20, now()->subDays(3));
            $this->price($variety, $buyer, 22, now());
        }
        $this->price($variety, $realBulletin, 30, now()->subDays(3));
        $this->price($variety, $realBulletin, 31, now());

        $this->assertSame('real', app(MarketIntelligenceService::class)->summaryFor($variety)['data_scope']);

        $this->actingAs($farmer)->post(
            route('farmer.decisions.store'),
            $this->decisionPayload($farmer, $variety, $demoBuyers[0], 1000, 0, 0) + ['research_consent' => '1'],
        )->assertRedirect(route('farmer.outcomes.index'));

        $decision = FarmerDecision::firstOrFail();
        $this->assertSame('demo', $decision->data_scope);
        $this->assertSame('demo', $decision->evidence_snapshot['advice']['data_scope']);
        $this->assertSame('demo', $decision->evidence_snapshot['market_summary']['data_scope']);
        $this->assertFalse($decision->research_consent);
        $this->assertNull($decision->research_consented_at);
        $this->assertNotContains(
            $realBulletin->id,
            collect($decision->evidence_snapshot['market_summary']['evidence_records'])->pluck('source_id')->all(),
        );
    }

    public function test_changed_market_evidence_requires_recalculation_before_saving(): void
    {
        $farmer = User::factory()->create(['role_id' => $this->farmerRole->id]);
        $payload = $this->decisionPayload($farmer, $this->variety, $this->sources[0], 1000, 500, 250);

        PriceRecord::findOrFail($payload['price_record_id'])->update(['price_per_kg' => 23]);

        $this->actingAs($farmer)
            ->post(route('farmer.decisions.store'), $payload)
            ->assertSessionHasErrors('calculation_version');
        $this->assertDatabaseCount('farmer_decisions', 0);
    }

    public function test_full_evidence_is_loaded_only_for_decision_snapshots(): void
    {
        $intelligence = app(MarketIntelligenceService::class);

        $publicSummary = $intelligence->summaryFor($this->variety);
        $decisionSummary = $intelligence->summaryFor($this->variety, 'real', true);

        $this->assertArrayNotHasKey('daily_averages', $publicSummary);
        $this->assertArrayNotHasKey('evidence_records', $publicSummary);
        $this->assertCount(2, $decisionSummary['daily_averages']);
        $this->assertCount(4, $decisionSummary['evidence_records']);
    }

    public function test_calculation_version_binds_the_displayed_inputs_and_time_sensitive_guidance(): void
    {
        $farmer = User::factory()->create(['role_id' => $this->farmerRole->id]);
        $payload = $this->decisionPayload($farmer, $this->variety, $this->sources[0], 1000, 500, 250);

        $this->actingAs($farmer)
            ->post(route('farmer.decisions.store'), array_merge($payload, ['weight_kg' => 1001]))
            ->assertSessionHasErrors('calculation_version');

        Carbon::setTestNow(now()->addDay());
        $this->post(route('farmer.decisions.store'), $payload)
            ->assertSessionHasErrors('calculation_version');

        $this->assertDatabaseCount('farmer_decisions', 0);
    }

    public function test_partial_outcomes_preserve_advice_and_compare_aggregated_net_per_kg(): void
    {
        $farmer = User::factory()->create(['role_id' => $this->farmerRole->id]);
        $decision = $this->saveDecision($farmer);

        PriceRecord::query()
            ->whereDate('recorded_on', now()->toDateString())
            ->update(['price_per_kg' => 15]);
        $currentAdvice = app(MarketIntelligenceService::class)
            ->adviceFor(app(MarketIntelligenceService::class)->summaryFor($this->variety));
        $this->assertSame('Consider Selling Soon', $currentAdvice['action']);

        $this->actingAs($farmer)->post(route('farmer.outcomes.store'), [
            'farmer_decision_id' => $decision->id,
            'rice_variety_id' => $this->variety->id,
            'market_source_id' => $this->sources[1]->id,
            'sold_on' => now()->toDateString(),
            'weight_kg' => 400,
            'price_per_kg' => 18,
            'transport_cost' => 200,
            'other_deductions' => 100,
            'followed_advice' => '0',
            'decision_preceded_sale' => '1',
        ])->assertRedirect(route('farmer.outcomes.index'));

        $this->actingAs($farmer)->post(route('farmer.outcomes.store'), [
            'farmer_decision_id' => $decision->id,
            'rice_variety_id' => $this->variety->id,
            'market_source_id' => $this->sources[0]->id,
            'sold_on' => now()->toDateString(),
            'weight_kg' => 600,
            'price_per_kg' => 19,
            'transport_cost' => 300,
            'other_deductions' => 150,
            'followed_advice' => '1',
            'decision_preceded_sale' => '1',
        ])->assertRedirect(route('farmer.outcomes.index'));

        $this->assertDatabaseCount('farmer_sale_outcomes', 2);
        $this->assertSame(1000.0, (float) $decision->saleOutcomes()->sum('weight_kg'));
        $this->assertSame(17850.0, (float) $decision->saleOutcomes()->sum('net_income'));
        $this->assertTrue($decision->saleOutcomes()->get()->every(
            fn ($outcome) => $outcome->advice_action === 'Wait and Monitor'
                && $outcome->decision_was_saved_before_sale,
        ));
        $this->assertSame(22.0, (float) $decision->fresh()->evidence_snapshot['chosen_offer']['price_per_kg']);

        $this->get(route('farmer.outcomes.index'))
            ->assertOk()
            ->assertSee('Planned weight covered')
            ->assertSee('17.85')
            ->assertSee('3.40');

        $this->post(route('farmer.outcomes.store'), [
            'farmer_decision_id' => $decision->id,
            'rice_variety_id' => $this->variety->id,
            'sold_on' => now()->toDateString(),
            'weight_kg' => 1,
            'price_per_kg' => 18,
            'transport_cost' => 0,
            'other_deductions' => 0,
            'followed_advice' => 'unsure',
            'decision_preceded_sale' => '1',
        ])->assertSessionHasErrors('weight_kg');
    }

    public function test_linked_outcome_requires_pre_sale_attestation_and_allows_inactive_historical_references(): void
    {
        $farmer = User::factory()->create(['role_id' => $this->farmerRole->id]);
        $decision = $this->saveDecision($farmer);
        $this->variety->update(['is_active' => false]);
        $this->sources[1]->update(['is_active' => false]);

        $payload = [
            'farmer_decision_id' => $decision->id,
            'rice_variety_id' => $this->variety->id,
            'market_source_id' => $this->sources[1]->id,
            'sold_on' => now()->toDateString(),
            'weight_kg' => 1000,
            'price_per_kg' => 22,
            'transport_cost' => 0,
            'other_deductions' => 0,
            'followed_advice' => 'unsure',
        ];

        $this->actingAs($farmer)->post(route('farmer.outcomes.store'), $payload)
            ->assertSessionHasErrors('decision_preceded_sale');
        $this->post(route('farmer.outcomes.store'), $payload + ['decision_preceded_sale' => '1'])
            ->assertRedirect(route('farmer.outcomes.index'));

        $this->assertDatabaseHas('farmer_sale_outcomes', [
            'farmer_decision_id' => $decision->id,
            'rice_variety_id' => $this->variety->id,
            'market_source_id' => $this->sources[1]->id,
            'decision_was_saved_before_sale' => true,
            'decision_attestation_version' => FarmerSaleOutcome::PRE_SALE_ATTESTATION_VERSION,
        ]);
    }

    public function test_fractional_partial_sales_can_cover_the_exact_planned_weight(): void
    {
        $farmer = User::factory()->create(['role_id' => $this->farmerRole->id]);
        $payload = $this->decisionPayload($farmer, $this->variety, $this->sources[0], 1.5, 0, 0);

        $this->actingAs($farmer)->post(route('farmer.decisions.store'), $payload)
            ->assertRedirect(route('farmer.outcomes.index'));
        $decision = $farmer->farmerDecisions()->firstOrFail();

        foreach ([1, 0.5] as $weight) {
            $this->post(route('farmer.outcomes.store'), [
                'farmer_decision_id' => $decision->id,
                'rice_variety_id' => $this->variety->id,
                'market_source_id' => $this->sources[0]->id,
                'sold_on' => now()->toDateString(),
                'weight_kg' => $weight,
                'price_per_kg' => 22,
                'transport_cost' => 0,
                'other_deductions' => 0,
                'followed_advice' => 'unsure',
                'decision_preceded_sale' => '1',
            ])->assertRedirect(route('farmer.outcomes.index'));
        }

        $this->assertDatabaseCount('farmer_sale_outcomes', 2);
        $this->assertSame(1.5, (float) $decision->saleOutcomes()->sum('weight_kg'));
    }

    public function test_zero_decision_identifier_is_rejected_instead_of_becoming_an_unlinked_sale(): void
    {
        $farmer = User::factory()->create(['role_id' => $this->farmerRole->id]);

        $this->actingAs($farmer)->post(route('farmer.outcomes.store'), [
            'farmer_decision_id' => 0,
            'rice_variety_id' => $this->variety->id,
            'sold_on' => now()->toDateString(),
            'weight_kg' => 10,
            'price_per_kg' => 22,
            'transport_cost' => 0,
            'other_deductions' => 0,
        ])->assertSessionHasErrors('farmer_decision_id');

        $this->assertDatabaseCount('farmer_sale_outcomes', 0);
    }

    public function test_research_consent_cannot_be_withdrawn_when_it_was_never_given(): void
    {
        $farmer = User::factory()->create(['role_id' => $this->farmerRole->id]);
        $decision = $this->saveDecision($farmer);

        $this->actingAs($farmer)
            ->patch(route('farmer.decisions.research-consent.withdraw', $decision))
            ->assertNotFound();

        $this->assertFalse($decision->fresh()->research_consent);
        $this->assertNull($decision->fresh()->research_consent_withdrawn_at);
    }

    public function test_actual_costs_are_explicit_and_losses_are_preserved(): void
    {
        $farmer = User::factory()->create(['role_id' => $this->farmerRole->id]);
        $basePayload = [
            'rice_variety_id' => $this->variety->id,
            'market_source_id' => $this->sources[0]->id,
            'sold_on' => now()->toDateString(),
            'weight_kg' => 1,
            'price_per_kg' => 1,
        ];

        $this->actingAs($farmer)->post(route('farmer.outcomes.store'), $basePayload)
            ->assertSessionHasErrors(['transport_cost', 'other_deductions']);

        $this->post(route('farmer.outcomes.store'), $basePayload + [
            'transport_cost' => 2,
            'other_deductions' => 1,
        ])->assertRedirect(route('farmer.outcomes.index'));

        $outcome = $farmer->saleOutcomes()->firstOrFail();
        $this->assertSame(-2.0, (float) $outcome->net_income);
        $this->assertTrue($outcome->costs_confirmed);
        $this->assertSame('real', $outcome->actual_source_data_scope);
        $this->get(route('farmer.outcomes.index'))
            ->assertOk()
            ->assertViewHas('totalNetIncome', -2.0);

        $offer = app(FarmerDecisionService::class)->buyerOffers(
            $this->variety,
            1,
            [$this->sources[0]->id => 23],
            [$this->sources[0]->id => 1],
        )->firstWhere('source_id', $this->sources[0]->id);
        $this->assertSame(-2.0, $offer['net_income']);
    }

    public function test_owner_can_void_an_outcome_without_erasing_its_audit_trail(): void
    {
        $owner = User::factory()->create(['role_id' => $this->farmerRole->id]);
        $otherFarmer = User::factory()->create(['role_id' => $this->farmerRole->id]);
        $decision = $this->saveDecision($owner, consent: true);

        $this->actingAs($owner)->post(route('farmer.outcomes.store'), [
            'farmer_decision_id' => $decision->id,
            'rice_variety_id' => $this->variety->id,
            'market_source_id' => $this->sources[0]->id,
            'sold_on' => now()->toDateString(),
            'weight_kg' => 1000,
            'price_per_kg' => 22,
            'transport_cost' => 500,
            'other_deductions' => 250,
            'followed_advice' => '1',
            'decision_preceded_sale' => '1',
        ])->assertRedirect(route('farmer.outcomes.index'));
        $outcome = $owner->saleOutcomes()->firstOrFail();

        $this->get(route('farmer.outcomes.index', ['farmer_decision_id' => $decision->id]))
            ->assertRedirect(route('farmer.outcomes.index'))
            ->assertSessionHas('status', __('farmer.journal.already_covered'));

        $this->actingAs($otherFarmer)->patch(route('farmer.outcomes.void', $outcome), [
            'voiding_outcome_id' => $outcome->id,
            'void_reason' => 'x',
        ])->assertNotFound();

        $this->actingAs($owner)->patch(route('farmer.outcomes.void', $outcome), [
            'voiding_outcome_id' => $outcome->id,
            'void_reason' => 'The recorded buyer price was typed incorrectly.',
        ])->assertRedirect(route('farmer.outcomes.index'));

        $outcome->refresh();
        $this->assertNotNull($outcome->voided_at);
        $this->assertSame($owner->id, $outcome->voided_by_user_id);
        $this->assertSame('The recorded buyer price was typed incorrectly.', $outcome->void_reason);
        $this->assertDatabaseCount('farmer_sale_outcomes', 1);
        $this->assertSame(0.0, (float) $decision->activeSaleOutcomes()->sum('weight_kg'));

        $this->get(route('farmer.outcomes.index', ['farmer_decision_id' => $decision->id]))
            ->assertOk();
        $this->get(route('farmer.outcomes.index'))
            ->assertOk()
            ->assertViewHas('totalNetIncome', 0.0)
            ->assertSee('Voided record')
            ->assertSee('Excluded');

        $this->patch(route('farmer.outcomes.void', $outcome), [
            'voiding_outcome_id' => $outcome->id,
            'void_reason' => 'Attempting to void the same record again.',
        ])->assertNotFound();
    }

    public function test_legacy_unlinked_advice_and_unconfirmed_zero_costs_are_not_presented_as_evidence(): void
    {
        $farmer = User::factory()->create(['role_id' => $this->farmerRole->id]);
        FarmerSaleOutcome::create([
            'user_id' => $farmer->id,
            'rice_variety_id' => $this->variety->id,
            'market_source_id' => $this->sources[0]->id,
            'sold_on' => now()->toDateString(),
            'weight_kg' => 100,
            'price_per_kg' => 22,
            'transport_cost' => 0,
            'other_deductions' => 0,
            'net_income' => 2200,
            'advice_action' => 'Wait and Monitor',
            'followed_advice' => true,
            'costs_confirmed' => false,
        ]);

        $this->actingAs($farmer)->get(route('farmer.outcomes.index'))
            ->assertOk()
            ->assertViewHas('totalNetIncome', 0.0)
            ->assertSee('Not saved at decision time')
            ->assertSee('Costs unconfirmed')
            ->assertDontSee('Wait and Monitor');
    }

    public function test_sqlite_transactions_are_configured_to_serialize_linked_weight_updates(): void
    {
        $this->assertSame('IMMEDIATE', config('database.connections.sqlite.transaction_mode'));
        $this->assertSame(5000, config('database.connections.sqlite.busy_timeout'));
    }

    public function test_farmer_cannot_link_or_withdraw_consent_from_another_users_decision(): void
    {
        $owner = User::factory()->create(['role_id' => $this->farmerRole->id]);
        $otherFarmer = User::factory()->create(['role_id' => $this->farmerRole->id]);
        $decision = $this->saveDecision($owner, consent: true);

        $this->actingAs($otherFarmer)
            ->get(route('farmer.outcomes.index', ['farmer_decision_id' => $decision->id]))
            ->assertNotFound();
        $this->actingAs($otherFarmer)->post(route('farmer.outcomes.store'), [
            'farmer_decision_id' => $decision->id,
            'rice_variety_id' => $this->variety->id,
            'sold_on' => now()->toDateString(),
            'weight_kg' => 1000,
            'price_per_kg' => 22,
            'transport_cost' => 0,
            'other_deductions' => 0,
            'followed_advice' => 'unsure',
            'decision_preceded_sale' => '1',
        ])->assertSessionHasErrors('farmer_decision_id');
        $this->patch(route('farmer.decisions.research-consent.withdraw', $decision))->assertNotFound();

        $this->assertDatabaseCount('farmer_sale_outcomes', 0);
        $this->assertTrue($decision->fresh()->research_consent);

        $this->actingAs($owner)
            ->patch(route('farmer.decisions.research-consent.withdraw', $decision))
            ->assertRedirect(route('farmer.outcomes.index'));
        $this->assertFalse($decision->fresh()->research_consent);
        $this->assertNotNull($decision->fresh()->research_consent_withdrawn_at);
    }

    public function test_older_unfinished_decisions_remain_reachable_through_pagination(): void
    {
        $farmer = User::factory()->create(['role_id' => $this->farmerRole->id]);

        foreach (range(1, 7) as $minute) {
            Carbon::setTestNow(Carbon::parse('2026-07-22 09:00:00')->addMinutes($minute));
            $this->saveDecision($farmer);
        }

        $oldest = $farmer->farmerDecisions()->oldest('decided_at')->firstOrFail();
        $this->actingAs($farmer)
            ->get(route('farmer.outcomes.index', ['decisions_page' => 2]))
            ->assertOk()
            ->assertViewHas('decisions', fn ($paginator) => $paginator->currentPage() === 2 && $paginator->count() === 1);
        $this->get(route('farmer.outcomes.index', ['farmer_decision_id' => $oldest->id]))
            ->assertOk()
            ->assertSee('Linked to your');
    }

    public function test_money_and_weight_inputs_reject_more_than_two_decimal_places(): void
    {
        $farmer = User::factory()->create(['role_id' => $this->farmerRole->id]);

        $validPayload = $this->decisionPayload($farmer, $this->variety, $this->sources[0], 1000, 0, 0);
        $this->actingAs($farmer)->post(route('farmer.decisions.store'), array_merge($validPayload, [
            'weight_kg' => '1000.001',
            'transport_cost' => '0.001',
            'other_deductions' => 0,
        ]))->assertSessionHasErrors(['weight_kg', 'transport_cost']);

        $this->post(route('farmer.outcomes.store'), [
            'rice_variety_id' => $this->variety->id,
            'sold_on' => now()->toDateString(),
            'weight_kg' => '100.001',
            'price_per_kg' => '22.999',
            'transport_cost' => '0.001',
            'other_deductions' => 0,
        ])->assertSessionHasErrors(['weight_kg', 'price_per_kg', 'transport_cost']);

        $this->assertDatabaseCount('farmer_decisions', 0);
        $this->assertDatabaseCount('farmer_sale_outcomes', 0);
    }

    public function test_unlinked_sale_cannot_claim_saved_advice_was_followed(): void
    {
        $farmer = User::factory()->create(['role_id' => $this->farmerRole->id]);

        $this->actingAs($farmer)->post(route('farmer.outcomes.store'), [
            'rice_variety_id' => $this->variety->id,
            'sold_on' => now()->toDateString(),
            'weight_kg' => 1000,
            'price_per_kg' => 22,
            'transport_cost' => 0,
            'other_deductions' => 0,
            'followed_advice' => '1',
        ])->assertRedirect(route('farmer.outcomes.index'));

        $outcome = $farmer->saleOutcomes()->firstOrFail();
        $this->assertNull($outcome->advice_action);
        $this->assertNull($outcome->followed_advice);
        $this->assertFalse($outcome->decision_was_saved_before_sale);
    }

    public function test_non_farmer_cannot_save_a_decision(): void
    {
        $traderRole = Role::create(['slug' => 'rice_trader', 'name' => 'Rice Trader']);
        $trader = User::factory()->create(['role_id' => $traderRole->id]);

        $this->actingAs($trader)->post(route('farmer.decisions.store'), [
            'rice_variety_id' => $this->variety->id,
            'market_source_id' => $this->sources[0]->id,
            'weight_kg' => 1000,
        ])->assertForbidden();

        $this->assertDatabaseCount('farmer_decisions', 0);
    }

    public function test_decision_journal_uses_the_selected_fil_language(): void
    {
        $farmer = User::factory()->create(['role_id' => $this->farmerRole->id]);

        $this->actingAs($farmer)
            ->post(route('language.update'), ['locale' => 'fil'])
            ->assertRedirect();

        $this->get(route('farmer.outcomes.index'))
            ->assertOk()
            ->assertSee('Talaan ng Desisyon')
            ->assertSee('Naitabing desisyon')
            ->assertSee('lang="fil"', false);

        $this->get(route('sell-calculator', [
            'rice_variety_id' => $this->variety->id,
            'weight_kg' => 1000,
            'calculate' => 1,
        ]))
            ->assertOk()
            ->assertSee('Tumaas nang 10.0% ang Dry Palay')
            ->assertDontSee('increased by');
    }

    private function saveDecision(User $farmer, bool $consent = false): FarmerDecision
    {
        $payload = $this->decisionPayload($farmer, $this->variety, $this->sources[0], 1000, 500, 250);

        if ($consent) {
            $payload['research_consent'] = '1';
        }

        $this->actingAs($farmer)->post(route('farmer.decisions.store'), $payload)
            ->assertRedirect(route('farmer.outcomes.index'));

        return $farmer->farmerDecisions()->latest('id')->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    private function decisionPayload(
        User $farmer,
        RiceVariety $variety,
        MarketSource $source,
        float $weight,
        float $transport,
        float $deductions,
    ): array {
        $response = $this->actingAs($farmer)->get(route('sell-calculator', [
            'rice_variety_id' => $variety->id,
            'weight_kg' => $weight,
            'transport' => [$source->id => $transport],
            'deductions' => [$source->id => $deductions],
            'calculate' => 1,
        ]))->assertOk();
        $offer = $response->viewData('offers')->firstWhere('source_id', $source->id);

        $response->assertSee('Guidance saved with this decision');

        return [
            'rice_variety_id' => $variety->id,
            'market_source_id' => $source->id,
            'price_record_id' => $offer['price_record_id'],
            'calculation_version' => $response->viewData('calculationVersions')->get($source->id),
            'weight_kg' => $weight,
            'transport_cost' => $transport,
            'other_deductions' => $deductions,
        ];
    }

    private function variety(string $name): RiceVariety
    {
        return RiceVariety::create([
            'name' => $name,
            'slug' => str($name)->slug()->toString(),
            'category' => RiceVariety::CATEGORY_PALAY,
            'maturity_days' => 110,
            'is_active' => true,
        ]);
    }

    private function source(string $name, bool $demo = false, string $type = 'rice_mill'): MarketSource
    {
        return MarketSource::create([
            'name' => $name,
            'source_type' => $type,
            'barangay' => 'Poblacion',
            'is_active' => true,
            'is_demo' => $demo,
        ]);
    }

    private function price(RiceVariety $variety, MarketSource $source, float $price, mixed $date): PriceRecord
    {
        return PriceRecord::create([
            'rice_variety_id' => $variety->id,
            'market_source_id' => $source->id,
            'price_per_kg' => $price,
            'recorded_on' => $date,
            'collection_method' => $source->source_type === 'government' ? 'official_bulletin' : 'in_person',
            'status' => 'published',
        ]);
    }
}
