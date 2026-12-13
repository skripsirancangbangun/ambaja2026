@extends('layouts.app')

@section('title', 'Persediaan Rusak')

@section('content')

<div class="space-y-6">

    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h2 class="text-xl font-semibold text-slate-800">Persediaan Rusak</h2>
            <p class="mt-1 text-sm text-slate-500">
                Pemantauan stok dan nilai barang rusak akibat pengembalian pengiriman atau kerusakan operasional.
            </p>
        </div>
    </div>

    {{-- SUMMARY --}}
    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Item Stok Rusak</p>
            <p class="mt-2 text-2xl font-bold text-[#15235F]">{{ number_format($persediaanRusaks->total(), 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-400">Jenis barang per gudang</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Total Qty Rusak</p>
            <p class="mt-2 text-2xl font-bold text-rose-600">{{ number_format($totalQtyRusak, 2, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-400">Akumulasi unit rusak tercatat</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Total Nilai Persediaan Rusak</p>
            <p class="mt-2 text-2xl font-bold text-[#0F8B8D]">Rp {{ number_format($totalNilaiRusak, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-400">Tercatat pada akun Barang Rusak</p>
        </div>
    </div>

    {{-- FILTER --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <form method="GET" action="{{ route('persediaan-rusak.index') }}" class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Pencarian Barang</label>
                <input
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Kode atau nama barang..."
                    class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm text-slate-700 focus:border-[#32AAA6] focus:bg-white focus:outline-none"
                >
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Gudang</label>
                <select name="gudang_id" class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm text-slate-700 focus:border-[#32AAA6] focus:bg-white focus:outline-none">
                    <option value="">Semua Gudang</option>
                    @foreach($gudangs as $g)
                        <option value="{{ $g->id }}" {{ request('gudang_id') == $g->id ? 'selected' : '' }}>{{ $g->nama_gudang }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="rounded-xl bg-[#15235F] px-5 py-2 text-sm font-medium text-white hover:bg-[#101b4d]">Filter</button>
                <a href="{{ route('persediaan-rusak.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm text-slate-600 hover:bg-slate-50">Reset</a>
            </div>
        </form>
    </div>

    {{-- TABLE PERSEDIAAN RUSAK --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-4">
            <h3 class="text-sm font-semibold text-slate-700">Daftar Stok Persediaan Rusak</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-400">
                    <tr>
                        <th class="px-6 py-3 font-medium">Barang</th>
                        <th class="px-6 py-3 font-medium">Kategori</th>
                        <th class="px-6 py-3 font-medium">Gudang</th>
                        <th class="px-6 py-3 text-right font-medium">Qty Rusak</th>
                        <th class="px-6 py-3 text-right font-medium">HPP Rata-Rata</th>
                        <th class="px-6 py-3 text-right font-medium">Total Nilai</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($persediaanRusaks as $pr)
                        <tr class="hover:bg-slate-50">
                            <td class="px-6 py-4">
                                <div class="font-semibold text-slate-800">{{ $pr->barang->nama_barang ?? '-' }}</div>
                                <div class="text-xs text-slate-400">{{ $pr->barang->kode_barang ?? '' }}</div>
                            </td>
                            <td class="px-6 py-4 text-xs text-slate-600">{{ $pr->barang->kategori->nama_kategori ?? '-' }}</td>
                            <td class="px-6 py-4 text-slate-700">{{ $pr->gudang->nama_gudang ?? '-' }}</td>
                            <td class="px-6 py-4 text-right font-semibold text-rose-600">
                                {{ number_format($pr->qty, 2, ',', '.') }} {{ $pr->barang->satuan->nama_satuan ?? '' }}
                            </td>
                            <td class="px-6 py-4 text-right text-slate-700">
                                Rp {{ number_format($pr->harga_rata_rata, 0, ',', '.') }}
                            </td>
                            <td class="px-6 py-4 text-right font-semibold text-[#15235F]">
                                Rp {{ number_format($pr->nilai_persediaan, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-slate-400">
                                Tidak ada stok persediaan rusak saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($persediaanRusaks->hasPages())
            <div class="border-t border-slate-200 px-6 py-4">
                {{ $persediaanRusaks->links() }}
            </div>
        @endif
    </div>

    {{-- RIWAYAT MUTASI RUSAK --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-4">
            <h3 class="text-sm font-semibold text-slate-700">Riwayat Mutasi Persediaan Rusak (20 Terakhir)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-400">
                    <tr>
                        <th class="px-6 py-3 font-medium">Tanggal</th>
                        <th class="px-6 py-3 font-medium">Barang</th>
                        <th class="px-6 py-3 font-medium">Gudang</th>
                        <th class="px-6 py-3 font-medium">Surat Jalan</th>
                        <th class="px-6 py-3 text-right font-medium">Qty</th>
                        <th class="px-6 py-3 text-right font-medium">Total Nilai</th>
                        <th class="px-6 py-3 font-medium">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($riwayatMutasi as $m)
                        <tr class="hover:bg-slate-50">
                            <td class="px-6 py-3 text-xs text-slate-600">{{ $m->tanggal ? $m->tanggal->format('d/m/Y') : '-' }}</td>
                            <td class="px-6 py-3 font-medium text-slate-800">{{ $m->barang->nama_barang ?? '-' }}</td>
                            <td class="px-6 py-3 text-xs text-slate-600">{{ $m->gudang->nama_gudang ?? '-' }}</td>
                            <td class="px-6 py-3 text-xs">
                                @if($m->suratJalan)
                                    <a href="{{ route('surat-jalan.show', $m->suratJalan) }}" class="font-semibold text-[#0F8B8D] hover:underline">{{ $m->suratJalan->nomor_surat_jalan }}</a>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-6 py-3 text-right font-semibold {{ $m->qty_masuk > 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                                {{ $m->qty_masuk > 0 ? '+' . number_format($m->qty_masuk, 2, ',', '.') : '-' . number_format($m->qty_keluar, 2, ',', '.') }}
                            </td>
                            <td class="px-6 py-3 text-right text-slate-700">Rp {{ number_format($m->nilai, 0, ',', '.') }}</td>
                            <td class="px-6 py-3 text-xs text-slate-500">{{ $m->keterangan ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-6 text-center text-xs text-slate-400">Belum ada riwayat mutasi barang rusak.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

@endsection
