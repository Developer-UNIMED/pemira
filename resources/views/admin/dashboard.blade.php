@extends('layouts.app')

@section('title', 'Dashboard Admin - PEMIRA UNIMED 2026')
@section('page_title', 'Dashboard Admin')

@section('content')
<div class="modern-card bg-unimed-gradient text-white p-4 p-lg-5 mb-4 border-0">
    <div class="row align-items-center g-4">
        <div class="col-lg-8">
            <span class="badge bg-warning text-dark px-3 py-2 rounded-pill mb-3">
                <i class="fas fa-shield-halved me-1"></i> Panel Administrator PEMIRA
            </span>
            <h2 class="fw-bold text-white mb-2">Selamat Datang, {{ auth()->user()->name }}</h2>
            <p class="text-white-75 mb-3">
                Kelola data calon SEMA &amp; SEMAF, master fakultas, serta rentang waktu pelaksanaan voting secara terpusat.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.sema.create') }}" class="btn btn-gold">
                    <i class="fas fa-plus me-1"></i> Tambah Calon SEMA
                </a>
                <a href="{{ route('admin.semaf.create') }}" class="btn btn-light">
                    <i class="fas fa-plus me-1"></i> Tambah Calon SEMAF
                </a>
                <a href="{{ route('admin.schedules.index') }}" class="btn btn-outline-light">
                    <i class="fas fa-calendar-check me-1"></i> Atur Jadwal
                </a>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="bg-white bg-opacity-10 rounded-4 p-3 border border-white border-opacity-25">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="small text-white-75">Jadwal Aktif</span>
                    <span class="badge {{ $scheduleState['is_open'] ? 'bg-warning text-dark' : 'bg-light text-dark' }}">
                        {{ $scheduleState['is_open'] ? 'Berlangsung' : 'Tutup / Menunggu' }}
                    </span>
                </div>
                @if ($scheduleState['schedule'])
                    <div class="fw-bold fs-6">{{ $scheduleState['schedule']->title }}</div>
                    <div class="small text-white-75 mt-1">
                        <i class="far fa-calendar me-1"></i>
                        {{ $scheduleState['schedule']->start_at->format('d M Y, H:i') }} - {{ $scheduleState['schedule']->end_at->format('H:i') }} WIB
                    </div>
                @else
                    <div class="small text-white-75">{{ $scheduleState['message'] }}</div>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card p-4 h-100 position-relative">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <div class="text-muted small fw-semibold mb-1">Total Calon SEMA</div>
                    <div class="fs-2 fw-bold text-dark">{{ $semaCount }}</div>
                </div>
                <span class="icon-box icon-box-emerald">
                    <i class="fas fa-landmark"></i>
                </span>
            </div>
            <a href="{{ route('admin.sema.index') }}" class="stretched-link text-decoration-none small fw-semibold text-unimed">
                Kelola modul SEMA <i class="fas fa-arrow-right ms-1"></i>
            </a>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card p-4 h-100 position-relative">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <div class="text-muted small fw-semibold mb-1">Total Calon SEMAF</div>
                    <div class="fs-2 fw-bold text-dark">{{ $semafCount }}</div>
                </div>
                <span class="icon-box icon-box-indigo">
                    <i class="fas fa-building-user"></i>
                </span>
            </div>
            <a href="{{ route('admin.semaf.index') }}" class="stretched-link text-decoration-none small fw-semibold text-primary">
                Kelola modul SEMAF <i class="fas fa-arrow-right ms-1"></i>
            </a>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card p-4 h-100 position-relative">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <div class="text-muted small fw-semibold mb-1">Fakultas Terdaftar</div>
                    <div class="fs-2 fw-bold text-dark">{{ $facultyCount }}</div>
                </div>
                <span class="icon-box icon-box-amber">
                    <i class="fas fa-building-columns"></i>
                </span>
            </div>
            <a href="{{ route('admin.faculties.index') }}" class="stretched-link text-decoration-none small fw-semibold text-warning">
                Kelola master fakultas <i class="fas fa-arrow-right ms-1"></i>
            </a>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <div class="text-muted small fw-semibold mb-1">Partisipan Pemilih</div>
                    <div class="fs-2 fw-bold text-dark">{{ $summary['total_voters'] }}</div>
                </div>
                <span class="icon-box icon-box-cyan">
                    <i class="fas fa-check-to-slot"></i>
                </span>
            </div>
            <div class="small text-muted">
                SEMA: <strong>{{ $summary['total_sema_votes'] }}</strong> &bull; SEMAF: <strong>{{ $summary['total_semaf_votes'] }}</strong>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-md-6">
        <div class="modern-card p-4 h-100 d-flex flex-column justify-content-between">
            <div>
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="icon-box icon-box-emerald"><i class="fas fa-landmark"></i></span>
                    <div>
                        <h5 class="fw-bold mb-0">Modul Calon SEMA</h5>
                        <small class="text-muted">Senat Mahasiswa Universitas</small>
                    </div>
                </div>
                <p class="text-muted small mb-4">
                    Calon individu tingkat Universitas Negeri Medan yang dapat dipilih oleh seluruh mahasiswa aktif melalui SSO UNIMED.
                </p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.sema.index') }}" class="btn btn-light border btn-sm px-3">
                    <i class="fas fa-list me-1"></i> Lihat Daftar
                </a>
                <a href="{{ route('admin.sema.create') }}" class="btn btn-unimed btn-sm px-3">
                    <i class="fas fa-plus me-1"></i> Tambah Calon
                </a>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="modern-card p-4 h-100 d-flex flex-column justify-content-between">
            <div>
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="icon-box icon-box-indigo"><i class="fas fa-building-user"></i></span>
                    <div>
                        <h5 class="fw-bold mb-0">Modul Calon SEMAF</h5>
                        <small class="text-muted">Senat Mahasiswa Fakultas</small>
                    </div>
                </div>
                <p class="text-muted small mb-4">
                    Calon individu tingkat Fakultas. Mahasiswa hanya dapat melihat dan memilih calon SEMAF sesuai fakultas masing-masing.
                </p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.semaf.index') }}" class="btn btn-light border btn-sm px-3">
                    <i class="fas fa-list me-1"></i> Lihat Daftar
                </a>
                <a href="{{ route('admin.semaf.create') }}" class="btn btn-primary btn-sm px-3">
                    <i class="fas fa-plus me-1"></i> Tambah Calon
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
