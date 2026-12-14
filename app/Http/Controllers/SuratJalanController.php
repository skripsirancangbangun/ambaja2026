<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Customer;
use App\Models\Gudang;
use App\Models\Penjualan;
use App\Models\PenjualanItem;
use App\Models\StokGudang;
use App\Models\SuratJalan;
use App\Models\SuratJalanItem;
use App\Services\InventoryService;
use App\Services\SystemAccountingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SuratJalanController extends Controller
{
    public function index(Request $request)
    {
        $query = SuratJalan::with(['customer', 'gudang', 'penjualan', 'creator', 'activeInvoice']);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('nomor_surat_jalan', 'like', "%{$search}%")
                    ->orWhere('nama_supir', 'like', "%{$search}%")
                    ->orWhere('no_polisi', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('nama_customer', 'like', "%{$search}%");
                    })
                    ->orWhereHas('penjualan', function ($pq) use ($search) {
                        $pq->where('nomor_penjualan', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('tanggal_mulai')) {
            $query->whereDate('tanggal_kirim', '>=', $request->tanggal_mulai);
        }

        if ($request->filled('tanggal_selesai')) {
            $query->whereDate('tanggal_kirim', '<=', $request->tanggal_selesai);
        }

        $suratJalans = $query->latest('tanggal_kirim')->latest('id')->paginate(15)->withQueryString();

        return view('surat-jalan.index', compact('suratJalans'));
    }

    public function create(Request $request, SystemAccountingService $systemAccountingService)
    {
        $customers = Customer::where('is_active', true)
            ->orderBy('nama_customer')
            ->get(['id', 'kode_customer', 'nama_customer', 'telepon', 'kota', 'alamat', 'limit_piutang']);

        $gudangs = Gudang::where('is_active', true)
            ->orderBy('nama_gudang')
            ->get(['id', 'nama_gudang']);

        $barangs = Barang::with([
            'stokGudangs:id,barang_id,gudang_id,qty',
            'suppliers:id,nama_supplier',
            'satuan:id,nama_satuan',
            'kategori:id,nama_kategori',
        ])
            ->where('is_active', true)
            ->orderBy('nama_barang')
            ->get([
                'id',
                'kode_barang',
                'nama_barang',
                'kategori_barang_id',
                'satuan_id',
                'harga_jual',
                'harga_beli_default',
            ]);

        $penjualans = Penjualan::with([
            'customer:id,kode_customer,nama_customer,alamat,telepon',
            'gudang:id,nama_gudang',
            'items.barang.stokGudangs:id,barang_id,gudang_id,qty',
            'items.barang.satuan:id,nama_satuan',
        ])
            ->whereIn('status', ['Draft', 'Dikonfirmasi', 'Diproses'])
            ->whereHas('items', function ($q) {
                $q->whereRaw('qty > COALESCE(qty_terkirim, 0)')
                  ->whereRaw('qty > COALESCE(qty_terinvoice, 0)');
            })
            ->latest('tanggal_penjualan')
            ->get();

        $selectedPenjualan = null;
        if ($request->filled('penjualan_id')) {
            $selectedPenjualan = Penjualan::with(['customer', 'gudang', 'items.barang.stokGudangs', 'items.barang.satuan'])
                ->find($request->penjualan_id);
            if ($selectedPenjualan && !$penjualans->contains('id', $selectedPenjualan->id)) {
                $penjualans->prepend($selectedPenjualan);
            }
        }

        $initialItems = [
            [
                'barang_id' => '',
                'qty_dikirim' => 1,
                'harga_satuan' => 0,
                'diskon' => 0,
                'catatan' => '',
            ],
        ];

        if ($selectedPenjualan && $selectedPenjualan->items->isNotEmpty()) {
            $remaining = $selectedPenjualan->items
                ->filter(fn ($it) => ((float) $it->qty - max((float) ($it->qty_terkirim ?? 0), (float) ($it->qty_terinvoice ?? 0))) > 0)
                ->map(function ($it) {
                    $sisa = (float) $it->qty - max((float) ($it->qty_terkirim ?? 0), (float) ($it->qty_terinvoice ?? 0));
                    return [
                        'barang_id' => (string) $it->barang_id,
                        'qty_dikirim' => $sisa,
                        'harga_satuan' => (float) $it->harga_satuan,
                        'diskon' => (float) ($it->diskon ?? 0),
                        'catatan' => $it->catatan ?? '',
                    ];
                })
                ->values()
                ->toArray();

            if (!empty($remaining)) {
                $initialItems = $remaining;
            }
        }

        $nomorSuratJalan = $systemAccountingService->generateDocumentNumber('SJ');

        return view('surat-jalan.create', compact(
            'customers',
            'gudangs',
            'barangs',
            'penjualans',
            'selectedPenjualan',
            'initialItems',
            'nomorSuratJalan'
        ));
    }

    public function store(
        Request $request,
        InventoryService $inventoryService,
        SystemAccountingService $systemAccountingService
    ) {
        $validated = $request->validate([
            'nomor_surat_jalan' => 'required|string|unique:surat_jalans,nomor_surat_jalan',
            'penjualan_id' => 'nullable|exists:penjualans,id',
            'customer_id' => 'required|exists:customers,id',
            'gudang_id' => 'required|exists:gudangs,id',
            'tanggal_kirim' => 'required|date',
            'alamat_tujuan' => 'nullable|string|max:1000',
            'nama_supir' => 'nullable|string|max:150',
            'no_polisi' => 'nullable|string|max:50',
            'telepon_supir' => 'nullable|string|max:50',
            'catatan' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.barang_id' => 'required|exists:barangs,id',
            'items.*.qty_dikirim' => 'required|numeric|min:0.01',
            'items.*.harga_satuan' => 'nullable|numeric|min:0',
            'items.*.diskon' => 'nullable|numeric|min:0',
            'items.*.catatan' => 'nullable|string|max:500',
        ]);

        if ($systemAccountingService->isPeriodLocked($validated['tanggal_kirim'])) {
            return back()->withInput()->with('error', 'Periode accounting untuk tanggal kirim tersebut sudah DITUTUP (Cut-Off).');
        }

        $so = null;
        if (!empty($validated['penjualan_id'])) {
            $so = Penjualan::with('items')->find($validated['penjualan_id']);
            if (!$so || in_array($so->status, ['Selesai', 'Dibatalkan'], true)) {
                return back()->withInput()->with('error', 'Sales Order yang dipilih sudah Selesai atau Dibatalkan.');
            }
            if ((int) $so->customer_id !== (int) $validated['customer_id']) {
                return back()->withInput()->with('error', 'Customer tidak sesuai dengan Sales Order yang dipilih.');
            }
            if ($so->gudang_id && (int) $so->gudang_id !== (int) $validated['gudang_id']) {
                return back()->withInput()->with('error', 'Gudang asal tidak sesuai dengan Sales Order yang dipilih.');
            }
        }

        DB::beginTransaction();
        try {
            if ($so) {
                $so = Penjualan::with('items')->lockForUpdate()->findOrFail($validated['penjualan_id']);
            }

            $nomorSj = $validated['nomor_surat_jalan'];
            if (SuratJalan::where('nomor_surat_jalan', $nomorSj)->exists()) {
                $nomorSj = $systemAccountingService->generateDocumentNumber('SJ', $validated['tanggal_kirim']);
            }

            $customer = Customer::findOrFail($validated['customer_id']);
            $alamatTujuan = trim((string) ($validated['alamat_tujuan'] ?? ''));
            if ($alamatTujuan === '') {
                $alamatTujuan = trim((string) ($customer->alamat ?? '')) . ($customer->kota ? ', ' . $customer->kota : '');
            }

            $suratJalan = SuratJalan::create([
                'nomor_surat_jalan' => $nomorSj,
                'penjualan_id' => $validated['penjualan_id'] ?? null,
                'customer_id' => $validated['customer_id'],
                'gudang_id' => $validated['gudang_id'],
                'tanggal_kirim' => $validated['tanggal_kirim'],
                'alamat_tujuan' => $alamatTujuan !== '' ? $alamatTujuan : null,
                'nama_supir' => $validated['nama_supir'] ?? null,
                'no_polisi' => $validated['no_polisi'] ?? null,
                'telepon_supir' => $validated['telepon_supir'] ?? null,
                'status' => SuratJalan::STATUS_DALAM_PENGIRIMAN,
                'catatan' => $validated['catatan'] ?? null,
                'created_by' => auth()->id(),
            ]);

            foreach ($validated['items'] as $item) {
                $barangId = (int) $item['barang_id'];
                $qty = round((float) $item['qty_dikirim'], 2);

                $stokSebelum = StokGudang::query()
                    ->where('barang_id', $barangId)
                    ->where('gudang_id', $validated['gudang_id'])
                    ->lockForUpdate()
                    ->first();

                $barang = Barang::findOrFail($barangId);
                $stokTersedia = $stokSebelum ? (float) $stokSebelum->qty : 0.0;

                if (!$stokSebelum || $stokTersedia <= 0 || $stokTersedia < $qty) {
                    throw new \RuntimeException(
                        "Stok barang '{$barang->kode_barang} - {$barang->nama_barang}' tidak mencukupi di gudang asal. (Tersedia: "
                        . number_format($stokTersedia, 2, ',', '.')
                        . ", Dikirim: " . number_format($qty, 2, ',', '.') . ")"
                    );
                }

                if ($so) {
                    $soItems = $so->items->where('barang_id', $barangId);
                    if ($soItems->isEmpty()) {
                        throw new \RuntimeException("Barang '{$barang->nama_barang}' tidak ada dalam Sales Order #{$so->nomor_penjualan}.");
                    }
                    $sisaSoTotal = round((float) $soItems->sum(function ($it) {
                        $sudahTerproses = max((float) ($it->qty_terkirim ?? 0), (float) ($it->qty_terinvoice ?? 0));
                        return max(0.0, (float) $it->qty - $sudahTerproses);
                    }), 2);
                    if ($qty > $sisaSoTotal + 0.001) {
                        throw new \RuntimeException("Qty kirim '{$barang->nama_barang}' ({$qty}) melebihi sisa SO ({$sisaSoTotal}).");
                    }
                }

                $hppSatuan = (float) ($stokSebelum->harga_rata_rata ?? 0);
                if (abs($qty - $stokTersedia) < 0.001) {
                    $totalHpp = round((float) $stokSebelum->nilai_persediaan, 2);
                } else {
                    $totalHpp = round($qty * $hppSatuan, 2);
                }

                $hargaSatuan = isset($item['harga_satuan']) && (float) $item['harga_satuan'] > 0
                    ? (float) $item['harga_satuan']
                    : (float) ($barang->harga_jual ?? 0);

                $inventoryService->stokKeluar(
                    $barangId,
                    (int) $validated['gudang_id'],
                    $qty,
                    'SURAT_JALAN',
                    (int) $suratJalan->id,
                    'Pengiriman Surat Jalan ' . $suratJalan->nomor_surat_jalan,
                    'KELUAR',
                    $validated['tanggal_kirim']
                );

                SuratJalanItem::create([
                    'surat_jalan_id' => $suratJalan->id,
                    'barang_id' => $barangId,
                    'qty_dikirim' => $qty,
                    'qty_diterima' => 0,
                    'qty_kembali' => 0,
                    'hpp_satuan' => $hppSatuan,
                    'total_hpp' => $totalHpp,
                    'harga_satuan' => $hargaSatuan,
                    'diskon' => (float) ($item['diskon'] ?? 0),
                    'catatan' => $item['catatan'] ?? null,
                ]);

                if ($so) {
                    $remToAlloc = $qty;
                    foreach ($so->items->where('barang_id', $barangId) as $soItemRow) {
                        if ($remToAlloc <= 0.0001) {
                            break;
                        }
                        $sudahTerproses = max((float) ($soItemRow->qty_terkirim ?? 0), (float) ($soItemRow->qty_terinvoice ?? 0));
                        $room = round(max(0.0, (float) $soItemRow->qty - $sudahTerproses), 2);
                        $alloc = min($remToAlloc, $room);
                        if ($alloc > 0) {
                            $soItemRow->increment('qty_terkirim', $alloc);
                            $soItemRow->qty_terkirim = round((float) ($soItemRow->qty_terkirim ?? 0) + $alloc, 2);
                            $remToAlloc = round($remToAlloc - $alloc, 2);
                        }
                    }
                }
            }

            if ($so && in_array($so->status, ['Draft', 'Dikonfirmasi'], true)) {
                $so->update(['status' => 'Diproses']);
            }

            $systemAccountingService->autoJournalSuratJalan($suratJalan);

            DB::commit();

            return redirect()
                ->route('surat-jalan.show', $suratJalan)
                ->with('success', "Surat Jalan #{$suratJalan->nomor_surat_jalan} berhasil dibuat. Stok gudang berkurang dan dicatat ke akun Barang dalam Perjalanan.");
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);

            return back()->withInput()->with('error', 'Gagal membuat Surat Jalan: ' . $e->getMessage());
        }
    }

    public function show(SuratJalan $suratJalan)
    {
        $suratJalan->load([
            'customer',
            'gudang',
            'penjualan',
            'items.barang.satuan',
            'creator',
            'confirmer',
            'activeInvoice',
        ]);

        return view('surat-jalan.show', compact('suratJalan'));
    }

    public function konfirmasi(
        Request $request,
        SuratJalan $suratJalan,
        InventoryService $inventoryService,
        SystemAccountingService $systemAccountingService
    ) {
        if ($suratJalan->status !== SuratJalan::STATUS_DALAM_PENGIRIMAN) {
            return back()->with('error', 'Hanya Surat Jalan berstatus Dalam Pengiriman yang dapat dikonfirmasi.');
        }

        $validated = $request->validate([
            'hasil_konfirmasi' => 'required|in:TERKIRIM_SEMUA,TERKIRIM_SEBAGIAN,DIKEMBALIKAN',
            'tanggal_diterima' => 'required|date',
            'nama_penerima' => 'required|string|max:150',
            'catatan_konfirmasi' => 'nullable|string|max:1000',
            'items' => 'nullable|array',
            'items.*.id' => 'nullable|exists:surat_jalan_items,id',
            'items.*.qty_diterima' => 'nullable|numeric|min:0',
            'items.*.qty_kembali_gudang' => 'nullable|numeric|min:0',
            'items.*.qty_rusak' => 'nullable|numeric|min:0',
            'items.*.qty_kembali' => 'nullable|numeric|min:0',
            'items.*.perlakuan_kembali' => 'nullable|in:KEMBALI_GUDANG,BARANG_RUSAK',
        ]);

        $hasil = $validated['hasil_konfirmasi'];
        $hasActiveInvoice = $suratJalan->activeInvoice()->exists();

        if ($hasActiveInvoice && $hasil !== 'TERKIRIM_SEMUA') {
            return back()->with('error', 'Surat Jalan ini sudah memiliki Invoice aktif. Untuk pengembalian/barang rusak setelah invoice terbit, silakan gunakan menu Retur Penjualan agar sinkron dengan piutang/kas.');
        }

        if ($systemAccountingService->isPeriodLocked($validated['tanggal_diterima'])) {
            return back()->with('error', 'Periode accounting untuk tanggal penerimaan tersebut sudah DITUTUP (Cut-Off).');
        }

        DB::beginTransaction();
        try {
            $sj = SuratJalan::with(['items.barang', 'penjualan.items'])
                ->lockForUpdate()
                ->findOrFail($suratJalan->id);

            if ($sj->status !== SuratJalan::STATUS_DALAM_PENGIRIMAN) {
                throw new \RuntimeException('Status Surat Jalan sudah berubah oleh proses lain.');
            }

            $inputItemsById = collect($validated['items'] ?? [])->keyBy('id');

            $totalDiterimaAll = 0.0;
            $totalKembaliAll = 0.0;

            foreach ($sj->items as $sjItem) {
                $qtyDikirim = round((float) $sjItem->qty_dikirim, 2);
                $rowInput = $inputItemsById->get($sjItem->id);
                $namaBarang = $sjItem->barang?->nama_barang ?? ('Barang #' . $sjItem->barang_id);

                if ($hasil === 'TERKIRIM_SEMUA') {
                    $qtyDiterima = $qtyDikirim;
                    $qtyKembaliGudang = 0.0;
                    $qtyRusak = 0.0;
                    $qtyKembali = 0.0;
                    $perlakuan = null;
                } elseif ($hasil === 'DIKEMBALIKAN') {
                    $qtyDiterima = 0.0;
                    if (is_array($rowInput) && (array_key_exists('qty_kembali_gudang', $rowInput) || array_key_exists('qty_rusak', $rowInput))) {
                        $qtyKembaliGudang = round((float) ($rowInput['qty_kembali_gudang'] ?? 0), 2);
                        $qtyRusak = round((float) ($rowInput['qty_rusak'] ?? 0), 2);
                    } else {
                        $perlLegacy = $rowInput['perlakuan_kembali'] ?? null;
                        if (!in_array($perlLegacy, [SuratJalanItem::PERLAKUAN_KEMBALI_GUDANG, SuratJalanItem::PERLAKUAN_BARANG_RUSAK], true)) {
                            throw new \RuntimeException("Pilih perlakuan barang kembali (Kembali ke Gudang atau Barang Rusak) untuk {$namaBarang}.");
                        }
                        $qtyKembaliGudang = $perlLegacy === SuratJalanItem::PERLAKUAN_KEMBALI_GUDANG ? $qtyDikirim : 0.0;
                        $qtyRusak = $perlLegacy === SuratJalanItem::PERLAKUAN_BARANG_RUSAK ? $qtyDikirim : 0.0;
                    }

                    if ($qtyKembaliGudang < 0 || $qtyRusak < 0) {
                        throw new \RuntimeException("Qty kembali/rusak untuk {$namaBarang} tidak boleh negatif.");
                    }
                    if (abs(($qtyKembaliGudang + $qtyRusak) - $qtyDikirim) > 0.001) {
                        throw new \RuntimeException("Untuk {$namaBarang}, jumlah Kembali ke Gudang + Barang Rusak harus sama dengan Qty Dikirim ({$qtyDikirim}).");
                    }

                    $qtyKembali = $qtyDikirim;
                    $perlakuan = ($qtyKembaliGudang > 0 && $qtyRusak > 0)
                        ? SuratJalanItem::PERLAKUAN_CAMPURAN
                        : ($qtyRusak > 0 ? SuratJalanItem::PERLAKUAN_BARANG_RUSAK : SuratJalanItem::PERLAKUAN_KEMBALI_GUDANG);
                } else {
                    if (is_array($rowInput) && (array_key_exists('qty_diterima', $rowInput) || array_key_exists('qty_kembali_gudang', $rowInput) || array_key_exists('qty_rusak', $rowInput))) {
                        $qtyDiterima = round((float) ($rowInput['qty_diterima'] ?? 0), 2);
                        $qtyKembaliGudang = round((float) ($rowInput['qty_kembali_gudang'] ?? 0), 2);
                        $qtyRusak = round((float) ($rowInput['qty_rusak'] ?? 0), 2);
                    } else {
                        $qtyKembaliLegacy = round((float) ($rowInput['qty_kembali'] ?? 0), 2);
                        $qtyDiterima = round(max(0.0, $qtyDikirim - $qtyKembaliLegacy), 2);
                        $perlLegacy = $rowInput['perlakuan_kembali'] ?? null;
                        $qtyKembaliGudang = ($qtyKembaliLegacy > 0 && $perlLegacy === SuratJalanItem::PERLAKUAN_KEMBALI_GUDANG) ? $qtyKembaliLegacy : 0.0;
                        $qtyRusak = ($qtyKembaliLegacy > 0 && $perlLegacy === SuratJalanItem::PERLAKUAN_BARANG_RUSAK) ? $qtyKembaliLegacy : 0.0;
                        if ($qtyKembaliLegacy > 0 && !in_array($perlLegacy, [SuratJalanItem::PERLAKUAN_KEMBALI_GUDANG, SuratJalanItem::PERLAKUAN_BARANG_RUSAK], true)) {
                            throw new \RuntimeException("Pilih perlakuan barang kembali untuk {$namaBarang}.");
                        }
                    }

                    if ($qtyDiterima < 0 || $qtyKembaliGudang < 0 || $qtyRusak < 0) {
                        throw new \RuntimeException("Qty diterima, kembali ke gudang, atau rusak untuk {$namaBarang} tidak boleh negatif.");
                    }

                    $totalInput = round($qtyDiterima + $qtyKembaliGudang + $qtyRusak, 2);
                    if (abs($totalInput - $qtyDikirim) > 0.001) {
                        throw new \RuntimeException("Untuk {$namaBarang}, Qty Diterima + Kembali ke Gudang + Barang Rusak ({$totalInput}) harus sama dengan Qty Dikirim ({$qtyDikirim}).");
                    }

                    $qtyKembali = round($qtyKembaliGudang + $qtyRusak, 2);
                    $perlakuan = null;
                    if ($qtyKembaliGudang > 0 && $qtyRusak > 0) {
                        $perlakuan = SuratJalanItem::PERLAKUAN_CAMPURAN;
                    } elseif ($qtyRusak > 0) {
                        $perlakuan = SuratJalanItem::PERLAKUAN_BARANG_RUSAK;
                    } elseif ($qtyKembaliGudang > 0) {
                        $perlakuan = SuratJalanItem::PERLAKUAN_KEMBALI_GUDANG;
                    }
                }

                $sjItem->update([
                    'qty_diterima' => $qtyDiterima,
                    'qty_kembali' => $qtyKembali,
                    'qty_kembali_gudang' => $qtyKembaliGudang,
                    'qty_rusak' => $qtyRusak,
                    'perlakuan_kembali' => $perlakuan,
                ]);

                $totalDiterimaAll += $qtyDiterima;
                $totalKembaliAll += $qtyKembali;

                if ($qtyKembali > 0) {
                    $hppSatuan = (float) $sjItem->hpp_satuan;
                    $nilaiKembaliGudang = $qtyKembaliGudang > 0
                        ? (abs($qtyKembaliGudang - $qtyDikirim) < 0.001
                            ? round((float) $sjItem->total_hpp, 2)
                            : round($qtyKembaliGudang * $hppSatuan, 2))
                        : 0.0;

                    if ($qtyRusak > 0) {
                        $nilaiRusak = abs($qtyKembali - $qtyDikirim) < 0.001
                            ? round((float) $sjItem->total_hpp - $nilaiKembaliGudang, 2)
                            : round($qtyRusak * $hppSatuan, 2);
                    } else {
                        $nilaiRusak = 0.0;
                    }

                    if ($qtyKembaliGudang > 0) {
                        $inventoryService->stokMasuk(
                            (int) $sjItem->barang_id,
                            (int) $sj->gudang_id,
                            $qtyKembaliGudang,
                            $hppSatuan,
                            'KEMBALI_SURAT_JALAN',
                            (int) $sj->id,
                            'Barang kembali ke gudang dari ' . $sj->nomor_surat_jalan,
                            'MASUK',
                            $validated['tanggal_diterima'],
                            $nilaiKembaliGudang
                        );
                    }

                    if ($qtyRusak > 0) {
                        $inventoryService->tambahPersediaanRusak(
                            (int) $sjItem->barang_id,
                            (int) $sj->gudang_id,
                            $qtyRusak,
                            $hppSatuan,
                            (int) $sj->id,
                            'Barang rusak pengiriman ' . $sj->nomor_surat_jalan,
                            $validated['tanggal_diterima'],
                            $nilaiRusak
                        );
                    }

                    if ($sj->penjualan_id && $sj->penjualan) {
                        $remToDec = $qtyKembali;
                        foreach ($sj->penjualan->items->where('barang_id', $sjItem->barang_id) as $soItemRow) {
                            if ($remToDec <= 0.0001) {
                                break;
                            }
                            $terkirimNow = (float) ($soItemRow->qty_terkirim ?? 0);
                            if ($terkirimNow > 0) {
                                $decrementQty = min($terkirimNow, $remToDec);
                                $soItemRow->decrement('qty_terkirim', $decrementQty);
                                $soItemRow->qty_terkirim = round($terkirimNow - $decrementQty, 2);
                                $remToDec = round($remToDec - $decrementQty, 2);
                            }
                        }
                    }
                }
            }

            if ($hasil === 'TERKIRIM_SEBAGIAN') {
                if ($totalKembaliAll <= 0) {
                    throw new \RuntimeException('Untuk konfirmasi Terkirim Sebagian, minimal harus ada 1 barang dengan jumlah kembali > 0.');
                }
                if ($totalDiterimaAll <= 0) {
                    throw new \RuntimeException('Jika seluruh barang kembali, pilih status Dikembalikan Semua.');
                }
            }

            $newStatus = match ($hasil) {
                'TERKIRIM_SEMUA' => SuratJalan::STATUS_SAMPAI_TUJUAN,
                'TERKIRIM_SEBAGIAN' => SuratJalan::STATUS_TERKIRIM_SEBAGIAN,
                'DIKEMBALIKAN' => SuratJalan::STATUS_DIKEMBALIKAN,
            };

            $sj->update([
                'status' => $newStatus,
                'tanggal_diterima' => $validated['tanggal_diterima'],
                'nama_penerima' => $validated['nama_penerima'],
                'catatan_konfirmasi' => $validated['catatan_konfirmasi'] ?? null,
                'confirmed_by' => auth()->id(),
            ]);

            if ($totalKembaliAll > 0) {
                $systemAccountingService->autoJournalKonfirmasiSuratJalan($sj->fresh(['customer', 'items.barang']));
            }

            DB::commit();

            $pesan = match ($hasil) {
                'TERKIRIM_SEMUA' => "Surat Jalan #{$sj->nomor_surat_jalan} dikonfirmasi Sampai Tujuan (terkirim semua).",
                'TERKIRIM_SEBAGIAN' => "Surat Jalan #{$sj->nomor_surat_jalan} dikonfirmasi Terkirim Sebagian. Barang kembali/rusak telah dicatat ke stok & jurnal otomatis.",
                'DIKEMBALIKAN' => "Surat Jalan #{$sj->nomor_surat_jalan} dikonfirmasi Dikembalikan. Seluruh barang kembali/rusak telah dicatat ke stok & jurnal otomatis.",
            };

            return redirect()->route('surat-jalan.show', $sj)->with('success', $pesan);
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);

            return back()->withInput()->with('error', 'Gagal mengonfirmasi Surat Jalan: ' . $e->getMessage());
        }
    }

    public function batal(
        Request $request,
        SuratJalan $suratJalan,
        InventoryService $inventoryService,
        SystemAccountingService $systemAccountingService
    ) {
        $request->validate([
            'alasan_pembatalan' => 'required|string|min:5|max:500',
        ]);

        if ($suratJalan->status !== SuratJalan::STATUS_DALAM_PENGIRIMAN) {
            return back()->with('error', 'Hanya Surat Jalan berstatus Dalam Pengiriman yang dapat dibatalkan.');
        }

        if ($suratJalan->activeInvoice()->exists()) {
            return back()->with('error', 'Surat Jalan tidak dapat dibatalkan karena sudah terhubung ke Invoice aktif.');
        }

        if ($systemAccountingService->isPeriodLocked($suratJalan->tanggal_kirim)) {
            return back()->with('error', 'Periode accounting Surat Jalan sudah ditutup (Cut-Off).');
        }

        DB::beginTransaction();
        try {
            $sj = SuratJalan::with(['items', 'penjualan.items'])->lockForUpdate()->findOrFail($suratJalan->id);

            foreach ($sj->items as $item) {
                $inventoryService->stokMasuk(
                    (int) $item->barang_id,
                    (int) $sj->gudang_id,
                    (float) $item->qty_dikirim,
                    (float) $item->hpp_satuan,
                    'KEMBALI_SURAT_JALAN',
                    (int) $sj->id,
                    'Pembatalan Surat Jalan ' . $sj->nomor_surat_jalan,
                    'MASUK',
                    now(),
                    (float) $item->total_hpp
                );

                if ($sj->penjualan_id && $sj->penjualan) {
                    $remToDec = (float) $item->qty_dikirim;
                    foreach ($sj->penjualan->items->where('barang_id', $item->barang_id) as $soItemRow) {
                        if ($remToDec <= 0.0001) {
                            break;
                        }
                        $terkirimNow = (float) ($soItemRow->qty_terkirim ?? 0);
                        if ($terkirimNow > 0) {
                            $dec = min($terkirimNow, $remToDec);
                            $soItemRow->decrement('qty_terkirim', $dec);
                            $soItemRow->qty_terkirim = round($terkirimNow - $dec, 2);
                            $remToDec = round($remToDec - $dec, 2);
                        }
                    }
                }
            }

            $systemAccountingService->reverseSuratJalanJournal($sj, $request->alasan_pembatalan);

            $sj->update([
                'status' => SuratJalan::STATUS_DIBATALKAN,
                'catatan_konfirmasi' => '[DIBATALKAN]: ' . $request->alasan_pembatalan,
                'confirmed_by' => auth()->id(),
            ]);

            DB::commit();

            return redirect()->route('surat-jalan.show', $sj)
                ->with('success', "Surat Jalan #{$sj->nomor_surat_jalan} berhasil dibatalkan dan stok dikembalikan ke gudang.");
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);

            return back()->with('error', 'Gagal membatalkan Surat Jalan: ' . $e->getMessage());
        }
    }

    public function pdf(SuratJalan $suratJalan)
    {
        $suratJalan->load(['customer', 'gudang', 'penjualan', 'items.barang.satuan', 'creator', 'confirmer']);
        $safeNumber = str_replace(['/', '\\'], '-', $suratJalan->nomor_surat_jalan);
        $pdf = Pdf::loadView('surat-jalan.pdf', compact('suratJalan'))->setPaper('a4');

        return $pdf->stream('Surat-Jalan-' . $safeNumber . '.pdf');
    }
}
