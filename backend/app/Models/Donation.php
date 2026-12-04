<?php

namespace App\Models;

use App\Enums\DonationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Donation extends Model
{
    protected $fillable = [
        'reference_code',
        'submitted_amount',
        'verified_amount',
        'currency',
        'status',
        'expense_category_id',
        'donor_name',
        'donor_email',
        'donor_message',
        'is_anonymous',
        'public_display_consent',
        'verified_by',
        'verified_at',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
        'refunded_by',
        'refunded_at',
        'refund_reason',
    ];

    protected function casts(): array
    {
        return [
            'submitted_amount' => 'decimal:2',
            'verified_amount' => 'decimal:2',
            'status' => DonationStatus::class,
            'is_anonymous' => 'boolean',
            'public_display_consent' => 'boolean',
            'verified_at' => 'datetime',
            'rejected_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    /** @return HasMany<PaymentSubmission, $this> */
    public function paymentSubmissions(): HasMany
    {
        return $this->hasMany(PaymentSubmission::class);
    }

    /** @return HasOne<PaymentSubmission, $this> */
    public function latestSubmission(): HasOne
    {
        return $this->hasOne(PaymentSubmission::class)->latestOfMany('submitted_at');
    }

    /** @return BelongsTo<User, $this> */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /** @return BelongsTo<ExpenseCategory, $this> */
    public function expenseCategory(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    /** @param Builder<self> $query */
    public function scopeVerified(Builder $query): void
    {
        $query->where('status', DonationStatus::Verified->value);
    }

    /** @param Builder<self> $query */
    public function scopePubliclyConsentedSupporters(Builder $query): void
    {
        $query->where('status', DonationStatus::Verified->value)
            ->where('public_display_consent', true)
            ->where('is_anonymous', false)
            ->whereNotNull('donor_name');
    }

    public static function generateReferenceCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxIndex = strlen($alphabet) - 1;

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $partA = '';
            $partB = '';
            for ($i = 0; $i < 4; $i++) {
                $partA .= $alphabet[random_int(0, $maxIndex)];
                $partB .= $alphabet[random_int(0, $maxIndex)];
            }

            $code = "MGJ-{$partA}-{$partB}";
            if (! self::query()->where('reference_code', $code)->exists()) {
                return $code;
            }
        }

        throw new \RuntimeException('Failed to generate a unique donation reference code.');
    }
}
