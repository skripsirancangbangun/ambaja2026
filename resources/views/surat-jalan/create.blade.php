@extends('layouts.app')

@section('title', 'Buat Surat Jalan')

@section('content')

@php
    $customersArray = $customers->map(fn ($c) => [
        'id' => (string) $c->id,
        'kode_customer' => $c->kode_customer,
        'nama_customer' => $c->nama_customer,
        'telepon' => $c->telepon ?? '',
        'kota' => $c->kota ?? '',
        'alamat' => trim(($c->alamat ?? '') . ($c->kota ? ', ' . $c->kota : ''), ', '),
    ])->values();

    $customersMap = $customersArray->keyBy('id');

    $barangsArray = $barangs->map(function ($b) {
        $stokPerGudang = [];
        foreach ($b->stokGudangs as $sg) {
            $stokPerGudang[(string) $sg->gudang_id] = (float) $sg->qty;
        }
        return [
            'id' => (string) $b->id,
            'kode_barang' => $b->kode_barang,
            'nama_barang' => $b->nama_barang,
            'kategori' => $b->kategori->nama_kategori ?? '-',
            'satuan' => $b->satuan->nama_satuan ?? 'Unit',
            'harga_jual' => (float) ($b->harga_jual ?? 0),
            'stok_per_gudang' => $stokPerGudang,
        ];
    })->values();

    $barangsMap = $barangsArray->keyBy('id');

    $penjualansArray = $penjualans->map(function ($so) {
        return [
            'id' => (string) $so->id,
            'nomor_penjualan' => $so->nomor_penjualan,
            'tanggal_penjualan' => $so->tanggal_penjualan ? $so->tanggal_penjualan->format('d/m/Y') : '-',
            'customer_id' => (string) $so->customer_id,
            'customer_nama' => $so->customer->nama_customer ?? '-',
            'customer_alamat' => $so->customer->alamat ?? '',
            'gudang_id' => (string) ($so->gudang_id ?? ''),
            'gudang_nama' => $so->gudang->nama_gudang ?? '-',
            'items' => $so->items->filter(fn ($it) => ((float) $it->qty - max((float) ($it->qty_terkirim ?? 0), (float) ($it->qty_terinvoice ?? 0))) > 0)->map(function ($it) {
                $sisa = (float) $it->qty - max((float) ($it->qty_terkirim ?? 0), (float) ($it->qty_terinvoice ?? 0));
                return [
                    'barang_id' => (string) $it->barang_id,
                    'qty_dikirim' => $sisa,
                    'harga_satuan' => (float) $it->harga_satuan,
                    'diskon' => (float) ($it->diskon ?? 0),
                    'catatan' => $it->catatan ?? '',
                ];
            })->values(),
        ];
    })->values();

    $penjualansMap = $penjualansArray->keyBy('id');

    $gudangsMap = $gudangs->mapWithKeys(fn ($g) => [
        (string) $g->id => ['id' => (string) $g->id, 'nama_gudang' => $g->nama_gudang],
    ]);

    $defaultCustomerId = (string) old('customer_id', $selectedPenjualan->customer_id ?? '');
    $defaultGudangId = (string) old('gudang_id', $selectedPenjualan->gudang_id ?? ($gudangs->first()->id ?? ''));
    $defaultPenjualanId = (string) old('penjualan_id', $selectedPenjualan->id ?? '');
    $defaultAlamat = (string) old('alamat_tujuan', $selectedPenjualan->customer->alamat ?? '');
    $itemsData = old('items', $initialItems);
@endphp

<div class="mx-auto max-w-6xl space-y-6" x-data="suratJalanForm()">

    <div>
        <a href="{{ route('surat-jalan.index') }}" class="mb-3 inline-flex items-center gap-2 text-sm text-slate-500 hover:text-[#15235F]">
            <x-icon name="arrow-left" class="inline-block h-[1em] w-[1em] align-[-0.125em] mr-1" /> Kembali ke Daftar Surat Jalan
        </a>
        <h2 class="text-xl font-semibold text-slate-800">Buat Surat Jalan Pengiriman</h2>
        <p class="mt-1 text-sm text-slate-500">
            Pengiriman barang melalui armada perusahaan. Stok gudang asal langsung dikurangi saat Surat Jalan terbit dan dicatat sebagai Barang dalam Perjalanan.
        </p>
    </div>

    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
            <p class="font-semibold">Terjadi kesalahan pada input data:</p>
            <ul class="mt-2 list-inside list-disc space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
            {{ session('error') }}
        </div>
    @endif

    <form action="{{ route('surat-jalan.store') }}" method="POST" class="space-y-6" @submit="handleSubmit($event)">
        @csrf

        {{-- INFORMASI PENGIRIMAN --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-700">Informasi Surat Jalan & Tujuan</h3>

            <div class="mt-4 grid grid-cols-1 gap-5 md:grid-cols-3">
                {{-- Nomor SJ --}}
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Nomor Surat Jalan</label>
                    <input
                        type="text"
                        name="nomor_surat_jalan"
                        value="{{ old('nomor_surat_jalan', $nomorSuratJalan) }}"
                        readonly
                        class="mt-2 w-full cursor-not-allowed rounded-xl border border-slate-200 bg-slate-100 px-4 py-2.5 text-sm font-semibold text-[#15235F] focus:outline-none"
                    >
                </div>

                {{-- Referensi SO (Opsional) --}}
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Sumber Pengiriman (SO Opsional)</label>
                    <input type="hidden" name="penjualan_id" x-model="penjualanId">
                    <div class="mt-2">
                        <template x-if="penjualanId && penjualansData[penjualanId]">
                            <div class="flex items-center justify-between gap-2 rounded-xl border border-[#32AAA6] bg-teal-50/40 px-3.5 py-2">
                                <div class="min-w-0">
                                    <div class="truncate text-xs font-semibold text-[#15235F]" x-text="penjualansData[penjualanId].nomor_penjualan"></div>
                                    <div class="truncate text-[11px] text-slate-500" x-text="penjualansData[penjualanId].customer_nama"></div>
                                </div>
                                <div class="flex shrink-0 items-center gap-1">
                                    <button type="button" @click="openSoModal()" class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-[11px] font-semibold text-[#15235F] hover:bg-slate-50">Ganti</button>
                                    <button type="button" @click="switchToDirect()" class="rounded-lg border border-rose-200 bg-white px-2 py-1 text-[11px] font-semibold text-rose-600 hover:bg-rose-50">Lepas</button>
                                </div>
                            </div>
                        </template>
                        <template x-if="!penjualanId">
                            <button
                                type="button"
                                @click="openSoModal()"
                                class="flex w-full items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-600 transition hover:border-[#32AAA6] hover:bg-teal-50/30 hover:text-[#15235F]"
                            >
                                <span>Tanpa SO / Pilih Sales Order...</span>
                                <svg class="h-4 w-4 text-[#0F8B8D]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </button>
                        </template>
                    </div>
                </div>

                {{-- Customer --}}
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">
                        Customer <span class="text-rose-500">*</span>
                    </label>
                    <input type="hidden" name="customer_id" x-model="customerId">
                    <div class="mt-2">
                        <template x-if="customerId && customersData[customerId]">
                            <div class="flex items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="rounded bg-teal-50 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-[#0F8B8D]" x-text="customersData[customerId].kode_customer"></span>
                                        <span class="truncate text-xs font-semibold text-slate-800" x-text="customersData[customerId].nama_customer"></span>
                                    </div>
                                    <div class="mt-0.5 truncate text-[11px] text-slate-500" x-text="customersData[customerId].telepon || '-'"></div>
                                </div>
                                <template x-if="!penjualanId">
                                    <button type="button" @click="openCustomerModal()" class="shrink-0 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-[#15235F] hover:border-[#32AAA6]">Ganti</button>
                                </template>
                                <template x-if="penjualanId">
                                    <span class="shrink-0 rounded bg-slate-200 px-2 py-0.5 text-[10px] font-medium text-slate-600">Dari SO</span>
                                </template>
                            </div>
                        </template>
                        <template x-if="!customerId">
                            <button
                                type="button"
                                @click="openCustomerModal()"
                                class="flex w-full items-center justify-between rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-2.5 text-sm text-slate-600 transition hover:border-[#32AAA6] hover:bg-teal-50/40"
                            >
                                <span>Pilih Customer...</span>
                                <svg class="h-4 w-4 text-[#0F8B8D]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </button>
                        </template>
                    </div>
                </div>

                {{-- Gudang Asal --}}
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">
                        Gudang Asal <span class="text-rose-500">*</span>
                    </label>
                    <select
                        name="gudang_id"
                        x-model="gudangId"
                        required
                        class="mt-2 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-700 focus:border-[#32AAA6] focus:bg-white focus:outline-none"
                    >
                        <option value="">-- Pilih Gudang --</option>
                        @foreach($gudangs as $g)
                            <option value="{{ $g->id }}">{{ $g->nama_gudang }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Tanggal Kirim --}}
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">
                        Tanggal Kirim <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="date"
                        name="tanggal_kirim"
                        value="{{ old('tanggal_kirim', date('Y-m-d')) }}"
                        required
                        class="mt-2 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-700 focus:border-[#32AAA6] focus:bg-white focus:outline-none"
                    >
                </div>

                {{-- Supir --}}
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Nama Supir / Pengirim</label>
                    <input
                        type="text"
                        name="nama_supir"
                        value="{{ old('nama_supir') }}"
                        placeholder="Nama pengemudi armada..."
                        class="mt-2 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-700 focus:border-[#32AAA6] focus:bg-white focus:outline-none"
                    >
                </div>

                {{-- No Polisi --}}
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">No. Polisi Kendaraan</label>
                    <input
                        type="text"
                        name="no_polisi"
                        value="{{ old('no_polisi') }}"
                        placeholder="Contoh: L 1234 AB"
                        class="mt-2 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-700 focus:border-[#32AAA6] focus:bg-white focus:outline-none"
                    >
                </div>

                {{-- Telepon Supir --}}
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Telepon Supir</label>
                    <input
                        type="text"
                        name="telepon_supir"
                        value="{{ old('telepon_supir') }}"
                        placeholder="08xxxxxxxxxx"
                        class="mt-2 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-700 focus:border-[#32AAA6] focus:bg-white focus:outline-none"
                    >
                </div>

                {{-- Catatan --}}
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Catatan Pengiriman</label>
                    <input
                        type="text"
                        name="catatan"
                        value="{{ old('catatan') }}"
                        placeholder="Instruksi kirim..."
                        class="mt-2 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-700 focus:border-[#32AAA6] focus:bg-white focus:outline-none"
                    >
                </div>
            </div>

            <div class="mt-4">
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Alamat Tujuan Pengiriman</label>
                <textarea
                    name="alamat_tujuan"
                    x-model="alamatTujuan"
                    rows="2"
                    placeholder="Otomatis terisi dari alamat customer (dapat disesuaikan jika dikirim ke lokasi proyek)..."
                    class="mt-2 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-700 focus:border-[#32AAA6] focus:bg-white focus:outline-none"
                ></textarea>
            </div>

            <div class="mt-4 rounded-xl border border-teal-200 bg-teal-50/50 px-4 py-3 text-xs text-slate-600">
                <strong class="text-[#15235F]">Alur Stok & Jurnal:</strong>
                Menyimpan Surat Jalan akan langsung mengurangi stok fisik gudang asal dan membuat jurnal <strong>Debit Barang dalam Perjalanan</strong> / <strong>Kredit Persediaan Barang Dagang</strong>. Saat Invoice diterbitkan dari Surat Jalan ini, HPP akan dikreditkan dari akun Barang dalam Perjalanan tanpa memotong stok dua kali.
            </div>
        </div>

        {{-- ITEMS --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-semibold text-slate-700">Daftar Barang Dikirim</h3>
                    <p class="mt-0.5 text-xs text-slate-400">Pastikan stok barang pada gudang asal mencukupi jumlah pengiriman.</p>
                </div>
                <button
                    type="button"
                    @click="addItem()"
                    class="rounded-xl border border-[#32AAA6] bg-teal-50/40 px-3.5 py-2 text-xs font-semibold text-[#15235F] transition hover:bg-teal-100"
                >
                    + Tambah Baris
                </button>
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-3 py-2.5 font-semibold">Barang</th>
                            <th class="w-32 px-3 py-2.5 font-semibold">Stok Gudang</th>
                            <th class="w-32 px-3 py-2.5 font-semibold">Qty Dikirim</th>
                            <th class="w-40 px-3 py-2.5 font-semibold">Harga Ref. (Rp)</th>
                            <th class="w-48 px-3 py-2.5 font-semibold">Catatan Item</th>
                            <th class="w-12 px-3 py-2.5 text-center font-semibold"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="(item, index) in items" :key="index">
                            <tr>
                                <td class="px-3 py-3">
                                    <input type="hidden" :name="`items[${index}][barang_id]`" x-model="item.barang_id">
                                    <input type="hidden" :name="`items[${index}][diskon]`" x-model="item.diskon">

                                    <template x-if="item.barang_id && barangsData[item.barang_id]">
                                        <div class="flex items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                                            <div class="min-w-0">
                                                <span class="rounded bg-teal-50 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-[#0F8B8D]" x-text="barangsData[item.barang_id].kode_barang"></span>
                                                <div class="mt-0.5 truncate text-xs font-semibold text-slate-800" x-text="barangsData[item.barang_id].nama_barang"></div>
                                            </div>
                                            <button type="button" @click="openBarangModal(index)" class="shrink-0 rounded-lg border border-slate-200 bg-white px-2 py-1 text-[11px] font-semibold text-[#15235F] hover:border-[#32AAA6]">Ganti</button>
                                        </div>
                                    </template>
                                    <template x-if="!item.barang_id">
                                        <button
                                            type="button"
                                            @click="openBarangModal(index)"
                                            class="flex w-full items-center justify-between rounded-xl border border-dashed border-slate-300 bg-slate-50 px-3 py-2 text-xs text-slate-600 hover:border-[#32AAA6] hover:bg-teal-50/40"
                                        >
                                            <span>Pilih Barang...</span>
                                            <svg class="h-4 w-4 text-[#0F8B8D]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                            </svg>
                                        </button>
                                    </template>
                                </td>
                                <td class="px-3 py-3 text-xs">
                                    <template x-if="item.barang_id && barangsData[item.barang_id]">
                                        <span
                                            class="inline-flex rounded-full px-2.5 py-1 font-semibold"
                                            :class="getStokGudang(item.barang_id) >= parseFloat(item.qty_dikirim || 0) ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                                            x-text="formatQty(getStokGudang(item.barang_id)) + ' ' + barangsData[item.barang_id].satuan"
                                        ></span>
                                    </template>
                                    <template x-if="!item.barang_id">
                                        <span class="text-slate-400">-</span>
                                    </template>
                                </td>
                                <td class="px-3 py-3">
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        :name="`items[${index}][qty_dikirim]`"
                                        x-model="item.qty_dikirim"
                                        required
                                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 focus:border-[#32AAA6] focus:bg-white focus:outline-none"
                                    >
                                </td>
                                <td class="px-3 py-3">
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        :name="`items[${index}][harga_satuan]`"
                                        x-model="item.harga_satuan"
                                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 focus:border-[#32AAA6] focus:bg-white focus:outline-none"
                                    >
                                </td>
                                <td class="px-3 py-3">
                                    <input
                                        type="text"
                                        :name="`items[${index}][catatan]`"
                                        x-model="item.catatan"
                                        placeholder="Opsional..."
                                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-700 focus:border-[#32AAA6] focus:bg-white focus:outline-none"
                                    >
                                </td>
                                <td class="px-3 py-3 text-center">
                                    <button
                                        type="button"
                                        @click="removeItem(index)"
                                        x-show="items.length > 1"
                                        class="rounded-lg p-1.5 text-rose-500 hover:bg-rose-50"
                                        title="Hapus baris"
                                    >
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('surat-jalan.index') }}" class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50">
                Batal
            </a>
            <button
                type="submit"
                class="rounded-xl bg-[#15235F] px-7 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-[#101b4d]"
            >
                Terbitkan Surat Jalan
            </button>
        </div>
    </form>

    {{-- MODAL PILIH SO --}}
    <div x-show="showSoModal" x-cloak style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm" @keydown.escape.window="showSoModal = false">
        <div class="flex max-h-[85vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl" @click.away="showSoModal = false">
            <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                <div>
                    <h3 class="text-base font-semibold text-[#15235F]">Pilih Sales Order</h3>
                    <p class="text-xs text-slate-500">Pilih SO yang masih memiliki sisa barang untuk dikirim.</p>
                </div>
                <button type="button" @click="showSoModal = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100">✕</button>
            </div>
            <div class="border-b border-slate-200 bg-slate-50 p-4">
                <input type="text" x-model="searchSo" placeholder="Cari nomor SO atau nama customer..." class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm focus:border-[#32AAA6] focus:outline-none">
            </div>
            <div class="flex-1 overflow-y-auto p-4">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-3 py-2">Nomor SO</th>
                            <th class="px-3 py-2">Tanggal</th>
                            <th class="px-3 py-2">Customer</th>
                            <th class="px-3 py-2 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="so in getFilteredSos().slice(0, 60)" :key="so.id">
                            <tr class="cursor-pointer hover:bg-teal-50/40" @click="pilihSo(so)">
                                <td class="px-3 py-2.5 font-semibold text-[#15235F]" x-text="so.nomor_penjualan"></td>
                                <td class="px-3 py-2.5 text-xs text-slate-500" x-text="so.tanggal_penjualan"></td>
                                <td class="px-3 py-2.5 font-medium text-slate-800" x-text="so.customer_nama"></td>
                                <td class="px-3 py-2.5 text-center">
                                    <span class="rounded-lg bg-[#15235F] px-3 py-1 text-xs font-medium text-white">Pilih</span>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="getFilteredSos().length === 0">
                            <td colspan="4" class="px-3 py-6 text-center text-xs text-slate-400">Tidak ada Sales Order tersedia.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- MODAL PILIH CUSTOMER --}}
    <div x-show="showCustomerModal" x-cloak style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm" @keydown.escape.window="showCustomerModal = false">
        <div class="flex max-h-[85vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl" @click.away="showCustomerModal = false">
            <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                <div>
                    <h3 class="text-base font-semibold text-[#15235F]">Pilih Customer</h3>
                    <p class="text-xs text-slate-500">Cari berdasarkan kode, nama, telepon, atau kota.</p>
                </div>
                <button type="button" @click="showCustomerModal = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100">✕</button>
            </div>
            <div class="border-b border-slate-200 bg-slate-50 p-4">
                <input type="text" x-ref="searchCustomerInput" x-model="searchCustomer" placeholder="Ketik kode atau nama customer..." class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm focus:border-[#32AAA6] focus:outline-none">
            </div>
            <div class="flex-1 overflow-y-auto p-4">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-3 py-2">Kode</th>
                            <th class="px-3 py-2">Nama Customer</th>
                            <th class="px-3 py-2">Telepon / Kota</th>
                            <th class="px-3 py-2 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="cust in getFilteredCustomers().slice(0, 60)" :key="cust.id">
                            <tr class="cursor-pointer hover:bg-teal-50/40" @click="pilihCustomer(cust)">
                                <td class="px-3 py-2.5 font-mono text-xs font-semibold text-[#0F8B8D]" x-text="cust.kode_customer"></td>
                                <td class="px-3 py-2.5 font-medium text-slate-800" x-text="cust.nama_customer"></td>
                                <td class="px-3 py-2.5 text-xs text-slate-500" x-text="(cust.telepon || '-') + (cust.kota ? ' • ' + cust.kota : '')"></td>
                                <td class="px-3 py-2.5 text-center">
                                    <span class="rounded-lg bg-[#15235F] px-3 py-1 text-xs font-medium text-white">Pilih</span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- MODAL PILIH BARANG --}}
    <div x-show="showBarangModal" x-cloak style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm" @keydown.escape.window="showBarangModal = false">
        <div class="flex max-h-[85vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl" @click.away="showBarangModal = false">
            <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                <div>
                    <h3 class="text-base font-semibold text-[#15235F]">Pilih Barang Pengiriman</h3>
                    <p class="text-xs text-slate-500">Menampilkan stok tersedia pada gudang asal yang dipilih.</p>
                </div>
                <button type="button" @click="showBarangModal = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100">✕</button>
            </div>
            <div class="border-b border-slate-200 bg-slate-50 p-4">
                <input type="text" x-ref="searchBarangInput" x-model="searchBarang" placeholder="Ketik kode atau nama barang..." class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm focus:border-[#32AAA6] focus:outline-none">
            </div>
            <div class="flex-1 overflow-y-auto p-4">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-3 py-2">Kode</th>
                            <th class="px-3 py-2">Nama Barang</th>
                            <th class="px-3 py-2 text-right">Stok Gudang</th>
                            <th class="px-3 py-2 text-right">Harga Jual</th>
                            <th class="px-3 py-2 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="brg in getFilteredBarangs().slice(0, 60)" :key="brg.id">
                            <tr class="cursor-pointer hover:bg-teal-50/40" @click="pilihBarang(brg)">
                                <td class="px-3 py-2.5 font-mono text-xs font-semibold text-[#0F8B8D]" x-text="brg.kode_barang"></td>
                                <td class="px-3 py-2.5 font-medium text-slate-800" x-text="brg.nama_barang"></td>
                                <td class="px-3 py-2.5 text-right text-xs font-semibold" :class="getStokGudang(brg.id) > 0 ? 'text-emerald-700' : 'text-rose-600'" x-text="formatQty(getStokGudang(brg.id)) + ' ' + brg.satuan"></td>
                                <td class="px-3 py-2.5 text-right text-xs text-slate-700" x-text="'Rp ' + Number(brg.harga_jual).toLocaleString('id-ID')"></td>
                                <td class="px-3 py-2.5 text-center">
                                    <span class="rounded-lg bg-[#15235F] px-3 py-1 text-xs font-medium text-white">Pilih</span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<script>
function suratJalanForm() {
    return {
        penjualanId: @json($defaultPenjualanId),
        customerId: @json($defaultCustomerId),
        gudangId: @json($defaultGudangId),
        alamatTujuan: @json($defaultAlamat),
        items: @json($itemsData),
        customersList: @json($customersArray),
        customersData: @json($customersMap),
        barangsList: @json($barangsArray),
        barangsData: @json($barangsMap),
        penjualansList: @json($penjualansArray),
        penjualansData: @json($penjualansMap),
        showSoModal: false,
        showCustomerModal: false,
        showBarangModal: false,
        searchSo: '',
        searchCustomer: '',
        searchBarang: '',
        activeItemIndex: null,

        getStokGudang(barangId) {
            const b = this.barangsData[String(barangId)];
            if (!b || !this.gudangId) return 0;
            return parseFloat(b.stok_per_gudang[String(this.gudangId)] || 0);
        },

        formatQty(val) {
            const n = parseFloat(val || 0);
            return Number.isInteger(n) ? n.toLocaleString('id-ID') : n.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },

        openSoModal() {
            this.searchSo = '';
            this.showSoModal = true;
        },

        getFilteredSos() {
            const q = this.searchSo.toLowerCase().trim();
            if (!q) return this.penjualansList;
            return this.penjualansList.filter(s =>
                s.nomor_penjualan.toLowerCase().includes(q) ||
                s.customer_nama.toLowerCase().includes(q)
            );
        },

        pilihSo(so) {
            this.penjualanId = so.id;
            this.customerId = so.customer_id;
            if (so.gudang_id) this.gudangId = so.gudang_id;
            this.alamatTujuan = so.customer_alamat || (this.customersData[so.customer_id]?.alamat || '');
            if (so.items && so.items.length > 0) {
                this.items = so.items.map(it => ({ ...it }));
            }
            this.showSoModal = false;
        },

        switchToDirect() {
            this.penjualanId = '';
            this.items = [{ barang_id: '', qty_dikirim: 1, harga_satuan: 0, diskon: 0, catatan: '' }];
        },

        openCustomerModal() {
            this.searchCustomer = '';
            this.showCustomerModal = true;
            this.$nextTick(() => this.$refs.searchCustomerInput?.focus());
        },

        getFilteredCustomers() {
            const q = this.searchCustomer.toLowerCase().trim();
            if (!q) return this.customersList;
            return this.customersList.filter(c =>
                c.kode_customer.toLowerCase().includes(q) ||
                c.nama_customer.toLowerCase().includes(q) ||
                c.telepon.toLowerCase().includes(q) ||
                c.kota.toLowerCase().includes(q)
            );
        },

        pilihCustomer(cust) {
            this.customerId = cust.id;
            this.alamatTujuan = cust.alamat || '';
            this.showCustomerModal = false;
        },

        openBarangModal(index) {
            this.activeItemIndex = index;
            this.searchBarang = '';
            this.showBarangModal = true;
            this.$nextTick(() => this.$refs.searchBarangInput?.focus());
        },

        getFilteredBarangs() {
            const q = this.searchBarang.toLowerCase().trim();
            if (!q) return this.barangsList;
            return this.barangsList.filter(b =>
                b.kode_barang.toLowerCase().includes(q) ||
                b.nama_barang.toLowerCase().includes(q)
            );
        },

        pilihBarang(brg) {
            if (this.activeItemIndex !== null && this.items[this.activeItemIndex]) {
                this.items[this.activeItemIndex].barang_id = brg.id;
                if (!this.items[this.activeItemIndex].harga_satuan || parseFloat(this.items[this.activeItemIndex].harga_satuan) === 0) {
                    this.items[this.activeItemIndex].harga_satuan = brg.harga_jual;
                }
            }
            this.showBarangModal = false;
        },

        addItem() {
            this.items.push({ barang_id: '', qty_dikirim: 1, harga_satuan: 0, diskon: 0, catatan: '' });
        },

        removeItem(idx) {
            if (this.items.length > 1) {
                this.items.splice(idx, 1);
            }
        },

        handleSubmit(event) {
            if (!this.customerId) {
                alert('Silakan pilih Customer terlebih dahulu.');
                event.preventDefault();
                return;
            }
            if (!this.gudangId) {
                alert('Silakan pilih Gudang Asal terlebih dahulu.');
                event.preventDefault();
                return;
            }
            if (this.items.some(i => !i.barang_id)) {
                alert('Masih ada baris barang yang belum dipilih.');
                event.preventDefault();
                return;
            }
        }
    };
}
</script>

@endsection
