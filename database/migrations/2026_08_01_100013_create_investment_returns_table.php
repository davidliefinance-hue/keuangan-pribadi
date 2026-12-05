<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('investment_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('checkup_session_id')->constrained()->cascadeOnDelete();
            $table->string('asset_name', 100);
            $table->decimal('asset_value', 18, 2)->default(0);
            $table->decimal('yearly_return_amount', 18, 2)->default(0);
            $table->enum('return_type', ['bunga', 'kupon', 'kenaikan_nab', 'capital_gain', 'hasil_sewa', 'laba_bersih', 'lainnya'])->default('lainnya');
            $table->enum('suggestion', ['jual', 'beli', 'tahan'])->nullable();
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index('checkup_session_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investment_returns');
    }
};
