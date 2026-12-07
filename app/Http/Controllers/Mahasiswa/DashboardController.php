<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Services\Voting\VotingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly VotingService $votingService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user()->load('faculty');

        return view('mahasiswa.dashboard', [
            'user' => $user,
            'summary' => $this->votingService->getDashboardSummary($user),
        ]);
    }
}
