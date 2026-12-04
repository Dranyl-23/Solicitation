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
        'transaction_date',
        'receipt_disk',
        'receipt_path',
        'receipt_mime_type',
        'receipt_size_bytes',
        'receipt_original_ext',
        'owner_notes',
        'submitted_at',
    ];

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
