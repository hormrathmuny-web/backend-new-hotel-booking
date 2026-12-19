<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\ConciergeInquiry;
use App\Models\HallRequest;
use App\Models\RestaurantReservation;
use App\Models\SkybarReservation;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RequestController extends Controller
{
    private const STATUSES = ['requested', 'confirmed', 'cancelled', 'completed'];

    public function hallRequests(): JsonResponse
    {
        $requests = HallRequest::query()
            ->with('equipmentSelection')
            ->latest()
            ->get()
            ->map(fn (HallRequest $hallRequest): array => [
                'id' => $hallRequest->id,
                'reference' => $hallRequest->reference,
                'type' => $hallRequest->request_type,
                'status' => $hallRequest->status,
                'guestName' => $hallRequest->guest_name,
                'email' => $hallRequest->email,
                'phone' => $hallRequest->phone,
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
                'estimateTotal' => (float) $hallRequest->estimate_total,
                'estimateDeposit' => (float) $hallRequest->estimate_deposit,
                'notes' => $hallRequest->notes,
                'createdAt' => $hallRequest->created_at?->toIso8601String(),
            ]);

        return response()->json(['data' => $requests]);
    }

    public function updateHallRequest(Request $request, HallRequest $hallRequest): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(self::STATUSES)]]);
        DB::transaction(function () use ($request, $hallRequest, $data): void {
            $hallRequest->update(['status' => $data['status']]);
            ActivityLogger::record($request->user(), 'reservation.hall.status_changed', 'Hall request status changed to '.$data['status'].'.', 'hall_request', $hallRequest->id);
        });

        return response()->json(['data' => ['id' => $hallRequest->id, 'status' => $hallRequest->status]]);
    }

    public function restaurantReservations(): JsonResponse
    {
        $reservations = RestaurantReservation::query()
            ->latest()
            ->get()
            ->map(fn (RestaurantReservation $reservation): array => [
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
                'packageRequest' => $reservation->package_request,
                'dietaryNotes' => $reservation->dietary_notes,
                'specialRequests' => $reservation->special_requests,
                'createdAt' => $reservation->created_at?->toIso8601String(),
            ]);

        return response()->json(['data' => $reservations]);
    }

    public function updateRestaurantReservation(Request $request, RestaurantReservation $restaurantReservation): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(self::STATUSES)]]);
        DB::transaction(function () use ($request, $restaurantReservation, $data): void {
            $restaurantReservation->update(['status' => $data['status']]);
            ActivityLogger::record($request->user(), 'reservation.restaurant.status_changed', 'Restaurant reservation status changed to '.$data['status'].'.', 'restaurant_reservation', $restaurantReservation->id);
        });

        return response()->json(['data' => ['id' => $restaurantReservation->id, 'status' => $restaurantReservation->status]]);
    }

    public function skybarReservations(): JsonResponse
    {
        $reservations = SkybarReservation::query()
            ->latest()
            ->get()
            ->map(fn (SkybarReservation $reservation): array => [
                'id' => $reservation->id,
                'reference' => $reservation->reference,
                'status' => $reservation->status,
                'guestName' => $reservation->guest_name,
                'email' => $reservation->email,
                'phone' => $reservation->phone,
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
            ]);

        return response()->json(['data' => $reservations]);
    }

    public function updateSkybarReservation(Request $request, SkybarReservation $skybarReservation): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(self::STATUSES)]]);
        DB::transaction(function () use ($request, $skybarReservation, $data): void {
            $skybarReservation->update(['status' => $data['status']]);
            ActivityLogger::record($request->user(), 'reservation.skybar.status_changed', 'Skybar reservation status changed to '.$data['status'].'.', 'skybar_reservation', $skybarReservation->id);
        });

        return response()->json(['data' => ['id' => $skybarReservation->id, 'status' => $skybarReservation->status]]);
    }

    public function conciergeInquiries(): JsonResponse
    {
        $inquiries = ConciergeInquiry::query()
            ->latest()
            ->get()
            ->map(fn (ConciergeInquiry $inquiry): array => [
                'id' => $inquiry->id,
                'reference' => $inquiry->reference,
                'status' => $inquiry->status,
                'guestName' => $inquiry->guest_name,
                'email' => $inquiry->email,
                'phone' => $inquiry->phone,
                'attraction' => $inquiry->attraction_name,
                'activity' => $inquiry->activity,
                'date' => $inquiry->preferred_date?->format('Y-m-d'),
                'guests' => $inquiry->guests,
                'contact' => $inquiry->contact,
                'notes' => $inquiry->notes,
                'createdAt' => $inquiry->created_at?->toIso8601String(),
            ]);

        return response()->json(['data' => $inquiries]);
    }

    public function updateConciergeInquiry(Request $request, ConciergeInquiry $conciergeInquiry): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(self::STATUSES)]]);
        DB::transaction(function () use ($request, $conciergeInquiry, $data): void {
            $conciergeInquiry->update(['status' => $data['status']]);
            ActivityLogger::record($request->user(), 'concierge.inquiry.status_changed', 'Concierge inquiry status changed to '.$data['status'].'.', 'concierge_inquiry', $conciergeInquiry->id);
        });

        return response()->json(['data' => ['id' => $conciergeInquiry->id, 'status' => $conciergeInquiry->status]]);
    }
}
