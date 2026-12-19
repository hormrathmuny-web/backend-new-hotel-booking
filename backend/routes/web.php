<?php

use App\Http\Controllers\AdminSessionController;
use App\Http\Controllers\Backend\RoomTypeController;
use App\Http\Controllers\Backend\ServiceController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\RoomController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

Auth::routes();

Route::get('/admin/login', [AdminSessionController::class, 'create'])->name('admin.login');
Route::post('/admin/login', [AdminSessionController::class, 'store'])
    ->middleware('throttle:admin-login')
    ->name('admin.login.store');

Route::prefix('admin')->name('admin.')->middleware('auth:admin')->group(function (): void {
    Route::get('/', fn () => redirect()->route('admin.dashboard'))->name('home');
    Route::get('/dashboard', [AdminSessionController::class, 'dashboard'])->name('dashboard');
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
