<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'service_type', 'booking_id', 'customer_id', 'booking_reference', 'payment_reference',
    'payment_method', 'amount', 'currency', 'merchant_reference', 'qr_md5',
    'transaction_reference', 'status', 'verification_status', 'verification_details',
    'expires_at', 'paid_at',
])]
class BookingPayment extends Model
{
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'verification_details' => 'array',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }
}
