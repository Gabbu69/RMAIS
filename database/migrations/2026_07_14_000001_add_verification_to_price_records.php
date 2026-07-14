<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('price_records', function (Blueprint $table): void {
            $table->string('verification_status')->default('approved')->after('status')->index();
            $table->foreignId('verified_by_user_id')->nullable()->after('verification_status')->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable()->after('verified_by_user_id');
            $table->text('verification_note')->nullable()->after('verified_at');
        });
    }

    public function down(): void
    {
        Schema::table('price_records', function (Blueprint $table): void {
            $table->dropForeign(['verified_by_user_id']);
            $table->dropIndex(['verification_status']);
            $table->dropColumn([
                'verification_status',
                'verified_by_user_id',
                'verified_at',
                'verification_note',
            ]);
        });
    }
};
