<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('checkup_session_id')->constrained()->cascadeOnDelete();
            $table->enum('variant', ['sejak_awal', 'tahun_ini']);
            $table->string('asset_name', 100);
            $table->decimal('initial_amount', 18, 2)->default(0);
            $table->decimal('top_up_amount', 18, 2)->default(0);
            $table->unsignedSmallInteger('purchase_year')->nullable();
            $table->decimal('duration_years', 5, 2)->nullable();
            $table->decimal('expected_return_pct', 5, 2)->default(0);
            $table->decimal('current_value', 18, 2)->default(0);
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['checkup_session_id', 'variant']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_allocations');
    }
};
