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
        Schema::table('jivo_messages', function (Blueprint $table): void {
            $table->boolean('delivered')
                ->default(true)
                ->after('direction')
                ->index()
                ->comment('Признак успешной доставки сообщения в Jivo');
        });
    }

    /**
     * Откатывает миграцию.
     */
    public function down(): void
    {
        Schema::table('jivo_messages', function (Blueprint $table): void {
            $table->dropColumn('delivered');
        });
    }
};
