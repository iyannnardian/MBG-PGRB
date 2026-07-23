@extends('adminlte::page')

@section('title', 'Kelola Kas Kecil - StockFlow')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h1 class="m-0 text-dark font-weight-bold" style="font-size: 26px;"><i class="fas fa-wallet mr-2"></i>Kelola Kas Kecil</h1>
            <p class="text-muted mb-0" style="font-size: 14px;">Pencatatan pengeluaran dana mendesak (Pagu Rp 5.000.000 / minggu)</p>
        </div>
        <div class="mt-md-0 mt-3">
            <button class="btn btn-primary font-weight-bold px-3 py-2 shadow-sm" data-toggle="modal" data-target="#modalTambah" style="border-radius: 6px;">
                <i class="fas fa-plus-circle mr-1"></i> Catat Pengeluaran
            </button>
        </div>
    </div>
@endsection

@section('content')
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 mb-3 shadow-sm" role="alert" style="border-radius: 6px;">
            <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 mb-3 shadow-sm" role="alert" style="border-radius: 6px;">
            <i class="fas fa-exclamation-triangle mr-2"></i> <strong>Gagal memproses data:</strong>
            <ul class="mb-0 mt-1 pl-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <!-- Cards Summary (Sisa Dana & Pengeluaran) -->
    <div class="row mb-4">
        <!-- Sisa Dana -->
        <div class="col-md-6 mb-3 mb-md-0">
            <div class="small-box {{ $sisaDana < 500000 ? 'bg-danger' : 'bg-success' }} shadow-sm" style="border-radius: 12px; overflow: hidden;">
                <div class="inner p-3">
                    <h3 class="font-weight-bold mb-1"><span style="font-size: 20px;">Rp</span> {{ number_format($sisaDana, 0, ',', '.') }}</h3>
                    <p class="font-weight-bold text-uppercase mb-0" style="font-size: 12px; letter-spacing: 0.5px;">SISA DANA MINGGU INI</p>
                    <small style="color: rgba(255, 255, 255, 0.85);">Pagu Rp {{ number_format($paguMingguan, 0, ',', '.') }} / minggu</small>
                </div>
                <div class="icon">
                    <i class="fas fa-wallet"></i>
                </div>
            </div>
        </div>

        <!-- Pengeluaran Minggu Ini -->
        <div class="col-md-6">
            <div class="small-box bg-warning text-white shadow-sm" style="border-radius: 12px; overflow: hidden; color: #fff !important;">
                <div class="inner p-3">
                    <h3 class="font-weight-bold mb-1" style="color: #fff;"><span style="font-size: 20px;">Rp</span> {{ number_format($pengeluaranMingguIni, 0, ',', '.') }}</h3>
                    <p class="font-weight-bold text-uppercase mb-0" style="font-size: 12px; letter-spacing: 0.5px; color: #fff;">PENGELUARAN MINGGU INI</p>
                    <small style="color: rgba(255, 255, 255, 0.85);">{{ \Carbon\Carbon::parse($startOfWeek)->format('d M') }} - {{ \Carbon\Carbon::parse($endOfWeek)->format('d M Y') }}</small>
                </div>
                <div class="icon">
                    <i class="fas fa-shopping-basket" style="color: rgba(255, 255, 255, 0.4);"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Form Filter Periode Laporan -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 8px;">
        <div class="card-body">
            <form action="{{ route('kas-kecil.index') }}" method="GET" class="row align-items-end">
                <div class="col-md-4 form-group mb-md-0">
                    <label for="tgl_mulai" class="font-weight-bold text-secondary" style="font-size: 14px;">Dari Tanggal</label>
                    <input type="date" class="form-control" id="tgl_mulai" name="tgl_mulai" value="{{ request('tgl_mulai') }}" style="border-radius: 6px; font-size: 14px;">
                </div>
                <div class="col-md-4 form-group mb-md-0">
                    <label for="tgl_selesai" class="font-weight-bold text-secondary" style="font-size: 14px;">Sampai Tanggal</label>
                    <input type="date" class="form-control" id="tgl_selesai" name="tgl_selesai" value="{{ request('tgl_selesai') }}" style="border-radius: 6px; font-size: 14px;">
                </div>
                <div class="col-md-4 d-flex mb-md-0">
                    <button type="submit" class="btn btn-primary font-weight-bold w-100" style="border-radius: 6px; font-size: 14px;">
                        <i class="fas fa-sync-alt mr-1"></i> Tampilkan Laporan
                    </button>
                    <a href="{{ route('kas-kecil.index') }}" class="btn btn-light border text-secondary w-100 ml-2 text-center font-weight-bold" style="border-radius: 6px; font-size: 14px;">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Card Main Data Table -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 8px; overflow: hidden;">
        <div class="card-header bg-white py-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <h3 class="card-title font-weight-bold text-dark m-0" style="font-size: 18px;">Riwayat Kas Kecil</h3>
                <a href="{{ route('kas-kecil.export', request()->all()) }}" id="btnExportExcelDirect" class="btn btn-success font-weight-bold px-3 py-2 shadow-sm mt-2 mt-md-0" style="border-radius: 6px; font-size: 14px;">
                    <i class="fas fa-file-excel mr-1"></i> Unduh Excel
                </a>
            </div>
        </div>
        <div class="card-body p-0">
            @if($kasKecils->isEmpty())
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-receipt fa-3x mb-3 text-secondary"></i>
                    <h5>Belum ada riwayat pengeluaran kas kecil</h5>
                    <p>Silakan catat pengeluaran baru.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 5%" class="pl-4">No</th>
                                <th style="width: 12%">Tanggal</th>
                                <th style="width: 25%">Nama Barang</th>
                                <th style="width: 20%">Nama Warung / Toko</th>
                                <th style="width: 13%">Qty / Satuan</th>
                                <th style="width: 13%">Jumlah (Rp)</th>
                                <th style="width: 12%" class="text-right pr-4">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($kasKecils as $index => $item)
                            <tr>
                                <td class="pl-4 font-weight-bold text-muted">{{ $index + 1 }}</td>
                                <td>
                                    <span class="badge badge-light px-2 py-1 font-weight-normal" style="font-size: 13px;">
                                        <i class="far fa-calendar-alt mr-1 text-primary"></i>
                                        {{ \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') }}
                                    </span>
                                </td>
                                <td class="font-weight-bold text-dark">{{ $item->keterangan }}</td>
                                <td>
                                    @if($item->nama_toko)
                                        <span class="text-dark font-weight-normal"><i class="fas fa-store text-muted mr-1"></i> {{ $item->nama_toko }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if($item->qty)
                                        {{ number_format($item->qty, $item->qty == floor($item->qty) ? 0 : 2, ',', '.') }} {{ $item->satuan ? $item->satuan->nama_satuan : '' }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="font-weight-bold text-dark">
                                    Rp {{ number_format($item->jumlah, 0, ',', '.') }}
                                </td>
                                <td class="text-right pr-4">
                                    <div class="d-flex justify-content-end gap-1">
                                        <button class="btn btn-primary btn-sm text-white btn-edit" 
                                                data-id="{{ $item->id_kas }}"
                                                data-tanggal="{{ \Carbon\Carbon::parse($item->tanggal)->format('Y-m-d') }}"
                                                data-keterangan="{{ $item->keterangan }}"
                                                data-nama-toko="{{ $item->nama_toko }}"
                                                data-jumlah="{{ $item->jumlah }}"
                                                data-qty="{{ $item->qty }}"
                                                data-satuan="{{ $item->id_satuan }}"
                                                data-toggle="modal" 
                                                data-target="#modalEdit"
                                                title="Edit Data">
                                            <i class="fas fa-pencil-alt text-white"></i> Edit
                                        </button>
                                        <form action="{{ route('kas-kecil.destroy', $item->id_kas) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data pengeluaran ini?');" class="d-inline ml-1">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm" title="Hapus Data">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    @include('kas-kecil.create')
    @include('kas-kecil.edit')
@endsection

@section('js')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            function formatAngkaDot(val) {
                if (val === null || val === undefined || val === '') return '';
                let strVal = val.toString();
                let parts = strVal.split(',');
                let cleanInt = parts[0].replace(/\D/g, '');
                if (!cleanInt) return '';
                let formatted = parseInt(cleanInt, 10).toLocaleString('id-ID');
                if (parts.length > 1) {
                    return formatted + ',' + parts[1].replace(/\D/g, '');
                }
                return formatted;
            }

            document.querySelectorAll('.input-number-dot').forEach(input => {
                input.addEventListener('input', function () {
                    this.value = formatAngkaDot(this.value);
                });
            });

            const formTambah = document.querySelector('#modalTambah form');
            if (formTambah) {
                formTambah.addEventListener('submit', function () {
                    this.querySelectorAll('.input-number-dot').forEach(input => {
                        input.value = input.value.replace(/\./g, '').replace(',', '.');
                    });
                });
            }

            const editButtons = document.querySelectorAll('.btn-edit');
            const formEdit = document.getElementById('formEditKasKecil');
            const inputTanggal = document.getElementById('edit_tanggal');
            const inputKeterangan = document.getElementById('edit_keterangan');
            const inputNamaToko = document.getElementById('edit_nama_toko');
            const inputJumlah = document.getElementById('edit_jumlah');
            const inputQty = document.getElementById('edit_qty');
            const inputSatuan = document.getElementById('edit_id_satuan');

            if (formEdit) {
                formEdit.addEventListener('submit', function () {
                    this.querySelectorAll('.input-number-dot').forEach(input => {
                        input.value = input.value.replace(/\./g, '').replace(',', '.');
                    });
                });
            }

            editButtons.forEach(button => {
                button.addEventListener('click', function () {
                    const id = this.getAttribute('data-id');
                    const tanggal = this.getAttribute('data-tanggal');
                    const keterangan = this.getAttribute('data-keterangan');
                    const namaToko = this.getAttribute('data-nama-toko');
                    const jumlah = this.getAttribute('data-jumlah');
                    const qty = this.getAttribute('data-qty');
                    const satuan = this.getAttribute('data-satuan');

                    formEdit.setAttribute('action', `/kas-kecil/${id}`);
                    inputTanggal.value = tanggal;
                    inputKeterangan.value = keterangan;
                    if (inputNamaToko) inputNamaToko.value = namaToko || '';
                    inputJumlah.value = formatAngkaDot(jumlah);
                    inputQty.value = qty ? formatAngkaDot(qty) : '';
                    inputSatuan.value = satuan || '';
                });
            });

            // Script Multi-Item Tambah Kas Kecil
            const containerKas = document.getElementById('containerBarisKas');
            const btnTambahKas = document.getElementById('btnTambahBarisKas');
            const totalAkumulasiText = document.getElementById('totalAkumulasiKas');
            let kasIndex = 1;

            const satuanOptionsHtml = `
                <option value="">-- Satuan --</option>
                @foreach($satuans as $s)
                    <option value="{{ $s->id_satuan }}">{{ $s->nama_satuan }}</option>
                @endforeach
            `;

            function hitungTotalAkumulasiKas() {
                if (!containerKas || !totalAkumulasiText) return;
                let total = 0;
                containerKas.querySelectorAll('.input-jumlah-item').forEach(input => {
                    let val = input.value.replace(/\./g, '').replace(',', '.');
                    let num = parseFloat(val);
                    if (!isNaN(num) && num > 0) {
                        total += num;
                    }
                });
                totalAkumulasiText.textContent = 'Rp ' + Math.round(total).toLocaleString('id-ID');
            }

            if (btnTambahKas && containerKas) {
                btnTambahKas.addEventListener('click', function () {
                    const tr = document.createElement('tr');
                    tr.className = 'baris-kas';
                    tr.innerHTML = `
                        <td style="padding: 4px;">
                            <input type="text" name="items[${kasIndex}][keterangan]" class="form-control form-control-sm" placeholder="Nama barang..." required style="border-radius: 6px;">
                        </td>
                        <td style="padding: 4px;">
                            <input type="text" name="items[${kasIndex}][nama_toko]" class="form-control form-control-sm" placeholder="Warung / toko..." style="border-radius: 6px;">
                        </td>
                        <td style="padding: 4px;">
                            <input type="text" inputmode="numeric" name="items[${kasIndex}][qty]" class="form-control form-control-sm input-number-dot" placeholder="Qty..." style="border-radius: 6px;" autocomplete="off">
                        </td>
                        <td style="padding: 4px;">
                            <select name="items[${kasIndex}][id_satuan]" class="form-control form-control-sm" style="border-radius: 6px;">
                                ${satuanOptionsHtml}
                            </select>
                        </td>
                        <td style="padding: 4px;">
                            <div class="input-group input-group-sm">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-light font-weight-bold" style="font-size: 11px;">Rp</span>
                                </div>
                                <input type="text" inputmode="numeric" name="items[${kasIndex}][jumlah]" class="form-control form-control-sm font-weight-bold text-primary input-number-dot input-jumlah-item" placeholder="0" required style="border-radius: 0 6px 6px 0;" autocomplete="off">
                            </div>
                        </td>
                        <td class="text-center align-middle" style="padding: 4px;">
                            <button type="button" class="btn btn-link text-danger p-0 btn-hapus-baris-kas" title="Hapus Baris" style="font-size: 18px; text-decoration: none;">&times;</button>
                        </td>
                    `;
                    containerKas.appendChild(tr);

                    tr.querySelectorAll('.input-number-dot').forEach(input => {
                        input.addEventListener('input', function () {
                            this.value = formatAngkaDot(this.value);
                            hitungTotalAkumulasiKas();
                        });
                    });

                    kasIndex++;
                });

                containerKas.addEventListener('click', function (e) {
                    if (e.target && e.target.classList.contains('btn-hapus-baris-kas')) {
                        const rows = containerKas.querySelectorAll('.baris-kas');
                        if (rows.length > 1) {
                            e.target.closest('tr').remove();
                            hitungTotalAkumulasiKas();
                        } else {
                            alert('Minimal harus mengisi 1 data pengeluaran.');
                        }
                    }
                });

                containerKas.addEventListener('input', function (e) {
                    if (e.target && e.target.classList.contains('input-jumlah-item')) {
                        hitungTotalAkumulasiKas();
                    }
                });
            }

            // Update URL Export Excel secara otomatis sesuai nilai tanggal/filter saat ini
            const btnExport = document.getElementById('btnExportExcelDirect');
            const inputTglMulai = document.getElementById('tgl_mulai');
            const inputTglSelesai = document.getElementById('tgl_selesai');

            function updateExportUrl() {
                if (!btnExport) return;
                const params = new URLSearchParams();
                if (inputTglMulai && inputTglMulai.value) params.set('tgl_mulai', inputTglMulai.value);
                if (inputTglSelesai && inputTglSelesai.value) params.set('tgl_selesai', inputTglSelesai.value);

                btnExport.href = "{{ route('kas-kecil.export') }}" + (params.toString() ? '?' + params.toString() : '');
            }

            if (inputTglMulai) inputTglMulai.addEventListener('change', updateExportUrl);
            if (inputTglSelesai) inputTglSelesai.addEventListener('change', updateExportUrl);
        });
    </script>
@endsection
