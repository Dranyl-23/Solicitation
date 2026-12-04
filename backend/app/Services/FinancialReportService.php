<?php

namespace App\Services;

use App\Enums\DonationStatus;
use App\Enums\ExpenseStatus;
use App\Models\Donation;
use App\Models\ExpenseCategory;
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

    /**
     * Per-category financial breakdown comparing planned/paid expenses against
     * owner-verified and awaiting-verification gifts, plus an Unassigned / General Fund
     * row so verified_total reconciles 100% with verified_net_raised.
     *
     * @return list<array<string, mixed>>
     */
    public function categoryBreakdown(): array
    {
        $categories = ExpenseCategory::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $expenseRows = FundraisingExpense::query()
            ->selectRaw(
                'expense_category_id, COALESCE(SUM(planned_amount), 0) as planned_total, '
                .'COALESCE(SUM(CASE WHEN status = ? THEN COALESCE(actual_amount, 0) ELSE 0 END), 0) as paid_total',
                [ExpenseStatus::Paid->value]
            )
            ->groupBy('expense_category_id')
            ->get()
            ->keyBy('expense_category_id');

        $verifiedRows = $this->groupedDonationTotals(DonationStatus::Verified, 'verified_amount');
        $processingRows = $this->groupedDonationTotals(DonationStatus::Processing, 'submitted_amount');

        $rows = [];

        foreach ($categories as $category) {
            $key = (string) $category->id;
            $exp = $expenseRows->get($category->id);
            $ver = $verifiedRows[$key] ?? ['count' => 0, 'total' => '0.00'];
            $proc = $processingRows[$key] ?? ['count' => 0, 'total' => '0.00'];

            $planned = (string) ($exp?->planned_total ?? '0');
            $paid = (string) ($exp?->paid_total ?? '0');

            $rows[] = [
                'expense_category_id' => $category->id,
                'category_name' => $category->name,
                'is_general' => false,
                'planned_total' => is_numeric($planned) ? bcadd($planned, '0', 2) : '0.00',
                'actual_paid_total' => is_numeric($paid) ? bcadd($paid, '0', 2) : '0.00',
                'verified_total' => $ver['total'],
                'verified_count' => $ver['count'],
                'processing_total' => $proc['total'],
                'processing_count' => $proc['count'],
            ];
        }

        $generalVer = $verifiedRows['general'] ?? ['count' => 0, 'total' => '0.00'];
        $generalProc = $processingRows['general'] ?? ['count' => 0, 'total' => '0.00'];

        $rows[] = [
            'expense_category_id' => null,
            'category_name' => 'Where Needed Most (General Fund)',
            'is_general' => true,
            'planned_total' => null,
            'actual_paid_total' => null,
            'verified_total' => $generalVer['total'],
            'verified_count' => $generalVer['count'],
            'processing_total' => $generalProc['total'],
            'processing_count' => $generalProc['count'],
        ];

        return $rows;
    }

    /** @return array<string, array{count: int, total: string}> */
    private function groupedDonationTotals(DonationStatus $status, string $column): array
    {
        $results = Donation::query()
            ->where('status', $status->value)
            ->selectRaw("expense_category_id, COUNT(*) as agg_count, COALESCE(SUM({$column}), 0) as agg_total")
            ->groupBy('expense_category_id')
            ->get();

        $map = [];
        foreach ($results as $row) {
            $key = $row->expense_category_id === null ? 'general' : (string) $row->expense_category_id;
            $total = (string) ($row->agg_total ?? '0');
            $map[$key] = [
                'count' => (int) ($row->agg_count ?? 0),
                'total' => is_numeric($total) ? bcadd($total, '0', 2) : '0.00',
            ];
        }

        return $map;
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
