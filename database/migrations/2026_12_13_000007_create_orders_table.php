<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOrdersTable extends Migration
{
    public function up()
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 25)->unique('orders_order_number_unique'); // INV-20261213-K7Q2ZP
            $table->unsignedBigInteger('user_id');
            $table->string('status', 20)->default('pending_payment');
            // pending_payment | paid | processing | shipped | completed | cancelled | expired

            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('shipping_cost')->default(0);
            $table->unsignedBigInteger('total_amount'); // subtotal + shipping_cost

            // Snapshot alamat (disalin dari addresses saat checkout)
            $table->string('recipient_name');
            $table->string('phone', 20);
            $table->string('province', 100);
            $table->string('city', 100);
            $table->string('district', 100)->nullable();
            $table->string('postal_code', 10);
            $table->text('address_line');

            $table->string('courier', 50)->nullable();
            $table->string('tracking_number', 100)->nullable();
            $table->text('notes')->nullable();

            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            // Riwayat pesanan customer, terbaru dulu (juga melayani FK user_id)
            $table->index(['user_id', 'created_at'], 'orders_user_created_index');
            // Admin: filter status, terbaru dulu
            $table->index(['status', 'created_at'], 'orders_status_created_index');
            // Scheduler: cari pending_payment yang sudah lewat batas bayar
            $table->index(['status', 'expires_at'], 'orders_status_expires_index');
            // Dashboard: omzet per rentang tanggal bayar
            $table->index('paid_at', 'orders_paid_at_index');

            $table->foreign('user_id')->references('id')->on('users')->onDelete('restrict');
        });
    }

    public function down()
    {
        Schema::dropIfExists('orders');
    }
}
