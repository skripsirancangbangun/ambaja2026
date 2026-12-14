@extends('layouts.app')

@section('title', 'Buat Invoice Penjualan')

@section('content')

<div
    class="mx-auto max-w-6xl space-y-6"
    x-data="invoiceForm()"
>

    {{-- ========================================================= --}}
    {{-- HEADER --}}
    {{-- ========================================================= --}}

    <div>
        <a
            href="{{ route('invoice-penjualan.index') }}"
            class="mb-3 inline-flex items-center gap-2 text-sm text-slate-500 hover:text-[#15235F]"
        >
            <x-icon name="arrow-left" class="inline-block h-[1em] w-[1em] align-[-0.125em] mr-1" /> Kembali ke Daftar Invoice
        </a>

        <h2 class="text-xl font-semibold text-slate-800">
            Buat Invoice Penjualan
        </h2>

        <p class="mt-1 text-sm text-slate-500">
            Terbitkan faktur penjualan tunai atau kredit.
            Pengurangan stok gudang akan otomatis diproses.
        </p>
    </div>

    {{-- ========================================================= --}}
    {{-- ERROR VALIDATION --}}
    {{-- ========================================================= --}}

    @if($errors->any())
        <div
            class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700"
        >
            <p class="font-semibold">
                Terjadi kesalahan pada input data:
            </p>

            <ul class="mt-2 list-inside list-disc space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ========================================================= --}}
    {{-- SESSION ERROR --}}
    {{-- ========================================================= --}}

    @if(session('error'))
        <div
            class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700"
        >
            <div class="font-semibold">
                Invoice gagal disimpan
            </div>

            <div class="mt-1">
                {{ session('error') }}
            </div>
        </div>
    @endif

    {{-- ========================================================= --}}
    {{-- FORM --}}
    {{-- ========================================================= --}}

    <form
        action="{{ route('invoice-penjualan.store') }}"
        method="POST"
        class="space-y-6"
        @submit="handleSubmit($event)"
    >
        @csrf

        {{-- ===================================================== --}}
        {{-- INFORMASI INVOICE --}}
        {{-- ===================================================== --}}

        <div
            class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
        >
            <h3 class="text-sm font-semibold text-slate-700">
                Informasi Faktur & Customer
            </h3>

            <div
                class="mt-4 grid grid-cols-1 gap-5 md:grid-cols-3"
            >

                {{-- ================================================= --}}
                {{-- NOMOR INVOICE --}}
                {{-- ================================================= --}}

                <div>
                    <label
                        class="block text-xs font-semibold uppercase tracking-wider text-slate-600"
                    >
                        Nomor Invoice
                    </label>

                    <input
                        type="text"
                        name="nomor_invoice"
                        value="{{ old('nomor_invoice', $nomorInvoice) }}"
                        required
                        class="mt-2 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm font-semibold text-[#15235F] focus:border-[#32AAA6] focus:bg-white focus:outline-none"
                    >
                </div>

                {{-- ================================================= --}}
                {{-- SUMBER PENJUALAN (PENJUALAN LANGSUNG / DARI SO) --}}
                {{-- ================================================= --}}

                <div>
                    <label
                        class="block text-xs font-semibold uppercase tracking-wider text-slate-600"
                    >
                        Sumber Penjualan
                    </label>

                    <input type="hidden" name="penjualan_id" x-model="penjualanId">
                    <input type="hidden" name="surat_jalan_id" x-model="suratJalanId">

                    <div class="mt-2 grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            @click="switchToDirectSale()"
                            :disabled="!!suratJalanId"
                            :class="(!penjualanId && !suratJalanId) ? 'border-[#0F8B8D] bg-teal-50 text-[#0F8B8D] ring-1 ring-[#0F8B8D]/30' : 'border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100'"
                            class="rounded-xl border px-3 py-2 text-xs font-semibold transition text-center disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400 disabled:opacity-60"
                        >
                            Penjualan Langsung
                        </button>
                        <button
                            type="button"
                            @click="openSoModal()"
                            :disabled="!!suratJalanId"
                            :class="(penjualanId && !suratJalanId) ? 'border-[#15235F] bg-[#15235F] text-white' : 'border-slate-200 bg-slate-50 text-slate-600 hover:border-[#32AAA6] hover:bg-teal-50/40 hover:text-[#15235F]'"
                            class="rounded-xl border px-3 py-2 text-xs font-semibold transition text-center disabled:cursor-not-allowed disabled:border-slate-200 disabled:bg-slate-100 disabled:text-slate-400 disabled:opacity-60"
                        >
                            <span x-text="suratJalanId ? (penjualanId ? 'SO Terpilih' : 'Tanpa SO') : (penjualanId ? 'SO Terpilih ⇄' : 'Pilih Nomor SO')"></span>
                        </button>
                    </div>

                    <button
                        type="button"
                        @click="openSjModal()"
                        :class="suratJalanId ? 'border-[#15235F] bg-[#15235F] text-white' : 'border-dashed border-slate-300 bg-slate-50 text-slate-600 hover:border-[#32AAA6] hover:bg-teal-50/40 hover:text-[#15235F]'"
                        class="mt-2 flex w-full items-center justify-between rounded-xl border px-3 py-2 text-xs font-semibold transition"
                    >
                        <span x-text="suratJalanId ? ('Surat Jalan: ' + (getSelectedSj()?.nomor_surat_jalan || 'Terpilih')) : 'Pilih Surat Jalan (Opsional)...'"></span>
                        <span class="text-[11px] opacity-80" x-text="suratJalanId ? 'Ganti' : 'Armada'"></span>
                    </button>

                    <template x-if="suratJalanId && getSelectedSj()">
                        <div class="mt-2 flex items-center justify-between gap-2 rounded-xl border border-teal-200 bg-teal-50/60 px-3 py-2">
                            <div class="min-w-0">
                                <div class="font-mono text-xs font-bold text-[#15235F]" x-text="getSelectedSj().nomor_surat_jalan"></div>
                                <div class="truncate text-[11px] text-slate-600" x-text="(getSelectedSj().status || '') + (getSelectedSj().penjualan ? ' • ' + getSelectedSj().penjualan.nomor_penjualan : '')"></div>
                            </div>
                            <button
                                type="button"
                                @click="clearSj()"
                                class="shrink-0 rounded-lg border border-rose-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-rose-600 hover:bg-rose-50"
                            >
                                Lepas
                            </button>
                        </div>
                    </template>

                    <template x-if="penjualanId && getSelectedSo()">
                        <div class="mt-2 flex items-center justify-between gap-2 rounded-xl border border-teal-200 bg-teal-50/60 px-3 py-2">
                            <div class="min-w-0">
                                <div class="font-mono text-xs font-bold text-[#15235F]" x-text="getSelectedSo().nomor_penjualan"></div>
                                <div class="truncate text-[11px] text-slate-600" x-text="formatRupiah(getSelectedSo().total || 0)"></div>
                            </div>
                            <template x-if="!suratJalanId">
                                <button
                                    type="button"
                                    @click="openSoModal()"
                                    class="shrink-0 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-[#15235F] hover:border-[#32AAA6]"
                                >
                                    Ganti SO
                                </button>
                            </template>
                            <template x-if="suratJalanId">
                                <span class="shrink-0 rounded-md bg-slate-200/80 px-2 py-0.5 text-[10px] font-semibold text-slate-600">
                                    Dari SJ
                                </span>
                            </template>
                        </div>
                    </template>
                </div>

                {{-- ================================================= --}}
                {{-- CUSTOMER --}}
                {{-- ================================================= --}}

                <div>
                    <label
                        class="block text-xs font-semibold uppercase tracking-wider text-slate-600"
                    >
                        Customer
                        <span class="text-rose-500">*</span>
                    </label>

                    <input type="hidden" name="customer_id" x-model="customerId">

                    <div class="mt-2">
                        {{-- JIKA DARI SO ATAU SJ: CUSTOMER TERKUNCI OTOMATIS --}}
                        <template x-if="penjualanId || suratJalanId">
                            <div class="flex items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-100 px-3.5 py-2.5 cursor-not-allowed">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="rounded bg-white px-1.5 py-0.5 font-mono text-[10px] font-semibold text-slate-600 border border-slate-200" x-text="customersData[customerId]?.kode_customer || '-'"></span>
                                        <span class="truncate text-xs font-semibold text-slate-700" x-text="customersData[customerId]?.nama_customer || (getSelectedSj()?.customer?.nama_customer || getSelectedSo()?.customer?.nama_customer || '-')"></span>
                                    </div>
                                    <div class="mt-0.5 text-[10px] font-medium text-slate-500" x-text="suratJalanId ? 'Auto terisi & terkunci dari Surat Jalan' : 'Auto terisi & terkunci dari Sales Order'"></div>
                                </div>
                                <span class="shrink-0 inline-flex items-center gap-1 rounded-md bg-slate-200/80 px-2 py-0.5 text-[10px] font-semibold text-slate-600">
                                    Terkunci
                                </span>
                            </div>
                        </template>

                        {{-- JIKA PENJUALAN LANGSUNG: PILIH VIA POP-UP --}}
                        <template x-if="!penjualanId && !suratJalanId && customerId && customersData[customerId]">
                            <div class="flex items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="rounded bg-teal-50 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-[#0F8B8D]" x-text="customersData[customerId].kode_customer"></span>
                                        <span class="truncate text-xs font-semibold text-slate-800" x-text="customersData[customerId].nama_customer"></span>
                                    </div>
                                    <div class="mt-0.5 truncate text-[11px] text-slate-500" x-text="(customersData[customerId].telepon || '-') + (customersData[customerId].kota ? ' • ' + customersData[customerId].kota : '')"></div>
                                </div>
                                <button
                                    type="button"
                                    @click="openCustomerModal()"
                                    class="shrink-0 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-[#15235F] hover:border-[#32AAA6] hover:bg-teal-50/40 transition"
                                >
                                    Ganti
                                </button>
                            </div>
                        </template>

                        <template x-if="!penjualanId && !suratJalanId && (!customerId || !customersData[customerId])">
                            <button
                                type="button"
                                @click="openCustomerModal()"
                                class="flex w-full items-center justify-between rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-2.5 text-sm text-slate-600 transition hover:border-[#32AAA6] hover:bg-teal-50/40 hover:text-[#15235F]"
                            >
                                <span>Pilih Customer...</span>
                                <svg class="h-4 w-4 text-[#0F8B8D]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </button>
                        </template>
                    </div>
                </div>

                {{-- ================================================= --}}
                {{-- GUDANG --}}
                {{-- ================================================= --}}

                <div>
                    <label
                        class="block text-xs font-semibold uppercase tracking-wider text-slate-600"
                    >
                        Gudang Pengeluaran Stok
                        <span class="text-rose-500">*</span>
                    </label>

                    <template x-if="suratJalanId || (penjualanId && getSelectedSo()?.gudang_id)">
                        <input type="hidden" name="gudang_id" :value="gudangId">
                    </template>

                    <select
                        :name="(suratJalanId || (penjualanId && getSelectedSo()?.gudang_id)) ? '' : 'gudang_id'"
                        x-model="gudangId"
                        :disabled="!!suratJalanId || !!(penjualanId && getSelectedSo()?.gudang_id)"
                        @change="onGudangChange()"
                        required
                        class="mt-2 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-800 focus:border-[#32AAA6] focus:bg-white focus:outline-none disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-600"
                    >
                        <option value="">
                            -- Pilih Gudang --
                        </option>

                        @foreach($gudangs as $gudang)
                            <option
                                value="{{ $gudang->id }}"
                                {{ old('gudang_id', $selectedSuratJalan->gudang_id ?? $selectedPenjualan->gudang_id ?? '') == $gudang->id ? 'selected' : '' }}
                            >
                                {{ $gudang->nama_gudang }}
                            </option>
                        @endforeach
                    </select>

                    <p class="mt-1 text-[11px] text-slate-400" x-text="suratJalanId ? 'Gudang terkunci sesuai Surat Jalan (stok sudah dipotong saat kirim).' : ((penjualanId && getSelectedSo()?.gudang_id) ? 'Gudang terkunci sesuai Sales Order.' : 'Stok barang akan dihitung berdasarkan gudang ini.')"></p>
                </div>

                {{-- ================================================= --}}
                {{-- TANGGAL INVOICE --}}
                {{-- ================================================= --}}

                <div>
                    <label
                        class="block text-xs font-semibold uppercase tracking-wider text-slate-600"
                    >
                        Tanggal Invoice
                        <span class="text-rose-500">*</span>
                    </label>

                    <input
                        type="date"
                        name="tanggal_invoice"
                        value="{{ old('tanggal_invoice', date('Y-m-d')) }}"
                        required
                        class="mt-2 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-800 focus:border-[#32AAA6] focus:bg-white focus:outline-none"
                    >
                </div>

                {{-- ================================================= --}}
                {{-- PAJAK --}}
                {{-- ================================================= --}}

                <div>
                    <label
                        class="block text-xs font-semibold uppercase tracking-wider text-slate-600"
                    >
                        Pajak PPN (%)
                    </label>

                    <input
                        type="number"
                        name="pajak_persen"
                        x-model.number="pajakPersen"
                        min="0"
                        max="100"
                        step="0.1"
                        class="mt-2 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-800 focus:border-[#32AAA6] focus:bg-white focus:outline-none"
                    >
                </div>

            </div>

            {{-- ===================================================== --}}
            {{-- ALUR PEMBAYARAN NOTICE --}}
            {{-- ===================================================== --}}

            <div class="mt-4 rounded-xl border border-teal-200 bg-teal-50/60 p-3.5 text-xs text-slate-700 flex items-start gap-2.5">
                <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-white text-[#0F8B8D] border border-teal-200 font-bold">i</span>
                <div class="leading-relaxed">
                    <strong class="font-semibold text-[#15235F]">Alur 2 Langkah:</strong> Pada tahap ini faktur penjualan akan disimpan dan stok barang di gudang otomatis dikurangi. Penetapan cara pembayaran (apakah <span class="font-semibold text-emerald-700">Tunai / Langsung Lunas</span> atau <span class="font-semibold text-amber-700">Kredit / Piutang Tempo</span>) serta pembuatan jurnal penjualan akan dilakukan pada langkah selanjutnya di halaman detail invoice.
                </div>
            </div>

            {{-- Info jika memilih Surat Jalan --}}
            <template x-if="suratJalanId && getSelectedSj()">
                <div class="mt-3 rounded-xl border border-[#32AAA6] bg-teal-50/70 p-3.5 text-xs text-slate-700">
                    <div class="font-semibold text-[#15235F]">
                        Menggunakan Surat Jalan <span class="font-mono" x-text="getSelectedSj().nomor_surat_jalan"></span> (<span x-text="getSelectedSj().status"></span>)
                    </div>
                    <div class="mt-1">
                        Stok fisik gudang sudah dikeluarkan saat Surat Jalan dibuat. Saat pembayaran Invoice ditetapkan, HPP akan dikreditkan langsung dari akun <strong>Barang dalam Perjalanan</strong> (tanpa pemotongan stok gudang ulang).
                    </div>
                </div>
            </template>

            {{-- Peringatan jika SO terpilih stoknya belum mencukupi --}}
            <template x-if="!suratJalanId && getSelectedSo() && !getSelectedSo().can_create_invoice">
                <div class="mt-3 rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-800">
                    <div class="font-semibold">Sales Order Belum Siap Di-Invoice</div>
                    <div class="mt-1" x-text="getSelectedSo().stock_reason || 'Stok barang di gudang belum mencukupi permintaan Sales Order ini.'"></div>
                </div>
            </template>

            {{-- ===================================================== --}}
            {{-- CATATAN --}}
            {{-- ===================================================== --}}

            <div class="mt-4">
                <label
                    class="block text-xs font-semibold uppercase tracking-wider text-slate-600"
                >
                    Catatan Invoice
                </label>

                <textarea
                    name="catatan"
                    x-model="catatanInvoice"
                    rows="2"
                    placeholder="Keterangan transaksi invoice..."
                    class="mt-2 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-800 focus:border-[#32AAA6] focus:bg-white focus:outline-none"
                >{{ old('catatan', $selectedSuratJalan->catatan ?? $selectedPenjualan->catatan ?? '') }}</textarea>
            </div>

        </div>

        {{-- ========================================================= --}}
        {{-- ITEMS --}}
        {{-- ========================================================= --}}

        <div
            class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"
        >
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-semibold text-slate-700">
                        Daftar Barang yang Dijual
                    </h3>

                    <p class="mt-0.5 text-xs text-slate-400">
                        Pilih barang dan tentukan kuantitas penjualan.
                    </p>
                </div>

                <button
                    type="button"
                    @click="addItem()"
                    :disabled="!!suratJalanId"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-teal-50 px-4 py-2 text-xs font-semibold text-[#15235F] transition hover:bg-teal-100 disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400"
                >
                    + Tambah Baris
                </button>
            </div>

            {{-- ===================================================== --}}
            {{-- INFO GUDANG --}}
            {{-- ===================================================== --}}

            <div
                x-show="!gudangId"
                x-cloak
                class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-700"
            >
                Pilih gudang terlebih dahulu agar stok setiap barang dapat
                ditampilkan dengan benar.
            </div>

            {{-- ===================================================== --}}
            {{-- TABLE --}}
            {{-- ===================================================== --}}

            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-sm">

                    <thead class="bg-slate-50">
                        <tr
                            class="text-xs uppercase tracking-wide text-slate-400"
                        >
                            <th
                                class="px-4 py-3 font-medium"
                                style="width: 35%"
                            >
                                Barang
                            </th>

                            <th
                                class="px-4 py-3 font-medium"
                                style="width: 15%"
                            >
                                Qty
                            </th>

                            <th
                                class="px-4 py-3 font-medium"
                                style="width: 20%"
                            >
                                Harga Jual (Rp)
                            </th>

                            <th
                                class="px-4 py-3 font-medium"
                                style="width: 15%"
                            >
                                Diskon (Rp)
                            </th>

                            <th
                                class="px-4 py-3 text-right font-medium"
                                style="width: 20%"
                            >
                                Subtotal (Rp)
                            </th>

                            <th
                                class="px-4 py-3 text-center"
                                style="width: 5%"
                            ></th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">

                        <template
                            x-for="(item, index) in items"
                            :key="index"
                        >
                            <tr>

                                {{-- ========================================= --}}
                                {{-- BARANG --}}
                                {{-- ========================================= --}}

                                <td class="px-4 py-3 align-top">

                                    <input
                                        type="hidden"
                                        :name="`items[${index}][barang_id]`"
                                        x-model="item.barang_id"
                                        required
                                    >

                                    {{-- JIKA SUDAH PILIH BARANG --}}
                                    <template x-if="item.barang_id && barangsData[item.barang_id]">
                                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-2.5">
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="min-w-0">
                                                    <span class="inline-block rounded bg-teal-50 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-[#0F8B8D]" x-text="barangsData[item.barang_id].kode_barang"></span>
                                                    <div class="mt-0.5 font-semibold text-slate-800 text-xs truncate" x-text="barangsData[item.barang_id].nama_barang"></div>
                                                    <div class="text-[11px] text-slate-400 mt-0.5 space-x-1">
                                                        <span x-text="barangsData[item.barang_id].kategori?.nama_kategori || 'Tanpa Kategori'"></span>
                                                        <span>•</span>
                                                        <span>Supplier: <strong class="text-slate-600" x-text="getSupplierNames(barangsData[item.barang_id])"></strong></span>
                                                    </div>
                                                </div>

                                                <button
                                                    type="button"
                                                    @click="openBarangModal(index)"
                                                    :disabled="!!suratJalanId"
                                                    class="shrink-0 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-[#15235F] hover:border-[#32AAA6] hover:bg-teal-50/40 transition disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400"
                                                >
                                                    Ganti
                                                </button>
                                            </div>

                                            {{-- STOK INFO --}}
                                            <div class="mt-2 pt-2 border-t border-slate-200/60 flex items-center justify-between text-[11px]">
                                                <span class="text-slate-500">Status Stok:</span>
                                                <template x-if="suratJalanId">
                                                    <span class="inline-flex items-center gap-1 rounded-full border border-teal-200 bg-teal-50 px-2 py-0.5 text-[10px] font-semibold text-[#0F8B8D]">
                                                        Dikirim via Surat Jalan
                                                    </span>
                                                </template>
                                                <template x-if="!suratJalanId && !gudangId">
                                                    <span class="text-amber-600 font-medium">Pilih gudang</span>
                                                </template>
                                                <template x-if="!suratJalanId && gudangId">
                                                    <div>
                                                        <template x-if="getStokBarang(item.barang_id) <= 0">
                                                            <span class="inline-flex items-center gap-1 font-semibold px-2 py-0.5 rounded-full text-[10px] bg-rose-50 text-rose-700 border border-rose-200">
                                                                <span>0 (Stok Kosong)</span>
                                                            </span>
                                                        </template>
                                                        <template x-if="getStokBarang(item.barang_id) > 0">
                                                            <div class="inline-flex items-center">
                                                                <span
                                                                    class="font-semibold px-2 py-0.5 rounded-full text-[10px] border"
                                                                    :class="getStokBarang(item.barang_id) >= parseFloat(item.qty || 0) ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'"
                                                                    x-text="formatQty(getStokBarang(item.barang_id)) + ' ' + (barangsData[item.barang_id].satuan?.nama_satuan || '')"
                                                                ></span>
                                                                <span
                                                                    x-show="parseFloat(item.qty || 0) > getStokBarang(item.barang_id)"
                                                                    class="ml-1 text-[10px] font-bold text-rose-600"
                                                                >
                                                                    Kurang!
                                                                </span>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </template>

                                    {{-- JIKA BELUM PILIH BARANG --}}
                                    <template x-if="!item.barang_id || !barangsData[item.barang_id]">
                                        <button
                                            type="button"
                                            @click="openBarangModal(index)"
                                            class="flex w-full items-center justify-center gap-2 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-3 py-2.5 text-xs font-semibold text-slate-600 transition hover:border-[#32AAA6] hover:bg-teal-50/40 hover:text-[#15235F]"
                                        >
                                            <svg class="h-4 w-4 text-[#0F8B8D]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                            </svg>
                                            <span>Pilih Barang</span>
                                        </button>
                                    </template>

                                </td>

                                {{-- ========================================= --}}
                                {{-- QTY --}}
                                {{-- ========================================= --}}

                                <td class="px-4 py-3 align-top">

                                    <input
                                        type="number"
                                        :name="`items[${index}][qty]`"
                                        x-model.number="item.qty"
                                        :readonly="!!suratJalanId"
                                        min="0.01"
                                        step="any"
                                        required
                                        class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 focus:border-[#32AAA6] focus:bg-white focus:outline-none read-only:cursor-not-allowed read-only:bg-slate-100"
                                        :class="
                                            !suratJalanId
                                            && item.barang_id
                                            && gudangId
                                            && (
                                                getStokBarang(item.barang_id) <= 0
                                                || parseFloat(item.qty || 0) > getStokBarang(item.barang_id)
                                            )
                                                ? 'border-rose-300 bg-rose-50 text-rose-700'
                                                : ''
                                        "
                                    >

                                </td>

                                {{-- ========================================= --}}
                                {{-- HARGA --}}
                                {{-- ========================================= --}}

                                <td class="px-4 py-3 align-top">

                                    <input
                                        type="number"
                                        :name="`items[${index}][harga_satuan]`"
                                        x-model.number="item.harga_satuan"
                                        min="0"
                                        step="1"
                                        required
                                        class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 focus:border-[#32AAA6] focus:bg-white focus:outline-none"
                                    >

                                </td>

                                {{-- ========================================= --}}
                                {{-- DISKON --}}
                                {{-- ========================================= --}}

                                <td class="px-4 py-3 align-top">

                                    <input
                                        type="number"
                                        :name="`items[${index}][diskon]`"
                                        x-model.number="item.diskon"
                                        min="0"
                                        step="1"
                                        class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 focus:border-[#32AAA6] focus:bg-white focus:outline-none"
                                    >

                                    <div
                                        x-show="
                                            parseFloat(item.diskon || 0)
                                            >
                                            (
                                                parseFloat(item.qty || 0)
                                                *
                                                parseFloat(
                                                    item.harga_satuan || 0
                                                )
                                            )
                                        "
                                        class="mt-1 text-[11px] font-medium text-rose-600"
                                    >
                                        Diskon melebihi nilai barang.
                                    </div>

                                </td>

                                {{-- ========================================= --}}
                                {{-- SUBTOTAL --}}
                                {{-- ========================================= --}}

                                <td
                                    class="px-4 py-3 text-right align-top font-semibold text-slate-800"
                                >
                                    <span
                                        x-text="
                                            formatRupiah(
                                                getItemSubtotal(item)
                                            )
                                        "
                                    ></span>
                                </td>

                                {{-- ========================================= --}}
                                {{-- DELETE --}}
                                {{-- ========================================= --}}

                                <td
                                    class="px-4 py-3 text-center align-top"
                                >
                                    <button
                                        type="button"
                                        @click="removeItem(index)"
                                        x-show="items.length > 1 && !suratJalanId"
                                        class="text-rose-500 hover:text-rose-700"
                                        title="Hapus baris"
                                    >
                                        <x-icon name="x" class="inline-block h-[1em] w-[1em] align-[-0.125em] mr-1" />
                                    </button>
                                </td>

                            </tr>
                        </template>

                    </tbody>
                </table>
            </div>

            {{-- ===================================================== --}}
            {{-- TOTAL SUMMARY --}}
            {{-- ===================================================== --}}

            <div
                class="mt-6 flex justify-end border-t border-slate-100 pt-4"
            >
                <div
                    class="w-full max-w-sm space-y-2 text-sm"
                >

                    <div
                        class="flex justify-between text-slate-500"
                    >
                        <span>
                            Subtotal:
                        </span>

                        <span
                            class="font-medium text-slate-800"
                            x-text="
                                formatRupiah(
                                    calculateSubtotal()
                                )
                            "
                        ></span>
                    </div>

                    <div
                        class="flex justify-between text-slate-500"
                    >
                        <span>
                            Total Diskon Item:
                        </span>

                        <span
                            class="font-medium text-slate-800"
                            x-text="
                                formatRupiah(
                                    calculateTotalDiskon()
                                )
                            "
                        ></span>
                    </div>

                    <div
                        class="flex justify-between text-slate-500"
                    >
                        <span>
                            Pajak PPN
                            (<span x-text="pajakPersen"></span>%):
                        </span>

                        <span
                            class="font-medium text-slate-800"
                            x-text="
                                formatRupiah(
                                    calculatePajak()
                                )
                            "
                        ></span>
                    </div>

                    <div
                        class="flex justify-between border-t border-slate-200 pt-2 text-base font-bold text-[#15235F]"
                    >
                        <span>
                            Grand Total:
                        </span>

                        <span
                            x-text="
                                formatRupiah(
                                    calculateGrandTotal()
                                )
                            "
                        ></span>
                    </div>

                </div>
            </div>

        </div>

        {{-- ========================================================= --}}
        {{-- STOCK WARNING --}}
        {{-- ========================================================= --}}

        <div
            x-show="hasInsufficientStock()"
            x-cloak
            class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"
        >
            <div class="font-semibold flex items-center gap-1.5">
                <svg class="h-4 w-4 text-rose-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <span>Stok Tidak Mencukupi atau Kosong (0)</span>
            </div>

            <div class="mt-1 text-xs">
                Terdapat barang dengan stok 0 atau kuantitas penjualan melebihi stok yang tersedia di gudang terpilih. Barang dengan stok 0 tidak dapat diproses ke invoice.
            </div>
        </div>

        {{-- ========================================================= --}}
        {{-- ACTION --}}
        {{-- ========================================================= --}}

        <div
            class="flex items-center justify-end gap-3"
        >

            <a
                href="{{ route('invoice-penjualan.index') }}"
                class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50"
            >
                Batal
            </a>

            <button
                type="submit"
                :disabled="
                    !gudangId
                    || hasInsufficientStock()
                    || hasInsufficientSoStock()
                    || hasInvalidDiscount()
                "
                :class="
                    (
                        !gudangId
                        || hasInsufficientStock()
                        || hasInsufficientSoStock()
                        || hasInvalidDiscount()
                    )
                        ? 'cursor-not-allowed bg-slate-300'
                        : 'bg-[#15235F] hover:bg-[#101b4d]'
                "
                class="rounded-xl px-7 py-2.5 text-sm font-medium text-white shadow-sm transition"
            >
                Terbitkan Invoice
            </button>

        </div>

    </form>

    {{-- ========================================================= --}}
    {{-- MODAL POP-UP PILIH BARANG (SENADA TEMA SISTEM AMBAJA) --}}
    {{-- ========================================================= --}}
    <div
        x-show="showBarangModal"
        x-cloak
        style="display: none;"
        class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/50 p-3 backdrop-blur-sm sm:p-4"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @keydown.escape.window="closeBarangModal()"
    >
        <div
            class="relative flex max-h-[88vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl"
            @click.away="closeBarangModal()"
        >
            {{-- MODAL HEADER (BERSIH SENADA TEMA SISTEM) --}}
            <div class="flex items-center justify-between border-b border-slate-200 bg-white px-6 py-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-50 text-[#0F8B8D]">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-[#15235F]">
                            Pilih Data Barang
                        </h3>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Cari barang berdasarkan nama, kode, kategori, atau supplier sesuai stok gudang terpilih.
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="closeBarangModal()"
                    class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                    title="Tutup"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- MODAL SEARCH & FILTER BAR --}}
            <div class="flex flex-col items-stretch gap-3 border-b border-slate-200 bg-slate-50 p-4 md:flex-row md:items-center">
                <div class="relative flex-1">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input
                        type="text"
                        x-ref="searchInput"
                        x-model="searchBarang"
                        placeholder="Ketik nama barang, kode, merk, supplier..."
                        class="w-full rounded-xl border border-slate-200 bg-white py-2 pl-9 pr-4 text-sm text-slate-800 focus:border-[#32AAA6] focus:outline-none focus:ring-1 focus:ring-[#32AAA6]"
                    >
                </div>

                <div class="w-full shrink-0 md:w-44">
                    <select
                        x-model="filterKategori"
                        class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 focus:border-[#32AAA6] focus:outline-none"
                    >
                        <option value="">-- Semua Kategori --</option>
                        <template x-for="kat in getKategoriList()" :key="kat">
                            <option :value="kat" x-text="kat"></option>
                        </template>
                    </select>
                </div>

                <div class="w-full shrink-0 md:w-44">
                    <select
                        x-model="gudangId"
                        class="w-full rounded-xl border border-teal-200 bg-teal-50/70 px-3 py-2 text-xs font-semibold text-[#0F8B8D] focus:border-[#32AAA6] focus:outline-none"
                    >
                        <option value="">-- Pilih Gudang --</option>
                        @foreach($gudangs as $gudang)
                            <option value="{{ $gudang->id }}">{{ $gudang->nama_gudang }}</option>
                        @endforeach
                    </select>
                </div>

                <label class="flex shrink-0 cursor-pointer select-none items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-700 transition hover:bg-slate-50">
                    <input type="checkbox" x-model="hanyaTersedia" class="rounded border-slate-300 text-[#0F8B8D] focus:ring-[#32AAA6]">
                    <span>Stok &gt; 0</span>
                </label>
            </div>

            <template x-if="!gudangId">
                <div class="border-b border-amber-200 bg-amber-50 px-6 py-2.5 text-xs font-medium text-amber-800">
                    Pilih Gudang pengeluaran stok di atas agar stok gudang dapat ditampilkan dan barang dapat dipilih.
                </div>
            </template>

            {{-- MODAL BODY (TABLE) --}}
            <div class="flex-1 overflow-y-auto p-4">
                <table class="w-full text-left text-sm">
                    <thead class="sticky top-0 z-10 bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-3 py-2.5 font-semibold">Kode</th>
                            <th class="px-3 py-2.5 font-semibold">Nama Barang & Kategori</th>
                            <th class="px-3 py-2.5 font-semibold">Supplier</th>
                            <th class="px-3 py-2.5 text-center font-semibold">Stok Gudang</th>
                            <th class="px-3 py-2.5 text-right font-semibold">Harga Jual</th>
                            <th class="px-3 py-2.5 text-center font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="barang in getFilteredBarangs().slice(0, 60)" :key="barang.id">
                            <tr
                                :class="(gudangId && getStokBarang(barang.id) > 0) ? 'hover:bg-teal-50/40 cursor-pointer' : 'bg-slate-50/70 opacity-60 cursor-not-allowed select-none'"
                                @click="(gudangId && getStokBarang(barang.id) > 0) ? pilihBarang(barang) : null"
                            >
                                <td class="whitespace-nowrap px-3 py-2.5 font-mono text-xs font-semibold" :class="(gudangId && getStokBarang(barang.id) > 0) ? 'text-[#0F8B8D]' : 'text-slate-400'" x-text="barang.kode_barang"></td>
                                <td class="px-3 py-2.5">
                                    <div class="text-xs font-semibold sm:text-sm" :class="(gudangId && getStokBarang(barang.id) > 0) ? 'text-slate-800' : 'text-slate-400'" x-text="barang.nama_barang"></div>
                                    <div class="text-[11px] text-slate-400" x-text="barang.kategori?.nama_kategori || 'Tanpa Kategori'"></div>
                                    <span x-show="isBarangUsedElsewhere(barang.id)" class="mt-0.5 inline-block rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-medium text-amber-700">Sudah ada di baris lain</span>
                                </td>
                                <td class="px-3 py-2.5 text-xs text-slate-500">
                                    <span x-text="getSupplierNames(barang)"></span>
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    <template x-if="!gudangId">
                                        <span class="inline-block rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-500">
                                            Pilih Gudang
                                        </span>
                                    </template>
                                    <template x-if="gudangId && getStokBarang(barang.id) > 0">
                                        <span
                                            class="inline-block rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700"
                                            x-text="formatQty(getStokBarang(barang.id)) + ' ' + (barang.satuan?.nama_satuan || '')"
                                        ></span>
                                    </template>
                                    <template x-if="gudangId && getStokBarang(barang.id) <= 0">
                                        <span class="inline-block rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700">
                                            0 (Stok Kosong)
                                        </span>
                                    </template>
                                </td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-right text-xs font-semibold sm:text-sm" :class="(gudangId && getStokBarang(barang.id) > 0) ? 'text-slate-800' : 'text-slate-400'" x-text="formatRupiah(barang.harga_jual || 0)"></td>
                                <td class="px-3 py-2.5 text-center" @click.stop>
                                    <template x-if="gudangId && getStokBarang(barang.id) > 0">
                                        <button
                                            type="button"
                                            @click="pilihBarang(barang)"
                                            class="inline-flex items-center gap-1 rounded-lg bg-[#15235F] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#0F8B8D]"
                                        >
                                            Pilih
                                        </button>
                                    </template>
                                    <template x-if="!gudangId || getStokBarang(barang.id) <= 0">
                                        <button
                                            type="button"
                                            disabled
                                            class="inline-flex cursor-not-allowed items-center gap-1 rounded-lg border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-400"
                                            :title="!gudangId ? 'Pilih gudang terlebih dahulu' : 'Stok 0 tidak dapat di-invoice'"
                                        >
                                            <span x-text="!gudangId ? 'Pilih Gudang' : 'Stok 0'"></span>
                                        </button>
                                    </template>
                                </td>
                            </tr>
                        </template>
                        <template x-if="getFilteredBarangs().length === 0">
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-sm text-slate-400">
                                    Tidak ada data barang yang sesuai dengan filter pencarian.
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            {{-- MODAL FOOTER --}}
            <div class="flex items-center justify-between border-t border-slate-200 bg-slate-50 px-6 py-3 text-xs text-slate-500">
                <div>
                    Menampilkan <span class="font-semibold text-slate-700" x-text="Math.min(getFilteredBarangs().length, 60)"></span>
                    dari <span class="font-semibold text-slate-700" x-text="getFilteredBarangs().length"></span> barang cocok
                </div>
                <button
                    type="button"
                    @click="closeBarangModal()"
                    class="rounded-xl border border-slate-200 bg-white px-4 py-2 font-semibold text-slate-700 transition hover:bg-slate-100"
                >
                    Tutup
                </button>
            </div>
        </div>
    </div>

    {{-- ========================================================= --}}
    {{-- MODAL POP-UP PILIH SALES ORDER (SENADA TEMA SISTEM) --}}
    {{-- ========================================================= --}}
    <div
        x-show="showSoModal"
        x-cloak
        style="display: none;"
        class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/50 p-3 backdrop-blur-sm sm:p-4"
        @keydown.escape.window="closeSoModal()"
    >
        <div
            class="relative flex max-h-[88vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl"
            @click.away="closeSoModal()"
        >
            <div class="flex items-center justify-between border-b border-slate-200 bg-white px-6 py-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-50 text-[#0F8B8D]">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-[#15235F]">Pilih Sales Order (SO)</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Pilih nomor SO untuk mengisi customer dan daftar barang secara otomatis.</p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="closeSoModal()"
                    class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="flex flex-col items-stretch gap-3 border-b border-slate-200 bg-slate-50 p-4 md:flex-row md:items-center">
                <div class="relative flex-1">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input
                        type="text"
                        x-ref="searchSoInput"
                        x-model="searchSo"
                        placeholder="Cari nomor SO atau nama customer..."
                        class="w-full rounded-xl border border-slate-200 bg-white py-2 pl-9 pr-4 text-sm text-slate-800 focus:border-[#32AAA6] focus:outline-none focus:ring-1 focus:ring-[#32AAA6]"
                    >
                </div>

                <div class="w-full shrink-0 md:w-44">
                    <select
                        x-model="filterStatusSo"
                        class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 focus:border-[#32AAA6] focus:outline-none"
                    >
                        <option value="">-- Semua Status --</option>
                        <option value="Draft">Draft</option>
                        <option value="Dikonfirmasi">Dikonfirmasi</option>
                        <option value="Diproses">Diproses</option>
                    </select>
                </div>
            </div>

            <div class="flex-1 overflow-y-auto p-4">
                <table class="w-full text-left text-sm">
                    <thead class="sticky top-0 z-10 bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-3 py-2.5 font-semibold">Nomor SO</th>
                            <th class="px-3 py-2.5 font-semibold">Customer & Gudang</th>
                            <th class="px-3 py-2.5 text-center font-semibold">Status & Kesiapan</th>
                            <th class="px-3 py-2.5 text-right font-semibold">Total</th>
                            <th class="px-3 py-2.5 text-center font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="so in getFilteredSos()" :key="so.id">
                            <tr
                                :class="so.can_create_invoice ? 'hover:bg-teal-50/40 cursor-pointer' : 'bg-slate-50/70 opacity-70'"
                                @click="so.can_create_invoice ? pilihSo(so) : null"
                            >
                                <td class="whitespace-nowrap px-3 py-2.5">
                                    <div class="font-mono text-xs font-bold text-[#15235F]" x-text="so.nomor_penjualan"></div>
                                    <div class="text-[11px] text-slate-400" x-text="formatDate(so.tanggal_penjualan)"></div>
                                </td>
                                <td class="px-3 py-2.5">
                                    <div class="text-xs font-semibold text-slate-800 sm:text-sm" x-text="so.customer?.nama_customer || '-'"></div>
                                    <div class="text-[11px] text-slate-400" x-text="'Gudang: ' + (so.gudang?.nama_gudang || 'Belum ditentukan')"></div>
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    <div class="flex flex-col items-center gap-1">
                                        <span class="inline-block rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700" x-text="so.status"></span>
                                        <template x-if="so.can_create_invoice">
                                            <span class="inline-block rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[10px] font-semibold text-emerald-700">
                                                Stok Siap
                                            </span>
                                        </template>
                                        <template x-if="!so.can_create_invoice">
                                            <span class="inline-block rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-[10px] font-semibold text-rose-700" :title="so.stock_reason || ''">
                                                Stok Belum Cukup
                                            </span>
                                        </template>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-right text-xs font-semibold text-slate-800 sm:text-sm" x-text="formatRupiah(so.total || 0)"></td>
                                <td class="px-3 py-2.5 text-center" @click.stop>
                                    <template x-if="so.can_create_invoice">
                                        <button
                                            type="button"
                                            @click="pilihSo(so)"
                                            class="rounded-lg bg-[#15235F] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#0F8B8D]"
                                        >
                                            Pilih
                                        </button>
                                    </template>
                                    <template x-if="!so.can_create_invoice">
                                        <button
                                            type="button"
                                            disabled
                                            class="cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-400"
                                            :title="so.stock_reason || 'Stok belum mencukupi permintaan SO'"
                                        >
                                            Belum Siap
                                        </button>
                                    </template>
                                </td>
                            </tr>
                        </template>
                        <template x-if="getFilteredSos().length === 0">
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-400">
                                    Tidak ada Sales Order yang tersedia.
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between border-t border-slate-200 bg-slate-50 px-6 py-3 text-xs text-slate-500">
                <div>
                    Menampilkan <span class="font-semibold text-slate-700" x-text="getFilteredSos().length"></span> Sales Order
                </div>
                <button
                    type="button"
                    @click="closeSoModal()"
                    class="rounded-xl border border-slate-200 bg-white px-4 py-2 font-semibold text-slate-700 hover:bg-slate-100"
                >
                    Tutup
                </button>
            </div>
        </div>
    </div>

    {{-- ========================================================= --}}
    {{-- MODAL POP-UP PILIH CUSTOMER (PENJUALAN LANGSUNG) --}}
    {{-- ========================================================= --}}
    <div
        x-show="showCustomerModal"
        x-cloak
        style="display: none;"
        class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/50 p-3 backdrop-blur-sm sm:p-4"
        @keydown.escape.window="closeCustomerModal()"
    >
        <div
            class="relative flex max-h-[88vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl"
            @click.away="closeCustomerModal()"
        >
            <div class="flex items-center justify-between border-b border-slate-200 bg-white px-6 py-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-50 text-[#0F8B8D]">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-[#15235F]">Pilih Data Customer</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Cari customer berdasarkan nama, kode, telepon, atau kota.</p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="closeCustomerModal()"
                    class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="border-b border-slate-200 bg-slate-50 p-4">
                <div class="relative">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input
                        type="text"
                        x-ref="searchCustomerInput"
                        x-model="searchCustomer"
                        placeholder="Ketik kode customer, nama customer, telepon, atau kota..."
                        class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-9 pr-4 text-sm text-slate-800 focus:border-[#32AAA6] focus:outline-none focus:ring-1 focus:ring-[#32AAA6]"
                    >
                </div>
            </div>

            <div class="flex-1 overflow-y-auto p-4">
                <table class="w-full text-left text-sm">
                    <thead class="sticky top-0 z-10 bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-3 py-2.5 font-semibold">Kode</th>
                            <th class="px-3 py-2.5 font-semibold">Nama Customer</th>
                            <th class="px-3 py-2.5 font-semibold">Telepon & Kota</th>
                            <th class="px-3 py-2.5 text-right font-semibold">Limit Piutang</th>
                            <th class="px-3 py-2.5 text-center font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="cust in getFilteredCustomers().slice(0, 60)" :key="cust.id">
                            <tr
                                class="cursor-pointer transition hover:bg-teal-50/40"
                                @click="pilihCustomer(cust)"
                            >
                                <td class="whitespace-nowrap px-3 py-2.5 font-mono text-xs font-semibold text-[#0F8B8D]" x-text="cust.kode_customer"></td>
                                <td class="px-3 py-2.5">
                                    <div class="text-xs font-semibold text-slate-800 sm:text-sm" x-text="cust.nama_customer"></div>
                                    <div class="text-[11px] text-slate-400" x-text="cust.alamat || '-'"></div>
                                </td>
                                <td class="px-3 py-2.5 text-xs text-slate-600">
                                    <div x-text="cust.telepon || '-'"></div>
                                    <div class="text-[11px] text-slate-400" x-text="cust.kota || ''"></div>
                                </td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-right text-xs font-medium text-slate-700" x-text="parseFloat(cust.limit_piutang || 0) > 0 ? formatRupiah(cust.limit_piutang) : 'Tanpa Limit'"></td>
                                <td class="px-3 py-2.5 text-center" @click.stop>
                                    <button
                                        type="button"
                                        @click="pilihCustomer(cust)"
                                        class="rounded-lg bg-[#15235F] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#0F8B8D]"
                                    >
                                        Pilih
                                    </button>
                                </td>
                            </tr>
                        </template>
                        <template x-if="getFilteredCustomers().length === 0">
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-400">
                                    Customer tidak ditemukan.
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between border-t border-slate-200 bg-slate-50 px-6 py-3 text-xs text-slate-500">
                <div>
                    Menampilkan <span class="font-semibold text-slate-700" x-text="Math.min(getFilteredCustomers().length, 60)"></span>
                    dari <span class="font-semibold text-slate-700" x-text="getFilteredCustomers().length"></span> customer cocok
                </div>
                <button
                    type="button"
                    @click="closeCustomerModal()"
                    class="rounded-xl border border-slate-200 bg-white px-4 py-2 font-semibold text-slate-700 hover:bg-slate-100"
                >
                    Tutup
                </button>
            </div>
        </div>
    </div>

    {{-- ========================================================= --}}
    {{-- MODAL POP-UP PILIH SURAT JALAN (OPSIONAL) --}}
    {{-- ========================================================= --}}
    <div
        x-show="showSjModal"
        x-cloak
        style="display: none;"
        class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/50 p-3 backdrop-blur-sm sm:p-4"
        @keydown.escape.window="closeSjModal()"
    >
        <div
            class="relative flex max-h-[88vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl"
            @click.away="closeSjModal()"
        >
            <div class="flex items-center justify-between border-b border-slate-200 bg-white px-6 py-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-50 text-[#0F8B8D]">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-[#15235F]">Pilih Surat Jalan Pengiriman</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Opsional: pilih Surat Jalan (Dalam Pengiriman / Sampai Tujuan / Terkirim Sebagian) untuk menagihkan barang yang sudah dikirim armada.</p>
                    </div>
                </div>
                <button type="button" @click="closeSjModal()" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                    ✕
                </button>
            </div>

            <div class="border-b border-slate-200 bg-slate-50 p-4">
                <input
                    type="text"
                    x-ref="searchSjInput"
                    x-model="searchSj"
                    placeholder="Cari nomor Surat Jalan, SO, atau nama customer..."
                    class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm text-slate-800 focus:border-[#32AAA6] focus:outline-none"
                >
            </div>

            <div class="flex-1 overflow-y-auto p-4">
                <table class="w-full text-left text-sm">
                    <thead class="sticky top-0 z-10 bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-3 py-2.5 font-semibold">No. Surat Jalan</th>
                            <th class="px-3 py-2.5 font-semibold">Customer &amp; Gudang</th>
                            <th class="px-3 py-2.5 text-center font-semibold">Status Kirim</th>
                            <th class="px-3 py-2.5 text-center font-semibold">Item Tagih</th>
                            <th class="px-3 py-2.5 text-center font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="sj in getFilteredSjs().slice(0, 60)" :key="sj.id">
                            <tr class="cursor-pointer transition hover:bg-teal-50/40" @click="pilihSj(sj)">
                                <td class="whitespace-nowrap px-3 py-2.5">
                                    <div class="font-mono text-xs font-bold text-[#15235F]" x-text="sj.nomor_surat_jalan"></div>
                                    <div class="text-[11px] text-slate-400" x-text="formatDate(sj.tanggal_kirim) + (sj.penjualan ? ' • ' + sj.penjualan.nomor_penjualan : '')"></div>
                                </td>
                                <td class="px-3 py-2.5">
                                    <div class="text-xs font-semibold text-slate-800 sm:text-sm" x-text="sj.customer?.nama_customer || '-'"></div>
                                    <div class="text-[11px] text-slate-400" x-text="'Gudang: ' + (sj.gudang?.nama_gudang || '-')"></div>
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    <span class="inline-flex rounded-full bg-teal-50 px-2.5 py-0.5 text-[11px] font-semibold text-[#0F8B8D]" x-text="sj.status"></span>
                                </td>
                                <td class="px-3 py-2.5 text-center text-xs font-semibold text-slate-700" x-text="(sj.billable_items?.length || 0) + ' item'"></td>
                                <td class="px-3 py-2.5 text-center" @click.stop>
                                    <button type="button" @click="pilihSj(sj)" class="rounded-lg bg-[#15235F] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#0F8B8D]">
                                        Pilih
                                    </button>
                                </td>
                            </tr>
                        </template>
                        <template x-if="getFilteredSjs().length === 0">
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-400">
                                    Tidak ada Surat Jalan yang siap dibuatkan Invoice saat ini.
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between border-t border-slate-200 bg-slate-50 px-6 py-3 text-xs text-slate-500">
                <div>
                    Menampilkan <span class="font-semibold text-slate-700" x-text="Math.min(getFilteredSjs().length, 60)"></span>
                    dari <span class="font-semibold text-slate-700" x-text="getFilteredSjs().length"></span> Surat Jalan tersedia
                </div>
                <button type="button" @click="closeSjModal()" class="rounded-xl border border-slate-200 bg-white px-4 py-2 font-semibold text-slate-700 hover:bg-slate-100">
                    Tutup
                </button>
            </div>
        </div>
    </div>

</div>

{{-- =============================================================== --}}
{{-- ALPINE --}}
{{-- =============================================================== --}}

<script>
function invoiceForm() {
    return {

        /*
        |--------------------------------------------------------------------------
        | HEADER DATA
        |--------------------------------------------------------------------------
        */

        penjualanId:
            @json(
                (string) old(
                    'penjualan_id',
                    $selectedSuratJalan->penjualan_id ?? $selectedPenjualan->id ?? ''
                )
            ),

        suratJalanId:
            @json(
                (string) old(
                    'surat_jalan_id',
                    $selectedSuratJalan->id ?? ''
                )
            ),

        customerId:
            @json(
                (string) old(
                    'customer_id',
                    $selectedSuratJalan->customer_id ?? $selectedPenjualan->customer_id ?? ''
                )
            ),

        gudangId:
            @json(
                (string) old(
                    'gudang_id',
                    $selectedSuratJalan->gudang_id ?? $selectedPenjualan->gudang_id ?? ''
                )
            ),

        pajakPersen:
            @json(
                (float) old(
                    'pajak_persen',
                    $selectedPenjualan->pajak_persen ?? 0
                )
            ),

        catatanInvoice:
            @json(
                (string) old(
                    'catatan',
                    $selectedSuratJalan->catatan ?? $selectedPenjualan->catatan ?? ''
                )
            ),

        /*
        |--------------------------------------------------------------------------
        | DATA FROM SERVER
        |--------------------------------------------------------------------------
        */

        items:
            @json(
                old(
                    'items',
                    $initialItems
                )
            ),

        customersData:
            @json(
                $customers
                    ->keyBy('id')
            ),

        penjualansData:
            @json(
                $penjualans
                    ->keyBy('id')
            ),

        suratJalansData:
            @json(
                $suratJalans
                    ->keyBy('id')
            ),

        barangsData:
            @json(
                $barangs
                    ->keyBy('id')
            ),

        gudangsData:
            @json(
                $gudangs
                    ->keyBy('id')
            ),

        /*
        |--------------------------------------------------------------------------
        | POP-UP MODAL STATE (SO, CUSTOMER, BARANG)
        |--------------------------------------------------------------------------
        */

        showSoModal: false,
        searchSo: '',
        filterStatusSo: '',

        openSoModal() {
            if (this.suratJalanId) {
                return;
            }
            this.searchSo = '';
            this.filterStatusSo = '';
            this.showSoModal = true;
            this.$nextTick(() => {
                this.$refs.searchSoInput?.focus();
            });
        },

        closeSoModal() {
            this.showSoModal = false;
        },

        pilihSo(so) {
            if (!so.can_create_invoice) {
                return;
            }
            this.suratJalanId = '';
            this.penjualanId = String(so.id);
            this.onPenjualanChange();
            this.closeSoModal();
        },

        showSjModal: false,
        searchSj: '',

        openSjModal() {
            this.searchSj = '';
            this.showSjModal = true;
            this.$nextTick(() => {
                this.$refs.searchSjInput?.focus();
            });
        },

        closeSjModal() {
            this.showSjModal = false;
        },

        getSelectedSj() {
            if (!this.suratJalanId) return null;
            return this.suratJalansData[this.suratJalanId] || null;
        },

        getFilteredSjs() {
            const q = (this.searchSj || '').toLowerCase().trim();
            const list = Object.values(this.suratJalansData);
            if (!q) return list;
            return list.filter(sj => {
                const noSj = (sj.nomor_surat_jalan || '').toLowerCase();
                const noSo = (sj.penjualan?.nomor_penjualan || '').toLowerCase();
                const cust = (sj.customer?.nama_customer || '').toLowerCase();
                return noSj.includes(q) || noSo.includes(q) || cust.includes(q);
            });
        },

        pilihSj(sj) {
            this.suratJalanId = String(sj.id);
            this.penjualanId = sj.penjualan_id ? String(sj.penjualan_id) : '';
            this.customerId = String(sj.customer_id || '');
            this.gudangId = String(sj.gudang_id || '');
            this.catatanInvoice = sj.catatan || (sj.penjualan?.catatan || '');
            if (sj.penjualan?.pajak_persen !== undefined && sj.penjualan?.pajak_persen !== null) {
                this.pajakPersen = parseFloat(sj.penjualan.pajak_persen || 0);
            } else {
                this.pajakPersen = 0;
            }
            if (Array.isArray(sj.billable_items) && sj.billable_items.length > 0) {
                this.items = sj.billable_items.map(it => ({
                    barang_id: String(it.barang_id),
                    qty: parseFloat(it.qty || 1),
                    harga_satuan: parseFloat(it.harga_satuan || 0),
                    diskon: parseFloat(it.diskon || 0),
                    catatan: it.catatan || '',
                }));
            }
            this.closeSjModal();
        },

        clearSj() {
            this.resetToDirectSale();
        },

        switchToDirectSale() {
            if (this.suratJalanId) {
                return;
            }
            this.resetToDirectSale();
        },

        resetToDirectSale() {
            this.suratJalanId = '';
            this.penjualanId = '';
            this.customerId = '';
            this.gudangId = '';
            this.pajakPersen = 0;
            this.catatanInvoice = '';
            this.items = [
                {
                    barang_id: '',
                    qty: 1,
                    harga_satuan: 0,
                    diskon: 0,
                    catatan: '',
                }
            ];
        },

        getFilteredSos() {
            const q = (this.searchSo || '').toLowerCase().trim();
            const st = (this.filterStatusSo || '').trim();
            return Object.values(this.penjualansData).filter(so => {
                if (st && so.status !== st) return false;
                if (!q) return true;
                const no = (so.nomor_penjualan || '').toLowerCase();
                const cust = (so.customer?.nama_customer || '').toLowerCase();
                return no.includes(q) || cust.includes(q);
            });
        },

        formatDate(dateStr) {
            if (!dateStr) return '-';
            const d = new Date(dateStr);
            if (isNaN(d.getTime())) return String(dateStr).slice(0, 10);
            return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
        },

        showCustomerModal: false,
        searchCustomer: '',

        openCustomerModal() {
            if (this.penjualanId || this.suratJalanId) {
                return;
            }
            this.searchCustomer = '';
            this.showCustomerModal = true;
            this.$nextTick(() => {
                this.$refs.searchCustomerInput?.focus();
            });
        },

        closeCustomerModal() {
            this.showCustomerModal = false;
        },

        pilihCustomer(cust) {
            this.customerId = String(cust.id);
            this.closeCustomerModal();
        },

        getFilteredCustomers() {
            const q = (this.searchCustomer || '').toLowerCase().trim();
            const all = Object.values(this.customersData);
            if (!q) return all;
            return all.filter(c => {
                return (c.nama_customer || '').toLowerCase().includes(q)
                    || (c.kode_customer || '').toLowerCase().includes(q)
                    || (c.telepon || '').toLowerCase().includes(q)
                    || (c.kota || '').toLowerCase().includes(q)
                    || (c.alamat || '').toLowerCase().includes(q);
            });
        },

        showBarangModal: false,
        activeItemIndex: null,
        searchBarang: '',
        filterKategori: '',
        hanyaTersedia: false,

        openBarangModal(index) {
            if (this.suratJalanId) {
                return;
            }
            this.activeItemIndex = index;
            this.searchBarang = '';
            this.filterKategori = '';
            this.showBarangModal = true;
            this.$nextTick(() => {
                this.$refs.searchInput?.focus();
            });
        },

        closeBarangModal() {
            this.showBarangModal = false;
            this.activeItemIndex = null;
        },

        isBarangUsedElsewhere(barangId) {
            return this.items.some((it, idx) => idx !== this.activeItemIndex && String(it.barang_id) === String(barangId));
        },

        getSelectedSo() {
            if (!this.penjualanId) return null;
            return this.penjualansData[this.penjualanId] || this.getSelectedSj()?.penjualan || null;
        },

        hasInsufficientSoStock() {
            const so = this.getSelectedSo();
            return !!(so && !so.can_create_invoice);
        },

        pilihBarang(barang) {
            if (!this.gudangId) {
                alert('Silakan pilih Gudang terlebih dahulu.');
                return;
            }
            const stok = this.getStokBarang(barang.id);
            if (stok <= 0) {
                alert(`Barang "${barang.nama_barang}" memiliki stok 0 di gudang yang dipilih dan tidak dapat ditambahkan ke invoice.`);
                return;
            }
            if (this.activeItemIndex !== null && this.items[this.activeItemIndex]) {
                this.items[this.activeItemIndex].barang_id = String(barang.id);
                this.onBarangChange(this.activeItemIndex);
            }
            this.closeBarangModal();
        },

        getSupplierNames(barang) {
            if (!barang) return '-';
            const sups = barang.suppliers || [];
            if (Array.isArray(sups) && sups.length > 0) {
                return sups.map(s => s.nama_supplier).filter(Boolean).join(', ');
            }
            return '-';
        },

        getGudangNama() {
            if (!this.gudangId) return 'Belum dipilih';
            return this.gudangsData[this.gudangId]?.nama_gudang || ('Gudang #' + this.gudangId);
        },

        getKategoriList() {
            const list = new Set();
            Object.values(this.barangsData).forEach(b => {
                if (b.kategori && b.kategori.nama_kategori) {
                    list.add(b.kategori.nama_kategori);
                }
            });
            return Array.from(list).sort();
        },

        getFilteredBarangs() {
            const q = (this.searchBarang || '').toLowerCase().trim();
            const kat = (this.filterKategori || '').toLowerCase().trim();

            return Object.values(this.barangsData).filter(b => {
                if (this.hanyaTersedia && this.getStokBarang(b.id) <= 0) {
                    return false;
                }

                if (kat) {
                    const bKat = (b.kategori?.nama_kategori || '').toLowerCase();
                    if (bKat !== kat) return false;
                }

                if (!q) return true;

                const nama = (b.nama_barang || '').toLowerCase();
                const kode = (b.kode_barang || '').toLowerCase();
                const kategori = (b.kategori?.nama_kategori || '').toLowerCase();
                const suppliers = (b.suppliers || []).map(s => (s.nama_supplier || '').toLowerCase()).join(' ');

                return nama.includes(q) || kode.includes(q) || kategori.includes(q) || suppliers.includes(q);
            });
        },

        /*
        |--------------------------------------------------------------------------
        | ADD ITEM
        |--------------------------------------------------------------------------
        */

        addItem() {
            if (this.suratJalanId) {
                return;
            }
            this.items.push({
                barang_id: '',
                qty: 1,
                harga_satuan: 0,
                diskon: 0,
                catatan: '',
            });
        },

        /*
        |--------------------------------------------------------------------------
        | REMOVE ITEM
        |--------------------------------------------------------------------------
        */

        removeItem(index) {
            if (this.suratJalanId) {
                return;
            }
            if (
                this.items.length
                <= 1
            ) {
                return;
            }

            this.items.splice(
                index,
                1
            );
        },

        /*
        |--------------------------------------------------------------------------
        | BARANG CHANGE
        |--------------------------------------------------------------------------
        */

        onBarangChange(index) {
            const barangId =
                this.items[index]
                    .barang_id;

            if (
                !barangId
                || !this.barangsData[
                    barangId
                ]
            ) {
                return;
            }

            const barang =
                this.barangsData[
                    barangId
                ];

            /*
            |--------------------------------------------------------------------------
            | Harga Jual
            |--------------------------------------------------------------------------
            */

            let harga =
                parseFloat(
                    barang.harga_jual
                    || 0
                );

            /*
            | Fallback jika harga jual belum ada.
            */

            if (
                harga <= 0
                &&
                parseFloat(
                    barang.harga_beli_default
                    || 0
                ) > 0
            ) {
                harga =
                    Math.round(
                        parseFloat(
                            barang.harga_beli_default
                        )
                        * 1.15
                    );
            }

            this.items[index]
                .harga_satuan =
                    harga;
        },

        /*
        |--------------------------------------------------------------------------
        | GUDANG CHANGE
        |--------------------------------------------------------------------------
        */

        onGudangChange() {
            /*
            | Tidak perlu mengubah barang.
            |
            | Stok pada setiap item otomatis
            | mengikuti gudang yang sedang dipilih.
            */
        },

        /*
        |--------------------------------------------------------------------------
        | GET STOK PER GUDANG
        |--------------------------------------------------------------------------
        */

        getStokBarang(barangId) {
            if (
                !barangId
                || !this.gudangId
            ) {
                return 0;
            }

            const barang =
                this.barangsData[
                    barangId
                ];

            if (!barang) {
                return 0;
            }

            /*
            |--------------------------------------------------------------------------
            | Laravel Relation
            |--------------------------------------------------------------------------
            |
            | Relasi stokGudangs pada JSON umumnya
            | menjadi stok_gudangs.
            |
            */

            const stokGudangs =
                barang.stok_gudangs
                || barang.stokGudangs
                || [];

            if (
                !Array.isArray(
                    stokGudangs
                )
            ) {
                return 0;
            }

            const stok =
                stokGudangs.find(
                    row =>
                        String(
                            row.gudang_id
                        )
                        ===
                        String(
                            this.gudangId
                        )
                );

            if (!stok) {
                return 0;
            }

            return parseFloat(
                stok.qty
                || 0
            );
        },

        /*
        |--------------------------------------------------------------------------
        | SALES ORDER CHANGE
        |--------------------------------------------------------------------------
        */

        onPenjualanChange() {
            /*
            |--------------------------------------------------------------------------
            | Tanpa SO -> Reset kembali ke Penjualan Langsung yang bersih
            |--------------------------------------------------------------------------
            */

            if (
                !this.penjualanId
            ) {
                this.switchToDirectSale();
                return;
            }

            /*
            |--------------------------------------------------------------------------
            | Ambil SO
            |--------------------------------------------------------------------------
            */

            const so =
                this.penjualansData[
                    this.penjualanId
                ];

            if (!so) {
                return;
            }

            /*
            |--------------------------------------------------------------------------
            | Customer
            |--------------------------------------------------------------------------
            */

            this.customerId =
                String(
                    so.customer_id
                    || ''
                );

            /*
            |--------------------------------------------------------------------------
            | Gudang
            |--------------------------------------------------------------------------
            */

            if (so.gudang_id) {
                this.gudangId =
                    String(
                        so.gudang_id
                    );
            }

            /*
            |--------------------------------------------------------------------------
            | PPN
            |--------------------------------------------------------------------------
            */

            this.pajakPersen =
                parseFloat(
                    so.pajak_persen
                    || 0
                );

            this.catatanInvoice =
                so.catatan
                || '';

            /*
            |--------------------------------------------------------------------------
            | Items
            |--------------------------------------------------------------------------
            |
            | Hanya masukkan sisa qty yang belum di-invoice.
            |
            */

            if (
                Array.isArray(
                    so.items
                )
                &&
                so.items.length > 0
            ) {
                const remainingItems =
                    so.items
                        .map(
                            item => {

                                const qtySO =
                                    parseFloat(
                                        item.qty
                                        || 0
                                    );

                                const qtyTerinvoice =
                                    parseFloat(
                                        item.qty_terinvoice
                                        || 0
                                    );

                                const sisaQty =
                                    Math.max(
                                        0,
                                        qtySO
                                        -
                                        qtyTerinvoice
                                    );

                                return {
                                    barang_id:
                                        String(
                                            item.barang_id
                                            || ''
                                        ),

                                    qty:
                                        sisaQty,

                                    harga_satuan:
                                        parseFloat(
                                            item.harga_satuan
                                            || 0
                                        ),

                                    diskon:
                                        parseFloat(
                                            item.diskon
                                            || 0
                                        ),

                                    catatan:
                                        item.catatan
                                        || '',
                                };
                            }
                        )
                        .filter(
                            item =>
                                item.qty > 0
                        );

                /*
                |--------------------------------------------------------------------------
                | Jika Ada Sisa
                |--------------------------------------------------------------------------
                */

                if (
                    remainingItems.length
                    > 0
                ) {
                    this.items =
                        remainingItems;
                } else {
                    this.items = [
                        {
                            barang_id: '',
                            qty: 1,
                            harga_satuan: 0,
                            diskon: 0,
                            catatan: '',
                        }
                    ];
                }
            }
        },

        /*
        |--------------------------------------------------------------------------
        | ITEM SUBTOTAL
        |--------------------------------------------------------------------------
        */

        getItemSubtotal(item) {
            const qty =
                parseFloat(
                    item.qty
                    || 0
                );

            const harga =
                parseFloat(
                    item.harga_satuan
                    || 0
                );

            const diskon =
                parseFloat(
                    item.diskon
                    || 0
                );

            return Math.max(
                0,
                (qty * harga)
                -
                diskon
            );
        },

        /*
        |--------------------------------------------------------------------------
        | SUBTOTAL
        |--------------------------------------------------------------------------
        */

        calculateSubtotal() {
            return this.items.reduce(
                (total, item) => {
                    return total
                        +
                        (
                            parseFloat(
                                item.qty
                                || 0
                            )
                            *
                            parseFloat(
                                item.harga_satuan
                                || 0
                            )
                        );
                },
                0
            );
        },

        /*
        |--------------------------------------------------------------------------
        | TOTAL DISKON
        |--------------------------------------------------------------------------
        */

        calculateTotalDiskon() {
            return this.items.reduce(
                (total, item) => {
                    return total
                        +
                        parseFloat(
                            item.diskon
                            || 0
                        );
                },
                0
            );
        },

        /*
        |--------------------------------------------------------------------------
        | DPP
        |--------------------------------------------------------------------------
        */

        calculateDpp() {
            return Math.max(
                0,
                this.calculateSubtotal()
                -
                this.calculateTotalDiskon()
            );
        },

        /*
        |--------------------------------------------------------------------------
        | PAJAK
        |--------------------------------------------------------------------------
        */

        calculatePajak() {
            const dpp =
                this.calculateDpp();

            const persen =
                parseFloat(
                    this.pajakPersen
                    || 0
                );

            return (
                dpp
                *
                persen
            ) / 100;
        },

        /*
        |--------------------------------------------------------------------------
        | GRAND TOTAL
        |--------------------------------------------------------------------------
        */

        calculateGrandTotal() {
            return (
                this.calculateDpp()
                +
                this.calculatePajak()
            );
        },

        /*
        |--------------------------------------------------------------------------
        | CEK STOK
        |--------------------------------------------------------------------------
        */

        hasInsufficientStock() {
            if (
                !this.gudangId
            ) {
                return false;
            }

            return this.items.some(
                item => {

                    if (
                        !item.barang_id
                    ) {
                        return false;
                    }

                    const qty =
                        parseFloat(
                            item.qty
                            || 0
                        );

                    const stok =
                        this.getStokBarang(
                            item.barang_id
                        );

                    return (
                        stok <= 0
                        || qty > stok
                    );
                }
            );
        },

        /*
        |--------------------------------------------------------------------------
        | CEK DISKON
        |--------------------------------------------------------------------------
        */

        hasInvalidDiscount() {
            return this.items.some(
                item => {

                    const qty =
                        parseFloat(
                            item.qty
                            || 0
                        );

                    const harga =
                        parseFloat(
                            item.harga_satuan
                            || 0
                        );

                    const diskon =
                        parseFloat(
                            item.diskon
                            || 0
                        );

                    return (
                        diskon
                        >
                        (
                            qty
                            *
                            harga
                        )
                    );
                }
            );
        },

        /*
        |--------------------------------------------------------------------------
        | FORMAT RUPIAH
        |--------------------------------------------------------------------------
        */

        formatRupiah(num) {
            const value =
                Math.round(
                    parseFloat(
                        num
                        || 0
                    )
                );

            return (
                'Rp '
                +
                value.toLocaleString(
                    'id-ID'
                )
            );
        },

        /*
        |--------------------------------------------------------------------------
        | FORMAT QTY
        |--------------------------------------------------------------------------
        */

        formatQty(num) {
            const value =
                parseFloat(
                    num
                    || 0
                );

            return value.toLocaleString(
                'id-ID',
                {
                    maximumFractionDigits: 4,
                }
            );
        },

        /*
        |--------------------------------------------------------------------------
        | HANDLE SUBMIT VALIDATION
        |--------------------------------------------------------------------------
        */

        handleSubmit(e) {
            if (!this.customerId) {
                e.preventDefault();
                alert('Silakan pilih Customer terlebih dahulu.');
                if (!this.penjualanId) {
                    this.openCustomerModal();
                }
                return;
            }

            if (!this.suratJalanId && this.hasInsufficientSoStock()) {
                e.preventDefault();
                const so = this.getSelectedSo();
                alert(so?.stock_reason || 'Stok barang belum mencukupi permintaan Sales Order yang dipilih.');
                return;
            }

            if (!this.gudangId) {
                e.preventDefault();
                alert('Silakan pilih Gudang terlebih dahulu sebelum menerbitkan invoice.');
                return;
            }

            const totalsByBarang = {};
            for (let i = 0; i < this.items.length; i++) {
                const item = this.items[i];
                if (!item.barang_id) {
                    e.preventDefault();
                    alert(`Baris ke-${i + 1} belum memilih barang.`);
                    return;
                }
                const bid = String(item.barang_id);
                totalsByBarang[bid] = (totalsByBarang[bid] || 0) + parseFloat(item.qty || 0);
            }

            if (!this.suratJalanId) {
                for (const [bid, totalQty] of Object.entries(totalsByBarang)) {
                    const stok = this.getStokBarang(bid);
                    const b = this.barangsData[bid];
                    const nama = b ? b.nama_barang : ('Barang #' + bid);

                    if (stok <= 0) {
                        e.preventDefault();
                        alert(`Barang "${nama}" memiliki stok 0 di gudang yang dipilih. Barang dengan stok 0 tidak dapat diterbitkan ke invoice.`);
                        return;
                    }

                    if (totalQty > stok + 0.001) {
                        e.preventDefault();
                        alert(`Total kuantitas untuk "${nama}" (${totalQty}) melebihi stok yang tersedia (${stok}).`);
                        return;
                    }
                }
            }
        },
    };
}
</script>

@endsection