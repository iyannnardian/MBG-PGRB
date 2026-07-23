<!-- Modal Tambah Kas Kecil -->
<div class="modal fade" id="modalTambah" tabindex="-1" role="dialog" aria-labelledby="modalTambahLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow" style="border-radius: 12px;">
            <div class="modal-header bg-primary text-white" style="border-top-left-radius: 12px; border-top-right-radius: 12px;">
                <h5 class="modal-title font-weight-bold" id="modalTambahLabel"><i class="fas fa-plus-circle mr-2"></i>Catat Pengeluaran Kas Kecil</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="{{ route('kas-kecil.store') }}" method="POST" id="formTambahKasKecil">
                @csrf
                <div class="modal-body p-4">
                    <div class="form-group mb-3" style="max-width: 300px;">
                        <label for="tanggal_kas" class="font-weight-bold">Tanggal Pengeluaran <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal" id="tanggal_kas" class="form-control" value="{{ date('Y-m-d') }}" required style="border-radius: 8px;">
                    </div>

                    <label class="font-weight-bold text-secondary mt-2 mb-2" style="font-size: 13px;">Daftar Pengeluaran / Belanja</label>
                    <div class="table-responsive">
                        <table class="table table-borderless table-sm align-middle mb-2">
                            <thead style="background-color: #fafafa; border-bottom: 1px solid #f0f0f0;">
                                <tr>
                                    <th style="width: 30%; font-size: 11px; text-transform: uppercase; color: #8c8c8c; padding: 6px 5px;">NAMA BARANG</th>
                                    <th style="width: 22%; font-size: 11px; text-transform: uppercase; color: #8c8c8c; padding: 6px 5px;">NAMA WARUNG / TOKO</th>
                                    <th style="width: 12%; font-size: 11px; text-transform: uppercase; color: #8c8c8c; padding: 6px 5px;">QTY</th>
                                    <th style="width: 14%; font-size: 11px; text-transform: uppercase; color: #8c8c8c; padding: 6px 5px;">SATUAN</th>
                                    <th style="width: 18%; font-size: 11px; text-transform: uppercase; color: #8c8c8c; padding: 6px 5px;">JUMLAH (RP)</th>
                                    <th style="width: 4%; padding: 6px 5px;"></th>
                                </tr>
                            </thead>
                            <tbody id="containerBarisKas">
                                <tr class="baris-kas">
                                    <td style="padding: 4px;">
                                        <input type="text" name="items[0][keterangan]" class="form-control form-control-sm" placeholder="Nama barang..." required style="border-radius: 6px;">
                                    </td>
                                    <td style="padding: 4px;">
                                        <input type="text" name="items[0][nama_toko]" class="form-control form-control-sm" placeholder="Warung / toko..." style="border-radius: 6px;">
                                    </td>
                                    <td style="padding: 4px;">
                                        <input type="text" inputmode="numeric" name="items[0][qty]" class="form-control form-control-sm input-number-dot" placeholder="Qty..." style="border-radius: 6px;" autocomplete="off">
                                    </td>
                                    <td style="padding: 4px;">
                                        <select name="items[0][id_satuan]" class="form-control form-control-sm" style="border-radius: 6px;">
                                            <option value="">-- Satuan --</option>
                                            @foreach($satuans as $s)
                                                <option value="{{ $s->id_satuan }}">{{ $s->nama_satuan }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td style="padding: 4px;">
                                        <div class="input-group input-group-sm">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text bg-light font-weight-bold" style="font-size: 11px;">Rp</span>
                                            </div>
                                            <input type="text" inputmode="numeric" name="items[0][jumlah]" class="form-control form-control-sm font-weight-bold text-primary input-number-dot input-jumlah-item" placeholder="0" required style="border-radius: 0 6px 6px 0;" autocomplete="off">
                                        </div>
                                    </td>
                                    <td class="text-center align-middle" style="padding: 4px;">
                                        <button type="button" class="btn btn-link text-danger p-0 btn-hapus-baris-kas" title="Hapus Baris" style="font-size: 18px; text-decoration: none;">&times;</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <button type="button" class="btn btn-light border text-primary font-weight-bold btn-sm px-3" id="btnTambahBarisKas" style="border-radius: 8px; font-size: 13px;">
                            <i class="fas fa-plus mr-1"></i> Tambah Baris Pengeluaran
                        </button>
                        <div class="bg-light px-3 py-2 border" style="border-radius: 8px;">
                            <span class="text-secondary font-weight-bold mr-2" style="font-size: 13px;">Total Pengeluaran:</span>
                            <span class="text-primary font-weight-bold" style="font-size: 16px;" id="totalAkumulasiKas">Rp 0</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light" style="border-bottom-left-radius: 12px; border-bottom-right-radius: 12px;">
                    <button type="button" class="btn btn-secondary font-weight-bold" data-dismiss="modal" style="border-radius: 6px;">Batal</button>
                    <button type="submit" class="btn btn-primary font-weight-bold" style="border-radius: 6px;"><i class="fas fa-save mr-1"></i> Simpan Semua Pengeluaran</button>
                </div>
            </form>
        </div>
    </div>
</div>
