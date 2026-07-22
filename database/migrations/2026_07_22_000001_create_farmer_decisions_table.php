<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('farmer_decisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rice_variety_id')->constrained()->restrictOnDelete();
            $table->foreignId('market_source_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('decided_at');
            $table->decimal('weight_kg', 10, 2);
            $table->decimal('price_per_kg', 8, 2);
            $table->decimal('transport_cost', 10, 2)->default(0);
            $table->decimal('other_deductions', 10, 2)->default(0);
            $table->decimal('estimated_net_income', 12, 2);
            $table->string('advice_action')->nullable();
            $table->string('advice_code', 50)->nullable();
            $table->string('advice_confidence')->nullable();
            $table->string('algorithm_version', 100);
            $table->string('calculation_version', 64);
            $table->string('data_scope', 20);
            $table->date('evidence_date')->nullable();
            $table->json('evidence_snapshot');
            $table->boolean('research_consent')->default(false);
            $table->string('research_consent_version', 50)->nullable();
            $table->timestamp('research_consented_at')->nullable();
            $table->timestamp('research_consent_withdrawn_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'decided_at']);
            $table->index(['rice_variety_id', 'decided_at']);
        });

        Schema::table('farmer_sale_outcomes', function (Blueprint $table): void {
            $table->foreignId('farmer_decision_id')
                ->nullable()
                ->constrained('farmer_decisions')
                ->nullOnDelete();
            $table->boolean('decision_was_saved_before_sale')->default(false);
            $table->string('decision_attestation_version', 50)->nullable();
            $table->boolean('costs_confirmed')->default(false);
            $table->string('actual_source_data_scope', 20)->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('void_reason')->nullable();
        });

        DB::table('farmer_sale_outcomes')->update([
            'net_income' => DB::raw('ROUND((weight_kg * price_per_kg) - transport_cost - other_deductions, 2)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('farmer_sale_outcomes', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('farmer_decision_id');
            $table->dropConstrainedForeignId('voided_by_user_id');
            $table->dropColumn(['decision_was_saved_before_sale', 'decision_attestation_version', 'costs_confirmed', 'actual_source_data_scope']);
            $table->dropColumn(['voided_at', 'void_reason']);
        });

        // Signed net values are intentionally retained because the prior zero floor hid losses.

        Schema::dropIfExists('farmer_decisions');
    }
};
