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
        Schema::create('jivo_clients', function (Blueprint $table) {
            $table->comment('Таблица клиентов Jivo');
            $table->id();

            // Информация о клиенте
            $table->string('jivo_client_id')->unique()->index()->comment('ID клиента в Jivo');
            $table->string('name')->nullable()->comment('Имя клиента');
            $table->string('email')->nullable()->comment('Email клиента');
            $table->string('phone')->nullable()->comment('Телефон клиента');
            $table->text('description')->nullable()->comment('Описание клиента');
            $table->unsignedInteger('chats_count')->default(0)->comment('Количество чатов');

            // Ответственный оператор
            $table->unsignedBigInteger('assigned_agent_id')->nullable()->comment('ID ответственного оператора');
            $table->string('assigned_agent_name')->nullable()->comment('Имя ответственного оператора');
            $table->string('assigned_agent_email')->nullable()->comment('Email ответственного оператора');

            // Мета-данные
            $table->json('meta')->nullable()->comment('Мета-данные клиента');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jivo_clients');
    }
};
