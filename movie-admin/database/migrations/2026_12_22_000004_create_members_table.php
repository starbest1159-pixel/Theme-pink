<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// สมาชิกหน้าเว็บ (มาจาก userdetail ของ CodeIgniter)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('first_name', 80);
            $table->string('last_name', 80);
            $table->string('email', 160)->unique();
            $table->string('phone', 20)->nullable();
            $table->date('birthday')->nullable();
            $table->string('gender', 10)->nullable();   // male | female | other
            $table->string('address')->nullable();
            $table->string('password');
            $table->string('status', 20)->default('active'); // active | suspended
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
