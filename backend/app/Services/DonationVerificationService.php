<?php

namespace App\Services;

use App\Enums\DonationStatus;
use App\Mail\DonorStatusUpdatedMail;
use App\Models\AuditLog;
use App\Models\Donation;
use App\Models\ExpenseCategory;
use App\Models\PaymentSubmission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class DonationVerificationService
{
    public function verify(
        Donation $donation,
        User $owner,
        ?string $verifiedAmount = null,
        ?string $ownerNotes = null,
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): Donation {
        $trimmedNotes = $ownerNotes !== null && trim($ownerNotes) !== '' ? trim($ownerNotes) : null;

        $updated = DB::transaction(function () use (
            $donation,
            $owner,
            $verifiedAmount,
            $trimmedNotes,
            $ipAddress,
            $userAgent,
        ): Donation {
            /** @var Donation $locked */
            $locked = Donation::query()
                ->with('latestSubmission')
                ->whereKey($donation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->status->canTransitionTo(DonationStatus::Verified)) {
                throw new ConflictHttpException(
                    "Donation {$locked->reference_code} cannot be verified from status '{$locked->status->value}'."
                );
            }

            // Prevent double-counting if another already-verified donation used the same transfer reference or receipt file.
            $latestSub = $locked->latestSubmission;
            if ($latestSub !== null) {
                $normRef = $latestSub->normalized_reference_number
                    ?: PaymentSubmission::normalizeReferenceNumber((string) $latestSub->donor_reference_number);

                if ($normRef !== '') {
                    $verifiedRefConflict = PaymentSubmission::query()
                        ->with('donation:id,reference_code,status')
                        ->where('donation_id', '!=', $locked->id)
                        ->where('method_type_snapshot', $latestSub->method_type_snapshot->value)
                        ->where('normalized_reference_number', $normRef)
                        ->whereHas('donation', fn ($q) => $q->where('status', DonationStatus::Verified->value))
                        ->first();

                    if ($verifiedRefConflict !== null) {
                        $conflictCode = $verifiedRefConflict->donation?->reference_code ?? 'another verified record';
                        throw new ConflictHttpException(
                            "Cannot verify {$locked->reference_code}: transfer reference matches already-verified donation {$conflictCode}."
                        );
                    }
                }

                if ($latestSub->receipt_sha256 !== null && $latestSub->receipt_sha256 !== '') {
                    $verifiedFileConflict = PaymentSubmission::query()
                        ->with('donation:id,reference_code,status')
                        ->where('donation_id', '!=', $locked->id)
                        ->where('receipt_sha256', $latestSub->receipt_sha256)
                        ->whereHas('donation', fn ($q) => $q->where('status', DonationStatus::Verified->value))
                        ->first();

                    if ($verifiedFileConflict !== null) {
                        $conflictCode = $verifiedFileConflict->donation?->reference_code ?? 'another verified record';
                        throw new ConflictHttpException(
                            "Cannot verify {$locked->reference_code}: receipt file fingerprint matches already-verified donation {$conflictCode}."
                        );
                    }
                }
            }

            $submitted = bcadd((string) $locked->submitted_amount, '0', 2);
            $finalVerified = $verifiedAmount !== null && trim($verifiedAmount) !== ''
                ? bcadd(trim($verifiedAmount), '0', 2)
                : $submitted;

            if (bccomp($finalVerified, '0.01', 2) < 0) {
                throw ValidationException::withMessages([
                    'verified_amount' => ['Verified amount must be at least PHP 0.01.'],
                ]);
            }

            $isReconciled = bccomp($finalVerified, $submitted, 2) !== 0;
            if ($isReconciled && $trimmedNotes === null) {
                throw ValidationException::withMessages([
                    'owner_notes' => ['Please provide a reconciliation note when verified amount differs from submitted amount.'],
                ]);
            }

            $oldValues = [
                'status' => $locked->status->value,
                'submitted_amount' => $submitted,
                'verified_amount' => $locked->verified_amount,
            ];

            $locked->forceFill([
                'status' => DonationStatus::Verified,
                'verified_amount' => $finalVerified,
                'verified_by' => $owner->id,
                'verified_at' => now(),
            ])->save();

            if ($trimmedNotes !== null && $locked->latestSubmission !== null) {
                $locked->latestSubmission->forceFill(['owner_notes' => $trimmedNotes])->save();
            }

            AuditLog::record(
                action: $isReconciled ? 'donation.verified_reconciled' : 'donation.verified',
                actor: $owner,
                auditable: $locked,
                oldValues: $oldValues,
                newValues: [
                    'status' => DonationStatus::Verified->value,
                    'verified_amount' => $finalVerified,
                    'reconciled' => $isReconciled,
                ],
                reason: $trimmedNotes,
                ipAddress: $ipAddress,
                userAgent: $userAgent,
            );

            return $locked->fresh(['latestSubmission', 'verifier', 'expenseCategory']);
        });

        $this->notifyDonorIfEmailPresent($updated);

        return $updated;
    }

    public function reject(
        Donation $donation,
        User $owner,
        string $reason,
        ?string $ownerNotes = null,
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): Donation {
        $trimmedReason = trim($reason);
        $trimmedNotes = $ownerNotes !== null && trim($ownerNotes) !== '' ? trim($ownerNotes) : null;

        $updated = DB::transaction(function () use (
            $donation,
            $owner,
            $trimmedReason,
            $trimmedNotes,
            $ipAddress,
            $userAgent,
        ): Donation {
            /** @var Donation $locked */
            $locked = Donation::query()
                ->with('latestSubmission')
                ->whereKey($donation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->status->canTransitionTo(DonationStatus::Rejected)) {
                throw new ConflictHttpException(
                    "Donation {$locked->reference_code} cannot be rejected from status '{$locked->status->value}'."
                );
            }

            $oldValues = ['status' => $locked->status->value];

            $locked->forceFill([
                'status' => DonationStatus::Rejected,
                'rejected_by' => $owner->id,
                'rejected_at' => now(),
                'rejection_reason' => $trimmedReason,
            ])->save();

            if ($trimmedNotes !== null && $locked->latestSubmission !== null) {
                $locked->latestSubmission->forceFill(['owner_notes' => $trimmedNotes])->save();
            }

            AuditLog::record(
                action: 'donation.rejected',
                actor: $owner,
                auditable: $locked,
                oldValues: $oldValues,
                newValues: [
                    'status' => DonationStatus::Rejected->value,
                    'rejection_reason' => $trimmedReason,
                ],
                reason: $trimmedReason,
                ipAddress: $ipAddress,
                userAgent: $userAgent,
            );

            return $locked->fresh(['latestSubmission', 'verifier', 'expenseCategory']);
        });

        $this->notifyDonorIfEmailPresent($updated);

        return $updated;
    }

    public function refund(
        Donation $donation,
        User $owner,
        string $reason,
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): Donation {
        $trimmedReason = trim($reason);

        $updated = DB::transaction(function () use (
            $donation,
            $owner,
            $trimmedReason,
            $ipAddress,
            $userAgent,
        ): Donation {
            /** @var Donation $locked */
            $locked = Donation::query()
                ->whereKey($donation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->status->canTransitionTo(DonationStatus::Refunded)) {
                throw new ConflictHttpException(
                    "Donation {$locked->reference_code} cannot be refunded from status '{$locked->status->value}'."
                );
            }

            $oldValues = [
                'status' => $locked->status->value,
                'verified_amount' => bcadd((string) $locked->verified_amount, '0', 2),
            ];

            // Preserve verified_amount & verified_at for immutable historical ledger while marking refunded.
            $locked->forceFill([
                'status' => DonationStatus::Refunded,
                'refunded_by' => $owner->id,
                'refunded_at' => now(),
                'refund_reason' => $trimmedReason,
            ])->save();

            AuditLog::record(
                action: 'donation.refunded',
                actor: $owner,
                auditable: $locked,
                oldValues: $oldValues,
                newValues: [
                    'status' => DonationStatus::Refunded->value,
                    'refunded_amount' => bcadd((string) $locked->verified_amount, '0', 2),
                    'refund_reason' => $trimmedReason,
                ],
                reason: $trimmedReason,
                ipAddress: $ipAddress,
                userAgent: $userAgent,
            );

            return $locked->fresh(['latestSubmission', 'verifier', 'expenseCategory']);
        });

        $this->notifyDonorIfEmailPresent($updated);

        return $updated;
    }

    public function updateCategory(
        Donation $donation,
        User $owner,
        ?int $expenseCategoryId,
        ?string $reason = null,
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): Donation {
        $trimmedReason = $reason !== null && trim($reason) !== '' ? trim($reason) : null;

        return DB::transaction(function () use (
            $donation,
            $owner,
            $expenseCategoryId,
            $trimmedReason,
            $ipAddress,
            $userAgent,
        ): Donation {
            /** @var Donation $locked */
            $locked = Donation::query()
                ->with(['latestSubmission', 'expenseCategory'])
                ->whereKey($donation->id)
                ->lockForUpdate()
                ->firstOrFail();

            $newCategory = $expenseCategoryId !== null
                ? ExpenseCategory::query()->findOrFail($expenseCategoryId)
                : null;

            $oldCategoryId = $locked->expense_category_id;
            $oldCategoryName = $locked->expenseCategory?->name;

            if ($oldCategoryId === $expenseCategoryId) {
                return $locked;
            }

            $locked->forceFill([
                'expense_category_id' => $expenseCategoryId,
            ])->save();

            AuditLog::record(
                action: 'donation.category_updated',
                actor: $owner,
                auditable: $locked,
                oldValues: [
                    'expense_category_id' => $oldCategoryId,
                    'expense_category_name' => $oldCategoryName,
                ],
                newValues: [
                    'expense_category_id' => $expenseCategoryId,
                    'expense_category_name' => $newCategory?->name,
                ],
                reason: $trimmedReason,
                ipAddress: $ipAddress,
                userAgent: $userAgent,
            );

            return $locked->fresh(['latestSubmission', 'verifier', 'expenseCategory']);
        });
    }

    private function notifyDonorIfEmailPresent(Donation $donation): void
    {
        if ($donation->donor_email === null || $donation->donor_email === '') {
            return;
        }

        try {
            Mail::to($donation->donor_email)->send(new DonorStatusUpdatedMail($donation));
        } catch (\Throwable $e) {
            Log::warning('Failed to send donor status update email.', [
                'reference_code' => $donation->reference_code,
                'status' => $donation->status->value,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
