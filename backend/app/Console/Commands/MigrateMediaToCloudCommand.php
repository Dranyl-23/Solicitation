<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\FundraisingExpense;
use App\Models\PaymentMethod;
use App\Models\PaymentSubmission;
use App\Models\SiteSetting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MigrateMediaToCloudCommand extends Command
{
    protected $signature = 'app:migrate-media-to-cloud
                            {--private-disk=r2_private : Target private cloud disk for donor receipts and expense proofs}
                            {--public-disk=r2_public : Target public cloud disk for portraits and payment QR images}
                            {--execute : Upload files to cloud storage and update database disk pointers (defaults to safe dry-run)}
                            {--delete-local : Delete verified local source files after checksum confirmation (only with --execute)}';

    protected $description = 'Safely migrate existing local receipts, expense proofs, portraits, and QR codes to Cloudflare R2 / S3 object storage with SHA-256 verification.';

    public function handle(): int
    {
        $privateDisk = trim((string) $this->option('private-disk'));
        $publicDisk = trim((string) $this->option('public-disk'));
        $execute = (bool) $this->option('execute');
        $deleteLocal = $execute && (bool) $this->option('delete-local');

        $configuredDisks = (array) config('filesystems.disks', []);

        if (! array_key_exists($privateDisk, $configuredDisks)) {
            $this->error("Target private disk [{$privateDisk}] is not defined in config/filesystems.php.");

            return self::INVALID;
        }

        if (! array_key_exists($publicDisk, $configuredDisks)) {
            $this->error("Target public disk [{$publicDisk}] is not defined in config/filesystems.php.");

            return self::INVALID;
        }

        if ($privateDisk === 'receipts' || $publicDisk === 'public') {
            $this->error('Target cloud disks must differ from local disks (receipts / public).');

            return self::INVALID;
        }

        if (! $this->validateS3Config($privateDisk) || ! $this->validateS3Config($publicDisk)) {
            return self::INVALID;
        }

        $modeLabel = $execute ? 'EXECUTE' : 'DRY-RUN (no changes will be written)';
        $this->info("Cloud media migration [{$modeLabel}] — private: {$privateDisk}, public: {$publicDisk}");

        $stats = [
            'migrated' => 0,
            'skipped' => 0,
            'missing' => 0,
            'failed' => 0,
        ];

        $this->migratePaymentSubmissions($privateDisk, $execute, $deleteLocal, $stats);
        $this->migrateExpenseProofs($privateDisk, $execute, $deleteLocal, $stats);
        $this->migratePublicPortraits($publicDisk, $execute, $deleteLocal, $stats);
        $this->migratePaymentMethodQrs($publicDisk, $execute, $deleteLocal, $stats);

        $this->newLine();
        $this->table(
            ['Migrated', 'Skipped', 'Missing', 'Failed'],
            [[$stats['migrated'], $stats['skipped'], $stats['missing'], $stats['failed']]],
        );

        if ($execute && $stats['migrated'] > 0) {
            AuditLog::record(
                action: 'storage.migrated_to_cloud',
                newValues: [
                    'private_disk' => $privateDisk,
                    'public_disk' => $publicDisk,
                    'delete_local' => $deleteLocal,
                    ...$stats,
                ],
                reason: 'CLI app:migrate-media-to-cloud',
            );
        }

        if (! $execute) {
            $this->comment('Dry-run complete. Re-run with --execute to upload files and update database pointers.');
        }

        return $stats['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function validateS3Config(string $disk): bool
    {
        $cfg = (array) config("filesystems.disks.{$disk}", []);
        if (($cfg['driver'] ?? null) !== 's3') {
            return true;
        }

        foreach (['key', 'secret', 'bucket', 'endpoint'] as $requiredKey) {
            if (trim((string) ($cfg[$requiredKey] ?? '')) === '') {
                $this->error("Disk [{$disk}] is missing required S3/R2 setting [{$requiredKey}]. Check your .env file.");

                return false;
            }
        }

        return true;
    }

    /** @param array{migrated: int, skipped: int, missing: int, failed: int} $stats */
    private function migratePaymentSubmissions(string $targetDisk, bool $execute, bool $deleteLocal, array &$stats): void
    {
        $submissions = PaymentSubmission::query()
            ->whereNotNull('receipt_path')
            ->where('receipt_path', '!=', '')
            ->orderBy('id')
            ->get();

        foreach ($submissions as $submission) {
            $sourceDisk = $submission->receipt_disk ?: 'receipts';
            $path = (string) $submission->receipt_path;

            if ($sourceDisk === $targetDisk) {
                $stats['skipped']++;

                continue;
            }

            $result = $this->transferFile(
                sourceDisk: $sourceDisk,
                targetDisk: $targetDisk,
                path: $path,
                mimeType: $submission->receipt_mime_type ?: 'application/octet-stream',
                cacheControl: 'private, no-store, max-age=0',
                execute: $execute,
                deleteLocal: $deleteLocal,
                label: "payment_submission#{$submission->id}",
                afterVerifiedUpload: function () use ($submission, $targetDisk): void {
                    DB::transaction(function () use ($submission, $targetDisk): void {
                        $submission->forceFill(['receipt_disk' => $targetDisk])->save();
                    });
                },
            );

            $stats[$result]++;
        }
    }

    /** @param array{migrated: int, skipped: int, missing: int, failed: int} $stats */
    private function migrateExpenseProofs(string $targetDisk, bool $execute, bool $deleteLocal, array &$stats): void
    {
        // Include soft-deleted expenses so archived financial proof records remain intact.
        $expenses = FundraisingExpense::withTrashed()
            ->whereNotNull('proof_path')
            ->where('proof_path', '!=', '')
            ->orderBy('id')
            ->get();

        foreach ($expenses as $expense) {
            $sourceDisk = $expense->proof_disk ?: 'receipts';
            $path = (string) $expense->proof_path;

            if ($sourceDisk === $targetDisk) {
                $stats['skipped']++;

                continue;
            }

            $result = $this->transferFile(
                sourceDisk: $sourceDisk,
                targetDisk: $targetDisk,
                path: $path,
                mimeType: $expense->proof_mime_type ?: 'application/octet-stream',
                cacheControl: 'private, no-store, max-age=0',
                execute: $execute,
                deleteLocal: $deleteLocal,
                label: "fundraising_expense#{$expense->id}",
                afterVerifiedUpload: function () use ($expense, $targetDisk): void {
                    DB::transaction(function () use ($expense, $targetDisk): void {
                        $expense->forceFill(['proof_disk' => $targetDisk])->save();
                    });
                },
            );

            $stats[$result]++;
        }
    }

    /** @param array{migrated: int, skipped: int, missing: int, failed: int} $stats */
    private function migratePublicPortraits(string $targetDisk, bool $execute, bool $deleteLocal, array &$stats): void
    {
        $settingsRows = SiteSetting::query()
            ->whereNotNull('portrait_path')
            ->where('portrait_path', '!=', '')
            ->get();

        foreach ($settingsRows as $settings) {
            $path = (string) $settings->portrait_path;
            $result = $this->transferFile(
                sourceDisk: 'public',
                targetDisk: $targetDisk,
                path: $path,
                mimeType: $this->guessMimeFromExtension($path),
                cacheControl: 'public, max-age=31536000, immutable',
                execute: $execute,
                deleteLocal: $deleteLocal,
                label: "site_setting#{$settings->id} portrait",
            );

            $stats[$result]++;
        }
    }

    /** @param array{migrated: int, skipped: int, missing: int, failed: int} $stats */
    private function migratePaymentMethodQrs(string $targetDisk, bool $execute, bool $deleteLocal, array &$stats): void
    {
        $methods = PaymentMethod::query()
            ->whereNotNull('qr_image_path')
            ->where('qr_image_path', '!=', '')
            ->orderBy('id')
            ->get();

        foreach ($methods as $method) {
            $path = (string) $method->qr_image_path;
            $result = $this->transferFile(
                sourceDisk: 'public',
                targetDisk: $targetDisk,
                path: $path,
                mimeType: $this->guessMimeFromExtension($path),
                cacheControl: 'public, max-age=31536000, immutable',
                execute: $execute,
                deleteLocal: $deleteLocal,
                label: "payment_method#{$method->id} qr",
            );

            $stats[$result]++;
        }
    }

    /**
     * @return 'migrated'|'skipped'|'missing'|'failed'
     */
    private function transferFile(
        string $sourceDisk,
        string $targetDisk,
        string $path,
        string $mimeType,
        string $cacheControl,
        bool $execute,
        bool $deleteLocal,
        string $label,
        ?\Closure $afterVerifiedUpload = null,
    ): string {
        $source = Storage::disk($sourceDisk);
        $target = Storage::disk($targetDisk);

        if (! $source->exists($path)) {
            if ($target->exists($path)) {
                if ($execute && $afterVerifiedUpload !== null) {
                    $afterVerifiedUpload();
                }
                $this->line("  [skip] {$label} ({$path}) — already exists on {$targetDisk}");

                return 'skipped';
            }

            $this->warn("  [missing] {$label} ({$sourceDisk}:{$path})");

            return 'missing';
        }

        $sourceBytes = $source->get($path);
        if (! is_string($sourceBytes) || $sourceBytes === '') {
            $this->error("  [failed] {$label} — could not read source bytes from {$sourceDisk}:{$path}");

            return 'failed';
        }

        $sourceSha = hash('sha256', $sourceBytes);

        if (! $execute) {
            $sizeKb = round(strlen($sourceBytes) / 1024, 1);
            $this->line("  [plan] {$label}: {$sourceDisk}:{$path} ({$sizeKb} KB) -> {$targetDisk}:{$path}");

            return 'migrated';
        }

        try {
            $alreadyMatches = false;
            if ($target->exists($path)) {
                $existingBytes = $target->get($path);
                $alreadyMatches = is_string($existingBytes) && hash('sha256', $existingBytes) === $sourceSha;
            }

            if (! $alreadyMatches) {
                $uploaded = $target->put($path, $sourceBytes, [
                    'ContentType' => $mimeType,
                    'CacheControl' => $cacheControl,
                ]);

                if (! $uploaded) {
                    $this->error("  [failed] {$label} — upload to {$targetDisk} returned false");

                    return 'failed';
                }

                // Read back and confirm byte-for-byte SHA-256 parity before touching DB or deleting local file.
                $verifyBytes = $target->get($path);
                if (! is_string($verifyBytes) || hash('sha256', $verifyBytes) !== $sourceSha) {
                    $this->error("  [failed] {$label} — SHA-256 verification mismatch on {$targetDisk}");

                    return 'failed';
                }
            }

            if ($afterVerifiedUpload !== null) {
                $afterVerifiedUpload();
            }

            if ($deleteLocal) {
                $source->delete($path);
            }

            $this->info("  [ok] {$label} -> {$targetDisk}:{$path} (sha256:".substr($sourceSha, 0, 12).'...)');

            return 'migrated';
        } catch (\Throwable $e) {
            $this->error("  [failed] {$label}: {$e->getMessage()}");

            return 'failed';
        }
    }

    private function guessMimeFromExtension(string $path): string
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'pdf' => 'application/pdf',
            default => 'application/octet-stream',
        };
    }
}
