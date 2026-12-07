<?php

namespace App\Services\Modules;

use App\Enums\CandidateModule;
use App\Repositories\Contracts\SemaRepositoryInterface;
use App\Repositories\Contracts\VoteRepositoryInterface;

class SemaService extends BaseCandidateService
{
    public function __construct(
        SemaRepositoryInterface $repository,
        VoteRepositoryInterface $votes,
    ) {
        parent::__construct($repository, $votes);
    }

    protected function module(): CandidateModule
    {
        return CandidateModule::SEMA;
    }
}
