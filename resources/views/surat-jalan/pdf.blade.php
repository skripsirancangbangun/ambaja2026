<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Surat Jalan - {{ $suratJalan->nomor_surat_jalan }}</title>
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size: 12px; color: #333; margin: 0; padding: 20px; }
        .header { border-bottom: 2px solid #15235F; padding-bottom: 10px; margin-bottom: 20px; }
        .company-name { font-size: 18px; font-weight: bold; color: #15235F; }
        .doc-title { font-size: 16px; font-weight: bold; text-align: right; color: #15235F; }
        .meta-table { width: 100%; margin-bottom: 20px; }
        .meta-table td { vertical-align: top; }
        .items-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .items-table th { background-color: #f8fafc; border-bottom: 2px solid #cbd5e1; padding: 8px; text-align: left; font-size: 11px; text-transform: uppercase; color: #64748b; }
        .items-table td { border-bottom: 1px solid #e2e8f0; padding: 8px; font-size: 11px; }
        .text-right { text-align: right; }
        .footer { margin-top: 40px; }
        .signature-table { width: 100%; text-align: center; }
        .signature-box { height: 65px; }
    </style>
</head>
<body>

    <div class="header">
        <table width="100%">
            <tr>
                <td>
                    <div class="company-name">CV ANDIKA MUSTIKA</div>
                    <div>Sistem Informasi Akuntansi &amp; Distribusi (AMBAJA)</div>
                </td>
                <td class="text-right">
                    <div class="doc-title">SURAT JALAN</div>
                    <div><strong>No:</strong> {{ $suratJalan->nomor_surat_jalan }}</div>
                    <div><strong>Tanggal Kirim:</strong> {{ $suratJalan->tanggal_kirim ? $suratJalan->tanggal_kirim->format('d/m/Y') : '-' }}</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="meta-table">
        <tr>
            <td width="55%">
                <strong>Kepada Yth:</strong><br>
                {{ $suratJalan->customer->nama_customer ?? '-' }}<br>
                {{ $suratJalan->alamat_tujuan ?? ($suratJalan->customer->alamat ?? '-') }}<br>
                Telp: {{ $suratJalan->customer->telepon ?? '-' }}
            </td>
            <td width="45%" class="text-right">
                <strong>Gudang Asal:</strong> {{ $suratJalan->gudang->nama_gudang ?? '-' }}<br>
                @if($suratJalan->penjualan)
                    <strong>Ref. SO:</strong> {{ $suratJalan->penjualan->nomor_penjualan }}<br>
                @endif
                <strong>Supir:</strong> {{ $suratJalan->nama_supir ?: '-' }}<br>
                <strong>No. Polisi:</strong> {{ $suratJalan->no_polisi ?: '-' }}<br>
                @if($suratJalan->telepon_supir)
                    <strong>Telp. Supir:</strong> {{ $suratJalan->telepon_supir }}<br>
                @endif
                <strong>Status:</strong> {{ $suratJalan->status }}
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th width="6%">No</th>
                <th width="50%">Deskripsi Barang</th>
                <th width="16%" class="text-right">Qty Dikirim</th>
                <th width="12%">Satuan</th>
                <th width="16%">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($suratJalan->items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>
                        <strong>{{ $item->barang->nama_barang ?? '-' }}</strong>
                        <br><small style="color: #64748b;">{{ $item->barang->kode_barang ?? '' }}</small>
                    </td>
                    <td class="text-right">{{ number_format($item->qty_dikirim, 2, ',', '.') }}</td>
                    <td>{{ $item->barang->satuan->nama_satuan ?? '-' }}</td>
                    <td>{{ $item->catatan ?: '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if($suratJalan->catatan)
        <div style="margin-top: 10px; font-size: 11px;">
            <strong>Catatan Pengiriman:</strong> {{ $suratJalan->catatan }}
        </div>
    @endif

    <div class="footer">
        <table class="signature-table">
            <tr>
                <td width="33%">
                    Dibuat Oleh (Gudang / Admin),<br>
                    <div class="signature-box"></div>
                    ( {{ $suratJalan->creator->name ?? 'Admin' }} )
                </td>
                <td width="33%">
                    Pengirim / Supir,<br>
                    <div class="signature-box"></div>
                    ( {{ $suratJalan->nama_supir ?: '................................' }} )
                </td>
                <td width="33%">
                    Diterima Oleh Customer,<br>
                    <div class="signature-box"></div>
                    ( {{ $suratJalan->nama_penerima ?: '................................' }} )
                </td>
            </tr>
        </table>
    </div>

</body>
</html>
