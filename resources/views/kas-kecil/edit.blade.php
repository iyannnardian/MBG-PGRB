<!-- Modal Edit Kas Kecil -->
<div class="modal fade" id="modalEdit" tabindex="-1" role="dialog" aria-labelledby="modalEditLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow" style="border-radius: 12px;">
            <div class="modal-header bg-primary text-white" style="border-top-left-radius: 12px; border-top-right-radius: 12px;">
                <h5 class="modal-title font-weight-bold" id="modalEditLabel"><i class="fas fa-edit mr-2"></i>Edit Pengeluaran</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formEditKasKecil" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label for="edit_tanggal" class="font-weight-bold">Tanggal <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal" id="edit_tanggal" class="form-control" required style="border-radius: 8px;">
                    </div>
                    <div class="form-group mb-3">
                        <label for="edit_keterangan" class="font-weight-bold">Nama Barang <span class="text-danger">*</span></label>
                        <input type="text" name="keterangan" id="edit_keterangan" class="form-control" required max="255" style="border-radius: 8px;">
                    </div>
                    <div class="form-group mb-3">
                        <label for="edit_nama_toko" class="font-weight-bold">Nama Warung / Toko (Opsional)</label>
                        <input type="text" name="nama_toko" id="edit_nama_toko" class="form-control" max="150" style="border-radius: 8px;">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="edit_qty" class="font-weight-bold">Quantity (Opsional)</label>
                                <input type="text" inputmode="numeric" name="qty" id="edit_qty" class="form-control input-number-dot" style="border-radius: 8px;" autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="edit_id_satuan" class="font-weight-bold">Satuan (Opsional)</label>
                                <select name="id_satuan" id="edit_id_satuan" class="form-control" style="border-radius: 8px;">
                                    <option value="">-- Pilih Satuan --</option>
                                    @foreach($satuans as $s)
                                        <option value="{{ $s->id_satuan }}">{{ $s->nama_satuan }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label for="edit_jumlah" class="font-weight-bold">Total Pengeluaran (Rp) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-light font-weight-bold">Rp</span>
                            </div>
                            <input type="text" inputmode="numeric" name="jumlah" id="edit_jumlah" class="form-control form-control-lg text-primary font-weight-bold input-number-dot" required autocomplete="off">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light" style="border-bottom-left-radius: 12px; border-bottom-right-radius: 12px;">
                    <button type="button" class="btn btn-secondary font-weight-bold" data-dismiss="modal" style="border-radius: 6px;">Batal</button>
                    <button type="submit" class="btn btn-primary font-weight-bold" style="border-radius: 6px;"><i class="fas fa-save mr-1"></i> Update Data</button>
                </div>
            </form>
        </div>
    </div>
</div>
