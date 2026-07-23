<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Barang;
use App\Models\Supplier;
use App\Models\Pembelian;
use App\Models\PembelianDetail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BarangMasukController extends Controller
{
    private function checkAccess()
    {
        if (Auth::check() && strtolower(Auth::user()->role ?? '') === 'kepala dapur') {
            abort(403, 'Akses ditolak. Peran Kepala Dapur tidak memiliki wewenang untuk transaksi ini.');
        }
    }

    public function index(Request $request)
    {
        // Ensure default suppliers exist
        if (Supplier::count() === 0) {
            Supplier::create([
                'nama_supplier' => 'PT. Distributor Sembako Utama',
                'alamat' => 'Jl. Raya Industri No. 10, Jakarta'
            ]);
            Supplier::create([
                'nama_supplier' => 'CV. Pangan Makmur Abadi',
                'alamat' => 'Jl. Kemitraan No. 25, Bandung'
            ]);
        }

        $suppliers = Supplier::all();
        $barangs = Barang::with(['satuan', 'subKategori.kategori'])->orderBy('kode_barang', 'asc')->get();

        $tanggalAwal = $request->input('tanggal_awal');
        $tanggalAkhir = $request->input('tanggal_akhir');
        $statusFilter = $request->input('status');
        $supplierFilter = $request->input('id_supplier');

        $query = Pembelian::with(['supplier', 'details.barang.satuan']);

        if ($tanggalAwal) {
            $query->where('tgl_faktur', '>=', $tanggalAwal);
        }
        if ($tanggalAkhir) {
            $query->where('tgl_faktur', '<=', $tanggalAkhir);
        }
        if ($statusFilter && $statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }
        if ($supplierFilter && $supplierFilter !== 'all') {
            $query->where('id_supplier', $supplierFilter);
        }

        $transaksis = $query->orderBy('tgl_faktur', 'desc')
                            ->orderBy('id_pembelian', 'desc')
                            ->get();

        $autoNoFaktur = '';

        return view('barang-masuk.index', compact(
            'barangs',
            'suppliers',
            'transaksis',
            'tanggalAwal',
            'tanggalAkhir',
            'statusFilter',
            'supplierFilter',
            'autoNoFaktur'
        ));
    }

    public function show($id)
    {
        $pembelian = Pembelian::with(['supplier', 'details.barang.satuan'])->findOrFail($id);
        return response()->json($pembelian);
    }

    public function store(Request $request)
    {
        $this->checkAccess();

        $request->validate([
            'no_faktur' => 'required|string|max:50|unique:pembelians,no_faktur',
            'id_supplier' => 'required|exists:suppliers,id_supplier',
            'tgl_faktur' => 'required|date',
            'tgl_terima' => 'required|date',
            'status' => 'required|in:Draft,Diterima,Batal',
            'foto_struk' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'items' => 'required|array|min:1',
            'items.*.id_barang' => 'required|exists:barangs,id_barang',
            'items.*.qty' => 'required|numeric|min:0.01',
            'items.*.harga' => 'required|numeric|min:0',
        ], [
            'no_faktur.required' => 'Nomor Faktur wajib diisi.',
            'no_faktur.unique' => 'Nomor Faktur sudah terdaftar dalam sistem.',
            'id_supplier.required' => 'Supplier wajib dipilih.',
            'id_supplier.exists' => 'Supplier tidak valid.',
            'tgl_faktur.required' => 'Tanggal Faktur wajib diisi.',
            'tgl_terima.required' => 'Tanggal Terima wajib diisi.',
            'status.required' => 'Status pembelian wajib dipilih.',
            'foto_struk.image' => 'File foto struk harus berupa gambar.',
            'foto_struk.mimes' => 'Format foto struk harus jpeg, png, jpg, atau webp.',
            'foto_struk.max' => 'Ukuran foto struk maksimal 4 MB.',
            'items.required' => 'Minimal 1 barang harus dimasukkan ke dalam daftar pembelian.',
            'items.min' => 'Minimal 1 barang harus dimasukkan ke dalam daftar pembelian.',
            'items.*.id_barang.required' => 'Barang wajib dipilih.',
            'items.*.qty.required' => 'Jumlah barang (qty) wajib diisi.',
            'items.*.qty.min' => 'Jumlah barang minimal 0.01.',
            'items.*.harga.required' => 'Harga beli barang wajib diisi.',
        ]);

        $status = $request->input('status', 'Draft');

        $fotoStrukPath = null;
        if ($request->hasFile('foto_struk')) {
            $file = $request->file('foto_struk');
            $filename = 'struk_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/struk'), $filename);
            $fotoStrukPath = 'uploads/struk/' . $filename;
        }

        DB::transaction(function () use ($request, $status, $fotoStrukPath) {
            $totalBelanja = 0;

            $pembelian = Pembelian::create([
                'no_faktur' => $request->no_faktur,
                'id_supplier' => $request->id_supplier,
                'tgl_faktur' => $request->tgl_faktur,
                'tgl_terima' => $request->tgl_terima,
                'status' => $status,
                'foto_struk' => $fotoStrukPath,
                'total_belanja' => 0,
            ]);

            $hasQtyTerimaColumn = \Illuminate\Support\Facades\Schema::hasColumn('pembelian_details', 'qty_terima');

            foreach ($request->items as $item) {
                $qtyTerima = ($status === 'Diterima' && isset($item['qty_terima']) && $item['qty_terima'] !== '') ? $item['qty_terima'] : ($status === 'Diterima' ? $item['qty'] : null);
                $qtyForSubtotal = $qtyTerima !== null ? $qtyTerima : $item['qty'];
                $subtotal = $qtyForSubtotal * $item['harga'];
                $totalBelanja += $subtotal;

                $detailData = [
                    'id_pembelian' => $pembelian->id_pembelian,
                    'id_barang' => $item['id_barang'],
                    'qty' => $item['qty'],
                    'harga' => $item['harga'],
                    'subtotal' => $subtotal,
                ];
                if ($hasQtyTerimaColumn) {
                    $detailData['qty_terima'] = $qtyTerima;
                }

                PembelianDetail::create($detailData);


            }

            $pembelian->update(['total_belanja' => $totalBelanja]);
        });

        $statusMsg = $status === 'Diterima' 
            ? 'dan stok barang otomatis bertambah (Barang Masuk)!' 
            : ($status === 'Draft' ? 'sebagai Draf!' : 'dengan status Dibatalkan!');

        return redirect()->route('barang-masuk.index')->with('success', "Transaksi Pembelian No. Faktur {$request->no_faktur} berhasil disimpan {$statusMsg}");
    }

    public function updateStatus(Request $request, $id)
    {
        $this->checkAccess();

        $request->validate([
            'status' => 'required|in:Draft,Diterima,Batal',
            'foto_struk' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
        ]);

        $pembelian = Pembelian::with('details.barang')->findOrFail($id);
        $oldStatus = $pembelian->status;
        $newStatus = $request->status;

        $fotoStrukPath = $pembelian->foto_struk;
        if ($request->hasFile('foto_struk')) {
            if ($pembelian->foto_struk && file_exists(public_path($pembelian->foto_struk))) {
                @unlink(public_path($pembelian->foto_struk));
            }
            $file = $request->file('foto_struk');
            $filename = 'struk_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/struk'), $filename);
            $fotoStrukPath = 'uploads/struk/' . $filename;
        }

        if ($oldStatus === $newStatus && !$request->has('items') && !$request->hasFile('foto_struk')) {
            return redirect()->route('barang-masuk.index');
        }

        if ($oldStatus === 'Diterima' && in_array($newStatus, ['Draft', 'Batal'])) {
            foreach ($pembelian->details as $detail) {
                $barang = $detail->barang;
                if ($barang) {
                    $currentStok = $barang->stok;
                    $effectiveQty = $detail->qty_terima !== null ? $detail->qty_terima : $detail->qty;
                    if (($currentStok - $effectiveQty) < 0) {
                        return redirect()->route('barang-masuk.index')->with('error', "Gagal mengubah status! Pengurangan stok barang '{$barang->nama_barang}' sebanyak {$effectiveQty} akan menyebabkan stok menjadi negatif (stok saat ini: {$currentStok}).");
                    }
                }
            }
        }

        $overReceived = [];
        $underReceived = [];

        DB::transaction(function () use ($pembelian, $newStatus, $request, $fotoStrukPath, &$overReceived, &$underReceived) {
            $pembelianData = [
                'status' => $newStatus,
                'foto_struk' => $fotoStrukPath
            ];

            if ($newStatus === 'Diterima') {
                $totalBelanja = 0;
                $itemInputs = $request->input('items', []);
                $hasQtyTerimaColumn = \Illuminate\Support\Facades\Schema::hasColumn('pembelian_details', 'qty_terima');

                foreach ($pembelian->details as $detail) {
                    $idDetail = $detail->id_detail;
                    $qtyTerima = isset($itemInputs[$idDetail]['qty_terima']) && $itemInputs[$idDetail]['qty_terima'] !== ''
                        ? (float)$itemInputs[$idDetail]['qty_terima'] 
                        : ($detail->qty_terima !== null ? (float)$detail->qty_terima : (float)$detail->qty);

                    $subtotal = $qtyTerima * $detail->harga;
                    $totalBelanja += $subtotal;

                    $updateData = [
                        'subtotal' => $subtotal,
                    ];
                    if ($hasQtyTerimaColumn) {
                        $updateData['qty_terima'] = $qtyTerima;
                    }

                    $detail->update($updateData);



                    $namaBarang = $detail->barang ? $detail->barang->nama_barang : 'Barang';
                    $qtyPesan = (float)$detail->qty;
                    if ($qtyTerima > $qtyPesan) {
                        $selisih = $qtyTerima - $qtyPesan;
                        $overReceived[] = "{$namaBarang} (+{$selisih})";
                    } elseif ($qtyTerima < $qtyPesan) {
                        $selisih = $qtyPesan - $qtyTerima;
                        $underReceived[] = "{$namaBarang} (-{$selisih})";
                    }
                }

                $pembelianData['total_belanja'] = $totalBelanja;
            }

            $pembelian->update($pembelianData);
        });

        if ($newStatus === 'Diterima') {
            $msg = "Faktur {$pembelian->no_faktur} DITERIMA & stok diperbarui!";
            if (!empty($overReceived)) {
                $msg .= " ⚠️ Barang Lebih: " . implode(', ', $overReceived) . ".";
            }
            if (!empty($underReceived)) {
                $msg .= " ℹ️Di Terima Dan Barang Kurang: " . implode(', ', $underReceived) . ".";
            }
        } elseif ($newStatus === 'Batal') {
            $msg = "Status faktur {$pembelian->no_faktur} diubah menjadi DIBATALKAN. Stok yang masuk sebelumnya telah ditarik.";
        } else {
            $msg = "Status faktur {$pembelian->no_faktur} diubah menjadi DRAF.";
        }

        return redirect()->route('barang-masuk.index')->with('success', $msg);
    }

    public function update(Request $request, $id)
    {
        $this->checkAccess();

        $pembelian = Pembelian::with('details.barang')->findOrFail($id);

        $request->validate([
            'no_faktur' => 'required|string|max:50|unique:pembelians,no_faktur,' . $id . ',id_pembelian',
            'id_supplier' => 'required|exists:suppliers,id_supplier',
            'tgl_faktur' => 'required|date',
            'tgl_terima' => 'required|date',
            'status' => 'required|in:Draft,Diterima,Batal',
            'foto_struk' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'items' => 'required|array|min:1',
            'items.*.id_barang' => 'required|exists:barangs,id_barang',
            'items.*.qty' => 'required|numeric|min:0.01',
            'items.*.harga' => 'required|numeric|min:0',
        ]);

        $fotoStrukPath = $pembelian->foto_struk;
        if ($request->hasFile('foto_struk')) {
            if ($pembelian->foto_struk && file_exists(public_path($pembelian->foto_struk))) {
                @unlink(public_path($pembelian->foto_struk));
            }
            $file = $request->file('foto_struk');
            $filename = 'struk_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/struk'), $filename);
            $fotoStrukPath = 'uploads/struk/' . $filename;
        }

        if ($pembelian->status === 'Diterima') {
            foreach ($pembelian->details as $oldDetail) {
                $barang = $oldDetail->barang;
                if ($barang) {
                    $newQty = 0;
                    foreach ($request->items as $item) {
                        if ($item['id_barang'] == $oldDetail->id_barang) {
                            $newQty += $item['qty'];
                        }
                    }
                    $selisih = $oldDetail->qty - $newQty;
                    if ($selisih > 0 && ($barang->stok - $selisih) < 0) {
                        return redirect()->route('barang-masuk.index')->with('error', "Gagal memperbarui! Pengurangan jumlah barang '{$barang->nama_barang}' akan membuat stok menjadi negatif.");
                    }
                }
            }
        }

        DB::transaction(function () use ($pembelian, $request, $fotoStrukPath) {
            $pembelian->details()->delete();

            $totalBelanja = 0;
            foreach ($request->items as $item) {
                $subtotal = $item['qty'] * $item['harga'];
                $totalBelanja += $subtotal;

                PembelianDetail::create([
                    'id_pembelian' => $pembelian->id_pembelian,
                    'id_barang' => $item['id_barang'],
                    'qty' => $item['qty'],
                    'harga' => $item['harga'],
                    'subtotal' => $subtotal,
                ]);
            }

            $pembelian->update([
                'no_faktur' => $request->no_faktur,
                'id_supplier' => $request->id_supplier,
                'tgl_faktur' => $request->tgl_faktur,
                'tgl_terima' => $request->tgl_terima,
                'status' => $request->status,
                'foto_struk' => $fotoStrukPath,
                'total_belanja' => $totalBelanja,
            ]);
        });

        return redirect()->route('barang-masuk.index')->with('success', "Data transaksi pembelian No. Faktur {$pembelian->no_faktur} berhasil diperbarui!");
    }

    public function destroy($id)
    {
        $this->checkAccess();

        $pembelian = Pembelian::with('details.barang')->findOrFail($id);

        if ($pembelian->status === 'Diterima') {
            foreach ($pembelian->details as $detail) {
                $barang = $detail->barang;
                if ($barang && ($barang->stok - $detail->qty) < 0) {
                    return redirect()->route('barang-masuk.index')->with('error', "Gagal menghapus! Menghapus transaksi masuk ini akan membuat stok '{$barang->nama_barang}' menjadi negatif.");
                }
            }
        }

        $noFaktur = $pembelian->no_faktur;
        $pembelian->details()->delete();
        $pembelian->delete();

        return redirect()->route('barang-masuk.index')->with('success', "Transaksi Pembelian No. Faktur {$noFaktur} berhasil dihapus.");
    }
}
