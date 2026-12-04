<?php

use App\Models\PaymentSubmission;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_submissions', function (Blueprint $table): void {
            $table->string('normalized_reference_number', 120)
                ->nullable()
                ->after('donor_reference_number');
            $table->char('receipt_sha256', 64)
                ->nullable()
                ->after('receipt_original_ext');
            $table->char('submitter_ip_hash', 64)
                ->nullable()
                ->after('receipt_sha256');

            $table->index(
                ['method_type_snapshot', 'normalized_reference_number'],
                'payment_submissions_channel_norm_ref_idx'
            );
            $table->index('receipt_sha256', 'payment_submissions_receipt_sha256_idx');
            $table->index('submitter_ip_hash', 'payment_submissions_ip_hash_idx');
        });

        // Backfill normalized_reference_number and receipt_sha256 for any existing records.
        DB::table('payment_submissions')
            ->select(['id', 'donor_reference_number', 'receipt_disk', 'receipt_path'])
            ->orderBy('id')
            ->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    $normalized = PaymentSubmission::normalizeReferenceNumber((string) $row->donor_reference_number);
                    $sha256 = null;

                    if (
                        is_string($row->receipt_disk)
                        && $row->receipt_disk !== ''
                        && is_string($row->receipt_path)
                        && $row->receipt_path !== ''
                    ) {
                        try {
                            $disk = Storage::disk($row->receipt_disk);
                            if ($disk->exists($row->receipt_path)) {
                                $bytes = $disk->get($row->receipt_path);
                                if (is_string($bytes) && $bytes !== '') {
                                    $sha256 = hash('sha256', $bytes);
                                }
                            }
                        } catch (\Throwable) {
                            $sha256 = null;
                        }
                    }

                    DB::table('payment_submissions')
                        ->where('id', $row->id)
                        ->update([
                            'normalized_reference_number' => $normalized !== '' ? $normalized : null,
                            'receipt_sha256' => $sha256,
                        ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('payment_submissions', function (Blueprint $table): void {
            $table->dropIndex('payment_submissions_channel_norm_ref_idx');
            $table->dropIndex('payment_submissions_receipt_sha256_idx');
            $table->dropIndex('payment_submissions_ip_hash_idx');
            $table->dropColumn([
                'normalized_reference_number',
                'receipt_sha256',
                'submitter_ip_hash',
            ]);
        });
    }
};
