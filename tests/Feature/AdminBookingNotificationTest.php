<?php

use App\Models\Admin;
use App\Models\Booking;
use App\Models\BookingNotification;
use App\Models\HallRequest;
use App\Models\RestaurantReservation;
use App\Models\RoomType;
use App\Models\SkybarReservation;
use App\Support\BookingNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows recent email delivery status to an authenticated administrator', function () {
    $admin = Admin::factory()->create(['role' => 'admin']);
    BookingNotification::query()->create([
        'idempotency_key' => 'rooms:88:request_customer',
        'service_type' => 'rooms',
        'booking_id' => 88,
        'reference' => 'SE-EMAILTEST1',
        'recipient_email' => 'guest@example.test',
        'notification_type' => 'request_customer',
        'subject' => 'Your booking request',
        'status' => 'failed',
        'attempt_count' => 2,
        'last_error' => '<smtp failure>',
    ]);

    $this->actingAs($admin, 'admin')
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Recent email notifications')
        ->assertSee('SE-EMAILTEST1')
        ->assertSee('guest@example.test')
        ->assertSee('&lt;smtp failure&gt;', false)
        ->assertSee(route('admin.booking-notifications.retry', 1), false);
});

it('rejects retry actions from users without admin access', function () {
    $notification = BookingNotification::query()->create([
        'idempotency_key' => 'rooms:99:request_customer',
        'service_type' => 'rooms',
        'booking_id' => 99,
        'reference' => 'SE-EMAILTEST2',
        'recipient_email' => 'guest@example.test',
        'notification_type' => 'request_customer',
        'subject' => 'Your booking request',
        'status' => 'failed',
        'attempt_count' => 1,
    ]);

    $this->post(route('admin.booking-notifications.retry', $notification))
        ->assertRedirect(config('services.frontend.url').'/management/login');
});

it('logs one booking notification for the customer, assigned owner, and admin across all services', function () {
    config(['mail.default' => 'array']);
    $admin = Admin::factory()->create(['role' => 'admin', 'email' => 'admin@example.test']);
    $owner = Admin::factory()->create(['role' => 'property_owner', 'email' => 'owner@example.test']);
    foreach (['rooms', 'hall', 'restaurant', 'skybar'] as $service) {
        $owner->services()->create(['service_type' => $service]);
    }

    $roomType = RoomType::query()->create([
        'thumbnail' => 'room.jpg',
        'price' => 100,
        'name' => 'Deluxe Room',
        'accessories' => [],
    ]);
    $bookings = [
        ['rooms', Booking::query()->create([
            'property_owner_id' => $owner->id,
            'room_type_id' => $roomType->id,
            'reference' => 'SE-NOTIFY001',
            'guest_name' => 'Mail Guest',
            'email' => 'guest@example.test',
            'phone' => '12345678',
            'check_in' => now()->addDays(7)->toDateString(),
            'check_out' => now()->addDays(9)->toDateString(),
            'adults' => 2,
            'children' => 0,
            'status' => 'pending',
            'total' => 200,
        ])],
        ['hall', HallRequest::query()->create([
            'property_owner_id' => $owner->id,
            'reference' => 'EVT-NOTIFY01',
            'request_type' => 'booking',
            'status' => 'pending',
            'guest_name' => 'Mail Guest',
            'email' => 'guest@example.test',
            'phone' => '12345678',
            'venue_name' => 'Grand Hall',
            'event_type' => 'Reception',
            'event_date' => now()->addDays(8)->toDateString(),
            'start_time' => '18:00',
            'duration_hours' => 3,
            'guests' => 40,
            'seating' => 'Banquet',
            'catering_name' => 'Dinner',
            'package_name' => 'Classic',
            'estimate_total' => 500,
            'estimate_deposit' => 125,
        ])],
        ['restaurant', RestaurantReservation::query()->create([
            'property_owner_id' => $owner->id,
            'reference' => 'DIN-NOTIFY01',
            'guest_name' => 'Mail Guest',
            'email' => 'guest@example.test',
            'phone' => '12345678',
            'reservation_date' => now()->addDays(7)->toDateString(),
            'reservation_time' => '19:00',
            'guests' => 2,
            'table_size' => 2,
            'occasion' => 'Dinner',
            'seating' => 'Indoor',
            'package_request' => 'Standard',
            'status' => 'pending',
        ])],
        ['skybar', SkybarReservation::query()->create([
            'property_owner_id' => $owner->id,
            'reference' => 'SKY-NOTIFY01',
            'area_name' => 'Rooftop',
            'seating' => 'Lounge',
            'reservation_date' => now()->addDays(7)->toDateString(),
            'reservation_time' => '20:00',
            'guests' => 2,
            'occasion' => 'Anniversary',
            'guest_name' => 'Mail Guest',
            'email' => 'guest@example.test',
            'phone' => '12345678',
            'status' => 'pending',
        ])],
    ];

    foreach ($bookings as [$service, $booking]) {
        BookingNotifier::bookingRequested($booking, $service);
    }

    foreach ($bookings as [$service, $booking]) {
        $booking->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancellation_reason' => 'Plans changed.',
        ]);
        BookingNotifier::cancelled($booking->fresh(), $service, 'the customer');
    }

    expect(BookingNotification::query()->count())->toBe(24)
        ->and(BookingNotification::query()->where('recipient_email', $admin->email)->count())->toBe(8)
        ->and(BookingNotification::query()->where('recipient_email', $owner->email)->count())->toBe(8)
        ->and(BookingNotification::query()->where('recipient_email', 'guest@example.test')->count())->toBe(8)
        ->and(BookingNotification::query()->where('notification_type', 'like', 'cancelled_%')->count())->toBe(12)
        ->and(BookingNotification::query()->where('status', 'failed')->count())->toBe(24);
});
