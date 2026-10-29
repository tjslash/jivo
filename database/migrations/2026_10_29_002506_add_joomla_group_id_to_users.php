<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Выполняет миграцию. */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('joomla_group_id')->after('joomla_user_id')->nullable()->default(null)->comment('Идентификатор группы пользователя');
        });
    }

    /** Откатывает миграцию. */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['joomla_group_id']);
        });
    }
};
