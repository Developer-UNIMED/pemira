<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PEMIRA UNIMED 2026 — Pemilihan Raya Mahasiswa Universitas Negeri Medan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('css/pemira.css') }}" rel="stylesheet">
</head>
<body class="landing-page">
    @php
        $schedule = $scheduleState['schedule'];
        $authUser = auth()->user();
        $studentLoginEnabled = (bool) ($studentLoginState['is_enabled'] ?? false);
        $studentLoginReason = (string) ($studentLoginState['reason'] ?? '');
    @endphp

    {{-- NAVBAR --}}
    <nav class="navbar navbar-expand-lg landing-navbar sticky-top py-2">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 text-decoration-none" href="{{ route('home') }}">
                <span class="login-brand-icon" style="width: 40px; height: 40px; border-radius: 12px; font-size: 1rem;">
                    <i class="fas fa-vote-yea"></i>
                </span>
                <div>
                    <div class="fw-bold text-dark lh-sm" style="font-size: 1rem;">PEMIRA UNIMED</div>
                    <small class="text-muted d-block" style="font-size: 0.72rem;">Universitas Negeri Medan &bull; 2026</small>
                </div>
            </a>

            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#landingNav" aria-controls="landingNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="landingNav">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-1">
                    <li class="nav-item"><a class="nav-link" href="#beranda">Beranda</a></li>
                    <li class="nav-item"><a class="nav-link" href="#tentang-lembaga">SEMA &amp; SEMAF</a></li>
                    <li class="nav-item"><a class="nav-link" href="#cara-voting">Cara Voting</a></li>
                    <li class="nav-item"><a class="nav-link" href="#jadwal">Jadwal</a></li>
                </ul>

                <div class="d-flex align-items-center gap-2">
                    @if ($authUser)
                        <a href="{{ route($authUser->role->dashboardRoute()) }}" class="btn btn-unimed px-4">
                            <i class="fas fa-gauge-high me-1"></i> Ke Dashboard
                        </a>
                    @elseif ($studentLoginEnabled)
                        <a href="{{ route('auth.keycloak.redirect') }}" class="btn btn-unimed px-4">
                            <i class="fas fa-right-to-bracket me-1"></i> Login Mahasiswa (SSO)
                        </a>
                    @else
                        <button type="button" class="btn btn-secondary px-4 opacity-75" disabled aria-disabled="true" title="{{ $studentLoginReason }}">
                            <i class="fas fa-lock me-1"></i> Login Mahasiswa Ditutup
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </nav>

    {{-- HERO SECTION --}}
    <section id="beranda" class="py-5 py-lg-6">
        <div class="container py-lg-4">
            @if (session('error'))
                <div class="alert alert-warning border-0 shadow-sm rounded-4 d-flex align-items-center gap-3 mb-4" role="alert">
                    <span class="icon-box icon-box-amber flex-shrink-0" style="width: 38px; height: 38px; font-size: 0.95rem;">
                        <i class="fas fa-lock"></i>
                    </span>
                    <div class="small fw-medium text-dark">{{ session('error') }}</div>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif
            <div class="row align-items-center g-5">
                <div class="col-lg-7">
                    <span class="badge rounded-pill px-3 py-2 mb-3 fw-semibold" style="background-color: #ecfdf5; color: #108a5d; border: 1px solid #d1fae5;">
                        <i class="fas fa-sparkles me-1"></i> Pemilihan Raya Mahasiswa UNIMED 2026
                    </span>

                    <h1 class="display-5 fw-extrabold mb-3 lh-sm" style="font-weight: 800;">
                        Suaramu Menentukan <span class="text-unimed">Masa Depan</span> Mahasiswa UNIMED
                    </h1>

                    <p class="lead text-muted mb-4" style="font-size: 1.08rem;">
                        Saatnya berpartisipasi aktif dalam demokrasi kampus! Pilih wakil legislatif mahasiswa terbaik di tingkat Universitas (<strong>SEMA</strong>) dan Fakultas (<strong>SEMAF</strong>) secara cepat, rahasia, dan transparan dari mana saja.
                    </p>

                    <div class="d-flex flex-wrap gap-3 mb-3">
                        @if ($authUser)
                            <a href="{{ route($authUser->role->dashboardRoute()) }}" class="btn btn-unimed btn-lg px-4 py-3 shadow-sm">
                                <i class="fas fa-vote-yea me-2"></i>Lanjutkan ke Dashboard
                            </a>
                        @elseif ($studentLoginEnabled)
                            <a href="{{ route('auth.keycloak.redirect') }}" class="btn btn-unimed btn-lg px-4 py-3 shadow-sm">
                                <i class="fas fa-right-to-bracket me-2"></i>Mulai Voting via SSO UNIMED
                            </a>
                        @else
                            <button type="button" class="btn btn-secondary btn-lg px-4 py-3 opacity-75" disabled aria-disabled="true" title="{{ $studentLoginReason }}">
                                <i class="fas fa-lock me-2"></i>Login Mahasiswa Ditutup
                            </button>
                        @endif
                        <a href="#tentang-lembaga" class="btn btn-light border btn-lg px-4 py-3">
                            <i class="fas fa-circle-info me-2 text-unimed"></i>Kenali SEMA &amp; SEMAF
                        </a>
                    </div>

                    @if (! $authUser && ! $studentLoginEnabled && $studentLoginReason !== '')
                        <div class="small text-muted mb-4">
                            <i class="fas fa-circle-info text-warning me-1"></i>{{ $studentLoginReason }}
                        </div>
                    @else
                        <div class="mb-2"></div>
                    @endif

                    <div class="d-flex flex-wrap gap-4 small text-muted pt-2">
                        <div><i class="fas fa-shield-halved text-unimed me-1"></i> SSO Resmi UNIMED</div>
                        <div><i class="fas fa-user-check text-unimed me-1"></i> 1 Mahasiswa = 1 Suara</div>
                        <div><i class="fas fa-bolt text-unimed me-1"></i> Cepat &amp; Real-Time</div>
                    </div>
                </div>

                <div class="col-lg-5" id="jadwal">
                    <div class="modern-card p-4 p-lg-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <span class="badge bg-light text-dark border px-3 py-2 rounded-pill fw-semibold">
                                <i class="far fa-calendar-check text-unimed me-1"></i> Jadwal Pemilihan
                            </span>
                            <span class="badge {{ $scheduleState['is_open'] ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' }} px-3 py-2 rounded-pill">
                                {{ $scheduleState['is_open'] ? 'Voting Dibuka' : ($scheduleState['status'] === 'upcoming' ? 'Segera Dibuka' : 'Tutup / Menunggu') }}
                            </span>
                        </div>

                        @if ($schedule)
                            <h4 class="fw-bold mb-1">{{ $schedule->title }}</h4>
                            <p class="small text-muted mb-3">
                                {{ $schedule->start_at->translatedFormat('d F Y, H:i') }} &ndash; {{ $schedule->end_at->translatedFormat('H:i') }} WIB
                            </p>

                            <div class="p-3 rounded-4 mb-4" style="background-color: #f8fafc; border: 1px solid #e8edf5;">
                                <div class="small text-muted mb-1">{{ $scheduleState['message'] }}</div>
                                @if (in_array($scheduleState['status'], ['open', 'upcoming'], true))
                                    <div class="fw-bold text-unimed fs-5 mt-1" id="landing-countdown"
                                         data-target="{{ ($scheduleState['status'] === 'open' ? $schedule->end_at : $schedule->start_at)->toIso8601String() }}"
                                         data-prefix="{{ $scheduleState['status'] === 'open' ? 'Berakhir dalam ' : 'Dimulai dalam ' }}">
                                        Menghitung...
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="p-3 rounded-4 mb-4 bg-light text-muted small">
                                {{ $scheduleState['message'] }}
                            </div>
                        @endif

                        <div class="row g-3 text-center">
                            <div class="col-4">
                                <div class="p-3 rounded-4" style="background-color: #ecfdf5;">
                                    <div class="fs-4 fw-bold text-unimed">{{ $semaCount }}</div>
                                    <div class="small text-muted fw-medium">Calon SEMA</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-3 rounded-4" style="background-color: #eef2ff;">
                                    <div class="fs-4 fw-bold text-primary">{{ $semafCount }}</div>
                                    <div class="small text-muted fw-medium">Calon SEMAF</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="p-3 rounded-4" style="background-color: #fffbeb;">
                                    <div class="fs-4 fw-bold text-warning">{{ $facultyCount }}</div>
                                    <div class="small text-muted fw-medium">Fakultas</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION: MENGENAL SEMA & SEMAF --}}
    <section id="tentang-lembaga" class="py-5 bg-white border-top border-bottom">
        <div class="container py-3">
            <div class="text-center mx-auto mb-5" style="max-width: 680px;">
                <span class="badge rounded-pill px-3 py-2 mb-2 fw-semibold" style="background-color: #ecfdf5; color: #108a5d;">
                    Edukasi Pemilih
                </span>
                <h2 class="fw-bold mb-2">Mengenal SEMA &amp; SEMAF dan Fungsinya</h2>
                <p class="text-muted mb-0">
                    Sebelum menentukan pilihan, kenali peran strategis dua lembaga legislatif mahasiswa di Universitas Negeri Medan.
                </p>
            </div>

            <div class="row g-4">
                {{-- SEMA --}}
                <div class="col-lg-6">
                    <div class="org-card p-4 p-lg-5 h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <span class="icon-box icon-box-emerald" style="width: 54px; height: 54px; border-radius: 14px;">
                                    <i class="fas fa-landmark fa-lg"></i>
                                </span>
                                <div>
                                    <span class="badge bg-success-subtle text-success rounded-pill mb-1">Tingkat Universitas</span>
                                    <h4 class="fw-bold mb-0">SEMA (Senat Mahasiswa Universitas)</h4>
                                </div>
                            </div>

                            <p class="text-muted mb-4">
                                <strong>SEMA</strong> adalah lembaga legislatif tertinggi mahasiswa di tingkat Universitas Negeri Medan yang mewakili kepentingan seluruh mahasiswa lintas fakultas.
                            </p>

                            <h6 class="fw-bold text-dark mb-3">Fungsi Utama SEMA:</h6>
                            <div class="d-flex flex-column gap-3 mb-4">
                                <div class="d-flex gap-3">
                                    <span class="login-feature-icon mt-1"><i class="fas fa-scale-balanced"></i></span>
                                    <div>
                                        <div class="fw-semibold text-dark small">Fungsi Legislasi</div>
                                        <div class="small text-muted">Merancang, membahas, dan menetapkan peraturan serta ketetapan organisasi kemahasiswaan tingkat universitas.</div>
                                    </div>
                                </div>
                                <div class="d-flex gap-3">
                                    <span class="login-feature-icon mt-1"><i class="fas fa-magnifying-glass-chart"></i></span>
                                    <div>
                                        <div class="fw-semibold text-dark small">Fungsi Pengawasan</div>
                                        <div class="small text-muted">Mengawasi pelaksanaan program kerja serta penggunaan anggaran lembaga kemahasiswaan tingkat universitas agar transparan.</div>
                                    </div>
                                </div>
                                <div class="d-flex gap-3">
                                    <span class="login-feature-icon mt-1"><i class="fas fa-bullhorn"></i></span>
                                    <div>
                                        <div class="fw-semibold text-dark small">Fungsi Aspirasi &amp; Advokasi</div>
                                        <div class="small text-muted">Menampung dan memperjuangkan aspirasi mahasiswa UNIMED terkait kebijakan akademik, fasilitas, dan kesejahteraan kampus.</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="p-3 rounded-3 small" style="background-color: #ecfdf5; color: #0b6e49;">
                            <i class="fas fa-circle-check me-1"></i>
                            <strong>Hak Suara Anda:</strong> Seluruh mahasiswa UNIMED berhak memilih <strong>1 calon SEMA</strong>.
                        </div>
                    </div>
                </div>

                {{-- SEMAF --}}
                <div class="col-lg-6">
                    <div class="org-card p-4 p-lg-5 h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <span class="icon-box icon-box-indigo" style="width: 54px; height: 54px; border-radius: 14px;">
                                    <i class="fas fa-building-user fa-lg"></i>
                                </span>
                                <div>
                                    <span class="badge bg-primary-subtle text-primary rounded-pill mb-1">Tingkat Fakultas</span>
                                    <h4 class="fw-bold mb-0">SEMAF (Senat Mahasiswa Fakultas)</h4>
                                </div>
                            </div>

                            <p class="text-muted mb-4">
                                <strong>SEMAF</strong> adalah lembaga legislatif mahasiswa di tingkat Fakultas yang menjadi representasi langsung mahasiswa pada fakultas masing-masing.
                            </p>

                            <h6 class="fw-bold text-dark mb-3">Fungsi Utama SEMAF:</h6>
                            <div class="d-flex flex-column gap-3 mb-4">
                                <div class="d-flex gap-3">
                                    <span class="login-feature-icon mt-1" style="background-color: #eef2ff; color: #4f46e5;"><i class="fas fa-file-signature"></i></span>
                                    <div>
                                        <div class="fw-semibold text-dark small">Legislasi Lingkup Fakultas</div>
                                        <div class="small text-muted">Menyusun pedoman dan aturan teknis organisasi kemahasiswaan sesuai kebutuhan serta karakteristik fakultas.</div>
                                    </div>
                                </div>
                                <div class="d-flex gap-3">
                                    <span class="login-feature-icon mt-1" style="background-color: #eef2ff; color: #4f46e5;"><i class="fas fa-clipboard-check"></i></span>
                                    <div>
                                        <div class="fw-semibold text-dark small">Pengawasan Organisasi Fakultas</div>
                                        <div class="small text-muted">Mengawal dan mengevaluasi program kerja lembaga eksekutif dan himpunan jurusan di tingkat fakultas.</div>
                                    </div>
                                </div>
                                <div class="d-flex gap-3">
                                    <span class="login-feature-icon mt-1" style="background-color: #eef2ff; color: #4f46e5;"><i class="fas fa-comments"></i></span>
                                    <div>
                                        <div class="fw-semibold text-dark small">Penyalur Aspirasi Mahasiswa Fakultas</div>
                                        <div class="small text-muted">Menjembatani komunikasi mahasiswa terkait perkuliahan, praktikum, dan layanan fakultas kepada jajaran Dekanat.</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="p-3 rounded-3 small" style="background-color: #eef2ff; color: #3730a3;">
                            <i class="fas fa-circle-check me-1"></i>
                            <strong>Hak Suara Anda:</strong> Mahasiswa memilih <strong>1 calon SEMAF</strong> khusus dari fakultasnya sendiri.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION: CARA VOTING --}}
    <section id="cara-voting" class="py-5">
        <div class="container py-3">
            <div class="text-center mx-auto mb-5" style="max-width: 620px;">
                <span class="badge rounded-pill px-3 py-2 mb-2 fw-semibold" style="background-color: #ecfdf5; color: #108a5d;">
                    Alur Pemilihan
                </span>
                <h2 class="fw-bold mb-2">Cara Voting dalam 3 Langkah Mudah</h2>
                <p class="text-muted mb-0">Hanya butuh kurang dari 1 menit untuk menyalurkan suara Anda.</p>
            </div>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="modern-card p-4 h-100">
                        <span class="step-badge mb-3">1</span>
                        <h5 class="fw-bold mb-2">Masuk dengan SSO UNIMED</h5>
                        <p class="text-muted small mb-0">
                            Klik tombol <strong>Login Mahasiswa</strong> dan autentikasi menggunakan akun resmi mahasiswa Universitas Negeri Medan.
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="modern-card p-4 h-100">
                        <span class="step-badge mb-3">2</span>
                        <h5 class="fw-bold mb-2">Pilih Calon SEMA &amp; SEMAF</h5>
                        <p class="text-muted small mb-0">
                            Masuk ke bilik suara <strong>SEMA</strong> dan <strong>SEMAF</strong> fakultas Anda, lalu pilih kandidat pilihan Anda masing-masing 1 kali.
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="modern-card p-4 h-100">
                        <span class="step-badge mb-3">3</span>
                        <h5 class="fw-bold mb-2">Konfirmasi &amp; Selesai</h5>
                        <p class="text-muted small mb-0">
                            Konfirmasikan pilihan Anda pada dialog yang muncul. Suara Anda tersimpan aman, terenkripsi, dan langsung terhitung.
                        </p>
                    </div>
                </div>
            </div>

            {{-- CTA BANNER --}}
            <div class="modern-card p-4 p-lg-5 mt-5 bg-white text-center">
                <h3 class="fw-bold mb-2">Siap Menggunakan Hak Suara Anda?</h3>
                <p class="text-muted mb-4">Jangan golput! Satu suara Anda sangat berarti bagi kemajuan organisasi mahasiswa UNIMED.</p>
                @if ($authUser)
                    <a href="{{ route($authUser->role->dashboardRoute()) }}" class="btn btn-unimed btn-lg px-5">
                        <i class="fas fa-arrow-right me-2"></i>Buka Bilik Suara
                    </a>
                @elseif ($studentLoginEnabled)
                    <a href="{{ route('auth.keycloak.redirect') }}" class="btn btn-unimed btn-lg px-5">
                        <i class="fas fa-right-to-bracket me-2"></i>Login Mahasiswa (SSO UNIMED)
                    </a>
                @else
                    <button type="button" class="btn btn-secondary btn-lg px-5 opacity-75" disabled aria-disabled="true" title="{{ $studentLoginReason }}">
                        <i class="fas fa-lock me-2"></i>Login Mahasiswa Ditutup
                    </button>
                    @if ($studentLoginReason !== '')
                        <p class="small text-muted mt-3 mb-0">{{ $studentLoginReason }}</p>
                    @endif
                @endif
            </div>
        </div>
    </section>

    <footer class="bg-white border-top py-4">
        <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center small text-muted gap-2">
            <div>
                <i class="fas fa-shield-halved text-unimed me-1"></i>
                &copy; {{ date('Y') }} Komisi Pemilihan Raya Mahasiswa &mdash; Universitas Negeri Medan
            </div>
            <div>Zona Waktu Resmi: Asia/Jakarta (WIB)</div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @if (session('error') || session('success'))
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        @include('partials.sweetalert')
    @endif
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const el = document.getElementById('landing-countdown');
        if (!el) return;

        const target = new Date(el.dataset.target).getTime();
        const prefix = el.dataset.prefix || '';

        function tick() {
            const diff = target - Date.now();
            if (diff <= 0) {
                el.textContent = 'Waktu berakhir';
                return;
            }
            const days = Math.floor(diff / (1000 * 60 * 60 * 24));
            const hours = Math.floor((diff / (1000 * 60 * 60)) % 24);
            const mins = Math.floor((diff / (1000 * 60)) % 60);
            const secs = Math.floor((diff / 1000) % 60);

            const parts = [];
            if (days > 0) parts.push(days + ' hari');
            parts.push(String(hours).padStart(2, '0') + 'j');
            parts.push(String(mins).padStart(2, '0') + 'm');
            parts.push(String(secs).padStart(2, '0') + 'd');
            el.textContent = prefix + parts.join(' ');
        }

        tick();
        setInterval(tick, 1000);
    });
    </script>
</body>
</html>
