<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('farmer_sale_outcomes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rice_variety_id')->constrained()->restrictOnDelete();
            $table->foreignId('market_source_id')->nullable()->constrained()->nullOnDelete();
            $table->date('sold_on');
            $table->decimal('weight_kg', 10, 2);
            $table->decimal('price_per_kg', 8, 2);
            $table->decimal('transport_cost', 10, 2)->default(0);
            $table->decimal('other_deductions', 10, 2)->default(0);
            $table->decimal('net_income', 12, 2);
            $table->string('advice_action')->nullable();
            $table->boolean('followed_advice')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'sold_on']);
            $table->index(['rice_variety_id', 'sold_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('farmer_sale_outcomes');
    }
};
