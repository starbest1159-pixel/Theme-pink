<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// คำสั่งซื้อ/เช่าหนัง (มาจาก booksdetail ของ CI และ order ของ myshop)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_no', 30)->unique();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('movie_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bank_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 10)->default('rent');           // rent | buy
            $table->decimal('amount', 10, 2)->default(0);
            $table->string('status', 20)->default('pending');      // pending | paid | cancelled | refunded
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expires_at')->nullable();           // วันหมดสิทธิ์ดู (กรณีเช่า)
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['status', 'paid_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
