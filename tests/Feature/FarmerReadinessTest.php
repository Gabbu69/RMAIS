<?php

namespace Tests\Feature;

use App\Models\MarketSource;
use App\Models\PriceRecord;
use App\Models\RiceVariety;
use App\Models\Role;
use App\Models\User;
use App\Services\FarmerDecisionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FarmerReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_transport_adjusted_calculator_ranks_buyers_by_net_income(): void
    {
        $variety = $this->variety();
        $mill = $this->source('Higher price mill');
        $nearBuyer = $this->source('Nearby buyer');
        $this->price($variety, $mill, 25.00);
        $this->price($variety, $nearBuyer, 24.80);

        $offers = app(FarmerDecisionService::class)->buyerOffers(
            $variety,
            1000,
            [$mill->id => 500, $nearBuyer->id => 100],
            [$mill->id => 100, $nearBuyer->id => 50],
        );

        $this->assertSame('Nearby buyer', $offers->first()['source_name']);
        $this->assertSame(24650.0, $offers->first()['net_income']);
        $this->get(route('sell-calculator', [
            'rice_variety_id' => $variety->id,
            'weight_kg' => 1000,
            'transport' => [$mill->id => 500, $nearBuyer->id => 100],
            'deductions' => [$mill->id => 100, $nearBuyer->id => 50],
            'calculate' => 1,
        ]))->assertOk()->assertSee('Highest estimated take-home amount')->assertSee('Nearby buyer');
    }

    public function test_submitted_price_requires_an_independent_verifier_before_publication(): void
    {
        $adminRole = Role::create(['slug' => 'admin', 'name' => 'Admin']);
        $encoder = User::factory()->create(['role_id' => $adminRole->id]);
        $verifier = User::factory()->create(['role_id' => $adminRole->id]);
        $variety = $this->variety();
        $source = $this->source('Verification mill');

        $this->actingAs($encoder)->post(route('admin.price-records.store'), [
            'rice_variety_id' => $variety->id,
            'market_source_id' => $source->id,
            'price_per_kg' => 24.25,
            'recorded_on' => now()->toDateString(),
            'collection_method' => 'in_person',
            'status' => 'published',
            'notes' => 'Checked against the signed collection sheet.',
        ])->assertRedirect(route('admin.price-records.index'));

        $record = PriceRecord::firstOrFail();
        $this->assertSame('pending', $record->verification_status);
        $this->get('/prices')->assertDontSee('Verification mill');

        $this->actingAs($encoder)
            ->post(route('admin.price-records.verify', $record))
            ->assertUnprocessable();

        $this->actingAs($verifier)
            ->post(route('admin.price-records.verify', $record), ['verification_note' => 'Confirmed independently.'])
            ->assertRedirect(route('admin.price-records.index'));

        $this->assertDatabaseHas('price_records', [
            'id' => $record->id,
            'verification_status' => 'approved',
            'verified_by_user_id' => $verifier->id,
        ]);
        $this->get('/prices')->assertSee('Verification mill');
    }

    public function test_farmer_can_save_a_planting_plan_and_actual_sale_outcome(): void
    {
        $farmerRole = Role::create(['slug' => 'farmer', 'name' => 'Farmer']);
        $farmer = User::factory()->create(['role_id' => $farmerRole->id]);
        $variety = $this->variety();
        $source = $this->source('Outcome buyer');
        $this->price($variety, $source, 24);

        $this->actingAs($farmer)->post(route('planting-planner.store'), [
            'rice_variety_id' => $variety->id,
            'farm_name' => 'North field',
            'barangay' => 'Poblacion',
            'planting_date' => '2026-07-01',
        ])->assertRedirect();

        $this->assertDatabaseHas('farmer_plantings', [
            'user_id' => $farmer->id,
            'farm_name' => 'North field',
            'estimated_harvest' => '2026-10-19 00:00:00',
        ]);

        $this->actingAs($farmer)->post(route('farmer.outcomes.store'), [
            'rice_variety_id' => $variety->id,
            'market_source_id' => $source->id,
            'sold_on' => now()->toDateString(),
            'weight_kg' => 1000,
            'price_per_kg' => 24,
            'transport_cost' => 500,
            'other_deductions' => 250,
            'advice_action' => 'Compare Buyers First',
            'followed_advice' => '1',
        ])->assertRedirect(route('farmer.outcomes.index'));

        $this->assertDatabaseHas('farmer_sale_outcomes', [
            'user_id' => $farmer->id,
            'net_income' => 23250,
            'advice_action' => 'Compare Buyers First',
            'followed_advice' => true,
        ]);
    }

    public function test_farmer_interface_can_switch_to_filipino(): void
    {
        $farmerRole = Role::create(['slug' => 'farmer', 'name' => 'Farmer']);
        $farmer = User::factory()->create(['role_id' => $farmerRole->id]);

        $this->actingAs($farmer)
            ->post(route('language.update'), ['locale' => 'fil'])
            ->assertRedirect();

        $this->get(route('farmer.dashboard'))
            ->assertOk()
            ->assertSee('Desisyon sa palay ngayong araw');
    }

    public function test_offline_snapshot_never_contains_signed_in_identity(): void
    {
        $farmerRole = Role::create(['slug' => 'farmer', 'name' => 'Farmer']);
        $farmer = User::factory()->create([
            'role_id' => $farmerRole->id,
            'name' => 'Private Farmer Name',
        ]);
        $variety = $this->variety();
        $this->price($variety, $this->source('Offline buyer'), 24);

        $this->actingAs($farmer)
            ->get(route('offline-market'))
            ->assertOk()
            ->assertSee('Offline public snapshot')
            ->assertSee('Offline buyer')
            ->assertDontSee('Private Farmer Name');

        $serviceWorker = file_get_contents(public_path('service-worker.js'));
        $this->assertStringContainsString("const PUBLIC_SNAPSHOT = '/offline-market'", $serviceWorker);
        $this->assertStringContainsString('caches.match(PUBLIC_SNAPSHOT)', $serviceWorker);
    }

    private function variety(): RiceVariety
    {
        return RiceVariety::create([
            'name' => 'Dry Palay',
            'slug' => 'dry-palay',
            'category' => RiceVariety::CATEGORY_PALAY,
            'maturity_days' => 110,
            'is_active' => true,
        ]);
    }

    private function source(string $name): MarketSource
    {
        return MarketSource::create([
            'name' => $name,
            'source_type' => 'rice_mill',
            'barangay' => 'Poblacion',
            'is_active' => true,
            'is_demo' => false,
        ]);
    }

    private function price(RiceVariety $variety, MarketSource $source, float $price): PriceRecord
    {
        return $this->verifiedPrice([
            'rice_variety_id' => $variety->id,
            'market_source_id' => $source->id,
            'price_per_kg' => $price,
            'recorded_on' => now()->toDateString(),
            'collection_method' => 'in_person',
            'status' => 'published',
        ]);
    }
}
