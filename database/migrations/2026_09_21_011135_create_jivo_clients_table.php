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
            $table->unsignedBigInteger('joomla_client_id')->nullable()->comment('Идентификатор клиента в CRM');
            $table->string('jivo_client_id')->unique()->index()->comment('Идентификатор клиента в Jivo');
            $table->string('name')->nullable()->comment('Имя клиента');
            $table->string('email')->nullable()->comment('E-mail клиента');
            $table->string('phone', 32)->nullable()->comment('Телефон клиента');
            $table->string('city', 32)->nullable()->comment('Город клиента');
            $table->text('description')->nullable()->comment('Описание клиента');
            $table->boolean('has_contacts')->default(false)->comment('Указаны ли у пользователя контактные данные');
            $table->json('meta')->nullable()->comment('Дополнительные параметры');
            $table->timestamps();
            $table->softDeletes();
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
