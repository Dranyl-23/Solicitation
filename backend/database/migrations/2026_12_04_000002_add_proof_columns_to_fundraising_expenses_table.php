<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fundraising_expenses', function (Blueprint $table): void {
            $table->string('proof_disk', 32)->nullable()->after('is_public');
            $table->string('proof_path', 255)->nullable()->after('proof_disk');
            $table->string('proof_mime_type', 100)->nullable()->after('proof_path');
            $table->unsignedInteger('proof_size_bytes')->nullable()->after('proof_mime_type');
            $table->string('proof_original_ext', 12)->nullable()->after('proof_size_bytes');
            $table->boolean('proof_is_public')->default(false)->after('proof_original_ext');
        });
    }

    public function down(): void
    {
        Schema::table('fundraising_expenses', function (Blueprint $table): void {
            $table->dropColumn([
                'proof_disk',
                'proof_path',
                'proof_mime_type',
                'proof_size_bytes',
                'proof_original_ext',
                'proof_is_public',
            ]);
        });
    }
};
