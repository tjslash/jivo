<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Выполняет миграцию.
     */
    public function up(): void
    {
        Schema::table('jivo_messages', function (Blueprint $table) {
            $table->enum('direction', ['incoming', 'outgoing', 'system'])
                ->comment('Направление: incoming от клиента, outgoing от оператора, system системное')
                ->change();
        });
    }

    /**
     * Откатывает миграцию без удаления сохранённых системных сообщений.
     */
    public function down(): void
    {
        if (DB::table('jivo_messages')->where('direction', 'system')->exists()) {
            throw new RuntimeException('Нельзя удалить направление system, пока в базе есть системные сообщения.');
        }

        Schema::table('jivo_messages', function (Blueprint $table) {
            $table->enum('direction', ['incoming', 'outgoing'])
                ->comment('Направление: incoming от клиента, outgoing от оператора')
                ->change();
        });
    }
};
