<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Enums\CandidateModule;
use App\Exceptions\VotingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\CastVoteRequest;
use App\Services\Schedule\ElectionScheduleService;
use App\Services\Voting\VotingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SemafVoteController extends Controller
{
    public function __construct(
        private readonly VotingService $votingService,
        private readonly ElectionScheduleService $scheduleService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user()->load('faculty');

        return view('mahasiswa.voting.semaf', [
            'user' => $user,
            'candidates' => $this->votingService->getCandidatesForMahasiswa($user, CandidateModule::SEMAF),
            'hasVoted' => $this->votingService->hasVoted($user, CandidateModule::SEMAF),
            'scheduleState' => $this->scheduleService->getScheduleState(),
        ]);
    }

    public function store(CastVoteRequest $request): RedirectResponse
    {
        try {
            $this->votingService->castVote(
                $request->user(),
                CandidateModule::SEMAF,
                $request->integer('candidate_id')
            );

            return redirect()
                ->route('mahasiswa.semaf.index')
                ->with('success', 'Terima kasih! Suara Anda untuk SEMAF telah berhasil tercatat.');
        } catch (VotingException $e) {
            return redirect()
                ->route('mahasiswa.semaf.index')
                ->with('error', $e->getMessage());
        }
    }
}
