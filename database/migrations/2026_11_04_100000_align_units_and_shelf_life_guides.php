<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Align the displayed units and shelf-life guidance with the materials that
     * are currently managed: powdered drinks and condiments are measured in
     * sachets instead of kilograms, and each guide describes the material it
     * belongs to.
     */
    public function up(): void
    {
        $sachetMaterials = ['YTH u78', 'MNU-09', 'HNT 935'];

        foreach ($sachetMaterials as $code) {
            DB::table('raw_materials')->where('code', $code)->update(['unit' => 'sachet']);
        }

        $guideUpdates = [
            'pnh1' => [ // tepung — bahan kering
                'room_max_hours' => 4380,
                'chiller_max_days' => null,
                'freezer_quality_days' => null,
                'room_label' => 'Hingga 6 bulan (kering)',
                'chiller_label' => 'Tidak perlu',
                'freezer_label' => '—',
                'needs_reheating' => false,
                'storage_note' => 'Simpan kering, tertutup, dan jauh dari air; masa berlaku mengikuti label kemasan.',
            ],
            'GNH 309' => [ // Bayam — sayur daun
                'room_max_hours' => 2,
                'chiller_max_days' => 3,
                'freezer_quality_days' => 30,
                'room_label' => 'Maks. 2 jam',
                'chiller_label' => '1–3 hari',
                'freezer_label' => '1 bulan (kualitas)',
                'needs_reheating' => false,
                'storage_note' => 'Bersihkan dan keringkan sebelum disimpan; bekukan bila disimpan lama.',
            ],
            'HUN890' => [ // Ikan matang — olahan matang
                'room_max_hours' => 2,
                'chiller_max_days' => 2,
                'freezer_quality_days' => 30,
                'room_label' => 'Maks. 2 jam',
                'chiller_label' => '1–2 hari',
                'freezer_label' => '1 bulan (kualitas)',
                'needs_reheating' => true,
                'storage_note' => 'Ikan matang; simpan tertutup dan panaskan merata sebelum disajikan.',
            ],
            'HNT 938' => [ // Wortel — sayur akar
                'room_max_hours' => 120,
                'chiller_max_days' => 14,
                'freezer_quality_days' => 60,
                'room_label' => 'Hingga 5 hari (utuh)',
                'chiller_label' => '1–2 minggu',
                'freezer_label' => '2 bulan (kualitas)',
                'storage_note' => 'Wortel utuh tahan di tempat sejuk; setelah dipotong, dinginkan dalam wadah tertutup.',
            ],
            'JUN-010' => [ // Daging Giling — bahan mentah
                'room_max_hours' => 2,
                'chiller_max_days' => 2,
                'freezer_quality_days' => 90,
                'room_label' => 'Maks. 2 jam',
                'chiller_label' => '1–2 hari',
                'freezer_label' => '3 bulan (kualitas)',
                'storage_note' => 'Daging giling cepat rusak; simpan terpisah dan bekukan bila tidak segera diolah.',
            ],
            'YTH u78' => [ // MILO — minuman bubuk
                'room_max_hours' => 4380,
                'chiller_max_days' => null,
                'freezer_quality_days' => null,
                'room_label' => 'Hingga 6 bulan (kering)',
                'chiller_label' => 'Tidak perlu',
                'freezer_label' => '—',
                'storage_note' => 'Simpan bubuk kering dalam wadah tertutup; ikuti tanggal kedaluwarsa kemasan.',
            ],
            'MNU-09' => [ // Matcha POP ice — minuman bubuk
                'room_max_hours' => 4380,
                'chiller_max_days' => null,
                'freezer_quality_days' => null,
                'room_label' => 'Hingga 6 bulan (kering)',
                'chiller_label' => 'Tidak perlu',
                'freezer_label' => '—',
                'storage_note' => 'Simpan bubuk kering dan tertutup; ikuti tanggal kedaluwarsa kemasan.',
            ],
            'HNT 934' => [ // Saus Tiram — bumbu kemasan
                'room_max_hours' => null,
                'chiller_max_days' => 90,
                'freezer_quality_days' => null,
                'room_label' => 'Ikuti label (belum dibuka)',
                'chiller_label' => 'Maks. 3 bulan (sudah dibuka)',
                'freezer_label' => '—',
                'storage_note' => 'Botol tahan di suhu ruang sebelum dibuka; setelah dibuka, dinginkan dan tutup rapat.',
            ],
            'HNT 935' => [ // Marimas — bumbu bubuk sachet
                'room_max_hours' => 4380,
                'chiller_max_days' => null,
                'freezer_quality_days' => null,
                'room_label' => 'Hingga 6 bulan (kering)',
                'chiller_label' => 'Tidak perlu',
                'freezer_label' => '—',
                'storage_note' => 'Simpan bubuk kering; masa berlaku mengikuti tanggal kedaluwarsa kemasan.',
            ],
        ];

        foreach ($guideUpdates as $code => $guide) {
            $materialId = DB::table('raw_materials')->where('code', $code)->value('id');

            if ($materialId === null) {
                continue;
            }

            DB::table('shelf_life_guides')->where('raw_material_id', $materialId)->update($guide);
        }

        // Keep guide categories in sync with each material's current category.
        $categories = DB::table('raw_materials')
            ->join('categories', 'categories.id', '=', 'raw_materials.category_id')
            ->pluck('categories.name', 'raw_materials.id');

        foreach (DB::table('shelf_life_guides')->get() as $guide) {
            $categoryName = $categories[$guide->raw_material_id] ?? null;

            if ($categoryName !== null && $categoryName !== $guide->category_name) {
                DB::table('shelf_life_guides')
                    ->where('id', $guide->id)
                    ->update(['category_name' => $categoryName]);
            }
        }
    }

    /**
     * Data alignment is intentionally not reversed.
     */
    public function down(): void
    {
        //
    }
};
