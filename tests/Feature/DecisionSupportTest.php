<?php

namespace Tests\Feature;

use App\Models\MarketSource;
use App\Models\PriceRecord;
use App\Models\RiceVariety;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DecisionSupportTest extends TestCase
{
    use RefreshDatabase;

    public function test_advisor_explains_an_increasing_two_source_signal(): void
    {
        $variety = RiceVariety::create([
            'name' => 'Dry Palay',
            'slug' => 'dry-palay',
            'category' => 'palay',
            'maturity_days' => 110,
            'is_active' => true,
        ]);
        $sources = collect(['Mill One', 'Buyer Two'])->map(fn (string $name) => MarketSource::create([
            'name' => $name,
            'source_type' => 'rice_mill',
            'barangay' => 'Poblacion',
            'is_active' => true,
        ]));

        foreach ($sources as $source) {
            $this->verifiedPrice([
                'rice_variety_id' => $variety->id,
                'market_source_id' => $source->id,
                'price_per_kg' => 20,
                'recorded_on' => now()->subDays(6)->toDateString(),
                'collection_method' => 'in_person',
                'status' => 'published',
            ]);
            $this->verifiedPrice([
                'rice_variety_id' => $variety->id,
                'market_source_id' => $source->id,
                'price_per_kg' => 22,
                'recorded_on' => now()->toDateString(),
                'collection_method' => 'in_person',
                'status' => 'published',
            ]);
        }

        $this->get(route('advisor', ['variety' => $variety->id]))
            ->assertOk()
            ->assertSee('Wait and Monitor')
            ->assertSee('10.0%')
            ->assertSee('not a machine-learning forecast');
    }

    public function test_farmer_can_calculate_a_variety_based_harvest_window(): void
    {
        $farmerRole = Role::create(['slug' => 'farmer', 'name' => 'Farmer']);
        $farmer = User::factory()->create(['role_id' => $farmerRole->id]);
        $variety = RiceVariety::create([
            'name' => 'RC Test Palay',
            'slug' => 'rc-test-palay',
            'category' => 'palay',
            'maturity_days' => 100,
            'is_active' => true,
        ]);

        $this->actingAs($farmer)->get(route('planting-planner', [
            'rice_variety_id' => $variety->id,
            'planting_date' => '2026-07-01',
        ]))
            ->assertOk()
            ->assertSee('Oct 2 – Oct 16, 2026')
            ->assertSee('100 days after planting');
    }
}
