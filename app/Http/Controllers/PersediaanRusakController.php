<?php

namespace App\Http\Controllers;

use App\Models\Gudang;
use App\Models\MutasiPersediaanRusak;
use App\Models\PersediaanRusak;
use Illuminate\Http\Request;

class PersediaanRusakController extends Controller
{
    public function index(Request $request)
    {
        $query = PersediaanRusak::with(['barang.satuan', 'barang.kategori', 'gudang'])
            ->where('qty', '>', 0);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->whereHas('barang', function ($q) use ($search) {
                $q->where('kode_barang', 'like', "%{$search}%")
                    ->orWhere('nama_barang', 'like', "%{$search}%");
            });
        }

        if ($request->filled('gudang_id')) {
            $query->where('gudang_id', $request->gudang_id);
        }

        $totalQtyRusak = (float) (clone $query)->sum('qty');
        $totalNilaiRusak = (float) (clone $query)->sum('nilai_persediaan');

        $persediaanRusaks = $query->orderByDesc('updated_at')->paginate(15)->withQueryString();
        $gudangs = Gudang::where('is_active', true)->orderBy('nama_gudang')->get();

        $riwayatMutasi = MutasiPersediaanRusak::with(['barang.satuan', 'gudang', 'suratJalan', 'creator'])
            ->latest('tanggal')
            ->latest('id')
            ->take(20)
            ->get();

        return view('persediaan-rusak.index', compact(
            'persediaanRusaks',
            'gudangs',
            'totalQtyRusak',
            'totalNilaiRusak',
            'riwayatMutasi'
        ));
    }
}
