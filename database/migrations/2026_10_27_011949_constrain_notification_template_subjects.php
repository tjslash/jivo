<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ограничивает темы шаблонов значениями перечисления.
     */
    public function up(): void
    {
        $subjects = [
            'Новый чат',
            'Напоминание о неотвеченном чате',
            'Системой назначен новый менеджер',
        ];

        DB::table('notification_templates')
            ->where(function (Builder $query) use ($subjects): void {
                $query->whereNull('subject')
                    ->orWhereNotIn('subject', $subjects);
            })
            ->update(['subject' => 'Новый чат']);

        Schema::table('notification_templates', function (Blueprint $table) use ($subjects): void {
            $table->enum('subject', $subjects)->comment('Тема оповещения')->change();
        });
    }

    /**
     * Возвращает столбец темы к строковому типу.
     */
    public function down(): void
    {
        Schema::table('notification_templates', function (Blueprint $table): void {
            $table->string('subject')->nullable()->comment('Тема')->change();
        });
    }
};
