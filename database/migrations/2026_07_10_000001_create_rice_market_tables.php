<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rice_varieties', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('category')->index();
            $table->unsignedSmallInteger('maturity_days')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('market_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('source_type')->index();
            $table->string('barangay');
            $table->string('address')->nullable();
            $table->string('contact_person')->nullable();
            $table->string('contact_number', 30)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_demo')->default(false);
            $table->timestamps();

            $table->unique(['name', 'barangay']);
        });

        Schema::create('price_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rice_variety_id')->constrained()->restrictOnDelete();
            $table->foreignId('market_source_id')->constrained()->restrictOnDelete();
            $table->decimal('price_per_kg', 8, 2);
            $table->date('recorded_on')->index();
            $table->string('collection_method')->default('in_person');
            $table->string('status')->default('published')->index();
            $table->string('reference_number')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('encoded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(
                ['rice_variety_id', 'market_source_id', 'recorded_on'],
                'price_record_source_variety_date_index'
            );
            $table->index(['rice_variety_id', 'recorded_on']);
            $table->index(['market_source_id', 'recorded_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_records');
        Schema::dropIfExists('market_sources');
        Schema::dropIfExists('rice_varieties');
    }
};
