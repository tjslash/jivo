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
        Schema::create('notification_settings', function (Blueprint $table) {
            $table->comment('Настройки уведомлений пользователя');
            $table->id();
            $table->foreignId('user_id')->index()->constrained('users')->cascadeOnUpdate()->comment('Пользователь');
            $table->enum('channel', ['sms', 'telegram', 'max', 'email', 'push'])->index()->comment('Канал');
            $table->string('address')->nullable()->comment('Адрес для доставки уведомления');
            $table->boolean('is_active')->default(true)->index()->comment('Активен');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notification_settings');
    }
};
