<?php

namespace App\Http\Controllers;

use App\Models\KasKecil;
use App\Models\Satuan;
use Illuminate\Http\Request;
use Carbon\Carbon;

class KasKecilController extends Controller
{
    /**
     * Tampilkan daftar transaksi kas kecil.
     */
    public function index(Request $request)
    {
        $query = KasKecil::with('satuan');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('keterangan', 'like', "%{$search}%")
                  ->orWhere('nama_toko', 'like', "%{$search}%");
            });
        }

        if ($request->filled('tgl_mulai') && $request->filled('tgl_selesai')) {
            $query->whereBetween('tanggal', [$request->tgl_mulai, $request->tgl_selesai]);
        }

        $kasKecils = $query->orderBy('tanggal', 'desc')->orderBy('id_kas', 'desc')->get();

        // Hitung pengeluaran minggu ini (Senin - Minggu)
        $startOfWeek = Carbon::now('Asia/Jakarta')->startOfWeek();
        $endOfWeek = Carbon::now('Asia/Jakarta')->endOfWeek();
        
        $pengeluaranMingguIni = KasKecil::whereBetween('tanggal', [$startOfWeek, $endOfWeek])->sum('jumlah');
        
        // Pagu dana per minggu
        $paguMingguan = 5000000;
        $sisaDana = $paguMingguan - $pengeluaranMingguIni;

        $satuans = Satuan::all();

        return view('kas-kecil.index', compact(
            'kasKecils', 
            'satuans',
            'pengeluaranMingguIni', 
            'paguMingguan', 
            'sisaDana',
            'startOfWeek',
            'endOfWeek'
        ));
    }

    /**
     * Simpan data kas kecil baru (bisa multi-item sekaligus).
     */
    public function store(Request $request)
    {
        $request->validate([
            'tanggal' => 'required|date',
        ], [
            'tanggal.required' => 'Tanggal pengeluaran wajib diisi.',
            'tanggal.date'     => 'Format tanggal tidak valid.',
        ]);

        $tanggal = $request->tanggal;
        $count = 0;

        if ($request->has('items') && is_array($request->items)) {
            $items = $request->items;

            foreach ($items as $idx => $item) {
                $jumlah = isset($item['jumlah']) ? str_replace('.', '', str_replace(',', '.', $item['jumlah'])) : null;
                $qty = isset($item['qty']) && $item['qty'] !== '' ? str_replace('.', '', str_replace(',', '.', $item['qty'])) : null;

                $items[$idx]['keterangan'] = isset($item['keterangan']) ? trim($item['keterangan']) : '';
                $items[$idx]['nama_toko']  = isset($item['nama_toko']) && trim($item['nama_toko']) !== '' ? trim($item['nama_toko']) : null;
                $items[$idx]['jumlah']     = $jumlah;
                $items[$idx]['qty']        = $qty;
                $items[$idx]['id_satuan']  = isset($item['id_satuan']) && $item['id_satuan'] !== '' ? $item['id_satuan'] : null;
            }

            $request->merge(['items' => $items]);

            $request->validate([
                'items'               => 'required|array|min:1',
                'items.*.keterangan'  => 'required|string|max:255',
                'items.*.nama_toko'   => 'nullable|string|max:150',
                'items.*.jumlah'      => 'required|numeric|min:0.01',
                'items.*.qty'         => 'nullable|numeric|min:0.01',
                'items.*.id_satuan'   => 'nullable|exists:satuans,id_satuan',
            ], [
                'items.*.keterangan.required' => 'Nama barang wajib diisi.',
                'items.*.jumlah.required'     => 'Nominal jumlah pengeluaran wajib diisi.',
                'items.*.jumlah.numeric'      => 'Nominal pengeluaran harus berupa angka.',
            ]);

            foreach ($request->items as $item) {
                KasKecil::create([
                    'tanggal'    => $tanggal,
                    'keterangan' => $item['keterangan'],
                    'nama_toko'  => $item['nama_toko'] ?? null,
                    'jumlah'     => $item['jumlah'],
                    'qty'        => $item['qty'] ?? null,
                    'id_satuan'  => $item['id_satuan'] ?? null,
                ]);
                $count++;
            }
        } else {
            // Single item fallback
            $jumlah = $request->jumlah ? str_replace('.', '', str_replace(',', '.', $request->jumlah)) : null;
            $qty = $request->qty ? str_replace('.', '', str_replace(',', '.', $request->qty)) : null;

            $request->merge([
                'keterangan' => trim($request->keterangan ?? ''),
                'nama_toko'  => $request->nama_toko ? trim($request->nama_toko) : null,
                'jumlah'     => $jumlah,
                'qty'        => $qty,
            ]);

            $request->validate([
                'keterangan' => 'required|string|max:255',
                'nama_toko'  => 'nullable|string|max:150',
                'jumlah'     => 'required|numeric|min:0.01',
                'qty'        => 'nullable|numeric|min:0.01',
                'id_satuan'  => 'nullable|exists:satuans,id_satuan',
            ]);

            KasKecil::create([
                'tanggal'    => $tanggal,
                'keterangan' => $request->keterangan,
                'nama_toko'  => $request->nama_toko,
                'jumlah'     => $request->jumlah,
                'qty'        => $request->qty,
                'id_satuan'  => $request->id_satuan,
            ]);
            $count = 1;
        }

        return redirect()->route('kas-kecil.index')->with('success', "{$count} catatan pengeluaran kas kecil berhasil ditambahkan!");
    }

    /**
     * Update data kas kecil.
     */
    public function update(Request $request, $id)
    {
        $kasKecil = KasKecil::findOrFail($id);

        $jumlah = $request->jumlah ? str_replace('.', '', str_replace(',', '.', $request->jumlah)) : null;
        $qty = $request->qty ? str_replace('.', '', str_replace(',', '.', $request->qty)) : null;

        $request->merge([
            'keterangan' => trim($request->keterangan ?? ''),
            'nama_toko'  => $request->nama_toko ? trim($request->nama_toko) : null,
            'jumlah'     => $jumlah,
            'qty'        => $qty,
        ]);

        $request->validate([
            'tanggal'    => 'required|date',
            'keterangan' => 'required|string|max:255',
            'nama_toko'  => 'nullable|string|max:150',
            'jumlah'     => 'required|numeric|min:0.01',
            'qty'        => 'nullable|numeric|min:0.01',
            'id_satuan'  => 'nullable|exists:satuans,id_satuan',
        ]);

        $kasKecil->update([
            'tanggal'    => $request->tanggal,
            'keterangan' => $request->keterangan,
            'nama_toko'  => $request->nama_toko,
            'jumlah'     => $request->jumlah,
            'qty'        => $request->qty,
            'id_satuan'  => $request->id_satuan,
        ]);

        return redirect()->route('kas-kecil.index')->with('success', 'Catatan pengeluaran kas kecil berhasil diperbarui!');
    }

    /**
     * Hapus data kas kecil.
     */
    public function destroy($id)
    {
        $kasKecil = KasKecil::findOrFail($id);
        $kasKecil->delete();

        return redirect()->route('kas-kecil.index')->with('success', 'Catatan pengeluaran kas kecil berhasil dihapus!');
    }

    /**
     * Export Laporan Kas Kecil ke format Excel (.xls) berdasarkan filter tanggal & pencarian.
     */
    public function exportExcel(Request $request)
    {
        $query = KasKecil::with('satuan');

        $tglMulai = $request->input('tgl_mulai');
        $tglSelesai = $request->input('tgl_selesai');
        $search = $request->input('search');

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('keterangan', 'like', "%{$search}%")
                  ->orWhere('nama_toko', 'like', "%{$search}%");
            });
        }

        if ($tglMulai && $tglSelesai) {
            $query->whereBetween('tanggal', [$tglMulai, $tglSelesai]);
        } elseif ($tglMulai) {
            $query->where('tanggal', '>=', $tglMulai);
        } elseif ($tglSelesai) {
            $query->where('tanggal', '<=', $tglSelesai);
        }

        $kasKecils = $query->orderBy('tanggal', 'asc')->orderBy('id_kas', 'asc')->get();
        $totalPengeluaran = $kasKecils->sum('jumlah');

        $filename = 'Laporan_Kas_Kecil_' . ($tglMulai ? Carbon::parse($tglMulai)->format('Ymd') : 'Awal') . '_sd_' . ($tglSelesai ? Carbon::parse($tglSelesai)->format('Ymd') : 'Akhir') . '.xls';

        header("Content-Type: application/vnd.ms-excel; charset=utf-8");
        header("Content-Disposition: attachment; filename=\"$filename\"");
        header("Pragma: no-cache");
        header("Expires: 0");

        $tglAwalText = $tglMulai ? Carbon::parse($tglMulai)->format('d/m/Y') : 'Semua Awal';
        $tglAkhirText = $tglSelesai ? Carbon::parse($tglSelesai)->format('d/m/Y') : 'Semua Akhir';

        echo '<table border="1" style="border-collapse: collapse;">';
        echo '<tr><th colspan="6" style="font-size: 18px; font-weight: bold; text-align: center; color: #000000; font-family: Arial; border: none;">SPPG PUNGGUR BESAR</th></tr>';
        echo '<tr><th colspan="6" style="font-size: 15px; font-weight: bold; text-align: center; color: #000000; font-family: Arial; border: none;">LAPORAN PENGELUARAN KAS KECIL</th></tr>';
        echo '<tr><th colspan="6" style="font-size: 12px; text-align: center; font-family: Arial; font-weight: bold; border: none;">Periode : ' . $tglAwalText . ' s.d. ' . $tglAkhirText . '</th></tr>';
        echo '<tr><td colspan="6" style="border: none;"></td></tr>';
        
        echo '<tr style="color: #ffffff; font-weight: bold; font-family: Arial; text-align: center; font-size: 12px;">';
        echo '<th style="padding: 8px; width: 50px; background-color: #28a745; color: #ffffff; border: 1px solid #000000;">No</th>';
        echo '<th style="padding: 8px; width: 120px; background-color: #28a745; color: #ffffff; border: 1px solid #000000;">Tanggal</th>';
        echo '<th style="padding: 8px; width: 250px; background-color: #28a745; color: #ffffff; border: 1px solid #000000; text-align: left;">Nama Barang</th>';
        echo '<th style="padding: 8px; width: 200px; background-color: #28a745; color: #ffffff; border: 1px solid #000000; text-align: left;">Nama Warung / Toko</th>';
        echo '<th style="padding: 8px; width: 120px; background-color: #28a745; color: #ffffff; border: 1px solid #000000;">Qty / Satuan</th>';
        echo '<th style="padding: 8px; width: 150px; background-color: #28a745; color: #ffffff; border: 1px solid #000000;">Jumlah (Rp)</th>';
        echo '</tr>';

        foreach ($kasKecils as $idx => $item) {
            $qtyText = $item->qty ? number_format($item->qty, $item->qty == floor($item->qty) ? 0 : 2, ',', '.') . ' ' . ($item->satuan->nama_satuan ?? '') : '-';
            
            echo '<tr style="font-family: Arial; font-size: 11px;">';
            echo '<td style="text-align: center; padding: 6px; border: 1px solid #000000;">' . ($idx + 1) . '</td>';
            echo '<td style="text-align: center; padding: 6px; border: 1px solid #000000;">' . Carbon::parse($item->tanggal)->format('d/m/Y') . '</td>';
            echo '<td style="text-align: left; padding: 6px; border: 1px solid #000000;">' . htmlspecialchars($item->keterangan) . '</td>';
            echo '<td style="text-align: left; padding: 6px; border: 1px solid #000000;">' . htmlspecialchars($item->nama_toko ?? '-') . '</td>';
            echo '<td style="text-align: center; padding: 6px; border: 1px solid #000000;">' . htmlspecialchars($qtyText) . '</td>';
            echo '<td style="text-align: right; padding: 6px; border: 1px solid #000000;">Rp ' . number_format($item->jumlah, 0, ',', '.') . '</td>';
            echo '</tr>';
        }

        echo '<tr style="font-weight: bold; font-family: Arial; font-size: 12px;">';
        echo '<td colspan="5" style="text-align: right; padding: 8px; border: 1px solid #000000; background-color: #e9ecef;">TOTAL PENGELUARAN:</td>';
        echo '<td style="text-align: right; padding: 8px; border: 1px solid #000000; background-color: #e9ecef;">Rp ' . number_format($totalPengeluaran, 0, ',', '.') . '</td>';
        echo '</tr>';

        echo '</table>';
        exit;
    }
}
