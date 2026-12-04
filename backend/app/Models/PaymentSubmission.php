<?php

namespace App\Models;

use App\Enums\PaymentChannelType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentSubmission extends Model
{
    protected $fillable = [
        'donation_id',
        'payment_method_id',
        'method_name_snapshot',
        'method_type_snapshot',
        'donor_reference_number',
        'normalized_reference_number',
        'transaction_date',
        'receipt_disk',
        'receipt_path',
        'receipt_mime_type',
        'receipt_size_bytes',
        'receipt_original_ext',
        'receipt_sha256',
        'submitter_ip_hash',
        'owner_notes',
        'submitted_at',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $submission): void {
            if (is_string($submission->donor_reference_number) && trim($submission->donor_reference_number) !== '') {
                $normalized = self::normalizeReferenceNumber($submission->donor_reference_number);
                $submission->normalized_reference_number = $normalized !== '' ? $normalized : null;
            }
        });
    }

    /**
     * Canonical alphanumeric uppercase representation used to detect duplicate
     * reference numbers despite spacing, hyphen, punctuation, or case changes.
     */
    public static function normalizeReferenceNumber(string $raw): string
    {
        $stripped = preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($raw)));

        return is_string($stripped) ? substr($stripped, 0, 120) : '';
    }

    /**
     * Privacy-preserving keyed HMAC of submitter IP address (never stores raw IP).
     */
    public static function hashIp(?string $ipAddress): ?string
    {
        if ($ipAddress === null || trim($ipAddress) === '') {
            return null;
        }

        return hash_hmac('sha256', trim($ipAddress), (string) config('app.key'));
    }

    protected function casts(): array
    {
        return [
            'method_type_snapshot' => PaymentChannelType::class,
            'transaction_date' => 'date',
            'receipt_size_bytes' => 'integer',
            'submitted_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Donation, $this> */
    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class);
    }

    /** @return BelongsTo<PaymentMethod, $this> */
    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }
}
