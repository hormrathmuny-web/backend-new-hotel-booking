<?php

namespace App\Support;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\BookingHistory;
use App\Models\HallRequest;
use App\Models\RestaurantReservation;
use App\Models\SkybarReservation;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingWorkflow
{
    private const MODELS = [
        'rooms' => Booking::class,
        'restaurant' => RestaurantReservation::class,
        'hall' => HallRequest::class,
        'skybar' => SkybarReservation::class,
    ];

    public static function recordCreated(string $service, Model $booking, ?int $ownerId, ?int $userId = null): void
    {
        self::history($service, $booking, 'booking.created', null, 'pending', $userId, null, 'customer', 'Booking request received and awaiting owner review.');
        if ($ownerId !== null) {
            self::history($service, $booking, 'booking.assigned', null, 'pending', null, $ownerId, 'system', 'Booking assigned to a property owner.');
        }
    }

    public static function decide(string $service, int $bookingId, Admin $actor, string $decision, ?string $reason = null): Model
    {
        $model = self::MODELS[$service] ?? null;
        abort_unless($model, 404);

        return DB::transaction(function () use ($model, $service, $bookingId, $actor, $decision, $reason): Model {
            $booking = $model::query()->lockForUpdate()->findOrFail($bookingId);
            if ($actor->role === 'property_owner' && (int) $booking->property_owner_id !== (int) $actor->id) {
                abort(403);
            }
            if ($actor->role === 'property_owner' && ! $actor->ownsService($service)) {
                abort(403);
            }
            if (! in_array($booking->status, ['pending', 'requested'], true)) {
                throw ValidationException::withMessages(['status' => ['Only pending booking requests can be approved or declined.']]);
            }
            if (! in_array($decision, ['approved', 'declined'], true)) {
                throw ValidationException::withMessages(['decision' => ['Choose approve or decline.']]);
            }

            $previous = $booking->status;
            $changes = ['status' => $decision];
            if ($decision === 'approved') {
                $changes['approved_by_admin_id'] = $actor->id;
                $changes['approved_at'] = now();
                $changes['declined_by_admin_id'] = null;
                $changes['decline_reason'] = null;
                $changes['declined_at'] = null;
            } else {
                $changes['decline_reason'] = $reason;
                $changes['declined_at'] = now();
                $changes['declined_by_admin_id'] = $actor->id;
                $changes['approved_at'] = null;
            }
            $booking->update($changes);
            self::history($service, $booking, 'booking.'.$decision, $previous, $decision, null, $actor->id, $actor->role, $decision === 'declined' ? ($reason ?: 'Booking request declined.') : 'Booking request approved.');
            ActivityLogger::record($actor, 'booking.'.$service.'.'.$decision, 'Booking request '.$decision.'.', self::subjectType($service), $booking->id);

            return $booking->fresh();
        });
    }

    public static function cancelForCustomer(string $service, string $reference, User $customer, ?string $reason = null): Model
    {
        $model = self::MODELS[$service] ?? null;
        abort_unless($model, 404);

        return DB::transaction(function () use ($model, $service, $reference, $customer, $reason): Model {
            $booking = $model::query()->where('reference', $reference)->lockForUpdate()->firstOrFail();
            abort_unless((int) $booking->user_id === (int) $customer->id, 403);
            if (! in_array($booking->status, ['pending', 'approved', 'requested', 'confirmed'], true)) {
                throw ValidationException::withMessages(['status' => ['This booking cannot be cancelled in its current status.']]);
            }

            $start = match ($service) {
                'rooms' => Carbon::parse($booking->check_in)->startOfDay(),
                'hall' => Carbon::parse($booking->event_date->format('Y-m-d').' '.$booking->start_time),
                default => Carbon::parse($booking->reservation_date->format('Y-m-d').' '.$booking->reservation_time),
            };
            if (now()->greaterThanOrEqualTo($start)) {
                throw ValidationException::withMessages(['cancellation' => ['Cancellation is available only before the service or check-in starts.']]);
            }

            $previous = $booking->status;
            $booking->update([
                'status' => 'cancelled',
                'cancelled_by_user_id' => $customer->id,
                'cancelled_by_admin_id' => null,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);
            self::history($service, $booking, 'booking.cancelled', $previous, 'cancelled', $customer->id, null, 'customer', $reason ?: 'Customer cancelled the booking.');
            ActivityLogger::record($customer, 'booking.'.$service.'.cancelled', 'Customer cancelled their booking.', self::subjectType($service), $booking->id);

            return $booking->fresh();
        });
    }

    public static function history(string $service, Model $booking, string $action, ?string $previous, ?string $next, ?int $userId, ?int $adminId, string $role, ?string $description = null): void
    {
        BookingHistory::query()->create([
            'service_type' => $service,
            'booking_id' => $booking->getKey(),
            'reference' => $booking->reference,
            'actor_user_id' => $userId,
            'actor_admin_id' => $adminId,
            'actor_role' => $role,
            'action' => $action,
            'previous_status' => $previous,
            'new_status' => $next,
            'description' => $description,
        ]);
    }

    private static function subjectType(string $service): string
    {
        return match ($service) {
            'rooms' => 'booking',
            'restaurant' => 'restaurant_reservation',
            'hall' => 'hall_request',
            default => 'skybar_reservation',
        };
    }
}
