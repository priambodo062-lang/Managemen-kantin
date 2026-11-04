<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Normalize material units and keep shelf-life categories aligned with the
     * material category that is currently used across the application.
     */
    public function up(): void
    {
        foreach (DB::table('raw_materials')->orderBy('id')->get() as $material) {
            $unit = trim((string) $material->unit);
            $normalizedUnit = is_numeric($unit) || preg_match('/^\d+(?:[.,]\d+)?\s*kg$/i', $unit) === 1
                ? 'kg'
                : mb_strtolower(preg_replace('/\s+/', ' ', $unit));

            if ($normalizedUnit !== $material->unit) {
                DB::table('raw_materials')
                    ->where('id', $material->id)
                    ->update(['unit' => $normalizedUnit]);
            }
        }

        $categories = DB::table('raw_materials')
            ->join('categories', 'categories.id', '=', 'raw_materials.category_id')
            ->pluck('categories.name', 'raw_materials.id');

        foreach (DB::table('shelf_life_guides')->orderBy('id')->get() as $guide) {
            $categoryName = $categories[$guide->raw_material_id] ?? null;

            if ($categoryName !== null && $categoryName !== $guide->category_name) {
                DB::table('shelf_life_guides')
                    ->where('id', $guide->id)
                    ->update(['category_name' => $categoryName]);
            }
        }
    }

    /**
     * Data normalization is intentionally not reversed because the original
     * unit strings cannot be reconstructed reliably.
     */
    public function down(): void
    {
        //
    }
};
