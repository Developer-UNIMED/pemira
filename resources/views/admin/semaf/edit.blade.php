@extends('layouts.app')

@section('title', 'Edit Calon SEMAF - PEMIRA UNIMED 2026')
@section('page_title', 'Edit Calon SEMAF')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Edit Calon SEMAF</h4>
        <p class="text-muted small mb-0">Perbarui informasi calon SEMAF: {{ $candidate->name }}.</p>
    </div>
    <a href="{{ route('admin.semaf.index') }}" class="btn btn-light border">
        <i class="fas fa-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="modern-card p-4">
    <form action="{{ route('admin.semaf.update', $candidate->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('admin.partials.candidate_form', ['requireFaculty' => true])

        <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
            <a href="{{ route('admin.semaf.index') }}" class="btn btn-light border">Batal</a>
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save me-1"></i> Perbarui Calon SEMAF
            </button>
        </div>
    </form>
</div>
@endsection
