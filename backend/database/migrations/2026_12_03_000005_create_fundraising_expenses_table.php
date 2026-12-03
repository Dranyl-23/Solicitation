<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fundraising_expenses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('expense_category_id')
                ->constrained('expense_categories')
                ->restrictOnDelete();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->decimal('planned_amount', 12, 2);
            $table->decimal('actual_amount', 12, 2)->nullable();
            $table->char('currency', 3)->default('PHP');
            $table->string('status', 20)->default('planned')->index();
            $table->date('incurred_at')->nullable();
            $table->boolean('is_public')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_public', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fundraising_expenses');
    }
};
