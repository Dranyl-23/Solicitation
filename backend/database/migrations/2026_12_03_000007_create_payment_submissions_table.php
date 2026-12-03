<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('donation_id')
                ->constrained('donations')
                ->restrictOnDelete();
            $table->foreignId('payment_method_id')
                ->nullable()
                ->constrained('payment_methods')
                ->nullOnDelete();
            $table->string('method_name_snapshot', 100);
            $table->string('method_type_snapshot', 32);
            $table->string('donor_reference_number', 120);
            $table->string('receipt_disk', 32)->default('receipts');
            $table->string('receipt_path', 255);
            $table->string('receipt_mime_type', 100);
            $table->unsignedBigInteger('receipt_size_bytes');
            $table->string('receipt_original_ext', 16);
            $table->text('owner_notes')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamps();

            $table->index(
                ['method_type_snapshot', 'donor_reference_number'],
                'payment_submissions_channel_ref_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_submissions');
    }
};
