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
        Schema::create('distribution_rules', function (Blueprint $table) {
            $table->comment('Правила для распределения сообщений');
        
            $table->id();
            $table->foreignId('department_id')->nullable()->index()->constrained('departments')->nullOnDelete()->comment('Отдел');
            $table->string('name')->comment('Название');
            $table->json('conditions')->comment('Условия');
            $table->json('actions')->comment('Действия');
            $table->longText('ai_description')->nullable()->comment('Промт для AI');
            $table->boolean('is_active')->default(true)->index()->comment('Активно');
            $table->integer('priority')->default(0)->index()->comment('Приоритет');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('distribution_rules');
    }
};
