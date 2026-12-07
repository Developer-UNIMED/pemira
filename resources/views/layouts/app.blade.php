<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'PEMIRA UNIMED 2026')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('css/pemira.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
    @php
        $authUser = auth()->user();
        $initials = collect(explode(' ', trim($authUser?->name ?? 'U')))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
    @endphp

    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <div class="app-wrapper">
        {{-- LEFT SIDEBAR --}}
        <aside class="app-sidebar no-print" id="appSidebar">
            <a href="{{ route('home') }}" class="sidebar-brand">
                <div class="d-flex align-items-center gap-2">
                    <span class="sidebar-brand-logo">
                        <i class="fas fa-vote-yea"></i>
                    </span>
                    <div>
                        <div class="fw-bold text-dark lh-sm" style="font-size: 0.98rem;">PEMIRA UNIMED</div>
                        <small class="text-muted" style="font-size: 0.72rem;">E-Voting 2026</small>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-light d-lg-none" id="sidebarCloseBtn" aria-label="Tutup Menu">
                    <i class="fas fa-xmark"></i>
                </button>
            </a>

            <nav class="sidebar-nav">
                @if ($authUser?->isAdmin())
                    <div class="sidebar-section-title">Menu Utama</div>
                    <a href="{{ route('admin.dashboard') }}" class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                        <span class="sidebar-link-icon"><i class="fas fa-gauge-high"></i></span>
                        <span>Dashboard</span>
                    </a>

                    <div class="sidebar-section-title mt-2">Modul Pemilihan</div>
                    <a href="{{ route('admin.sema.index') }}" class="sidebar-link {{ request()->routeIs('admin.sema.*') ? 'active' : '' }}">
                        <span class="sidebar-link-icon"><i class="fas fa-landmark"></i></span>
                        <span>Calon SEMA</span>
                    </a>
                    <a href="{{ route('admin.semaf.index') }}" class="sidebar-link {{ request()->routeIs('admin.semaf.*') ? 'active' : '' }}">
                        <span class="sidebar-link-icon"><i class="fas fa-building-user"></i></span>
                        <span>Calon SEMAF</span>
                    </a>
                    <a href="{{ route('admin.candidates.import.index') }}" class="sidebar-link {{ request()->routeIs('admin.candidates.import.*') ? 'active' : '' }}">
                        <span class="sidebar-link-icon"><i class="fas fa-file-import"></i></span>
                        <span>Import Excel Calon</span>
                    </a>

                    <div class="sidebar-section-title mt-2">Pengaturan</div>
                    <a href="{{ route('admin.schedules.index') }}" class="sidebar-link {{ request()->routeIs('admin.schedules.*') ? 'active' : '' }}">
                        <span class="sidebar-link-icon"><i class="fas fa-calendar-alt"></i></span>
                        <span>Jadwal Voting</span>
                    </a>
                    <a href="{{ route('admin.faculties.index') }}" class="sidebar-link {{ request()->routeIs('admin.faculties.*') ? 'active' : '' }}">
                        <span class="sidebar-link-icon"><i class="fas fa-building-columns"></i></span>
                        <span>Master Fakultas</span>
                    </a>
                    <a href="{{ route('admin.account.edit') }}" class="sidebar-link {{ request()->routeIs('admin.account.*') ? 'active' : '' }}">
                        <span class="sidebar-link-icon"><i class="fas fa-user-gear"></i></span>
                        <span>Pengaturan Akun</span>
                    </a>
                @elseif ($authUser?->isPimpinan())
                    @php
                        $isHasilVotingOpen = request()->routeIs('pimpinan.voting.*');
                    @endphp
                    <div class="sidebar-section-title">Menu Utama</div>
                    <a href="{{ route('pimpinan.results.index') }}" class="sidebar-link {{ request()->routeIs('pimpinan.results.*') ? 'active' : '' }}">
                        <span class="sidebar-link-icon"><i class="fas fa-gauge-high"></i></span>
                        <span>Dashboard</span>
                    </a>

                    <div class="sidebar-section-title mt-2">Rekapitulasi</div>
                    <a href="#pimpinanHasilVotingMenu"
                       class="sidebar-link justify-content-between {{ $isHasilVotingOpen ? 'active' : '' }}"
                       data-bs-toggle="collapse"
                       role="button"
                       aria-expanded="{{ $isHasilVotingOpen ? 'true' : 'false' }}"
                       aria-controls="pimpinanHasilVotingMenu">
                        <span class="d-flex align-items-center gap-2">
                            <span class="sidebar-link-icon"><i class="fas fa-chart-column"></i></span>
                            <span>Hasil Voting</span>
                        </span>
                        <i class="fas fa-chevron-down sidebar-chevron"></i>
                    </a>
                    <div class="collapse {{ $isHasilVotingOpen ? 'show' : '' }}" id="pimpinanHasilVotingMenu">
                        <div class="sidebar-submenu">
                            <a href="{{ route('pimpinan.voting.sema') }}" class="sidebar-sublink {{ request()->routeIs('pimpinan.voting.sema') ? 'active' : '' }}">
                                <i class="fas fa-landmark fa-xs"></i>
                                <span>Hasil SEMA</span>
                            </a>
                            <a href="{{ route('pimpinan.voting.semaf') }}" class="sidebar-sublink {{ request()->routeIs('pimpinan.voting.semaf') ? 'active' : '' }}">
                                <i class="fas fa-building-user fa-xs"></i>
                                <span>Hasil SEMAF</span>
                            </a>
                        </div>
                    </div>

                    <div class="sidebar-section-title mt-2">Pengaturan</div>
                    <a href="{{ route('pimpinan.account.edit') }}" class="sidebar-link {{ request()->routeIs('pimpinan.account.*') ? 'active' : '' }}">
                        <span class="sidebar-link-icon"><i class="fas fa-user-gear"></i></span>
                        <span>Pengaturan Akun</span>
                    </a>
                @elseif ($authUser?->isMahasiswa())
                    <div class="sidebar-section-title">Menu Utama</div>
                    <a href="{{ route('mahasiswa.dashboard') }}" class="sidebar-link {{ request()->routeIs('mahasiswa.dashboard') ? 'active' : '' }}">
                        <span class="sidebar-link-icon"><i class="fas fa-house"></i></span>
                        <span>Beranda</span>
                    </a>

                    <div class="sidebar-section-title mt-2">Bilik Suara</div>
                    <a href="{{ route('mahasiswa.sema.index') }}" class="sidebar-link {{ request()->routeIs('mahasiswa.sema.*') ? 'active' : '' }}">
                        <span class="sidebar-link-icon"><i class="fas fa-landmark"></i></span>
                        <span>Voting SEMA</span>
                    </a>
                    <a href="{{ route('mahasiswa.semaf.index') }}" class="sidebar-link {{ request()->routeIs('mahasiswa.semaf.*') ? 'active' : '' }}">
                        <span class="sidebar-link-icon"><i class="fas fa-building-user"></i></span>
                        <span>Voting SEMAF</span>
                    </a>
                @endif
            </nav>

            @if ($authUser)
                <div class="sidebar-footer">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="avatar-circle">{{ $initials }}</span>
                        <div class="min-w-0 flex-grow-1">
                            <div class="fw-semibold text-dark text-truncate small">{{ $authUser->name }}</div>
                            <span class="badge bg-success-subtle text-success" style="font-size: 0.7rem;">
                                {{ $authUser->role->label() }}
                            </span>
                        </div>
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                            <i class="fas fa-right-from-bracket me-1"></i> Keluar Aplikasi
                        </button>
                    </form>
                </div>
            @endif
        </aside>

        {{-- MAIN CONTENT AREA --}}
        <div class="app-main">
            <header class="app-topbar no-print">
                <div class="d-flex align-items-center gap-3">
                    <button type="button" class="btn btn-light border" id="sidebarToggleBtn" aria-label="Toggle Menu">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">@yield('page_title', 'Dashboard')</h6>
                        <small class="text-muted d-none d-sm-inline">Universitas Negeri Medan</small>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 gap-md-3">
                    <span class="badge bg-light text-secondary border px-3 py-2 d-none d-md-inline-flex align-items-center gap-2">
                        <i class="far fa-clock text-unimed"></i>
                        <span>{{ now()->translatedFormat('d M Y, H:i') }} WIB</span>
                    </span>

                    @if ($authUser)
                        <div class="dropdown">
                            <button class="btn btn-light border d-flex align-items-center gap-2 py-1 px-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <span class="avatar-circle" style="width: 32px; height: 32px; font-size: 0.75rem;">{{ $initials }}</span>
                                <span class="d-none d-sm-inline small fw-semibold text-dark">{{ \Illuminate\Support\Str::limit($authUser->name, 20) }}</span>
                                <i class="fas fa-chevron-down small text-muted"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2">
                                <li class="px-3 py-2 border-bottom">
                                    <div class="fw-bold small text-dark">{{ $authUser->name }}</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">{{ $authUser->email }}</div>
                                </li>
                                @if ($authUser->isAdmin())
                                    <li>
                                        <a href="{{ route('admin.account.edit') }}" class="dropdown-item py-2">
                                            <i class="fas fa-user-gear me-2 text-unimed"></i> Pengaturan Akun
                                        </a>
                                    </li>
                                @elseif ($authUser->isPimpinan())
                                    <li>
                                        <a href="{{ route('pimpinan.account.edit') }}" class="dropdown-item py-2">
                                            <i class="fas fa-user-gear me-2 text-unimed"></i> Pengaturan Akun
                                        </a>
                                    </li>
                                @endif
                                <li>
                                    <form action="{{ route('logout') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-danger py-2">
                                            <i class="fas fa-right-from-bracket me-2"></i> Keluar
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    @endif
                </div>
            </header>

            <main class="app-content">
                @yield('content')
            </main>

            <footer class="app-footer no-print d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                <div>
                    <i class="fas fa-shield-halved text-unimed me-1"></i>
                    &copy; {{ date('Y') }} Komisi Pemilihan Raya Mahasiswa — Universitas Negeri Medan
                </div>
                <div>Zona Waktu: Asia/Jakarta (WIB)</div>
            </footer>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @include('partials.sweetalert')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const toggleBtn = document.getElementById('sidebarToggleBtn');
            const closeBtn = document.getElementById('sidebarCloseBtn');
            const backdrop = document.getElementById('sidebarBackdrop');

            function toggleSidebar() {
                if (window.innerWidth >= 992) {
                    document.body.classList.toggle('sidebar-collapsed');
                } else {
                    document.body.classList.toggle('sidebar-open');
                }
            }

            function closeMobileSidebar() {
                document.body.classList.remove('sidebar-open');
            }

            if (toggleBtn) toggleBtn.addEventListener('click', toggleSidebar);
            if (closeBtn) closeBtn.addEventListener('click', closeMobileSidebar);
            if (backdrop) backdrop.addEventListener('click', closeMobileSidebar);
        });

        function confirmDelete(formId, label, hasVotes = false) {
            Swal.fire({
                title: 'Hapus Data?',
                text: 'Apakah Anda yakin ingin menghapus ' + label + '? Tindakan ini tidak dapat dibatalkan.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fas fa-trash me-1"></i> Ya, Hapus',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (!result.isConfirmed) {
                    return;
                }

                if (hasVotes) {
                    Swal.fire({
                        title: 'Konfirmasi Hapus Calon',
                        text: 'Calon yang ingin anda hapus sudah memiliki suara, yakin ingin dihapus?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#dc3545',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: '<i class="fas fa-trash me-1"></i> Ya, Tetap Hapus',
                        cancelButtonText: 'Batal'
                    }).then((secondResult) => {
                        if (secondResult.isConfirmed) {
                            document.getElementById(formId).submit();
                        }
                    });
                    return;
                }

                document.getElementById(formId).submit();
            });
        }

        function confirmVote(formId, candidateName, moduleLabel) {
            Swal.fire({
                title: 'Konfirmasi Pilihan ' + moduleLabel,
                html: 'Anda akan memilih calon:<br><strong class="fs-5 text-success">' + candidateName + '</strong><br><br><small class="text-danger">Pilihan yang sudah dikirim tidak dapat diubah kembali.</small>',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#006837',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fas fa-check-to-slot me-1"></i> Ya, Saya Yakin',
                cancelButtonText: 'Periksa Lagi'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById(formId).submit();
                }
            });
        }
    </script>
    @stack('scripts')
</body>
</html>
