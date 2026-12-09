@extends('layouts.app')

@section('title', 'Reset Suara Voting - PEMIRA UNIMED 2026')
@section('page_title', 'Reset Suara Voting')

@section('content')
@php
    $selectedId = old('election_schedule_id', $selectedScheduleId);
    $selectedScope = old('scope', 'all');
    $scheduleStatsMap = [];
    foreach ($scheduleRows as $row) {
        $scheduleStatsMap[$row['schedule']->id] = [
            'title' => $row['schedule']->title,
            'sema' => $row['semaVotes'],
            'semaf' => $row['semafVotes'],
            'all' => $row['totalVotes'],
            'voters' => $row['distinctVoters'],
        ];
    }
@endphp

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <h4 class="fw-bold mb-1">Reset Suara Voting</h4>
        <p class="text-muted small mb-0">Hapus data suara masuk pada jadwal voting tertentu agar proses pemilihan dapat dimulai ulang dari nol.</p>
    </div>
    @if (config('pemira.schedule_menu_enabled'))
        <a href="{{ route('admin.schedules.index') }}" class="btn btn-light border">
            <i class="fas fa-calendar-alt me-1 text-unimed"></i> Kelola Jadwal Voting
        </a>
    @endif
</div>

<div class="modern-card p-3 p-md-4 mb-4 border-start border-4 border-danger">
    <div class="d-flex align-items-start gap-3">
        <span class="icon-box bg-danger-subtle text-danger flex-shrink-0">
            <i class="fas fa-triangle-exclamation"></i>
        </span>
        <div>
            <div class="fw-bold text-dark mb-1">Perhatian — Tindakan Permanen</div>
            <div class="small text-muted">
                Reset suara akan <strong>menghapus permanen</strong> seluruh rekaman suara sesuai jadwal dan cakupan yang dipilih sehingga mahasiswa dapat memberikan suara kembali.
                Data <strong>Calon SEMA/SEMAF</strong>, <strong>Jadwal Voting</strong>, <strong>Master Fakultas</strong>, dan <strong>Akun Mahasiswa</strong> tidak akan terhapus.
            </div>
        </div>
    </div>
</div>

@if ($errors->any())
    <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-4">
        <div class="fw-semibold mb-1"><i class="fas fa-circle-xmark me-1"></i> Reset suara gagal diproses:</div>
        <ul class="mb-0 small ps-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row g-4">
    <div class="col-lg-5">
        <div class="modern-card p-4 h-100">
            <div class="d-flex align-items-center gap-2 mb-3">
                <span class="icon-box bg-danger-subtle text-danger" style="width: 38px; height: 38px; font-size: 0.95rem;">
                    <i class="fas fa-rotate-left"></i>
                </span>
                <div>
                    <h6 class="fw-bold mb-0">Formulir Reset Suara</h6>
                    <small class="text-muted">Memerlukan konfirmasi password akun Admin</small>
                </div>
            </div>

            @if (count($scheduleRows) === 0)
                <div class="text-center py-4 text-muted small">
                    <i class="fas fa-calendar-xmark fa-2x mb-2 d-block opacity-50"></i>
                    Belum ada jadwal voting yang tersedia.
                </div>
            @else
                <form id="vote-reset-form" action="{{ route('admin.vote-reset.destroy') }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="password" id="reset_admin_password">

                    <div class="mb-3">
                        <label for="election_schedule_id" class="form-label small fw-semibold text-muted">Pilih Jadwal Voting</label>
                        <select name="election_schedule_id" id="election_schedule_id" class="form-select @error('election_schedule_id') is-invalid @enderror" required>
                            @foreach ($scheduleRows as $row)
                                @php $schedule = $row['schedule']; @endphp
                                <option value="{{ $schedule->id }}" @selected($selectedId == $schedule->id)>
                                    {{ $schedule->title }} {{ $schedule->is_active ? '(Aktif)' : '' }} — {{ number_format($row['totalVotes']) }} suara
                                </option>
                            @endforeach
                        </select>
                        @error('election_schedule_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-muted d-block">Cakupan Reset Suara</label>
                        <div class="d-flex flex-column gap-2">
                            <label class="border rounded-3 p-3 d-flex align-items-start gap-2 cursor-pointer bg-light bg-opacity-50">
                                <input class="form-check-input mt-1" type="radio" name="scope" value="all" @checked($selectedScope === 'all')>
                                <div>
                                    <div class="fw-semibold small text-dark">Semua Suara (SEMA &amp; SEMAF)</div>
                                    <div class="text-muted" style="font-size: 0.78rem;">Menghapus seluruh suara SEMA dan SEMAF pada jadwal terpilih.</div>
                                </div>
                            </label>
                            <label class="border rounded-3 p-3 d-flex align-items-start gap-2 cursor-pointer">
                                <input class="form-check-input mt-1" type="radio" name="scope" value="sema" @checked($selectedScope === 'sema')>
                                <div>
                                    <div class="fw-semibold small text-dark">Hanya Suara SEMA</div>
                                    <div class="text-muted" style="font-size: 0.78rem;">Suara SEMAF pada jadwal terpilih tetap dipertahankan.</div>
                                </div>
                            </label>
                            <label class="border rounded-3 p-3 d-flex align-items-start gap-2 cursor-pointer">
                                <input class="form-check-input mt-1" type="radio" name="scope" value="semaf" @checked($selectedScope === 'semaf')>
                                <div>
                                    <div class="fw-semibold small text-dark">Hanya Suara SEMAF</div>
                                    <div class="text-muted" style="font-size: 0.78rem;">Suara SEMA pada jadwal terpilih tetap dipertahankan.</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="rounded-3 bg-light border p-3 mb-4">
                        <div class="small text-muted mb-1">Estimasi suara yang akan dihapus:</div>
                        <div class="d-flex align-items-baseline justify-content-between">
                            <span class="fw-bold fs-4 text-danger" id="preview-delete-count">0</span>
                            <span class="small text-muted" id="preview-scope-text">suara (Semua: SEMA &amp; SEMAF)</span>
                        </div>
                    </div>

                    <button type="button" id="btn-trigger-reset" class="btn btn-danger w-100 py-2 fw-semibold">
                        <i class="fas fa-trash-can-arrow-up me-1"></i> Reset Suara Voting
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="col-lg-7">
        <div class="modern-card overflow-hidden h-100">
            <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="fw-bold mb-0">Ringkasan Suara per Jadwal</h6>
                    <small class="text-muted">Pantau jumlah suara SEMA, SEMAF, dan pemilih unik sebelum melakukan reset</small>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover table-modern mb-0">
                    <thead>
                        <tr>
                            <th>Jadwal Pemilihan</th>
                            <th class="text-center">SEMA</th>
                            <th class="text-center">SEMAF</th>
                            <th class="text-center">Pemilih Unik</th>
                            <th class="text-end">Pilih</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($scheduleRows as $row)
                            @php
                                $schedule = $row['schedule'];
                                $status = $schedule->status();
                                $badgeClass = match ($status) {
                                    'open' => 'bg-success-subtle text-success',
                                    'upcoming' => 'bg-info-subtle text-info',
                                    'closed' => 'bg-secondary-subtle text-secondary',
                                    default => 'bg-light text-muted border',
                                };
                                $statusText = match ($status) {
                                    'open' => 'Berlangsung',
                                    'upcoming' => 'Akan Datang',
                                    'closed' => 'Selesai',
                                    default => 'Nonaktif',
                                };
                            @endphp
                            <tr class="{{ $selectedId == $schedule->id ? 'table-light' : '' }}">
                                <td>
                                    <div class="fw-semibold text-dark">{{ $schedule->title }}</div>
                                    <div class="d-flex align-items-center gap-2 mt-1">
                                        <span class="badge {{ $badgeClass }} rounded-pill" style="font-size: 0.7rem;">{{ $statusText }}</span>
                                        <span class="small text-muted">{{ $schedule->start_at->format('d M Y') }}</span>
                                    </div>
                                </td>
                                <td class="text-center fw-semibold">{{ number_format($row['semaVotes']) }}</td>
                                <td class="text-center fw-semibold">{{ number_format($row['semafVotes']) }}</td>
                                <td class="text-center">
                                    <span class="badge bg-primary-subtle text-primary px-2 py-1 rounded-pill">
                                        {{ number_format($row['distinctVoters']) }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <button type="button"
                                            class="btn btn-sm btn-light border text-danger btn-select-schedule"
                                            data-schedule-id="{{ $schedule->id }}">
                                        Pilih
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="fas fa-inbox fa-2x mb-2 d-block opacity-50"></i>
                                    Belum ada data jadwal voting.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const statsMap = @json($scheduleStatsMap);
    const scheduleSelect = document.getElementById('election_schedule_id');
    const scopeInputs = document.querySelectorAll('input[name="scope"]');
    const previewCount = document.getElementById('preview-delete-count');
    const previewScope = document.getElementById('preview-scope-text');
    const triggerBtn = document.getElementById('btn-trigger-reset');
    const form = document.getElementById('vote-reset-form');
    const passwordInput = document.getElementById('reset_admin_password');

    if (!scheduleSelect || !form || !triggerBtn) return;

    const scopeLabels = {
        all: 'Semua (SEMA & SEMAF)',
        sema: 'SEMA saja',
        semaf: 'SEMAF saja',
    };

    function getSelectedScope() {
        const checked = document.querySelector('input[name="scope"]:checked');
        return checked ? checked.value : 'all';
    }

    function updatePreview() {
        const scheduleId = scheduleSelect.value;
        const scope = getSelectedScope();
        const stats = statsMap[scheduleId] || { title: '-', all: 0, sema: 0, semaf: 0 };
        const count = stats[scope] ?? 0;

        previewCount.textContent = Number(count).toLocaleString('id-ID');
        previewScope.textContent = 'suara (' + (scopeLabels[scope] || scopeLabels.all) + ')';
    }

    scheduleSelect.addEventListener('change', updatePreview);
    scopeInputs.forEach((input) => input.addEventListener('change', updatePreview));

    document.querySelectorAll('.btn-select-schedule').forEach((btn) => {
        btn.addEventListener('click', function () {
            scheduleSelect.value = this.dataset.scheduleId;
            updatePreview();
            scheduleSelect.focus();
        });
    });

    updatePreview();

    triggerBtn.addEventListener('click', function () {
        const scheduleId = scheduleSelect.value;
        const scope = getSelectedScope();
        const stats = statsMap[scheduleId] || { title: '-', all: 0, sema: 0, semaf: 0 };
        const count = stats[scope] ?? 0;
        const scopeLabel = scopeLabels[scope] || scopeLabels.all;

        const escapeHtml = (str) => String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');

        Swal.fire({
            title: 'Konfirmasi Reset Suara Voting',
            html:
                '<div class="text-start small mb-3">' +
                    '<p class="mb-2">Anda akan menghapus permanen suara pada:</p>' +
                    '<ul class="mb-2">' +
                        '<li><strong>Jadwal:</strong> ' + escapeHtml(stats.title) + '</li>' +
                        '<li><strong>Cakupan:</strong> ' + escapeHtml(scopeLabel) + '</li>' +
                        '<li><strong>Jumlah suara dihapus:</strong> <span class="text-danger fw-bold">' + Number(count).toLocaleString('id-ID') + ' suara</span></li>' +
                    '</ul>' +
                    '<p class="text-danger mb-0">Tindakan ini tidak dapat dibatalkan. Masukkan password akun Admin Anda untuk melanjutkan.</p>' +
                '</div>',
            icon: 'warning',
            input: 'password',
            inputPlaceholder: 'Masukkan password akun Admin...',
            inputAttributes: {
                autocapitalize: 'off',
                autocorrect: 'off',
                autocomplete: 'current-password'
            },
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="fas fa-rotate-left me-1"></i> Ya, Reset Suara',
            cancelButtonText: 'Batal',
            preConfirm: (password) => {
                if (!password || password.trim() === '') {
                    Swal.showValidationMessage('Password akun Admin wajib diisi.');
                    return false;
                }
                return password;
            }
        }).then((result) => {
            if (result.isConfirmed && result.value) {
                passwordInput.value = result.value;
                form.submit();
            }
        });
    });
});
</script>
@endpush
