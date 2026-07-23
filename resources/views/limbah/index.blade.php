@extends('adminlte::page')

@section('title', 'Kelola Data Limbah - StockFlow')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h1 class="m-0 text-dark"><i class="fas fa-recycle text-success mr-2"></i>Kelola Data Limbah</h1>
            <p class="text-muted mb-0">Pencatatan data limbah dan sisa bahan baku dapur (satuan Kg)</p>
        </div>
        <button class="btn btn-success mt-2 mt-md-0 shadow-sm" data-toggle="modal" data-target="#modalTambah">
            <i class="fas fa-plus-circle mr-1"></i> Catat Limbah
        </button>
    </div>
@endsection

@section('content')
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 mb-3 shadow-sm" role="alert">
            <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 mb-3 shadow-sm" role="alert">
            <i class="fas fa-exclamation-triangle mr-2"></i> <strong>Gagal memproses data:</strong>
            <ul class="mb-0 mt-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif


    <!-- Form Filter Periode Laporan -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 8px;">
        <div class="card-body">
            <form action="{{ route('limbah.index') }}" method="GET" class="row align-items-end">
                <div class="col-md-4 form-group mb-md-0">
                    <label for="tgl_mulai" class="font-weight-bold text-secondary" style="font-size: 14px;">Dari Tanggal</label>
                    <input type="date" class="form-control" id="tgl_mulai" name="tgl_mulai" value="{{ request('tgl_mulai') }}" style="border-radius: 6px; font-size: 14px;">
                </div>
                <div class="col-md-4 form-group mb-md-0">
                    <label for="tgl_selesai" class="font-weight-bold text-secondary" style="font-size: 14px;">Sampai Tanggal</label>
                    <input type="date" class="form-control" id="tgl_selesai" name="tgl_selesai" value="{{ request('tgl_selesai') }}" style="border-radius: 6px; font-size: 14px;">
                </div>
                <div class="col-md-4 d-flex mb-md-0">
                    <button type="submit" class="btn btn-success font-weight-bold w-100" style="border-radius: 6px; font-size: 14px;">
                        <i class="fas fa-sync-alt mr-1"></i> Tampilkan Laporan
                    </button>
                    <a href="{{ route('limbah.index') }}" class="btn btn-light border text-secondary w-100 ml-2 text-center font-weight-bold" style="border-radius: 6px; font-size: 14px;">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Card Main Data Table -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; overflow: hidden;">
        <div class="card-header bg-white py-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <h3 class="card-title font-weight-bold text-dark m-0">Daftar Catatan Limbah</h3>
                <div class="d-flex align-items-center flex-wrap gap-2 mt-2 mt-md-0">
                    <form action="{{ route('limbah.index') }}" method="GET" class="form-inline mr-2">
                        @if(request('tgl_mulai')) <input type="hidden" name="tgl_mulai" value="{{ request('tgl_mulai') }}"> @endif
                        @if(request('tgl_selesai')) <input type="hidden" name="tgl_selesai" value="{{ request('tgl_selesai') }}"> @endif
                        <div class="input-group input-group-sm">
                            <input type="text" name="search" id="input_search" class="form-control" placeholder="Cari nama / keterangan..." value="{{ request('search') }}">
                            <div class="input-group-append">
                                <button type="submit" class="btn btn-default">
                                    <i class="fas fa-search"></i>
                                </button>
                                @if(request()->filled('search'))
                                    <a href="{{ route('limbah.index', request()->only(['tgl_mulai', 'tgl_selesai'])) }}" class="btn btn-danger" title="Reset Filter Search">
                                        <i class="fas fa-times"></i>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </form>
                    <a href="{{ route('limbah.export', request()->all()) }}" id="btnExportExcelDirect" class="btn btn-success font-weight-bold px-3 py-2 shadow-sm" style="border-radius: 6px; font-size: 14px;">
                        <i class="fas fa-file-excel mr-1"></i> Unduh Excel
                    </a>
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            @if($limbahs->isEmpty())
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-recycle fa-3x mb-3 text-secondary"></i>
                    <h5>Belum ada data limbah</h5>
                    <p>Silakan tambahkan pencatatan limbah dapur baru.</p>
                    <button class="btn btn-success mt-2" data-toggle="modal" data-target="#modalTambah">
                        <i class="fas fa-plus-circle mr-1"></i> Catat Limbah Pertama
                    </button>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 5%" class="pl-4">No</th>
                                <th style="width: 15%">Tanggal</th>
                                <th style="width: 30%">Nama Limbah</th>
                                <th style="width: 15%">Berat (Kg)</th>
                                <th style="width: 20%">Keterangan</th>
                                <th style="width: 15%" class="text-right pr-4">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($limbahs as $index => $item)
                            <tr>
                                <td class="pl-4 font-weight-bold text-muted">{{ $index + 1 }}</td>
                                <td>
                                    <span class="badge badge-light px-2 py-1 font-weight-normal" style="font-size: 13px;">
                                        <i class="far fa-calendar-alt mr-1 text-primary"></i>
                                        {{ \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') }}
                                    </span>
                                </td>
                                <td class="font-weight-bold text-dark">{{ $item->nama_limbah }}</td>
                                <td>
                                    <span class="badge badge-success px-3 py-2 font-weight-bold" style="font-size: 14px;">
                                        {{ number_format($item->berat, 2, ',', '.') }} Kg
                                    </span>
                                </td>
                                <td>{{ $item->keterangan ?? '-' }}</td>
                                <td class="text-right pr-4">
                                    <div class="d-flex justify-content-end gap-1">
                                        <button class="btn btn-warning btn-sm text-white btn-edit" 
                                                data-id="{{ $item->id_limbah }}"
                                                data-nama="{{ $item->nama_limbah }}"
                                                data-berat="{{ $item->berat }}"
                                                data-tanggal="{{ \Carbon\Carbon::parse($item->tanggal)->format('Y-m-d') }}"
                                                data-keterangan="{{ $item->keterangan }}"
                                                data-toggle="modal" 
                                                data-target="#modalEdit"
                                                title="Edit Data Limbah">
                                            <i class="fas fa-pencil-alt text-white"></i> Edit
                                        </button>
                                        <form action="{{ route('limbah.destroy', $item->id_limbah) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data limbah {{ $item->nama_limbah }}?');" class="d-inline ml-1">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm" title="Hapus Data Limbah">
                                                <i class="fas fa-trash"></i> Hapus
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

    @include('limbah.create')
    @include('limbah.edit')
@endsection

@section('js')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const editButtons = document.querySelectorAll('.btn-edit');
            const formEdit = document.getElementById('formEditLimbah');
            const inputNama = document.getElementById('edit_nama_limbah');
            const inputBerat = document.getElementById('edit_berat');
            const inputTanggal = document.getElementById('edit_tanggal');
            const inputKeterangan = document.getElementById('edit_keterangan');

            editButtons.forEach(button => {
                button.addEventListener('click', function () {
                    const id = this.getAttribute('data-id');
                    const nama = this.getAttribute('data-nama');
                    const berat = this.getAttribute('data-berat');
                    const tanggal = this.getAttribute('data-tanggal');
                    const keterangan = this.getAttribute('data-keterangan');

                    formEdit.setAttribute('action', `/limbah/${id}`);
                    inputNama.value = nama;
                    inputBerat.value = berat;
                    inputTanggal.value = tanggal;
                    inputKeterangan.value = keterangan ?? '';
                });
            });

            // Script Multi-Item Tambah Limbah Dapur
            const containerLimbah = document.getElementById('containerBarisLimbah');
            const btnTambahLimbah = document.getElementById('btnTambahBarisLimbah');
            let limbahIndex = 1;

            if (btnTambahLimbah && containerLimbah) {
                btnTambahLimbah.addEventListener('click', function () {
                    const tr = document.createElement('tr');
                    tr.className = 'baris-limbah';
                    tr.innerHTML = `
                        <td style="padding: 4px;">
                            <input type="text" name="items[${limbahIndex}][nama_limbah]" class="form-control form-control-sm" placeholder="Nama limbah..." required style="border-radius: 6px;">
                        </td>
                        <td style="padding: 4px;">
                            <div class="input-group input-group-sm">
                                <input type="number" step="0.01" min="0.01" name="items[${limbahIndex}][berat]" class="form-control" placeholder="0.00" required style="border-radius: 6px 0 0 6px;">
                                <div class="input-group-append">
                                    <span class="input-group-text bg-light font-weight-bold px-2" style="border-radius: 0 6px 6px 0; font-size: 11px;">Kg</span>
                                </div>
                            </div>
                        </td>
                        <td style="padding: 4px;">
                            <input type="text" name="items[${limbahIndex}][keterangan]" class="form-control form-control-sm" placeholder="Catatan opsional..." style="border-radius: 6px;">
                        </td>
                        <td class="text-center align-middle" style="padding: 4px;">
                            <button type="button" class="btn btn-link text-danger p-0 btn-hapus-baris-limbah" title="Hapus Baris" style="font-size: 18px; text-decoration: none;">&times;</button>
                        </td>
                    `;
                    containerLimbah.appendChild(tr);
                    limbahIndex++;
                });

                containerLimbah.addEventListener('click', function (e) {
                    if (e.target && e.target.classList.contains('btn-hapus-baris-limbah')) {
                        const rows = containerLimbah.querySelectorAll('.baris-limbah');
                        if (rows.length > 1) {
                            e.target.closest('tr').remove();
                        } else {
                            alert('Minimal harus mengisi 1 data limbah.');
                        }
                    }
                });
            }

            // Update URL Export Excel secara otomatis sesuai nilai tanggal/search saat ini
            const btnExport = document.getElementById('btnExportExcelDirect');
            const inputTglMulai = document.getElementById('tgl_mulai');
            const inputTglSelesai = document.getElementById('tgl_selesai');
            const inputSearch = document.getElementById('input_search');

            function updateExportUrl() {
                if (!btnExport) return;
                const params = new URLSearchParams();
                if (inputTglMulai && inputTglMulai.value) params.set('tgl_mulai', inputTglMulai.value);
                if (inputTglSelesai && inputTglSelesai.value) params.set('tgl_selesai', inputTglSelesai.value);
                if (inputSearch && inputSearch.value) params.set('search', inputSearch.value);

                btnExport.href = "{{ route('limbah.export') }}" + (params.toString() ? '?' + params.toString() : '');
            }

            if (inputTglMulai) inputTglMulai.addEventListener('change', updateExportUrl);
            if (inputTglSelesai) inputTglSelesai.addEventListener('change', updateExportUrl);
            if (inputSearch) inputSearch.addEventListener('input', updateExportUrl);
        });
    </script>
@endsection
