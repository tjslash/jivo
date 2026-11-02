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
        Schema::create('catalog_items', function (Blueprint $table) {
            $table->id();
            $table->string('offer_id')->unique();
            $table->string('url', 1000);
            $table->unsignedBigInteger('price')->nullable();
            $table->string('currency', 8)->nullable();
            $table->string('category_id')->nullable()->index();
            $table->string('name', 1000);
            $table->text('description')->nullable();
            $table->json('pictures')->nullable();
            $table->string('barcode')->nullable();
            $table->text('search_text');
            $table->timestamp('synced_at')->nullable()->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('catalog_items');
    }
};
