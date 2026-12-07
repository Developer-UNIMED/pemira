@extends('layouts.app')

@section('title', 'Kelola Calon SEMA - PEMIRA UNIMED 2026')
@section('page_title', 'Calon SEMA')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <h4 class="fw-bold mb-1">Data Calon SEMA</h4>
        <p class="text-muted small mb-0">Senat Mahasiswa Universitas (calon individu tingkat universitas).</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.candidates.import.index') }}" class="btn btn-light border text-unimed">
            <i class="fas fa-file-excel me-1"></i> Import Excel
        </a>
        <a href="{{ route('admin.sema.create') }}" class="btn btn-unimed">
            <i class="fas fa-plus me-1"></i> Tambah Calon SEMA
        </a>
    </div>
</div>

<div class="modern-card p-3 p-md-4 mb-4">
    <form action="{{ route('admin.sema.index') }}" method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label for="schedule_id" class="form-label small fw-semibold text-muted mb-1">Jadwal PEMIRA</label>
            <select name="schedule_id" id="schedule_id" class="form-select">
                @foreach ($schedules as $schedule)
                    <option value="{{ $schedule->id }}" @selected($selectedScheduleId == $schedule->id)>
                        {{ $schedule->title }} {{ $schedule->is_active ? '(Aktif)' : '' }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label for="faculty_id" class="form-label small fw-semibold text-muted mb-1">Filter Fakultas (Prefix NIM)</label>
            <select name="faculty_id" id="faculty_id" class="form-select">
                <option value="">-- Semua Fakultas --</option>
                @foreach ($faculties as $faculty)
                    <option value="{{ $faculty->id }}" @selected($selectedFacultyId == $faculty->id)>
                        {{ $faculty->code }} - {{ $faculty->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-light border">
                <i class="fas fa-filter me-1 text-unimed"></i> Terapkan
            </button>
            @if ($selectedFacultyId)
                <a href="{{ route('admin.sema.index', ['schedule_id' => $selectedScheduleId]) }}" class="btn btn-light border text-muted">
                    Reset
                </a>
            @endif
        </div>
    </form>
</div>

@include('admin.partials.candidate_list', [
    'moduleKey' => 'sema',
    'moduleLabel' => 'SEMA',
    'showFaculty' => true,
    'editRouteName' => 'admin.sema.edit',
    'destroyRouteName' => 'admin.sema.destroy',
    'candidates' => $candidates,
])
@endsection
