<?php

namespace Tests\Feature;

use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FundraisingProgressTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_progress_counts_only_verified_donations_with_exact_decimal_math(): void
    {
        SiteSetting::current()->update(['goal_amount' => '30000.00']);

        // Pending, processing, rejected, and refunded MUST NOT count
        Donation::query()->create([
            'reference_code' => Donation::generateReferenceCode(),
            'submitted_amount' => '5000.00',
            'status' => DonationStatus::Pending,
        ]);

        Donation::query()->create([
            'reference_code' => Donation::generateReferenceCode(),
            'submitted_amount' => '4000.00',
            'status' => DonationStatus::Processing,
        ]);

        Donation::query()->create([
            'reference_code' => Donation::generateReferenceCode(),
            'submitted_amount' => '3000.00',
            'status' => DonationStatus::Rejected,
            'rejection_reason' => 'Reference not found in receiving account.',
        ]);

        Donation::query()->create([
            'reference_code' => Donation::generateReferenceCode(),
            'submitted_amount' => '2000.00',
            'verified_amount' => '2000.00',
            'status' => DonationStatus::Refunded,
            'refund_reason' => 'Returned upon duplicate transfer request.',
        ]);

        // Verified donations with decimals and reconciled verified_amount
        Donation::query()->create([
            'reference_code' => Donation::generateReferenceCode(),
            'submitted_amount' => '1000.55',
            'verified_amount' => '1000.55',
            'status' => DonationStatus::Verified,
            'verified_at' => now(),
        ]);

        Donation::query()->create([
            'reference_code' => Donation::generateReferenceCode(),
            'submitted_amount' => '500.00',
            'verified_amount' => '250.45',
            'status' => DonationStatus::Verified,
            'verified_at' => now(),
        ]);

        $response = $this->getJson('/api/public/progress');

        $response->assertOk()->assertJson([
            'data' => [
                'goal_amount' => '30000.00',
                'total_raised' => '1251.00',
                'remaining_goal' => '28749.00',
                'progress_percent' => 4.2,
                'verified_count' => 2,
                'currency' => 'PHP',
            ],
        ]);
    }

    public function test_progress_handles_zero_goal_and_over_goal_safely(): void
    {
        $settings = SiteSetting::current();
        $settings->update(['goal_amount' => '0.00']);

        Donation::query()->create([
            'reference_code' => Donation::generateReferenceCode(),
            'submitted_amount' => '1000.00',
            'verified_amount' => '1000.00',
            'status' => DonationStatus::Verified,
            'verified_at' => now(),
        ]);

        $this->getJson('/api/public/progress')
            ->assertOk()
            ->assertJson([
                'data' => [
                    'goal_amount' => '0.00',
                    'total_raised' => '1000.00',
                    'remaining_goal' => '0.00',
                    'progress_percent' => 0.0,
                    'verified_count' => 1,
                ],
            ]);

        $settings->update(['goal_amount' => '500.00']);

        $this->getJson('/api/public/progress')
            ->assertOk()
            ->assertJson([
                'data' => [
                    'goal_amount' => '500.00',
                    'total_raised' => '1000.00',
                    'remaining_goal' => '0.00',
                    'progress_percent' => 100.0,
                    'verified_count' => 1,
                ],
            ]);
    }

    public function test_public_settings_endpoint_exposes_only_public_fields(): void
    {
        $response = $this->getJson('/api/public/settings');

        $response->assertOk()
            ->assertJsonPath('data.site_title', 'My Graduation Journey')
            ->assertJsonPath('data.goal_amount', '30000.00')
            ->assertJsonPath('data.currency', 'PHP');
    }
}
