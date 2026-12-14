<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('surat_jalan_items')) {
            Schema::table('surat_jalan_items', function (Blueprint $table) {
                if (!Schema::hasColumn('surat_jalan_items', 'qty_kembali_gudang')) {
                    $table->decimal('qty_kembali_gudang', 15, 2)
                        ->default(0)
                        ->after('qty_kembali');
                }
                if (!Schema::hasColumn('surat_jalan_items', 'qty_rusak')) {
                    $table->decimal('qty_rusak', 15, 2)
                        ->default(0)
                        ->after('qty_kembali_gudang');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('surat_jalan_items')) {
            Schema::table('surat_jalan_items', function (Blueprint $table) {
                if (Schema::hasColumn('surat_jalan_items', 'qty_rusak')) {
                    $table->dropColumn('qty_rusak');
                }
                if (Schema::hasColumn('surat_jalan_items', 'qty_kembali_gudang')) {
                    $table->dropColumn('qty_kembali_gudang');
                }
            });
        }
    }
};
