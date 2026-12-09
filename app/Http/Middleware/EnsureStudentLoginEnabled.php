<?php

namespace App\Http\Middleware;

use App\Services\Auth\StudentLoginAccessService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStudentLoginEnabled
{
    public function __construct(
        private readonly StudentLoginAccessService $studentLoginAccess,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $state = $this->studentLoginAccess->resolveState();

        if (! $state['is_enabled']) {
            return redirect()
                ->route('home')
                ->with('error', $state['reason']);
        }

        return $next($request);
    }
}
