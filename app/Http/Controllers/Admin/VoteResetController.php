<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\VotingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResetVotesRequest;
use App\Services\Schedule\ElectionScheduleService;
use App\Services\Voting\VoteResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VoteResetController extends Controller
{
    public function __construct(
        private readonly VoteResetService $voteResetService,
        private readonly ElectionScheduleService $scheduleService,
    ) {}

    public function index(Request $request): View
    {
        $scheduleRows = $this->voteResetService->getSchedulesWithStats();
        $selectedScheduleId = $request->filled('schedule_id')
            ? $request->integer('schedule_id')
            : $this->scheduleService->getDisplaySchedule()?->id;

        return view('admin.vote-reset.index', [
            'scheduleRows' => $scheduleRows,
            'selectedScheduleId' => $selectedScheduleId,
        ]);
    }

    public function destroy(ResetVotesRequest $request): RedirectResponse
    {
        $scheduleId = $request->integer('election_schedule_id');
        $scope = (string) $request->validated('scope');

        try {
            $result = $this->voteResetService->resetVotes(
                $request->user(),
                $scheduleId,
                $scope
            );

            $message = $result['deletedCount'] > 0
                ? sprintf(
                    'Berhasil mereset %d suara (%s) pada jadwal "%s". Mahasiswa kini dapat memilih ulang.',
                    $result['deletedCount'],
                    $result['scopeLabel'],
                    $result['schedule']->title
                )
                : sprintf(
                    'Tidak ada suara (%s) yang perlu dihapus pada jadwal "%s".',
                    $result['scopeLabel'],
                    $result['schedule']->title
                );

            return redirect()
                ->route('admin.vote-reset.index', ['schedule_id' => $scheduleId])
                ->with('success', $message);
        } catch (VotingException $e) {
            return redirect()
                ->route('admin.vote-reset.index', ['schedule_id' => $scheduleId])
                ->with('error', $e->getMessage());
        }
    }
}
