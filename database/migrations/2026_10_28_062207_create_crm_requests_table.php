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
        Schema::create('crm_requests', function (Blueprint $table) {
            $table->comment('Обращения, созданные менеджерами в CRM');
            $table->id();
            $table->foreignId('chat_id')->comment('Чат, из которого создано обращение')->constrained('jivo_chats')->cascadeOnDelete();
            $table->foreignId('client_id')->nullable()->comment('Клиент Jivo')->constrained('jivo_clients')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->comment('Менеджер, создавший обращение')->constrained('users')->nullOnDelete();
            $table->string('phone', 32)->comment('Телефон');
            $table->string('name')->comment('Имя');
            $table->string('title')->comment('Заголовок обращения');
            $table->string('city')->nullable()->comment('Город');
            $table->string('email')->nullable()->comment('E-mail');
            $table->text('comment')->nullable()->comment('Комментарий');
            $table->string('status', 16)->default('pending')->index()->comment('Статус отправки в CRM');
            $table->unsignedSmallInteger('response_status')->nullable()->comment('HTTP-код ответа CRM');
            $table->json('response')->nullable()->comment('Ответ CRM');
            $table->text('error')->nullable()->comment('Описание ошибки отправки');
            $table->timestamp('sent_at')->nullable()->comment('Время успешной отправки');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('crm_requests');
    }
};
