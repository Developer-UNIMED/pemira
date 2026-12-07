@extends('layouts.app')

@section('title', 'Pengaturan Akun - PEMIRA UNIMED 2026')
@section('page_title', 'Pengaturan Akun')

@section('content')
@php
    $initials = collect(explode(' ', trim($user->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h4 class="fw-bold mb-1">Pengaturan Akun</h4>
        <p class="text-muted small mb-0">Kelola informasi nama, alamat email, dan kata sandi akun {{ $user->role->label() }} Anda.</p>
    </div>
    <a href="{{ $backRoute }}" class="btn btn-light border">
        <i class="fas fa-arrow-left me-1"></i> Kembali ke Dashboard
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="modern-card p-4 text-center h-100">
            <span class="avatar-circle mx-auto mb-3" style="width: 72px; height: 72px; font-size: 1.5rem;">
                {{ $initials }}
            </span>
            <h5 class="fw-bold mb-1">{{ $user->name }}</h5>
            <div class="text-muted small mb-3">{{ $user->email }}</div>
            <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill">
                <i class="fas fa-user-shield me-1"></i>{{ $user->role->label() }}
            </span>

            <hr class="my-4">

            <div class="text-start small text-muted">
                <div class="mb-2">
                    <i class="fas fa-circle-info text-unimed me-2"></i>
                    Email digunakan untuk masuk pada halaman <code>/administrator</code>.
                </div>
                <div>
                    <i class="fas fa-lock text-unimed me-2"></i>
                    Kosongkan bagian kata sandi apabila Anda hanya ingin mengubah nama atau email.
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="modern-card p-4">
            <form action="{{ $updateRoute }}" method="POST">
                @csrf
                @method('PUT')

                <h6 class="fw-bold text-dark mb-3">
                    <i class="fas fa-id-card text-unimed me-2"></i>Informasi Profil
                </h6>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="name" class="form-label fw-semibold small">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text"
                               id="name"
                               name="name"
                               value="{{ old('name', $user->name) }}"
                               class="form-control @error('name') is-invalid @enderror"
                               required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="email" class="form-label fw-semibold small">Alamat Email <span class="text-danger">*</span></label>
                        <input type="email"
                               id="email"
                               name="email"
                               value="{{ old('email', $user->email) }}"
                               class="form-control @error('email') is-invalid @enderror"
                               required>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <hr class="my-4">

                <h6 class="fw-bold text-dark mb-1">
                    <i class="fas fa-key text-unimed me-2"></i>Ubah Kata Sandi <span class="text-muted fw-normal small">(Opsional)</span>
                </h6>
                <p class="text-muted small mb-3">Isi kolom di bawah ini hanya jika Anda ingin mengganti kata sandi saat ini.</p>

                <div class="row g-3">
                    <div class="col-12">
                        <label for="current_password" class="form-label fw-semibold small">Kata Sandi Saat Ini</label>
                        <div class="input-group">
                            <input type="password"
                                   id="current_password"
                                   name="current_password"
                                   class="form-control @error('current_password') is-invalid @enderror"
                                   placeholder="Masukkan kata sandi saat ini">
                            <button type="button" class="btn btn-light border toggle-pass-btn" data-target="current_password" aria-label="Tampilkan Kata Sandi">
                                <i class="far fa-eye"></i>
                            </button>
                            @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label for="password" class="form-label fw-semibold small">Kata Sandi Baru</label>
                        <div class="input-group">
                            <input type="password"
                                   id="password"
                                   name="password"
                                   class="form-control @error('password') is-invalid @enderror"
                                   placeholder="Minimal 8 karakter">
                            <button type="button" class="btn btn-light border toggle-pass-btn" data-target="password" aria-label="Tampilkan Kata Sandi">
                                <i class="far fa-eye"></i>
                            </button>
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label for="password_confirmation" class="form-label fw-semibold small">Konfirmasi Kata Sandi Baru</label>
                        <div class="input-group">
                            <input type="password"
                                   id="password_confirmation"
                                   name="password_confirmation"
                                   class="form-control"
                                   placeholder="Ulangi kata sandi baru">
                            <button type="button" class="btn btn-light border toggle-pass-btn" data-target="password_confirmation" aria-label="Tampilkan Kata Sandi">
                                <i class="far fa-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
                    <a href="{{ $backRoute }}" class="btn btn-light border">Batal</a>
                    <button type="submit" class="btn btn-unimed px-4">
                        <i class="fas fa-save me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.toggle-pass-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = document.getElementById(btn.dataset.target);
            const icon = btn.querySelector('i');
            if (!input || !icon) return;
            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            icon.classList.toggle('fa-eye', !isPassword);
            icon.classList.toggle('fa-eye-slash', isPassword);
        });
    });
});
</script>
@endpush
