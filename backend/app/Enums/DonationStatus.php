<?php

namespace App\Enums;

enum DonationStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Verified = 'verified';
    case Rejected = 'rejected';
    case Refunded = 'refunded';

    public function countsTowardTotal(): bool
    {
        return $this === self::Verified;
    }

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Pending => in_array($next, [self::Processing, self::Rejected], true),
            self::Processing => in_array($next, [self::Verified, self::Rejected], true),
            self::Verified => $next === self::Refunded,
            self::Rejected, self::Refunded => false,
        };
    }
}
