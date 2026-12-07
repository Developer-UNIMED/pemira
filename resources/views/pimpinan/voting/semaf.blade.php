@extends('layouts.app')

@section('title', 'Hasil SEMAF - Hasil Voting Pimpinan')
@section('page_title', 'Hasil Voting — SEMAF')

@push('styles')
<link href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
@endpush

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <h4 class="fw-bold mb-1">Hasil Voting SEMAF</h4>
        <p class="text-muted small mb-0">Rekapitulasi seluruh calon Senat Mahasiswa Fakultas beserta jumlah pemilih.</p>
    </div>
    <a href="{{ route('pimpinan.voting.export', ['schedule_id' => $selectedSchedule?->id]) }}" class="btn btn-unimed">
        <i class="fas fa-file-excel me-1"></i> Export Excel (.xlsx)
    </a>
</div>

<div class="modern-card p-3 p-md-4 mb-4">
    <form action="{{ route('pimpinan.voting.semaf') }}" method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label for="schedule_id" class="form-label small fw-semibold text-muted mb-1">Jadwal Pemilihan</label>
            <select name="schedule_id" id="schedule_id" class="form-select">
                @foreach ($schedules as $schedule)
                    <option value="{{ $schedule->id }}" @selected($selectedSchedule?->id == $schedule->id)>
                        {{ $schedule->title }} {{ $schedule->is_active ? '(Aktif)' : '' }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label for="faculty_id" class="form-label small fw-semibold text-muted mb-1">Filter Fakultas</label>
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
                <i class="fas fa-filter me-1 text-primary"></i> Terapkan
            </button>
            @if ($selectedFacultyId)
                <a href="{{ route('pimpinan.voting.semaf', ['schedule_id' => $selectedSchedule?->id]) }}" class="btn btn-light border text-muted">
                    Reset
                </a>
            @endif
        </div>
        <div class="col-md text-md-end">
            <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill fs-6">
                Total Pemilih SEMAF: {{ number_format($total_votes) }} Suara
            </span>
        </div>
    </form>
</div>

<div class="modern-card p-3 p-md-4">
    <div class="table-responsive">
        <table id="tableHasilSemaf" class="table table-hover table-modern align-middle w-100">
            <thead>
                <tr>
                    <th style="width: 60px;">No</th>
                    <th style="width: 70px;">Foto</th>
                    <th>Fakultas</th>
                    <th>Nama Calon</th>
                    <th>NIM</th>
                    <th class="text-end">Jumlah Pemilih</th>
                    <th style="width: 220px;">Persentase Fakultas</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($candidates as $index => $row)
                    @php
                        $candidate = $row['candidate'];
                        $faculty = $row['faculty'];
                    @endphp
                    <tr>
                        <td class="fw-semibold text-muted">{{ $index + 1 }}</td>
                        <td>
                            <img src="{{ $candidate->photoUrl() }}" alt="{{ $candidate->name }}" class="table-thumb" referrerpolicy="no-referrer" onerror="this.onerror=null;this.src='{{ $candidate->fallbackAvatarUrl() }}';">
                        </td>
                        <td>
                            <span class="badge bg-primary-subtle text-primary">{{ $faculty?->code ?? '-' }}</span>
                            <div class="small text-muted">{{ $faculty?->name ?? '-' }}</div>
                        </td>
                        <td class="fw-semibold text-dark">{{ $candidate->name }}</td>
                        <td><span class="badge bg-light text-dark border fw-medium">{{ $candidate->nim }}</span></td>
                        <td class="text-end fw-bold text-primary" data-order="{{ $row['votes_count'] }}">
                            {{ number_format($row['votes_count']) }}
                        </td>
                        <td data-order="{{ $row['percentage'] }}">
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress flex-grow-1 rounded-pill" style="height: 8px;">
                                    <div class="progress-bar bg-primary rounded-pill" style="width: {{ $row['percentage'] }}%"></div>
                                </div>
                                <span class="small fw-semibold text-muted" style="min-width: 52px;">{{ $row['percentage'] }}%</span>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.bootstrap5.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    new DataTable('#tableHasilSemaf', {
        order: [[5, 'desc']],
        pageLength: 10,
        columnDefs: [
            { orderable: false, targets: [1] }
        ],
        language: {
            search: 'Cari calon / fakultas:',
            lengthMenu: 'Tampilkan _MENU_ data',
            info: 'Menampilkan _START_ - _END_ dari _TOTAL_ calon',
            infoEmpty: 'Belum ada data calon SEMAF',
            zeroRecords: 'Tidak ada calon yang cocok dengan pencarian',
            paginate: {
                first: 'Awal',
                last: 'Akhir',
                next: 'Berikutnya',
                previous: 'Sebelumnya'
            }
        }
    });
});
</script>
@endpush
