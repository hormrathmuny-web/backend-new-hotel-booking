<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class RegisterController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Register Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles the registration of new users as well as their
    | validation and creation. By default this controller uses a trait to
    | provide this functionality without requiring any additional code.
    |
    */

    use RegistersUsers;

    /**
     * Where to redirect users after registration.
     *
     * @var string
     */
    protected $redirectTo = '/home';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest');
    }

    /**
     * Get a validator for an incoming registration request.
     *
     * @return \Illuminate\Contracts\Validation\Validator
     */
    protected function validator(array $data)
    {
        $data['email'] = mb_strtolower(trim($data['email'] ?? ''));
        $data['phone'] = preg_replace('/[\s()\-]/', '', trim($data['phone'] ?? ''));

        return Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email'), Rule::unique('admins', 'email')],
            'phone' => ['required', 'string', 'max:30', 'regex:/^(?=(?:\D*\d){8,15}\D*$)\+?[0-9\s()\-]+$/', Rule::unique('users', 'phone')],
            'password' => ['required', 'string', Password::min(12)->letters()->mixedCase()->numbers()->symbols(), 'confirmed'],
            'terms_accepted' => ['accepted'],
        ], [
            'email.unique' => 'Unable to register with these details.',
            'phone.unique' => 'This phone number is already registered.',
        ]);
    }

    /**
     * Create a new user instance after a valid registration.
     */
    protected function create(array $data): User
    {
        try {
            return User::create([
                'name' => $data['name'],
                'email' => mb_strtolower(trim($data['email'])),
                'phone' => preg_replace('/[\s()\-]/', '', trim($data['phone'])),
                'terms_accepted_at' => now(),
                'password' => Hash::make($data['password']),
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            $message = $this->duplicateIdentifierMessage($exception);
            if ($message === null) {
                throw $exception;
            }

            throw ValidationException::withMessages([$message['field'] => [$message['text']]]);
        }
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
