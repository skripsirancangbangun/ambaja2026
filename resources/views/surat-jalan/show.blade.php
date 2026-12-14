@extends('layouts.app')

@section('title', 'Detail Surat Jalan ' . $suratJalan->nomor_surat_jalan)

@section('content')

@php
    $hasActiveInvoice = $suratJalan->activeInvoice !== null;
    $badges = [
        'Dalam Pengiriman' => 'bg-blue-50 text-blue-700',
        'Sampai Tujuan' => 'bg-emerald-50 text-emerald-700',
        'Terkirim Sebagian' => 'bg-amber-50 text-amber-700',
        'Dikembalikan' => 'bg-rose-50 text-rose-700',
        'Dibatalkan' => 'bg-slate-100 text-slate-500',
    ];
    $oldItemsConf = old('items', []);
    $konfItemsData = $suratJalan->items->map(function ($it) use ($oldItemsConf) {
        $oldRow = collect($oldItemsConf)->firstWhere('id', (string) $it->id);
        $qtyDikirim = (float) $it->qty_dikirim;
        return [
            'id' => (string) $it->id,
            'nama_barang' => ($it->barang->kode_barang ?? '') . ' - ' . ($it->barang->nama_barang ?? '-'),
            'satuan' => $it->barang->satuan->nama_satuan ?? 'Unit',
            'qty_dikirim' => $qtyDikirim,
            'qty_diterima' => isset($oldRow['qty_diterima']) ? (float) $oldRow['qty_diterima'] : $qtyDikirim,
            'qty_kembali_gudang' => (float) ($oldRow['qty_kembali_gudang'] ?? 0),
            'qty_rusak' => (float) ($oldRow['qty_rusak'] ?? 0),
        ];
    })->values();
    $defaultHasilKonfirmasi = (string) old('hasil_konfirmasi', 'TERKIRIM_SEMUA');
@endphp

<div class="mx-auto max-w-5xl space-y-6" x-data="{ showBatalModal: false }">

    {{-- HEADER --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a href="{{ route('surat-jalan.index') }}" class="mb-2 inline-flex items-center gap-2 text-sm text-slate-500 hover:text-[#15235F]">
                <x-icon name="arrow-left" class="inline-block h-[1em] w-[1em] align-[-0.125em] mr-1" /> Kembali ke Daftar Surat Jalan
            </a>
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="text-xl font-semibold text-slate-800">
                    {{ $suratJalan->nomor_surat_jalan }}
                </h2>
                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $badges[$suratJalan->status] ?? 'bg-slate-100 text-slate-600' }}">
                    {{ $suratJalan->status }}
                </span>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('surat-jalan.pdf', $suratJalan) }}"
                target="_blank"
                class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
            >
                <x-icon name="printer" class="inline-block h-[1em] w-[1em] align-[-0.125em] mr-1" /> Cetak PDF
            </a>

            @if($suratJalan->canBeInvoiced())
                <a
                    href="{{ route('invoice-penjualan.create', ['surat_jalan_id' => $suratJalan->id]) }}"
                    class="rounded-xl bg-[#15235F] px-4 py-2 text-sm font-medium text-white transition hover:bg-[#101b4d]"
                >
                    Terbitkan Invoice
                </a>
            @endif

            @if($suratJalan->status === \App\Models\SuratJalan::STATUS_DALAM_PENGIRIMAN && !$hasActiveInvoice)
                <button
                    type="button"
                    @click="showBatalModal = true"
                    class="rounded-xl bg-rose-50 px-4 py-2 text-sm font-medium text-rose-600 transition hover:bg-rose-100"
                >
                    Batalkan SJ
                </button>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- INFO PENGIRIMAN --}}
    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-700">Informasi Armada & Pengiriman</h3>
            <dl class="mt-4 space-y-2.5 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">Tanggal Kirim</dt>
                    <dd class="font-medium text-slate-800">{{ $suratJalan->tanggal_kirim ? $suratJalan->tanggal_kirim->format('d/m/Y') : '-' }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">Gudang Asal</dt>
                    <dd class="font-medium text-slate-800">{{ $suratJalan->gudang->nama_gudang ?? '-' }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">Referensi Sales Order</dt>
                    <dd class="font-medium">
                        @if($suratJalan->penjualan)
                            <a href="{{ route('penjualan.show', $suratJalan->penjualan) }}" class="text-[#0F8B8D] hover:underline">{{ $suratJalan->penjualan->nomor_penjualan }}</a>
                        @else
                            <span class="text-slate-400">Tanpa SO</span>
                        @endif
                    </dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">Nama Supir</dt>
                    <dd class="font-medium text-slate-800">{{ $suratJalan->nama_supir ?: '-' }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">No. Polisi</dt>
                    <dd class="font-medium text-slate-800">{{ $suratJalan->no_polisi ?: '-' }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">Telepon Supir</dt>
                    <dd class="font-medium text-slate-800">{{ $suratJalan->telepon_supir ?: '-' }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">Dibuat Oleh</dt>
                    <dd class="font-medium text-slate-800">{{ $suratJalan->creator->name ?? '-' }}</dd>
                </div>
            </dl>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-700">Customer, Tujuan & Tagihan</h3>
            <dl class="mt-4 space-y-2.5 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">Customer</dt>
                    <dd class="text-right font-semibold text-slate-800">{{ $suratJalan->customer->nama_customer ?? '-' }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">Alamat Tujuan</dt>
                    <dd class="max-w-xs text-right text-slate-700">{{ $suratJalan->alamat_tujuan ?: '-' }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">Invoice Terkait</dt>
                    <dd>
                        @if($hasActiveInvoice)
                            <a href="{{ route('invoice-penjualan.show', $suratJalan->activeInvoice) }}" class="rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">
                                {{ $suratJalan->activeInvoice->nomor_invoice }} ({{ $suratJalan->activeInvoice->status_pembayaran }})
                            </a>
                        @else
                            <span class="text-xs text-slate-400">Belum Dibuatkan Invoice</span>
                        @endif
                    </dd>
                </div>
                @if($suratJalan->catatan)
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Catatan Kirim</dt>
                        <dd class="text-right text-slate-700">{{ $suratJalan->catatan }}</dd>
                    </div>
                @endif
                @if($suratJalan->tanggal_diterima || $suratJalan->catatan_konfirmasi)
                    <div class="border-t border-slate-100 pt-2.5">
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Tanggal Diterima</dt>
                            <dd class="font-medium text-slate-800">{{ $suratJalan->tanggal_diterima ? $suratJalan->tanggal_diterima->format('d/m/Y') : '-' }}</dd>
                        </div>
                        <div class="mt-1.5 flex justify-between gap-4">
                            <dt class="text-slate-500">Nama Penerima</dt>
                            <dd class="font-medium text-slate-800">{{ $suratJalan->nama_penerima ?: '-' }}</dd>
                        </div>
                        @if($suratJalan->catatan_konfirmasi)
                            <div class="mt-1.5 flex justify-between gap-4">
                                <dt class="text-slate-500">Catatan Konfirmasi</dt>
                                <dd class="text-right text-slate-700">{{ $suratJalan->catatan_konfirmasi }}</dd>
                            </div>
                        @endif
                    </div>
                @endif
            </dl>
        </div>
    </div>

    {{-- TABEL ITEM BARANG --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-4">
            <h3 class="text-sm font-semibold text-slate-700">Rincian Barang Surat Jalan</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-400">
                    <tr>
                        <th class="px-6 py-3 font-medium">Barang</th>
                        <th class="px-6 py-3 text-right font-medium">Qty Dikirim</th>
                        <th class="px-6 py-3 text-right font-medium">Qty Diterima</th>
                        <th class="px-6 py-3 text-right font-medium">Kembali ke Gudang</th>
                        <th class="px-6 py-3 text-right font-medium">Barang Rusak</th>
                        <th class="px-6 py-3 text-right font-medium">Nilai HPP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($suratJalan->items as $item)
                        @php
                            $qGudang = (float) ($item->qty_kembali_gudang ?? 0);
                            $qRusak = (float) ($item->qty_rusak ?? 0);
                            if ($qGudang <= 0 && $qRusak <= 0 && (float) $item->qty_kembali > 0) {
                                if ($item->perlakuan_kembali === \App\Models\SuratJalanItem::PERLAKUAN_BARANG_RUSAK) {
                                    $qRusak = (float) $item->qty_kembali;
                                } else {
                                    $qGudang = (float) $item->qty_kembali;
                                }
                            }
                        @endphp
                        <tr>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-slate-800">{{ $item->barang->nama_barang ?? '-' }}</div>
                                <div class="text-xs text-slate-400">{{ $item->barang->kode_barang ?? '' }}</div>
                            </td>
                            <td class="px-6 py-4 text-right font-semibold text-slate-800">
                                {{ number_format($item->qty_dikirim, 2, ',', '.') }} {{ $item->barang->satuan->nama_satuan ?? '' }}
                            </td>
                            <td class="px-6 py-4 text-right font-medium text-emerald-700">
                                {{ number_format($item->qty_diterima, 2, ',', '.') }}
                            </td>
                            <td class="px-6 py-4 text-right font-medium text-[#0F8B8D]">
                                {{ number_format($qGudang, 2, ',', '.') }}
                            </td>
                            <td class="px-6 py-4 text-right font-medium text-rose-600">
                                {{ number_format($qRusak, 2, ',', '.') }}
                            </td>
                            <td class="px-6 py-4 text-right text-slate-700">
                                Rp {{ number_format($item->total_hpp, 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- FORM KONFIRMASI PENGIRIMAN --}}
    @if($suratJalan->status === \App\Models\SuratJalan::STATUS_DALAM_PENGIRIMAN)
        <div
            class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
            x-data="konfirmasiPengirimanForm()"
        >
            <h3 class="text-base font-semibold text-[#15235F]">Konfirmasi Barang Sudah Terkirim</h3>
            <p class="mt-1 text-xs text-slate-500">
                Konfirmasi hasil pengiriman di lokasi customer. Jika ada barang kembali/rusak, perlakuan stok dan jurnal akan diproses otomatis.
            </p>

            @if($hasActiveInvoice)
                <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
                    Surat Jalan ini sudah memiliki Invoice aktif (<strong>{{ $suratJalan->activeInvoice->nomor_invoice }}</strong>). Anda hanya dapat mengonfirmasi <strong>Terkirim Semua</strong>. Jika terdapat pengembalian atau barang rusak setelah Invoice terbit, gunakan menu <strong>Retur Penjualan</strong>.
                </div>
            @endif

            <form action="{{ route('surat-jalan.konfirmasi', $suratJalan) }}" method="POST" class="mt-5 space-y-5" @submit="handleConfirmSubmit($event)">
                @csrf

                <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition" :class="hasil === 'TERKIRIM_SEMUA' ? 'border-[#32AAA6] bg-teal-50/40' : 'border-slate-200 bg-white'">
                        <input type="radio" name="hasil_konfirmasi" value="TERKIRIM_SEMUA" x-model="hasil" @change="onHasilChange()" class="mt-1 text-[#0F8B8D] focus:ring-[#32AAA6]">
                        <div>
                            <div class="text-sm font-semibold text-slate-800">Terkirim Semua</div>
                            <div class="mt-0.5 text-xs text-slate-500">Seluruh barang diterima baik oleh customer (Sampai Tujuan).</div>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 rounded-xl border p-4 transition" :class="[hasActiveInvoice ? 'cursor-not-allowed bg-slate-50 opacity-60' : 'cursor-pointer', hasil === 'TERKIRIM_SEBAGIAN' ? 'border-[#32AAA6] bg-teal-50/40' : 'border-slate-200 bg-white']">
                        <input type="radio" name="hasil_konfirmasi" value="TERKIRIM_SEBAGIAN" x-model="hasil" @change="onHasilChange()" :disabled="hasActiveInvoice" class="mt-1 text-[#0F8B8D] focus:ring-[#32AAA6]">
                        <div>
                            <div class="text-sm font-semibold text-slate-800">Terkirim Sebagian</div>
                            <div class="mt-0.5 text-xs text-slate-500">Isi jumlah barang diterima, kembali ke gudang, dan barang rusak.</div>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 rounded-xl border p-4 transition" :class="[hasActiveInvoice ? 'cursor-not-allowed bg-slate-50 opacity-60' : 'cursor-pointer', hasil === 'DIKEMBALIKAN' ? 'border-rose-400 bg-rose-50/40' : 'border-slate-200 bg-white']">
                        <input type="radio" name="hasil_konfirmasi" value="DIKEMBALIKAN" x-model="hasil" @change="onHasilChange()" :disabled="hasActiveInvoice" class="mt-1 text-rose-600 focus:ring-rose-500">
                        <div>
                            <div class="text-sm font-semibold text-slate-800">Dikembalikan Semua</div>
                            <div class="mt-0.5 text-xs text-slate-500">Seluruh barang dikembalikan ke gudang atau dicatat rusak.</div>
                        </div>
                    </label>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Tanggal Diterima <span class="text-rose-500">*</span></label>
                        <input type="date" name="tanggal_diterima" value="{{ old('tanggal_diterima', date('Y-m-d')) }}" required class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm focus:border-[#32AAA6] focus:bg-white focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Nama Penerima <span class="text-rose-500">*</span></label>
                        <input type="text" name="nama_penerima" value="{{ old('nama_penerima') }}" required placeholder="Nama penerima di lokasi..." class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm focus:border-[#32AAA6] focus:bg-white focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Catatan Konfirmasi</label>
                        <input type="text" name="catatan_konfirmasi" value="{{ old('catatan_konfirmasi') }}" placeholder="Keterangan tambahan..." class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm focus:border-[#32AAA6] focus:bg-white focus:outline-none">
                    </div>
                </div>

                {{-- DETAIL QTY DITERIMA, KEMBALI KE GUDANG & BARANG RUSAK --}}
                <div x-show="hasil === 'TERKIRIM_SEBAGIAN' || hasil === 'DIKEMBALIKAN'" x-cloak class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-700">Rincian Barang Diterima, Kembali ke Gudang &amp; Barang Rusak</h4>
                    <p class="mt-1 text-xs text-slate-500">
                        Pastikan jumlah <strong>Diterima + Kembali ke Gudang + Barang Rusak</strong> sama dengan <strong>Qty Dikirim</strong>.
                        <strong>Kembali ke Gudang:</strong> menambah stok gudang asal &rarr; Jurnal Debit Persediaan / Kredit Barang dalam Perjalanan.
                        <strong>Barang Rusak:</strong> menambah stok Persediaan Rusak &rarr; Jurnal Debit Barang Rusak / Kredit Barang dalam Perjalanan.
                    </p>

                    <div class="mt-3 overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-slate-200 text-xs uppercase text-slate-500">
                                <tr>
                                    <th class="px-3 py-2">Barang</th>
                                    <th class="px-3 py-2 text-right">Qty Dikirim</th>
                                    <th class="w-36 px-3 py-2 text-right">Barang Diterima</th>
                                    <th class="w-40 px-3 py-2 text-right">Kembali ke Gudang</th>
                                    <th class="w-36 px-3 py-2 text-right">Barang Rusak</th>
                                    <th class="w-32 px-3 py-2 text-center">Validasi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                <template x-for="(it, idx) in items" :key="it.id">
                                    <tr>
                                        <td class="px-3 py-2.5">
                                            <input type="hidden" :name="`items[${idx}][id]`" :value="it.id">
                                            <span class="font-medium text-slate-800" x-text="it.nama_barang"></span>
                                        </td>
                                        <td class="px-3 py-2.5 text-right font-semibold text-slate-700" x-text="formatQty(it.qty_dikirim) + ' ' + it.satuan"></td>
                                        <td class="px-3 py-2.5">
                                            <template x-if="hasil === 'TERKIRIM_SEBAGIAN'">
                                                <input
                                                    type="number"
                                                    step="0.01"
                                                    min="0"
                                                    :max="it.qty_dikirim"
                                                    :name="`items[${idx}][qty_diterima]`"
                                                    x-model.number="it.qty_diterima"
                                                    class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-right text-sm text-emerald-700 font-semibold focus:border-[#32AAA6] focus:outline-none"
                                                >
                                            </template>
                                            <template x-if="hasil === 'DIKEMBALIKAN'">
                                                <div>
                                                    <input type="hidden" :name="`items[${idx}][qty_diterima]`" value="0">
                                                    <div class="text-right font-semibold text-slate-400">0</div>
                                                </div>
                                            </template>
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <input
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                :max="it.qty_dikirim"
                                                :name="`items[${idx}][qty_kembali_gudang]`"
                                                x-model.number="it.qty_kembali_gudang"
                                                class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-right text-sm text-[#0F8B8D] font-semibold focus:border-[#32AAA6] focus:outline-none"
                                            >
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <input
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                :max="it.qty_dikirim"
                                                :name="`items[${idx}][qty_rusak]`"
                                                x-model.number="it.qty_rusak"
                                                class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-right text-sm text-rose-600 font-semibold focus:border-rose-400 focus:outline-none"
                                            >
                                        </td>
                                        <td class="px-3 py-2.5 text-center text-xs">
                                            <span
                                                class="inline-flex rounded-full px-2.5 py-1 font-semibold"
                                                :class="isRowValid(it) ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                                                x-text="isRowValid(it) ? 'Sesuai' : ('Total: ' + formatQty(getRowSum(it)))"
                                            ></span>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                            <tfoot x-show="items.length > 1" class="border-t-2 border-slate-300 bg-white text-xs font-bold text-slate-700">
                                <tr>
                                    <td class="px-3 py-2.5">Total (<span x-text="items.length"></span> produk)</td>
                                    <td class="px-3 py-2.5 text-right" x-text="formatQty(getTotalDikirim())"></td>
                                    <td class="px-3 py-2.5 text-right text-emerald-700" x-text="formatQty(getTotalDiterima())"></td>
                                    <td class="px-3 py-2.5 text-right text-[#0F8B8D]" x-text="formatQty(getTotalKembaliGudang())"></td>
                                    <td class="px-3 py-2.5 text-right text-rose-600" x-text="formatQty(getTotalRusak())"></td>
                                    <td class="px-3 py-2.5 text-center">-</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button
                        type="submit"
                        class="rounded-xl bg-[#0F8B8D] px-6 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-[#0c7476]"
                    >
                        Simpan Konfirmasi Pengiriman
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- MODAL BATAL --}}
    <div x-show="showBatalModal" x-cloak style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
        <div class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl" @click.away="showBatalModal = false">
            <div class="border-b border-slate-200 px-6 py-4">
                <h3 class="text-base font-semibold text-rose-700">Batalkan Surat Jalan</h3>
            </div>
            <form action="{{ route('surat-jalan.batal', $suratJalan) }}" method="POST" class="space-y-4 p-6">
                @csrf
                <p class="text-xs text-slate-600">
                    Pembatalan akan mengembalikan seluruh stok ke gudang asal dan membalik jurnal Barang dalam Perjalanan.
                </p>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600">Alasan Pembatalan <span class="text-rose-500">*</span></label>
                    <textarea name="alasan_pembatalan" rows="3" required minlength="5" placeholder="Minimal 5 karakter..." class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm focus:border-rose-400 focus:bg-white focus:outline-none"></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="showBatalModal = false" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-600">Tutup</button>
                    <button type="submit" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-medium text-white hover:bg-rose-700">Ya, Batalkan SJ</button>
                </div>
            </form>
        </div>
    </div>

</div>

@if($suratJalan->status === \App\Models\SuratJalan::STATUS_DALAM_PENGIRIMAN)
<script>
function konfirmasiPengirimanForm() {
    return {
        hasil: @json($defaultHasilKonfirmasi),
        items: @json($konfItemsData),
        hasActiveInvoice: {{ $hasActiveInvoice ? 'true' : 'false' }},

        formatQty(val) {
            const n = parseFloat(val || 0);
            return Number.isInteger(n) ? n.toLocaleString('id-ID') : n.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },

        onHasilChange() {
            if (this.hasil === 'DIKEMBALIKAN') {
                this.items.forEach(it => {
                    const kembaliSum = parseFloat(it.qty_kembali_gudang || 0) + parseFloat(it.qty_rusak || 0);
                    if (Math.abs(kembaliSum - parseFloat(it.qty_dikirim)) > 0.001) {
                        it.qty_kembali_gudang = parseFloat(it.qty_dikirim);
                        it.qty_rusak = 0;
                    }
                });
            }
        },

        getRowSum(it) {
            const diterima = this.hasil === 'DIKEMBALIKAN' ? 0 : parseFloat(it.qty_diterima || 0);
            const gudang = parseFloat(it.qty_kembali_gudang || 0);
            const rusak = parseFloat(it.qty_rusak || 0);
            return Math.round((diterima + gudang + rusak) * 100) / 100;
        },

        isRowValid(it) {
            return Math.abs(this.getRowSum(it) - parseFloat(it.qty_dikirim || 0)) <= 0.001;
        },

        getTotalDikirim() {
            return this.items.reduce((s, it) => s + parseFloat(it.qty_dikirim || 0), 0);
        },

        getTotalDiterima() {
            if (this.hasil === 'DIKEMBALIKAN') return 0;
            return this.items.reduce((s, it) => s + parseFloat(it.qty_diterima || 0), 0);
        },

        getTotalKembaliGudang() {
            return this.items.reduce((s, it) => s + parseFloat(it.qty_kembali_gudang || 0), 0);
        },

        getTotalRusak() {
            return this.items.reduce((s, it) => s + parseFloat(it.qty_rusak || 0), 0);
        },

        handleConfirmSubmit(event) {
            if (this.hasil === 'TERKIRIM_SEBAGIAN' || this.hasil === 'DIKEMBALIKAN') {
                let totalKembali = 0;
                let totalDiterima = 0;
                for (let i = 0; i < this.items.length; i++) {
                    const it = this.items[i];
                    if (!this.isRowValid(it)) {
                        alert(`Jumlah Barang Diterima + Kembali ke Gudang + Barang Rusak untuk "${it.nama_barang}" harus sama dengan Qty Dikirim (${it.qty_dikirim}).`);
                        event.preventDefault();
                        return;
                    }
                    totalKembali += parseFloat(it.qty_kembali_gudang || 0) + parseFloat(it.qty_rusak || 0);
                    if (this.hasil === 'TERKIRIM_SEBAGIAN') {
                        totalDiterima += parseFloat(it.qty_diterima || 0);
                    }
                }
                if (this.hasil === 'TERKIRIM_SEBAGIAN' && totalKembali <= 0) {
                    alert('Untuk status Terkirim Sebagian, minimal harus ada 1 barang dengan jumlah kembali ke gudang atau barang rusak > 0.');
                    event.preventDefault();
                    return;
                }
                if (this.hasil === 'TERKIRIM_SEBAGIAN' && totalDiterima <= 0) {
                    alert('Jika seluruh barang kembali/rusak, pilih status Dikembalikan Semua.');
                    event.preventDefault();
                    return;
                }
            }
            if (!confirm('Simpan konfirmasi pengiriman Surat Jalan ini?')) {
                event.preventDefault();
            }
        }
    };
}
</script>
@endif

@endsection
