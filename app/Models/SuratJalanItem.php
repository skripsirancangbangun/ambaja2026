<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SuratJalanItem extends Model
{
    public const PERLAKUAN_KEMBALI_GUDANG = 'KEMBALI_GUDANG';
    public const PERLAKUAN_BARANG_RUSAK = 'BARANG_RUSAK';
    public const PERLAKUAN_CAMPURAN = 'CAMPURAN';

    protected $fillable = [
        'surat_jalan_id',
        'barang_id',
        'qty_dikirim',
        'qty_diterima',
        'qty_kembali',
        'qty_kembali_gudang',
        'qty_rusak',
        'perlakuan_kembali',
        'hpp_satuan',
        'total_hpp',
        'harga_satuan',
        'diskon',
        'catatan',
    ];

    protected $casts = [
        'qty_dikirim' => 'decimal:2',
        'qty_diterima' => 'decimal:2',
        'qty_kembali' => 'decimal:2',
        'qty_kembali_gudang' => 'decimal:2',
        'qty_rusak' => 'decimal:2',
        'hpp_satuan' => 'decimal:2',
        'total_hpp' => 'decimal:2',
        'harga_satuan' => 'decimal:2',
        'diskon' => 'decimal:2',
    ];

    public function suratJalan()
    {
        return $this->belongsTo(SuratJalan::class);
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class);
    }

    /**
     * Kuantitas yang dapat ditagihkan ke Invoice:
     * - Jika SJ masih Dalam Pengiriman: gunakan qty_dikirim
     * - Jika SJ sudah dikonfirmasi Sampai Tujuan / Terkirim Sebagian: gunakan qty_diterima
     */
    public function getBillableQty(): float
    {
        $status = $this->suratJalan?->status;
        if ($status === SuratJalan::STATUS_DALAM_PENGIRIMAN) {
            return (float) $this->qty_dikirim;
        }

        return (float) $this->qty_diterima;
    }
}
