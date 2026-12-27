<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuestContactRequest;
use App\Models\RestaurantOccasion;
use App\Models\RestaurantPackage;
use App\Models\RestaurantReservation;
use App\Models\RestaurantSeating;
use App\Models\RestaurantSetting;
use App\Models\RestaurantTimeSlot;
use App\Support\ActivityLogger;
use App\Support\BookingAssignment;
use App\Support\BookingNotifier;
use App\Support\BookingWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RestaurantController extends Controller
{
    public function catalog(): JsonResponse
    {
        $settings = RestaurantSetting::query()->first();

        return response()->json([
            'data' => [
                'timeSlots' => RestaurantTimeSlot::query()
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->pluck('time'),
                'occasions' => RestaurantOccasion::query()
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->pluck('name'),
                'seatings' => RestaurantSeating::query()
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get()
                    ->map(fn (RestaurantSeating $seating): array => [
                        'value' => $seating->value,
                        'label' => $seating->label,
                    ]),
                'packages' => RestaurantPackage::query()
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get()
                    ->map(fn (RestaurantPackage $package): array => [
                        'value' => $package->value,
                        'label' => $package->label,
                    ]),
                'partyLimit' => $settings?->party_limit ?? 12,
            ],
        ]);
    }

    public function store(GuestContactRequest $request): JsonResponse
    {
        $data = array_merge($request->validated(), $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'time' => ['required', 'string', Rule::exists('restaurant_time_slots', 'time')->where('is_active', true)],
            'guests' => ['required', 'integer', 'min:1'],
            'occasion' => ['required', 'string', Rule::exists('restaurant_occasions', 'name')->where('is_active', true)],
            'seating' => ['required', 'string', Rule::exists('restaurant_seatings', 'value')->where('is_active', true)],
            'packageRequest' => ['required', 'string', Rule::exists('restaurant_packages', 'value')->where('is_active', true)],
            'dietaryNotes' => ['nullable', 'string', 'max:2000'],
            'specialRequests' => ['nullable', 'string', 'max:2000'],
        ]));

        $partyLimit = RestaurantSetting::query()->first()?->party_limit ?? 12;
        if ($data['guests'] > $partyLimit) {
            throw ValidationException::withMessages([
                'guests' => ['The party size exceeds the online reservation limit. Please contact the restaurant directly.'],
            ]);
        }

        if ($data['date'] === now()->format('Y-m-d') && $data['time'] <= now()->format('H:i')) {
            throw ValidationException::withMessages([
                'time' => ['Choose a seating time that has not passed.'],
            ]);
        }

        $tableSizes = [2, 4, 6, 8, 10, 12];
        $tableSize = collect($tableSizes)->first(fn (int $size): bool => $size >= $data['guests']) ?? $data['guests'];

        $reservation = DB::transaction(function () use ($data, $request, $tableSize): RestaurantReservation {
            $user = $request->user();
            $ownerId = BookingAssignment::nextOwnerId('restaurant');
            $reservation = RestaurantReservation::create([
                'user_id' => $user?->id,
                'property_owner_id' => $ownerId,
                'reference' => 'DIN-'.Str::upper(Str::random(8)),
                'guest_name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone ?: $data['phone'],
                'reservation_date' => $data['date'],
                'reservation_time' => $data['time'],
                'guests' => $data['guests'],
                'table_size' => $tableSize,
                'occasion' => $data['occasion'],
                'seating' => $data['seating'],
                'package_request' => $data['packageRequest'],
                'dietary_notes' => $data['dietaryNotes'] ?? null,
                'special_requests' => $data['specialRequests'] ?? null,
                'status' => 'pending',
            ]);
            ActivityLogger::record(ActivityLogger::actor($request), 'reservation.restaurant.created', 'Restaurant reservation submitted.', 'restaurant_reservation', $reservation->id);
            BookingWorkflow::recordCreated('restaurant', $reservation, $ownerId, $user?->id);

            return $reservation;
        });

        BookingNotifier::bookingRequested($reservation, 'restaurant');

        return response()->json(['data' => $this->present($reservation)], 201);
    }

    public function cancel(Request $request, string $reference): JsonResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:2000']]);
        $reservation = BookingWorkflow::cancelForCustomer('restaurant', $reference, $request->user(), $data['reason'] ?? null);
        BookingNotifier::cancelled($reservation, 'restaurant', 'the customer');

        return response()->json(['data' => $this->present($reservation)]);
    }

    public function present(RestaurantReservation $reservation): array
    {
        $seating = RestaurantSeating::query()->where('value', $reservation->seating)->first();
        $package = RestaurantPackage::query()->where('value', $reservation->package_request)->first();

        return [
            'id' => $reservation->id,
            'reference' => $reservation->reference,
            'status' => $reservation->status,
            'guestName' => $reservation->guest_name,
            'email' => $reservation->email,
            'phone' => $reservation->phone,
            'date' => $reservation->reservation_date->format('Y-m-d'),
            'time' => $reservation->reservation_time,
            'guests' => $reservation->guests,
            'tableSize' => $reservation->table_size,
            'occasion' => $reservation->occasion,
            'seating' => $reservation->seating,
            'seatingLabel' => $seating?->label,
            'packageRequest' => $reservation->package_request,
            'packageLabel' => $package?->label,
            'dietaryNotes' => $reservation->dietary_notes,
            'specialRequests' => $reservation->special_requests,
            'createdAt' => $reservation->created_at?->toIso8601String(),
        ];
    }
}
