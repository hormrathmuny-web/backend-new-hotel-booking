<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Support\ActivityLogger;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        try {
            $admin = Admin::query()->where('email', $data['email'])->first();

            if (! $admin || ! $admin->is_active || $admin->role !== 'admin' || ! Hash::check($data['password'], $admin->password)) {
                throw ValidationException::withMessages(['email' => ['Email or password is incorrect.']]);
            }

            ActivityLogger::record($admin, 'admin.auth.login', 'Administrator signed in.', 'admin', $admin->id);

            return response()->json(['data' => [
                'user' => $this->presentAdmin($admin),
                'token' => $this->issueToken($admin),
            ]]);
        } catch (QueryException $exception) {
            report($exception);

            return response()->json([
                'message' => 'Service temporarily unavailable. Please try again shortly.',
            ], 503);
        }
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->presentAdmin($request->user())]);
    }

    public function logout(Request $request): JsonResponse
    {
        $admin = $request->user();
        ActivityLogger::record($admin, 'admin.auth.logout', 'Administrator signed out.', 'admin', $admin->id);
        $request->attributes->get('admin_api_token')?->delete();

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

    private function presentAdmin(Admin $admin): array
    {
        return [
            'id' => $admin->id,
            'name' => $admin->name,
            'email' => $admin->email,
            'isAdmin' => true,
            'isActive' => (bool) $admin->is_active,
        ];
    }
}
