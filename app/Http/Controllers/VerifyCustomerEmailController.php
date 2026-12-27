<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerifyCustomerEmailController extends Controller
{
    public function __invoke(Request $request, int $id, string $hash): View
    {
        $user = User::query()->findOrFail($id);
        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return view('auth.email-verified', [
            'frontendUrl' => rtrim((string) config('services.frontend.url'), '/'),
        ]);
    }
}
