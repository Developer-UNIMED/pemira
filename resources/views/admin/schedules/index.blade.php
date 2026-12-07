@extends('layouts.app')

@section('title', 'Jadwal Voting Global - PEMIRA UNIMED 2026')
@section('page_title', 'Jadwal Voting Global')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <h4 class="fw-bold mb-1">Jadwal Voting Global</h4>
        <p class="text-muted small mb-0">Rentang waktu voting berlaku serentak untuk modul SEMA dan SEMAF (Zona Waktu WIB).</p>
    </div>
    <a href="{{ route('admin.schedules.create') }}" class="btn btn-unimed">
        <i class="fas fa-plus me-1"></i> Buat Jadwal Baru
    </a>
</div>

<div class="modern-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover table-modern mb-0">
            <thead>
                <tr>
                    <th>Judul Pemilihan</th>
                    <th>Waktu Mulai</th>
                    <th>Waktu Selesai</th>
                    <th>Status</th>
                    <th class="text-end" style="width: 220px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($schedules as $schedule)
                    @php
                        $status = $schedule->status();
                        $badgeClass = match ($status) {
                            'open' => 'bg-success-subtle text-success',
                            'upcoming' => 'bg-info-subtle text-info',
                            'closed' => 'bg-secondary-subtle text-secondary',
                            default => 'bg-light text-muted border',
                        };
                        $statusText = match ($status) {
                            'open' => 'Aktif & Berlangsung',
                            'upcoming' => 'Aktif (Akan Datang)',
                            'closed' => 'Selesai',
                            default => 'Nonaktif',
                        };
                    @endphp
                    <tr>
                        <td class="fw-semibold text-dark">{{ $schedule->title }}</td>
                        <td class="small">{{ $schedule->start_at->format('d M Y, H:i') }} WIB</td>
                        <td class="small">{{ $schedule->end_at->format('d M Y, H:i') }} WIB</td>
                        <td><span class="badge {{ $badgeClass }} px-3 py-2 rounded-pill">{{ $statusText }}</span></td>
                        <td class="text-end">
                            @if (! $schedule->is_active)
                                <form action="{{ route('admin.schedules.activate', $schedule->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-light border text-success" title="Aktifkan Jadwal">
                                        <i class="fas fa-power-off me-1"></i>Aktifkan
                                    </button>
                                </form>
                            @endif
                            <a href="{{ route('admin.schedules.edit', $schedule->id) }}" class="btn btn-sm btn-light border text-primary" title="Edit">
                                <i class="fas fa-pen-to-square"></i>
                            </a>
                            <form id="delete-schedule-{{ $schedule->id }}" action="{{ route('admin.schedules.destroy', $schedule->id) }}" method="POST" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="button" class="btn btn-sm btn-light border text-danger"
                                        onclick="confirmDelete('delete-schedule-{{ $schedule->id }}', 'Jadwal {{ $schedule->title }}')"
                                        title="Hapus">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">
                            <i class="fas fa-calendar-xmark fa-2x mb-2 d-block opacity-50"></i>
                            Belum ada jadwal voting yang dibuat.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
