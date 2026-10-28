<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShelfLifeGuide extends Model
{
    protected $fillable = [
        'raw_material_id',
        'category_name',
        'room_max_hours',
        'chiller_max_days',
        'freezer_quality_days',
        'room_label',
        'chiller_label',
        'freezer_label',
        'needs_reheating',
        'storage_note',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'needs_reheating' => 'boolean',
        ];
    }

    public function rawMaterial(): BelongsTo
    {
        return $this->belongsTo(RawMaterial::class);
    }
}
