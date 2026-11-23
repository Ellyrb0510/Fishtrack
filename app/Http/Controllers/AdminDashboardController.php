<?php

namespace App\Http\Controllers;

use App\Models\MonitoringSession;
use App\Models\User;
use App\Models\Video;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(): View
    {
        $monitoringSessions = MonitoringSession::query();

        return view('admin.dashboard', [
            'totalUsers' => User::query()->count(),
            'monitoringSessionCount' => (clone $monitoringSessions)->count(),
            'completedAnalysisCount' => $monitoringSessions->whereHas('latestCompletedProcessingJob')->count(),
            'originalBytes' => (int) Video::query()->sum('file_size'),
        ]);
    }
}
