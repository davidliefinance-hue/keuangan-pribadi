<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('description', 255);
            $table->enum('need_type', ['kebutuhan', 'keinginan']);
            $table->enum('horizon', ['pendek', 'menengah', 'panjang']);
            $table->enum('nature', ['produktif', 'konsumtif']);
            $table->decimal('amount_today', 18, 2)->default(0);
            $table->decimal('existing_fund', 18, 2)->default(0);
            $table->unsignedSmallInteger('target_months');
            $table->decimal('expected_return_pct', 5, 2)->default(0);
            $table->string('product', 100)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_achieved')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'horizon']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_goals');
    }
};
