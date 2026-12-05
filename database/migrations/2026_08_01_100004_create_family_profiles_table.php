<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('family_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('husband_name', 100)->nullable();
            $table->unsignedTinyInteger('husband_age')->nullable();
            $table->string('wife_name', 100)->nullable();
            $table->unsignedTinyInteger('wife_age')->nullable();
            $table->unsignedTinyInteger('retirement_age')->default(55);
            $table->unsignedTinyInteger('life_expectancy')->default(75);
            $table->decimal('husband_income_monthly', 18, 2)->default(0);
            $table->decimal('wife_income_monthly', 18, 2)->default(0);
            $table->decimal('other_income_monthly', 18, 2)->default(0);
            $table->date('dps_start_date')->nullable();
            $table->date('dpa_start_date')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('family_profiles');
    }
};
