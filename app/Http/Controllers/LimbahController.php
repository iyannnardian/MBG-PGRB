<?php

namespace App\Http\Controllers;

use App\Models\Limbah;
use Illuminate\Http\Request;
use Carbon\Carbon;

class LimbahController extends Controller
{
    /**
     * Tampilkan daftar data limbah.
     */
    public function index(Request $request)
    {
        $query = Limbah::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('nama_limbah', 'like', "%{$search}%")
                  ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }

        if ($request->filled('tgl_mulai') && $request->filled('tgl_selesai')) {
            $query->whereBetween('tanggal', [$request->tgl_mulai, $request->tgl_selesai]);
        } elseif ($request->filled('tgl_mulai')) {
            $query->where('tanggal', '>=', $request->tgl_mulai);
        } elseif ($request->filled('tgl_selesai')) {
            $query->where('tanggal', '<=', $request->tgl_selesai);
        }

        $limbahs = $query->orderBy('tanggal', 'desc')->orderBy('id_limbah', 'desc')->get();
        $totalBerat = $limbahs->sum('berat');

        return view('limbah.index', compact('limbahs', 'totalBerat'));
    }

    /**
     * Simpan data limbah baru (bisa multi-item sekaligus).
     */
    public function store(Request $request)
    {
        $request->validate([
            'tanggal' => 'required|date',
        ], [
            'tanggal.required' => 'Tanggal pencatatan wajib diisi.',
            'tanggal.date'     => 'Format tanggal tidak valid.',
        ]);

        $tanggal = $request->tanggal;
        $count = 0;

        if ($request->has('items') && is_array($request->items)) {
            $items = $request->items;
            
            // Clean & sanitize each item
            foreach ($items as $idx => $item) {
                $berat = isset($item['berat']) ? str_replace('.', '', str_replace(',', '.', $item['berat'])) : null;
                $items[$idx]['nama_limbah'] = isset($item['nama_limbah']) ? trim($item['nama_limbah']) : '';
                $items[$idx]['berat']       = $berat;
                $items[$idx]['keterangan']  = isset($item['keterangan']) && trim($item['keterangan']) !== '' ? trim($item['keterangan']) : null;
            }

            $request->merge(['items' => $items]);

            $request->validate([
                'items'               => 'required|array|min:1',
                'items.*.nama_limbah' => 'required|string|max:150',
                'items.*.berat'       => 'required|numeric|min:0.01',
                'items.*.keterangan'  => 'nullable|string|max:500',
            ], [
                'items.*.nama_limbah.required' => 'Nama limbah wajib diisi.',
                'items.*.nama_limbah.max'      => 'Nama limbah maksimal 150 karakter.',
                'items.*.berat.required'       => 'Berat limbah wajib diisi.',
                'items.*.berat.numeric'        => 'Berat limbah harus berupa angka.',
                'items.*.berat.min'            => 'Berat limbah minimal 0.01 Kg.',
            ]);

            foreach ($request->items as $item) {
                Limbah::create([
                    'tanggal'     => $tanggal,
                    'nama_limbah' => $item['nama_limbah'],
                    'berat'       => $item['berat'],
                    'satuan'      => 'Kg',
                    'keterangan'  => $item['keterangan'] ?? null,
                ]);
                $count++;
            }
        } else {
            // Single item fallback
            $berat = $request->berat ? str_replace('.', '', str_replace(',', '.', $request->berat)) : null;
            $request->merge([
                'nama_limbah' => trim($request->nama_limbah ?? ''),
                'berat'       => $berat,
                'keterangan'  => $request->keterangan ? trim($request->keterangan) : null,
            ]);

            $request->validate([
                'nama_limbah' => 'required|string|max:150',
                'berat'       => 'required|numeric|min:0.01',
                'keterangan'  => 'nullable|string|max:500',
            ]);

            Limbah::create([
                'tanggal'     => $tanggal,
                'nama_limbah' => $request->nama_limbah,
                'berat'       => $request->berat,
                'satuan'      => 'Kg',
                'keterangan'  => $request->keterangan,
            ]);
            $count = 1;
        }

        return redirect()->route('limbah.index')->with('success', "{$count} data limbah berhasil ditambahkan!");
    }

    /**
     * Update data limbah.
     */
    public function update(Request $request, $id)
    {
        $limbah = Limbah::findOrFail($id);

        $request->merge([
            'nama_limbah' => trim($request->nama_limbah ?? ''),
            'keterangan' => $request->keterangan ? trim($request->keterangan) : null,
        ]);

        $request->validate([
            'nama_limbah' => 'required|string|max:150',
            'berat'       => 'required|numeric|min:0.01',
            'tanggal'     => 'required|date',
            'keterangan'  => 'nullable|string|max:500',
        ], [
            'nama_limbah.required' => 'Nama limbah wajib diisi.',
            'nama_limbah.max'      => 'Nama limbah maksimal 150 karakter.',
            'berat.required'       => 'Berat limbah wajib diisi.',
            'berat.numeric'        => 'Berat limbah harus berupa angka.',
            'berat.min'            => 'Berat limbah minimal 0.01 Kg.',
            'tanggal.required'     => 'Tanggal pencatatan wajib diisi.',
            'tanggal.date'         => 'Format tanggal tidak valid.',
            'keterangan.max'       => 'Keterangan maksimal 500 karakter.',
        ]);

        $limbah->update([
            'nama_limbah' => $request->nama_limbah,
            'berat'       => $request->berat,
            'tanggal'     => $request->tanggal,
            'keterangan'  => $request->keterangan,
        ]);

        return redirect()->route('limbah.index')->with('success', 'Data limbah berhasil diperbarui!');
    }

    /**
     * Hapus data limbah.
     */
    public function destroy($id)
    {
        $limbah = Limbah::findOrFail($id);
        $limbah->delete();

        return redirect()->route('limbah.index')->with('success', 'Data limbah berhasil dihapus!');
    }

    /**
     * Export Laporan Limbah ke format Excel (.xls) berdasarkan filter tanggal & pencarian.
     */
    public function exportExcel(Request $request)
    {
        $query = Limbah::query();

        $tglMulai = $request->input('tgl_mulai');
        $tglSelesai = $request->input('tgl_selesai');
        $search = $request->input('search');

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('nama_limbah', 'like', "%{$search}%")
                  ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }

        if ($tglMulai && $tglSelesai) {
            $query->whereBetween('tanggal', [$tglMulai, $tglSelesai]);
        } elseif ($tglMulai) {
            $query->where('tanggal', '>=', $tglMulai);
        } elseif ($tglSelesai) {
            $query->where('tanggal', '<=', $tglSelesai);
        }

        $limbahs = $query->orderBy('tanggal', 'asc')->orderBy('id_limbah', 'asc')->get();
        $totalBerat = $limbahs->sum('berat');

        $filename = 'Laporan_Data_Limbah_' . ($tglMulai ? Carbon::parse($tglMulai)->format('Ymd') : 'Awal') . '_sd_' . ($tglSelesai ? Carbon::parse($tglSelesai)->format('Ymd') : 'Akhir') . '.xls';

        header("Content-Type: application/vnd.ms-excel; charset=utf-8");
        header("Content-Disposition: attachment; filename=\"$filename\"");
        header("Pragma: no-cache");
        header("Expires: 0");

        $tglAwalText = $tglMulai ? Carbon::parse($tglMulai)->format('d/m/Y') : 'Semua Awal';
        $tglAkhirText = $tglSelesai ? Carbon::parse($tglSelesai)->format('d/m/Y') : 'Semua Akhir';

        echo '<table border="1" style="border-collapse: collapse;">';
        echo '<tr><th colspan="5" style="font-size: 18px; font-weight: bold; text-align: center; color: #000000; font-family: Arial; border: none;">SPPG PUNGGUR BESAR</th></tr>';
        echo '<tr><th colspan="5" style="font-size: 15px; font-weight: bold; text-align: center; color: #000000; font-family: Arial; border: none;">LAPORAN DATA LIMBAH DAPUR</th></tr>';
        echo '<tr><th colspan="5" style="font-size: 12px; text-align: center; font-family: Arial; font-weight: bold; border: none;">Periode : ' . $tglAwalText . ' s.d. ' . $tglAkhirText . '</th></tr>';
        echo '<tr><td colspan="5" style="border: none;"></td></tr>';
        
        echo '<tr style="color: #ffffff; font-weight: bold; font-family: Arial; text-align: center; font-size: 12px;">';
        echo '<th style="padding: 8px; width: 50px; background-color: #28a745; color: #ffffff; border: 1px solid #000000;">No</th>';
        echo '<th style="padding: 8px; width: 120px; background-color: #28a745; color: #ffffff; border: 1px solid #000000;">Tanggal</th>';
        echo '<th style="padding: 8px; width: 250px; background-color: #28a745; color: #ffffff; border: 1px solid #000000; text-align: left;">Nama Limbah</th>';
        echo '<th style="padding: 8px; width: 120px; background-color: #28a745; color: #ffffff; border: 1px solid #000000;">Berat (Kg)</th>';
        echo '<th style="padding: 8px; width: 250px; background-color: #28a745; color: #ffffff; border: 1px solid #000000; text-align: left;">Keterangan</th>';
        echo '</tr>';

        foreach ($limbahs as $idx => $item) {
            echo '<tr style="font-family: Arial; font-size: 11px;">';
            echo '<td style="text-align: center; padding: 6px; border: 1px solid #000000;">' . ($idx + 1) . '</td>';
            echo '<td style="text-align: center; padding: 6px; border: 1px solid #000000;">' . Carbon::parse($item->tanggal)->format('d/m/Y') . '</td>';
            echo '<td style="text-align: left; padding: 6px; border: 1px solid #000000;">' . htmlspecialchars($item->nama_limbah) . '</td>';
            echo '<td style="text-align: right; padding: 6px; border: 1px solid #000000;">' . number_format($item->berat, 2, ',', '.') . ' Kg</td>';
            echo '<td style="text-align: left; padding: 6px; border: 1px solid #000000;">' . htmlspecialchars($item->keterangan ?? '-') . '</td>';
            echo '</tr>';
        }

        echo '<tr style="font-weight: bold; font-family: Arial; font-size: 12px;">';
        echo '<td colspan="3" style="text-align: right; padding: 8px; border: 1px solid #000000; background-color: #e9ecef;">TOTAL BERAT LIMBAH:</td>';
        echo '<td style="text-align: right; padding: 8px; border: 1px solid #000000; background-color: #e9ecef;">' . number_format($totalBerat, 2, ',', '.') . ' Kg</td>';
        echo '<td style="border: 1px solid #000000; background-color: #e9ecef;"></td>';
        echo '</tr>';

        echo '</table>';
        exit;
    }
}
