@extends('layouts.guest')

@section('title', 'Login Mahasiswa - PEMIRA UNIMED 2026')

@section('content')
<div class="container py-3">
    <div class="mx-auto" style="max-width: 500px;">
        <div class="modern-card p-4 p-lg-5 bg-white">
            <div class="d-flex align-items-center gap-3 mb-4">
                <span class="login-brand-icon">
                    <i class="fas fa-vote-yea"></i>
                </span>
                <div>
                    <div class="fw-bold text-dark lh-sm" style="font-size: 1.05rem;">PEMIRA UNIMED 2026</div>
                    <small class="text-muted">Universitas Negeri Medan</small>
                </div>
            </div>

            <span class="badge rounded-pill px-3 py-2 mb-3 fw-semibold" style="background-color: #ecfdf5; color: #108a5d;">
                <i class="fas fa-user-graduate me-1"></i> Portal Pemilih Mahasiswa
            </span>

            <h3 class="fw-bold mb-2">Masuk dengan SSO UNIMED</h3>
            <p class="text-muted small mb-4">
                Gunakan akun mahasiswa UNIMED Anda untuk mengakses bilik suara <strong>SEMA</strong> dan <strong>SEMAF</strong>.
            </p>

            <div class="d-flex flex-column gap-2 mb-4">
                <div class="login-feature-item">
                    <span class="login-feature-icon"><i class="fas fa-landmark"></i></span>
                    <span>Voting <strong>SEMA</strong> tingkat Universitas</span>
                </div>
                <div class="login-feature-item">
                    <span class="login-feature-icon"><i class="fas fa-building-user"></i></span>
                    <span>Voting <strong>SEMAF</strong> sesuai Fakultas Anda</span>
                </div>
                <div class="login-feature-item">
                    <span class="login-feature-icon"><i class="fas fa-shield-halved"></i></span>
                    <span>1 Mahasiswa = 1 Suara per jenis calon</span>
                </div>
            </div>

            <div class="d-grid gap-2">
                <a href="{{ route('auth.keycloak.redirect') }}" class="btn btn-unimed btn-lg py-3 shadow-sm">
                    <i class="fas fa-right-to-bracket me-2"></i>Login Mahasiswa (SSO UNIMED)
                </a>
                <a href="{{ route('home') }}" class="btn btn-light border py-2 small text-muted">
                    <i class="fas fa-arrow-left me-1"></i> Kembali ke Beranda
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
