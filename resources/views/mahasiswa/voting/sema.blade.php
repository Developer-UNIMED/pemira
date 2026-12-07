@extends('layouts.app')

@section('title', 'Voting SEMA - PEMIRA UNIMED 2026')
@section('page_title', 'Bilik Suara SEMA')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <h4 class="fw-bold mb-1">Bilik Suara SEMA</h4>
        <p class="text-muted small mb-0">Senat Mahasiswa Universitas Negeri Medan — Pilih maksimal 1 calon.</p>
    </div>
    <a href="{{ route('mahasiswa.dashboard') }}" class="btn btn-light border">
        <i class="fas fa-arrow-left me-1"></i> Kembali ke Beranda
    </a>
</div>

@include('mahasiswa.partials.candidate_cards', [
    'candidates' => $candidates,
    'hasVoted' => $hasVoted,
    'scheduleState' => $scheduleState,
    'moduleLabel' => 'SEMA',
    'voteRoute' => route('mahasiswa.sema.store'),
])
@endsection
