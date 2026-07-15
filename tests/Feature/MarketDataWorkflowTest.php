<?php

namespace Tests\Feature;

use App\Models\MarketSource;
use App\Models\PriceRecord;
use App\Models\RiceVariety;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketDataWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private Role $adminRole;

    private Role $farmerRole;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminRole = Role::create(['slug' => 'admin', 'name' => 'Admin']);
        $this->farmerRole = Role::create(['slug' => 'farmer', 'name' => 'Farmer']);
    }

    public function test_public_board_uses_only_published_non_voided_records(): void
    {
        [$variety, $source] = $this->marketReferences();

        $this->verifiedPrice([
            'rice_variety_id' => $variety->id,
            'market_source_id' => $source->id,
            'price_per_kg' => 23.50,
            'recorded_on' => now()->toDateString(),
            'collection_method' => 'in_person',
            'status' => 'published',
        ]);
        PriceRecord::create([
            'rice_variety_id' => $variety->id,
            'market_source_id' => MarketSource::create([
                'name' => 'Draft Source',
                'source_type' => 'rice_mill',
                'barangay' => 'Poblacion',
                'is_active' => true,
            ])->id,
            'price_per_kg' => 99.00,
            'recorded_on' => now()->toDateString(),
            'collection_method' => 'phone',
            'status' => 'draft',
        ]);
        PriceRecord::create([
            'rice_variety_id' => $variety->id,
            'market_source_id' => MarketSource::create([
                'name' => 'Voided Source',
                'source_type' => 'buy_and_sell',
                'barangay' => 'Poblacion',
                'is_active' => true,
            ])->id,
            'price_per_kg' => 88.00,
            'recorded_on' => now()->toDateString(),
            'collection_method' => 'in_person',
            'status' => 'voided',
            'voided_at' => now(),
        ]);

        $this->get('/prices')
            ->assertOk()
            ->assertSee('₱23.50', false)
            ->assertDontSee('₱99.00', false)
            ->assertDontSee('₱88.00', false);
    }

    public function test_admin_can_create_edit_and_void_a_price_without_erasing_audit_history(): void
    {
        [$variety, $source] = $this->marketReferences();
        $admin = User::factory()->create(['role_id' => $this->adminRole->id]);

        $this->actingAs($admin)->post(route('admin.price-records.store'), [
            'rice_variety_id' => $variety->id,
            'market_source_id' => $source->id,
            'price_per_kg' => 24.25,
            'recorded_on' => now()->toDateString(),
            'collection_method' => 'in_person',
            'status' => 'published',
            'reference_number' => 'FS-001',
            'notes' => 'Verified during field visit.',
        ])->assertRedirect(route('admin.price-records.index'));

        $record = PriceRecord::firstOrFail();
        $this->assertSame($admin->id, $record->encoded_by_user_id);
        $this->assertSame('pending', $record->verification_status);

        $this->actingAs($admin)->put(route('admin.price-records.update', $record), [
            'rice_variety_id' => $variety->id,
            'market_source_id' => $source->id,
            'price_per_kg' => 24.50,
            'recorded_on' => now()->toDateString(),
            'collection_method' => 'in_person',
            'status' => 'published',
            'reference_number' => 'FS-001',
            'notes' => 'Corrected from the signed field sheet.',
        ])->assertRedirect(route('admin.price-records.index'));

        $this->actingAs($admin)
            ->delete(route('admin.price-records.destroy', $record), [
                'void_reason' => 'The signed field sheet confirms that this entry was invalid.',
            ])
            ->assertRedirect(route('admin.price-records.index'));

        $this->assertDatabaseHas('price_records', [
            'id' => $record->id,
            'status' => 'voided',
            'price_per_kg' => 24.50,
            'voided_by_user_id' => $admin->id,
            'void_reason' => 'The signed field sheet confirms that this entry was invalid.',
        ]);
        $this->assertNotNull($record->fresh()->voided_at);
        $this->assertDatabaseCount('price_record_revisions', 3);
    }

    public function test_duplicate_active_observation_is_rejected_but_can_be_replaced_after_voiding(): void
    {
        [$variety, $source] = $this->marketReferences();
        $admin = User::factory()->create(['role_id' => $this->adminRole->id]);
        $existing = PriceRecord::create([
            'rice_variety_id' => $variety->id,
            'market_source_id' => $source->id,
            'price_per_kg' => 22,
            'recorded_on' => now()->toDateString(),
            'collection_method' => 'in_person',
            'status' => 'published',
        ]);
        $payload = [
            'rice_variety_id' => $variety->id,
            'market_source_id' => $source->id,
            'price_per_kg' => 23,
            'recorded_on' => now()->toDateString(),
            'collection_method' => 'in_person',
            'status' => 'published',
        ];

        $this->actingAs($admin)
            ->from(route('admin.price-records.create'))
            ->post(route('admin.price-records.store'), $payload)
            ->assertRedirect(route('admin.price-records.create'))
            ->assertSessionHasErrors('recorded_on');

        $existing->update(['status' => 'voided', 'voided_at' => now()]);

        $this->actingAs($admin)
            ->post(route('admin.price-records.store'), $payload)
            ->assertRedirect(route('admin.price-records.index'));

        $this->assertSame(2, PriceRecord::count());
    }

    public function test_non_admin_cannot_open_or_submit_market_administration(): void
    {
        [$variety, $source] = $this->marketReferences();
        $farmer = User::factory()->create(['role_id' => $this->farmerRole->id]);

        $this->actingAs($farmer)->get('/admin/price-records')->assertForbidden();
        $this->actingAs($farmer)->post('/admin/price-records', [
            'rice_variety_id' => $variety->id,
            'market_source_id' => $source->id,
            'price_per_kg' => 20,
            'recorded_on' => now()->toDateString(),
            'collection_method' => 'in_person',
            'status' => 'published',
        ])->assertForbidden();
    }

    public function test_report_export_contains_source_backed_rows(): void
    {
        [$variety, $source] = $this->marketReferences();
        $admin = User::factory()->create(['role_id' => $this->adminRole->id]);
        $this->verifiedPrice([
            'rice_variety_id' => $variety->id,
            'market_source_id' => $source->id,
            'price_per_kg' => 25.75,
            'recorded_on' => now()->toDateString(),
            'collection_method' => 'official_bulletin',
            'status' => 'published',
            'encoded_by_user_id' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.reports.export', [
            'from' => now()->subDay()->toDateString(),
            'to' => now()->toDateString(),
        ]));

        $response->assertOk();
        $content = $response->streamedContent();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('Dry Palay', $content);
        $this->assertStringContainsString('25.75', $content);
    }

    /**
     * @return array{RiceVariety, MarketSource}
     */
    private function marketReferences(): array
    {
        return [
            RiceVariety::create([
                'name' => 'Dry Palay',
                'slug' => 'dry-palay',
                'category' => 'palay',
                'maturity_days' => 110,
                'is_active' => true,
            ]),
            MarketSource::create([
                'name' => 'Test Rice Mill',
                'source_type' => 'rice_mill',
                'barangay' => 'Poblacion',
                'is_active' => true,
            ]),
        ];
    }
}
