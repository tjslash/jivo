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
        Schema::table('jivo_chats', function (Blueprint $table) {
            $table->text('page_url')
                ->nullable()
                ->comment('URL страницы, с которой пришел клиент')
                ->change();
            $table->text('page_title')
                ->nullable()
                ->comment('Заголовок страницы, с которой пришел клиент')
                ->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jivo_chats', function (Blueprint $table) {
            $table->string('page_url')
                ->nullable()
                ->comment('URL страницы, с которой пришел клиент')
                ->change();
            $table->string('page_title')
                ->nullable()
                ->comment('Заголовок страницы, с которой пришел клиент')
                ->change();
        });
    }
};
