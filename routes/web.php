<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboard;
use App\Http\Controllers\SuperAdmin\UserController as SuperAdminUserController;
use App\Http\Controllers\SuperAdmin\LabController;
use App\Http\Controllers\LabAdmin\UserController as LabAdminUserController;
use App\Http\Controllers\User\BookingController as UserBookingController;
use App\Http\Controllers\LabAdmin\BookingController as LabAdminBookingController;
use App\Http\Controllers\LabAdmin\RfidController;
use App\Http\Controllers\User\ServiceOrderController;
use App\Http\Controllers\User\PaymentController;
use App\Http\Controllers\LabAdmin\LabServiceController;
use App\Http\Controllers\LabAdmin\OrderController as LabAdminOrderController;
use App\Http\Controllers\LabAdmin\LabPortfolioController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RfidLoginController;
use App\Http\Controllers\LabAdmin\JasaOrderController as LabAdminJasaOrderController; 
use App\Http\Controllers\User\JasaOrderController as UserJasaOrderController;
use Illuminate\Support\Facades\Route;

// =========================================================================
// WEBHOOK MIDTRANS — di luar semua middleware (no auth, no CSRF)
// CSRF dikecualikan via bootstrap/app.php
// =========================================================================
// Webhook Midtrans — terima GET untuk test notification + POST untuk notifikasi asli
Route::match(['GET', 'POST'], '/webhook/midtrans', [PaymentController::class, 'webhook'])
     ->name('webhook.midtrans');

Route::post('/orders/{order}/simulate-payment', [PaymentController::class, 'simulatePayment'])
    ->name('orders.simulate-payment');
// =========================================================================
// GUEST ONLY — Landing Page

Route::get('/', [HomeController::class, 'index'])->name('home');
// =========================================================================
// GUEST ONLY — halaman login & register
// =========================================================================
Route::middleware('guest')->group(function () {

    Route::get('/login',    [AuthController::class, 'showLogin'])   ->name('login');
    Route::post('/login',   [AuthController::class, 'login'])       ->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register',[AuthController::class, 'register'])    ->name('register.store');
    Route::post('/auth/rfid', [RfidLoginController::class, 'login'])->name('rfid.login');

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
   Route::resource('labs', LabController::class)->except(['destroy']);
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
    Route::patch('/bookings/{booking}/status',  [LabAdminBookingController::class, 'updateStatus'])->name('bookings.update-status');

    // ── Layanan Lab (LabService) ────────────────────────────────────────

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
    Route::get('/rfid/scan', [RfidController::class, 'index'])
         ->name('rfid.scan');
    Route::post('/rfid/process', [RfidController::class, 'processScan'])
         ->name('rfid.process');
    Route::get('/orders',                       [LabAdminOrderController::class, 'index'])
         ->name('orders.index');
    Route::get('/orders/{order}',               [LabAdminOrderController::class, 'show'])
         ->name('orders.show');
    Route::patch('/orders/{order}/status',      [LabAdminOrderController::class, 'updateStatus'])
         ->name('orders.update-status');

     // ── Jasa Foto (Order & Manajemen) ────────────────────────────
     Route::get('/jasa-orders', [LabAdminJasaOrderController::class, 'index'])
        ->name('jasa-orders.index');
    
    // Taruh check-in di atas agar tidak tertukar dengan ID {jasaOrder}
    Route::post('/jasa-orders/check-in', [LabAdminJasaOrderController::class, 'checkIn'])
        ->name('jasa-orders.check-in');
        
    Route::get('/jasa-orders/{jasaOrder}', [LabAdminJasaOrderController::class, 'show'])
        ->name('jasa-orders.show');
        
    Route::patch('/jasa-orders/{jasaOrder}/start-shooting', [LabAdminJasaOrderController::class, 'startShooting'])
        ->name('jasa-orders.start-shooting');
        
    Route::post('/jasa-orders/{jasaOrder}/upload-photos', [LabAdminJasaOrderController::class, 'uploadPhotos'])
        ->name('jasa-orders.upload-photos');
        
    Route::post('/jasa-orders/{jasaOrder}/photos/{photo}/upload-final', [LabAdminJasaOrderController::class, 'uploadFinal'])
        ->name('jasa-orders.upload-final');
        
    Route::patch('/jasa-orders/{jasaOrder}/complete', [LabAdminJasaOrderController::class, 'complete'])
        ->name('jasa-orders.complete');
});

    Route::resource('lab-admin/{lab}/portfolios', LabPortfolioController::class)
    ->names('lab-admin.portfolios')
    ->except(['show']);



// =========================================================================
// USER — booking & service order (semua role bisa akses)
// =========================================================================
Route::middleware(['auth', 'role:user,lab_admin,super_admin'])->group(function () {

    // ── Booking Lab ───────────────────────────────────────────────────────
    Route::get('/booking',                          [UserBookingController::class, 'index'])->name('bookings.index');
    Route::get('/labs/{lab}',                       [UserBookingController::class, 'show'])->name('labs.show');
    Route::get('/booking/{lab}/create',             [UserBookingController::class, 'create'])->name('bookings.create');
    Route::post('/booking/{lab}',                   [UserBookingController::class, 'store'])->name('bookings.store');
    Route::get('/my-bookings',                      [UserBookingController::class, 'my'])->name('bookings.my');
    Route::patch('/booking/{lab}/{booking}/cancel', [UserBookingController::class, 'cancel'])->name('bookings.cancel');

     Route::get('/cart', [ServiceOrderController::class, 'cart'])->name('cart.index');
     Route::post('/cart/checkout', [ServiceOrderController::class, 'checkoutCart'])->name('cart.checkout');


    // ── Browse & Order Layanan ────────────────────────────────────────────
    Route::get('/labs/{lab}/services',              [ServiceOrderController::class, 'browseServices'])->name('labs.services.index');
    Route::get('/labs/{lab}/services/{service}',    [ServiceOrderController::class, 'showService'])->name('labs.services.show');
    Route::post('/labs/{lab}/orders',               [ServiceOrderController::class, 'store'])->name('labs.orders.store');

    Route::get('/cart', [ServiceOrderController::class, 'cart'])->name('cart.index');
    Route::post('/cart/add', [ServiceOrderController::class, 'addToCart'])->name('cart.add');
    Route::delete('/cart/{serviceId}', [ServiceOrderController::class, 'removeFromCart'])->name('cart.remove');
    Route::patch('/cart/{serviceId}', [ServiceOrderController::class, 'updateCart'])->name('cart.update');

    // ── Kelola Order Sendiri ──────────────────────────────────────────────
    Route::get('/orders/my',                        [ServiceOrderController::class, 'myOrders'])->name('orders.my');

    // Halaman Show (Review ala Shopee)
    Route::get('/orders/{order}',                   [ServiceOrderController::class, 'show'])->name('orders.show');

    // Proses Pembayaran (Update hari & Redirect ke Checkout)
    Route::post('/orders/{order}/pay',              [ServiceOrderController::class, 'pay'])->name('orders.pay');

    // Halaman Checkout Midtrans
    Route::get('/orders/{order}/checkout',          [ServiceOrderController::class, 'checkout'])->name('orders.checkout');

    // Batalkan
    Route::post('/orders/{order}/cancel',           [ServiceOrderController::class, 'cancel'])->name('orders.cancel');

    // ── Jasa Foto Saya (User) ─────────────────────────────────────
// Halaman daftar (Index)
    Route::get('/jasa-foto', [UserJasaOrderController::class, 'index'])->name('jasa-foto.index');
    
    // Halaman detail (Show) - pakai {jasaOrder} agar sesuai dengan nama parameter di Controller
    Route::get('/jasa-foto/{jasaOrder}', [UserJasaOrderController::class, 'show'])->name('jasa-foto.show');
    
    // Aksi di dalam halaman detail
    Route::post('/jasa-foto/{jasaOrder}/photos/{photo}/toggle', [UserJasaOrderController::class, 'toggleSelect'])->name('jasa-foto.toggle-select');
    Route::post('/jasa-foto/{jasaOrder}/photos/{photo}/comment', [UserJasaOrderController::class, 'addComment'])->name('jasa-foto.add-comment');
    Route::post('/jasa-foto/{jasaOrder}/submit', [UserJasaOrderController::class, 'submitSelection'])->name('jasa-foto.submit-selection');
});

