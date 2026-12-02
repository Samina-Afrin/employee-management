<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProvidentFundTransaction extends Model
{
    protected $fillable = [
        'provident_fund_account_id',
        'employee_id',
        'month',
        'basic_salary',
        'employee_amount',
        'company_amount',
        'interest_amount',
        'type',
        'note',
    ];

    protected $casts = [
        'basic_salary' => 'float',
        'employee_amount' => 'float',
        'company_amount' => 'float',
        'interest_amount' => 'float',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(ProvidentFundAccount::class, 'provident_fund_account_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}