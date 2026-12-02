<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class ProvidentFundSetting extends Model
{
    protected $guarded = [];

    protected $casts = [
        'employee_contribution_percent' => 'float',
        'company_contribution_percent'  => 'float',
        'is_active'                     => 'boolean',
    ];

    public const DEFAULT_EMPLOYEE_PERCENT = 10;
    public const DEFAULT_COMPANY_PERCENT  = 10;

    /**
     * Active setting, or null if the table is empty.
     */
    public static function active(): ?self
    {
        if (static::columnExists('is_active')) {
            $setting = static::query()->where('is_active', 1)->latest('id')->first();
            if ($setting) {
                return $setting;
            }
        }

        if (static::columnExists('status')) {
            $setting = static::query()
                ->whereIn('status', [1, '1', 'active', 'Active'])
                ->latest('id')
                ->first();
            if ($setting) {
                return $setting;
            }
        }

        return static::query()->latest('id')->first();
    }

    /**
     * Active setting; creates a default one if none exists.
     */
    public static function activeOrCreate(): self
    {
        return static::active() ?? static::createDefault();
    }

    public static function createDefault(): self
    {
        $setting = new static();
        $setting->timestamps = static::columnExists('created_at');

        $data = [
            'employee_contribution_percent' => self::DEFAULT_EMPLOYEE_PERCENT,
            'company_contribution_percent'  => self::DEFAULT_COMPANY_PERCENT,
        ];

        if (static::columnExists('is_active')) {
            $data['is_active'] = 1;
        }
        if (static::columnExists('status')) {
            $data['status'] = 1;
        }

        $setting->fill($data)->save();

        return $setting;
    }

    /**
     * Cached column check (once per request).
     */
    protected static function columnExists(string $column): bool
    {
        static $cache = [];

        $table = (new static())->getTable();

        return $cache[$table . '.' . $column] ??= Schema::hasColumn($table, $column);
    }
}