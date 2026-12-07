<?php

namespace App\Http\Controllers;

use App\Services\Landing\LandingDataService;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function __construct(
        private readonly LandingDataService $landingDataService,
    ) {}

    public function index(): View
    {
        return view('landing', $this->landingDataService->getData());
    }
}
