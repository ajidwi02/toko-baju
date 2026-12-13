<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProductsTable extends Migration
{
    public function up()
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id');
            $table->string('name');
            $table->string('slug', 280)->unique('products_slug_unique');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price'); // Rupiah utuh, contoh: 149000
            $table->unsignedSmallInteger('weight_gram')->default(250);
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->timestamps();

            // Katalog per kategori, terbaru dulu (sekaligus melayani FK category_id)
            $table->index(['category_id', 'is_active', 'created_at'], 'products_category_active_created_index');
            // Beranda / semua produk aktif, terbaru dulu
            $table->index(['is_active', 'created_at'], 'products_active_created_index');

            $table->foreign('category_id')->references('id')->on('categories')->onDelete('restrict');
        });
    }

    public function down()
    {
        Schema::dropIfExists('products');
    }
}
