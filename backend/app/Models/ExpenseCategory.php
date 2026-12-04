<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExpenseCategory extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /** @return HasMany<FundraisingExpense, $this> */
    public function expenses(): HasMany
    {
        return $this->hasMany(FundraisingExpense::class);
    }

    /** @return HasMany<Donation, $this> */
    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class, 'expense_category_id');
    }

    /**
     * Restrict public category exposure to categories containing at least one public expense.
     *
     * @param  Builder<self>  $query
     */
    public function scopeWithPublicExpenses(Builder $query): void
    {
        $query->whereHas('expenses', fn (Builder $q) => $q->where('is_public', true));
    }
}
