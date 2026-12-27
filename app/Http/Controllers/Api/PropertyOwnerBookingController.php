<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\BookingNotifier;
use App\Support\BookingWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PropertyOwnerBookingController extends Controller
{
    public function decide(Request $request, string $service, int $booking): RedirectResponse
    {
        abort_unless(in_array($service, ['rooms', 'restaurant', 'hall', 'skybar'], true), 404);
        $data = $request->validate([
            'decision' => ['required', 'in:approved,declined'],
            'reason' => ['nullable', 'string', 'max:2000', 'required_if:decision,declined'],
        ]);
        $result = BookingWorkflow::decide($service, $booking, Auth::guard('property_owner')->user(), $data['decision'], $data['reason'] ?? null);
        BookingNotifier::decision($result, $service, $data['decision']);

        return redirect()->to(route('property-owner.dashboard', absolute: false))
            ->with('status', $result->reference.' was '.$data['decision'].'.');
    }
}
