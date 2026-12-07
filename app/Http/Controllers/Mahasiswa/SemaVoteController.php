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

class SemaVoteController extends Controller
{
    public function __construct(
        private readonly VotingService $votingService,
        private readonly ElectionScheduleService $scheduleService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user()->load('faculty');

        return view('mahasiswa.voting.sema', [
            'user' => $user,
            'nimPrefix' => $this->votingService->resolveMahasiswaNimPrefix($user),
            'candidates' => $this->votingService->getCandidatesForMahasiswa($user, CandidateModule::SEMA),
            'hasVoted' => $this->votingService->hasVoted($user, CandidateModule::SEMA),
            'scheduleState' => $this->scheduleService->getScheduleState(),
        ]);
    }

    public function store(CastVoteRequest $request): RedirectResponse
    {
        try {
            $this->votingService->castVote(
                $request->user(),
                CandidateModule::SEMA,
                $request->integer('candidate_id')
            );

            return redirect()
                ->route('mahasiswa.sema.index')
                ->with('success', 'Terima kasih! Suara Anda untuk SEMA telah berhasil tercatat.');
        } catch (VotingException $e) {
            return redirect()
                ->route('mahasiswa.sema.index')
                ->with('error', $e->getMessage());
        }
    }
}
