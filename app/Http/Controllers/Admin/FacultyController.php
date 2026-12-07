<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\VotingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FacultyRequest;
use App\Services\Faculty\FacultyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FacultyController extends Controller
{
    public function __construct(
        private readonly FacultyService $facultyService,
    ) {}

    public function index(): View
    {
        return view('admin.faculties.index', [
            'faculties' => $this->facultyService->listAll(),
        ]);
    }

    public function create(): View
    {
        return view('admin.faculties.create');
    }

    public function store(FacultyRequest $request): RedirectResponse
    {
        $this->facultyService->create($request->validated());

        return redirect()
            ->route('admin.faculties.index')
            ->with('success', 'Data fakultas berhasil ditambahkan.');
    }

    public function edit(int $faculty): View
    {
        return view('admin.faculties.edit', [
            'faculty' => $this->facultyService->findOrFail($faculty),
        ]);
    }

    public function update(FacultyRequest $request, int $faculty): RedirectResponse
    {
        $this->facultyService->update($faculty, $request->validated());

        return redirect()
            ->route('admin.faculties.index')
            ->with('success', 'Data fakultas berhasil diperbarui.');
    }

    public function destroy(int $faculty): RedirectResponse
    {
        try {
            $this->facultyService->delete($faculty);

            return redirect()
                ->route('admin.faculties.index')
                ->with('success', 'Data fakultas berhasil dihapus.');
        } catch (VotingException $e) {
            return redirect()
                ->route('admin.faculties.index')
                ->with('error', $e->getMessage());
        }
    }
}
