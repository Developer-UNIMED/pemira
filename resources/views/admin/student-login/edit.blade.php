@extends('layouts.app')

@section('title', 'Akses Login Mahasiswa - PEMIRA UNIMED 2026')
@section('page_title', 'Akses Login Mahasiswa')

@section('content')
@php
    $selectedMode = old('mode', $settings['mode']);
    $allowUpcoming = (bool) old('allow_upcoming', $settings['allow_upcoming']);
    $closedMessage = old('closed_message', $settings['closed_message']);
    $schedule = $scheduleState['schedule'];
@endphp

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <h4 class="fw-bold mb-1">Akses Login Mahasiswa</h4>
        <p class="text-muted small mb-0">Atur apakah tombol dan route login SSO mahasiswa aktif otomatis mengikuti jadwal voting atau dikontrol manual.</p>
    </div>
    @if (config('pemira.schedule_menu_enabled'))
        <a href="{{ route('admin.schedules.index') }}" class="btn btn-light border">
            <i class="fas fa-calendar-alt me-1 text-unimed"></i> Kelola Jadwal Voting
        </a>
    @endif
</div>

<div class="modern-card p-4 mb-4 border-start border-4 {{ $loginState['is_enabled'] ? 'border-success' : 'border-danger' }}">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div class="d-flex align-items-center gap-3">
            <span class="icon-box {{ $loginState['is_enabled'] ? 'icon-box-emerald' : 'bg-danger-subtle text-danger' }}">
                <i class="fas {{ $loginState['is_enabled'] ? 'fa-lock-open' : 'fa-lock' }}"></i>
            </span>
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="fw-bold text-dark">Status Portal Login Mahasiswa Saat Ini:</span>
                    <span class="badge rounded-pill px-3 py-1 {{ $loginState['is_enabled'] ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                        {{ $loginState['is_enabled'] ? 'AKTIF (Dapat Login)' : 'NONAKTIF (Ditutup)' }}
                    </span>
                </div>
                <div class="small text-muted">{{ $loginState['reason'] }}</div>
            </div>
        </div>
        <div class="small text-md-end">
            <div class="text-muted">Status Jadwal Voting:</div>
            <div class="fw-semibold text-dark">
                @if ($schedule)
                    {{ $schedule->title }}
                    ({{ match ($scheduleState['status']) {
                        'open' => 'Berlangsung',
                        'upcoming' => 'Segera Dibuka',
                        'closed' => 'Selesai',
                        default => 'Nonaktif',
                    } }})
                @else
                    Belum ada jadwal aktif
                @endif
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="modern-card p-4">
            <form action="{{ route('admin.student-login.update') }}" method="POST">
                @csrf
                @method('PUT')

                <div class="mb-4">
                    <label class="form-label fw-bold text-dark mb-2">Mode Akses Login Mahasiswa</label>
                    <div class="d-flex flex-column gap-3">
                        <label class="border rounded-3 p-3 d-flex align-items-start gap-3 cursor-pointer {{ $selectedMode === 'auto' ? 'border-success bg-success-subtle bg-opacity-25' : '' }}">
                            <input class="form-check-input mt-1" type="radio" name="mode" value="auto" @checked($selectedMode === 'auto')>
                            <div>
                                <div class="fw-semibold text-dark">
                                    Otomatis Sesuai Jadwal Voting <span class="badge bg-success-subtle text-success ms-1">Rekomendasi</span>
                                </div>
                                <div class="small text-muted mt-1">
                                    Tombol dan route login mahasiswa otomatis <strong>nonaktif</strong> jika tidak ada jadwal aktif atau jadwal sudah selesai, dan otomatis <strong>aktif</strong> saat jadwal sedang berlangsung (serta saat <em>Upcoming</em> bila opsi di bawah aktif).
                                </div>
                            </div>
                        </label>

                        <label class="border rounded-3 p-3 d-flex align-items-start gap-3 cursor-pointer {{ $selectedMode === 'force_closed' ? 'border-danger bg-danger-subtle bg-opacity-25' : '' }}">
                            <input class="form-check-input mt-1" type="radio" name="mode" value="force_closed" @checked($selectedMode === 'force_closed')>
                            <div>
                                <div class="fw-semibold text-dark">Nonaktifkan Manual (Tutup Paksa)</div>
                                <div class="small text-muted mt-1">
                                    Menonaktifkan tombol login di landing page dan memblokir seluruh route login SSO mahasiswa (<code>/login</code>, <code>/auth/keycloak/*</code>) meskipun jadwal sedang berlangsung.
                                </div>
                            </div>
                        </label>

                        <label class="border rounded-3 p-3 d-flex align-items-start gap-3 cursor-pointer {{ $selectedMode === 'force_open' ? 'border-primary bg-primary-subtle bg-opacity-25' : '' }}">
                            <input class="form-check-input mt-1" type="radio" name="mode" value="force_open" @checked($selectedMode === 'force_open')>
                            <div>
                                <div class="fw-semibold text-dark">Aktifkan Manual (Buka Paksa)</div>
                                <div class="small text-muted mt-1">
                                    Membuka tombol dan route login mahasiswa untuk keperluan uji coba SSO meskipun belum ada jadwal aktif atau jadwal telah selesai. Pengiriman suara tetap dibatasi oleh jadwal aktif.
                                </div>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="rounded-3 bg-light border p-3 mb-4" id="upcoming-option-box">
                    <div class="form-check form-switch mb-0">
                        <input type="hidden" name="allow_upcoming" id="allow_upcoming_hidden" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="allow_upcoming" name="allow_upcoming" value="1" @checked($allowUpcoming)>
                        <label class="form-check-label fw-semibold text-dark" for="allow_upcoming">
                            Izinkan mahasiswa login saat jadwal berstatus "Segera Dibuka" (Upcoming)
                        </label>
                        <div class="small text-muted mt-1">
                            Berlaku pada mode <strong>Otomatis</strong>. Jika aktif, mahasiswa sudah bisa login sebelum jam mulai voting untuk melihat profil calon SEMA &amp; SEMAF, tetapi tombol pilih tetap terkunci hingga jadwal dibuka.
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="closed_message" class="form-label fw-semibold text-dark">Pesan Notifikasi Saat Login Ditutup <span class="text-muted fw-normal small">(Opsional)</span></label>
                    <input type="text"
                           name="closed_message"
                           id="closed_message"
                           class="form-control @error('closed_message') is-invalid @enderror"
                           value="{{ $closedMessage }}"
                           maxlength="255"
                           placeholder="Kosongkan untuk menggunakan pesan otomatis sesuai status jadwal">
                    @error('closed_message')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">Pesan ini tampil pada keterangan tombol landing page dan notifikasi ketika mahasiswa mengakses langsung URL login saat nonaktif.</div>
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-unimed px-4 py-2">
                        <i class="fas fa-floppy-disk me-1"></i> Simpan Pengaturan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="modern-card p-4 h-100">
            <h6 class="fw-bold mb-3"><i class="fas fa-shield-halved text-unimed me-2"></i>Cakupan Proteksi</h6>
            <ul class="small text-muted ps-3 mb-4 d-flex flex-column gap-2">
                <li><strong>Landing Page (<code>/</code>):</strong> Seluruh tombol login mahasiswa (Navbar, Hero, dan CTA bawah) otomatis dinonaktifkan saat akses ditutup.</li>
                <li><strong>Route Mahasiswa:</strong> Akses langsung ke <code>/login</code>, <code>/auth/keycloak/redirect</code>, dan <code>/auth/keycloak/callback</code> diarahkan kembali ke Landing Page dengan notifikasi.</li>
                <li><strong>Portal Admin:</strong> Route <code>/administrator</code> dan seluruh panel <code>/admin/*</code> <strong>tetap selalu aktif</strong> agar panitia dapat mengelola jadwal dan rekapitulasi kapan saja.</li>
            </ul>
            <div class="p-3 rounded-3 bg-light border small text-muted">
                <i class="fas fa-bolt text-unimed me-1"></i>
                Perubahan pengaturan langsung membersihkan cache halaman landing secara otomatis.
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modeInputs = document.querySelectorAll('input[name="mode"]');
    const upcomingBox = document.getElementById('upcoming-option-box');
    const upcomingCheckbox = document.getElementById('allow_upcoming');
    const upcomingHidden = document.getElementById('allow_upcoming_hidden');

    function syncUpcomingState() {
        const selected = document.querySelector('input[name="mode"]:checked')?.value;
        const isAuto = selected === 'auto';
        if (upcomingBox) {
            upcomingBox.classList.toggle('opacity-50', !isAuto);
        }
        if (upcomingCheckbox) {
            upcomingCheckbox.disabled = !isAuto;
        }
        if (upcomingHidden) {
            upcomingHidden.disabled = !isAuto;
        }
    }

    modeInputs.forEach((input) => input.addEventListener('change', syncUpcomingState));
    syncUpcomingState();
});
</script>
@endpush
