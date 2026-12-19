<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuestContactRequest;
use App\Models\Attraction;
use App\Models\ConciergeInquiry;
use App\Support\ActivityLogger;
use App\Support\GuestRequestConfirmation;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ConciergeInquiryController extends Controller
{
    public function store(GuestContactRequest $request): JsonResponse
    {
        $data = array_merge($request->validated(), $request->validate([
            'attractionId' => ['required', 'integer', 'exists:attractions,id'],
            'activity' => ['required', 'string', 'max:255'],
            'date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'guests' => ['required', 'integer', 'min:1', 'max:30'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]));

        $attraction = Attraction::query()->findOrFail($data['attractionId']);

        $inquiry = DB::transaction(function () use ($data, $attraction, $request): ConciergeInquiry {
            $inquiry = ConciergeInquiry::create([
                'reference' => 'EXP-'.Str::upper(Str::random(8)),
                'attraction_id' => $attraction->id,
                'attraction_name' => $attraction->name,
                'activity' => $data['activity'],
                'preferred_date' => $data['date'] ?? null,
                'guests' => $data['guests'],
                'contact' => $data['email'],
                'guest_name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'notes' => $data['notes'] ?? null,
                'status' => 'requested',
            ]);
            ActivityLogger::record(ActivityLogger::actor($request), 'concierge.inquiry.created', 'Concierge inquiry submitted.', 'concierge_inquiry', $inquiry->id);

            return $inquiry;
        });

        GuestRequestConfirmation::send($inquiry->email, 'concierge inquiry', $inquiry->reference);

        return response()->json(['data' => $this->present($inquiry)], 201);
    }

    public function cancel(string $reference): JsonResponse
    {
        $inquiry = ConciergeInquiry::query()->where('reference', $reference)->firstOrFail();

        if ($inquiry->status !== 'cancelled') {
            DB::transaction(function () use ($inquiry): void {
                $inquiry->update(['status' => 'cancelled']);
                ActivityLogger::record(ActivityLogger::actor(request()), 'concierge.inquiry.cancelled', 'Concierge inquiry cancelled.', 'concierge_inquiry', $inquiry->id);
            });
        }

        return response()->json(['data' => $this->present($inquiry)]);
    }

    public function present(ConciergeInquiry $inquiry): array
    {
        return [
            'id' => $inquiry->id,
            'reference' => $inquiry->reference,
            'guestName' => $inquiry->guest_name,
            'email' => $inquiry->email,
            'phone' => $inquiry->phone,
            'status' => $inquiry->status,
            'attraction' => $inquiry->attraction_name,
            'activity' => $inquiry->activity,
            'date' => $inquiry->preferred_date?->format('Y-m-d'),
            'guests' => $inquiry->guests,
            'contact' => $inquiry->contact,
            'notes' => $inquiry->notes,
            'createdAt' => $inquiry->created_at?->toIso8601String(),
        ];
    }
}
