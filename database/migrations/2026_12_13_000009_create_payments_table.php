<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePaymentsTable extends Migration
{
    public function up()
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->string('gateway', 30)->default('midtrans');
            $table->string('gateway_order_id', 50)->unique('payments_gateway_order_id_unique');
            $table->string('snap_token')->nullable();
            $table->string('transaction_id', 100)->nullable();   // dari Midtrans
            $table->string('payment_type', 50)->nullable();      // bank_transfer, gopay, qris, dst.
            $table->unsignedBigInteger('gross_amount');
            $table->string('status', 20)->default('pending');
            // pending | settlement | capture | deny | cancel | expire | failure | refund
            $table->timestamp('transaction_time')->nullable();
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();

            $table->index('order_id', 'payments_order_id_index');
            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('payments');
    }
}
