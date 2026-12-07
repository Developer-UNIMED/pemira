<?php

namespace App\Repositories\Contracts;

use App\Models\ElectionSchedule;
use Illuminate\Database\Eloquent\Collection;

interface ScheduleRepositoryInterface
{
    /**
     * @return Collection<int, ElectionSchedule>
     */
    public function allOrdered(): Collection;

    public function findById(int $id): ?ElectionSchedule;

    public function getActive(): ?ElectionSchedule;

    public function getLatest(): ?ElectionSchedule;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): ElectionSchedule;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ElectionSchedule $schedule, array $data): ElectionSchedule;

    public function deactivateAllExcept(?int $exceptId = null): void;

    public function delete(ElectionSchedule $schedule): bool;
}
