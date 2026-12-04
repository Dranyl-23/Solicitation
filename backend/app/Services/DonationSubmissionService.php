<?php

namespace App\Services;

use App\Enums\DonationStatus;
use App\Mail\DonorSubmissionReceivedMail;
use App\Mail\OwnerNewDonationAlertMail;
use App\Models\Donation;
use App\Models\PaymentMethod;
use App\Models\PaymentSubmission;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class DonationSubmissionService
{
    public function __construct(
        private readonly ReceiptStorageService $receiptStorage,
    ) {}

    /**
     * Atomically record a public donation proof submission in `processing` status.
     * Receipts are stored privately before the DB commit and cleaned up if the DB write fails.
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
    public function submit(array $payload, UploadedFile $receiptFile): array
    {
        $method = PaymentMethod::query()
            ->whereKey($payload['payment_method_id'])
            ->where('is_active', true)
            ->firstOrFail();

        $expenseCategoryId = isset($payload['expense_category_id']) && $payload['expense_category_id'] !== null
            ? (int) $payload['expense_category_id']
            : null;

        $storedReceipt = $this->receiptStorage->storePrivateReceipt($receiptFile, 'receipt');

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

        try {
            $result = DB::transaction(function () use (
                $payload,
                $method,
                $expenseCategoryId,
                $storedReceipt,
                $donorName,
                $donorEmail,
                $donorMessage,
                $isAnonymous,
                $publicDisplayConsent,
            ): array {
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
                    'donor_reference_number' => trim((string) $payload['donor_reference_number']),
                    'transaction_date' => $payload['transaction_date'] ?? null,
                    'receipt_disk' => $storedReceipt['disk'],
                    'receipt_path' => $storedReceipt['path'],
                    'receipt_mime_type' => $storedReceipt['mime_type'],
                    'receipt_size_bytes' => $storedReceipt['size_bytes'],
                    'receipt_original_ext' => $storedReceipt['original_ext'],
                    'submitted_at' => now(),
                ]);

                return [
                    'donation' => $donation->load('expenseCategory'),
                    'submission' => $submission,
                ];
            });
        } catch (\Throwable $e) {
            $this->receiptStorage->deleteQuietly($storedReceipt['disk'], $storedReceipt['path']);
            throw $e;
        }

        $this->dispatchNotifications($result['donation'], $result['submission']);

        return $result;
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
