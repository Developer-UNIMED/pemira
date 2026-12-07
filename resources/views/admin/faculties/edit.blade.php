@extends('layouts.app')

@section('title', 'Edit Fakultas - PEMIRA UNIMED 2026')
@section('page_title', 'Edit Fakultas')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Edit Fakultas</h4>
        <p class="text-muted small mb-0">Perbarui informasi fakultas {{ $faculty->name }}.</p>
    </div>
    <a href="{{ route('admin.faculties.index') }}" class="btn btn-light border">
        <i class="fas fa-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="modern-card p-4">
    <form action="{{ route('admin.faculties.update', $faculty->id) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="row g-3">
            <div class="col-md-3">
                <label for="code" class="form-label fw-semibold">Kode Fakultas <span class="text-danger">*</span></label>
                <input type="text" name="code" id="code" value="{{ old('code', $faculty->code) }}"
                       class="form-control @error('code') is-invalid @enderror" required>
                @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6">
                <label for="name" class="form-label fw-semibold">Nama Fakultas <span class="text-danger">*</span></label>
                <input type="text" name="name" id="name" value="{{ old('name', $faculty->name) }}"
                       class="form-control @error('name') is-invalid @enderror" required>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-3">
                <label for="nim_prefix" class="form-label fw-semibold">Prefix NIM</label>
                <input type="text" name="nim_prefix" id="nim_prefix" value="{{ old('nim_prefix', $faculty->nim_prefix) }}"
                       class="form-control @error('nim_prefix') is-invalid @enderror">
                @error('nim_prefix')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
            <a href="{{ route('admin.faculties.index') }}" class="btn btn-light border">Batal</a>
            <button type="submit" class="btn btn-unimed">
                <i class="fas fa-save me-1"></i> Perbarui Fakultas
            </button>
        </div>
    </form>
</div>
@endsection
