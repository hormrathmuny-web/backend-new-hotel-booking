<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingHistory;
use App\Models\BookingPayment;
use App\Models\HallRequest;
use App\Models\RestaurantReservation;
use App\Models\SkybarReservation;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PropertyOwnerSessionController extends Controller
{
    private const SERVICES = [
        'rooms' => Booking::class,
        'restaurant' => RestaurantReservation::class,
        'hall' => HallRequest::class,
        'skybar' => SkybarReservation::class,
    ];

    public function create(): View|RedirectResponse
    {
        if (Auth::guard('property_owner')->check()) {
            return redirect()->route('property-owner.dashboard');
        }

        return view('property-owner.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        try {
            $authenticated = Auth::guard('property_owner')->attempt(
                $credentials + ['is_active' => true, 'role' => 'property_owner'],
            );
        } catch (QueryException $exception) {
            report($exception);

            return back()->withErrors(['service' => 'Service temporarily unavailable. Please try again shortly.'])
                ->onlyInput('email');
        }

        if (! $authenticated) {
            return back()->withErrors(['credentials' => 'Email or password is incorrect.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('property-owner.dashboard', absolute: false));
    }

    public function dashboard(Request $request): View
    {
        $owner = Auth::guard('property_owner')->user();
        $bookings = collect();

        foreach (self::SERVICES as $service => $model) {
            if ($request->filled('service') && $request->string('service')->toString() !== $service) {
                continue;
            }
            if (! $owner->services()->where('service_type', $service)->exists()) {
                continue;
            }

            $query = $model::query()->where('property_owner_id', $owner->id);
            if ($request->filled('status')) {
                $status = $request->string('status')->toString();
                $query->whereIn('status', match ($status) {
                    'pending' => ['pending', 'requested'],
                    'approved' => ['approved', 'confirmed'],
                    default => [$status],
                });
            }
            if ($request->filled('date')) {
                $dateColumn = match ($service) {
                    'rooms' => 'check_in',
                    'hall' => 'event_date',
                    default => 'reservation_date',
                };
                $query->whereDate($dateColumn, $request->string('date')->toString());
            }
            if ($request->filled('search')) {
                $search = '%'.$request->string('search')->toString().'%';
                $query->where(fn ($builder) => $builder
                    ->where('reference', 'like', $search)
                    ->orWhere('guest_name', 'like', $search)
                    ->orWhere('email', 'like', $search));
            }

            $query->latest()->limit(100)->get()->each(function ($booking) use ($service, $bookings): void {
                $booking->service_type = $service;
                $bookings->push($booking);
            });
        }

        $bookings = $bookings->sortByDesc('created_at')->values();
        $payments = collect();
        if (config('services.bakong.enabled')) {
            foreach ($bookings->groupBy('service_type') as $service => $serviceBookings) {
                BookingPayment::query()
                    ->where('service_type', $service)
                    ->whereIn('booking_id', $serviceBookings->pluck('id'))
                    ->latest('id')
                    ->get()
                    ->each(function (BookingPayment $payment) use ($payments): void {
                        $key = $payment->service_type.':'.$payment->booking_id;
                        if (! $payments->has($key)) {
                            $payments->put($key, $payment);
                        }
                    });
            }
        }
        $bookings->each(function ($booking) use ($payments): void {
            $booking->latest_payment = $payments->get($booking->service_type.':'.$booking->id);
        });
        $counts = collect(['pending', 'approved', 'declined', 'cancelled'])->mapWithKeys(function (string $status) use ($owner): array {
            $count = 0;
            foreach (self::SERVICES as $service => $model) {
                if ($owner->services()->where('service_type', $service)->exists()) {
                    $legacyStatuses = match ($status) {
                        'pending' => ['pending', 'requested'],
                        'approved' => ['approved', 'confirmed'],
                        default => [$status],
                    };
                    $count += $model::query()->where('property_owner_id', $owner->id)->whereIn('status', $legacyStatuses)->count();
                }
            }

            return [$status => $count];
        });
        $history = BookingHistory::query()->where('actor_admin_id', $owner->id)->latest()->limit(12)->get();

        return view('property-owner.dashboard', compact('owner', 'bookings', 'counts', 'history'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('property_owner')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect(config('services.frontend.url').'/management/login');
    }
}
