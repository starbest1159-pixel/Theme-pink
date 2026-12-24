<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BankController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DuplicateCheckController;
use App\Http\Controllers\GenreController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MovieController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/check-duplicate', DuplicateCheckController::class)->name('check-duplicate');

    // โปรไฟล์ของตัวเอง
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // คอนเทนต์
    Route::get('movies/export', [MovieController::class, 'export'])->name('movies.export');
    Route::resource('movies', MovieController::class);
    Route::resource('genres', GenreController::class)->except('show');
    Route::resource('news', NewsController::class)->except('show');

    // ลูกค้าและการเงิน
    Route::get('members/export', [MemberController::class, 'export'])->name('members.export');
    Route::resource('members', MemberController::class);

    Route::get('orders/export', [OrderController::class, 'export'])->name('orders.export');
    Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
    Route::resource('orders', OrderController::class)->except(['edit', 'update']);

    Route::resource('banks', BankController::class)->except('show');

    // ระบบ — เฉพาะผู้ดูแลสูงสุด
    Route::middleware('role:super_admin')->group(function () {
        Route::get('admins/{admin}/password', [AdminUserController::class, 'password'])->name('admins.password');
        Route::put('admins/{admin}/password', [AdminUserController::class, 'updatePassword'])->name('admins.password.update');
        Route::resource('admins', AdminUserController::class)->except('show')->parameters(['admins' => 'admin']);
        Route::get('logs', [ActivityLogController::class, 'index'])->name('logs.index');
    });
});
