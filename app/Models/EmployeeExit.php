<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EmployeeExit extends Model
{
    use HasFactory;

    public const TYPES = [
        'resignation'     => 'Resignation',
        'termination'     => 'Termination',
        'retirement'      => 'Retirement',
        'end_of_contract' => 'End of Contract',
        'other'           => 'Other',
    ];

    /** Settlement-er je amount gulo user edit korte pare. */
    public const MONEY = [
        'pending_salary', 'leave_encashment', 'gratuity', 'notice_pay', 'other_additions',
        'notice_recovery', 'loan_recovery', 'asset_recovery', 'other_deductions',
    ];

    protected $table = 'employee_exits';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'notice_date'       => 'date',
            'last_working_date' => 'date',
            'interview_date'    => 'date',
            'paid_at'           => 'datetime',
            'deactivated_at'    => 'datetime',
            'completed_at'      => 'datetime',
            'assets_returned'   => 'boolean',
            'dues_cleared'      => 'boolean',
            'final_salary_paid' => 'boolean',
            'would_rejoin'      => 'boolean',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? ucfirst((string) $this->type);
    }

    // ---------------- Settlement ----------------

    /** Net payable = earnings - deductions. */
    public function recompute(): void
    {
        $earn = (float) $this->pending_salary + (float) $this->leave_encashment
              + (float) $this->gratuity + (float) $this->notice_pay + (float) $this->other_additions;

        $ded = (float) $this->notice_recovery + (float) $this->loan_recovery
             + (float) $this->asset_recovery + (float) $this->other_deductions;

        $this->net_payable = round($earn - $ded, 2);
    }

    /** "Auto Calculate" button-er hishab. */
    public function calcSettlement(): array
    {
        $emp   = $this->employee;
        $gross = (float) ($this->pick($emp, ['monthly_salary', 'salary', 'gross_salary']) ?? 0);
        $basic = (float) ($this->pick($emp, ['basic_salary']) ?? round($gross * 0.6, 2));
        $perDay = round($gross / 30, 2);

        $lastDay     = $this->last_working_date ?? now();
        $pendingDays = (int) $lastDay->day;

        $joined = $this->pick($emp, ['joining_date', 'date_of_joining', 'join_date', 'hire_date']);
        $years  = $joined ? round(abs(Carbon::parse($joined)->diffInYears($lastDay)), 2) : 0;

        $shortfall = max(0, (int) $this->notice_period_days - (int) $this->notice_served_days);

        return [
            'basic_salary'        => $basic,
            'gross_salary'        => $gross,
            'per_day_salary'      => $perDay,
            'pending_salary_days' => $pendingDays,
            'service_years'       => $years,

            'pending_salary'      => round($perDay * $pendingDays, 2),
            'leave_encashment'    => 0,
            // 5 bochor-er beshi service hole prottek puro bochore 1 mash-er basic
            'gratuity'            => $years >= 5 ? round($basic * floor($years), 2) : 0,
            // company termination hole company notice pay dey
            'notice_pay'          => $this->type === 'termination' ? round($shortfall * $perDay, 2) : 0,
            // employee resign kore notice pura na dile recovery
            'notice_recovery'     => $this->type === 'resignation' ? round($shortfall * $perDay, 2) : 0,
        ];
    }

    // ---------------- Assets ----------------

    /** Employee-r kache thaka (return na kora) asset-er nam. */
    public function heldAssets(): Collection
    {
        try {
            if (! Schema::hasTable('asset_assigns') || ! Schema::hasColumn('asset_assigns', 'asset_id')) {
                return collect();
            }

            $q = DB::table('asset_assigns')->where('employee_id', $this->employee_id);
            if ($col = $this->assignReturnColumn()) {
                $q->whereNull($col);
            }

            return DB::table('company_assets')
                ->whereIn('id', $q->pluck('asset_id'))
                ->pluck('asset_name');
        } catch (\Throwable $e) {
            return collect();
        }
    }

    public function releaseAssets(): void
    {
        try {
            if ($col = $this->assignReturnColumn()) {
                DB::table('asset_assigns')
                    ->where('employee_id', $this->employee_id)
                    ->whereNull($col)
                    ->update([$col => now()]);
            }
        } catch (\Throwable $e) {
            // asset table-er structure mile na gele skip
        }
    }

    private function assignReturnColumn(): ?string
    {
        if (! Schema::hasTable('asset_assigns')) {
            return null;
        }
        foreach (['returned_at', 'return_date', 'returned_on'] as $c) {
            if (Schema::hasColumn('asset_assigns', $c)) {
                return $c;
            }
        }

        return null;
    }

    // ---------------- Employee access ----------------

    /** Employee inactive + login disable. */
    public function deactivate(): void
    {
        $this->setAccess(false);
        $this->forceFill(['deactivated_at' => now()])->save();
    }

    public function reactivate(): void
    {
        $this->setAccess(true);
        $this->forceFill(['deactivated_at' => null])->save();
    }

    private function setAccess(bool $active): void
    {
        $emp = $this->employee;
        if (! $emp) {
            return;
        }

        foreach (['status', 'is_active'] as $col) {
            if (Schema::hasColumn('employees', $col)) {
                $cur = $emp->getAttribute($col);
                $val = (is_bool($cur) || is_numeric($cur))
                    ? (int) $active
                    : ($active ? 'active' : 'inactive');
                $emp->forceFill([$col => $val])->save();
                break;
            }
        }

        $userId = $emp->getAttribute('user_id');
        $user   = $userId
            ? User::find($userId)
            : ($emp->getAttribute('email') ? User::where('email', $emp->getAttribute('email'))->first() : null);

        if ($user && Schema::hasColumn('users', 'is_active')) {
            $user->forceFill(['is_active' => $active])->save();
        }
    }

    private function pick($model, array $cols)
    {
        if (! $model) {
            return null;
        }
        foreach ($cols as $c) {
            $v = $model->getAttribute($c);
            if ($v !== null && $v !== '') {
                return $v;
            }
        }

        return null;
    }
}