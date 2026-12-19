<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuestContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $input = $this->all();
        array_walk_recursive($input, static function (&$value): void {
            if (is_string($value)) {
                $value = trim($value);
            }
        });

        $input['name'] = $this->normalize($input['name'] ?? $input['guestName'] ?? null);
        $input['email'] = $this->normalize($input['email'] ?? null);
        $input['phone'] = $this->normalize($input['phone'] ?? null);

        $this->merge($input);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'string', 'email:rfc', 'max:150'],
            'phone' => ['required', 'string', 'max:25', 'regex:/^(?=(?:\D*\d){8,15}\D*$)\+?[0-9\s()\-]+$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Please enter your full name.',
            'name.min' => 'Your full name must be at least 2 characters.',
            'name.max' => 'Your full name must be 100 characters or fewer.',
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address.',
            'email.max' => 'Your email address must be 150 characters or fewer.',
            'phone.required' => 'Please enter your phone number so we can reach you.',
            'phone.regex' => 'Enter a phone number with 8 to 15 digits. You may use +, spaces, hyphens, or parentheses.',
        ];
    }

    private function normalize(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        return preg_replace('/\s+/', ' ', trim($value));
    }
}
