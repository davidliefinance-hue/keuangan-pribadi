<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('telegram_chat_id', 32)->nullable()->unique()->after('active_until');
            $table->string('telegram_link_code', 16)->nullable()->after('telegram_chat_id');
        });

        // Draft percakapan bot per chat: satu transaksi yang sedang disusun.
        Schema::create('telegram_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('chat_id', 32)->unique();
            $table->string('step', 20)->default('amount');
            $table->decimal('amount', 18, 2)->nullable();
            $table->string('trx_type', 10)->nullable();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date')->nullable();
            $table->text('ocr_text')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telegram_drafts');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['telegram_chat_id', 'telegram_link_code']);
        });
    }
};
