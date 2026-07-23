<!-- Modal Tambah Limbah -->
<div class="modal fade" id="modalTambah" tabindex="-1" role="dialog" aria-labelledby="modalTambahLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow" style="border-radius: 12px;">
            <div class="modal-header bg-success text-white" style="border-top-left-radius: 12px; border-top-right-radius: 12px;">
                <h5 class="modal-title font-weight-bold" id="modalTambahLabel"><i class="fas fa-plus-circle mr-2"></i>Catat Data Limbah Dapur</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="{{ route('limbah.store') }}" method="POST" id="formTambahLimbah">
                @csrf
                <div class="modal-body p-4">
                    <div class="form-group mb-3" style="max-width: 300px;">
                        <label for="tanggal_limbah" class="font-weight-bold">Tanggal Pencatatan <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal" id="tanggal_limbah" class="form-control" value="{{ date('Y-m-d') }}" required style="border-radius: 8px;">
                    </div>

                    <label class="font-weight-bold text-secondary mt-2 mb-2" style="font-size: 13px;">Daftar Limbah Dapur</label>
                    <div class="table-responsive">
                        <table class="table table-borderless table-sm align-middle mb-2">
                            <thead style="background-color: #fafafa; border-bottom: 1px solid #f0f0f0;">
                                <tr>
                                    <th style="width: 45%; font-size: 12px; text-transform: uppercase; color: #8c8c8c; padding: 6px 5px;">NAMA LIMBAH</th>
                                    <th style="width: 25%; font-size: 12px; text-transform: uppercase; color: #8c8c8c; padding: 6px 5px;">BERAT (KG)</th>
                                    <th style="width: 25%; font-size: 12px; text-transform: uppercase; color: #8c8c8c; padding: 6px 5px;">KETERANGAN</th>
                                    <th style="width: 5%; padding: 6px 5px;"></th>
                                </tr>
                            </thead>
                            <tbody id="containerBarisLimbah">
                                <tr class="baris-limbah">
                                    <td style="padding: 4px;">
                                        <input type="text" name="items[0][nama_limbah]" class="form-control form-control-sm" placeholder="Nama limbah..." required style="border-radius: 6px;">
                                    </td>
                                    <td style="padding: 4px;">
                                        <div class="input-group input-group-sm">
                                            <input type="number" step="0.01" min="0.01" name="items[0][berat]" class="form-control" placeholder="0.00" required style="border-radius: 6px 0 0 6px;">
                                            <div class="input-group-append">
                                                <span class="input-group-text bg-light font-weight-bold px-2" style="border-radius: 0 6px 6px 0; font-size: 11px;">Kg</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td style="padding: 4px;">
                                        <input type="text" name="items[0][keterangan]" class="form-control form-control-sm" placeholder="Catatan opsional..." style="border-radius: 6px;">
                                    </td>
                                    <td class="text-center align-middle" style="padding: 4px;">
                                        <button type="button" class="btn btn-link text-danger p-0 btn-hapus-baris-limbah" title="Hapus Baris" style="font-size: 18px; text-decoration: none;">&times;</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-2">
                        <button type="button" class="btn btn-light border text-success font-weight-bold btn-sm px-3" id="btnTambahBarisLimbah" style="border-radius: 8px; font-size: 13px;">
                            <i class="fas fa-plus mr-1"></i> Tambah Baris Limbah
                        </button>
                    </div>
                </div>
                <div class="modal-footer bg-light" style="border-bottom-left-radius: 12px; border-bottom-right-radius: 12px;">
                    <button type="button" class="btn btn-secondary font-weight-bold" data-dismiss="modal" style="border-radius: 6px;">Batal</button>
                    <button type="submit" class="btn btn-success font-weight-bold" style="border-radius: 6px;"><i class="fas fa-save mr-1"></i> Simpan Semua Limbah</button>
                </div>
            </form>
        </div>
    </div>
</div>
