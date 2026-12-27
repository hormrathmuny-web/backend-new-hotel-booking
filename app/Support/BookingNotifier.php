<?php

namespace App\Support;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\BookingHistory;
use App\Models\BookingNotification;
use App\Models\BookingPayment;
use App\Models\HallRequest;
use App\Models\RestaurantReservation;
use App\Models\SiteSetting;
use App\Models\SkybarReservation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PHPMailer\PHPMailer\PHPMailer;
use Throwable;

class BookingNotifier
{
    private const MODELS = [
        'rooms' => Booking::class,
        'restaurant' => RestaurantReservation::class,
        'hall' => HallRequest::class,
        'skybar' => SkybarReservation::class,
    ];

    public static function retry(BookingNotification $notification): void
    {
        if ($notification->status !== 'failed') {
            return;
        }

        $model = self::MODELS[$notification->service_type] ?? null;
        $booking = $model ? $model::query()->find($notification->booking_id) : null;
        if (! $booking) {
            $notification->update(['last_error' => 'The related booking no longer exists.']);

            return;
        }

        if (str_starts_with($notification->notification_type, 'request_')) {
            self::bookingRequested($booking, $notification->service_type);
        } elseif (str_starts_with($notification->notification_type, 'cancelled_')) {
            self::cancelled($booking, $notification->service_type, $booking->cancelled_by_user_id ? 'the customer' : 'an administrator');
        } elseif (str_starts_with($notification->notification_type, 'decision_customer_')) {
            self::decision($booking, $notification->service_type, str_ends_with($notification->notification_type, 'approved') ? 'approved' : 'declined');
        } elseif (str_starts_with($notification->notification_type, 'payment_paid_')) {
            preg_match('/^payment_paid_(?:owner_|customer_|admin_)(\d+)/', $notification->notification_type, $matches);
            $payment = BookingPayment::query()->find((int) ($matches[1] ?? 0));
            if ($payment) {
                self::paymentSucceeded($booking, $notification->service_type, $payment);
            }
        }
    }

    public static function bookingRequested(Model $booking, string $service): void
    {
        self::send($booking, $service, 'request_customer', $booking->email, 'Your Booking Request Has Been Received', 'Your booking request has been received and is pending Property Owner approval.', 'customer');

        $owner = Admin::query()->find($booking->property_owner_id);
        if ($owner && $owner->is_active && $owner->role === 'property_owner') {
            self::send($booking, $service, 'request_owner', $owner->email, 'New Booking Request – Action Required', 'A new request is waiting for your review.', 'owner');
        }

        Admin::query()->where('role', 'admin')->where('is_active', true)->orderBy('id')->each(function (Admin $admin) use ($booking, $service): void {
            self::send($booking, $service, 'request_admin_'.$admin->id, $admin->email, 'New Booking Request', 'A new booking request has been submitted.', 'admin');
        });
    }

    public static function decision(Model $booking, string $service, string $decision): void
    {
        $subject = $decision === 'approved' ? 'Your Booking Has Been Approved' : 'Update Regarding Your Booking Request';
        $detail = $decision === 'approved'
            ? 'Your booking request has been approved.'
            : 'This booking request was declined.'.($booking->decline_reason ? ' Reason: '.$booking->decline_reason : '');

        self::send($booking, $service, 'decision_customer_'.$decision, $booking->email, $subject, $detail, 'customer');
    }

    public static function cancelled(Model $booking, string $service, string $cancelledBy): void
    {
        $previousStatus = BookingHistory::query()
            ->where('service_type', $service)
            ->where('booking_id', $booking->getKey())
            ->where('action', 'booking.cancelled')
            ->latest('id')
            ->value('previous_status');
        $detail = 'Booking cancellation completed by '.$cancelledBy.'.';
        if ($previousStatus) {
            $detail .= ' Previous status: '.$previousStatus.'.';
        }
        if ($booking->cancelled_at) {
            $detail .= ' Cancellation date: '.Carbon::parse($booking->cancelled_at)->toDateTimeString().'.';
        }
        if ($booking->cancellation_reason) {
            $detail .= ' Reason: '.$booking->cancellation_reason;
        }

        $owner = Admin::query()->find($booking->property_owner_id);
        if ($owner && $owner->is_active && $owner->role === 'property_owner') {
            self::send($booking, $service, 'cancelled_owner', $owner->email, 'Booking Cancellation Notification', $detail, 'owner');
        }
        Admin::query()->where('role', 'admin')->where('is_active', true)->orderBy('id')->each(function (Admin $admin) use ($booking, $service, $detail): void {
            self::send($booking, $service, 'cancelled_admin_'.$admin->id, $admin->email, 'Booking Cancellation Notification', $detail, 'admin');
        });
        self::send($booking, $service, 'cancelled_customer', $booking->email, 'Your Booking Has Been Cancelled', $detail, 'customer');
    }

    public static function paymentSucceeded(Model $booking, string $service, BookingPayment $payment): void
    {
        $detail = implode(' · ', [
            'KHQR payment successfully verified by Bakong.',
            'Booking reference: '.$payment->booking_reference,
            'Customer: '.$booking->guest_name.' ('.$booking->email.') · '.$booking->phone,
            'Service: '.ucfirst($service),
            'Amount paid: '.$payment->currency.' '.number_format((float) $payment->amount, 2),
            'Payment reference: '.$payment->payment_reference,
            'Bakong transaction: '.$payment->transaction_reference,
            'Payment date: '.$payment->paid_at?->toDateTimeString(),
            'Payment status: paid',
            'Booking status: '.$booking->status.' (payment does not approve the booking).',
        ]);

        $owner = Admin::query()->find($booking->property_owner_id);
        if ($owner && $owner->is_active && $owner->role === 'property_owner') {
            self::send($booking, $service, 'payment_paid_owner_'.$payment->id, $owner->email, 'Booking Payment Verified · '.$booking->reference, $detail, 'owner');
        }
        Admin::query()->where('role', 'admin')->where('is_active', true)->orderBy('id')->each(function (Admin $admin) use ($booking, $service, $payment, $detail): void {
            self::send($booking, $service, 'payment_paid_admin_'.$payment->id.'_'.$admin->id, $admin->email, 'Booking Payment Verified · '.$booking->reference, $detail, 'admin');
        });
        self::send($booking, $service, 'payment_paid_customer_'.$payment->id, $booking->email, 'KHQR Payment Receipt · '.$booking->reference, $detail, 'customer');
    }

    private static function send(Model $booking, string $service, string $type, string $recipient, string $subject, string $detail, string $audience): void
    {
        $key = implode(':', [$service, $booking->getKey(), $type]);
        DB::table('booking_notifications')->insertOrIgnore([
            'idempotency_key' => $key,
            'service_type' => $service,
            'booking_id' => $booking->getKey(),
            'reference' => $booking->reference,
            'recipient_email' => $recipient,
            'notification_type' => $type,
            'subject' => $subject,
            'status' => 'queued',
            'attempt_count' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $notice = BookingNotification::query()->where('idempotency_key', $key)->firstOrFail();
        $claimed = BookingNotification::query()->whereKey($notice->id)
            ->where(function ($query): void {
                $query->whereIn('status', ['queued', 'failed'])
                    ->orWhere(fn ($stale) => $stale->where('status', 'sending')->where('updated_at', '<', now()->subMinutes(15)));
            })
            ->update([
                'status' => 'sending',
                'attempt_count' => DB::raw('attempt_count + 1'),
                'last_error' => null,
                'updated_at' => now(),
            ]);
        if ($claimed !== 1) {
            return;
        }

        try {
            if (! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
                throw new \InvalidArgumentException('The notification recipient email address is invalid.');
            }

            $mailerConfig = config('mail.mailers.smtp');
            if (config('mail.default') !== 'smtp' || empty($mailerConfig['host']) || empty($mailerConfig['username']) || empty($mailerConfig['password'])) {
                throw new \RuntimeException('SMTP is not configured. Set MAIL_MAILER=smtp and the MAIL_* credentials in the backend environment.');
            }

            $settings = SiteSetting::query()->first();
            $mailer = new PHPMailer(true);
            $mailer->isSMTP();
            $mailer->Host = $mailerConfig['host'];
            $mailer->Port = (int) $mailerConfig['port'];
            $mailer->SMTPAuth = true;
            $mailer->Username = $mailerConfig['username'];
            $mailer->Password = $mailerConfig['password'];
            $mailer->SMTPSecure = ($mailerConfig['scheme'] ?? null) === 'smtps' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $mailer->Timeout = 10;
            $mailer->CharSet = PHPMailer::CHARSET_UTF8;
            $mailer->setFrom(config('mail.from.address'), $settings?->hotel_name ?: config('mail.from.name'));
            $mailer->addAddress($recipient);
            $replyTo = $settings?->email ?: config('mail.from.address');
            if (filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
                $mailer->addReplyTo($replyTo, $settings?->hotel_name ?: config('mail.from.name'));
            }
            $mailer->isHTML(true);
            $mailer->Subject = $subject;
            $mailer->Body = self::layout($subject, $detail, $booking, $service, $audience, $settings);
            $mailer->AltBody = self::plainText($subject, $detail, $booking, $service, $audience, $settings);
            $mailer->send();

            $notice->update(['status' => 'sent', 'sent_at' => now(), 'last_error' => null]);
            BookingWorkflow::history($service, $booking, 'notification.sent', $booking->status, $booking->status, null, null, 'system', 'SMTP accepted '.$type.' notification for '.$recipient.'.');
        } catch (Throwable $exception) {
            report($exception);
            $notice->update(['status' => 'failed', 'last_error' => mb_substr($exception->getMessage(), 0, 4000)]);
            BookingWorkflow::history($service, $booking, 'notification.failed', $booking->status, $booking->status, null, null, 'system', 'Notification '.$type.' failed and is available for retry.');
        }
    }

    private static function layout(string $subject, string $detail, Model $booking, string $service, string $audience, ?SiteSetting $settings): string
    {
        $hotelName = $settings?->hotel_name ?: config('app.name', 'Hotel');
        $bookingDetails = self::details($booking, $service);
        $rows = '';
        foreach ($bookingDetails as $label => $value) {
            $rows .= '<tr><td style="padding:9px 0;color:#66756c;width:42%">'.e($label).'</td><td style="padding:9px 0;font-weight:600">'.e($value).'</td></tr>';
        }
        $dashboardUrl = $audience === 'owner' ? route('property-owner.dashboard') : ($audience === 'admin' ? route('admin.dashboard') : null);
        $dashboard = $dashboardUrl ? '<p style="margin-top:24px"><a style="display:inline-block;padding:12px 18px;background:#183b31;color:#fff;text-decoration:none" href="'.e($dashboardUrl).'">View booking dashboard</a></p>' : '';
        $statusColor = $booking->status === 'cancelled' ? '#8d4038' : '#183b31';
        $contact = collect([$settings?->email, $settings?->phone, $settings?->address])->filter()->map(fn (string $value): string => e($value))->implode(' · ');

        return '<!doctype html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head><body style="margin:0;background:#f5f2e9;font-family:Arial,sans-serif;color:#25342d"><table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td align="center" style="padding:28px 12px"><table role="presentation" width="600" style="width:100%;max-width:600px;background:#fffefa;border:1px solid #dce1d8" cellspacing="0" cellpadding="0"><tr><td style="padding:22px 28px;background:#183b31;color:#fff;font-size:18px;font-weight:bold;letter-spacing:1px">'.e($hotelName).'</td></tr><tr><td style="padding:28px"><h1 style="margin:0 0 18px;font:normal 28px Georgia,serif;color:#183b31">'.e($subject).'</h1><p>'.e($detail).'</p><p style="padding:12px 16px;background:#f1f3ee"><strong>Booking reference:</strong> '.e($booking->reference).'<br><strong>Status:</strong> <span style="color:'.$statusColor.'">'.e(ucfirst((string) $booking->status)).'</span></p><table role="presentation" width="100%" cellspacing="0" cellpadding="0">'.$rows.'</table>'.$dashboard.'<p style="margin-top:26px;color:#66756c;font-size:13px">For help, contact '.($contact !== '' ? $contact : e(config('mail.from.address'))).'.</p></td></tr><tr><td style="padding:16px 28px;background:#183b31;color:#fff;font-size:12px">'.e($hotelName).' · Thank you for choosing us.</td></tr></table></td></tr></table></body></html>';
    }

    private static function details(Model $booking, string $service): array
    {
        $details = [
            'Customer' => $booking->guest_name,
            'Email' => $booking->email,
            'Phone' => $booking->phone,
            'Service' => match ($service) {
                'rooms' => 'Room booking',
                'hall' => 'Hall booking',
                'restaurant' => 'Restaurant booking',
                default => 'Skybar booking',
            },
        ];

        if ($service === 'rooms') {
            $booking->loadMissing('roomType');
            $details += [
                'Room type' => $booking->roomType?->name,
                'Check-in' => $booking->check_in?->format('Y-m-d'),
                'Check-out' => $booking->check_out?->format('Y-m-d'),
                'Adults' => $booking->adults,
                'Children' => $booking->children,
                'Total price' => $booking->total !== null ? '$'.number_format((float) $booking->total, 2) : null,
            ];
        } elseif ($service === 'hall') {
            $booking->loadMissing('equipmentSelection');
            $details += [
                'Hall' => $booking->venue_name,
                'Event type' => $booking->event_type,
                'Event date and time' => trim(($booking->event_date?->format('Y-m-d') ?? '').' '.$booking->start_time),
                'Duration' => $booking->duration_hours !== null ? $booking->duration_hours.' hours' : null,
                'Attendees' => $booking->guests,
                'Seating' => $booking->seating,
                'Package' => $booking->package_name,
                'Catering' => $booking->catering_name,
                'Equipment' => $booking->equipmentSelection->pluck('equipment_name')->filter()->implode(', '),
                'Estimated total' => $booking->estimate_total !== null ? '$'.number_format((float) $booking->estimate_total, 2) : null,
                'Estimated deposit' => $booking->estimate_deposit !== null ? '$'.number_format((float) $booking->estimate_deposit, 2) : null,
                'Notes' => $booking->notes,
            ];
        } elseif ($service === 'restaurant') {
            $details += [
                'Restaurant date and time' => trim(($booking->reservation_date?->format('Y-m-d') ?? '').' '.$booking->reservation_time),
                'Guests' => $booking->guests,
                'Table size' => $booking->table_size,
                'Occasion' => $booking->occasion,
                'Seating' => $booking->seating,
                'Package' => $booking->package_request,
                'Dietary notes' => $booking->dietary_notes,
                'Special requests' => $booking->special_requests,
            ];
        } else {
            $details += [
                'Skybar area' => $booking->area_name,
                'Reservation date and time' => trim(($booking->reservation_date?->format('Y-m-d') ?? '').' '.$booking->reservation_time),
                'Guests' => $booking->guests,
                'Seating' => $booking->seating,
                'Occasion' => $booking->occasion,
                'Requests' => $booking->requests,
                'Minimum spend' => $booking->minimum_spend !== null ? '$'.number_format((float) $booking->minimum_spend, 2) : null,
                'Deposit' => $booking->deposit !== null ? '$'.number_format((float) $booking->deposit, 2) : null,
            ];
        }

        return array_filter($details, static fn (mixed $value): bool => $value !== null && $value !== '');
    }

    private static function plainText(string $subject, string $detail, Model $booking, string $service, string $audience, ?SiteSetting $settings): string
    {
        $lines = [$subject, '', $detail, 'Booking reference: '.$booking->reference, 'Status: '.$booking->status];
        foreach (self::details($booking, $service) as $label => $value) {
            $lines[] = $label.': '.$value;
        }
        if ($audience === 'owner') {
            $lines[] = 'Property Owner dashboard: '.route('property-owner.dashboard');
        } elseif ($audience === 'admin') {
            $lines[] = 'Admin dashboard: '.route('admin.dashboard');
        }
        $lines[] = 'Contact: '.implode(' · ', array_filter([$settings?->email, $settings?->phone, $settings?->address]));

        return implode("\n", $lines);
    }
}
