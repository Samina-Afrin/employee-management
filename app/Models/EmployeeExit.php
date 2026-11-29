<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeExit extends Model
{
    use HasFactory;

    protected $table = 'employee_exits';

    protected $fillable = [
        'employee_id',
        'exit_type',
        'exit_date',
        'status',
        'reason',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'exit_date' => 'date',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}