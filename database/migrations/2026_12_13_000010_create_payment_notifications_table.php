<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePaymentNotificationsTable extends Migration
{
    public function up()
    {
        Schema::create('payment_notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('payment_id');
            $table->string('transaction_status', 20);
            $table->string('fraud_status', 20)->nullable();
            $table->json('payload');              // body webhook apa adanya
            $table->timestamp('created_at')->nullable(); // append-only: hanya created_at, tanpa updated_at

            $table->index(['payment_id', 'created_at'], 'payment_notifications_payment_created_index');
            $table->foreign('payment_id')->references('id')->on('payments')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('payment_notifications');
    }
}
