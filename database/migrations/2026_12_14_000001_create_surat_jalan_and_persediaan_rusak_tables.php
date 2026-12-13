<?php

use App\Models\Akun;
use App\Models\PengaturanAkun;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('surat_jalans')) {
            Schema::create('surat_jalans', function (Blueprint $table) {
                $table->id();
                $table->string('nomor_surat_jalan')->unique();
                $table->foreignId('penjualan_id')->nullable()->constrained('penjualans')->nullOnDelete();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->foreignId('gudang_id')->constrained('gudangs')->cascadeOnDelete();
                $table->date('tanggal_kirim');
                $table->text('alamat_tujuan')->nullable();
                $table->string('nama_supir')->nullable();
                $table->string('no_polisi', 50)->nullable();
                $table->string('telepon_supir', 50)->nullable();
                $table->string('status', 40)->default('Dalam Pengiriman');
                $table->timestamp('tanggal_diterima')->nullable();
                $table->string('nama_penerima')->nullable();
                $table->text('catatan')->nullable();
                $table->text('catatan_konfirmasi')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('surat_jalan_items')) {
            Schema::create('surat_jalan_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('surat_jalan_id')->constrained('surat_jalans')->cascadeOnDelete();
                $table->foreignId('barang_id')->constrained('barangs')->cascadeOnDelete();
                $table->decimal('qty_dikirim', 15, 2);
                $table->decimal('qty_diterima', 15, 2)->default(0);
                $table->decimal('qty_kembali', 15, 2)->default(0);
                $table->string('perlakuan_kembali', 30)->nullable();
                $table->decimal('hpp_satuan', 15, 2)->default(0);
                $table->decimal('total_hpp', 15, 2)->default(0);
                $table->decimal('harga_satuan', 15, 2)->default(0);
                $table->decimal('diskon', 15, 2)->default(0);
                $table->text('catatan')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('persediaan_rusaks')) {
            Schema::create('persediaan_rusaks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('barang_id')->constrained('barangs')->cascadeOnDelete();
                $table->foreignId('gudang_id')->nullable()->constrained('gudangs')->nullOnDelete();
                $table->decimal('qty', 15, 2)->default(0);
                $table->decimal('harga_rata_rata', 15, 2)->default(0);
                $table->decimal('nilai_persediaan', 15, 2)->default(0);
                $table->timestamps();

                $table->unique(['barang_id', 'gudang_id']);
            });
        }

        if (!Schema::hasTable('mutasi_persediaan_rusaks')) {
            Schema::create('mutasi_persediaan_rusaks', function (Blueprint $table) {
                $table->id();
                $table->timestamp('tanggal');
                $table->foreignId('barang_id')->constrained('barangs')->cascadeOnDelete();
                $table->foreignId('gudang_id')->nullable()->constrained('gudangs')->nullOnDelete();
                $table->foreignId('surat_jalan_id')->nullable()->constrained('surat_jalans')->nullOnDelete();
                $table->decimal('qty_masuk', 15, 2)->default(0);
                $table->decimal('qty_keluar', 15, 2)->default(0);
                $table->decimal('harga_satuan', 15, 2)->default(0);
                $table->decimal('nilai', 15, 2)->default(0);
                $table->decimal('saldo_qty', 15, 2)->default(0);
                $table->decimal('saldo_nilai', 15, 2)->default(0);
                $table->text('keterangan')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('invoice_penjualans') && !Schema::hasColumn('invoice_penjualans', 'surat_jalan_id')) {
            Schema::table('invoice_penjualans', function (Blueprint $table) {
                $table->foreignId('surat_jalan_id')
                    ->nullable()
                    ->after('penjualan_id')
                    ->constrained('surat_jalans')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('penjualan_items') && !Schema::hasColumn('penjualan_items', 'qty_terkirim')) {
            Schema::table('penjualan_items', function (Blueprint $table) {
                $table->decimal('qty_terkirim', 15, 2)
                    ->default(0)
                    ->after('qty_terinvoice');
            });
        }

        // Seed COA & PengaturanAkun untuk Barang dalam Perjalanan & Barang Rusak
        $akunPerjalanan = Akun::firstOrCreate(
            ['kode_akun' => '1131'],
            [
                'nama_akun' => 'Barang dalam Perjalanan',
                'kategori_akun' => 'Aset',
                'sub_kategori' => 'Aset Lancar',
                'saldo_normal' => 'DEBIT',
                'saldo_awal' => 0,
                'is_active' => true,
            ]
        );

        $akunRusak = Akun::firstOrCreate(
            ['kode_akun' => '1132'],
            [
                'nama_akun' => 'Barang Rusak',
                'kategori_akun' => 'Aset',
                'sub_kategori' => 'Aset Lancar',
                'saldo_normal' => 'DEBIT',
                'saldo_awal' => 0,
                'is_active' => true,
            ]
        );

        PengaturanAkun::firstOrCreate(
            ['kunci_pengaturan' => 'AKUN_BARANG_DALAM_PERJALANAN'],
            [
                'nama_pengaturan' => 'Barang dalam Perjalanan',
                'akun_id' => $akunPerjalanan->id,
                'keterangan' => 'Akun persediaan barang yang sedang dalam perjalanan pengiriman (Surat Jalan)',
            ]
        );

        PengaturanAkun::firstOrCreate(
            ['kunci_pengaturan' => 'AKUN_BARANG_RUSAK'],
            [
                'nama_pengaturan' => 'Barang Rusak',
                'akun_id' => $akunRusak->id,
                'keterangan' => 'Akun persediaan barang rusak dari pengiriman / pengembalian',
            ]
        );
    }

    public function down(): void
    {
        if (Schema::hasTable('penjualan_items') && Schema::hasColumn('penjualan_items', 'qty_terkirim')) {
            Schema::table('penjualan_items', function (Blueprint $table) {
                $table->dropColumn('qty_terkirim');
            });
        }

        if (Schema::hasTable('invoice_penjualans') && Schema::hasColumn('invoice_penjualans', 'surat_jalan_id')) {
            Schema::table('invoice_penjualans', function (Blueprint $table) {
                $table->dropConstrainedForeignId('surat_jalan_id');
            });
        }

        Schema::dropIfExists('mutasi_persediaan_rusaks');
        Schema::dropIfExists('persediaan_rusaks');
        Schema::dropIfExists('surat_jalan_items');
        Schema::dropIfExists('surat_jalans');
    }
};
