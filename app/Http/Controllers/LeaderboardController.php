<?php

namespace App\Http\Controllers;

use App\Services\LeaderboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaderboardController extends Controller
{
    public function __construct(
        private readonly LeaderboardService $leaderboardService,
    ) {}

    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'all-time' ? 'all-time' : 'weekly';
        $entries = $tab === 'all-time'
            ? $this->leaderboardService->allTime(15)
            : $this->leaderboardService->weekly(15);

        $entries->appends(['tab' => $tab]);

        $summary = $this->leaderboardService->userSummary($request->user());
        $weekBounds = $this->leaderboardService->currentWeekBounds();

        return view('leaderboard.index', compact('tab', 'entries', 'summary', 'weekBounds'));
    }
}
