<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('farmer_plantings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rice_variety_id')->constrained()->restrictOnDelete();
            $table->string('farm_name', 100);
            $table->string('barangay', 100)->nullable();
            $table->date('planting_date');
            $table->date('estimated_harvest');
            $table->date('window_start');
            $table->date('window_end');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'planting_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('farmer_plantings');
    }
};
