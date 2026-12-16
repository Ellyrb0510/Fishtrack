<?php

namespace App\Http\Controllers;

use App\Actions\ModelConfidenceThreshold;
use App\Jobs\ProcessMonitoringVideo;
use App\Models\MonitoringSession;
use App\Models\ProcessingJob;
use App\Models\Video;
use App\Support\FishTrackMediaStorage;
use App\Support\FishTrackVastInference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProcessingJobController extends Controller
{
    public function show(ProcessingJob $processingJob): RedirectResponse
    {
        $monitoringSession = $this->authorizeViewing($processingJob);

        return $this->analysisRedirect($monitoringSession, $processingJob);
    }

    public function status(ProcessingJob $processingJob): JsonResponse
    {
        $this->authorizeViewing($processingJob);

        $disk = Storage::disk('local');
        $progress = $disk->get('processing/jobs/'.$processingJob->getKey().'/progress.json');
        $telemetry = json_decode($progress ?? '', true);
        $framesProcessed = max(0, (int) ($telemetry['frames_processed'] ?? 0));
        $sourceFrameCount = max(0, (int) ($telemetry['source_frame_count'] ?? 0));
        $previewFrame = max(0, (int) ($telemetry['preview_frame'] ?? 0));
        $stage = $this->stage($processingJob);
        $elapsedFrom = $processingJob->started_at ?? $processingJob->created_at;
        $elapsedTo = $processingJob->completed_at ?? now();
        $percent = match (true) {
            $stage === 'completed' => 100,
            $sourceFrameCount > 0 => min(99, (int) floor($framesProcessed / $sourceFrameCount * 100)),
            default => null,
        };

        return response()->json([
            'stage' => $stage,
            'frames_processed' => $framesProcessed,
            'source_frame_count' => $sourceFrameCount ?: null,
            'frame_detections' => $framesProcessed > 0 ? max(0, (int) ($telemetry['frame_detections'] ?? 0)) : null,
            'species_counts' => $this->speciesCounts($telemetry['species_counts'] ?? null),
            'percent' => $percent,
            'elapsed_seconds' => max(0, $elapsedTo->getTimestamp() - $elapsedFrom->getTimestamp()),
            'preview_url' => $previewFrame > 0 && in_array($stage, ['processing', 'cancelling', 'saving', 'completed'], true)
                ? route('processing-jobs.preview', ['processingJob' => $processingJob, 'frame' => $previewFrame])
                : null,
            'annotated_video_url' => $stage === 'completed' && $processingJob->annotated_video_path
                ? route('processing-jobs.annotated-video', $processingJob)
                : null,
            'error' => $stage === 'failed' ? $processingJob->error_message : null,
        ], headers: ['Cache-Control' => 'private, no-store']);
    }

    public function preview(ProcessingJob $processingJob): Response
    {
        $this->authorizeViewing($processingJob);
        abort_unless(in_array($processingJob->status, ['processing', 'completed'], true), 404);

        $jpeg = Storage::disk('local')->get('processing/jobs/'.$processingJob->getKey().'/preview.jpg');
        abort_unless(is_string($jpeg) && $jpeg !== '', 404);

        return response($jpeg, 200, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function cancel(ProcessingJob $processingJob, FishTrackVastInference $vastInference): RedirectResponse
    {
        $session = $processingJob->monitoringSession;
        abort_unless($processingJob->processing_mode === 'model' && $session instanceof MonitoringSession, 404);
        Gate::authorize('process', $session);

        $outcome = DB::transaction(static function () use ($processingJob): string {
            $job = ProcessingJob::query()->lockForUpdate()->findOrFail($processingJob->getKey());

            if ($job->status === 'cancelled') {
                return 'cancelled';
            }

            if (! $job->canBeCancelled()) {
                return 'closed';
            }

            $disk = Storage::disk('local');
            if ($job->status === 'processing'
                && ! $disk->exists($job->cancellationPath())
                && ! $disk->put($job->cancellationPath(), 'cancel')) {
                return 'unavailable';
            }

            $wasProcessing = $job->status === 'processing';
            $job->markCancelled();

            return $wasProcessing ? 'cancelled-processing' : 'cancelled';
        }, attempts: 3);

        if ($outcome === 'cancelled-processing') {
            $vastInference->cancel((int) $processingJob->getKey());
        }

        $redirect = $this->analysisRedirect($session, $processingJob);

        return match ($outcome) {
            'cancelled-processing' => $redirect->with('status', 'Analysis cancelled.'),
            'cancelled' => $redirect->with('status', 'Analysis cancelled.'),
            'closed' => $redirect->withErrors(['processing' => 'This run has already finished.']),
            default => $redirect->withErrors(['processing' => 'The cancellation request could not be saved. Please try again.']),
        };
    }

    public function store(MonitoringSession $monitoringSession, ModelConfidenceThreshold $modelConfidenceThreshold, FishTrackMediaStorage $mediaStorage): RedirectResponse
    {
        Gate::authorize('process', $monitoringSession);

        if ($monitoringSession->latestCompletedProcessingJob()->exists()) {
            return $this->redirectToCompletedAnalysis($monitoringSession);
        }

        $video = $monitoringSession->video;
        $disk = $mediaStorage->disk();

        if (! $video instanceof Video || ! $disk->exists($video->storage_path)) {
            return back()->withErrors([
                'processing' => 'The source video is missing from private storage.',
            ]);
        }

        $vastUrl = config('services.fishtrack_vast.url');
        $modelServiceUrl = is_string($vastUrl) && trim($vastUrl) !== ''
            ? $vastUrl
            : config('services.fishtrack_python.url');

        try {
            $modelStatus = Http::baseUrl(rtrim((string) $modelServiceUrl, '/'))
                ->connectTimeout(3)
                ->timeout(5)
                ->withToken((string) config('services.fishtrack_vast.token', ''))
                ->get('/model/status')
                ->throw()
                ->json();
        } catch (ConnectionException|RequestException $exception) {
            Log::warning('The FishTrack Python service is unavailable.', [
                'monitoring_session_id' => $monitoringSession->getKey(),
                'exception' => $exception,
            ]);

            return back()->withErrors([
                'processing' => 'The Python service could not be reached. Make sure it is running with the model loaded.',
            ]);
        }

        if (! is_array($modelStatus) || ($modelStatus['load_status'] ?? null) !== 'loaded') {
            $modelError = is_array($modelStatus) && is_string($modelStatus['error'] ?? null)
                ? $modelStatus['error']
                : 'The trained YOLO model is not loaded.';

            return back()->withErrors(['processing' => $modelError]);
        }

        return DB::transaction(function () use ($monitoringSession, $video, $modelConfidenceThreshold): RedirectResponse {
            $lockedVideo = Video::query()->lockForUpdate()->findOrFail($video->getKey());
            $lockedSession = MonitoringSession::query()->lockForUpdate()->findOrFail($monitoringSession->getKey());

            if ($lockedSession->latestCompletedProcessingJob()->exists()) {
                return $this->redirectToCompletedAnalysis($lockedSession);
            }

            $hasActiveJob = $lockedVideo->monitoringSessions()
                ->whereHas('processingJobs', static fn (Builder $query): Builder => $query
                    ->whereIn('status', ['queued', 'processing']))
                ->exists();

            if ($hasActiveJob) {
                return back()->withErrors(['processing' => 'This video already has an active processing run.']);
            }

            $confidenceThreshold = $modelConfidenceThreshold->current();
            if ($confidenceThreshold === null) {
                return back()->withErrors([
                    'processing' => 'The shared confidence threshold is unavailable. Contact an administrator before starting an analysis.',
                ]);
            }

            $processingJob = $lockedSession->processingJobs()->create([
                'processing_mode' => 'model',
                'status' => 'queued',
                'progress' => 0,
                'confidence_threshold' => $confidenceThreshold,
            ]);

            $lockedVideo->update(['processing_status' => 'queued']);
            $lockedSession->update(['status' => 'queued']);

            ProcessMonitoringVideo::dispatch($processingJob->getKey())
                ->onQueue('video-processing')
                ->afterCommit();

            return $this->analysisRedirect($lockedSession, $processingJob);
        }, attempts: 3);
    }

    private function redirectToCompletedAnalysis(MonitoringSession $monitoringSession): RedirectResponse
    {
        return $this->analysisRedirect($monitoringSession)
            ->with('status', 'This session already has analysis results.');
    }

    private function analysisRedirect(MonitoringSession $monitoringSession, ?ProcessingJob $processingJob = null): RedirectResponse
    {
        $route = request()->user()->isAdministrator() ? 'admin.monitoring.show' : 'monitoring-sessions.show';
        $parameters = ['monitoringSession' => $monitoringSession, 'tab' => 'analysis'];
        if ($processingJob !== null) {
            $parameters['run'] = $processingJob->getKey();
        }

        return to_route($route, $parameters);
    }

    private function authorizeViewing(ProcessingJob $processingJob): MonitoringSession
    {
        $monitoringSession = $processingJob->monitoringSession;
        abort_unless($processingJob->processing_mode === 'model' && $monitoringSession instanceof MonitoringSession, 404);
        Gate::authorize('view', $monitoringSession);

        return $monitoringSession;
    }

    private function stage(ProcessingJob $processingJob): string
    {
        if ($processingJob->status !== 'processing') {
            return $processingJob->status;
        }

        return match (true) {
            Storage::disk('local')->exists($processingJob->cancellationPath()) => 'cancelling',
            $processingJob->progress >= ProcessingJob::SavingProgress => 'saving',
            default => 'processing',
        };
    }

    /** @return list<array{class_label: string, count: int, track_ids?: list<string>}>|null */
    private function speciesCounts(mixed $counts): ?array
    {
        if (! is_array($counts) || ! array_is_list($counts)) {
            return null;
        }

        $speciesCounts = [];
        foreach ($counts as $row) {
            if (! is_array($row)
                || ! is_string($row['class_label'] ?? null)
                || trim($row['class_label']) === ''
                || ! is_int($row['count'] ?? null)
                || $row['count'] < 1) {
                return null;
            }

            $species = ['class_label' => $row['class_label'], 'count' => $row['count']];
            $trackIds = $row['track_ids'] ?? null;
            if (is_array($trackIds)
                && array_is_list($trackIds)
                && count($trackIds) <= $row['count']) {
                $sample = array_slice($trackIds, 0, 12);
                if ($sample !== [] && array_all($sample, static fn (mixed $id): bool => is_string($id) && ctype_digit($id))) {
                    $species['track_ids'] = $sample;
                }
            }

            $speciesCounts[] = $species;
        }

        return $speciesCounts;
    }
}
