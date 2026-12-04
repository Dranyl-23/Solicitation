<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StorePublicDonationRequest;
use App\Http\Resources\PublicDonationConfirmationResource;
use App\Services\DonationSubmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;

class PublicDonationController extends Controller
{
    public function store(
        StorePublicDonationRequest $request,
        DonationSubmissionService $submissionService,
    ): JsonResponse {
        /** @var UploadedFile $receiptFile */
        $receiptFile = $request->file('receipt');

        $result = $submissionService->submit(
            payload: $request->validated(),
            receiptFile: $receiptFile,
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );
        $donation = $result['donation']->load(['latestSubmission', 'expenseCategory']);

        return (new PublicDonationConfirmationResource($donation))
            ->response()
            ->setStatusCode(201);
    }
}
