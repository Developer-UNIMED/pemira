@extends('layouts.app')

@section('title', 'Dashboard Pimpinan - PEMIRA UNIMED 2026')
@section('page_title', 'Dashboard')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-1">Dashboard Pemantauan Voting</h4>
        <p class="text-muted small mb-0">
            Menampilkan 5 perolehan suara teratas pada pemilihan yang sedang berlangsung saat ini.
        </p>
    </div>
    @if ($is_ongoing && $schedule)
        <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill fs-6">
            <i class="fas fa-circle fa-2xs me-1"></i> Sedang Berlangsung
        </span>
    @endif
</div>

@if (! $is_ongoing)
    <div class="modern-card p-5 text-center">
        <span class="icon-box icon-box-amber mx-auto mb-3" style="width: 60px; height: 60px; border-radius: 16px;">
            <i class="fas fa-clock fa-lg"></i>
        </span>
        <h5 class="fw-bold mb-2">Belum Ada Voting yang Sedang Berlangsung</h5>
        @if ($activeSchedule)
            <p class="text-muted small mb-2">
                Jadwal aktif: <strong>{{ $activeSchedule->title }}</strong>
                ({{ $activeSchedule->start_at->format('d M Y, H:i') }} &ndash; {{ $activeSchedule->end_at->format('d M Y, H:i') }} WIB).
            </p>
            <p class="text-muted small mb-0">
                Data perolehan suara akan tampil otomatis selama rentang waktu voting sedang berlangsung.
            </p>
        @else
            <p class="text-muted small mb-0">
                Saat ini belum ada jadwal PEMIRA yang aktif atau sedang berlangsung.
            </p>
        @endif
    </div>
@else
    <div class="modern-card p-3 p-md-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2 border-start border-4 border-success">
        <div>
            <i class="fas fa-calendar-check text-unimed me-2"></i>
            <strong>{{ $schedule->title }}</strong>
            <span class="text-muted small ms-2">
                ({{ $schedule->start_at->format('d M Y, H:i') }} &ndash; {{ $schedule->end_at->format('d M Y, H:i') }} WIB)
            </span>
        </div>
        <span class="small text-muted">Menampilkan maksimal 5 calon teratas per kategori</span>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="stat-card p-4">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small fw-semibold mb-1">Total Suara SEMA</div>
                        <div class="fs-2 fw-bold text-dark">{{ number_format($summary['total_sema_votes']) }}</div>
                    </div>
                    <span class="icon-box icon-box-emerald"><i class="fas fa-landmark"></i></span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card p-4">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small fw-semibold mb-1">Total Suara SEMAF</div>
                        <div class="fs-2 fw-bold text-dark">{{ number_format($summary['total_semaf_votes']) }}</div>
                    </div>
                    <span class="icon-box icon-box-indigo"><i class="fas fa-building-user"></i></span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card p-4">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small fw-semibold mb-1">Partisipan Pemilih Unik</div>
                        <div class="fs-2 fw-bold text-dark">{{ number_format($summary['total_voters']) }}</div>
                    </div>
                    <span class="icon-box icon-box-cyan"><i class="fas fa-users"></i></span>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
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
                        Total: {{ number_format($sema['total_votes']) }} Suara
                    </span>
                </div>

                <div class="p-4">
                    @forelse ($sema['candidates'] as $index => $row)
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
                        Total: {{ number_format($semaf['total_votes']) }} Suara
                    </span>
                </div>

                @if (empty($semaf['groups']))
                    <div class="p-5 text-center text-muted">
                        Belum ada data fakultas yang terdaftar.
                    </div>
                @else
                    <div class="px-4 pt-3 border-bottom bg-light bg-opacity-50">
                        <ul class="nav nav-pills pb-3 gap-2 flex-wrap" id="semafFacultyTabs" role="tablist">
                            @foreach ($semaf['groups'] as $idx => $group)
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
                        @foreach ($semaf['groups'] as $idx => $group)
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
@endsection
