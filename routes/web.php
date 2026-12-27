<?php

use App\Http\Controllers\AdminSessionController;
use App\Http\Controllers\Api\PropertyOwnerBookingController;
use App\Http\Controllers\Backend\RoomTypeController;
use App\Http\Controllers\Backend\ServiceController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ManagementAuthController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PropertyOwnerSessionController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\VerifyCustomerEmailController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

Auth::routes();
Route::get('/email/verify/{id}/{hash}', VerifyCustomerEmailController::class)
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');

Route::prefix('staff-auth')->name('staff-auth.')->group(function (): void {
    Route::get('/csrf', [ManagementAuthController::class, 'csrf'])->name('csrf');
    Route::get('/session', [ManagementAuthController::class, 'session'])->name('session');
    Route::post('/login', [ManagementAuthController::class, 'login'])->middleware('throttle:admin-login')->name('login');
    Route::post('/logout', [ManagementAuthController::class, 'logout'])->name('logout');
});

Route::get('/admin/login', fn () => redirect(config('services.frontend.url').'/management/login'))->name('admin.login');
Route::post('/admin/login', fn () => redirect(config('services.frontend.url').'/management/login'))
    ->name('admin.login.store');

Route::get('/property-owner/login', fn () => redirect(config('services.frontend.url').'/management/login'))->name('property-owner.login');
Route::post('/property-owner/login', fn () => redirect(config('services.frontend.url').'/management/login'))
    ->name('property-owner.login.store');

Route::prefix('property-owner')->name('property-owner.')->middleware(['auth:property_owner', 'role:property_owner'])->group(function (): void {
    Route::get('/dashboard', [PropertyOwnerSessionController::class, 'dashboard'])->name('dashboard');
    Route::post('/bookings/{service}/{booking}/decision', [PropertyOwnerBookingController::class, 'decide'])
        ->whereIn('service', ['rooms', 'restaurant', 'hall', 'skybar'])->name('bookings.decide');
    Route::post('/logout', [PropertyOwnerSessionController::class, 'destroy'])->name('logout');
});

Route::prefix('admin')->name('admin.')->middleware(['auth:admin', 'role:admin'])->group(function (): void {
    Route::get('/', fn () => redirect()->route('admin.dashboard'))->name('home');
    Route::get('/dashboard', [AdminSessionController::class, 'dashboard'])->name('dashboard');
    Route::post('/booking-notifications/{notification}/retry', [AdminSessionController::class, 'retryNotification'])->name('booking-notifications.retry');
    Route::post('/logout', [AdminSessionController::class, 'destroy'])->name('logout');
});

// Pages
Route::get(
    '/',
    [
        PageController::class,
        'home',
    ]
)->name('pages.home');

Route::get('/about', [PageController::class, 'about'])->name('pages.about');
Route::get('/services', [PageController::class, 'services'])->name('pages.services');
Route::get('/contact', [PageController::class, 'contactForm'])->name('pages.contact_form');
Route::post('/contact', [PageController::class, 'contact'])->name('pages.contact');
Route::get('/thank-you', [PageController::class, 'thankYou'])->name('pages.thank_you');

// Room page
Route::get('/rooms', [RoomController::class, 'index'])->name('pages.room_index');

// Category route
Route::get('/categories', [CategoryController::class, 'index']);

Route::view('/api-docs', 'docs.api');
Route::get('/docs/openapi.yaml', function (): BinaryFileResponse {
    return response()->file(base_path('docs/openapi.yaml'), [
        'Content-Type' => 'application/yaml; charset=UTF-8',
    ]);
});

// Backend Routes

Route::group([
    'middleware' => ['auth:admin', 'can:manage-backend'],
    'as' => 'backend.',
], function () {
    Route::resource('backend/services', ServiceController::class);
    Route::resource('backend/room-types', RoomTypeController::class);
    Route::resource('backend/rooms', App\Http\Controllers\Backend\RoomController::class);
});
