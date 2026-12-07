@php
    $isEdit = isset($candidate);
@endphp

<div class="row g-4">
    <div class="col-md-6">
        <label for="election_schedule_id" class="form-label fw-semibold">Jadwal PEMIRA <span class="text-danger">*</span></label>
        <select name="election_schedule_id" id="election_schedule_id" class="form-select @error('election_schedule_id') is-invalid @enderror" required>
            <option value="">-- Pilih Jadwal --</option>
            @foreach ($schedules as $schedule)
                <option value="{{ $schedule->id }}"
                    @selected(old('election_schedule_id', $isEdit ? $candidate->election_schedule_id : ($defaultScheduleId ?? null)) == $schedule->id)>
                    {{ $schedule->title }} ({{ $schedule->start_at->format('d/m/Y H:i') }})
                </option>
            @endforeach
        </select>
        @error('election_schedule_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    @if ($requireFaculty)
        <div class="col-md-6">
            <label for="faculty_id" class="form-label fw-semibold">Fakultas <span class="text-danger">*</span></label>
            <select name="faculty_id" id="faculty_id" class="form-select @error('faculty_id') is-invalid @enderror" required>
                <option value="">-- Pilih Fakultas --</option>
                @foreach ($faculties as $faculty)
                    <option value="{{ $faculty->id }}"
                        @selected(old('faculty_id', $isEdit ? $candidate->faculty_id : null) == $faculty->id)>
                        {{ $faculty->code }} - {{ $faculty->name }}
                    </option>
                @endforeach
            </select>
            @error('faculty_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    @endif

    <div class="col-md-6">
        <label for="name" class="form-label fw-semibold">Nama Lengkap Calon <span class="text-danger">*</span></label>
        <input type="text" name="name" id="name"
               value="{{ old('name', $isEdit ? $candidate->name : '') }}"
               class="form-control @error('name') is-invalid @enderror"
               placeholder="Masukkan nama lengkap calon" required>
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="nim" class="form-label fw-semibold">NIM <span class="text-danger">*</span></label>
        <input type="text" name="nim" id="nim"
               value="{{ old('nim', $isEdit ? $candidate->nim : '') }}"
               class="form-control @error('nim') is-invalid @enderror"
               placeholder="Contoh: 4223250011" required>
        @error('nim')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <label for="photo" class="form-label fw-semibold">Foto Calon (JPG/PNG/WEBP, Maks 2MB)</label>
        <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3 p-3 rounded-3 border bg-light">
            <img id="photoPreview"
                 src="{{ $isEdit ? $candidate->photoUrl() : \App\Support\AvatarGenerator::dataUri('Calon') }}"
                 alt="Preview Foto"
                 referrerpolicy="no-referrer"
                 @if ($isEdit) onerror="this.onerror=null;this.src='{{ $candidate->fallbackAvatarUrl() }}';" @endif
                 class="rounded-3 border object-fit-contain bg-white"
                 style="width: 84px; height: 84px;">
            <div class="flex-grow-1">
                <input type="file" name="photo" id="photo" accept="image/*"
                       class="form-control @error('photo') is-invalid @enderror">
                @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <small class="text-muted d-block mt-1">
                    {{ $isEdit ? 'Kosongkan jika tidak ingin mengganti foto saat ini.' : 'Disarankan rasio foto potret 1:1 atau 3:4.' }}
                </small>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('photo');
    const preview = document.getElementById('photoPreview');
    if (!input || !preview) return;

    input.addEventListener('change', function (e) {
        const file = e.target.files && e.target.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (ev) {
            preview.src = ev.target.result;
        };
        reader.readAsDataURL(file);
    });
});
</script>
@endpush
