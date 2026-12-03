<?php

namespace Tests\Unit;

use App\Enums\DonationStatus;
use PHPUnit\Framework\TestCase;

class DonationStatusTest extends TestCase
{
    public function test_only_verified_status_counts_toward_public_total(): void
    {
        $this->assertFalse(DonationStatus::Pending->countsTowardTotal());
        $this->assertFalse(DonationStatus::Processing->countsTowardTotal());
        $this->assertTrue(DonationStatus::Verified->countsTowardTotal());
        $this->assertFalse(DonationStatus::Rejected->countsTowardTotal());
        $this->assertFalse(DonationStatus::Refunded->countsTowardTotal());
    }

    public function test_state_machine_enforces_valid_transitions_and_blocks_double_verification(): void
    {
        $this->assertTrue(DonationStatus::Processing->canTransitionTo(DonationStatus::Verified));
        $this->assertTrue(DonationStatus::Processing->canTransitionTo(DonationStatus::Rejected));
        $this->assertFalse(DonationStatus::Processing->canTransitionTo(DonationStatus::Refunded));

        $this->assertTrue(DonationStatus::Verified->canTransitionTo(DonationStatus::Refunded));
        $this->assertFalse(DonationStatus::Verified->canTransitionTo(DonationStatus::Verified));
        $this->assertFalse(DonationStatus::Verified->canTransitionTo(DonationStatus::Rejected));

        $this->assertFalse(DonationStatus::Rejected->canTransitionTo(DonationStatus::Verified));
        $this->assertFalse(DonationStatus::Refunded->canTransitionTo(DonationStatus::Verified));
    }
}
