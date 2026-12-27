<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ManagementAuthController extends Controller
{
    public function csrf(): JsonResponse
    {
        return response()->json(['token' => csrf_token()]);
    }

    public function session(): JsonResponse
    {
        $account = Auth::guard('admin')->user() ?? Auth::guard('property_owner')->user();

        if (! $account || ! $account->is_active || ! in_array($account->role, ['admin', 'property_owner'], true)) {
            return response()->json(['message' => 'No management account is signed in.'], 401);
        }

        return response()->json(['data' => [
            'user' => $this->present($account),
            'token' => $account->role === 'admin' ? $this->issueToken($account) : null,
        ]]);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'remember' => ['sometimes', 'boolean'],
        ]);
        $identifier = mb_strtolower(trim($data['identifier']));

        try {
            $account = Admin::query()->whereRaw('LOWER(email) = ?', [$identifier])->first();
            if ($account) {
                if (! Hash::check($data['password'], $account->password)) {
                    return response()->json(['message' => 'Email or password is incorrect.'], 401);
                }

                if (! $account->is_active) {
                    return response()->json(['message' => 'This account is inactive. Contact an administrator.'], 403);
                }

                if (! in_array($account->role, ['admin', 'property_owner'], true)) {
                    return response()->json(['message' => 'This login page is for hotel management staff only.'], 403);
                }

                Auth::guard('admin')->logout();
                Auth::guard('property_owner')->logout();
                Auth::guard($account->role === 'admin' ? 'admin' : 'property_owner')
                    ->login($account, (bool) ($data['remember'] ?? false));
                $request->session()->regenerate();

                ActivityLogger::record(
                    $account,
                    $account->role.'.auth.login',
                    $account->role === 'admin' ? 'Administrator signed in.' : 'Property owner signed in.',
                    'admin',
                    $account->id,
                );

                return response()->json(['data' => [
                    'user' => $this->present($account),
                    'token' => $account->role === 'admin' ? $this->issueToken($account) : null,
                ]]);
            }

            $customer = filter_var($identifier, FILTER_VALIDATE_EMAIL)
                ? User::query()->whereRaw('LOWER(email) = ?', [$identifier])->first()
                : null;

            if ($customer && Hash::check($data['password'], $customer->password)) {
                return response()->json(['message' => 'This login page is for hotel management staff only.'], 403);
            }
        } catch (QueryException $exception) {
            report($exception);

            return response()->json(['message' => 'Service temporarily unavailable. Please try again shortly.'], 503);
        }

        return response()->json(['message' => 'Email or password is incorrect.'], 401);
    }

    public function logout(Request $request): JsonResponse
    {
        $account = Auth::guard('admin')->user() ?? Auth::guard('property_owner')->user();
        if ($account) {
            ActivityLogger::record(
                $account,
                $account->role.'.auth.logout',
                $account->role === 'admin' ? 'Administrator signed out.' : 'Property owner signed out.',
                'admin',
                $account->id,
            );
        }

        Auth::guard('admin')->logout();
        Auth::guard('property_owner')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['data' => ['message' => 'Signed out.']]);
    }

    private function issueToken(Admin $admin): string
    {
        $admin->apiTokens()->where('expires_at', '<=', now())->delete();
        $plainTextToken = Str::random(64);
        $admin->apiTokens()->create([
            'token_hash' => hash('sha256', $plainTextToken),
            'expires_at' => now()->addDays(30),
        ]);

        return $plainTextToken;
    }

    private function present(Admin $account): array
    {
        return [
            'id' => $account->id,
            'name' => $account->name,
            'email' => $account->email,
            'role' => $account->role,
            'isAdmin' => $account->role === 'admin',
            'isActive' => (bool) $account->is_active,
        ];
    }
}
