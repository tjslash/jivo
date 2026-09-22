<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Выполняет миграцию.
     */
    public function up(): void
    {
        Schema::create('jivo_messages', function (Blueprint $table) {
            $table->comment('Таблица сообщений Jivo');
            $table->id();

            $table->foreignId('jivo_chat_id')
                ->constrained('jivo_chats')
                ->cascadeOnDelete()
                ->comment('Связь с чатом в нашей базе');

            $table->string('jivo_message_id')
                ->unique()
                ->index()
                ->comment('Уникальный ID сообщения в Jivo');

            $table->string('type')
                ->default('text')
                ->comment('Тип сообщения: text, image, file, video, audio, location и т.д.');

            $table->text('text')
                ->nullable()
                ->comment('Текст сообщения для типа text');

            $table->string('attachment_url')
                ->nullable()
                ->comment('URL вложения для нетекстовых сообщений');

            $table->enum('direction', ['incoming', 'outgoing'])
                ->index()
                ->comment('Направление: incoming от клиента, outgoing от оператора');

            $table->string('sender_id')
                ->nullable()
                ->index()
                ->comment('ID отправителя в Jivo');

            $table->string('sender_name')
                ->nullable()
                ->comment('Имя отправителя');

            $table->unsignedBigInteger('agent_id')
                ->nullable()
                ->index()
                ->comment('ID оператора в Jivo');

            $table->unsignedBigInteger('timestamp')
                ->index()
                ->comment('Временная метка сообщения в формате Unix timestamp');

            $table->json('meta')
                ->nullable()
                ->comment('Дополнительные данные сообщения из Jivo');

            $table->timestamps();

            $table->index(['jivo_chat_id', 'timestamp']);
        });
    }

    /**
     * Откатывает миграцию.
     */
    public function down(): void
    {
        Schema::dropIfExists('jivo_messages');
    }
};
