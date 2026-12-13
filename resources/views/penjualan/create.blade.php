@extends('layouts.app')

@section('title', 'Buat Sales Order')

@section('content')

<div class="mx-auto max-w-6xl space-y-6" x-data="salesOrderForm()">

    <div>
        <a href="{{ route('penjualan.index') }}" class="mb-3 inline-flex items-center gap-2 text-sm text-slate-500 hover:text-[#15235F]">
            <x-icon name="arrow-left" class="inline-block h-[1em] w-[1em] align-[-0.125em] mr-1" /> Kembali ke Daftar Sales Order
        </a>
        <h2 class="text-xl font-semibold text-slate-800">Buat Pesanan Penjualan (Sales Order)</h2>
        <p class="mt-1 text-sm text-slate-500">
            Formulir pemesanan barang dari customer. Barang dengan stok 0 tetap dapat dipesan (Pre-Order), dan penerbitan invoice akan aktif setelah stok mencukupi.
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

    <form action="{{ route('penjualan.store') }}" method="POST" class="space-y-6" @submit="handleSubmit($event)">
        @csrf

        {{-- HEADER --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-700">Informasi Pemesanan</h3>
            <div class="mt-4 grid grid-cols-1 gap-5 md:grid-cols-3">
                {{-- Nomor SO --}}
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Nomor SO</label>
                    <input
                        type="text"
                        name="nomor_penjualan"
                        value="{{ old('nomor_penjualan', $nomorPenjualan) }}"
                        required
                        class="mt-2 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm font-semibold text-[#15235F] focus:border-[#32AAA6] focus:bg-white focus:outline-none"
                    >
                </div>

                {{-- Customer (Pop-up) --}}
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

                        <template x-if="!customerId || !customersData[customerId]">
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

                {{-- Gudang --}}
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">
                        Gudang Pengeluaran
                    </label>
                    <select
                        name="gudang_id"
                        x-model="gudangId"
                        class="mt-2 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-800 focus:border-[#32AAA6] focus:bg-white focus:outline-none"
                    >
                        <option value="">-- Pilih Gudang (Opsional) --</option>
                        @foreach($gudangs as $gudang)
                            <option value="{{ $gudang->id }}" {{ old('gudang_id') == $gudang->id ? 'selected' : '' }}>
                                {{ $gudang->nama_gudang }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Tanggal Penjualan --}}
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">
                        Tanggal Pesanan <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="date"
                        name="tanggal_penjualan"
                        value="{{ old('tanggal_penjualan', date('Y-m-d')) }}"
                        required
                        class="mt-2 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-800 focus:border-[#32AAA6] focus:bg-white focus:outline-none"
                    >
                </div>

                {{-- Tanggal Estimasi Kirim --}}
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">
                        Estimasi Tanggal Kirim
                    </label>
                    <input
                        type="date"
                        name="tanggal_estimasi_kirim"
                        value="{{ old('tanggal_estimasi_kirim') }}"
                        class="mt-2 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-800 focus:border-[#32AAA6] focus:bg-white focus:outline-none"
                    >
                </div>

                {{-- Pajak PPN % --}}
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">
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

            {{-- Catatan --}}
            <div class="mt-4">
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Catatan Pemesanan</label>
                <textarea
                    name="catatan"
                    rows="2"
                    placeholder="Instruksi khusus pengiriman atau keterangan lainnya"
                    class="mt-2 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-800 focus:border-[#32AAA6] focus:bg-white focus:outline-none"
                >{{ old('catatan') }}</textarea>
            </div>
        </div>

        {{-- ITEMS TABLE --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-semibold text-slate-700">Daftar Barang Pesanan</h3>
                    <p class="mt-0.5 text-xs text-slate-400">Klik "Pilih Barang" pada baris untuk mencari produk beserta info stoknya.</p>
                </div>
                <button
                    type="button"
                    @click="addItem()"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-teal-50 px-4 py-2 text-xs font-semibold text-[#15235F] transition hover:bg-teal-100"
                >
                    + Tambah Baris
                </button>
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50">
                        <tr class="text-xs uppercase tracking-wide text-slate-400">
                            <th class="px-4 py-3 font-medium" style="width: 36%">Barang</th>
                            <th class="px-4 py-3 font-medium" style="width: 14%">Qty</th>
                            <th class="px-4 py-3 font-medium" style="width: 20%">Harga Jual (Rp)</th>
                            <th class="px-4 py-3 font-medium" style="width: 14%">Diskon (Rp)</th>
                            <th class="px-4 py-3 font-medium text-right" style="width: 16%">Subtotal (Rp)</th>
                            <th class="px-4 py-3 text-center" style="width: 5%"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="(item, index) in items" :key="index">
                            <tr>
                                <td class="px-4 py-3 align-top">
                                    <input
                                        type="hidden"
                                        :name="`items[${index}][barang_id]`"
                                        x-model="item.barang_id"
                                    >

                                    <template x-if="item.barang_id && barangsData[item.barang_id]">
                                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-2.5">
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="min-w-0">
                                                    <span class="inline-block rounded bg-teal-50 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-[#0F8B8D]" x-text="barangsData[item.barang_id].kode_barang"></span>
                                                    <div class="mt-0.5 truncate text-xs font-semibold text-slate-800" x-text="barangsData[item.barang_id].nama_barang"></div>
                                                    <div class="mt-0.5 text-[11px] text-slate-400" x-text="barangsData[item.barang_id].kategori?.nama_kategori || 'Tanpa Kategori'"></div>
                                                </div>
                                                <button
                                                    type="button"
                                                    @click="openBarangModal(index)"
                                                    class="shrink-0 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-[#15235F] hover:border-[#32AAA6] hover:bg-teal-50/40 transition"
                                                >
                                                    Ganti
                                                </button>
                                            </div>

                                            <div class="mt-2 flex items-center justify-between border-t border-slate-200/70 pt-1.5 text-[11px]">
                                                <span class="text-slate-500" x-text="gudangId ? 'Stok Gudang Terpilih:' : 'Total Stok Semua Gudang:'"></span>
                                                <template x-if="getStokBarang(item.barang_id) <= 0">
                                                    <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-700 border border-amber-200">
                                                        0 (Pre-Order)
                                                    </span>
                                                </template>
                                                <template x-if="getStokBarang(item.barang_id) > 0">
                                                    <span
                                                        class="rounded-full px-2 py-0.5 text-[10px] font-semibold"
                                                        :class="getStokBarang(item.barang_id) >= parseFloat(item.qty || 0) ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200'"
                                                        x-text="formatQty(getStokBarang(item.barang_id)) + ' ' + (barangsData[item.barang_id].satuan?.nama_satuan || '')"
                                                    ></span>
                                                </template>
                                            </div>
                                        </div>
                                    </template>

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
                                <td class="px-4 py-3 align-top">
                                    <input
                                        type="number"
                                        :name="`items[${index}][qty]`"
                                        x-model.number="item.qty"
                                        min="0.01"
                                        step="any"
                                        required
                                        class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 focus:border-[#32AAA6] focus:bg-white focus:outline-none"
                                    >
                                </td>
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
                                <td class="px-4 py-3 align-top">
                                    <input
                                        type="number"
                                        :name="`items[${index}][diskon]`"
                                        x-model.number="item.diskon"
                                        min="0"
                                        step="1"
                                        class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800 focus:border-[#32AAA6] focus:bg-white focus:outline-none"
                                    >
                                </td>
                                <td class="px-4 py-3 text-right align-top font-semibold text-slate-800">
                                    <span x-text="formatRupiah(Math.max(0, (item.qty * item.harga_satuan) - (item.diskon || 0)))"></span>
                                </td>
                                <td class="px-4 py-3 text-center align-top">
                                    <button
                                        type="button"
                                        @click="removeItem(index)"
                                        x-show="items.length > 1"
                                        class="text-rose-500 hover:text-rose-700"
                                    >
                                        <x-icon name="x" class="inline-block h-[1em] w-[1em] align-[-0.125em] mr-1" />
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            {{-- TOTALS SUMMARY --}}
            <div class="mt-6 flex justify-end border-t border-slate-100 pt-4">
                <div class="w-full max-w-sm space-y-2 text-sm">
                    <div class="flex justify-between text-slate-500">
                        <span>Subtotal:</span>
                        <span class="font-medium text-slate-800" x-text="formatRupiah(calculateSubtotal())"></span>
                    </div>
                    <div class="flex justify-between text-slate-500">
                        <span>Total Diskon Item:</span>
                        <span class="font-medium text-slate-800" x-text="formatRupiah(calculateTotalDiskon())"></span>
                    </div>
                    <div class="flex justify-between text-slate-500">
                        <span>Pajak PPN (<span x-text="pajakPersen"></span>%):</span>
                        <span class="font-medium text-slate-800" x-text="formatRupiah(calculatePajak())"></span>
                    </div>
                    <div class="flex justify-between border-t border-slate-200 pt-2 text-base font-bold text-[#15235F]">
                        <span>Grand Total:</span>
                        <span x-text="formatRupiah(calculateGrandTotal())"></span>
                    </div>
                </div>
            </div>
        </div>

        {{-- ACTIONS --}}
        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('penjualan.index') }}" class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50">
                Batal
            </a>
            <button
                type="submit"
                class="rounded-xl bg-[#15235F] px-7 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-[#101b4d]"
            >
                Simpan Sales Order
            </button>
        </div>
    </form>

    {{-- ========================================================= --}}
    {{-- MODAL POP-UP PILIH CUSTOMER --}}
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
            {{-- Header --}}
            <div class="flex items-center justify-between border-b border-slate-200 bg-white px-6 py-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-50 text-[#0F8B8D]">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-[#15235F]">Pilih Data Customer</h3>
                        <p class="text-xs text-slate-500">Cari customer berdasarkan nama, kode, telepon, atau kota.</p>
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

            {{-- Search --}}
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

            {{-- Body --}}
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

            {{-- Footer --}}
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
    {{-- MODAL POP-UP PILIH BARANG (SO - STOK 0 DIIZINKAN) --}}
    {{-- ========================================================= --}}
    <div
        x-show="showBarangModal"
        x-cloak
        style="display: none;"
        class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/50 p-3 backdrop-blur-sm sm:p-4"
        @keydown.escape.window="closeBarangModal()"
    >
        <div
            class="relative flex max-h-[88vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl"
            @click.away="closeBarangModal()"
        >
            {{-- Header --}}
            <div class="flex items-center justify-between border-b border-slate-200 bg-white px-6 py-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-50 text-[#0F8B8D]">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-[#15235F]">Pilih Data Barang</h3>
                        <p class="text-xs text-slate-500">Cari barang beserta informasi stok terkini. Barang stok 0 tetap dapat dipesan pada Sales Order.</p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="closeBarangModal()"
                    class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Search & Filter --}}
            <div class="flex flex-col items-stretch gap-3 border-b border-slate-200 bg-slate-50 p-4 md:flex-row md:items-center">
                <div class="relative flex-1">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input
                        type="text"
                        x-ref="searchBarangInput"
                        x-model="searchBarang"
                        placeholder="Ketik nama barang, kode barang, kategori, atau supplier..."
                        class="w-full rounded-xl border border-slate-200 bg-white py-2 pl-9 pr-4 text-sm text-slate-800 focus:border-[#32AAA6] focus:outline-none focus:ring-1 focus:ring-[#32AAA6]"
                    >
                </div>

                <div class="w-full shrink-0 md:w-48">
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

                <div class="shrink-0 rounded-xl border border-teal-200 bg-teal-50 px-3 py-2 text-xs font-medium text-[#0F8B8D]">
                    <span x-text="gudangId ? ('Gudang: ' + getGudangNama()) : 'Stok: Semua Gudang'"></span>
                </div>
            </div>

            {{-- Body --}}
            <div class="flex-1 overflow-y-auto p-4">
                <table class="w-full text-left text-sm">
                    <thead class="sticky top-0 z-10 bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-3 py-2.5 font-semibold">Kode</th>
                            <th class="px-3 py-2.5 font-semibold">Nama Barang & Kategori</th>
                            <th class="px-3 py-2.5 font-semibold">Supplier</th>
                            <th class="px-3 py-2.5 text-center font-semibold">Stok Produk</th>
                            <th class="px-3 py-2.5 text-right font-semibold">Harga Jual</th>
                            <th class="px-3 py-2.5 text-center font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="barang in getFilteredBarangs().slice(0, 60)" :key="barang.id">
                            <tr
                                class="cursor-pointer transition hover:bg-teal-50/40"
                                @click="pilihBarang(barang)"
                            >
                                <td class="whitespace-nowrap px-3 py-2.5 font-mono text-xs font-semibold text-[#0F8B8D]" x-text="barang.kode_barang"></td>
                                <td class="px-3 py-2.5">
                                    <div class="text-xs font-semibold text-slate-800 sm:text-sm" x-text="barang.nama_barang"></div>
                                    <div class="text-[11px] text-slate-400" x-text="barang.kategori?.nama_kategori || 'Tanpa Kategori'"></div>
                                </td>
                                <td class="px-3 py-2.5 text-xs text-slate-500" x-text="getSupplierNames(barang)"></td>
                                <td class="px-3 py-2.5 text-center">
                                    <template x-if="getStokBarang(barang.id) > 0">
                                        <span
                                            class="inline-block rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700"
                                            x-text="formatQty(getStokBarang(barang.id)) + ' ' + (barang.satuan?.nama_satuan || '')"
                                        ></span>
                                    </template>
                                    <template x-if="getStokBarang(barang.id) <= 0">
                                        <span class="inline-block rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700">
                                            0 (Pre-Order)
                                        </span>
                                    </template>
                                </td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-right text-xs font-semibold text-slate-800 sm:text-sm" x-text="formatRupiah(barang.harga_jual || 0)"></td>
                                <td class="px-3 py-2.5 text-center" @click.stop>
                                    <button
                                        type="button"
                                        @click="pilihBarang(barang)"
                                        class="rounded-lg bg-[#15235F] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#0F8B8D]"
                                    >
                                        Pilih
                                    </button>
                                </td>
                            </tr>
                        </template>
                        <template x-if="getFilteredBarangs().length === 0">
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-sm text-slate-400">
                                    Barang tidak ditemukan.
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            {{-- Footer --}}
            <div class="flex items-center justify-between border-t border-slate-200 bg-slate-50 px-6 py-3 text-xs text-slate-500">
                <div>
                    Menampilkan <span class="font-semibold text-slate-700" x-text="Math.min(getFilteredBarangs().length, 60)"></span>
                    dari <span class="font-semibold text-slate-700" x-text="getFilteredBarangs().length"></span> barang cocok
                </div>
                <button
                    type="button"
                    @click="closeBarangModal()"
                    class="rounded-xl border border-slate-200 bg-white px-4 py-2 font-semibold text-slate-700 hover:bg-slate-100"
                >
                    Tutup
                </button>
            </div>
        </div>
    </div>

</div>

@php
    $defaultSoItems = [
        ['barang_id' => '', 'qty' => 1, 'harga_satuan' => 0, 'diskon' => 0],
    ];
@endphp

<script>
function salesOrderForm() {
    return {
        customerId: @json((string) old('customer_id', '')),
        gudangId: @json((string) old('gudang_id', '')),
        pajakPersen: @json((float) old('pajak_persen', 0)),
        items: @json(old('items', $defaultSoItems)),
        customersData: @json($customers->keyBy('id')),
        barangsData: @json($barangs->keyBy('id')),
        gudangsData: @json($gudangs->keyBy('id')),

        showCustomerModal: false,
        searchCustomer: '',

        showBarangModal: false,
        activeItemIndex: null,
        searchBarang: '',
        filterKategori: '',

        openCustomerModal() {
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

        openBarangModal(index) {
            this.activeItemIndex = index;
            this.searchBarang = '';
            this.filterKategori = '';
            this.showBarangModal = true;
            this.$nextTick(() => {
                this.$refs.searchBarangInput?.focus();
            });
        },
        closeBarangModal() {
            this.showBarangModal = false;
            this.activeItemIndex = null;
        },
        pilihBarang(barang) {
            if (this.activeItemIndex !== null && this.items[this.activeItemIndex]) {
                this.items[this.activeItemIndex].barang_id = String(barang.id);
                this.onBarangChange(this.activeItemIndex);
            }
            this.closeBarangModal();
        },
        getGudangNama() {
            if (!this.gudangId) return 'Semua Gudang';
            return this.gudangsData[this.gudangId]?.nama_gudang || ('Gudang #' + this.gudangId);
        },
        getSupplierNames(barang) {
            if (!barang || !Array.isArray(barang.suppliers) || barang.suppliers.length === 0) return '-';
            return barang.suppliers.map(s => s.nama_supplier).filter(Boolean).join(', ') || '-';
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
                if (kat && (b.kategori?.nama_kategori || '').toLowerCase() !== kat) {
                    return false;
                }
                if (!q) return true;
                const sups = (b.suppliers || []).map(s => (s.nama_supplier || '').toLowerCase()).join(' ');
                return (b.nama_barang || '').toLowerCase().includes(q)
                    || (b.kode_barang || '').toLowerCase().includes(q)
                    || (b.kategori?.nama_kategori || '').toLowerCase().includes(q)
                    || sups.includes(q);
            });
        },
        getStokBarang(barangId) {
            const b = this.barangsData[barangId];
            if (!b) return 0;
            const stokGudangs = b.stok_gudangs || b.stokGudangs || [];
            if (!Array.isArray(stokGudangs)) return 0;
            if (this.gudangId) {
                const found = stokGudangs.find(row => String(row.gudang_id) === String(this.gudangId));
                return found ? parseFloat(found.qty || 0) : 0;
            }
            return stokGudangs.reduce((sum, row) => sum + parseFloat(row.qty || 0), 0);
        },
        formatQty(num) {
            return (parseFloat(num || 0)).toLocaleString('id-ID', { maximumFractionDigits: 4 });
        },

        addItem() {
            this.items.push({ barang_id: '', qty: 1, harga_satuan: 0, diskon: 0 });
        },
        removeItem(index) {
            if (this.items.length <= 1) return;
            this.items.splice(index, 1);
        },
        onBarangChange(index) {
            const barangId = this.items[index].barang_id;
            if (barangId && this.barangsData[barangId]) {
                const b = this.barangsData[barangId];
                let harga = parseFloat(b.harga_jual) || 0;
                if (harga <= 0 && parseFloat(b.harga_beli_default) > 0) {
                    harga = Math.round(parseFloat(b.harga_beli_default) * 1.15);
                }
                this.items[index].harga_satuan = harga;
            }
        },
        calculateSubtotal() {
            return this.items.reduce((acc, item) => acc + (parseFloat(item.qty || 0) * parseFloat(item.harga_satuan || 0)), 0);
        },
        calculateTotalDiskon() {
            return this.items.reduce((acc, item) => acc + parseFloat(item.diskon || 0), 0);
        },
        calculatePajak() {
            const dpp = this.calculateSubtotal() - this.calculateTotalDiskon();
            return (Math.max(0, dpp) * parseFloat(this.pajakPersen || 0)) / 100;
        },
        calculateGrandTotal() {
            const dpp = Math.max(0, this.calculateSubtotal() - this.calculateTotalDiskon());
            return dpp + this.calculatePajak();
        },
        formatRupiah(num) {
            return 'Rp ' + (Math.round(num) || 0).toLocaleString('id-ID');
        },
        handleSubmit(e) {
            if (!this.customerId) {
                e.preventDefault();
                alert('Silakan pilih Customer terlebih dahulu.');
                this.openCustomerModal();
                return;
            }
            for (let i = 0; i < this.items.length; i++) {
                if (!this.items[i].barang_id) {
                    e.preventDefault();
                    alert(`Baris ke-${i + 1} belum memilih barang.`);
                    this.openBarangModal(i);
                    return;
                }
            }
        }
    };
}
</script>

@endsection
