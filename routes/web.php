<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ReservationController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserRoleController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\Profile\PasswordController;
use App\Http\Controllers\Profile\ProfileController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request): RedirectResponse {
    $destination = $request->user() === null ? 'login.show' : 'bookings.create';

    return redirect()->route($destination);
})->name('home');

Route::get('/register', [RegisteredUserController::class, 'create'])->name('register.show');
Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');

Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login.show');
Route::post('/login', [AuthenticatedSessionController::class, 'store'])
    ->middleware('throttle:login')
    ->name('login.store');

Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('google.redirect');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
    ->middleware('throttle:5,1')
    ->name('google.callback');

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::put('/profile/password', [PasswordController::class, 'update'])->name('profile.password.update');
    Route::put('/profile/notifications', [ProfileController::class, 'updateNotifications'])->name('profile.notifications.update');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/media/avatar/{user}', [ProfileController::class, 'avatar'])->name('media.avatar');

    Route::get('/availability/{sport}', [AvailabilityController::class, 'show'])->name('availability.show');

    Route::get('/bookings/create', [BookingController::class, 'create'])->name('bookings.create');
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::put('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::get('/bookings/{booking}/receipt', [BookingController::class, 'receipt'])->name('bookings.receipt');
});

Route::middleware(['auth', 'staff'])->group(function (): void {
    Route::get('/staff', [ReservationController::class, 'index'])->name('staff.dashboard');

    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::post('/pos/sales', [PosController::class, 'store'])->name('pos.sales.store');

    Route::post('/admin/bookings/walk-in', [ReservationController::class, 'walkIn'])->name('admin.bookings.walk-in');
    Route::patch('/admin/bookings/{booking}', [ReservationController::class, 'update'])->name('admin.bookings.update');
    Route::patch('/admin/bookings/{booking}/reschedule', [ReservationController::class, 'reschedule'])->name('admin.bookings.reschedule');
});

Route::middleware(['auth', 'admin'])->group(function (): void {
    Route::get('/admin', [ReservationController::class, 'index'])->name('admin.dashboard');
    Route::get('/admin/audit-logs', [AuditLogController::class, 'index'])->name('admin.audit-logs.index');
    Route::patch('/admin/settings', [SettingsController::class, 'update'])->name('admin.settings.update');
    Route::patch('/admin/users/{user}/role', [UserRoleController::class, 'update'])->name('admin.users.role');

    Route::delete('/pos/sales/{sale}', [PosController::class, 'destroy'])->name('pos.sales.destroy');

    Route::post('/admin/products', [ProductController::class, 'store'])->name('admin.products.store');
    Route::patch('/admin/products/{product}', [ProductController::class, 'update'])->name('admin.products.update');
    Route::delete('/admin/products/{product}', [ProductController::class, 'destroy'])->name('admin.products.destroy');
    Route::patch('/admin/products/{product}/toggle-active', [ProductController::class, 'toggleActive'])->name('admin.products.toggle-active');
});
