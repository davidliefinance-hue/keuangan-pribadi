<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dpa_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('checkup_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->decimal('inflation_pct', 5, 2)->default(8);
            $table->decimal('return_short_pct', 5, 2)->default(4);
            $table->decimal('return_medium_pct', 5, 2)->default(6);
            $table->decimal('return_long_pct', 5, 2)->default(10);
            $table->unsignedTinyInteger('months_ahead_ready')->default(6);
            $table->decimal('existing_fund', 18, 2)->default(0);
            $table->timestamps();

            $table->unique(['checkup_session_id', 'child_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dpa_plans');
    }
};
