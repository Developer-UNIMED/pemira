<?php

namespace App\Http\Middleware;

use App\Services\Schedule\ElectionScheduleService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureVotingIsOpen
{
    public function __construct(
        private readonly ElectionScheduleService $scheduleService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->scheduleService->isVotingOpen()) {
            $state = $this->scheduleService->getScheduleState();

            return redirect()
                ->back()
                ->with('error', $state['message']);
        }

        return $next($request);
    }
}
