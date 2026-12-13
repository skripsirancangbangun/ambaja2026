<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SuratJalan extends Model
{
    public const STATUS_DALAM_PENGIRIMAN = 'Dalam Pengiriman';
    public const STATUS_SAMPAI_TUJUAN = 'Sampai Tujuan';
    public const STATUS_TERKIRIM_SEBAGIAN = 'Terkirim Sebagian';
    public const STATUS_DIKEMBALIKAN = 'Dikembalikan';
    public const STATUS_DIBATALKAN = 'Dibatalkan';

    protected $fillable = [
        'nomor_surat_jalan',
        'penjualan_id',
        'customer_id',
        'gudang_id',
        'tanggal_kirim',
        'alamat_tujuan',
        'nama_supir',
        'no_polisi',
        'telepon_supir',
        'status',
        'tanggal_diterima',
        'nama_penerima',
        'catatan',
        'catatan_konfirmasi',
        'created_by',
        'confirmed_by',
    ];

    protected $casts = [
        'tanggal_kirim' => 'date',
        'tanggal_diterima' => 'datetime',
    ];

    public function penjualan()
    {
        return $this->belongsTo(Penjualan::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function gudang()
    {
        return $this->belongsTo(Gudang::class);
    }

    public function items()
    {
        return $this->hasMany(SuratJalanItem::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function confirmer()
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function invoicePenjualans()
    {
        return $this->hasMany(InvoicePenjualan::class, 'surat_jalan_id');
    }

    public function activeInvoice()
    {
        return $this->hasOne(InvoicePenjualan::class, 'surat_jalan_id')
            ->where('status_invoice', '!=', 'DIBATALKAN');
    }

    public function canBeInvoiced(): bool
    {
        if (!in_array($this->status, [
            self::STATUS_DALAM_PENGIRIMAN,
            self::STATUS_SAMPAI_TUJUAN,
            self::STATUS_TERKIRIM_SEBAGIAN,
        ], true)) {
            return false;
        }

        if ($this->activeInvoice()->exists()) {
            return false;
        }

        return $this->items->contains(fn ($item) => $item->getBillableQty() > 0);
    }
}
