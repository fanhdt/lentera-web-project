<?php

// routes/web.php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboard;
use App\Http\Controllers\SuperAdmin\UserController as SuperAdminUserController;
use App\Http\Controllers\SuperAdmin\LabController;
use App\Http\Controllers\LabAdmin\UserController as LabAdminUserController;
use App\Http\Controllers\User\BookingController as UserBookingController;
use App\Http\Controllers\LabAdmin\BookingController as LabAdminBookingController;
use App\Http\Controllers\User\ServiceOrderController;
use App\Http\Controllers\User\PaymentController;
use App\Http\Controllers\LabAdmin\LabServiceController;
use App\Http\Controllers\LabAdmin\OrderController as LabAdminOrderController;
use App\Http\Controllers\Auth\PasswordResetController;
use Illuminate\Support\Facades\Route;

// =========================================================================
// WEBHOOK MIDTRANS — di luar semua middleware (no auth, no CSRF)
// CSRF dikecualikan via bootstrap/app.php
// =========================================================================
// Webhook Midtrans — terima GET untuk test notification + POST untuk notifikasi asli
Route::match(['GET', 'POST'], '/webhook/midtrans', [PaymentController::class, 'webhook'])
     ->name('webhook.midtrans');

// =========================================================================
// GUEST ONLY — halaman login & register
// =========================================================================
Route::middleware('guest')->group(function () {
    Route::get('/login',    [AuthController::class, 'showLogin'])   ->name('login');
    Route::post('/login',   [AuthController::class, 'login'])       ->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register',[AuthController::class, 'register'])    ->name('register.store');

     // ── Password Reset ────────────────────────────────────────────────────
    Route::get('/forgot-password',         [PasswordResetController::class, 'showLinkRequestForm'])
         ->name('password.request');
    Route::post('/forgot-password',        [PasswordResetController::class, 'sendResetLink'])
         ->name('password.email');
    Route::get('/reset-password/{token}',  [PasswordResetController::class, 'showResetForm'])
         ->name('password.reset');
    Route::post('/reset-password',         [PasswordResetController::class, 'resetPassword'])
         ->name('password.update');
});



// =========================================================================
// AUTH REQUIRED — semua role
// =========================================================================


Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard umum (user & lab_admin)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
});

// =========================================================================
// SUPER ADMIN
// =========================================================================
Route::middleware(['auth', 'role:super_admin'])
     ->prefix('super-admin')
     ->name('super-admin.')
     ->group(function () {

    Route::get('/dashboard', [SuperAdminDashboard::class, 'index'])->name('dashboard');

    // CRUD Lab
    Route::resource('labs', LabController::class)->except(['show', 'destroy']);
    Route::patch('labs/{lab}/toggle-active', [LabController::class, 'toggleActive'])
         ->name('labs.toggle-active');

    // Manajemen User global
    Route::get('users', [SuperAdminUserController::class, 'index'])->name('users.index');
    Route::patch('users/{user}/toggle-active', [SuperAdminUserController::class, 'toggleActive'])->name('users.toggle-active');
    Route::patch('users/{user}/role', [SuperAdminUserController::class, 'updateRole'])->name('users.update-role');
    Route::delete('users/{user}', [SuperAdminUserController::class, 'destroy'])
     ->name('users.destroy');
});

// =========================================================================
// LAB ADMIN — kelola anggota, booking, layanan, order
// =========================================================================
Route::middleware(['auth', 'role:lab_admin,super_admin'])
     ->prefix('lab-admin/{lab}')
     ->name('lab-admin.')
     ->group(function () {

    // ── Manajemen User Lab ────────────────────────────────────────────────
    Route::get('/users',                        [LabAdminUserController::class, 'index'])
         ->name('users.index');
    Route::get('/users/invite',                 [LabAdminUserController::class, 'create'])
         ->name('users.create');
    Route::post('/users',                       [LabAdminUserController::class, 'store'])
         ->name('users.store');
    Route::patch('/users/{user}/role',          [LabAdminUserController::class, 'updateRole'])
         ->name('users.update-role');
    Route::patch('/users/{user}/toggle-active', [LabAdminUserController::class, 'toggleActive'])
         ->name('users.toggle-active');
    Route::delete('/users/{user}',              [LabAdminUserController::class, 'destroy'])
         ->name('users.destroy');

    // ── Booking ───────────────────────────────────────────────────────────
    Route::get('/bookings',                     [LabAdminBookingController::class, 'index'])
         ->name('bookings.index');
    Route::get('/bookings/{booking}',           [LabAdminBookingController::class, 'show'])
         ->name('bookings.show');
    Route::patch('/bookings/{booking}/approve', [LabAdminBookingController::class, 'approve'])
         ->name('bookings.approve');
    Route::patch('/bookings/{booking}/reject',  [LabAdminBookingController::class, 'reject'])
         ->name('bookings.reject');

    // ── Layanan Lab (LabService) ──────────────────────────────────────────
    Route::get('/services',                     [LabServiceController::class, 'index'])
         ->name('services.index');
    Route::get('/services/create',              [LabServiceController::class, 'create'])
         ->name('services.create');
    Route::post('/services',                    [LabServiceController::class, 'store'])
         ->name('services.store');
    Route::get('/services/{service}/edit',      [LabServiceController::class, 'edit'])
         ->name('services.edit');
    Route::put('/services/{service}',           [LabServiceController::class, 'update'])
         ->name('services.update');
    Route::patch('/services/{service}/toggle-active', [LabServiceController::class, 'toggleActive'])
         ->name('services.toggle-active');

    // ── Order Masuk ke Lab ────────────────────────────────────────────────
    Route::get('/orders',                       [LabAdminOrderController::class, 'index'])
         ->name('orders.index');
    Route::get('/orders/{order}',               [LabAdminOrderController::class, 'show'])
         ->name('orders.show');
    Route::patch('/orders/{order}/status',      [LabAdminOrderController::class, 'updateStatus'])
         ->name('orders.update-status');
});

// =========================================================================
// USER — booking & service order (semua role bisa akses)
// =========================================================================
Route::middleware(['auth', 'role:user,lab_admin,super_admin'])->group(function () {

    // ── Booking Lab ───────────────────────────────────────────────────────
    Route::get('/booking',                          [UserBookingController::class, 'index'])
         ->name('bookings.index');
    Route::get('/labs/{lab}', [UserBookingController::class, 'show'])->name('labs.show');
    Route::get('/booking/{lab}/create',             [UserBookingController::class, 'create'])
         ->name('bookings.create');
    Route::post('/booking/{lab}',                   [UserBookingController::class, 'store'])
         ->name('bookings.store');
    Route::get('/my-bookings',                      [UserBookingController::class, 'my'])
         ->name('bookings.my');
    Route::patch('/booking/{lab}/{booking}/cancel', [UserBookingController::class, 'cancel'])
         ->name('bookings.cancel');

    // ── Browse & Order Layanan ────────────────────────────────────────────
    Route::get('/labs/{lab}/services',              [ServiceOrderController::class, 'browseServices'])
         ->name('labs.services.index');
    Route::post('/labs/{lab}/orders',               [ServiceOrderController::class, 'store'])
         ->name('labs.orders.store');

    // ── Kelola Order Sendiri ──────────────────────────────────────────────
    Route::get('/orders/my',                        [ServiceOrderController::class, 'myOrders'])
         ->name('orders.my');
    Route::get('/orders/{order}',                   [ServiceOrderController::class, 'show'])
         ->name('orders.show');
    Route::post('/orders/{order}/pay',              [ServiceOrderController::class, 'pay'])
         ->name('orders.pay');
    Route::post('/orders/{order}/cancel',           [ServiceOrderController::class, 'cancel'])
         ->name('orders.cancel');
});


