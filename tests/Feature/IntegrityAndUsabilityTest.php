<?php

namespace Tests\Feature;

use App\Models\MarketSource;
use App\Models\PriceRecord;
use App\Models\RiceVariety;
use App\Models\Role;
use App\Models\User;
use App\Services\FarmerDecisionService;
use App\Services\MarketIntelligenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class IntegrityAndUsabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_creates_unique_keys_and_explicit_review_provenance(): void
    {
        config(['app.allow_demo_seeding' => true]);

        $this->seed();

        $this->assertSame(150, PriceRecord::count());
        $this->assertSame(0, PriceRecord::whereNull('active_observation_key')->count());
        $this->assertSame(0, PriceRecord::whereNull('verified_by_user_id')->count());
        $this->assertSame(0, PriceRecord::whereNull('verified_at')->count());
        $this->assertSame(0, PriceRecord::whereColumn('encoded_by_user_id', 'verified_by_user_id')->count());
        $this->assertSame(150, PriceRecord::published()->count());
    }

    public function test_raw_published_row_defaults_to_pending_and_stays_off_public_pages(): void
    {
        [$variety, $source] = $this->marketReferences('Pending source');
        $encoder = User::factory()->create();

        $record = PriceRecord::create([
            'rice_variety_id' => $variety->id,
            'market_source_id' => $source->id,
            'price_per_kg' => 31.25,
            'recorded_on' => now()->toDateString(),
            'collection_method' => 'in_person',
            'status' => 'published',
            'encoded_by_user_id' => $encoder->id,
            'updated_by_user_id' => $encoder->id,
        ])->refresh();

        $this->assertSame('pending', $record->verification_status);
        $this->assertSame(0, PriceRecord::published()->count());
        $this->get(route('prices'))->assertOk()->assertDontSee($variety->name);
    }

    public function test_loss_making_offer_and_actual_sale_keep_signed_net_income(): void
    {
        [$variety, $source] = $this->marketReferences('Loss test buyer');
        $this->verifiedPrice([
            'rice_variety_id' => $variety->id,
            'market_source_id' => $source->id,
            'price_per_kg' => 10,
            'recorded_on' => now()->toDateString(),
            'collection_method' => 'in_person',
        ]);

        $offer = app(FarmerDecisionService::class)->buyerOffers(
            $variety,
            10,
            [$source->id => 60],
            [$source->id => 50],
        )->first();

        $this->assertSame(-10.0, $offer['net_income']);

        $farmerRole = Role::create(['slug' => 'farmer', 'name' => 'Farmer']);
        $farmer = User::factory()->create(['role_id' => $farmerRole->id]);

        $this->actingAs($farmer)->post(route('farmer.outcomes.store'), [
            'rice_variety_id' => $variety->id,
            'market_source_id' => $source->id,
            'sold_on' => now()->toDateString(),
            'weight_kg' => 10,
            'price_per_kg' => 10,
            'transport_cost' => 60,
            'other_deductions' => 50,
            'followed_advice' => 'unsure',
        ])->assertRedirect(route('farmer.outcomes.index'));

        $this->assertDatabaseHas('farmer_sale_outcomes', [
            'user_id' => $farmer->id,
            'net_income' => -10,
            'advice_action' => null,
        ]);
    }

    public function test_historical_source_provenance_cannot_be_relabeled(): void
    {
        [$variety, $source] = $this->marketReferences('Locked demo source', true);
        $this->verifiedPrice([
            'rice_variety_id' => $variety->id,
            'market_source_id' => $source->id,
            'price_per_kg' => 22,
            'recorded_on' => now()->toDateString(),
            'collection_method' => 'in_person',
        ]);
        $adminRole = Role::create(['slug' => 'admin', 'name' => 'Admin']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);

        $this->actingAs($admin)->put(route('admin.sources.update', $source), [
            'name' => $source->name,
            'source_type' => $source->source_type,
            'barangay' => $source->barangay,
            'address' => null,
            'contact_person' => null,
            'contact_number' => null,
            'is_active' => '1',
            'is_demo' => '0',
        ])->assertSessionHasErrors('is_demo');

        $this->assertTrue($source->fresh()->is_demo);
    }

    public function test_consumer_fallback_scope_is_selected_per_variety(): void
    {
        [$realVariety, $realSource] = $this->marketReferences('Real retailer', false, 'milled_rice');
        [$demoVariety, $demoSource] = $this->marketReferences('Demo retailer', true, 'milled_rice', 'Special Rice');
        $this->verifiedPrice([
            'rice_variety_id' => $realVariety->id,
            'market_source_id' => $realSource->id,
            'price_per_kg' => 45,
            'recorded_on' => now()->toDateString(),
            'collection_method' => 'in_person',
        ]);
        $this->verifiedPrice([
            'rice_variety_id' => $demoVariety->id,
            'market_source_id' => $demoSource->id,
            'price_per_kg' => 60,
            'recorded_on' => now()->toDateString(),
            'collection_method' => 'in_person',
        ]);

        $offers = app(MarketIntelligenceService::class)->latestRetailOffers();

        $this->assertEqualsCanonicalizing(
            [$realVariety->name, $demoVariety->name],
            $offers->pluck('variety')->all(),
        );
    }

    public function test_password_recovery_is_non_enumerating_and_responses_have_security_headers(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'known@rmais.test']);

        $known = $this->post(route('password.email'), ['email' => 'known@rmais.test']);
        $unknown = $this->post(route('password.email'), ['email' => 'unknown@rmais.test']);

        $message = 'If that email belongs to an RMAIS account, password reset instructions have been sent.';
        $known->assertSessionHas('status', $message);
        $unknown->assertSessionHas('status', $message);

        $this->get(route('home'))
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    /**
     * @return array{RiceVariety, MarketSource}
     */
    private function marketReferences(
        string $sourceName,
        bool $demo = false,
        string $category = 'palay',
        string $varietyName = 'Dry Palay',
    ): array {
        $slug = str($varietyName)->slug()->append('-', str()->random(6))->toString();
        $variety = RiceVariety::create([
            'name' => $varietyName.' '.str()->random(4),
            'slug' => $slug,
            'category' => $category,
            'maturity_days' => $category === 'palay' ? 110 : null,
            'is_active' => true,
        ]);
        $source = MarketSource::create([
            'name' => $sourceName,
            'source_type' => $category === 'milled_rice' ? 'retailer' : 'rice_mill',
            'barangay' => 'Poblacion',
            'is_active' => true,
            'is_demo' => $demo,
        ]);

        return [$variety, $source];
    }
}
