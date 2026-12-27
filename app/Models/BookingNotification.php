<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['idempotency_key', 'service_type', 'booking_id', 'reference', 'recipient_email', 'notification_type', 'subject', 'status', 'attempt_count', 'last_error', 'sent_at'])]
class BookingNotification extends Model
{
    protected $table = 'booking_notifications';

    protected function casts(): array
    {
        return ['sent_at' => 'datetime'];
    }
}
