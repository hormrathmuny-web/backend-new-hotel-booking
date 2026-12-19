<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\Admin\ActivityController as AdminActivityController;
use App\Http\Controllers\Api\Admin\AttractionController as AdminAttractionController;
use App\Http\Controllers\Api\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Api\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Api\Admin\RequestController as AdminRequestController;
use App\Http\Controllers\Api\Admin\RoomTypeController as AdminRoomTypeController;
use App\Http\Controllers\Api\Admin\SiteController as AdminSiteController;
use App\Http\Controllers\Api\AttractionController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\ConciergeInquiryController;
use App\Http\Controllers\Api\HallController;
use App\Http\Controllers\Api\RestaurantController;
use App\Http\Controllers\Api\RoomTypeController;
use App\Http\Controllers\Api\SiteController;
use App\Http\Controllers\Api\SkybarController;
use Illuminate\Support\Facades\Route;

Route::get('/site', [SiteController::class, 'show']);

Route::get('/room-types', [RoomTypeController::class, 'index']);
Route::get('/room-types/{roomType}', [RoomTypeController::class, 'show']);
Route::post('/bookings', [BookingController::class, 'store'])->middleware('throttle:10,1');

Route::get('/attractions', [AttractionController::class, 'index']);
Route::post('/concierge-inquiries', [ConciergeInquiryController::class, 'store'])->middleware('throttle:10,1');
Route::patch('/concierge-inquiries/{reference}/cancel', [ConciergeInquiryController::class, 'cancel']);

Route::get('/halls', [HallController::class, 'catalog']);
Route::post('/hall-requests', [HallController::class, 'store'])->middleware('throttle:10,1');
Route::patch('/hall-requests/{reference}/cancel', [HallController::class, 'cancel']);

Route::get('/restaurant', [RestaurantController::class, 'catalog']);
Route::post('/restaurant-reservations', [RestaurantController::class, 'store'])->middleware('throttle:10,1');
Route::patch('/restaurant-reservations/{reference}/cancel', [RestaurantController::class, 'cancel']);

Route::get('/skybar', [SkybarController::class, 'catalog']);
Route::post('/skybar-reservations', [SkybarController::class, 'store'])->middleware('throttle:10,1');
Route::patch('/skybar-reservations/{reference}/cancel', [SkybarController::class, 'cancel']);

Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware('token.auth')->group(function (): void {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/account/bookings', [AccountController::class, 'bookings']);
    Route::put('/account/profile', [AccountController::class, 'updateProfile']);
});

Route::prefix('admin')->group(function (): void {
    Route::post('/auth/login', [AdminAuthController::class, 'login'])->middleware('throttle:admin-login');

    Route::middleware('admin.token')->group(function (): void {
        Route::get('/auth/me', [AdminAuthController::class, 'me']);
        Route::post('/auth/logout', [AdminAuthController::class, 'logout']);

        Route::get('/activity-logs', [AdminActivityController::class, 'index']);
        Route::get('/customers', [AdminActivityController::class, 'customers']);
        Route::patch('/customers/{customer}', [AdminActivityController::class, 'updateCustomer']);
        Route::get('/room-types', [AdminRoomTypeController::class, 'index']);
        Route::post('/room-types', [AdminRoomTypeController::class, 'store']);
        Route::post('/room-types/{roomType}', [AdminRoomTypeController::class, 'update']);
        Route::delete('/room-types/{roomType}', [AdminRoomTypeController::class, 'destroy']);

        Route::get('/attractions', [AdminAttractionController::class, 'index']);
        Route::post('/attractions', [AdminAttractionController::class, 'store']);
        Route::post('/attractions/{attraction}', [AdminAttractionController::class, 'update']);
        Route::delete('/attractions/{attraction}', [AdminAttractionController::class, 'destroy']);

        Route::get('/bookings', [AdminBookingController::class, 'index']);
        Route::patch('/bookings/{booking}', [AdminBookingController::class, 'update']);

        Route::get('/hall-requests', [AdminRequestController::class, 'hallRequests']);
        Route::patch('/hall-requests/{hallRequest}', [AdminRequestController::class, 'updateHallRequest']);
        Route::get('/restaurant-reservations', [AdminRequestController::class, 'restaurantReservations']);
        Route::patch('/restaurant-reservations/{restaurantReservation}', [AdminRequestController::class, 'updateRestaurantReservation']);
        Route::get('/skybar-reservations', [AdminRequestController::class, 'skybarReservations']);
        Route::patch('/skybar-reservations/{skybarReservation}', [AdminRequestController::class, 'updateSkybarReservation']);
        Route::get('/concierge-inquiries', [AdminRequestController::class, 'conciergeInquiries']);
        Route::patch('/concierge-inquiries/{conciergeInquiry}', [AdminRequestController::class, 'updateConciergeInquiry']);

        Route::post('/site-settings', [AdminSiteController::class, 'update']);
    });
});
