<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookingHistory;
use App\Models\BookingNotification;
use App\Support\BookingNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BookingAuditController extends Controller
{
    public function history(Request $request): JsonResponse
    {
        $query = BookingHistory::query()->latest();
        if ($request->filled('service')) {
            $query->where('service_type', $request->string('service')->toString());
        }
        if ($request->filled('reference')) {
            $query->where('reference', $request->string('reference')->toString());
        }

        return response()->json(['data' => $query->limit(200)->get()]);
    }

    public function notifications(): JsonResponse
    {
        $notifications = BookingNotification::query()->latest()->limit(200)->get([
            'id', 'service_type', 'booking_id', 'reference', 'recipient_email', 'notification_type',
            'subject', 'status', 'attempt_count', 'last_error', 'sent_at', 'created_at',
        ]);

        return response()->json(['data' => $notifications]);
    }

    public function retry(BookingNotification $notification): JsonResponse
    {
        if ($notification->status !== 'failed') {
            throw ValidationException::withMessages(['notification' => ['Only failed notifications can be retried.']]);
        }
        BookingNotifier::retry($notification->fresh());

        return response()->json(['data' => [
            'id' => $notification->id,
            'status' => $notification->fresh()->status,
            'attemptCount' => $notification->fresh()->attempt_count,
        ]]);
    }
}
