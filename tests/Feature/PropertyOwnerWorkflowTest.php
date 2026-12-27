<?php

use App\Models\Admin;
use App\Models\BookingHistory;
use App\Models\BookingNotification;
use App\Models\RestaurantReservation;
use App\Models\User;
use App\Support\BookingAssignment;
use App\Support\BookingNotifier;
use App\Support\BookingWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use PHPMailer\PHPMailer\PHPMailer;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

test('workflow schema supports owner assignment while retaining the existing booking tables', function () {
    foreach (['bookings', 'restaurant_reservations', 'hall_requests', 'skybar_reservations'] as $table) {
        expect(Schema::hasColumns($table, [
            'property_owner_id',
            'approved_by_admin_id',
            'approved_at',
            'declined_by_admin_id',
            'decline_reason',
            'declined_at',
            'cancelled_at',
            'cancellation_reason',
        ]))->toBeTrue();
    }

    expect(Schema::hasTable('property_owner_services'))->toBeTrue()
        ->and(Schema::hasTable('booking_history'))->toBeTrue()
        ->and(Schema::hasTable('booking_notifications'))->toBeTrue();

    $admin = Admin::query()->create([
        'name' => 'Existing Admin',
        'email' => 'admin@example.test',
        'password' => 'correct-horse',
    ]);
    $owner = Admin::query()->create([
        'name' => 'Service Owner',
        'email' => 'owner@example.test',
        'password' => 'correct-horse',
        'role' => 'property_owner',
    ]);
    $owner->services()->create(['service_type' => 'rooms']);

    expect($admin->fresh()->role)->toBe('admin')
        ->and($owner->fresh()->ownsService('rooms'))->toBeTrue()
        ->and($owner->fresh()->ownsService('skybar'))->toBeFalse();
});

test('property owner can sign in and only decide an assigned pending booking', function () {
    $owner = Admin::query()->create([
        'name' => 'Restaurant Owner',
        'email' => 'owner@example.test',
        'password' => Hash::make('correct-horse-battery'),
        'role' => 'property_owner',
        'is_active' => true,
    ]);
    $owner->services()->create(['service_type' => 'restaurant']);
    $booking = RestaurantReservation::query()->create([
        'property_owner_id' => $owner->id,
        'reference' => 'DIN-TEST0001',
        'guest_name' => 'Guest One',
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
    ]);

    $this->postJson(route('staff-auth.login'), [
        'identifier' => $owner->email,
        'password' => 'correct-horse-battery',
    ])->assertOk()->assertJsonPath('data.user.role', 'property_owner');
    $this->get('/admin/dashboard')->assertRedirect(config('services.frontend.url').'/management/login');
    $this->postJson('/api/admin/auth/login', [
        'email' => $owner->email,
        'password' => 'correct-horse-battery',
    ])->assertUnprocessable();
    $this->get(route('property-owner.dashboard'))->assertOk()->assertSee('DIN-TEST0001');

    $this->post(route('property-owner.bookings.decide', ['service' => 'restaurant', 'booking' => $booking->id]), [
        'decision' => 'approved',
    ])->assertRedirect(route('property-owner.dashboard'));

    expect($booking->fresh()->approved_by_admin_id)->toBe($owner->id)
        ->and($booking->fresh()->approved_at)->not->toBeNull()
        ->and(BookingHistory::query()->where('booking_id', $booking->id)->where('action', 'booking.approved')->exists())->toBeTrue();
});

test('property owner can sign out and cannot reopen the dashboard', function () {
    $owner = Admin::query()->create([
        'name' => 'Service Owner',
        'email' => 'owner-signout@example.test',
        'password' => Hash::make('correct-horse-battery'),
        'role' => 'property_owner',
        'is_active' => true,
    ]);

    $this->postJson(route('staff-auth.login'), [
        'identifier' => $owner->email,
        'password' => 'correct-horse-battery',
    ])->assertOk();
    $this->get(route('property-owner.dashboard'))->assertOk();

    $this->postJson(route('staff-auth.logout'))->assertOk();

    $this->assertGuest('property_owner');
    $this->get(route('property-owner.dashboard'))
        ->assertRedirect(config('services.frontend.url').'/management/login');
});

test('decline records its owner and reason', function () {
    $owner = Admin::query()->create([
        'name' => 'Hall Owner',
        'email' => 'hall-owner@example.test',
        'password' => Hash::make('correct-horse-battery'),
        'role' => 'property_owner',
        'is_active' => true,
    ]);
    $owner->services()->create(['service_type' => 'restaurant']);
    $booking = RestaurantReservation::query()->create([
        'property_owner_id' => $owner->id,
        'reference' => 'DIN-DECLINE01',
        'guest_name' => 'Guest Declined',
        'email' => 'declined@example.test',
        'phone' => '12345678',
        'reservation_date' => now()->addDays(5)->toDateString(),
        'reservation_time' => '19:00',
        'guests' => 2,
        'table_size' => 2,
        'occasion' => 'Dinner',
        'seating' => 'Indoor',
        'package_request' => 'Standard',
        'status' => 'pending',
    ]);
    $this->actingAs($owner, 'property_owner')
        ->post(route('property-owner.bookings.decide', ['service' => 'restaurant', 'booking' => $booking->id]), [
            'decision' => 'declined',
            'reason' => 'No tables are available at that time.',
        ])->assertRedirect(route('property-owner.dashboard'));

    expect($booking->fresh()->status)->toBe('declined')
        ->and($booking->fresh()->declined_by_admin_id)->toBe($owner->id)
        ->and($booking->fresh()->decline_reason)->toBe('No tables are available at that time.')
        ->and($booking->fresh()->declined_at)->not->toBeNull();
});

test('administrators can provision owners while customer registration cannot grant the owner role', function () {
    $admin = Admin::query()->create([
        'name' => 'Provisioning Admin',
        'email' => 'provisioning@example.test',
        'password' => Hash::make('correct-horse-battery'),
        'is_active' => true,
        'role' => 'admin',
    ]);
    $adminToken = $this->postJson('/api/admin/auth/login', [
        'email' => $admin->email,
        'password' => 'correct-horse-battery',
    ])->assertOk()->json('data.token');

    $created = $this->postJson('/api/admin/property-owners', [
        'name' => 'Skybar Manager',
        'email' => 'manager@example.test',
        'password' => 'a-long-secure-password',
        'services' => ['skybar', 'restaurant'],
    ], ['Authorization' => 'Bearer '.$adminToken])->assertCreated();
    expect($created->json('data.services'))->toContain('skybar', 'restaurant');

    $this->postJson('/api/auth/register', [
        'name' => 'Customer',
        'email' => 'customer-role@example.test',
        'phone' => '+85512345678',
        'password' => 'customer-password',
        'password_confirmation' => 'customer-password',
        'terms_accepted' => true,
        'role' => 'property_owner',
        'is_admin' => true,
    ])->assertCreated();
    expect(Admin::query()->where('email', 'customer-role@example.test')->exists())->toBeFalse()
        ->and(User::query()->where('email', 'customer-role@example.test')->value('is_admin'))->not->toBeTrue();
});

test('property owner cannot decide a booking assigned to another owner', function () {
    $first = Admin::query()->create([
        'name' => 'First Owner',
        'email' => 'first@example.test',
        'password' => Hash::make('correct-horse-battery'),
        'role' => 'property_owner',
        'is_active' => true,
    ]);
    $other = Admin::query()->create([
        'name' => 'Other Owner',
        'email' => 'other@example.test',
        'password' => Hash::make('correct-horse-battery'),
        'role' => 'property_owner',
        'is_active' => true,
    ]);
    $first->services()->create(['service_type' => 'restaurant']);
    $other->services()->create(['service_type' => 'restaurant']);
    $booking = RestaurantReservation::query()->create([
        'property_owner_id' => $other->id,
        'reference' => 'DIN-TEST0002',
        'guest_name' => 'Guest Two',
        'email' => 'guest2@example.test',
        'phone' => '12345678',
        'reservation_date' => now()->addDays(7)->toDateString(),
        'reservation_time' => '19:00',
        'guests' => 2,
        'table_size' => 2,
        'occasion' => 'Dinner',
        'seating' => 'Indoor',
        'package_request' => 'Standard',
        'status' => 'pending',
    ]);

    $this->actingAs($first, 'property_owner')
        ->post(route('property-owner.bookings.decide', ['service' => 'restaurant', 'booking' => $booking->id]), ['decision' => 'approved'])
        ->assertForbidden();
    expect($booking->fresh()->status)->toBe('pending');
});

test('service assignment rotates across active owners assigned to that service', function () {
    $owners = collect(['owner-a@example.test', 'owner-b@example.test'])->map(function (string $email): Admin {
        $owner = Admin::query()->create([
            'name' => $email,
            'email' => $email,
            'password' => Hash::make('correct-horse-battery'),
            'role' => 'property_owner',
            'is_active' => true,
        ]);
        $owner->services()->create(['service_type' => 'skybar']);

        return $owner;
    });

    expect(BookingAssignment::nextOwnerId('skybar'))->toBe($owners[0]->id)
        ->and(BookingAssignment::nextOwnerId('skybar'))->toBe($owners[1]->id)
        ->and(BookingAssignment::nextOwnerId('skybar'))->toBe($owners[0]->id);
});

test('customer cancellation is scoped to the booking owner and the service start time', function () {
    $customer = User::factory()->create();
    $otherCustomer = User::factory()->create();
    $booking = RestaurantReservation::query()->create([
        'user_id' => $customer->id,
        'reference' => 'DIN-CANCEL001',
        'guest_name' => $customer->name,
        'email' => $customer->email,
        'phone' => '12345678',
        'reservation_date' => '2027-01-02',
        'reservation_time' => '18:00',
        'guests' => 2,
        'table_size' => 2,
        'occasion' => 'Dinner',
        'seating' => 'Indoor',
        'package_request' => 'Standard',
        'status' => 'approved',
    ]);

    $this->travelTo(now()->parse('2027-01-01 12:00:00'));
    expect(fn () => BookingWorkflow::cancelForCustomer('restaurant', $booking->reference, $otherCustomer))
        ->toThrow(HttpException::class);

    $cancelled = BookingWorkflow::cancelForCustomer('restaurant', $booking->reference, $customer, 'Plans changed.');
    expect($cancelled->status)->toBe('cancelled')
        ->and($cancelled->cancelled_by_user_id)->toBe($customer->id)
        ->and($cancelled->cancellation_reason)->toBe('Plans changed.');

    $late = RestaurantReservation::query()->create([
        'user_id' => $customer->id,
        'reference' => 'DIN-CANCEL002',
        'guest_name' => $customer->name,
        'email' => $customer->email,
        'phone' => '12345678',
        'reservation_date' => '2027-01-01',
        'reservation_time' => '12:00',
        'guests' => 2,
        'table_size' => 2,
        'occasion' => 'Dinner',
        'seating' => 'Indoor',
        'package_request' => 'Standard',
        'status' => 'approved',
    ]);
    expect(fn () => BookingWorkflow::cancelForCustomer('restaurant', $late->reference, $customer))
        ->toThrow(ValidationException::class);
    expect($late->fresh()->status)->toBe('approved');
});

test('PHPMailer is autoloaded and failed SMTP notices remain logged without changing a booking', function () {
    expect(class_exists(PHPMailer::class))->toBeTrue();
    config(['mail.default' => 'array']);

    $owner = Admin::query()->create([
        'name' => 'Mail Owner',
        'email' => 'mail-owner@example.test',
        'password' => Hash::make('correct-horse-battery'),
        'role' => 'property_owner',
        'is_active' => true,
    ]);
    $owner->services()->create(['service_type' => 'restaurant']);
    $booking = RestaurantReservation::query()->create([
        'property_owner_id' => $owner->id,
        'reference' => 'DIN-MAIL0001',
        'guest_name' => 'Mail Guest',
        'email' => 'mail-guest@example.test',
        'phone' => '12345678',
        'reservation_date' => now()->addDays(7)->toDateString(),
        'reservation_time' => '19:00',
        'guests' => 2,
        'table_size' => 2,
        'occasion' => 'Dinner',
        'seating' => 'Indoor',
        'package_request' => 'Standard',
        'status' => 'pending',
    ]);

    BookingNotifier::bookingRequested($booking, 'restaurant');

    expect($booking->fresh()->status)->toBe('pending')
        ->and(BookingNotification::query()->where('booking_id', $booking->id)->count())->toBe(2)
        ->and(BookingNotification::query()->where('booking_id', $booking->id)->where('status', 'failed')->count())->toBe(2);

    $notice = BookingNotification::query()->where('booking_id', $booking->id)->where('notification_type', 'request_customer')->firstOrFail();
    BookingNotifier::retry($notice);
    expect($notice->fresh()->attempt_count)->toBe(2)
        ->and(BookingNotification::query()->where('booking_id', $booking->id)->count())->toBe(2);
});
