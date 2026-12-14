@extends('layouts.app')

@section('title', 'Detail Sales Order ' . $penjualan->nomor_penjualan)

@section('content')

<div class="mx-auto max-w-5xl space-y-6">

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a href="{{ route('penjualan.index') }}" class="mb-2 inline-flex items-center gap-2 text-sm text-slate-500 hover:text-[#15235F]">
                <x-icon name="arrow-left" class="inline-block h-[1em] w-[1em] align-[-0.125em] mr-1" /> Kembali ke Daftar
            </a>
            <div class="flex items-center gap-3">
                <h2 class="text-xl font-semibold text-slate-800">
                    {{ $penjualan->nomor_penjualan }}
                </h2>
                @php
                    $badges = [
                        'Draft' => 'bg-slate-100 text-slate-600',
                        'Dikonfirmasi' => 'bg-blue-50 text-blue-700',
                        'Diproses' => 'bg-amber-50 text-amber-700',
                        'Selesai' => 'bg-emerald-50 text-emerald-700',
                        'Dibatalkan' => 'bg-rose-50 text-rose-700',
                    ];
                @endphp
                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $badges[$penjualan->status] ?? 'bg-slate-100 text-slate-600' }}">
                    {{ $penjualan->status }}
                </span>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <a
                href="{{ route('penjualan.pdf', $penjualan) }}"
                target="_blank"
                class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
            >
                <x-icon name="printer" class="inline-block h-[1em] w-[1em] align-[-0.125em] mr-1" /> Cetak PDF
            </a>
            @if($penjualan->status === 'Draft')
                <form action="{{ route('penjualan.konfirmasi', $penjualan) }}" method="POST" class="inline">
                    @csrf
                    <button
                        type="submit"
                        class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-blue-700"
                        onclick="return confirm('Konfirmasi Sales Order ini?')"
                    >
                        <x-icon name="check" class="inline-block h-[1em] w-[1em] align-[-0.125em] mr-1" /> Konfirmasi SO
                    </button>
                </form>
            @endif

            @if(in_array($penjualan->status, ['Draft', 'Dikonfirmasi']))
                <form action="{{ route('penjualan.batalkan', $penjualan) }}" method="POST" class="inline">
                    @csrf
                    <button
                        type="submit"
                        class="rounded-xl bg-rose-50 px-4 py-2 text-sm font-medium text-rose-600 transition hover:bg-rose-100"
                        onclick="return confirm('Batalkan Sales Order ini?')"
                    >
                        <x-icon name="x" class="inline-block h-[1em] w-[1em] align-[-0.125em] mr-1" /> Batalkan SO
                    </button>
                </form>
            @endif

            @if(!in_array($penjualan->status, ['Selesai', 'Dibatalkan']))
                @php
                    $hasRemainingToShip = $penjualan->items->contains(
                        fn ($it) => ((float) $it->qty - max((float) ($it->qty_terkirim ?? 0), (float) ($it->qty_terinvoice ?? 0))) > 0.001
                    );
                @endphp
                @if($penjualan->status === 'Draft')
                    <a
                        href="{{ route('penjualan.edit', $penjualan) }}"
                        class="rounded-xl bg-teal-50 px-4 py-2 text-sm font-medium text-[#15235F] transition hover:bg-teal-100"
                    >
                        Edit
                    </a>
                @endif
                @if($hasRemainingToShip)
                    @if($stockStatus['can_create_invoice'] ?? false)
                        <a
                            href="{{ route('surat-jalan.create', ['penjualan_id' => $penjualan->id]) }}"
                            class="rounded-xl bg-[#0F8B8D] px-4 py-2 text-sm font-medium text-white transition hover:bg-[#0c7476]"
                        >
                            Terbitkan Surat Jalan
                        </a>
                    @else
                        <button
                            type="button"
                            disabled
                            title="{{ $stockStatus['reason'] ?? 'Stok barang belum mencukupi permintaan Sales Order.' }}"
                            class="cursor-not-allowed rounded-xl border border-slate-200 bg-slate-100 px-4 py-2 text-sm font-medium text-slate-400"
                        >
                            Terbitkan Surat Jalan (Stok Belum Cukup)
                        </button>
                    @endif
                @endif
                @if($stockStatus['can_create_invoice'] ?? false)
                    <a
                        href="{{ route('invoice-penjualan.create', ['penjualan_id' => $penjualan->id]) }}"
                        class="rounded-xl bg-[#15235F] px-4 py-2 text-sm font-medium text-white transition hover:bg-[#101b4d]"
                    >
                        Terbitkan Invoice
                    </a>
                @else
                    <button
                        type="button"
                        disabled
                        title="{{ $stockStatus['reason'] ?? 'Stok barang belum mencukupi permintaan Sales Order.' }}"
                        class="cursor-not-allowed rounded-xl border border-slate-200 bg-slate-100 px-4 py-2 text-sm font-medium text-slate-400"
                    >
                        Terbitkan Invoice (Stok Belum Cukup)
                    </button>
                @endif
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    @if(!in_array($penjualan->status, ['Selesai', 'Dibatalkan']) && !($stockStatus['can_create_invoice'] ?? false))
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            <div class="font-semibold">Pembuatan Invoice Belum Dapat Diaktifkan</div>
            <p class="mt-1 text-xs leading-relaxed">
                {{ $stockStatus['reason'] ?? 'Stok barang belum mencukupi permintaan pada Sales Order ini.' }}
                Silakan lakukan penambahan stok melalui menu Pembelian / Penerimaan Barang terlebih dahulu.
            </p>
        </div>
    @endif

    {{-- CARD INFORMASI --}}
    <div class="grid grid-cols-1 gap-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm md:grid-cols-2">
        <div class="space-y-3">
            <div>
                <p class="text-xs font-medium uppercase text-slate-400">Customer</p>
                <p class="mt-1 text-base font-semibold text-slate-800">{{ $penjualan->customer->nama_customer ?? '-' }}</p>
                <p class="text-xs text-slate-500">{{ $penjualan->customer->alamat ?? '' }}</p>
                <p class="text-xs text-slate-500">Telp: {{ $penjualan->customer->telepon ?? '-' }}</p>
            </div>
            <div>
                <p class="text-xs font-medium uppercase text-slate-400">Gudang Pengeluaran</p>
                <p class="mt-1 text-sm font-medium text-slate-700">{{ $penjualan->gudang->nama_gudang ?? 'Semua Gudang' }}</p>
            </div>
            @if($penjualan->suratJalans->isNotEmpty())
                <div>
                    <p class="text-xs font-medium uppercase text-slate-400">Surat Jalan Pengiriman</p>
                    <div class="mt-1.5 flex flex-wrap gap-1.5">
                        @foreach($penjualan->suratJalans as $sj)
                            <a href="{{ route('surat-jalan.show', $sj) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-teal-50 px-2.5 py-1 text-xs font-semibold text-[#0F8B8D] hover:bg-teal-100">
                                <span>{{ $sj->nomor_surat_jalan }}</span>
                                <span class="text-[10px] font-normal text-slate-600">({{ $sj->status }})</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="space-y-3">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <p class="text-xs font-medium uppercase text-slate-400">Tanggal Pesanan</p>
                    <p class="mt-1 text-sm font-semibold text-slate-700">{{ $penjualan->tanggal_penjualan ? $penjualan->tanggal_penjualan->format('d F Y') : '-' }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium uppercase text-slate-400">Estimasi Kirim</p>
                    <p class="mt-1 text-sm font-semibold text-slate-700">{{ $penjualan->tanggal_estimasi_kirim ? $penjualan->tanggal_estimasi_kirim->format('d F Y') : '-' }}</p>
                </div>
            </div>
            <div>
                <p class="text-xs font-medium uppercase text-slate-400">Dibuat Oleh</p>
                <p class="mt-1 text-sm text-slate-600">{{ $penjualan->creator->name ?? '-' }} ({{ $penjualan->created_at->format('d/m/Y H:i') }})</p>
            </div>
            @if($penjualan->catatan)
                <div>
                    <p class="text-xs font-medium uppercase text-slate-400">Catatan</p>
                    <p class="mt-1 text-xs text-slate-600">{{ $penjualan->catatan }}</p>
                </div>
            @endif
        </div>
    </div>

    {{-- TABEL ITEM --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-4">
            <h3 class="text-sm font-semibold text-slate-700">Rincian Barang</h3>
        </div>

        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50">
                <tr class="text-xs uppercase tracking-wide text-slate-400">
                    <th class="px-6 py-3 font-medium">No</th>
                    <th class="px-6 py-3 font-medium">Kode & Nama Barang</th>
                    <th class="px-6 py-3 text-right font-medium">Qty SO</th>
                    <th class="px-6 py-3 text-center font-medium">Stok Tersedia</th>
                    <th class="px-6 py-3 text-right font-medium">Harga Satuan</th>
                    <th class="px-6 py-3 text-right font-medium">Diskon</th>
                    <th class="px-6 py-3 text-right font-medium">Subtotal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($penjualan->items as $index => $item)
                    @php
                        $itemStok = $stockStatus['items'][(int) $item->barang_id] ?? null;
                        $stokAda = $itemStok['stok_tersedia'] ?? 0;
                        $stokCukup = $itemStok['cukup'] ?? false;
                    @endphp
                    <tr>
                        <td class="px-6 py-4 text-slate-500">{{ $index + 1 }}</td>
                        <td class="px-6 py-4">
                            <div class="font-medium text-slate-800">{{ $item->barang->nama_barang ?? '-' }}</div>
                            <div class="text-xs text-slate-400">{{ $item->barang->kode_barang ?? '' }}</div>
                        </td>
                        <td class="px-6 py-4 text-right font-medium text-slate-700">
                            {{ number_format($item->qty, 0, ',', '.') }} {{ $item->barang->satuan->nama_satuan ?? '' }}
                        </td>
                        <td class="px-6 py-4 text-center">
                            @if($stokCukup)
                                <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                                    {{ number_format($stokAda, 0, ',', '.') }} (Cukup)
                                </span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700">
                                    {{ number_format($stokAda, 0, ',', '.') }} (Kurang)
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right text-slate-700">
                            Rp {{ number_format($item->harga_satuan, 0, ',', '.') }}
                        </td>
                        <td class="px-6 py-4 text-right text-slate-700">
                            Rp {{ number_format($item->diskon, 0, ',', '.') }}
                        </td>
                        <td class="px-6 py-4 text-right font-semibold text-slate-800">
                            Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{-- SUMMARY FOOTER --}}
        <div class="border-t border-slate-200 bg-slate-50/50 p-6">
            <div class="ml-auto max-w-xs space-y-2 text-sm">
                <div class="flex justify-between text-slate-500">
                    <span>Subtotal:</span>
                    <span class="font-medium text-slate-800">Rp {{ number_format($penjualan->subtotal, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-slate-500">
                    <span>Diskon:</span>
                    <span class="font-medium text-slate-800">Rp {{ number_format($penjualan->diskon, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-slate-500">
                    <span>PPN ({{ $penjualan->pajak_persen }}%):</span>
                    <span class="font-medium text-slate-800">Rp {{ number_format($penjualan->pajak, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between border-t border-slate-200 pt-2 text-base font-bold text-[#15235F]">
                    <span>Total:</span>
                    <span>Rp {{ number_format($penjualan->total, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </div>

</div>

@endsection
