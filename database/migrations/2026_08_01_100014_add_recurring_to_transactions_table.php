<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            // Seri biaya berulang: total dibagi rata N bulan; baris satu seri
            // berbagi recurring_group yang sama (UUID).
            $table->char('recurring_group', 36)->nullable()->after('note');
            $table->unsignedTinyInteger('recurring_months')->nullable()->after('recurring_group');
            $table->unsignedTinyInteger('recurring_index')->nullable()->after('recurring_months');

            $table->index(['user_id', 'recurring_group']);
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'recurring_group']);
            $table->dropColumn(['recurring_group', 'recurring_months', 'recurring_index']);
        });
    }
};
