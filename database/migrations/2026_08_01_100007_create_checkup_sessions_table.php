<?php

use App\Support\LegacyNames;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Instalasi lama memakai nama tabel versi terdahulu — migrasi
        // 2026_08_05_100003 yang mengganti namanya, jadi lewati pembuatan di sini.
        if (Schema::hasTable('checkup_sessions') || Schema::hasTable(LegacyNames::SESSION_TABLE)) {
            return;
        }

        Schema::create('checkup_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->string('label', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checkup_sessions');
    }
};
