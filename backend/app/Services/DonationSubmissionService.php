<?php

namespace App\Services;

use App\Enums\DonationStatus;
use App\Mail\DonorSubmissionReceivedMail;
use App\Mail\OwnerNewDonationAlertMail;
use App\Models\AuditLog;
use App\Models\Donation;
use App\Models\PaymentMethod;
use App\Models\PaymentSubmission;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class DonationSubmissionService
{
    /**
     * Statuses that lock a reference number or receipt file against duplicate resubmission.
     * Previously rejected submissions remain eligible so legitimate donors can correct and resubmit.
     *
     * @var array<int, string>
     */
    private const BLOCKING_DUPLICATE_STATUSES = [
        DonationStatus::Pending->value,
        DonationStatus::Processing->value,
        DonationStatus::Verified->value,
        DonationStatus::Refunded->value,
    ];

    public function __construct(
        private readonly ReceiptStorageService $receiptStorage,
    ) {}

    /**
     * Atomically validate uniqueness and record a public donation proof submission in `processing` status.
     * Duplicates (normalized reference number or receipt SHA-256) are blocked before writing to disk.
     *
     * @param  array{
     *   submitted_amount: string,
     *   payment_method_id: int,
     *   expense_category_id?: int|null,
     *   donor_reference_number: string,
     *   transaction_date?: string|null,
     *   donor_name?: string|null,
     *   donor_email?: string|null,
     *   donor_message?: string|null,
     *   is_anonymous?: bool,
     *   public_display_consent?: bool
     * }  $payload
     * @return array{donation: Donation, submission: PaymentSubmission}
     */
    public function submit(
        array $payload,
        UploadedFile $receiptFile,
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): array {
        $method = PaymentMethod::query()
            ->whereKey($payload['payment_method_id'])
            ->where('is_active', true)
            ->firstOrFail();

        $expenseCategoryId = isset($payload['expense_category_id']) && $payload['expense_category_id'] !== null
            ? (int) $payload['expense_category_id']
            : null;

        $rawReference = trim((string) $payload['donor_reference_number']);
        $normalizedReference = PaymentSubmission::normalizeReferenceNumber($rawReference);
        if (strlen($normalizedReference) < 3) {
            throw ValidationException::withMessages([
                'donor_reference_number' => [
                    'Please enter the real transfer reference number from your receipt (at least 3 letters or numbers).',
                ],
            ]);
        }

        // Fingerprint the receipt BEFORE touching private storage so duplicate uploads consume zero disk.
        $receiptSha256 = $this->receiptStorage->computeFileSha256($receiptFile, 'receipt');

        $isAnonymous = (bool) ($payload['is_anonymous'] ?? false);
        $donorName = isset($payload['donor_name']) && trim((string) $payload['donor_name']) !== ''
            ? trim((string) $payload['donor_name'])
            : null;
        $donorEmail = isset($payload['donor_email']) && trim((string) $payload['donor_email']) !== ''
            ? strtolower(trim((string) $payload['donor_email']))
            : null;
        $donorMessage = isset($payload['donor_message']) && trim((string) $payload['donor_message']) !== ''
            ? trim((string) $payload['donor_message'])
            : null;

        // Enforce consent-first privacy: anonymous or unnamed donations cannot opt into public display.
        $publicDisplayConsent = ! $isAnonymous
            && $donorName !== null
            && (bool) ($payload['public_display_consent'] ?? false);

        $channelValue = $method->channel_type->value;
        $refLockKey = 'donation-submit-ref:'.hash('sha256', "{$channelValue}|{$normalizedReference}");
        $receiptLockKey = 'donation-submit-file:'.$receiptSha256;

        $refLock = Cache::lock($refLockKey, 8);
        $receiptLock = Cache::lock($receiptLockKey, 8);

        if (! $refLock->get()) {
            throw ValidationException::withMessages([
                'donor_reference_number' => [
                    'This reference number is already being processed. Please wait a moment instead of submitting again.',
                ],
            ]);
        }

        if (! $receiptLock->get()) {
            $refLock->release();
            throw ValidationException::withMessages([
                'receipt' => [
                    'This receipt upload is already being processed. Please wait a moment instead of submitting again.',
                ],
            ]);
        }

        $storedReceipt = null;

        try {
            $this->assertNoActiveDuplicate(
                channelValue: $channelValue,
                normalizedReference: $normalizedReference,
                receiptSha256: $receiptSha256,
                ipAddress: $ipAddress,
                userAgent: $userAgent,
            );

            $storedReceipt = $this->receiptStorage->storePrivateReceipt($receiptFile, 'receipt');

            $result = DB::transaction(function () use (
                $payload,
                $method,
                $channelValue,
                $rawReference,
                $normalizedReference,
                $receiptSha256,
                $expenseCategoryId,
                $storedReceipt,
                $donorName,
                $donorEmail,
                $donorMessage,
                $isAnonymous,
                $publicDisplayConsent,
                $ipAddress,
                $userAgent,
            ): array {
                // Re-check inside transaction to close any race window across processes.
                $this->assertNoActiveDuplicate(
                    channelValue: $channelValue,
                    normalizedReference: $normalizedReference,
                    receiptSha256: $receiptSha256,
                    ipAddress: $ipAddress,
                    userAgent: $userAgent,
                );

                $donation = Donation::query()->create([
                    'reference_code' => Donation::generateReferenceCode(),
                    'submitted_amount' => bcadd((string) $payload['submitted_amount'], '0', 2),
                    'verified_amount' => null,
                    'currency' => 'PHP',
                    'status' => DonationStatus::Processing,
                    'expense_category_id' => $expenseCategoryId,
                    'donor_name' => $donorName,
                    'donor_email' => $donorEmail,
                    'donor_message' => $donorMessage,
                    'is_anonymous' => $isAnonymous,
                    'public_display_consent' => $publicDisplayConsent,
                ]);

                $submission = PaymentSubmission::query()->create([
                    'donation_id' => $donation->id,
                    'payment_method_id' => $method->id,
                    'method_name_snapshot' => $method->name,
                    'method_type_snapshot' => $method->channel_type,
                    'donor_reference_number' => $rawReference,
                    'normalized_reference_number' => $normalizedReference,
                    'transaction_date' => $payload['transaction_date'] ?? null,
                    'receipt_disk' => $storedReceipt['disk'],
                    'receipt_path' => $storedReceipt['path'],
                    'receipt_mime_type' => $storedReceipt['mime_type'],
                    'receipt_size_bytes' => $storedReceipt['size_bytes'],
                    'receipt_original_ext' => $storedReceipt['original_ext'],
                    'receipt_sha256' => $storedReceipt['sha256'],
                    'submitter_ip_hash' => PaymentSubmission::hashIp($ipAddress),
                    'submitted_at' => now(),
                ]);

                return [
                    'donation' => $donation->load('expenseCategory'),
                    'submission' => $submission,
                ];
            });
        } catch (\Throwable $e) {
            if ($storedReceipt !== null) {
                $this->receiptStorage->deleteQuietly($storedReceipt['disk'], $storedReceipt['path']);
            }
            throw $e;
        } finally {
            $receiptLock->release();
            $refLock->release();
        }

        $this->dispatchNotifications($result['donation'], $result['submission']);

        return $result;
    }

    /**
     * Reject duplicate reference numbers (per channel) or reused receipt files (global)
     * whenever an existing non-rejected donation already holds them.
     * Error messages are intentionally neutral to avoid leaking existing donation details.
     */
    private function assertNoActiveDuplicate(
        string $channelValue,
        string $normalizedReference,
        string $receiptSha256,
        ?string $ipAddress,
        ?string $userAgent,
    ): void {
        $duplicateRefExists = PaymentSubmission::query()
            ->where('method_type_snapshot', $channelValue)
            ->where('normalized_reference_number', $normalizedReference)
            ->whereHas('donation', function ($q): void {
                $q->whereIn('status', self::BLOCKING_DUPLICATE_STATUSES);
            })
            ->exists();

        if ($duplicateRefExists) {
            $this->recordBlockedDuplicateAudit('duplicate_reference', $channelValue, $normalizedReference, $receiptSha256, $ipAddress, $userAgent);

            throw ValidationException::withMessages([
                'donor_reference_number' => [
                    'This receipt reference number has already been submitted and is either awaiting verification or already confirmed. If you believe this is a mistake, please contact the site owner.',
                ],
            ]);
        }

        $duplicateFileExists = PaymentSubmission::query()
            ->where('receipt_sha256', $receiptSha256)
            ->whereHas('donation', function ($q): void {
                $q->whereIn('status', self::BLOCKING_DUPLICATE_STATUSES);
            })
            ->exists();

        if ($duplicateFileExists) {
            $this->recordBlockedDuplicateAudit('duplicate_receipt_file', $channelValue, $normalizedReference, $receiptSha256, $ipAddress, $userAgent);

            throw ValidationException::withMessages([
                'receipt' => [
                    'This receipt file has already been uploaded with another submission. Please upload the receipt for a new transfer.',
                ],
            ]);
        }
    }

    private function recordBlockedDuplicateAudit(
        string $reasonCode,
        string $channelValue,
        string $normalizedReference,
        string $receiptSha256,
        ?string $ipAddress,
        ?string $userAgent,
    ): void {
        try {
            AuditLog::record(
                action: 'security.duplicate_submission_blocked',
                newValues: [
                    'reason_code' => $reasonCode,
                    'channel' => $channelValue,
                    'reference_hash_prefix' => substr(hash('sha256', $normalizedReference), 0, 12),
                    'receipt_sha256_prefix' => substr($receiptSha256, 0, 12),
                    'submitter_ip_hash' => PaymentSubmission::hashIp($ipAddress),
                ],
                reason: $reasonCode,
                ipAddress: null,
                userAgent: null,
            );
        } catch (\Throwable) {
            // Never allow audit logging failure to bypass duplicate rejection.
        }
    }

    private function dispatchNotifications(Donation $donation, PaymentSubmission $submission): void
    {
        $owner = User::query()->where('is_owner', true)->first();
        if ($owner !== null && $owner->email !== '') {
            try {
                Mail::to($owner->email)->send(new OwnerNewDonationAlertMail($donation, $submission));
            } catch (\Throwable $e) {
                Log::warning('Failed to send owner alert email for donation submission.', [
                    'reference_code' => $donation->reference_code,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if ($donation->donor_email !== null && $donation->donor_email !== '') {
            try {
                Mail::to($donation->donor_email)->send(new DonorSubmissionReceivedMail($donation, $submission));
            } catch (\Throwable $e) {
                Log::warning('Failed to send donor receipt acknowledgement email.', [
                    'reference_code' => $donation->reference_code,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
