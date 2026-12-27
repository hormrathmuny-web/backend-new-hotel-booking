<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class GuestRequestConfirmation
{
    public static function send(string $email, string $service, string $reference): void
    {
        if (config('mail.default') === 'log') {
            return;
        }

        try {
            Mail::raw(
                "We received your {$service} request. Your reference is {$reference}. The hotel team will contact you to confirm the details.",
                function ($message) use ($email, $service): void {
                    $message->to($email)->subject("StayEasy {$service} request received");
                },
            );
        } catch (Throwable $exception) {
            Log::warning('Guest request confirmation email could not be sent.', [
                'exception' => $exception::class,
                'service' => $service,
            ]);
        }
    }
}
