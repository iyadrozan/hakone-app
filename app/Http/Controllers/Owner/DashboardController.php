<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\Shared\DashboardService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboardService) {}

    public function index(): Response
    {
        /** @var int $ownerId */
        $ownerId = auth()->id();

        return Inertia::render('owner/dashboard', $this->dashboardService->getOwnerOverview($ownerId));
    }
}
