<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Resignation extends Model
{
    use HasFactory;

    public const STATUSES = [
        'pending_manager' => 'Pending Manager',
        'pending_hr'      => 'Pending HR',
        'approved'        => 'Approved',
        'rejected'        => 'Rejected',
        'withdrawn'       => 'Withdrawn',
    ];

    public const BADGES = [
        'pending_manager' => 'warning text-dark',
        'pending_hr'      => 'info text-dark',
        'approved'        => 'success',
        'rejected'        => 'danger',
        'withdrawn'       => 'secondary',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'resignation_date'           => 'date',
            'proposed_last_working_date' => 'date',
            'last_working_date'          => 'date',
            'manager_action_at'          => 'datetime',
            'hr_action_at'               => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function managerUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_action_by');
    }

    public function hrUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hr_action_by');
    }

    public function exitRecord(): BelongsTo
    {
        return $this->belongsTo(EmployeeExit::class, 'exit_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getStatusBadgeAttribute(): string
    {
        return self::BADGES[$this->status] ?? 'secondary';
    }

    public function isPending(): bool
    {
        return in_array($this->status, ['pending_manager', 'pending_hr'], true);
    }
}