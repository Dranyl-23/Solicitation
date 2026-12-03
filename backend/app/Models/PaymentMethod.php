<?php

namespace App\Models;

use App\Enums\PaymentChannelType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentMethod extends Model
{
    protected $fillable = [
        'name',
        'channel_type',
        'account_name',
        'account_number',
        'bank_name',
        'instructions',
        'qr_image_path',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'channel_type' => PaymentChannelType::class,
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** @return HasMany<PaymentSubmission, $this> */
    public function paymentSubmissions(): HasMany
    {
        return $this->hasMany(PaymentSubmission::class);
    }
}
