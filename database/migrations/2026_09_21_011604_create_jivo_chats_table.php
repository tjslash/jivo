<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('jivo_chats', function (Blueprint $table) {
            $table->comment('Таблица чатов Jivo');
            $table->id();

            // ID чата из Jivo
            $table->unsignedBigInteger('jivo_chat_id')->unique()->index()->comment('ID чата в Jivo');

            // Связь с клиентом в нашей базе
            $table->foreignId('jivo_client_id')->nullable()->constrained('jivo_clients')->nullOnDelete()->comment('Связь с клиентом в нашей базе');

            // Информация о странице, с которой пришел клиент
            $table->string('page_url')->nullable()->comment('URL страницы, с которой пришел клиент');
            $table->string('page_title')->nullable()->comment('Заголовок страницы, с которой пришел клиент');

            // UTM-метки
            $table->string('utm_source')->nullable()->comment('UTM источник трафика');
            $table->string('utm_campaign')->nullable()->comment('UTM кампания');
            $table->string('utm_medium')->nullable()->comment('UTM канал');
            $table->string('utm_content')->nullable()->comment('UTM содержание');
            $table->string('utm_term')->nullable()->comment('UTM ключевое слово');

            // Гео-данные
            $table->string('geo_country')->nullable()->comment('Страна');
            $table->string('geo_city')->nullable()->comment('Город');
            $table->string('geo_ip')->nullable()->comment('IP-адрес');

            // Оператор, принявший чат
            $table->unsignedBigInteger('agent_id')->nullable()->comment('ID оператора');
            $table->string('agent_name')->nullable()->comment('Имя оператора');
            $table->string('agent_email')->nullable()->comment('Email оператора');

            // Статус: 'accepted', 'finished' и т.д.
            $table->string('status')->default('accepted');

            // Время начала/окончания
            $table->timestamp('accepted_at')->nullable()->comment('Время начала чата');
            $table->timestamp('finished_at')->nullable()->comment('Время окончания чата');

            $table->json('meta')->nullable()->comment('Мета-данные чата');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jivo_chats');
    }
};
