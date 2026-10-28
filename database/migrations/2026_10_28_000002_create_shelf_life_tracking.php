<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shelf_life_guides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('raw_material_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('category_name');
            $table->unsignedInteger('room_max_hours')->nullable();
            $table->unsignedInteger('chiller_max_days')->nullable();
            $table->unsignedInteger('freezer_quality_days')->nullable();
            $table->string('room_label');
            $table->string('chiller_label');
            $table->string('freezer_label');
            $table->boolean('needs_reheating')->default(false);
            $table->text('storage_note')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('storage_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('raw_material_id')->constrained()->cascadeOnDelete();
            $table->string('storage_location', 20);
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('remaining_quantity');
            $table->dateTime('stored_at');
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->index(['raw_material_id', 'remaining_quantity', 'stored_at']);
        });

        $catalog = [
            ['Olahan daging & ayam', 'Topping Ayam Kecap (Mie Ayam)', 'kg', 2, 3, 60, 'Maks. 2 jam', '3 hari', '2 bulan (kualitas)', true, 'Porsi matang; dinginkan cepat dan simpan tertutup. Panaskan merata sebelum disajikan.'],
            ['Olahan daging & ayam', 'Ayam Rebus/Ungkep (Soto)', 'kg', 2, 3, 60, 'Maks. 2 jam', '3 hari', '2 bulan (kualitas)', true, 'Ayam matang; panaskan merata sebelum disajikan.'],
            ['Olahan daging & ayam', 'Pentol Bakso & Tahu Bakso', 'kg', 2, 3, 60, 'Maks. 2 jam', '3 hari', '2 bulan (kualitas)', true, 'Ikuti petunjuk kemasan untuk bakso siap masak; panaskan merata sebelum disajikan.'],
            ['Olahan daging & ayam', 'Tulang Sapi (Mentah untuk Kaldu)', 'kg', 2, 2, 180, 'Maks. 2 jam', '1–2 hari', '6 bulan (kualitas)', false, 'Simpan terpisah dari makanan matang; bekukan segera bila tidak segera diolah.'],
            ['Olahan daging & ayam', 'Kuah Kaldu (Matang)', 'liter', 2, 3, 30, 'Maks. 2 jam', '3 hari', '1 bulan (kualitas)', true, 'Dinginkan dalam wadah dangkal; panaskan hingga mendidih merata sebelum disajikan.'],
            ['Karbohidrat', 'Mie Basah Kuning', 'kg', 2, 2, 30, 'Maks. 2 jam', '1–2 hari', '1 bulan (kualitas)', false, 'Ikuti tanggal kedaluwarsa dan petunjuk penyimpanan pada kemasan.'],
            ['Karbohidrat', 'Kulit Pangsit (Mentah)', 'bungkus', 2, 3, 30, 'Maks. 2 jam', '3 hari', '1 bulan (kualitas)', false, 'Ikuti petunjuk penyimpanan pada kemasan setelah dibuka.'],
            ['Karbohidrat', 'Sohun & Bihun (Kering)', 'bungkus', 8760, null, null, '6–12 bulan (kering)', 'Tidak perlu', '—', false, 'Simpan kering dan tertutup; masa berlaku mengikuti label kemasan.'],
            ['Sayuran segar', 'Sawi Hijau', 'kg', 2, 3, 60, 'Maks. 2 jam', '3 hari', '2 bulan (kualitas)', false, 'Bersihkan dan keringkan sebelum disimpan; waktu beku adalah panduan kualitas.'],
            ['Sayuran segar', 'Kol', 'kg', 2, 7, 60, 'Maks. 2 jam', '7 hari', '2 bulan (kualitas)', false, 'Simpan utuh dan tertutup agar lebih tahan.'],
            ['Sayuran segar', 'Tomat', 'kg', 120, 7, 60, 'Hingga 5 hari (utuh)', '5–7 hari', '2 bulan (kualitas)', false, 'Tomat utuh dapat disimpan di suhu ruang; setelah dipotong, dinginkan maksimal 2 jam.'],
            ['Sayuran segar', 'Tauge Pendek', 'kg', 2, 2, 30, 'Maks. 2 jam', '1–2 hari', '1 bulan (kualitas)', false, 'Tauge mudah rusak; simpan dingin dan gunakan segera.'],
            ['Sayuran segar', 'Daun Bawang & Seledri', 'ikat', 2, 5, 30, 'Maks. 2 jam', '3–5 hari', '1 bulan (kualitas)', false, 'Cuci dan keringkan; bekukan dalam potongan untuk kualitas lebih baik.'],
            ['Bumbu & pelengkap', 'Minyak Bawang / Lemak Ayam', 'liter', 2, 4, 30, 'Maks. 2 jam', 'Maks. 4 hari', '1 bulan (kualitas)', false, 'Minyak rumahan dengan bawang segar harus segera didinginkan; jangan simpan lama di suhu ruang.'],
            ['Bumbu & pelengkap', 'Sambal Rebus/Ulek (Matang)', 'kg', 2, 4, 60, 'Maks. 2 jam', 'Maks. 4 hari', '2 bulan (kualitas)', false, 'Simpan dalam wadah bersih tertutup dan dinginkan segera.'],
            ['Bumbu & pelengkap', 'Bawang Merah/Putih Goreng', 'kg', 1440, null, null, 'Hingga 2 bulan (kering, kedap)', 'Tidak perlu', '—', false, 'Jaga tetap kering dan tertutup; ikuti petunjuk kemasan bila produk beli.'],
            ['Minuman sachet', 'Sachet Utuh (Kopi, Teh, NutriSari, Pop Ice)', 'sachet', 8760, 8760, null, '6–12 bulan (kering)', 'Ikuti label', '—', false, 'Simpan kering. Tanggal kedaluwarsa produsen lebih utama daripada perkiraan ini.'],
            ['Minuman sachet', 'Sachet Terbuka', 'sachet', 48, 5, null, '1–2 hari (tertutup rapat)', '3–5 hari', '—', false, 'Tutup rapat dan jaga tetap kering; ikuti petunjuk pada kemasan.'],
            ['Minuman sachet', 'Biang Teh / Simple Syrup (Gula Cair)', 'liter', 2, 4, 30, 'Maks. 2 jam', 'Maks. 4 hari', '1 bulan (kualitas)', false, 'Untuk sirup buatan sendiri; dinginkan segera dan simpan tertutup.'],
        ];

        foreach ($catalog as $index => [$categoryName, $name, $unit, $roomHours, $chillerDays, $freezerDays, $roomLabel, $chillerLabel, $freezerLabel, $needsReheating, $storageNote]) {
            $categoryId = DB::table('categories')->where('name', $categoryName)->value('id');

            if ($categoryId === null) {
                $categoryId = DB::table('categories')->insertGetId([
                    'name' => $categoryName,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $code = 'KTL-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT);
            $materialId = DB::table('raw_materials')->where('code', $code)->value('id');

            if ($materialId === null) {
                $materialId = DB::table('raw_materials')->insertGetId([
                    'category_id' => $categoryId,
                    'name' => $name,
                    'code' => $code,
                    'description' => $storageNote,
                    'stock' => 0,
                    'minimum_stock' => 0,
                    'unit' => $unit,
                    'price' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('shelf_life_guides')->updateOrInsert(
                ['raw_material_id' => $materialId],
                [
                    'category_name' => $categoryName,
                    'room_max_hours' => $roomHours,
                    'chiller_max_days' => $chillerDays,
                    'freezer_quality_days' => $freezerDays,
                    'room_label' => $roomLabel,
                    'chiller_label' => $chillerLabel,
                    'freezer_label' => $freezerLabel,
                    'needs_reheating' => $needsReheating,
                    'storage_note' => $storageNote,
                    'sort_order' => $index + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('storage_batches');
        Schema::dropIfExists('shelf_life_guides');
    }
};
