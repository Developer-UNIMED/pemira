@extends('layouts.app')

@section('title', 'Edit Calon SEMA - PEMIRA UNIMED 2026')
@section('page_title', 'Edit Calon SEMA')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Edit Calon SEMA</h4>
        <p class="text-muted small mb-0">Perbarui informasi calon SEMA: {{ $candidate->name }}.</p>
    </div>
    <a href="{{ route('admin.sema.index') }}" class="btn btn-light border">
        <i class="fas fa-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="modern-card p-4">
    <form action="{{ route('admin.sema.update', $candidate->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('admin.partials.candidate_form', ['requireFaculty' => false])

        <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
            <a href="{{ route('admin.sema.index') }}" class="btn btn-light border">Batal</a>
            <button type="submit" class="btn btn-unimed">
                <i class="fas fa-save me-1"></i> Perbarui Calon SEMA
            </button>
        </div>
    </form>
</div>
@endsection
