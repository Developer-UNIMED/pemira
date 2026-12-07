@extends('layouts.app')

@section('title', 'Import Excel Calon - PEMIRA UNIMED 2026')
@section('page_title', 'Import Excel Calon')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <h4 class="fw-bold mb-1">Import Data Calon dari Excel</h4>
        <p class="text-muted small mb-0">
            Unggah file Excel hasil Google Form untuk langsung memasukkan data calon <strong>SEMA</strong> dan <strong>SEMAF</strong> sekaligus.
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.sema.index') }}" class="btn btn-light border btn-sm px-3">
            <i class="fas fa-landmark me-1 text-unimed"></i> Daftar SEMA
        </a>
        <a href="{{ route('admin.semaf.index') }}" class="btn btn-light border btn-sm px-3">
            <i class="fas fa-building-user me-1 text-primary"></i> Daftar SEMAF
        </a>
    </div>
</div>

@if (session('import_summary'))
    @php $sum = session('import_summary'); @endphp
    <div class="modern-card p-4 mb-4 border-start border-4 border-success">
        <h6 class="fw-bold text-dark mb-3">
            <i class="fas fa-circle-check text-unimed me-2"></i>Ringkasan Hasil Import Terakhir
        </h6>
        <div class="row g-3 mb-2">
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 bg-light">
                    <div class="small text-muted">Calon SEMA Baru</div>
                    <div class="fs-4 fw-bold text-unimed">{{ $sum['sema'] }}</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 bg-light">
                    <div class="small text-muted">Calon SEMAF Baru</div>
                    <div class="fs-4 fw-bold text-primary">{{ $sum['semaf'] }}</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 bg-light">
                    <div class="small text-muted">Duplikat Diperbarui</div>
                    <div class="fs-4 fw-bold text-warning">{{ $sum['updated'] }}</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 bg-light">
                    <div class="small text-muted">Baris Dilewati</div>
                    <div class="fs-4 fw-bold text-danger">{{ $sum['skipped'] }}</div>
                </div>
            </div>
        </div>

        @if (! empty($sum['errors']))
            <div class="alert alert-warning small mb-0 mt-3">
                <div class="fw-semibold mb-1"><i class="fas fa-triangle-exclamation me-1"></i>Catatan Baris yang Dilewati:</div>
                <ul class="mb-0 ps-3">
                    @foreach ($sum['errors'] as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
@endif

<div class="row g-4">
    <div class="col-lg-7">
        <div class="modern-card p-4 h-100">
            <h5 class="fw-bold mb-1"><i class="fas fa-file-excel text-unimed me-2"></i>Unggah File Excel</h5>
            <p class="text-muted small mb-4">Mendukung format <code>.xlsx</code> dan <code>.xls</code> (maksimal 10 MB).</p>

            <form action="{{ route('admin.candidates.import.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="mb-3">
                    <label for="election_schedule_id" class="form-label fw-semibold small">Jadwal PEMIRA Tujuan <span class="text-danger">*</span></label>
                    <select name="election_schedule_id" id="election_schedule_id"
                            class="form-select @error('election_schedule_id') is-invalid @enderror" required>
                        <option value="">-- Pilih Jadwal PEMIRA --</option>
                        @foreach ($schedules as $schedule)
                            <option value="{{ $schedule->id }}"
                                @selected(old('election_schedule_id', $defaultScheduleId) == $schedule->id)>
                                {{ $schedule->title }} ({{ $schedule->start_at->format('d/m/Y H:i') }}) {{ $schedule->is_active ? '• Aktif' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('election_schedule_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-4">
                    <label for="file" class="form-label fw-semibold small">File Excel Data Calon <span class="text-danger">*</span></label>
                    <input type="file"
                           name="file"
                           id="file"
                           accept=".xlsx,.xls,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel"
                           class="form-control @error('file') is-invalid @enderror"
                           required>
                    @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">
                        Kolom yang dibaca: <strong>NAMA LENGKAP</strong>, <strong>NIM</strong>, <strong>Fakultas</strong>, <strong>Calon</strong> (SEMA/SEMAF), dan <strong>Foto</strong>. Kolom lain otomatis diabaikan.
                    </div>
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-unimed btn-lg py-2">
                        <i class="fas fa-cloud-arrow-up me-2"></i>Mulai Import Data Calon
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="modern-card p-4 h-100">
            <h6 class="fw-bold mb-3"><i class="fas fa-circle-info text-unimed me-2"></i>Cara Kerja Import Otomatis</h6>
            <ul class="small text-muted ps-3 mb-4 d-flex flex-column gap-2">
                <li><strong>Pemisahan Otomatis:</strong> Baris dengan kolom <code>Calon = SEMA</code> masuk ke modul SEMA; <code>SEMAF</code> masuk ke modul SEMAF sesuai kode fakultas.</li>
                <li><strong>Foto Google Drive Langsung Tampil:</strong> Tautan Google Drive otomatis dikonversi agar tampil langsung tanpa perlu diunduh ke server (memiliki fallback avatar otomatis jika tautan privat).</li>
                <li><strong>Anti-Duplikat (Upsert):</strong> Jika terdapat NIM yang sama pada jadwal &amp; modul yang sama (misal submit ulang di Google Form), sistem otomatis memperbarui dengan data terbaru.</li>
                <li><strong>Kolom Tidak Relevan Diabaikan:</strong> <code>Timestamp</code>, <code>Nomor WhatsApp</code>, <code>Prodi</code>, dan <code>PEMIRA TAHUN</code> otomatis dilewati.</li>
            </ul>

            <h6 class="fw-bold mb-2 small text-uppercase text-muted">Kode Fakultas Terdaftar</h6>
            <div class="d-flex flex-wrap gap-2">
                @foreach ($faculties as $faculty)
                    <span class="badge bg-light text-dark border px-2 py-2">
                        <strong>{{ $faculty->code }}</strong>
                        @if ($faculty->nim_prefix)
                            <span class="text-muted">(NIM {{ $faculty->nim_prefix }}*)</span>
                        @endif
                    </span>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
