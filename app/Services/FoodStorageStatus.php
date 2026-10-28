<?php

namespace App\Services;

use App\Models\ShelfLifeGuide;
use App\Models\StorageBatch;
use Illuminate\Support\Carbon;

class FoodStorageStatus
{
    public function for(ShelfLifeGuide $guide, StorageBatch $batch, ?Carbon $now = null): array
    {
        $now ??= now();
        $ageMinutes = max(0, (int) $batch->stored_at->diffInMinutes($now, false));
        $limitMinutes = match ($batch->storage_location) {
            'room' => $guide->room_max_hours === null ? null : $guide->room_max_hours * 60,
            'chiller' => $guide->chiller_max_days === null ? null : $guide->chiller_max_days * 1440,
            'freezer' => $guide->freezer_quality_days === null ? null : $guide->freezer_quality_days * 1440,
            default => null,
        };

        if ($limitMinutes === null) {
            return [
                'key' => 'unknown',
                'label' => 'Ikuti petunjuk kemasan',
                'age' => $this->formatAge($ageMinutes),
                'remaining' => null,
                'is_quality_limit' => false,
            ];
        }

        $isQualityLimit = $batch->storage_location === 'freezer';
        $key = $ageMinutes > $limitMinutes
            ? ($isQualityLimit ? 'quality_exceeded' : 'expired')
            : ($ageMinutes >= $limitMinutes * 0.75 ? 'attention' : 'safe');

        return [
            'key' => $key,
            'label' => match ($key) {
                'safe' => 'Aman',
                'attention' => 'Segera gunakan',
                'expired' => 'Lewat batas aman',
                'quality_exceeded' => 'Lewat target kualitas',
            },
            'age' => $this->formatAge($ageMinutes),
            'remaining' => max(0, $limitMinutes - $ageMinutes),
            'is_quality_limit' => $isQualityLimit,
        ];
    }

    private function formatAge(int $minutes): string
    {
        $days = intdiv($minutes, 1440);
        $hours = intdiv($minutes % 1440, 60);
        $remainingMinutes = $minutes % 60;

        if ($days > 0) {
            return $days.' hari '.$hours.' jam';
        }

        if ($hours > 0) {
            return $hours.' jam '.$remainingMinutes.' menit';
        }

        return $remainingMinutes.' menit';
    }
}
