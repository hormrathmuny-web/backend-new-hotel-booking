<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $request->merge(['phone' => self::normalizePhone((string) $request->input('phone', ''))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email'), Rule::unique('admins', 'email')],
            'phone' => ['required', 'string', 'max:30', 'regex:/^(?=(?:\D*\d){8,15}\D*$)\+?[0-9\s()\-]+$/', Rule::unique('users', 'phone')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'terms_accepted' => ['accepted'],
        ], [
            'phone.unique' => 'This phone number is already registered.',
        ]);

        try {
            $user = DB::transaction(function () use ($data): User {
                $user = User::query()->create([
                    'name' => $data['name'],
                    'email' => mb_strtolower($data['email']),
                    'phone' => $data['phone'],
                    'password' => $data['password'],
                    'terms_accepted_at' => now(),
                ]);
                ActivityLogger::record($user, 'customer.registered', 'Customer account registered.', 'user', $user->id);

                return $user;
            });
        } catch (UniqueConstraintViolationException $exception) {
            $message = $this->duplicateIdentifierMessage($exception);
            if ($message === null) {
                throw $exception;
            }

            throw ValidationException::withMessages([$message['field'] => [$message['text']]]);
        }

        $emailDeliverySent = $this->sendVerificationEmail($user);

        return response()->json([
            'data' => [
                'user' => $this->presentUser($user),
                'token' => $this->issueToken($user),
                'emailVerificationRequired' => true,
                'emailDeliverySent' => $emailDeliverySent,
                'emailDeliveryMessage' => $emailDeliverySent
                    ? 'A verification email was accepted for delivery.'
                    : 'Your account was created, but we could not send the verification email. Check the mail settings and try resending.',
            ],
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'identifier' => ['nullable', 'string', 'max:255', 'required_without_all:email,phone'],
            'email' => ['nullable', 'email:rfc', 'max:255', 'required_without_all:identifier,phone'],
            'phone' => ['nullable', 'string', 'max:30', 'required_without_all:identifier,email'],
            'password' => ['required', 'string'],
        ]);
        $identifier = $data['identifier'] ?? $data['email'] ?? self::normalizePhone($data['phone']);
        $isEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false;
        $normalizedIdentifier = $isEmail ? mb_strtolower($identifier) : self::normalizePhone($identifier);
        $user = User::query()->where($isEmail ? 'email' : 'phone', $normalizedIdentifier)->first();

        if (! $user || $user->is_admin || Admin::query()->where('email', $user->email)->exists() || ! $user->is_active || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'identifier' => ['These credentials do not match our records.'],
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

    public function resendVerification(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        if ($user->hasVerifiedEmail()) {
            return response()->json(['data' => ['message' => 'Your email address is already verified.']]);
        }

        if (! $this->sendVerificationEmail($user)) {
            return response()->json([
                'message' => 'We could not send the verification email. Please try again later.',
                'errors' => ['email' => ['Email delivery failed. Please try again later.']],
            ], 503);
        }

        return response()->json(['data' => ['message' => 'A verification email was accepted for delivery. Check your inbox and spam folder.'], 'status' => 202], 202);
    }

    public function logout(Request $request): JsonResponse
    {
        ActivityLogger::record($request->user(), 'auth.logout', 'Customer signed out.', 'user', $request->user()->id);
        $request->attributes->get('api_token')?->delete();

        return response()->json(['data' => ['message' => 'Signed out.']]);
    }

    private function sendVerificationEmail(User $user): bool
    {
        try {
            $user->sendEmailVerificationNotification();

            return true;
        } catch (Throwable $exception) {
            report($exception);
            Log::warning('Customer email verification notification could not be sent.', ['user_id' => $user->id]);

            return false;
        }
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
            'phone' => $user->phone,
            'emailVerified' => $user->hasVerifiedEmail(),
            'phoneVerified' => $user->phone_verified_at !== null,
            'createdAt' => $user->created_at?->toIso8601String(),
            'isAdmin' => (bool) $user->is_admin,
            'isActive' => (bool) $user->is_active,
        ];
    }

    private static function normalizePhone(string $phone): string
    {
        return preg_replace('/[\s()\-]/', '', trim($phone)) ?? trim($phone);
    }

    /**
     * @return array{field: string, text: string}|null
     */
    private function duplicateIdentifierMessage(UniqueConstraintViolationException $exception): ?array
    {
        if (str_contains($exception->getMessage(), 'users_phone_unique') || str_contains($exception->getMessage(), 'users.phone')) {
            return ['field' => 'phone', 'text' => 'This phone number is already registered.'];
        }

        if (str_contains($exception->getMessage(), 'users_email_unique')
            || str_contains($exception->getMessage(), 'admins_email_unique')
            || str_contains($exception->getMessage(), 'users.email')) {
            return ['field' => 'email', 'text' => 'Unable to register with these details.'];
        }

        return null;
    }
}
