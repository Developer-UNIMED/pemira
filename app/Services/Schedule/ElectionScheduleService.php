<?php

namespace App\Services\Schedule;

use App\Exceptions\VotingException;
use App\Models\ElectionSchedule;
use App\Repositories\Contracts\ScheduleRepositoryInterface;
use App\Services\Landing\LandingDataService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ElectionScheduleService
{
    public function __construct(
        private readonly ScheduleRepositoryInterface $schedules,
    ) {}

    /**
     * @return Collection<int, ElectionSchedule>
     */
    public function listAll(): Collection
    {
        return $this->schedules->allOrdered();
    }

    public function findOrFail(int $id): ElectionSchedule
    {
        $schedule = $this->schedules->findById($id);

        if (! $schedule) {
            throw new VotingException('Jadwal pemilihan tidak ditemukan.');
        }

        return $schedule;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): ElectionSchedule
    {
        $schedule = DB::transaction(function () use ($data): ElectionSchedule {
            $isActive = (bool) ($data['is_active'] ?? false);

            $schedule = $this->schedules->create([
                'title' => $data['title'],
                'start_at' => $data['start_at'],
                'end_at' => $data['end_at'],
                'is_active' => $isActive,
            ]);

            if ($isActive) {
                $this->schedules->deactivateAllExcept($schedule->id);
            }

            return $schedule->refresh();
        });

        LandingDataService::clearCache();

        return $schedule;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $id, array $data): ElectionSchedule
    {
        $schedule = $this->findOrFail($id);

        $updated = DB::transaction(function () use ($schedule, $data): ElectionSchedule {
            $isActive = (bool) ($data['is_active'] ?? false);

            $updated = $this->schedules->update($schedule, [
                'title' => $data['title'],
                'start_at' => $data['start_at'],
                'end_at' => $data['end_at'],
                'is_active' => $isActive,
            ]);

            if ($isActive) {
                $this->schedules->deactivateAllExcept($updated->id);
            }

            return $updated->refresh();
        });

        LandingDataService::clearCache();

        return $updated;
    }

    public function activate(int $id): ElectionSchedule
    {
        $schedule = $this->findOrFail($id);

        $activated = DB::transaction(function () use ($schedule): ElectionSchedule {
            $this->schedules->deactivateAllExcept($schedule->id);

            return $this->schedules->update($schedule, ['is_active' => true]);
        });

        LandingDataService::clearCache();

        return $activated;
    }

    public function delete(int $id): void
    {
        $schedule = $this->findOrFail($id);

        if ($schedule->votes()->exists()) {
            throw new VotingException('Jadwal yang sudah memiliki suara masuk tidak dapat dihapus.');
        }

        $this->schedules->delete($schedule);
        LandingDataService::clearCache();
    }

    public function getActiveSchedule(): ?ElectionSchedule
    {
        return $this->schedules->getActive();
    }

    public function getDisplaySchedule(): ?ElectionSchedule
    {
        return $this->schedules->getActive() ?? $this->schedules->getLatest();
    }

    public function isVotingOpen(): bool
    {
        $schedule = $this->getActiveSchedule();

        return $schedule !== null && $schedule->isOpen();
    }

    /**
     * @return array{schedule: ?ElectionSchedule, status: string, is_open: bool, message: string}
     */
    public function getScheduleState(): array
    {
        return $this->buildScheduleState($this->getActiveSchedule());
    }

    /**
     * @return array{schedule: ?ElectionSchedule, status: string, is_open: bool, message: string}
     */
    public function buildScheduleState(?ElectionSchedule $schedule): array
    {
        if (! $schedule) {
            return [
                'schedule' => null,
                'status' => 'none',
                'is_open' => false,
                'message' => 'Belum ada jadwal PEMIRA yang aktif saat ini.',
            ];
        }

        $status = $schedule->status();
        $startFormatted = $schedule->start_at->translatedFormat('d F Y, H:i').' WIB';
        $endFormatted = $schedule->end_at->translatedFormat('d F Y, H:i').' WIB';

        $message = match ($status) {
            'open' => "Voting sedang berlangsung ({$startFormatted} s/d {$endFormatted}).",
            'upcoming' => "Voting belum dimulai. Jadwal dibuka pada {$startFormatted}.",
            'closed' => "Masa voting telah berakhir pada {$endFormatted}.",
            default => 'Jadwal pemilihan sedang dinonaktifkan oleh panitia.',
        };

        return [
            'schedule' => $schedule,
            'status' => $status,
            'is_open' => $status === 'open',
            'message' => $message,
        ];
    }
}
