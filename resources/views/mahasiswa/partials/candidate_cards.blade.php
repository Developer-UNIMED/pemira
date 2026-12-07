@if ($hasVoted)
    <div class="modern-card p-3 p-md-4 mb-4 border-start border-4 border-success">
        <div class="d-flex align-items-center gap-3">
            <span class="icon-box icon-box-emerald"><i class="fas fa-circle-check"></i></span>
            <div>
                <div class="fw-bold text-dark">Suara Tersimpan!</div>
                <div class="small text-muted">Anda sudah menggunakan hak pilih Anda untuk modul <strong>{{ $moduleLabel }}</strong> pada jadwal ini.</div>
            </div>
        </div>
    </div>
@elseif (! $scheduleState['is_open'])
    <div class="modern-card p-3 p-md-4 mb-4 border-start border-4 border-warning">
        <div class="d-flex align-items-center gap-3">
            <span class="icon-box icon-box-amber"><i class="fas fa-lock"></i></span>
            <div>
                <div class="fw-bold text-dark">Bilik Suara Terkunci</div>
                <div class="small text-muted">{{ $scheduleState['message'] }}</div>
            </div>
        </div>
    </div>
@endif

@if ($candidates->isEmpty())
    <div class="modern-card p-5 text-center text-muted">
        <i class="fas fa-user-slash fa-3x mb-3 opacity-50"></i>
        <h5 class="fw-bold">Belum Ada Calon Tersedia</h5>
        <p class="small mb-0">Belum ada calon {{ $moduleLabel }} yang terdaftar untuk jadwal ini.</p>
    </div>
@else
    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">
        @foreach ($candidates as $candidate)
            <div class="col">
                <div class="candidate-card h-100 d-flex flex-column">
                    <div class="candidate-photo-wrapper">
                        <img src="{{ $candidate->photoUrl() }}" alt="{{ $candidate->name }}" referrerpolicy="no-referrer" onerror="this.onerror=null;this.src='{{ $candidate->fallbackAvatarUrl() }}';">
                    </div>

                    <div class="p-4 d-flex flex-column justify-content-between flex-grow-1">
                        <div>
                            @if ($candidate->faculty)
                                <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill mb-3">
                                    <i class="fas fa-building-columns me-1"></i>{{ $candidate->faculty->code }} - {{ $candidate->faculty->name }}
                                </span>
                            @else
                                <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill mb-3">
                                    <i class="fas fa-landmark me-1"></i>Calon SEMA Universitas
                                </span>
                            @endif

                            <h5 class="fw-bold mb-1 text-uppercase">{{ \Illuminate\Support\Str::upper($candidate->name) }}</h5>
                            <div class="small text-muted mb-4">
                                <i class="fas fa-id-badge me-1"></i>NIM: <span class="fw-semibold text-dark">{{ $candidate->nim }}</span>
                            </div>
                        </div>

                        <div class="d-grid">
                            @if (! $hasVoted && $scheduleState['is_open'])
                                <form id="vote-form-{{ $candidate->id }}" action="{{ $voteRoute }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="candidate_id" value="{{ $candidate->id }}">
                                    <button type="button" class="btn btn-unimed w-100 py-2"
                                            onclick="confirmVote('vote-form-{{ $candidate->id }}', @js(\Illuminate\Support\Str::upper($candidate->name)), '{{ $moduleLabel }}')">
                                        <i class="fas fa-check-to-slot me-1"></i> Pilih Calon Ini
                                    </button>
                                </form>
                            @elseif ($hasVoted)
                                <button type="button" class="btn btn-light border text-muted w-100 py-2" disabled>
                                    <i class="fas fa-lock me-1"></i> Anda Sudah Memilih
                                </button>
                            @else
                                <button type="button" class="btn btn-light border text-muted w-100 py-2" disabled>
                                    <i class="fas fa-clock me-1"></i> Voting Belum / Tidak Dibuka
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
