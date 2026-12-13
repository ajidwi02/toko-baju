<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProductVariantsTable extends Migration
{
    public function up()
    {
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->string('sku', 50)->unique('product_variants_sku_unique');
            $table->string('size', 10);   // S, M, L, XL, dst.
            $table->string('color', 30);
            $table->unsignedInteger('stock')->default(0); // UNSIGNED: stok tidak bisa minus
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Mencegah varian ganda sekaligus melayani FK product_id (kolom paling kiri)
            $table->unique(['product_id', 'size', 'color'], 'product_variants_unique_combo');

            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('product_variants');
    }
}
