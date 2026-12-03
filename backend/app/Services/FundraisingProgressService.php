<?php

namespace App\Services;

use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\DB;

class FundraisingProgressService
{
    /**
     * Calculate authoritative fundraising progress strictly from verified donations
     * using exact decimal arithmetic (bcmath).
     *
     * @return array{
     *   goal_amount: string,
     *   total_raised: string,
     *   remaining_goal: string,
     *   progress_percent: float,
     *   verified_count: int,
     *   currency: string
     * }
     */
    public function summary(): array
    {
        $settings = SiteSetting::currentForRead();
        $goalAmount = $this->normalizeDecimal((string) $settings->goal_amount);

        $aggregate = Donation::query()
            ->where('status', DonationStatus::Verified->value)
            ->selectRaw('COUNT(*) as verified_count, COALESCE(SUM(verified_amount), 0) as total_raised')
            ->first();

        $totalRaised = $this->normalizeDecimal((string) ($aggregate?->total_raised ?? '0.00'));
        $verifiedCount = (int) ($aggregate?->verified_count ?? 0);

        if (bccomp($goalAmount, '0.00', 2) <= 0) {
            return [
                'goal_amount' => '0.00',
                'total_raised' => $totalRaised,
                'remaining_goal' => '0.00',
                'progress_percent' => 0.0,
                'verified_count' => $verifiedCount,
                'currency' => $settings->currency ?: 'PHP',
            ];
        }

        $diff = bcsub($goalAmount, $totalRaised, 2);
        $remainingGoal = bccomp($diff, '0.00', 2) > 0 ? $diff : '0.00';

        $rawPercent = bcdiv(bcmul($totalRaised, '100', 6), $goalAmount, 4);
        $clampedPercent = bccomp($rawPercent, '100.0000', 4) > 0 ? '100.0000' : $rawPercent;
        $progressPercent = round((float) $clampedPercent, 1);

        return [
            'goal_amount' => $goalAmount,
            'total_raised' => $totalRaised,
            'remaining_goal' => $remainingGoal,
            'progress_percent' => max(0.0, min(100.0, $progressPercent)),
            'verified_count' => $verifiedCount,
            'currency' => $settings->currency ?: 'PHP',
        ];
    }

    private function normalizeDecimal(string $value): string
    {
        $trimmed = trim($value);
        if ($trimmed === '' || ! is_numeric($trimmed)) {
            return '0.00';
        }

        return bcadd($trimmed, '0', 2);
    }
}
