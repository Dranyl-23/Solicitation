<?php

namespace App\Services;

use App\Enums\DonationStatus;
use App\Enums\ExpenseStatus;
use App\Models\Donation;
use App\Models\FundraisingExpense;

class FinancialReportService
{
    public function __construct(
        private readonly FundraisingProgressService $progressService,
    ) {}

    /**
     * Authoritative admin financial summary separating pending, processing,
     * gross verified, refunded, net received, rejected, and expense totals.
     *
     * @return array<string, mixed>
     */
    public function adminSummary(): array
    {
        $progress = $this->progressService->summary();

        $pending = $this->statusAggregate(DonationStatus::Pending, 'submitted_amount');
        $processing = $this->statusAggregate(DonationStatus::Processing, 'submitted_amount');
        $verified = $this->statusAggregate(DonationStatus::Verified, 'verified_amount');
        $refunded = $this->statusAggregate(DonationStatus::Refunded, 'verified_amount');
        $rejected = $this->statusAggregate(DonationStatus::Rejected, 'submitted_amount');

        // Gross verified = currently verified net + previously verified then refunded.
        $verifiedGrossTotal = bcadd($verified['total'], $refunded['total'], 2);

        $plannedExpenses = (string) (FundraisingExpense::query()->sum('planned_amount') ?? '0');
        $paidExpenses = (string) (FundraisingExpense::query()
            ->where('status', ExpenseStatus::Paid->value)
            ->sum('actual_amount') ?? '0');

        return [
            'currency' => $progress['currency'],
            'goal_amount' => $progress['goal_amount'],
            'verified_net_raised' => $progress['total_raised'],
            'verified_gross_total' => $verifiedGrossTotal,
            'verified_count' => $verified['count'],
            'remaining_goal' => $progress['remaining_goal'],
            'progress_percent' => $progress['progress_percent'],
            'processing_total' => $processing['total'],
            'processing_count' => $processing['count'],
            'pending_total' => $pending['total'],
            'pending_count' => $pending['count'],
            'refunded_total' => $refunded['total'],
            'refunded_count' => $refunded['count'],
            'rejected_total' => $rejected['total'],
            'rejected_count' => $rejected['count'],
            'expenses_planned_total' => bcadd($plannedExpenses, '0', 2),
            'expenses_actual_paid_total' => bcadd($paidExpenses, '0', 2),
        ];
    }

    /** @return array{count: int, total: string} */
    private function statusAggregate(DonationStatus $status, string $column): array
    {
        $row = Donation::query()
            ->where('status', $status->value)
            ->selectRaw("COUNT(*) as agg_count, COALESCE(SUM({$column}), 0) as agg_total")
            ->first();

        $total = (string) ($row?->agg_total ?? '0');

        return [
            'count' => (int) ($row?->agg_count ?? 0),
            'total' => is_numeric($total) ? bcadd($total, '0', 2) : '0.00',
        ];
    }
}
