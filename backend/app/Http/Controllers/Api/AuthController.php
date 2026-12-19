<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email'), Rule::unique('admins', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = DB::transaction(function () use ($data): User {
            $user = User::create($data);
            ActivityLogger::record($user, 'customer.registered', 'Customer account registered.', 'user', $user->id);

            return $user;
        });

        return response()->json([
            'data' => [
                'user' => $this->presentUser($user),
                'token' => $this->issueToken($user),
            ],
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()->where('email', $data['email'])->first();

        if (! $user || $user->is_admin || Admin::query()->where('email', $data['email'])->exists() || ! $user->is_active || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['These credentials do not match our records.'],
            ]);
        }

        ActivityLogger::record($user, 'auth.login', 'Customer signed in.', 'user', $user->id);

        return response()->json([
            'data' => [
                'user' => $this->presentUser($user),
                'token' => $this->issueToken($user),
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->presentUser($request->user())]);
    }

    public function logout(Request $request): JsonResponse
    {
        ActivityLogger::record($request->user(), 'auth.logout', 'Customer signed out.', 'user', $request->user()->id);
        $request->attributes->get('api_token')?->delete();

        return response()->json(['data' => ['message' => 'Signed out.']]);
    }

    private function issueToken(User $user): string
    {
        $user->apiTokens()->where('expires_at', '<=', now())->delete();
        $plainTextToken = Str::random(64);

        $user->apiTokens()->create([
            'token_hash' => hash('sha256', $plainTextToken),
            'expires_at' => now()->addDays(30),
        ]);

        return $plainTextToken;
    }

    private function presentUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'isAdmin' => (bool) $user->is_admin,
            'isActive' => (bool) $user->is_active,
        ];
    }
}
