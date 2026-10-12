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
        Schema::create('jivo_chats', function (Blueprint $table) {
            $table->comment('Таблица чатов Jivo');
            $table->id();
            $table->unsignedBigInteger('jivo_chat_id')->unique()->index()->comment('Идентификатор чата в Jivo');
            $table->string('jivo_client_id')->index()->comment('Идентификатор клиента в Jivo');
            $table->foreignId('client_id')->nullable()->constrained('jivo_clients')->nullOnDelete()->comment('Связь с клиентом в нашей базе');
            $table->string('channel_id')->nullable()->comment('Идентификатор канала');
            $table->string('channel_type')->nullable()->comment('Тип канала');
            $table->string('url')->nullable()->comment('Адрес страницы, с которой написал клиент');
            $table->string('status')->default('accepted')->comment('Статус чата');
            $table->timestamp('accepted_at')->nullable()->comment('Время начала чата');
            $table->timestamp('finished_at')->nullable()->comment('Время окончания чата');
            $table->json('meta')->nullable()->comment('Дополнительные параметры');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Откатывает миграцию.
     */
    public function down(): void
    {
        Schema::dropIfExists('jivo_chats');
    }
};
