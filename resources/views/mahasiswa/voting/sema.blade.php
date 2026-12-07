@extends('layouts.app')

@section('title', 'Voting SEMA - PEMIRA UNIMED 2026')
@section('page_title', 'Bilik Suara SEMA')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <h4 class="fw-bold mb-1">Bilik Suara SEMA</h4>
        <p class="text-muted small mb-0">
            Senat Mahasiswa Universitas — Perwakilan Fakultas:
            <strong>{{ $user->faculty ? $user->faculty->code.' - '.$user->faculty->name : ($nimPrefix ? 'Prefix NIM '.$nimPrefix : 'Fakultas Belum Terpetakan') }}</strong>
        </p>
    </div>
    <a href="{{ route('mahasiswa.dashboard') }}" class="btn btn-light border">
        <i class="fas fa-arrow-left me-1"></i> Kembali ke Beranda
    </a>
</div>

@if (! $nimPrefix)
    <div class="modern-card p-4 border-start border-4 border-danger">
        <div class="d-flex align-items-center gap-3">
            <span class="icon-box bg-danger-subtle text-danger"><i class="fas fa-triangle-exclamation"></i></span>
            <div>
                <div class="fw-bold text-dark">Fakultas Belum Terpetakan</div>
                <div class="small text-muted">Akun Anda belum memiliki pemetaan fakultas atau NIM yang valid. Silakan hubungi panitia PEMIRA UNIMED untuk verifikasi data Anda.</div>
            </div>
        </div>
    </div>
@else
    @include('mahasiswa.partials.candidate_cards', [
        'candidates' => $candidates,
        'hasVoted' => $hasVoted,
        'scheduleState' => $scheduleState,
        'moduleLabel' => 'SEMA',
        'voteRoute' => route('mahasiswa.sema.store'),
    ])
@endif
@endsection
