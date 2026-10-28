<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShoppingPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'raw_material_id',
        'planned_date',
        'quantity',
        'notes',
        'status',
    ];

    protected $casts = [
        'planned_date' => 'date',
        'quantity' => 'integer',
    ];

    public function rawMaterial()
    {
        return $this->belongsTo(RawMaterial::class);
    }
}
