<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dps_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('checkup_session_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('monthly_cost_now', 18, 2)->default(0);
            $table->unsignedTinyInteger('current_age')->default(30);
            $table->unsignedTinyInteger('retirement_age')->default(55);
            $table->unsignedTinyInteger('life_expectancy')->default(75);
            $table->decimal('current_savings', 18, 2)->default(0);
            $table->decimal('inflation_pct', 5, 2)->default(6);
            $table->decimal('return_pct', 5, 2)->default(10);
            $table->decimal('cost_reduction_pct', 5, 2)->default(20);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dps_plans');
    }
};
