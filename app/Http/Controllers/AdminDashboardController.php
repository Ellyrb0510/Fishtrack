<?php

namespace App\Http\Controllers;

use App\Actions\DetectionModelCatalog;
use App\Models\Activity;
use App\Models\MonitoringSession;
use App\Models\ProcessingJob;
use App\Models\User;
use App\Models\Video;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(DetectionModelCatalog $modelCatalog): View
    {
        $monitoringSessions = MonitoringSession::query();
        $modelStatus = $modelCatalog->status();
        $detectionEngineStatus = $this->detectionEngineStatus($modelStatus);
        $activeModel = $this->activeModel($modelStatus);
        $originalBytes = (int) Video::query()->sum('file_size');

        return view('admin.dashboard', [
            'totalUsers' => User::query()->count(),
            'monitoringSessionCount' => (clone $monitoringSessions)->count(),
            'completedAnalysisCount' => $monitoringSessions->whereHas('latestCompletedProcessingJob')->count(),
            'originalBytes' => $originalBytes,
            'recentActivities' => Activity::query()
                ->with('actor:id,name')
                ->latest('created_at')
                ->latest('id')
                ->limit(5)
                ->get(),
            'systemStatus' => [
                'detectionEngine' => $detectionEngineStatus,
                'activeModel' => $activeModel,
                'pendingAnalyses' => ProcessingJob::query()->where('status', 'queued')->count(),
                'processingAnalyses' => ProcessingJob::query()->where('status', 'processing')->count(),
                'failedAnalyses' => ProcessingJob::query()->where('status', 'failed')->count(),
                'originalBytes' => $originalBytes,
            ],
        ]);
    }

    /**
     * @param  array<string, mixed>  $modelStatus
     */
    private function detectionEngineStatus(array $modelStatus): string
    {
        return match (true) {
            ($modelStatus['availability'] ?? null) === 'available'
                && ($modelStatus['load_status'] ?? null) === 'loaded' => 'Available',
            in_array($modelStatus['load_status'] ?? null, ['loading', 'initializing'], true) => 'Loading',
            default => 'Unavailable',
        };
    }

    /**
     * @param  array<string, mixed>  $modelStatus
     */
    private function activeModel(array $modelStatus): ?string
    {
        $modelFile = $modelStatus['model_file'] ?? null;

        if (! is_string($modelFile) || trim($modelFile) === '') {
            return null;
        }

        return basename(str_replace('\\', '/', $modelFile));
    }
}
