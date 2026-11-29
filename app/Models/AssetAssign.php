<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AssetAssign extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'asset_id',
        'asset_name',
        'assigned_to',
        'assign_date',
        'return_date',
        'status',
    ];

    protected $casts = [
        'assign_date' => 'date',
        'return_date' => 'date',
        'status'      => 'integer',
    ];

    public function asset()
    {
        return $this->belongsTo(CompanyAsset::class, 'asset_id');
    }
}