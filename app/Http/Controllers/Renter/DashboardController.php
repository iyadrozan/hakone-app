<?php

namespace App\Http\Controllers\Renter;

use App\Http\Controllers\Controller;
use App\Services\Shared\DashboardService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboardService) {}

    public function index(): Response
    {
        /** @var int $userId */
        $userId = auth()->id();

        return Inertia::render('renter/dashboard', $this->dashboardService->getRenterOverview($userId));
    }
}
