<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\DonationStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\AdminDonationResource;
use App\Models\Donation;
use App\Services\FinancialReportService;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function index(FinancialReportService $reportService): JsonResponse
    {
        $recentProcessing = Donation::query()
            ->with(['latestSubmission', 'expenseCategory'])
            ->where('status', DonationStatus::Processing->value)
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return response()->json([
            'data' => [
                'summary' => $reportService->adminSummary(),
                'category_breakdown' => $reportService->categoryBreakdown(),
                'recent_processing' => AdminDonationResource::collection($recentProcessing)->resolve(),
            ],
        ]);
    }
}
