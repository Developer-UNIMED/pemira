@extends('layouts.app')

@section('title', 'Edit Jadwal Voting - PEMIRA UNIMED 2026')
@section('page_title', 'Edit Jadwal Voting')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Edit Jadwal Voting</h4>
        <p class="text-muted small mb-0">Perbarui rentang waktu voting untuk {{ $schedule->title }}.</p>
    </div>
    <a href="{{ route('admin.schedules.index') }}" class="btn btn-light border">
        <i class="fas fa-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="modern-card p-4">
    <form action="{{ route('admin.schedules.update', $schedule->id) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="row g-3">
            <div class="col-12">
                <label for="title" class="form-label fw-semibold">Judul Pemilihan <span class="text-danger">*</span></label>
                <input type="text" name="title" id="title" value="{{ old('title', $schedule->title) }}"
                       class="form-control @error('title') is-invalid @enderror" required>
                @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
                <label for="start_at" class="form-label fw-semibold">Waktu Mulai (WIB) <span class="text-danger">*</span></label>
                <input type="datetime-local" name="start_at" id="start_at"
                       value="{{ old('start_at', $schedule->start_at->format('Y-m-d\TH:i')) }}"
                       class="form-control @error('start_at') is-invalid @enderror" required>
                @error('start_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
                <label for="end_at" class="form-label fw-semibold">Waktu Selesai (WIB) <span class="text-danger">*</span></label>
                <input type="datetime-local" name="end_at" id="end_at"
                       value="{{ old('end_at', $schedule->end_at->format('Y-m-d\TH:i')) }}"
                       class="form-control @error('end_at') is-invalid @enderror" required>
                @error('end_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-12">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1"
                           @checked(old('is_active', $schedule->is_active))>
                    <label class="form-check-label fw-semibold" for="is_active">
                        Jadwal Aktif
                    </label>
                </div>
            </div>
        </div>

        <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
            <a href="{{ route('admin.schedules.index') }}" class="btn btn-light border">Batal</a>
            <button type="submit" class="btn btn-unimed">
                <i class="fas fa-save me-1"></i> Perbarui Jadwal
            </button>
        </div>
    </form>
</div>
@endsection
