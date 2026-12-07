<?php

namespace App\Repositories\Eloquent;

use App\Enums\CandidateModule;
use App\Repositories\Contracts\SemaRepositoryInterface;

class EloquentSemaRepository extends BaseCandidateRepository implements SemaRepositoryInterface
{
    protected function module(): CandidateModule
    {
        return CandidateModule::SEMA;
    }
}
