<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donations', function (Blueprint $table): void {
            $table->id();
            $table->string('reference_code', 32)->unique();
            $table->decimal('submitted_amount', 12, 2);
            $table->decimal('verified_amount', 12, 2)->nullable();
            $table->char('currency', 3)->default('PHP');
            $table->string('status', 24)->default('processing')->index();
            $table->string('donor_name', 160)->nullable();
            $table->string('donor_email', 191)->nullable();
            $table->text('donor_message')->nullable();
            $table->boolean('is_anonymous')->default(false);
            $table->boolean('public_display_consent')->default(false)->index();
            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('verified_at')->nullable()->index();
            $table->foreignId('rejected_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('refunded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('refunded_at')->nullable();
            $table->text('refund_reason')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(
                ['status', 'public_display_consent', 'is_anonymous', 'verified_at'],
                'donations_public_supporters_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donations');
    }
};
