<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donations', function (Blueprint $table): void {
            $table->foreignId('expense_category_id')
                ->nullable()
                ->after('status')
                ->constrained('expense_categories')
                ->nullOnDelete();

            $table->index(['status', 'expense_category_id'], 'donations_status_category_idx');
        });
    }

    public function down(): void
    {
        Schema::table('donations', function (Blueprint $table): void {
            $table->dropIndex('donations_status_category_idx');
            $table->dropConstrainedForeignId('expense_category_id');
        });
    }
};
