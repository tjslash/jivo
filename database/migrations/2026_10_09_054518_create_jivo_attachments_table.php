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
        Schema::create('jivo_attachments', function (Blueprint $table) {
            $table->comment('Прикрепленные файлы');

            $table->id();
            $table->foreignId('jivo_message_id')->index()->constrained('jivo_messages')->comment('Идентификатор сообщения');
            $table->enum('type', ['VIDEO', 'PHOTO', 'AUDIO', 'VOICE', 'DOCUMENT', 'STICKER'])->index()->comment('Тип файла');
            $table->string('url')->comment('Ссылка на файл');
            $table->string('preview_url')->nullable()->comment('Ссыдка на превью файла');
            $table->string('mime_type', 128)->nullable()->comment('MIME');
            $table->unsignedBigInteger('size')->comment('Размер в байтах');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jivo_attachments');
    }
};
