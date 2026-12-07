<?php

namespace App\Repositories\Eloquent;

use App\Enums\CandidateModule;
use App\Repositories\Contracts\SemafRepositoryInterface;

class EloquentSemafRepository extends BaseCandidateRepository implements SemafRepositoryInterface
{
    protected function module(): CandidateModule
    {
        return CandidateModule::SEMAF;
    }
}
