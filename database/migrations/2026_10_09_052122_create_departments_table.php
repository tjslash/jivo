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
        Schema::create('departments', function (Blueprint $table) {
            $table->comment('Отделы');
            $table->id();
            $table->string('name')->comment('Название отдела');
            $table->string('slug')->index()->unique()->comment('Алиас');
            $table->foreignId('rop_id')->index()->nullable()->constrained('users')->nullOnDelete()->comment('Руководитель отдела');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('departments');
    }
};
