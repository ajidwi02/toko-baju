<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCartItemsTable extends Migration
{
    public function up()
    {
        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('product_variant_id');
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->timestamps();

            // Satu varian hanya satu baris per user; juga melayani FK user_id
            $table->unique(['user_id', 'product_variant_id'], 'cart_items_user_variant_unique');
            $table->index('product_variant_id', 'cart_items_product_variant_id_index');

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('product_variant_id')->references('id')->on('product_variants')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('cart_items');
    }
}
