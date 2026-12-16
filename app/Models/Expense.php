<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    protected $guarded = [];

    protected $casts = [
        'date' => DateOnly::class,
        'amount' => 'integer',
        'category' => ExpenseCategory::class,
        'method' => PaymentMethod::class,
    ];

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
