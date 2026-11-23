<?php

namespace App\Jobs;

use App\Actions\PersistVideoProcessingResults;
use App\Models\MonitoringSession;
use App\Models\ProcessingJob as ProcessingJobModel;
use App\Models\Video;
use App\Notifications\VideoProcessingComplete;
use App\Notifications\VideoProcessingFailed;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ProcessMonitoringVideo implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 86340;

    public function __construct(public int $processingJobId) {}

    public function handle(PersistVideoProcessingResults $persistResults): void
    {
        $disk = Storage::disk('local');
        $processingJob = DB::transaction(function () use ($disk): ?ProcessingJobModel {
            $job = ProcessingJobModel::query()
                ->with('monitoringSession.video')
                ->lockForUpdate()
                ->findOrFail($this->processingJobId);

            if ($job->status !== 'queued') {
                return null;
            }

            if ($disk->exists($job->cancellationPath())) {
                $job->markCancelled();

                return null;
            }

            $session = $job->monitoringSession;
            $video = $session?->video;
            if (! $video instanceof Video) {
                throw new RuntimeException('The processing job has no source video.');
            }
            if (! $disk->exists($video->storage_path)) {
                throw new RuntimeException('The stored source video is missing.');
            }

            $job->update([
                'status' => 'processing',
                'progress' => 5,
                'error_message' => null,
                'started_at' => now(),
                'completed_at' => null,
            ]);
            $video->update(['processing_status' => 'processing']);
            $session->update(['status' => 'processing']);

            return $job;
        }, attempts: 3);

        if ($processingJob === null) {
            return;
        }

        $monitoringSession = $processingJob->monitoringSession;
        $video = $monitoringSession->video;
        $detectionsPath = 'processing/jobs/'.$processingJob->getKey().'/detections.jsonl';
        $annotatedVideoPath = 'processing/jobs/'.$processingJob->getKey().'/annotated.webm';
        $disk->delete([$detectionsPath, $annotatedVideoPath]);

        $response = Http::baseUrl(rtrim((string) config('services.fishtrack_python.url'), '/'))
            ->connectTimeout(5)
            ->timeout((int) config('services.fishtrack_python.processing_timeout', 86300))
            ->acceptJson()
            ->post('/process', [
                'video_path' => $video->storage_path,
                'annotated_video_path' => $annotatedVideoPath,
                'detections_path' => $detectionsPath,
                'confidence_threshold' => $processingJob->confidence_threshold === null
                    ? null
                    : (float) $processingJob->confidence_threshold,
            ]);

        if ($response->successful()) {
            ProcessingJobModel::query()->whereKey($processingJob->getKey())->where('status', 'processing')
                ->update(['progress' => ProcessingJobModel::SavingProgress]);
        }

        $completedJob = DB::transaction(static function () use ($persistResults, $processingJob, $response, $disk, $detectionsPath, $annotatedVideoPath, $video, $monitoringSession): ?ProcessingJobModel {
            $job = ProcessingJobModel::query()->lockForUpdate()->findOrFail($processingJob->getKey());

            if ($job->status !== 'processing') {
                return null;
            }

            if ($disk->exists($job->cancellationPath())) {
                $job->markCancelled();

                return null;
            }

            $result = $response->throw()->json();
            if (! is_array($result)
                || ($result['annotated_video_path'] ?? null) !== $annotatedVideoPath
                || ($result['detections_path'] ?? null) !== $detectionsPath
                || ! $disk->exists($annotatedVideoPath)
                || $disk->size($annotatedVideoPath) === 0
                || ! $disk->exists($detectionsPath)) {
                throw new RuntimeException('The Python service returned incomplete processing files.');
            }

            $persistResults->handle($job, $result, $detectionsPath);

            $job->update([
                'status' => 'completed',
                'progress' => 100,
                'confidence_threshold' => $result['confidence_threshold'] ?? $job->confidence_threshold,
                'annotated_video_path' => $annotatedVideoPath,
                'error_message' => null,
                'completed_at' => now(),
            ]);
            $video->update(['processing_status' => 'processed']);
            $monitoringSession->update(['status' => 'completed']);

            return $job;
        }, attempts: 3);
        $disk->delete($detectionsPath);

        if ($completedJob === null) {
            $disk->delete($annotatedVideoPath);

            return;
        }

        rescue(static fn () => $monitoringSession->user->notifyNow(new VideoProcessingComplete($completedJob, $monitoringSession)));
    }

    public function failed(?Throwable $exception): void
    {
        $disk = Storage::disk('local');
        $errorMessage = $exception instanceof RequestException
            && $exception->response->status() === 503
            && $exception->response->json('detail.code') === 'analysis_memory_exhausted'
                ? 'The analysis server ran out of memory. Try again when more memory is available.'
                : 'The model could not process this video. Check that the Python service is running and the video plays, then start a new run.';

        $processingJob = DB::transaction(function () use ($disk, $errorMessage): ?ProcessingJobModel {
            $job = ProcessingJobModel::query()
                ->with('monitoringSession.video')
                ->lockForUpdate()
                ->find($this->processingJobId);

            if (! $job instanceof ProcessingJobModel || ! in_array($job->status, ['queued', 'processing'], true)) {
                return null;
            }

            if ($disk->exists($job->cancellationPath())) {
                $job->markCancelled();

                return null;
            }

            $job->fishDetections()->delete();
            $job->fishTracks()->delete();
            $job->abundanceResults()->delete();
            $job->biodiversityResult()->delete();
            $job->update([
                'status' => 'failed',
                'annotated_video_path' => null,
                'error_message' => $errorMessage,
                'completed_at' => now(),
            ]);

            $monitoringSession = $job->monitoringSession;
            $video = $monitoringSession?->video;
            if ($video instanceof Video) {
                $video->update([
                    'processing_status' => $video->monitoringSessions()->whereHas('latestCompletedProcessingJob')->exists()
                        ? 'processed'
                        : 'failed',
                ]);
            }
            $monitoringSession?->update(['status' => 'failed']);

            return $job;
        }, attempts: 3);

        if ($processingJob === null) {
            return;
        }

        if ($processingJob->started_at !== null) {
            $stopPath = 'processing/jobs/'.$processingJob->getKey().'/stop.requested';

            if (! $disk->put($stopPath, 'failed')) {
                report(new RuntimeException('Could not signal Python to stop failed run '.$processingJob->getKey().'.'));
            }
        }

        $disk->delete([
            'processing/jobs/'.$processingJob->getKey().'/detections.jsonl',
            'processing/jobs/'.$processingJob->getKey().'/annotated.mp4',
            'processing/jobs/'.$processingJob->getKey().'/annotated.webm',
        ]);

        $monitoringSession = $processingJob->monitoringSession;
        if ($monitoringSession instanceof MonitoringSession) {
            rescue(static fn () => $monitoringSession->user->notifyNow(new VideoProcessingFailed($processingJob, $monitoringSession)));
        }
    }
}
