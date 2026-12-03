<?php

namespace App\Models;

use App\Enums\ExpenseStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FundraisingExpense extends Model
{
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
            'sort_order' => 'integer',
        ];
    }

    /** @return BelongsTo<ExpenseCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }
}
