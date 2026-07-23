<!-- Modal Edit Limbah -->
<div class="modal fade" id="modalEdit" tabindex="-1" role="dialog" aria-labelledby="modalEditLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow" style="border-radius: 12px;">
            <div class="modal-header bg-warning text-white" style="border-top-left-radius: 12px; border-top-right-radius: 12px;">
                <h5 class="modal-title font-weight-bold" id="modalEditLabel"><i class="fas fa-edit mr-2"></i>Edit Data Limbah</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formEditLimbah" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label for="edit_tanggal" class="font-weight-bold">Tanggal Pencatatan <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal" id="edit_tanggal" class="form-control" required>
                    </div>
                    <div class="form-group mb-3">
                        <label for="edit_nama_limbah" class="font-weight-bold">Nama Limbah <span class="text-danger">*</span></label>
                        <input type="text" name="nama_limbah" id="edit_nama_limbah" class="form-control" required max="150">
                    </div>
                    <div class="form-group mb-3">
                        <label for="edit_berat" class="font-weight-bold">Berat (Kg) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" step="0.01" name="berat" id="edit_berat" class="form-control" required min="0.01">
                            <div class="input-group-append">
                                <span class="input-group-text bg-light font-weight-bold">Kg</span>
                            </div>
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label for="edit_keterangan" class="font-weight-bold">Keterangan (Opsional)</label>
                        <textarea name="keterangan" id="edit_keterangan" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light" style="border-bottom-left-radius: 12px; border-bottom-right-radius: 12px;">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning text-white"><i class="fas fa-save mr-1"></i> Update Data</button>
                </div>
            </form>
        </div>
    </div>
</div>
