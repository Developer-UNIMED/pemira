<?php

namespace App\Http\Controllers\Pimpinan;

use App\Http\Controllers\Controller;
use App\Services\Voting\VotingResultService;
use Illuminate\View\View;

class ResultController extends Controller
{
    public function __construct(
        private readonly VotingResultService $resultService,
    ) {}

    public function index(): View
    {
        return view('pimpinan.results.index', $this->resultService->getOngoingDashboardResults(5));
    }
}
