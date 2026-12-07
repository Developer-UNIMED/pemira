@extends('layouts.guest')

@section('title', 'Login Administrator & Pimpinan - PEMIRA UNIMED 2026')

@section('content')
<div class="container py-3">
    <div class="mx-auto" style="max-width: 460px;">
        <div class="modern-card p-4 p-lg-5 bg-white">
            <div class="d-flex align-items-center gap-3 mb-4">
                <span class="login-brand-icon">
                    <i class="fas fa-user-shield"></i>
                </span>
                <div>
                    <div class="fw-bold text-dark lh-sm" style="font-size: 1.05rem;">PEMIRA UNIMED 2026</div>
                    <small class="text-muted">Panel Administrator &amp; Pimpinan</small>
                </div>
            </div>

            <h3 class="fw-bold mb-1">Masuk Pengelola</h3>
            <p class="text-muted small mb-4">Khusus akun resmi Admin dan Pimpinan Universitas Negeri Medan.</p>

            @if ($errors->any())
                <div class="alert alert-danger border-0 rounded-3 small py-2 px-3 mb-3">
                    <i class="fas fa-circle-exclamation me-1"></i> {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('administrator.authenticate') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold small text-dark">Alamat Email</label>
                    <div class="input-group login-input-group">
                        <span class="input-group-text"><i class="far fa-envelope"></i></span>
                        <input type="email"
                               id="email"
                               name="email"
                               value="{{ old('email') }}"
                               class="form-control rounded-end-3 @error('email') is-invalid @enderror"
                               placeholder="admin@unimed.ac.id"
                               required
                               autofocus>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label fw-semibold small text-dark">Kata Sandi</label>
                    <div class="input-group login-input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password"
                               id="password"
                               name="password"
                               class="form-control @error('password') is-invalid @enderror"
                               placeholder="Masukkan kata sandi"
                               required>
                        <button type="button" class="btn btn-toggle-pass" id="togglePasswordBtn" aria-label="Tampilkan Kata Sandi">
                            <i class="far fa-eye" id="togglePasswordIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="remember" value="1" id="remember">
                        <label class="form-check-label small text-muted" for="remember">Ingat saya</label>
                    </div>
                    <span class="small text-muted"><i class="far fa-clock me-1 text-unimed"></i>WIB</span>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-slate-dark btn-lg py-2">
                        <i class="fas fa-arrow-right-to-bracket me-2"></i>Masuk Panel
                    </button>
                    <a href="{{ route('home') }}" class="btn btn-light border py-2 small text-muted">
                        <i class="fas fa-arrow-left me-1"></i> Kembali ke Beranda
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const btn = document.getElementById('togglePasswordBtn');
    const input = document.getElementById('password');
    const icon = document.getElementById('togglePasswordIcon');
    if (!btn || !input || !icon) return;

    btn.addEventListener('click', function () {
        const isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';
        icon.classList.toggle('fa-eye', !isPassword);
        icon.classList.toggle('fa-eye-slash', isPassword);
    });
});
</script>
@endpush
