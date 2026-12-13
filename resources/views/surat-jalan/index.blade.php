@extends('layouts.app')

@section('title', 'Pengiriman Barang (Surat Jalan)')

@section('content')

<div class="space-y-6">

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-xl font-semibold text-slate-800">Pengiriman Barang (Surat Jalan)</h2>
            <p class="mt-1 text-sm text-slate-500">
                Kelola pengiriman armada perusahaan, barang dalam perjalanan, dan konfirmasi penerimaan barang.
            </p>
        </div>

        <a
            href="{{ route('surat-jalan.create') }}"
            class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#15235F] px-4 py-2.5 text-sm font-medium text-white transition hover:bg-[#101b4d]"
        >
            <span>+</span>
            Buat Surat Jalan
        </a>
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

    {{-- FILTER --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <form method="GET" action="{{ route('surat-jalan.index') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Pencarian</label>
                <input
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="No. SJ, SO, Customer, Supir, Nopol..."
                    class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm text-slate-700 focus:border-[#32AAA6] focus:bg-white focus:outline-none"
                >
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Status</label>
                <select
                    name="status"
                    class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm text-slate-700 focus:border-[#32AAA6] focus:bg-white focus:outline-none"
                >
                    <option value="">Semua Status</option>
                    @foreach([
                        \App\Models\SuratJalan::STATUS_DALAM_PENGIRIMAN,
                        \App\Models\SuratJalan::STATUS_SAMPAI_TUJUAN,
                        \App\Models\SuratJalan::STATUS_TERKIRIM_SEBAGIAN,
                        \App\Models\SuratJalan::STATUS_DIKEMBALIKAN,
                        \App\Models\SuratJalan::STATUS_DIBATALKAN,
                    ] as $st)
                        <option value="{{ $st }}" {{ request('status') == $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Dari Tanggal Kirim</label>
                <input
                    type="date"
                    name="tanggal_mulai"
                    value="{{ request('tanggal_mulai') }}"
                    class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm text-slate-700 focus:border-[#32AAA6] focus:bg-white focus:outline-none"
                >
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Sampai Tanggal Kirim</label>
                <div class="mt-1.5 flex gap-2">
                    <input
                        type="date"
                        name="tanggal_selesai"
                        value="{{ request('tanggal_selesai') }}"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm text-slate-700 focus:border-[#32AAA6] focus:bg-white focus:outline-none"
                    >
                    <button
                        type="submit"
                        class="rounded-xl bg-[#15235F] px-4 py-2 text-sm font-medium text-white transition hover:bg-[#101b4d]"
                    >
                        Filter
                    </button>
                </div>
            </div>
        </form>
    </div>

    {{-- TABLE --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-4">
            <h3 class="text-sm font-semibold text-slate-700">Daftar Surat Jalan</h3>
            <p class="mt-1 text-xs text-slate-400">Total {{ $suratJalans->total() }} dokumen pengiriman.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50">
                    <tr class="text-xs uppercase tracking-wide text-slate-400">
                        <th class="px-6 py-3 font-medium">No. Surat Jalan</th>
                        <th class="px-6 py-3 font-medium">Tgl Kirim</th>
                        <th class="px-6 py-3 font-medium">Customer & Tujuan</th>
                        <th class="px-6 py-3 font-medium">Supir / Armada</th>
                        <th class="px-6 py-3 font-medium">Status Pengiriman</th>
                        <th class="px-6 py-3 font-medium">Invoice</th>
                        <th class="px-6 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @php
                        $badges = [
                            'Dalam Pengiriman' => 'bg-blue-50 text-blue-700',
                            'Sampai Tujuan' => 'bg-emerald-50 text-emerald-700',
                            'Terkirim Sebagian' => 'bg-amber-50 text-amber-700',
                            'Dikembalikan' => 'bg-rose-50 text-rose-700',
                            'Dibatalkan' => 'bg-slate-100 text-slate-500',
                        ];
                    @endphp
                    @forelse($suratJalans as $sj)
                        <tr class="transition hover:bg-slate-50">
                            <td class="px-6 py-4">
                                <a href="{{ route('surat-jalan.show', $sj) }}" class="font-semibold text-[#15235F] hover:underline">
                                    {{ $sj->nomor_surat_jalan }}
                                </a>
                                @if($sj->penjualan)
                                    <div class="mt-0.5 text-xs text-slate-500">
                                        SO: <a href="{{ route('penjualan.show', $sj->penjualan) }}" class="text-[#0F8B8D] hover:underline">{{ $sj->penjualan->nomor_penjualan }}</a>
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-slate-600">
                                <div>{{ $sj->tanggal_kirim ? $sj->tanggal_kirim->format('d/m/Y') : '-' }}</div>
                                <div class="text-xs text-slate-400">{{ $sj->gudang->nama_gudang ?? '-' }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-medium text-slate-800">{{ $sj->customer->nama_customer ?? '-' }}</div>
                                <div class="max-w-xs truncate text-xs text-slate-500">{{ $sj->alamat_tujuan ?? '-' }}</div>
                            </td>
                            <td class="px-6 py-4 text-xs text-slate-600">
                                <div class="font-medium text-slate-700">{{ $sj->nama_supir ?: '-' }}</div>
                                <div class="text-slate-400">{{ $sj->no_polisi ?: '-' }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $badges[$sj->status] ?? 'bg-slate-100 text-slate-600' }}">
                                    {{ $sj->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-xs">
                                @if($sj->activeInvoice)
                                    <a href="{{ route('invoice-penjualan.show', $sj->activeInvoice) }}" class="inline-flex rounded-lg bg-emerald-50 px-2.5 py-1 font-semibold text-emerald-700 hover:bg-emerald-100">
                                        {{ $sj->activeInvoice->nomor_invoice }}
                                    </a>
                                @else
                                    <span class="text-slate-400">Belum Diinvoice</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a
                                        href="{{ route('surat-jalan.show', $sj) }}"
                                        class="rounded-lg bg-teal-50 px-3 py-1.5 text-xs font-medium text-[#15235F] transition hover:bg-teal-100"
                                    >
                                        Detail
                                    </a>
                                    <a
                                        href="{{ route('surat-jalan.pdf', $sj) }}"
                                        target="_blank"
                                        class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-50"
                                    >
                                        PDF
                                    </a>
                                    @if(!$sj->activeInvoice && in_array($sj->status, ['Dalam Pengiriman', 'Sampai Tujuan', 'Terkirim Sebagian']))
                                        <a
                                            href="{{ route('invoice-penjualan.create', ['surat_jalan_id' => $sj->id]) }}"
                                            class="rounded-lg bg-[#15235F] px-3 py-1.5 text-xs font-medium text-white transition hover:bg-[#101b4d]"
                                        >
                                            Buat Invoice
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-slate-400">
                                Belum ada data pengiriman / Surat Jalan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($suratJalans->hasPages())
            <div class="border-t border-slate-200 px-6 py-4">
                {{ $suratJalans->links() }}
            </div>
        @endif
    </div>

</div>

@endsection
