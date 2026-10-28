<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('raw_materials', function (Blueprint $table) {
            $table->unsignedInteger('max_stock')->nullable();
            $table->boolean('is_active')->default(true);
        });

        DB::table('raw_materials')
            ->whereIn('code', ['KTL-001', 'KTL-002', 'KTL-003'])
            ->update(['max_stock' => 5]);

        DB::table('raw_materials')
            ->where('code', 'KTL-004')
            ->update(['is_active' => false]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('raw_materials', function (Blueprint $table) {
            $table->dropColumn(['max_stock', 'is_active']);
        });
    }
};
