<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuestContactRequest;
use App\Models\SkybarArea;
use App\Models\SkybarOccasion;
use App\Models\SkybarReservation;
use App\Models\SkybarSeatingOption;
use App\Models\SkybarSetting;
use App\Support\ActivityLogger;
use App\Support\BookingAssignment;
use App\Support\BookingNotifier;
use App\Support\BookingWorkflow;
use App\Support\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SkybarController extends Controller
{
    public function catalog(): JsonResponse
    {
        $settings = SkybarSetting::query()->first();

        $areas = SkybarArea::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (SkybarArea $area): array => [
                'id' => $area->id,
                'name' => $area->name,
                'style' => $area->style,
                'capacity' => $area->capacity,
                'minimumSpend' => (float) $area->minimum_spend,
                'deposit' => (float) $area->deposit,
                'image' => Media::url($area->image),
            ]);

        return response()->json([
            'data' => [
                'areas' => $areas,
                'occasions' => SkybarOccasion::query()
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->pluck('name'),
                'seating' => SkybarSeatingOption::query()
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->pluck('name'),
                'openingTime' => $settings?->opening_time ?? '16:00',
                'closingTime' => $settings?->closing_time ?? '23:00',
            ],
        ]);
    }

    public function store(GuestContactRequest $request): JsonResponse
    {
        $data = array_merge($request->validated(), $request->validate([
            'areaId' => ['required', 'integer', 'exists:skybar_areas,id'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'time' => ['required', 'date_format:H:i'],
            'guests' => ['required', 'integer', 'min:1'],
            'seating' => ['required', 'string', Rule::exists('skybar_seating_options', 'name')->where('is_active', true)],
            'occasion' => ['required', 'string', Rule::exists('skybar_occasions', 'name')->where('is_active', true)],
            'requests' => ['nullable', 'string', 'max:2000'],
        ]));

        $area = SkybarArea::query()->findOrFail($data['areaId']);
        if ($data['guests'] > $area->capacity) {
            throw ValidationException::withMessages([
                'guests' => ['The guest count exceeds this area\'s capacity.'],
            ]);
        }

        $settings = SkybarSetting::query()->first();
        $openingTime = $settings?->opening_time ?? '16:00';
        $closingTime = $settings?->closing_time ?? '23:00';

        if ($data['time'] < $openingTime || $data['time'] > $closingTime) {
            throw ValidationException::withMessages([
                'time' => ['Choose a reservation time within skybar opening hours.'],
            ]);
        }

        $reservation = DB::transaction(function () use ($data, $area, $request): SkybarReservation {
            $user = $request->user();
            $ownerId = BookingAssignment::nextOwnerId('skybar');
            $reservation = SkybarReservation::create([
                'user_id' => $user?->id,
                'property_owner_id' => $ownerId,
                'reference' => 'SKY-'.Str::upper(Str::random(8)),
                'skybar_area_id' => $area->id,
                'area_name' => $area->name,
                'seating' => $data['seating'],
                'reservation_date' => $data['date'],
                'reservation_time' => $data['time'],
                'guests' => $data['guests'],
                'occasion' => $data['occasion'],
                'requests' => $data['requests'] ?? null,
                'minimum_spend' => $area->minimum_spend,
                'deposit' => $area->deposit,
                'status' => 'pending',
                'guest_name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone ?: $data['phone'],
            ]);
            ActivityLogger::record(ActivityLogger::actor($request), 'reservation.skybar.created', 'Skybar reservation submitted.', 'skybar_reservation', $reservation->id);
            BookingWorkflow::recordCreated('skybar', $reservation, $ownerId, $user?->id);

            return $reservation;
        });

        BookingNotifier::bookingRequested($reservation, 'skybar');

        return response()->json(['data' => $this->present($reservation)], 201);
    }

    public function cancel(Request $request, string $reference): JsonResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:2000']]);
        $reservation = BookingWorkflow::cancelForCustomer('skybar', $reference, $request->user(), $data['reason'] ?? null);
        BookingNotifier::cancelled($reservation, 'skybar', 'the customer');

        return response()->json(['data' => $this->present($reservation)]);
    }

    public function present(SkybarReservation $reservation): array
    {
        return [
            'id' => $reservation->id,
            'reference' => $reservation->reference,
            'guestName' => $reservation->guest_name,
            'email' => $reservation->email,
            'phone' => $reservation->phone,
            'status' => $reservation->status,
            'area' => $reservation->area_name,
            'seating' => $reservation->seating,
            'date' => $reservation->reservation_date->format('Y-m-d'),
            'time' => $reservation->reservation_time,
            'guests' => $reservation->guests,
            'occasion' => $reservation->occasion,
            'requests' => $reservation->requests,
            'minimumSpend' => (float) $reservation->minimum_spend,
            'deposit' => (float) $reservation->deposit,
            'createdAt' => $reservation->created_at?->toIso8601String(),
        ];
    }
}
