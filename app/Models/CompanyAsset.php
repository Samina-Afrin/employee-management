<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CompanyAsset extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'asset_code',
        'asset_name',
        'category',
        'serial_number',
        'status',
    ];

    protected $casts = [
        'status' => 'integer',
    ];

    // একটি asset-এর একাধিক assign থাকতে পারে
    public function assigns()
    {
        return $this->hasMany(AssetAssign::class, 'asset_id');
    }

    // বর্তমানে কে ধরে আছে (সর্বশেষ active assign)
    public function currentAssign()
    {
        return $this->hasOne(AssetAssign::class, 'asset_id')
            ->where('status', 1)
            ->latestOfMany();
    }
}