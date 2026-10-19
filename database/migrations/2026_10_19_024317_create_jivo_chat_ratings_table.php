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
        Schema::create('jivo_chat_ratings', function (Blueprint $table) {
            $table->comment('Оценки чатов Jivo');
            $table->id();
            $table->string('jivo_rating_id')->unique()->comment('Идентификатор оценки в Jivo');
            $table->foreignId('jivo_chat_id')
                ->comment('Идентификатор чата в Jivo')
                ->constrained('jivo_chats', 'jivo_chat_id')
                ->cascadeOnDelete();
            $table->enum('rating', ['bad', 'badnormal', 'normal', 'goodnormal', 'good'])
                ->comment('Оценка клиента');
            $table->text('comment')->nullable()->comment('Комментарий клиента к оценке');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jivo_chat_ratings');
    }
};
