@extends('layouts.app')

@section('title', 'Voting SEMAF - PEMIRA UNIMED 2026')
@section('page_title', 'Bilik Suara SEMAF')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <h4 class="fw-bold mb-1">Bilik Suara SEMAF</h4>
        <p class="text-muted small mb-0">
            Senat Mahasiswa Fakultas:
            <strong>{{ $user->faculty ? $user->faculty->code.' - '.$user->faculty->name : 'Fakultas Belum Terpetakan' }}</strong>
        </p>
    </div>
    <a href="{{ route('mahasiswa.dashboard') }}" class="btn btn-light border">
        <i class="fas fa-arrow-left me-1"></i> Kembali ke Beranda
    </a>
</div>

@if (! $user->faculty_id)
    <div class="modern-card p-4 border-start border-4 border-danger">
        <div class="d-flex align-items-center gap-3">
            <span class="icon-box bg-danger-subtle text-danger"><i class="fas fa-triangle-exclamation"></i></span>
            <div>
                <div class="fw-bold text-dark">Fakultas Belum Terpetakan</div>
                <div class="small text-muted">Akun Anda belum memiliki pemetaan fakultas. Silakan hubungi panitia PEMIRA UNIMED untuk verifikasi data fakultas Anda.</div>
            </div>
        </div>
    </div>
@else
    @include('mahasiswa.partials.candidate_cards', [
        'candidates' => $candidates,
        'hasVoted' => $hasVoted,
        'scheduleState' => $scheduleState,
        'moduleLabel' => 'SEMAF',
        'voteRoute' => route('mahasiswa.semaf.store'),
    ])
@endif
@endsection
