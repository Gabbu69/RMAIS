<?php

namespace Database\Seeders;

use App\Models\MarketSource;
use App\Models\PriceRecord;
use App\Models\RiceVariety;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $roles = collect([
            ['slug' => 'farmer', 'name' => 'Farmer'],
            ['slug' => 'rice_trader', 'name' => 'Rice Trader / Buyer'],
            ['slug' => 'consumer', 'name' => 'Consumer'],
            ['slug' => 'admin', 'name' => 'Admin'],
            ['slug' => 'super_admin', 'name' => 'Super Admin'],
        ])->mapWithKeys(fn (array $role) => [
            $role['slug'] => Role::updateOrCreate(
                ['slug' => $role['slug']],
                ['name' => $role['name']],
            ),
        ]);

        if (! config('app.allow_demo_seeding')) {
            $this->command?->warn('Demo accounts and market records were not seeded. Set ALLOW_DEMO_SEEDING=true only for an approved demonstration environment.');

            return;
        }

        $users = collect([
            ['name' => 'Demo Farmer', 'email' => 'farmer@rmais.test', 'role' => 'farmer'],
            ['name' => 'Demo Rice Trader', 'email' => 'trader@rmais.test', 'role' => 'rice_trader'],
            ['name' => 'Demo Consumer', 'email' => 'consumer@rmais.test', 'role' => 'consumer'],
            ['name' => 'Demo Admin', 'email' => 'admin@rmais.test', 'role' => 'admin'],
            ['name' => 'Demo Super Admin', 'email' => 'superadmin@rmais.test', 'role' => 'super_admin'],
        ])->mapWithKeys(fn (array $account) => [
            $account['role'] => User::firstOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => 'password',
                    'role_id' => $roles[$account['role']]->id,
                    'is_active' => true,
                ],
            ),
        ]);

        $varieties = collect([
            ['name' => 'Dry Palay', 'slug' => 'dry-palay', 'category' => 'palay', 'maturity_days' => 110, 'base_price' => 22.10, 'trend' => 0.35],
            ['name' => 'Fresh Palay', 'slug' => 'fresh-palay', 'category' => 'palay', 'maturity_days' => 110, 'base_price' => 18.50, 'trend' => 0.20],
            ['name' => 'RC 160 Palay', 'slug' => 'rc-160-palay', 'category' => 'palay', 'maturity_days' => 110, 'base_price' => 21.60, 'trend' => 0.28],
            ['name' => 'RC 222 Palay', 'slug' => 'rc-222-palay', 'category' => 'palay', 'maturity_days' => 115, 'base_price' => 21.90, 'trend' => 0.18],
            ['name' => 'Regular Milled Rice', 'slug' => 'regular-milled-rice', 'category' => 'milled_rice', 'maturity_days' => null, 'base_price' => 43.50, 'trend' => 0.10],
            ['name' => 'Well-Milled Rice', 'slug' => 'well-milled-rice', 'category' => 'milled_rice', 'maturity_days' => null, 'base_price' => 49.80, 'trend' => 0.18],
            ['name' => 'Jasmine Rice', 'slug' => 'jasmine-rice', 'category' => 'milled_rice', 'maturity_days' => null, 'base_price' => 56.00, 'trend' => 0.25],
            ['name' => 'Black Rice', 'slug' => 'black-rice', 'category' => 'milled_rice', 'maturity_days' => null, 'base_price' => 72.00, 'trend' => -0.12],
            ['name' => 'Masipag Rice', 'slug' => 'masipag-rice', 'category' => 'milled_rice', 'maturity_days' => null, 'base_price' => 61.50, 'trend' => 0.08],
            ['name' => 'Special Rice', 'slug' => 'special-rice', 'category' => 'milled_rice', 'maturity_days' => null, 'base_price' => 64.00, 'trend' => 0.15],
        ])->mapWithKeys(function (array $variety): array {
            $model = RiceVariety::firstOrCreate(
                ['slug' => $variety['slug']],
                [
                    'name' => $variety['name'],
                    'category' => $variety['category'],
                    'maturity_days' => $variety['maturity_days'],
                    'is_active' => true,
                ],
            );

            return [$variety['slug'] => ['model' => $model] + $variety];
        });

        $sources = collect([
            ['key' => 'mill', 'name' => 'Demo M\'lang Rice Mill', 'source_type' => 'rice_mill', 'barangay' => 'Poblacion'],
            ['key' => 'buyer', 'name' => 'Demo Palay Buying Station', 'source_type' => 'buy_and_sell', 'barangay' => 'Poblacion'],
            ['key' => 'retailer_one', 'name' => 'Demo Public Market Rice Stall', 'source_type' => 'retailer', 'barangay' => 'Poblacion'],
            ['key' => 'retailer_two', 'name' => 'Demo Community Rice Store', 'source_type' => 'retailer', 'barangay' => 'Poblacion'],
            ['key' => 'bulletin', 'name' => 'Demo Municipal Price Bulletin', 'source_type' => 'government', 'barangay' => 'Poblacion'],
        ])->mapWithKeys(fn (array $source) => [
            $source['key'] => MarketSource::firstOrCreate(
                ['name' => $source['name'], 'barangay' => $source['barangay']],
                [
                    'source_type' => $source['source_type'],
                    'is_active' => true,
                    'is_demo' => true,
                ],
            ),
        ]);

        $dates = collect([28, 21, 14, 7, 0])
            ->map(fn (int $daysAgo) => now()->subDays($daysAgo)->startOfDay());

        $varieties->each(function (array $variety) use ($dates, $sources, $users): void {
            $sourceKeys = $variety['category'] === 'palay'
                ? ['mill', 'buyer', 'bulletin']
                : ['retailer_one', 'retailer_two', 'bulletin'];

            $dates->each(function ($date, int $dateIndex) use ($variety, $sourceKeys, $sources, $users): void {
                foreach ($sourceKeys as $sourceIndex => $sourceKey) {
                    $price = $variety['base_price']
                        + ($dateIndex * $variety['trend'])
                        + (($sourceIndex - 1) * 0.45);

                    $record = PriceRecord::firstOrCreate(
                        [
                            'rice_variety_id' => $variety['model']->id,
                            'market_source_id' => $sources[$sourceKey]->id,
                            'recorded_on' => $date->toDateString(),
                        ],
                        [
                            'price_per_kg' => round($price, 2),
                            'collection_method' => $sourceKey === 'bulletin' ? 'official_bulletin' : 'in_person',
                            'status' => 'published',
                            'verification_status' => 'pending',
                            'reference_number' => 'DEMO-'.$date->format('Ymd'),
                            'notes' => 'Seeded demonstration record. Replace with verified field data before production use.',
                            'encoded_by_user_id' => $users['admin']->id,
                            'updated_by_user_id' => $users['admin']->id,
                        ],
                    );

                    if ($record->wasRecentlyCreated) {
                        $record->revisions()->create([
                            'actor_user_id' => $users['admin']->id,
                            'action' => 'created',
                            'after_values' => $record->auditSnapshot(),
                            'reason' => 'Deterministic demonstration observation created by the local seeder.',
                        ]);

                        $before = $record->auditSnapshot();
                        $record->update([
                            'verification_status' => 'approved',
                            'verified_by_user_id' => $users['super_admin']->id,
                            'verified_at' => now(),
                            'verification_note' => 'Independent demo-workflow approval. Demonstration values are not official market evidence.',
                        ]);
                        $record->revisions()->create([
                            'actor_user_id' => $users['super_admin']->id,
                            'action' => 'verified',
                            'before_values' => $before,
                            'after_values' => $record->auditSnapshot(),
                            'reason' => 'Independent demo-workflow approval by a different demonstration administrator.',
                        ]);
                    }
                }
            });
        });
    }
}
