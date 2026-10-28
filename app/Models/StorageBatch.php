<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StorageBatch extends Model
{
    protected $fillable = [
        'raw_material_id',
        'storage_location',
        'quantity',
        'remaining_quantity',
        'stored_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'stored_at' => 'datetime',
            'quantity' => 'integer',
            'remaining_quantity' => 'integer',
        ];
    }

    public function rawMaterial(): BelongsTo
    {
        return $this->belongsTo(RawMaterial::class);
    }
}
