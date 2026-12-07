<?php

namespace App\Services\Modules;

use App\Enums\CandidateModule;
use App\Exceptions\VotingException;
use App\Models\Faculty;
use App\Repositories\Contracts\FacultyRepositoryInterface;
use App\Repositories\Contracts\ScheduleRepositoryInterface;
use App\Repositories\Contracts\SemaRepositoryInterface;
use App\Repositories\Contracts\SemafRepositoryInterface;
use App\Services\Landing\LandingDataService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class CandidateImportService
{
    public function __construct(
        private readonly ScheduleRepositoryInterface $schedules,
        private readonly FacultyRepositoryInterface $faculties,
        private readonly SemaRepositoryInterface $semaRepository,
        private readonly SemafRepositoryInterface $semafRepository,
    ) {}

    /**
     * Import SEMA and SEMAF candidates from an uploaded Excel file.
     * Irrelevant columns (Timestamp, WhatsApp, Prodi, Tahun, etc.) are ignored.
     * Google Drive links are converted into direct embed URLs without downloading.
     *
     * @return array{
     *     created: int,
     *     updated: int,
     *     skipped: int,
     *     sema: int,
     *     semaf: int,
     *     errors: array<int, string>
     * }
     */
    public function import(UploadedFile $file, int $scheduleId): array
    {
        $schedule = $this->schedules->findById($scheduleId);
        if (! $schedule) {
            throw new VotingException('Jadwal PEMIRA tidak ditemukan.');
        }

        $spreadsheet = IOFactory::load($file->getRealPath());
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);

        if (count($rows) < 2) {
            throw new VotingException('File Excel kosong atau tidak memiliki baris data calon.');
        }

        $columnMap = $this->resolveHeaderColumns($rows[1] ?? []);

        $facultyByCode = [];
        $facultyByPrefix = [];
        foreach ($this->faculties->all() as $faculty) {
            $facultyByCode[strtoupper(trim($faculty->code))] = $faculty;
            if ($faculty->nim_prefix !== null && trim($faculty->nim_prefix) !== '') {
                $facultyByPrefix[trim($faculty->nim_prefix)] = $faculty;
            }
        }

        $summary = [
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'sema' => 0,
            'semaf' => 0,
            'errors' => [],
        ];

        DB::transaction(function () use ($rows, $columnMap, $scheduleId, $facultyByCode, $facultyByPrefix, &$summary): void {
            $totalRows = count($rows);

            for ($rowNum = 2; $rowNum <= $totalRows; $rowNum++) {
                $row = $rows[$rowNum] ?? [];

                $rawName = trim((string) ($row[$columnMap['name']] ?? ''));
                $name = preg_replace('/\s+/', ' ', $rawName) ?? $rawName;
                $nim = preg_replace('/\s+/', '', trim((string) ($row[$columnMap['nim']] ?? ''))) ?? '';
                $rawFaculty = strtoupper(trim((string) ($row[$columnMap['faculty']] ?? '')));
                $rawModule = strtoupper(trim((string) ($row[$columnMap['module']] ?? '')));
                $rawPhoto = $columnMap['photo'] !== null
                    ? trim((string) ($row[$columnMap['photo']] ?? ''))
                    : '';

                // Skip completely empty rows
                if ($name === '' && $nim === '' && $rawModule === '' && $rawFaculty === '') {
                    continue;
                }

                if ($name === '' || $nim === '') {
                    $summary['skipped']++;
                    $summary['errors'][] = "Baris {$rowNum}: Nama atau NIM kosong.";

                    continue;
                }

                $module = match ($rawModule) {
                    'SEMA' => CandidateModule::SEMA,
                    'SEMAF' => CandidateModule::SEMAF,
                    default => null,
                };

                if (! $module) {
                    $summary['skipped']++;
                    $summary['errors'][] = "Baris {$rowNum} ({$name}): Jenis calon '{$rawModule}' tidak valid (harus SEMA atau SEMAF).";

                    continue;
                }

                $facultyId = null;
                if ($module === CandidateModule::SEMAF) {
                    $faculty = $this->resolveFaculty($rawFaculty, $nim, $facultyByCode, $facultyByPrefix);
                    if (! $faculty) {
                        $summary['skipped']++;
                        $summary['errors'][] = "Baris {$rowNum} ({$name}): Fakultas '{$rawFaculty}' tidak ditemukan di Master Fakultas.";

                        continue;
                    }
                    $facultyId = $faculty->id;
                }

                $photoUrl = $this->normalizePhotoUrl($rawPhoto);
                $repository = $module === CandidateModule::SEMA ? $this->semaRepository : $this->semafRepository;

                $existing = $repository->findByScheduleAndNim($scheduleId, $nim);

                $payload = [
                    'election_schedule_id' => $scheduleId,
                    'module_type' => $module->value,
                    'faculty_id' => $facultyId,
                    'name' => $name,
                    'nim' => $nim,
                    'photo_path' => $photoUrl ?? $existing?->photo_path,
                ];

                if ($existing) {
                    $repository->update($existing, $payload);
                    $summary['updated']++;
                } else {
                    $repository->create($payload);
                    $summary['created']++;
                    if ($module === CandidateModule::SEMA) {
                        $summary['sema']++;
                    } else {
                        $summary['semaf']++;
                    }
                }
            }
        });

        LandingDataService::clearCache();

        return $summary;
    }

    public function normalizePhotoUrl(string $rawUrl): ?string
    {
        $url = trim($rawUrl);
        if ($url === '') {
            return null;
        }

        // Handle Google Form multiple comma-separated links by taking the first link
        if (str_contains($url, ',')) {
            $url = trim(explode(',', $url)[0]);
        }

        // Convert Google Drive links to direct lh3 CDN image URL (no download needed)
        $driveId = $this->extractGoogleDriveFileId($url);
        if ($driveId !== null) {
            return "https://lh3.googleusercontent.com/d/{$driveId}=w800";
        }

        if (filter_var($url, FILTER_VALIDATE_URL) !== false && (str_starts_with($url, 'https://') || str_starts_with($url, 'http://'))) {
            return $url;
        }

        return null;
    }

    private function extractGoogleDriveFileId(string $url): ?string
    {
        if (! str_contains($url, 'drive.google.com') && ! str_contains($url, 'googleusercontent.com')) {
            return null;
        }

        // Pattern 1: https://drive.google.com/open?id=FILE_ID or uc?id=FILE_ID or thumbnail?id=FILE_ID
        if (preg_match('/[?&]id=([a-zA-Z0-9_-]+)/', $url, $matches)) {
            return $matches[1];
        }

        // Pattern 2: https://drive.google.com/file/d/FILE_ID/view or lh3.googleusercontent.com/d/FILE_ID
        if (preg_match('#/d/([a-zA-Z0-9_-]+)#', $url, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $headerRow
     * @return array{name: string, nim: string, faculty: string, module: string, photo: ?string}
     */
    private function resolveHeaderColumns(array $headerRow): array
    {
        $map = [
            'name' => null,
            'nim' => null,
            'faculty' => null,
            'module' => null,
            'photo' => null,
        ];

        foreach ($headerRow as $col => $value) {
            $label = mb_strtolower(trim((string) $value));
            if ($label === '') {
                continue;
            }

            if ($map['name'] === null && (str_contains($label, 'nama'))) {
                $map['name'] = (string) $col;
            } elseif ($map['nim'] === null && $label === 'nim') {
                $map['nim'] = (string) $col;
            } elseif ($map['faculty'] === null && str_contains($label, 'fakultas')) {
                $map['faculty'] = (string) $col;
            } elseif ($map['module'] === null && ($label === 'calon' || str_contains($label, 'jenis calon') || str_contains($label, 'modul'))) {
                $map['module'] = (string) $col;
            } elseif ($map['photo'] === null && (str_contains($label, 'foto') || str_contains($label, 'pasfoto'))) {
                $map['photo'] = (string) $col;
            }
        }

        foreach (['name' => 'Nama Lengkap', 'nim' => 'NIM', 'faculty' => 'Fakultas', 'module' => 'Calon'] as $key => $title) {
            if ($map[$key] === null) {
                throw new VotingException("Kolom wajib '{$title}' tidak ditemukan pada baris header Excel.");
            }
        }

        return $map;
    }

    /**
     * @param  array<string, Faculty>  $facultyByCode
     * @param  array<string, Faculty>  $facultyByPrefix
     */
    private function resolveFaculty(
        string $rawFaculty,
        string $nim,
        array $facultyByCode,
        array $facultyByPrefix
    ): ?Faculty {
        if ($rawFaculty !== '' && isset($facultyByCode[$rawFaculty])) {
            return $facultyByCode[$rawFaculty];
        }

        $prefix = mb_substr($nim, 0, 1);
        if ($prefix !== '' && isset($facultyByPrefix[$prefix])) {
            return $facultyByPrefix[$prefix];
        }

        return null;
    }
}
