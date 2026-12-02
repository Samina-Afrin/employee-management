<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProvidentFundAccount extends Model
{
    protected $fillable = [
        'employee_id',
        'employee_total',
        'company_total',
        'interest_total',
        'status',
        'settled_at',
        'settled_amount',
        'settlement_note',
    ];

    protected $casts = [
        'settled_at' => 'datetime',
        'employee_total' => 'float',
        'company_total' => 'float',
        'interest_total' => 'float',
        'settled_amount' => 'float',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(ProvidentFundTransaction::class);
    }

    public function getGrandTotalAttribute(): float
    {
        return (float) $this->employee_total
             + (float) $this->company_total
             + (float) $this->interest_total;
    }
}