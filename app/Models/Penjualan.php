<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Penjualan extends Model
{
    protected $fillable = [
        'nomor_penjualan',
        'customer_id',
        'gudang_id',
        'tanggal_penjualan',
        'tanggal_estimasi_kirim',
        'catatan',
        'subtotal',
        'diskon',
        'pajak_persen',
        'pajak',
        'total',
        'status',
        'created_by',
    ];

    protected $casts = [
        'tanggal_penjualan' => 'date',
        'tanggal_estimasi_kirim' => 'date',
        'subtotal' => 'decimal:2',
        'diskon' => 'decimal:2',
        'pajak_persen' => 'decimal:2',
        'pajak' => 'decimal:2',
        'total' => 'decimal:2',
    ];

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
        return $this->hasMany(PenjualanItem::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function invoicePenjualans()
    {
        return $this->hasMany(InvoicePenjualan::class);
    }

    public function suratJalans()
    {
        return $this->hasMany(SuratJalan::class);
    }

    /**
     * Evaluasi kecukupan stok untuk menerbitkan invoice dari Sales Order ini.
     *
     * @return array{
     *     can_create_invoice: bool,
     *     items: array<int, array<string, mixed>>,
     *     kekurangan: list<array<string, mixed>>,
     *     reason: ?string
     * }
     */
    public function evaluateStockAvailability(?int $gudangId = null): array
    {
        $this->loadMissing(['items.barang.stokGudangs', 'items.barang.satuan']);

        $targetGudangId = $gudangId ?: ($this->gudang_id ? (int) $this->gudang_id : null);
        $activeGudangIds = Gudang::where('is_active', true)->pluck('id')->map(fn ($id) => (int) $id)->all();

        $itemStatuses = [];
        $kekurangan = [];
        $hasRemaining = false;

        $groupedItems = $this->items->groupBy('barang_id');

        foreach ($groupedItems as $barangId => $rows) {
            $sisaQty = round((float) $rows->sum(fn ($item) => max(0.0, (float) $item->qty - (float) ($item->qty_terinvoice ?? 0))), 4);
            $barang = $rows->first()->barang;
            $stokGudangs = $barang ? $barang->stokGudangs : collect();

            if ($sisaQty > 0) {
                $hasRemaining = true;
            }

            if ($targetGudangId) {
                $stokRow = $stokGudangs->firstWhere('gudang_id', $targetGudangId);
                $stokTersedia = $stokRow ? (float) $stokRow->qty : 0.0;
            } else {
                $stokTersedia = (float) $stokGudangs
                    ->whereIn('gudang_id', $activeGudangIds)
                    ->max('qty');
            }

            $cukup = ($sisaQty <= 0) || ($stokTersedia > 0 && $stokTersedia >= $sisaQty);

            $itemStatuses[(int) $barangId] = [
                'barang_id' => (int) $barangId,
                'kode_barang' => $barang->kode_barang ?? '-',
                'nama_barang' => $barang->nama_barang ?? ('Barang #' . $barangId),
                'satuan' => $barang->satuan->nama_satuan ?? '',
                'sisa_qty' => $sisaQty,
                'stok_tersedia' => $stokTersedia,
                'cukup' => $cukup,
            ];

            if (!$cukup) {
                $kekurangan[] = $itemStatuses[(int) $barangId];
            }
        }

        $canCreate = $hasRemaining && empty($kekurangan);
        $reason = null;

        if (!$hasRemaining) {
            $reason = 'Seluruh item pada Sales Order ini sudah selesai di-invoice.';
        } elseif (!empty($kekurangan)) {
            $detailNames = collect($kekurangan)
                ->map(fn ($k) => "{$k['nama_barang']} (Stok: " . number_format($k['stok_tersedia'], 0, ',', '.') . ", Butuh: " . number_format($k['sisa_qty'], 0, ',', '.') . ")")
                ->implode('; ');
            $reason = "Stok barang belum mencukupi permintaan Sales Order: {$detailNames}.";
        } elseif (!$targetGudangId && !empty($activeGudangIds)) {
            // Pastikan ada minimal satu gudang aktif yang dapat memenuhi seluruh item SO sekaligus.
            $anySingleWarehouseSufficient = false;
            foreach ($activeGudangIds as $gid) {
                $allOkInThisGudang = true;
                foreach ($this->items as $item) {
                    $sisaQty = max(0.0, round((float) $item->qty - (float) ($item->qty_terinvoice ?? 0), 4));
                    if ($sisaQty <= 0) {
                        continue;
                    }
                    $stokRow = $item->barang?->stokGudangs->firstWhere('gudang_id', $gid);
                    $qtyInGudang = $stokRow ? (float) $stokRow->qty : 0.0;
                    if ($qtyInGudang <= 0 || $qtyInGudang < $sisaQty) {
                        $allOkInThisGudang = false;
                        break;
                    }
                }
                if ($allOkInThisGudang) {
                    $anySingleWarehouseSufficient = true;
                    break;
                }
            }

            if (!$anySingleWarehouseSufficient) {
                $canCreate = false;
                $reason = 'Belum ada satu gudang pun yang memiliki stok mencukupi untuk seluruh item permintaan Sales Order secara bersamaan.';
            }
        }

        return [
            'can_create_invoice' => $canCreate,
            'items' => $itemStatuses,
            'kekurangan' => $kekurangan,
            'reason' => $reason,
        ];
    }
}
