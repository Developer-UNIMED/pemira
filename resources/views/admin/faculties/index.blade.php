@extends('layouts.app')

@section('title', 'Master Fakultas - PEMIRA UNIMED 2026')
@section('page_title', 'Master Fakultas')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <h4 class="fw-bold mb-1">Master Data Fakultas</h4>
        <p class="text-muted small mb-0">Daftar fakultas UNIMED beserta awalan NIM (kode identitas) untuk pemetaan otomatis SSO UNIMED.</p>
    </div>
    <a href="{{ route('admin.faculties.create') }}" class="btn btn-unimed">
        <i class="fas fa-plus me-1"></i> Tambah Fakultas
    </a>
</div>

<div class="modern-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover table-modern mb-0">
            <thead>
                <tr>
                    <th style="width: 120px;">Kode</th>
                    <th>Nama Fakultas</th>
                    <th style="width: 170px;">Prefix NIM</th>
                    <th class="text-end" style="width: 140px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($faculties as $faculty)
                    <tr>
                        <td><span class="badge bg-success-subtle text-success px-3 py-2">{{ $faculty->code }}</span></td>
                        <td class="fw-semibold text-dark">{{ $faculty->name }}</td>
                        <td>
                            @if ($faculty->nim_prefix)
                                <span class="badge bg-light text-dark border">{{ $faculty->nim_prefix }}*</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <a href="{{ route('admin.faculties.edit', $faculty->id) }}" class="btn btn-sm btn-light border text-primary" title="Edit">
                                <i class="fas fa-pen-to-square"></i>
                            </a>
                            <form id="delete-faculty-{{ $faculty->id }}" action="{{ route('admin.faculties.destroy', $faculty->id) }}" method="POST" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="button" class="btn btn-sm btn-light border text-danger"
                                        onclick="confirmDelete('delete-faculty-{{ $faculty->id }}', 'Fakultas {{ $faculty->name }}')"
                                        title="Hapus">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center py-5 text-muted">Belum ada data fakultas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
