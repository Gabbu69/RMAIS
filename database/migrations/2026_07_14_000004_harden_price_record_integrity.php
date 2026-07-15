<?php

use App\Models\PriceRecord;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasDuplicates = DB::table('price_records')
            ->whereNull('voided_at')
            ->where('status', '!=', 'voided')
            ->select('rice_variety_id', 'market_source_id', 'recorded_on')
            ->groupBy('rice_variety_id', 'market_source_id', 'recorded_on')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicates) {
            throw new RuntimeException('Duplicate active price observations must be resolved before integrity keys can be repaired.');
        }

        DB::table('price_records')
            ->whereNull('voided_at')
            ->where('status', '!=', 'voided')
            ->whereNull('active_observation_key')
            ->orderBy('id')
            ->eachById(function (object $record): void {
                DB::table('price_records')->where('id', $record->id)->update([
                    'active_observation_key' => PriceRecord::observationKey(
                        (int) $record->rice_variety_id,
                        (int) $record->market_source_id,
                        $record->recorded_on,
                    ),
                ]);
            }, 100, 'id', 'id');

        $reviewers = DB::table('users')
            ->join('roles', 'roles.id', '=', 'users.role_id')
            ->whereIn('roles.slug', ['admin', 'super_admin'])
            ->where('users.is_active', true)
            ->orderByRaw("CASE WHEN roles.slug = 'super_admin' THEN 0 ELSE 1 END")
            ->orderBy('users.id')
            ->pluck('users.id');

        DB::table('price_records')
            ->join('market_sources', 'market_sources.id', '=', 'price_records.market_source_id')
            ->where('price_records.verification_status', 'approved')
            ->whereNull('price_records.verified_by_user_id')
            ->select([
                'price_records.id',
                'price_records.encoded_by_user_id',
                'price_records.updated_by_user_id',
                'market_sources.is_demo',
            ])
            ->orderBy('price_records.id')
            ->each(function (object $record) use ($reviewers): void {
                $reviewerId = $reviewers->first(fn ($id) => ! in_array((int) $id, array_filter([
                    (int) $record->encoded_by_user_id,
                    (int) $record->updated_by_user_id,
                ]), true));

                if ((bool) $record->is_demo && $reviewerId !== null) {
                    $now = now();
                    $note = 'Integrity repair for deterministic demonstration data. Demo values are not official market evidence.';

                    DB::table('price_records')->where('id', $record->id)->update([
                        'verified_by_user_id' => $reviewerId,
                        'verified_at' => $now,
                        'verification_note' => $note,
                        'updated_at' => $now,
                    ]);

                    DB::table('price_record_revisions')->insert([
                        'price_record_id' => $record->id,
                        'actor_user_id' => $reviewerId,
                        'action' => 'integrity_repaired',
                        'before_values' => json_encode(['verification_status' => 'approved', 'verified_by_user_id' => null]),
                        'after_values' => json_encode(['verification_status' => 'approved', 'verified_by_user_id' => $reviewerId]),
                        'reason' => $note,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    return;
                }

                DB::table('price_records')->where('id', $record->id)->update([
                    'verification_status' => 'pending',
                    'verified_by_user_id' => null,
                    'verified_at' => null,
                    'verification_note' => 'Legacy approval removed because independent verification provenance was unavailable.',
                    'updated_at' => now(),
                ]);
            });

        Schema::table('price_records', function (Blueprint $table): void {
            $table->string('verification_status')->default('pending')->change();
        });
    }

    public function down(): void
    {
        Schema::table('price_records', function (Blueprint $table): void {
            $table->string('verification_status')->default('approved')->change();
        });
    }
};
