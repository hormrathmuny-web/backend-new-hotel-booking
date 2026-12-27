<?php

namespace App\Http\Controllers;

use App\Models\BookingNotification;
use App\Support\BookingNotifier;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminSessionController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin-login');
    }

    public function store(Request $request): RedirectResponse
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }

        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ], [
            'email.required' => 'Enter your email address.',
            'email.email' => 'Enter a valid email address.',
            'password.required' => 'Enter your password.',
        ]);

        try {
            $authenticated = Auth::guard('admin')->attempt(
                $credentials + ['is_active' => true, 'role' => 'admin'],
                $request->boolean('remember'),
            );
        } catch (QueryException $exception) {
            report($exception);

            return redirect()->route('admin.login')->withErrors([
                'service' => 'Service temporarily unavailable. Please try again shortly.',
            ])->withInput($request->only('email'));
        }

        if (! $authenticated) {
            return redirect()->route('admin.login')
                ->withErrors(['credentials' => 'Email or password is incorrect.'])
                ->withInput($request->only('email'));
        }

        $request->session()->regenerate();

        return redirect()->route('admin.dashboard');
    }

    public function dashboard(): View
    {
        return view('admin.dashboard', [
            'admin' => Auth::guard('admin')->user(),
            'notifications' => BookingNotification::query()->latest()->limit(100)->get(),
        ]);
    }

    public function retryNotification(BookingNotification $notification): RedirectResponse
    {
        if ($notification->status !== 'failed') {
            return redirect()->route('admin.dashboard')->with('notification_error', 'Only failed email notifications can be retried.');
        }

        BookingNotifier::retry($notification);

        return redirect()->route('admin.dashboard')->with('notification_status', 'Email notification retry completed.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
