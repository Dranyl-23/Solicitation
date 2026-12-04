<?php

namespace App\Models;

use App\Enums\ExpenseStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class FundraisingExpense extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'expense_category_id',
        'title',
        'description',
        'planned_amount',
        'actual_amount',
        'currency',
        'status',
        'incurred_at',
        'is_public',
        'proof_disk',
        'proof_path',
        'proof_mime_type',
        'proof_size_bytes',
        'proof_original_ext',
        'proof_is_public',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'planned_amount' => 'decimal:2',
            'actual_amount' => 'decimal:2',
            'status' => ExpenseStatus::class,
            'incurred_at' => 'date',
            'is_public' => 'boolean',
            'proof_size_bytes' => 'integer',
            'proof_is_public' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function hasProof(): bool
    {
        return $this->proof_path !== null && $this->proof_path !== '';
    }

    public function hasPublicProof(): bool
    {
        return $this->is_public && $this->proof_is_public && $this->hasProof();
    }

    /** @return BelongsTo<ExpenseCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }
}
