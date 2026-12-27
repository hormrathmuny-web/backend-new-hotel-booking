<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Signature('admin:reset-password {email?}')]
#[Description('Set a new password for an administrator account')]
class ResetAdminPasswordCommand extends Command
{
    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email') ?? $this->ask('Admin email') ?? ''));
        $admin = Admin::query()->where('email', $email)->first();

        if (! $admin) {
            $this->error('No admin account was found for that email.');

            return self::FAILURE;
        }

        $password = $this->secret('New password');
        $passwordConfirmation = $this->secret('Confirm new password');

        if ($password !== $passwordConfirmation) {
            $this->error('The password confirmation does not match.');

            return self::FAILURE;
        }

        $validator = Validator::make(['password' => $password], [
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $admin->password = $password;
        $admin->save();
        $admin->apiTokens()->delete();

        $this->info('Admin password updated. Sign in again with the new password.');

        return self::SUCCESS;
    }
}
