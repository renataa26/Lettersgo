<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $t) {
            $t->string('sender', 80)->nullable()->change();   // transaksi Midtrans tidak punya pengirim/bukti manual
            $t->string('proof')->nullable()->change();
        });
        Schema::table('payments', function (Blueprint $t) {
            $t->string('order_id', 64)->nullable()->unique();
            $t->string('snap_token')->nullable();
            $t->string('transaction_id', 64)->nullable();
            $t->string('payment_type', 30)->nullable();
            $t->string('gateway_status', 20)->nullable();
        });
    }
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $t) {
            $t->dropUnique(['order_id']);
            $t->dropColumn(['order_id','snap_token','transaction_id','payment_type','gateway_status']);
        });
    }
};
