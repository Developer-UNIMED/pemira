<?php

namespace App\Services\Modules;

use App\Enums\CandidateModule;
use App\Repositories\Contracts\SemafRepositoryInterface;
use App\Repositories\Contracts\VoteRepositoryInterface;

class SemafService extends BaseCandidateService
{
    public function __construct(
        SemafRepositoryInterface $repository,
        VoteRepositoryInterface $votes,
    ) {
        parent::__construct($repository, $votes);
    }

    protected function module(): CandidateModule
    {
        return CandidateModule::SEMAF;
    }
}
