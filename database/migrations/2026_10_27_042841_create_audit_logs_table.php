<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Выполняет миграцию. */
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 191)->comment('Действие пользователя');
            $table->nullableMorphs('entity');
            $table->json('payload')->nullable()->comment('Данные');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['created_at', 'id']);
            $table->index(['user_id', 'created_at']);
            $table->index(['department_id', 'created_at']);
            $table->index(['action', 'created_at']);
        });
    }

    /** Откатывает миграцию. */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
