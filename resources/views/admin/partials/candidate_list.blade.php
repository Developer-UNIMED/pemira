<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="small text-muted">
        Menampilkan <strong>{{ $candidates->count() }}</strong> calon {{ $moduleLabel }}
    </div>
    <div class="view-switcher" role="group" aria-label="Pilih Tampilan Data Calon">
        <button type="button" class="btn active" id="btn-view-table-{{ $moduleKey }}" data-view-target="table">
            <i class="fas fa-table-list me-1"></i> Tabel
        </button>
        <button type="button" class="btn" id="btn-view-grid-{{ $moduleKey }}" data-view-target="grid">
            <i class="fas fa-grip me-1"></i> Grid 3&times;3
        </button>
    </div>
</div>

{{-- TABLE VIEW --}}
<div id="view-table-{{ $moduleKey }}" class="modern-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover table-modern mb-0">
            <thead>
                <tr>
                    <th style="width: 60px;">#</th>
                    <th style="width: 80px;">Foto</th>
                    @if ($showFaculty)
                        <th>Fakultas</th>
                    @endif
                    <th>Nama Calon</th>
                    <th>NIM</th>
                    <th>Jadwal</th>
                    <th class="text-end" style="width: 140px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($candidates as $index => $candidate)
                    <tr>
                        <td class="text-muted fw-semibold">{{ $index + 1 }}</td>
                        <td>
                            <img src="{{ $candidate->photoUrl() }}" alt="{{ $candidate->name }}" class="table-thumb" referrerpolicy="no-referrer" onerror="this.onerror=null;this.src='{{ $candidate->fallbackAvatarUrl() }}';">
                        </td>
                        @if ($showFaculty)
                            <td>
                                <span class="badge bg-primary-subtle text-primary">{{ $candidate->faculty?->code ?? '-' }}</span>
                                <div class="small text-muted">{{ $candidate->faculty?->name ?? '-' }}</div>
                            </td>
                        @endif
                        <td class="fw-semibold text-dark text-uppercase">{{ \Illuminate\Support\Str::upper($candidate->name) }}</td>
                        <td><span class="badge bg-light text-dark border fw-medium">{{ $candidate->nim }}</span></td>
                        <td class="small text-muted">{{ $candidate->schedule?->title ?? '-' }}</td>
                        <td class="text-end">
                            <a href="{{ route($editRouteName, $candidate->id) }}" class="btn btn-sm btn-light border text-primary" title="Edit">
                                <i class="fas fa-pen-to-square"></i>
                            </a>
                            <form id="delete-{{ $moduleKey }}-table-{{ $candidate->id }}" action="{{ route($destroyRouteName, $candidate->id) }}" method="POST" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="button" class="btn btn-sm btn-light border text-danger"
                                        onclick="confirmDelete('delete-{{ $moduleKey }}-table-{{ $candidate->id }}', @js('Calon '.$moduleLabel.' '.\Illuminate\Support\Str::upper($candidate->name)), {{ ($candidate->votes_count ?? 0) > 0 ? 'true' : 'false' }})"
                                        title="Hapus">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $showFaculty ? 7 : 6 }}" class="text-center py-5 text-muted">
                            <i class="fas fa-inbox fa-2x mb-2 d-block opacity-50"></i>
                            Belum ada data calon {{ $moduleLabel }} sesuai filter yang dipilih.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- GRID 3x3 VIEW --}}
<div id="view-grid-{{ $moduleKey }}" class="d-none">
    @if ($candidates->isEmpty())
        <div class="modern-card p-5 text-center text-muted">
            <i class="fas fa-inbox fa-2x mb-2 d-block opacity-50"></i>
            Belum ada data calon {{ $moduleLabel }} sesuai filter yang dipilih.
        </div>
    @else
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            @foreach ($candidates as $candidate)
                <div class="col">
                    <div class="candidate-card h-100 d-flex flex-column">
                        <div class="candidate-photo-wrapper">
                            <img src="{{ $candidate->photoUrl() }}" alt="{{ $candidate->name }}" referrerpolicy="no-referrer" onerror="this.onerror=null;this.src='{{ $candidate->fallbackAvatarUrl() }}';">
                        </div>

                        <div class="p-4 d-flex flex-column justify-content-between flex-grow-1">
                            <div>
                                @if ($showFaculty)
                                    <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill mb-3">
                                        <i class="fas fa-building-columns me-1"></i>{{ $candidate->faculty?->code ?? '-' }} - {{ $candidate->faculty?->name ?? '-' }}
                                    </span>
                                @else
                                    <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill mb-3">
                                        <i class="fas fa-landmark me-1"></i>Calon SEMA Universitas
                                    </span>
                                @endif

                                <h5 class="fw-bold mb-1 text-uppercase">{{ \Illuminate\Support\Str::upper($candidate->name) }}</h5>
                                <div class="small text-muted mb-1">
                                    <i class="fas fa-id-badge me-1"></i>NIM: <span class="fw-semibold text-dark">{{ $candidate->nim }}</span>
                                </div>
                                <div class="small text-muted mb-3">
                                    <i class="far fa-calendar me-1"></i>{{ $candidate->schedule?->title ?? '-' }}
                                </div>
                            </div>

                            <div class="pt-3 border-top d-flex gap-2">
                                <a href="{{ route($editRouteName, $candidate->id) }}" class="btn btn-light border text-primary flex-grow-1 btn-sm py-2">
                                    <i class="fas fa-pen-to-square me-1"></i> Edit
                                </a>
                                <form id="delete-{{ $moduleKey }}-grid-{{ $candidate->id }}" action="{{ route($destroyRouteName, $candidate->id) }}" method="POST" class="flex-grow-1">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" class="btn btn-light border text-danger w-100 btn-sm py-2"
                                            onclick="confirmDelete('delete-{{ $moduleKey }}-grid-{{ $candidate->id }}', @js('Calon '.$moduleLabel.' '.\Illuminate\Support\Str::upper($candidate->name)), {{ ($candidate->votes_count ?? 0) > 0 ? 'true' : 'false' }})">
                                        <i class="fas fa-trash me-1"></i> Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const moduleKey = @js($moduleKey);
    const storageKey = 'pemira_view_' + moduleKey;
    const btnTable = document.getElementById('btn-view-table-' + moduleKey);
    const btnGrid = document.getElementById('btn-view-grid-' + moduleKey);
    const tablePane = document.getElementById('view-table-' + moduleKey);
    const gridPane = document.getElementById('view-grid-' + moduleKey);

    if (!btnTable || !btnGrid || !tablePane || !gridPane) return;

    function setView(mode) {
        const isGrid = mode === 'grid';
        tablePane.classList.toggle('d-none', isGrid);
        gridPane.classList.toggle('d-none', !isGrid);
        btnTable.classList.toggle('active', !isGrid);
        btnGrid.classList.toggle('active', isGrid);
        try {
            localStorage.setItem(storageKey, isGrid ? 'grid' : 'table');
        } catch (e) {}
    }

    const params = new URLSearchParams(window.location.search);
    const queryView = params.get('view');
    let savedView = null;
    try {
        savedView = localStorage.getItem(storageKey);
    } catch (e) {}

    if (queryView === 'grid' || queryView === 'table') {
        setView(queryView);
    } else if (savedView === 'grid' || savedView === 'table') {
        setView(savedView);
    }

    btnTable.addEventListener('click', function () { setView('table'); });
    btnGrid.addEventListener('click', function () { setView('grid'); });
});
</script>
@endpush
