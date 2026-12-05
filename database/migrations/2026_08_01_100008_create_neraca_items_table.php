<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('neraca_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('checkup_session_id')->constrained()->cascadeOnDelete();
            $table->enum('side', ['asset', 'liability']);
            $table->enum('bucket', ['likuid', 'arus_kas_plus', 'arus_kas_minus'])->nullable();
            $table->string('name', 100);
            $table->decimal('amount', 18, 2)->default(0);
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['checkup_session_id', 'side', 'bucket']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('neraca_items');
    }
};
