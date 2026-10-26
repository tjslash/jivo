<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Выполняет миграцию. */
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->unsignedInteger('acceptance_timeout_seconds')
                ->default(30)
                ->comment('Таймаут принятия чата в секундах');
            $table->unsignedInteger('manager_search_retries')
                ->default(2)
                ->comment('Количество повторных поисков менеджера');
        });
    }

    /** Откатывает миграцию. */
    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->dropColumn(['acceptance_timeout_seconds', 'manager_search_retries']);
        });
    }
};
