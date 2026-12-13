<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOrderItemsTable extends Migration
{
    public function up()
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('product_id');         // denormalisasi sengaja: laporan per produk tanpa join
            $table->unsignedBigInteger('product_variant_id');
            $table->string('product_name');                   // snapshot
            $table->string('sku', 50);                        // snapshot
            $table->string('size', 10);                       // snapshot
            $table->string('color', 30);                      // snapshot
            $table->unsignedBigInteger('price');              // harga satuan saat checkout
            $table->unsignedSmallInteger('quantity');
            $table->unsignedBigInteger('subtotal');           // price * quantity
            $table->timestamps();

            $table->index('order_id', 'order_items_order_id_index');
            $table->index('product_id', 'order_items_product_id_index');
            $table->index('product_variant_id', 'order_items_product_variant_id_index');

            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('restrict');
            $table->foreign('product_variant_id')->references('id')->on('product_variants')->onDelete('restrict');
        });
    }

    public function down()
    {
        Schema::dropIfExists('order_items');
    }
}
