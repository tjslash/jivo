<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Приводит связи Jivo к внутренним ключам и разрешает несколько чатов клиента.
     */
    public function up(): void
    {
        if (Schema::hasColumn('jivo_clients', 'id') && ! Schema::hasColumn('jivo_clients', 'client_id')) {
            Schema::table('jivo_chats', function (Blueprint $table): void {
                $table->dropForeign(['client_id']);
            });

            Schema::table('jivo_clients', function (Blueprint $table): void {
                $table->renameColumn('id', 'client_id');
            });

            Schema::table('jivo_chats', function (Blueprint $table): void {
                $table->foreign('client_id')
                    ->references('client_id')
                    ->on('jivo_clients')
                    ->nullOnDelete();
            });
        }

        Schema::table('jivo_chats', function (Blueprint $table): void {
            $table->dropUnique('jivo_chats_jivo_client_id_unique');
            $table->index('jivo_client_id');
            $table->text('url')->nullable()->change();
        });

        DB::table('jivo_chats')
            ->whereNotNull('client_id')
            ->update([
                'jivo_client_id' => DB::raw(
                    '(select jivo_client_id from jivo_clients where jivo_clients.client_id = jivo_chats.client_id)',
                ),
            ]);

        DB::table('jivo_messages')
            ->update([
                'jivo_chat_id' => DB::raw(
                    '(select jivo_chat_id from jivo_chats where jivo_chats.id = jivo_messages.chat_id)',
                ),
            ]);

        Schema::table('jivo_messages', function (Blueprint $table): void {
            if (! Schema::hasColumn('jivo_messages', 'jivo_message_id')) {
                $table->string('jivo_message_id')->nullable()->index();
            }

            if (! Schema::hasColumn('jivo_messages', 'delivered')) {
                $table->boolean('delivered')->nullable();
            }
        });
    }

    /**
     * Возвращает схему к прежним ключам, если данные допускают откат.
     */
    public function down(): void
    {
        if (DB::table('jivo_chats')->whereNull('url')->exists()) {
            throw new RuntimeException('Нельзя сделать URL чата обязательным: в таблице есть пустые значения.');
        }

        if (DB::table('jivo_chats')->whereRaw('length(url) > 255')->exists()) {
            throw new RuntimeException('Нельзя ограничить URL чата 255 символами: в таблице есть более длинные значения.');
        }

        if (DB::table('jivo_chats')
            ->selectRaw('COALESCE(CAST(client_id AS CHAR), jivo_client_id)')
            ->groupByRaw('COALESCE(CAST(client_id AS CHAR), jivo_client_id)')
            ->havingRaw('COUNT(*) > 1')
            ->exists()) {
            throw new RuntimeException('Нельзя вернуть уникальность jivo_client_id: у клиента есть несколько чатов.');
        }

        if (DB::table('jivo_messages')
            ->whereNotNull('jivo_message_id')
            ->orWhereNotNull('delivered')
            ->exists()) {
            throw new RuntimeException('Нельзя откатить миграцию: в сообщениях сохранены новые данные доставки.');
        }

        Schema::table('jivo_messages', function (Blueprint $table): void {
            $table->dropColumn(['jivo_message_id', 'delivered']);
        });

        DB::table('jivo_messages')
            ->update(['jivo_chat_id' => DB::raw('chat_id')]);

        DB::table('jivo_chats')
            ->whereNotNull('client_id')
            ->update(['jivo_client_id' => DB::raw('CAST(client_id AS CHAR)')]);

        Schema::table('jivo_chats', function (Blueprint $table): void {
            $table->dropIndex('jivo_chats_jivo_client_id_index');
            $table->unique('jivo_client_id');
            $table->string('url')->nullable(false)->change();
            $table->dropForeign(['client_id']);
        });

        if (Schema::hasColumn('jivo_clients', 'client_id') && ! Schema::hasColumn('jivo_clients', 'id')) {
            Schema::table('jivo_clients', function (Blueprint $table): void {
                $table->renameColumn('client_id', 'id');
            });

            Schema::table('jivo_chats', function (Blueprint $table): void {
                $table->foreign('client_id')
                    ->references('id')
                    ->on('jivo_clients')
                    ->nullOnDelete();
            });
        }
    }
};
