<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Выполняет миграцию. */
    public function up(): void
    {
        Schema::create('bot_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('chat_id')->unique()->constrained('jivo_chats')->cascadeOnDelete();
            $table->string('conversation_id', 36)->nullable()->index()->comment('Идентификатор диалога в CRM');
            $table->string('state', 32)->default('discovery')->index()->comment('Состояние диалога');
            $table->json('context')->nullable()->comment('Контекст диалога');
            $table->string('last_intent', 64)->nullable()->comment('Последний распознанный интент');
            $table->timestamp('escalated_at')->nullable()->comment('Время эскалации диалога');
            $table->timestamps();
        });
    }

    /** Откатывает миграцию. */
    public function down(): void
    {
        Schema::dropIfExists('bot_sessions');
    }
};
