<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dpa_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dpa_plan_id')->constrained()->cascadeOnDelete();
            $table->enum('level', ['tk', 'sd', 'smp', 'smu', 's1', 's2']);
            $table->unsignedTinyInteger('entry_age_years');
            $table->decimal('uang_pangkal', 18, 2)->default(0);
            $table->decimal('insurance_value', 18, 2)->default(0);
            $table->timestamps();

            $table->unique(['dpa_plan_id', 'level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dpa_levels');
    }
};
