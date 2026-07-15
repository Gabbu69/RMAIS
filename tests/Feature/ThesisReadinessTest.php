<?php

namespace Tests\Feature;

use App\Models\MarketSource;
use App\Models\PriceRecord;
use App\Models\RiceVariety;
use App\Models\Role;
use App\Models\User;
use App\Services\MarketIntelligenceService;
use App\Services\MarketReportService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ThesisReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_advisor_rejects_out_of_window_and_stale_evidence(): void
    {
        $variety = $this->variety('Gap Test');
        $sources = collect(['Gap Mill', 'Gap Buyer'])->map(fn (string $name) => $this->source($name));

        foreach ($sources as $source) {
            $this->price($variety, $source, 18, now()->subDays(30));
            $this->price($variety, $source, 22, now());
        }

        $summary = app(MarketIntelligenceService::class)->summaryFor($variety);
        $advice = app(MarketIntelligenceService::class)->adviceFor($summary);

        $this->assertNull($summary['change_percent']);
        $this->assertSame(0, $summary['comparison_day_count']);
        $this->assertSame('Collect More History', $advice['action']);

        $staleVariety = $this->variety('Stale Test');
        foreach ($sources as $source) {
            $this->price($staleVariety, $source, 20, now()->subDays(25));
            $this->price($staleVariety, $source, 21, now()->subDays(20));
        }

        $staleSummary = app(MarketIntelligenceService::class)->summaryFor($staleVariety);
        $this->assertSame('Refresh Market Data', app(MarketIntelligenceService::class)->adviceFor($staleSummary)['action']);
    }

    public function test_daily_comparison_gives_each_day_equal_weight(): void
    {
        $variety = $this->variety('Daily Weight Test');
        $sourceA = $this->source('Weight A');
        $sourceB = $this->source('Weight B');
        $sourceC = $this->source('Weight C');

        $this->price($variety, $sourceA, 10, now()->subDay());
        foreach ([$sourceA, $sourceB, $sourceC] as $source) {
            $this->price($variety, $source, 30, now()->subDays(2));
        }
        foreach ([$sourceA, $sourceB] as $source) {
            $this->price($variety, $source, 20, now());
        }

        $summary = app(MarketIntelligenceService::class)->summaryFor($variety);

        $this->assertSame(0.0, $summary['change_percent']);
        $this->assertSame(2, $summary['comparison_day_count']);
        $this->assertSame('Compare Buyers First', app(MarketIntelligenceService::class)->adviceFor($summary)['action']);
    }

    public function test_demo_real_and_inactive_sources_do_not_contaminate_public_metrics(): void
    {
        $variety = $this->variety('Scope Test');
        $realOne = $this->source('Real One');
        $realTwo = $this->source('Real Two');
        $demo = $this->source('Demo Source', demo: true);
        $inactive = $this->source('Retracted Source', active: false);

        $this->price($variety, $realOne, 20, now());
        $this->price($variety, $realTwo, 22, now());
        $this->price($variety, $demo, 100, now());
        $this->price($variety, $inactive, 200, now());

        $summary = app(MarketIntelligenceService::class)->summaryFor($variety);

        $this->assertSame('real', $summary['data_scope']);
        $this->assertSame(21.0, $summary['price']);
        $this->assertSame(2, $summary['source_count']);
        $this->assertFalse($summary['is_demo']);
    }

    public function test_reports_never_create_a_headline_average_across_unlike_items(): void
    {
        $source = $this->source('Report Source');
        $palay = $this->variety('Report Palay');
        $rice = RiceVariety::create([
            'name' => 'Report Rice',
            'slug' => 'report-rice',
            'category' => 'milled_rice',
            'maturity_days' => null,
            'is_active' => true,
        ]);
        $this->price($palay, $source, 20, now());
        $this->price($rice, $source, 50, now());

        $report = app(MarketReportService::class)->build([
            'rice_variety_id' => null,
            'source_type' => null,
            'from' => now()->subDay()->toDateString(),
            'to' => now()->toDateString(),
            'data_scope' => 'real',
        ]);

        $this->assertFalse($report['is_comparable']);
        $this->assertNull($report['metrics']['average']);
        $this->assertCount(0, $report['daily_averages']);
        $this->assertCount(2, $report['variety_breakdown']);
    }

    public function test_database_unique_key_blocks_concurrent_duplicate_observations(): void
    {
        $variety = $this->variety('Unique Test');
        $source = $this->source('Unique Source');
        $first = $this->price($variety, $source, 20, now());

        try {
            $this->price($variety, $source, 21, now());
            $this->fail('The database accepted a duplicate active observation.');
        } catch (QueryException) {
            $this->assertDatabaseCount('price_records', 1);
        }

        $first->update(['status' => 'voided', 'voided_at' => now()]);
        $replacement = $this->price($variety, $source, 21, now());

        $this->assertNotNull($replacement->active_observation_key);
        $this->assertDatabaseCount('price_records', 2);
    }

    public function test_authentication_is_normalized_throttled_and_recoverable(): void
    {
        $role = Role::create(['slug' => 'farmer', 'name' => 'Farmer']);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'email' => 'CaseSensitive@RMAIS.test',
            'password' => 'password123',
        ]);

        $this->post('/login', [
            'email' => 'CASESENSITIVE@RMAIS.TEST',
            'password' => 'password123',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout');
        Notification::fake();
        $this->post(route('password.email'), ['email' => 'CASESENSITIVE@RMAIS.TEST'])
            ->assertSessionHasNoErrors();
        Notification::assertSentTo($user, ResetPassword::class);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/login', ['email' => 'blocked@rmais.test', 'password' => 'wrong'])
                ->assertRedirect();
        }
        $this->post('/login', ['email' => 'blocked@rmais.test', 'password' => 'wrong'])
            ->assertTooManyRequests();
    }

    public function test_inactive_accounts_and_last_super_admin_are_protected(): void
    {
        $superRole = Role::create(['slug' => 'super_admin', 'name' => 'Super Admin']);
        $farmerRole = Role::create(['slug' => 'farmer', 'name' => 'Farmer']);
        $super = User::factory()->create(['role_id' => $superRole->id, 'is_active' => true]);
        $inactive = User::factory()->create([
            'role_id' => $farmerRole->id,
            'is_active' => false,
            'email' => 'inactive@rmais.test',
            'password' => 'password123',
        ]);

        $this->post('/login', ['email' => $inactive->email, 'password' => 'password123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($super)->put(route('super-admin.users.update', $super), [
            'role_id' => $farmerRole->id,
            'is_active' => 0,
        ])->assertSessionHasErrors('is_active');

        $this->assertTrue($super->fresh()->is_active);
        $this->assertSame('super_admin', $super->fresh()->role->slug);
    }

    public function test_official_bulletin_provenance_is_enforced(): void
    {
        $adminRole = Role::create(['slug' => 'admin', 'name' => 'Admin']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);
        $variety = $this->variety('Bulletin Test');
        $mill = $this->source('Bulletin Mill');

        $this->actingAs($admin)
            ->from(route('admin.price-records.create'))
            ->post(route('admin.price-records.store'), [
                'rice_variety_id' => $variety->id,
                'market_source_id' => $mill->id,
                'price_per_kg' => 20,
                'recorded_on' => now()->toDateString(),
                'collection_method' => 'official_bulletin',
                'status' => 'draft',
            ])
            ->assertSessionHasErrors(['collection_method', 'reference_number']);
    }

    private function variety(string $name): RiceVariety
    {
        return RiceVariety::create([
            'name' => $name,
            'slug' => str($name)->slug()->toString(),
            'category' => 'palay',
            'maturity_days' => 110,
            'is_active' => true,
        ]);
    }

    private function source(string $name, bool $demo = false, bool $active = true): MarketSource
    {
        return MarketSource::create([
            'name' => $name,
            'source_type' => 'rice_mill',
            'barangay' => 'Poblacion',
            'is_active' => $active,
            'is_demo' => $demo,
        ]);
    }

    private function price(RiceVariety $variety, MarketSource $source, float $price, mixed $date): PriceRecord
    {
        return $this->verifiedPrice([
            'rice_variety_id' => $variety->id,
            'market_source_id' => $source->id,
            'price_per_kg' => $price,
            'recorded_on' => $date,
            'collection_method' => 'in_person',
            'status' => 'published',
        ]);
    }
}
