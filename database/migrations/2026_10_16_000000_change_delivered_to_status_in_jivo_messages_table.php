<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Выполняет миграцию. */
    public function up(): void
    {
        Schema::table('jivo_messages', function (Blueprint $table) {
            $table->string('status')->default('sended')->index()->comment('Статус сообщения: sended, delivered, seen');
        });

        DB::table('jivo_messages')->where('delivered', true)->update(['status' => 'delivered']);

        Schema::table('jivo_messages', function (Blueprint $table) {
            $table->dropIndex(['delivered']);
            $table->dropColumn('delivered');
        });
    }

    /** Откатывает миграцию. */
    public function down(): void
    {
        Schema::table('jivo_messages', function (Blueprint $table) {
            $table->boolean('delivered')->default(false)->index()->comment('Статус доставки сообщения');
        });

        DB::table('jivo_messages')->whereIn('status', ['delivered', 'seen'])->update(['delivered' => true]);

        Schema::table('jivo_messages', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn('status');
        });
    }
};
