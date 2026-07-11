<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('price_records', function (Blueprint $table): void {
            $table->string('active_observation_key')->nullable()->after('recorded_on');
            $table->text('void_reason')->nullable()->after('voided_by_user_id');
        });

        $seen = [];

        DB::table('price_records')
            ->whereNull('voided_at')
            ->where('status', '!=', 'voided')
            ->orderBy('id')
            ->get(['id', 'rice_variety_id', 'market_source_id', 'recorded_on'])
            ->each(function (object $record) use (&$seen): void {
                $key = $record->rice_variety_id.':'.$record->market_source_id.':'.$record->recorded_on;

                if (isset($seen[$key])) {
                    throw new RuntimeException(
                        "Duplicate active price observations {$seen[$key]} and {$record->id} must be resolved before migrating."
                    );
                }

                $seen[$key] = $record->id;
                DB::table('price_records')->where('id', $record->id)->update([
                    'active_observation_key' => $key,
                ]);
            });

        Schema::table('price_records', function (Blueprint $table): void {
            $table->unique('active_observation_key', 'price_records_active_observation_key_unique');
        });

        Schema::create('price_record_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('price_record_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action')->index();
            $table->json('before_values')->nullable();
            $table->json('after_values')->nullable();
            $table->text('reason')->nullable();
            $table->timestamps();

            $table->index(['price_record_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_record_revisions');

        Schema::table('price_records', function (Blueprint $table): void {
            $table->dropUnique('price_records_active_observation_key_unique');
            $table->dropColumn(['active_observation_key', 'void_reason']);
        });
    }
};
