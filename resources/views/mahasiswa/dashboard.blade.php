@extends('layouts.app')

@section('title', 'Beranda Mahasiswa - PEMIRA UNIMED 2026')
@section('page_title', 'Beranda Mahasiswa')

@section('content')
@php
    $scheduleState = $summary['scheduleState'];
    $schedule = $scheduleState['schedule'];
    $voted = $summary['voted'];
@endphp

<div class="modern-card bg-unimed-gradient text-white p-4 p-lg-5 mb-4 border-0">
    <div class="row align-items-center g-4">
        <div class="col-lg-8">
            <span class="badge bg-warning text-dark px-3 py-2 rounded-pill mb-3">
                <i class="fas fa-user-graduate me-1"></i> Pemilih Mahasiswa (SSO UNIMED)
            </span>
            <h2 class="fw-bold text-white mb-2">Selamat Datang, {{ $user->name }}</h2>
            <div class="d-flex flex-wrap gap-3 small text-white-75 mt-2">
                <span><i class="fas fa-id-card me-1 text-warning"></i>NIM: <strong>{{ $user->kode_identitas ?? '-' }}</strong></span>
                <span><i class="fas fa-building-columns me-1 text-warning"></i>Fakultas: <strong>{{ $user->faculty?->name ?? 'Belum Terpetakan' }}</strong></span>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="bg-white bg-opacity-10 rounded-4 p-3 border border-white border-opacity-25">
                @if ($schedule)
                    <div class="small text-white-75 mb-1">Jadwal Aktif</div>
                    <div class="fw-bold">{{ $schedule->title }}</div>
                    <div class="small text-white-75 mt-1">
                        <i class="far fa-clock me-1"></i>
                        {{ $schedule->start_at->format('d M Y, H:i') }} - {{ $schedule->end_at->format('H:i') }} WIB
                    </div>
                @else
                    <div class="small text-white-75">Belum ada jadwal aktif saat ini.</div>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="modern-card p-3 p-md-4 mb-4 border-start border-4 {{ $scheduleState['is_open'] ? 'border-success' : 'border-warning' }}">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
        <div class="d-flex align-items-center gap-3">
            <span class="icon-box {{ $scheduleState['is_open'] ? 'icon-box-emerald' : 'icon-box-amber' }}">
                <i class="fas {{ $scheduleState['is_open'] ? 'fa-door-open' : 'fa-clock' }}"></i>
            </span>
            <div>
                <div class="fw-bold text-dark">Status Bilik Suara</div>
                <div class="small text-muted">{{ $scheduleState['message'] }}</div>
            </div>
        </div>
        @if ($schedule && in_array($scheduleState['status'], ['open', 'upcoming'], true))
            <span class="badge bg-dark px-3 py-2 rounded-pill fs-6" id="voting-countdown"
                  data-target="{{ ($scheduleState['status'] === 'open' ? $schedule->end_at : $schedule->start_at)->toIso8601String() }}"
                  data-prefix="{{ $scheduleState['status'] === 'open' ? 'Sisa waktu: ' : 'Dibuka dalam: ' }}">
                Menghitung...
            </span>
        @endif
    </div>
</div>

<div class="row g-4">
    <div class="col-md-6">
        <div class="stat-card p-4 h-100 d-flex flex-column justify-content-between">
            <div>
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <span class="icon-box icon-box-emerald">
                        <i class="fas fa-landmark"></i>
                    </span>
                    @if ($voted['sema'])
                        <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill">
                            <i class="fas fa-circle-check me-1"></i>Sudah Memilih
                        </span>
                    @else
                        <span class="badge bg-warning-subtle text-warning px-3 py-2 rounded-pill">
                            <i class="fas fa-hourglass-half me-1"></i>Belum Memilih
                        </span>
                    @endif
                </div>

                <h4 class="fw-bold mb-1">SEMA (Senat Mahasiswa Universitas)</h4>
                <p class="text-muted small mb-3">
                    Pemilihan calon individu tingkat Universitas perwakilan Fakultas <strong>{{ $user->faculty?->code ?? '-' }}</strong>. Anda hanya melihat calon dari fakultas Anda.
                </p>
                <div class="small text-muted mb-4">
                    <i class="fas fa-users me-1"></i> Jumlah Calon Fakultas Anda: <strong>{{ $summary['semaCount'] }}</strong>
                </div>
            </div>

            <a href="{{ route('mahasiswa.sema.index') }}" class="btn {{ $voted['sema'] ? 'btn-light border text-success' : 'btn-unimed' }} w-100 py-2">
                <i class="fas {{ $voted['sema'] ? 'fa-eye' : 'fa-vote-yea' }} me-1"></i>
                {{ $voted['sema'] ? 'Lihat Calon SEMA (Sudah Memilih)' : 'Masuk Bilik Suara SEMA' }}
            </a>
        </div>
    </div>

    <div class="col-md-6">
        <div class="stat-card p-4 h-100 d-flex flex-column justify-content-between">
            <div>
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <span class="icon-box icon-box-indigo">
                        <i class="fas fa-building-user"></i>
                    </span>
                    @if ($voted['semaf'])
                        <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill">
                            <i class="fas fa-circle-check me-1"></i>Sudah Memilih
                        </span>
                    @else
                        <span class="badge bg-warning-subtle text-warning px-3 py-2 rounded-pill">
                            <i class="fas fa-hourglass-half me-1"></i>Belum Memilih
                        </span>
                    @endif
                </div>

                <h4 class="fw-bold mb-1">SEMAF (Senat Mahasiswa Fakultas)</h4>
                <p class="text-muted small mb-3">
                    Pemilihan calon individu tingkat Fakultas <strong>{{ $user->faculty?->code ?? '-' }}</strong>. Anda hanya melihat calon dari fakultas Anda.
                </p>
                <div class="small text-muted mb-4">
                    <i class="fas fa-users me-1"></i> Jumlah Calon Fakultas Anda: <strong>{{ $summary['semafCount'] }}</strong>
                </div>
            </div>

            <a href="{{ route('mahasiswa.semaf.index') }}" class="btn {{ $voted['semaf'] ? 'btn-light border text-primary' : 'btn-primary' }} w-100 py-2">
                <i class="fas {{ $voted['semaf'] ? 'fa-eye' : 'fa-vote-yea' }} me-1"></i>
                {{ $voted['semaf'] ? 'Lihat Calon SEMAF (Sudah Memilih)' : 'Masuk Bilik Suara SEMAF' }}
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const el = document.getElementById('voting-countdown');
    if (!el) return;

    const target = new Date(el.dataset.target).getTime();
    const prefix = el.dataset.prefix || '';

    function updateTimer() {
        const diff = target - Date.now();
        if (diff <= 0) {
            el.textContent = 'Waktu berakhir';
            return;
        }
        const days = Math.floor(diff / (1000 * 60 * 60 * 24));
        const hours = Math.floor((diff / (1000 * 60 * 60)) % 24);
        const mins = Math.floor((diff / (1000 * 60)) % 60);
        const secs = Math.floor((diff / 1000) % 60);

        const parts = [];
        if (days > 0) parts.push(days + 'h');
        parts.push(String(hours).padStart(2, '0') + 'j');
        parts.push(String(mins).padStart(2, '0') + 'm');
        parts.push(String(secs).padStart(2, '0') + 'd');
        el.textContent = prefix + parts.join(' ');
    }

    updateTimer();
    setInterval(updateTimer, 1000);
});
</script>
@endpush
