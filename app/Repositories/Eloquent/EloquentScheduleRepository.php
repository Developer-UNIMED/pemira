<?php

namespace App\Repositories\Eloquent;

use App\Models\ElectionSchedule;
use App\Repositories\Contracts\ScheduleRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentScheduleRepository implements ScheduleRepositoryInterface
{
    public function allOrdered(): Collection
    {
        return ElectionSchedule::query()
            ->orderByDesc('is_active')
            ->orderByDesc('start_at')
            ->get();
    }

    public function findById(int $id): ?ElectionSchedule
    {
        return ElectionSchedule::query()->find($id);
    }

    public function getActive(): ?ElectionSchedule
    {
        return ElectionSchedule::query()
            ->where('is_active', true)
            ->orderByDesc('start_at')
            ->first();
    }

    public function getLatest(): ?ElectionSchedule
    {
        return ElectionSchedule::query()
            ->orderByDesc('start_at')
            ->first();
    }

    public function create(array $data): ElectionSchedule
    {
        return ElectionSchedule::query()->create($data);
    }

    public function update(ElectionSchedule $schedule, array $data): ElectionSchedule
    {
        $schedule->update($data);

        return $schedule->refresh();
    }

    public function deactivateAllExcept(?int $exceptId = null): void
    {
        $query = ElectionSchedule::query()->where('is_active', true);

        if ($exceptId !== null) {
            $query->where('id', '!=', $exceptId);
        }

        $query->update(['is_active' => false]);
    }

    public function delete(ElectionSchedule $schedule): bool
    {
        return (bool) $schedule->delete();
    }
}
