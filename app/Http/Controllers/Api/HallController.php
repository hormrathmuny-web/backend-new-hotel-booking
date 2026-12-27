<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuestContactRequest;
use App\Models\HallCateringOption;
use App\Models\HallEquipment;
use App\Models\HallOption;
use App\Models\HallPackage;
use App\Models\HallRequest;
use App\Models\HallRequestEquipment;
use App\Models\HallSetting;
use App\Models\HallVenue;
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

class HallController extends Controller
{
    public function catalog(): JsonResponse
    {
        $venues = HallVenue::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (HallVenue $venue): array => [
                'id' => $venue->id,
                'name' => $venue->name,
                'description' => $venue->description,
                'capacity' => $venue->capacity,
                'hourlyRate' => (float) $venue->hourly_rate,
                'image' => Media::url($venue->image),
            ]);

        $equipment = HallEquipment::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (HallEquipment $item): array => [
                'id' => $item->id,
                'name' => $item->name,
                'price' => (float) $item->price,
            ]);

        $catering = HallCateringOption::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (HallCateringOption $item): array => [
                'id' => $item->id,
                'name' => $item->name,
                'pricePerGuest' => (float) $item->price_per_guest,
            ]);

        $packages = HallPackage::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (HallPackage $item): array => [
                'id' => $item->id,
                'name' => $item->name,
                'price' => (float) $item->price,
            ]);

        $options = HallOption::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy('type')
            ->map(fn ($group) => $group->pluck('name')->values());

        return response()->json([
            'data' => [
                'venues' => $venues,
                'equipment' => $equipment,
                'catering' => $catering,
                'packages' => $packages,
                'eventTypes' => $options->get('event_type', []),
                'seating' => $options->get('seating', []),
                'depositPercent' => (float) (HallSetting::query()->first()?->deposit_percent ?? 25),
            ],
        ]);
    }

    public function store(GuestContactRequest $request): JsonResponse
    {
        $data = array_merge($request->validated(), $request->validate([
            'requestType' => ['required', Rule::in(['quote', 'booking'])],
            'venueId' => ['required', 'integer', 'exists:hall_venues,id'],
            'eventType' => ['required', 'string', Rule::exists('hall_options', 'name')->where(
                fn ($query) => $query->where('type', 'event_type')->where('is_active', true),
            )],
            'eventDate' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'startTime' => ['required', 'date_format:H:i'],
            'duration' => ['required', 'integer', Rule::in([2, 3, 4, 5, 6, 8, 10, 12])],
            'guests' => ['required', 'integer', 'min:1'],
            'seating' => ['required', 'string', Rule::exists('hall_options', 'name')->where(
                fn ($query) => $query->where('type', 'seating')->where('is_active', true),
            )],
            'equipment' => ['nullable', 'array'],
            'equipment.*' => ['integer', 'exists:hall_equipment,id'],
            'cateringId' => ['required', 'integer', 'exists:hall_catering_options,id'],
            'packageId' => ['required', 'integer', 'exists:hall_packages,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]));

        $venue = HallVenue::query()->findOrFail($data['venueId']);
        if ($data['guests'] > $venue->capacity) {
            throw ValidationException::withMessages([
                'guests' => ['The guest count exceeds this venue\'s capacity.'],
            ]);
        }

        $catering = HallCateringOption::query()->findOrFail($data['cateringId']);
        $package = HallPackage::query()->findOrFail($data['packageId']);
        $equipment = HallEquipment::query()
            ->whereIn('id', $data['equipment'] ?? [])
            ->get();
        $depositPercent = (float) (HallSetting::query()->first()?->deposit_percent ?? 25);

        $hallTotal = (float) $venue->hourly_rate * (int) $data['duration'];
        $equipmentTotal = (float) $equipment->sum('price');
        $cateringTotal = (float) $catering->price_per_guest * (int) $data['guests'];
        $total = $hallTotal + $equipmentTotal + $cateringTotal + (float) $package->price;

        $hallRequest = DB::transaction(function () use (
            $data, $venue, $catering, $package, $equipment, $depositPercent, $total, $request
        ): HallRequest {
            $user = $request->user();
            $ownerId = BookingAssignment::nextOwnerId('hall');
            $hallRequest = HallRequest::create([
                'user_id' => $user?->id,
                'property_owner_id' => $ownerId,
                'reference' => 'EVT-'.Str::upper(Str::random(8)),
                'request_type' => $data['requestType'],
                'status' => 'pending',
                'guest_name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone ?: $data['phone'],
                'hall_venue_id' => $venue->id,
                'venue_name' => $venue->name,
                'event_type' => $data['eventType'],
                'event_date' => $data['eventDate'],
                'start_time' => $data['startTime'],
                'duration_hours' => $data['duration'],
                'guests' => $data['guests'],
                'seating' => $data['seating'],
                'hall_catering_option_id' => $catering->id,
                'catering_name' => $catering->name,
                'hall_package_id' => $package->id,
                'package_name' => $package->name,
                'estimate_total' => $total,
                'estimate_deposit' => $total * $depositPercent / 100,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($equipment as $item) {
                HallRequestEquipment::create([
                    'hall_request_id' => $hallRequest->id,
                    'hall_equipment_id' => $item->id,
                    'equipment_name' => $item->name,
                    'price' => $item->price,
                ]);
            }

            ActivityLogger::record(ActivityLogger::actor($request), 'reservation.hall.created', 'Hall request submitted.', 'hall_request', $hallRequest->id);
            BookingWorkflow::recordCreated('hall', $hallRequest, $ownerId, $user?->id);

            return $hallRequest;
        });

        BookingNotifier::bookingRequested($hallRequest, 'hall');

        return response()->json([
            'data' => $this->present($hallRequest, [
                'hall' => $hallTotal,
                'equipmentTotal' => $equipmentTotal,
                'cateringTotal' => $cateringTotal,
                'total' => $total,
                'deposit' => $total * $depositPercent / 100,
            ]),
        ], 201);
    }

    public function cancel(Request $request, string $reference): JsonResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:2000']]);
        $hallRequest = BookingWorkflow::cancelForCustomer('hall', $reference, $request->user(), $data['reason'] ?? null);
        BookingNotifier::cancelled($hallRequest, 'hall', 'the customer');

        return response()->json(['data' => $this->present($hallRequest)]);
    }

    public function present(HallRequest $hallRequest, ?array $estimate = null): array
    {
        $hallRequest->loadMissing('equipmentSelection');
        $total = (float) $hallRequest->estimate_total;

        return [
            'id' => $hallRequest->id,
            'reference' => $hallRequest->reference,
            'guestName' => $hallRequest->guest_name,
            'email' => $hallRequest->email,
            'phone' => $hallRequest->phone,
            'type' => $hallRequest->request_type,
            'status' => $hallRequest->status,
            'venue' => $hallRequest->venue_name,
            'eventType' => $hallRequest->event_type,
            'eventDate' => $hallRequest->event_date->format('Y-m-d'),
            'startTime' => $hallRequest->start_time,
            'duration' => $hallRequest->duration_hours,
            'guests' => $hallRequest->guests,
            'seating' => $hallRequest->seating,
            'equipment' => $hallRequest->equipmentSelection->pluck('equipment_name')->values(),
            'catering' => $hallRequest->catering_name,
            'package' => $hallRequest->package_name,
            'estimate' => $estimate ?? [
                'total' => $total,
                'deposit' => (float) $hallRequest->estimate_deposit,
            ],
            'notes' => $hallRequest->notes,
            'createdAt' => $hallRequest->created_at?->toIso8601String(),
        ];
    }
}
