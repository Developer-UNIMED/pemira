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
                Kelola data calon SEMA &amp; SEMAF, master fakultas, jadwal voting, serta pantau perolehan suara secara terpusat.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.sema.create') }}" class="btn btn-gold">
                    <i class="fas fa-plus me-1"></i> Tambah Calon SEMA
                </a>
                <a href="{{ route('admin.semaf.create') }}" class="btn btn-light">
                    <i class="fas fa-plus me-1"></i> Tambah Calon SEMAF
                </a>
                @if (config('pemira.schedule_menu_enabled'))
                    <a href="{{ route('admin.schedules.index') }}" class="btn btn-outline-light">
                        <i class="fas fa-calendar-check me-1"></i> Atur Jadwal
                    </a>
                @endif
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

{{-- PEMANTAUAN VOTING BERLANGSUNG (TOP 5 SEMA & SEMAF) --}}
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3 gap-2">
    <div>
        <h5 class="fw-bold mb-0"><i class="fas fa-chart-column text-unimed me-2"></i>Pemantauan Perolehan Suara Berlangsung</h5>
        <small class="text-muted">Menampilkan maksimal 5 perolehan suara teratas pada pemilihan yang sedang berlangsung.</small>
    </div>
    @if ($ongoingResults['is_ongoing'])
        <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill">
            <i class="fas fa-circle fa-2xs me-1"></i> Sedang Berlangsung
        </span>
    @endif
</div>

@if (! $ongoingResults['is_ongoing'])
    <div class="modern-card p-4 text-center mb-4">
        <span class="icon-box icon-box-amber mx-auto mb-2">
            <i class="fas fa-clock"></i>
        </span>
        <h6 class="fw-bold mb-1">Belum Ada Voting yang Sedang Berlangsung</h6>
        <p class="text-muted small mb-0">
            Data 5 perolehan suara teratas (Hasil SEMA &amp; Hasil SEMAF) akan tampil otomatis selama masa voting berlangsung.
            Untuk melihat rekap lengkap, buka menu <strong>Hasil Voting</strong>.
        </p>
    </div>
@else
    <div class="row g-4 mb-4">
        {{-- CARD 1: HASIL SEMA --}}
        <div class="col-12">
            <div class="modern-card overflow-hidden">
                <div class="p-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 bg-white">
                    <div>
                        <h5 class="fw-bold mb-0">
                            <i class="fas fa-landmark text-unimed me-2"></i>Hasil SEMA
                        </h5>
                        <small class="text-muted">Top 5 Perolehan Suara Tertinggi &bull; Tingkat Universitas</small>
                    </div>
                    <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill">
                        Total: {{ number_format($ongoingResults['sema']['total_votes']) }} Suara
                    </span>
                </div>

                <div class="p-4">
                    @forelse ($ongoingResults['sema']['candidates'] as $index => $row)
                        @php $candidate = $row['candidate']; @endphp
                        <div class="border rounded-4 p-3 mb-3 {{ $index === 0 && $row['votes_count'] > 0 ? 'border-success bg-success-subtle bg-opacity-10' : '' }}">
                            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-2">
                                <div class="d-flex align-items-center gap-3">
                                    <span class="badge bg-light text-dark border rounded-pill px-3 py-2 fw-bold">#{{ $index + 1 }}</span>
                                    <img src="{{ $candidate->photoUrl() }}" alt="{{ $candidate->name }}" class="table-thumb" referrerpolicy="no-referrer" onerror="this.onerror=null;this.src='{{ $candidate->fallbackAvatarUrl() }}';">
                                    <div>
                                        <div class="fw-bold text-dark">
                                            {{ $candidate->name }}
                                            @if ($index === 0 && $row['votes_count'] > 0)
                                                <span class="badge bg-success ms-1"><i class="fas fa-trophy me-1"></i>Unggul</span>
                                            @endif
                                        </div>
                                        <div class="small text-muted">NIM: {{ $candidate->nim }}</div>
                                    </div>
                                </div>
                                <div class="text-md-end">
                                    <span class="fs-5 fw-bold text-unimed">{{ number_format($row['votes_count']) }}</span>
                                    <span class="text-muted small">suara ({{ $row['percentage'] }}%)</span>
                                </div>
                            </div>
                            <div class="progress rounded-pill" style="height: 12px;">
                                <div class="progress-bar bg-success rounded-pill" role="progressbar"
                                     style="width: {{ $row['percentage'] }}%"
                                     aria-valuenow="{{ $row['percentage'] }}" aria-valuemin="0" aria-valuemax="100">
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted text-center py-4 mb-0">Belum ada data calon SEMA pada jadwal ini.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- CARD 2: HASIL SEMAF (TAB PER FAKULTAS) --}}
        <div class="col-12">
            <div class="modern-card overflow-hidden">
                <div class="p-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 bg-white">
                    <div>
                        <h5 class="fw-bold mb-0">
                            <i class="fas fa-building-user text-primary me-2"></i>Hasil SEMAF
                        </h5>
                        <small class="text-muted">Top 5 Perolehan Suara Tertinggi per Fakultas</small>
                    </div>
                    <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill">
                        Total: {{ number_format($ongoingResults['semaf']['total_votes']) }} Suara
                    </span>
                </div>

                @if (empty($ongoingResults['semaf']['groups']))
                    <div class="p-5 text-center text-muted">
                        Belum ada data fakultas yang terdaftar.
                    </div>
                @else
                    <div class="px-4 pt-3 border-bottom bg-light bg-opacity-50">
                        <ul class="nav nav-pills pb-3 gap-2 flex-wrap" id="semafFacultyTabs" role="tablist">
                            @foreach ($ongoingResults['semaf']['groups'] as $idx => $group)
                                @php $faculty = $group['faculty']; @endphp
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link {{ $idx === 0 ? 'active' : '' }}"
                                            id="faculty-tab-{{ $faculty->id }}"
                                            data-bs-toggle="pill"
                                            data-bs-target="#faculty-pane-{{ $faculty->id }}"
                                            type="button"
                                            role="tab"
                                            aria-controls="faculty-pane-{{ $faculty->id }}"
                                            aria-selected="{{ $idx === 0 ? 'true' : 'false' }}">
                                        {{ $faculty->code }}
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="tab-content p-4" id="semafFacultyTabContent">
                        @foreach ($ongoingResults['semaf']['groups'] as $idx => $group)
                            @php $faculty = $group['faculty']; @endphp
                            <div class="tab-pane fade {{ $idx === 0 ? 'show active' : '' }}"
                                 id="faculty-pane-{{ $faculty->id }}"
                                 role="tabpanel"
                                 aria-labelledby="faculty-tab-{{ $faculty->id }}">
                                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                                    <h6 class="fw-bold mb-0 text-dark">
                                        <i class="fas fa-building-columns text-primary me-2"></i>{{ $faculty->code }} &mdash; {{ $faculty->name }}
                                    </h6>
                                    <span class="badge bg-light text-dark border px-3 py-2 rounded-pill">
                                        Total Fakultas: {{ number_format($group['total_votes']) }} Suara
                                    </span>
                                </div>

                                @forelse ($group['candidates'] as $cIndex => $row)
                                    @php $candidate = $row['candidate']; @endphp
                                    <div class="border rounded-4 p-3 mb-3 {{ $cIndex === 0 && $row['votes_count'] > 0 ? 'border-primary bg-primary-subtle bg-opacity-10' : '' }}">
                                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-2">
                                            <div class="d-flex align-items-center gap-3">
                                                <span class="badge bg-light text-dark border rounded-pill px-3 py-2 fw-bold">#{{ $cIndex + 1 }}</span>
                                                <img src="{{ $candidate->photoUrl() }}" alt="{{ $candidate->name }}" class="table-thumb" referrerpolicy="no-referrer" onerror="this.onerror=null;this.src='{{ $candidate->fallbackAvatarUrl() }}';">
                                                <div>
                                                    <div class="fw-bold text-dark">
                                                        {{ $candidate->name }}
                                                        @if ($cIndex === 0 && $row['votes_count'] > 0)
                                                            <span class="badge bg-primary ms-1"><i class="fas fa-trophy me-1"></i>Unggul</span>
                                                        @endif
                                                    </div>
                                                    <div class="small text-muted">NIM: {{ $candidate->nim }}</div>
                                                </div>
                                            </div>
                                            <div class="text-md-end">
                                                <span class="fs-5 fw-bold text-primary">{{ number_format($row['votes_count']) }}</span>
                                                <span class="text-muted small">suara ({{ $row['percentage'] }}%)</span>
                                            </div>
                                        </div>
                                        <div class="progress rounded-pill" style="height: 12px;">
                                            <div class="progress-bar bg-primary rounded-pill" role="progressbar"
                                                 style="width: {{ $row['percentage'] }}%"
                                                 aria-valuenow="{{ $row['percentage'] }}" aria-valuemin="0" aria-valuemax="100">
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-muted text-center py-4 mb-0">Belum ada calon SEMAF untuk fakultas {{ $faculty->code }}.</p>
                                @endforelse
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
@endif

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
