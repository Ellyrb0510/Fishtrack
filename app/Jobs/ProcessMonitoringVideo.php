<?php

namespace App\Jobs;

use App\Actions\PersistVideoProcessingResults;
use App\Models\Activity;
use App\Models\MonitoringSession;
use App\Models\ProcessingJob as ProcessingJobModel;
use App\Models\Video;
use App\Notifications\VideoProcessingComplete;
use App\Notifications\VideoProcessingFailed;
use App\Support\FishTrackMediaStorage;
use App\Support\FishTrackVastInference;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ProcessMonitoringVideo implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public const TimeoutSeconds = 82800;

    public const HeartbeatIntervalSeconds = 20;

    public const StaleAfterMinutes = 5;

    public int $timeout = self::TimeoutSeconds;

    public function __construct(public int $processingJobId) {}

    public function handle(
        PersistVideoProcessingResults $persistResults,
        FishTrackMediaStorage $mediaStorage,
        FishTrackVastInference $vastInference,
    ): void {
        $disk = Storage::disk('local');
        $mediaDisk = $mediaStorage->disk();
        $processingJob = DB::transaction(function () use ($disk, $mediaDisk): ?ProcessingJobModel {
            $job = ProcessingJobModel::query()
                ->with(['monitoringSession.video', 'monitoringSession.user:id,name'])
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
            if (! $mediaDisk->exists($video->storage_path)) {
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
        $useVast = $vastInference->isEnabled();
        $disk->delete([$detectionsPath, $annotatedVideoPath]);
        if ($useVast) {
            $mediaDisk->delete([$annotatedVideoPath, $detectionsPath]);
        } else {
            $mediaDisk->delete($annotatedVideoPath);
        }

        $pythonVideoPath = null;
        if ($useVast) {
            if ($mediaStorage->isLocal()) {
                throw new RuntimeException('Vast inference requires Railway media storage to use Cloudflare R2.');
            }
        } else {
            $pythonVideoPath = $mediaStorage->isLocal()
                ? $video->storage_path
                : 'videos/'.$video->user_id.'/processing/'.$processingJob->getKey().'/'.basename($video->storage_path);
            $pythonVideoPath = $mediaStorage->stageForPython($video->storage_path, $pythonVideoPath);
        }

        $lastHeartbeat = hrtime(true);
        $progressCallback = static function () use ($processingJob, &$lastHeartbeat): void {
            $currentTime = hrtime(true);
            if ($currentTime - $lastHeartbeat >= self::HeartbeatIntervalSeconds * 1_000_000_000) {
                ProcessingJobModel::query()->whereKey($processingJob->getKey())->where('status', 'processing')->touch();
                $lastHeartbeat = $currentTime;
            }
        };

        if ($useVast) {
            $response = $vastInference->process(
                $processingJob,
                $video,
                $mediaDisk,
                $annotatedVideoPath,
                $detectionsPath,
                $progressCallback,
            );
        } else {
            $response = Http::baseUrl(rtrim((string) config('services.fishtrack_python.url'), '/'))
                ->connectTimeout(5)
                ->timeout((int) config('services.fishtrack_python.processing_timeout'))
                ->withToken((string) config('services.fishtrack_vast.token', ''))
                ->withOptions(['progress' => $progressCallback])
                ->acceptJson()
                ->post('/process', [
                    'video_path' => $pythonVideoPath,
                    'annotated_video_path' => $annotatedVideoPath,
                    'detections_path' => $detectionsPath,
                    'confidence_threshold' => $processingJob->confidence_threshold === null
                        ? null
                        : (float) $processingJob->confidence_threshold,
                ]);
        }

        if ($response->successful()) {
            $result = $response->json();
            if ($useVast && is_array($result)
                && ($result['annotated_video_path'] ?? null) === $annotatedVideoPath
                && ($result['detections_path'] ?? null) === $detectionsPath) {
                $mediaStorage->stageForPython($detectionsPath, $detectionsPath);
            } elseif (! $useVast && is_array($result)
                && ($result['annotated_video_path'] ?? null) === $annotatedVideoPath
                && $disk->exists($annotatedVideoPath)
                && $disk->size($annotatedVideoPath) > 0) {
                $mediaStorage->publishPythonArtifact($annotatedVideoPath, $annotatedVideoPath);
            }

            ProcessingJobModel::query()->whereKey($processingJob->getKey())->where('status', 'processing')
                ->update(['progress' => ProcessingJobModel::SavingProgress]);
        }

        $completedJob = DB::transaction(static function () use ($persistResults, $processingJob, $response, $disk, $mediaDisk, $detectionsPath, $annotatedVideoPath, $video, $monitoringSession): ?ProcessingJobModel {
            $job = ProcessingJobModel::query()->lockForUpdate()->findOrFail($processingJob->getKey());

            if ($job->status !== 'processing') {
                return null;
            }

            if ($disk->exists($job->cancellationPath())) {
                $job->markCancelled();

                return null;
            }

            $result = $response->throw()->json();
            $countingMethodVersion = $result['counting_method_version'] ?? null;
            if (! is_array($result)
                || ($result['annotated_video_path'] ?? null) !== $annotatedVideoPath
                || ($result['detections_path'] ?? null) !== $detectionsPath
                || ! is_string($result['model_sha256'] ?? null)
                || preg_match('/\A[0-9a-f]{64}\z/', $result['model_sha256']) !== 1
                || ($countingMethodVersion !== null && (! is_string($countingMethodVersion)
                    || preg_match('/\A[a-z0-9-]{1,64}\z/', $countingMethodVersion) !== 1))
                || ! $mediaDisk->exists($annotatedVideoPath)
                || $mediaDisk->size($annotatedVideoPath) === 0
                || ! $disk->exists($detectionsPath)) {
                throw new RuntimeException('The Python service returned incomplete processing files.');
            }

            $persistResults->handle($job, $result, $detectionsPath);

            $completion = [
                'status' => 'completed',
                'progress' => 100,
                'confidence_threshold' => $result['confidence_threshold'] ?? $job->confidence_threshold,
                'model_sha256' => $result['model_sha256'],
                'frames_processed' => $result['frames_processed'],
                'source_frame_count' => $result['source_frame_count'] ?: null,
                'annotated_video_path' => $annotatedVideoPath,
                'error_message' => null,
                'completed_at' => now(),
            ];
            if ($countingMethodVersion !== null) {
                if (Schema::hasColumn('processing_jobs', 'counting_method_version')) {
                    $completion['counting_method_version'] = $countingMethodVersion;
                } elseif (! $disk->put($job->countingMethodPath(), $countingMethodVersion)) {
                    throw new RuntimeException('The analysis counting method could not be stored.');
                }
            }
            $job->update($completion);
            $video->update(['processing_status' => 'processed']);
            $monitoringSession->update(['status' => 'completed']);

            Activity::record(Activity::AnalysisCompleted, $monitoringSession->user, $job, [
                'subject_label' => $monitoringSession->title,
            ]);

            return $job;
        }, attempts: 3);
        $disk->delete($detectionsPath);
        if ($useVast) {
            $mediaDisk->delete($detectionsPath);
        }

        if ($completedJob === null) {
            $terminalJob = ProcessingJobModel::query()->find($processingJob->getKey());
            $this->clearProcessingArtifacts($processingJob, $terminalJob?->status === 'failed');

            return;
        }

        if (! $useVast && ! $mediaStorage->isLocal()) {
            $disk->delete([$pythonVideoPath, $annotatedVideoPath]);
        }

        rescue(static fn () => $monitoringSession->user->notifyNow(new VideoProcessingComplete($completedJob, $monitoringSession)));
    }

    public function failed(?Throwable $exception): void
    {
        app(FishTrackVastInference::class)->cancel($this->processingJobId);

        $serviceError = $exception instanceof RequestException ? $exception->response->json('detail.code') : null;
        $errorMessage = match ($serviceError) {
            'incomplete_video' => 'The video ended before its reported frame count. Check the original recording and upload a complete copy.',
            'analysis_memory_exhausted' => 'The analysis server ran out of memory. Try again when more memory is available.',
            default => 'The model could not process this video. Check that the Python service is running and the video plays, then start a new run.',
        };

        $this->failRun($errorMessage);
    }

    public function recoverIfStale(CarbonInterface $staleBefore): bool
    {
        $failed = $this->failRun(
            'The analysis worker stopped responding. Start a new run to analyze this video.',
            $staleBefore,
        );

        if ($failed) {
            app(FishTrackVastInference::class)->cancel($this->processingJobId);
        }

        return $failed;
    }

    private function failRun(string $errorMessage, ?CarbonInterface $staleBefore = null): bool
    {
        $disk = Storage::disk('local');
        $processingJob = DB::transaction(function () use ($disk, $errorMessage, $staleBefore): ?ProcessingJobModel {
            $job = ProcessingJobModel::query()
                ->with(['monitoringSession.video', 'monitoringSession.user:id,name'])
                ->lockForUpdate()
                ->find($this->processingJobId);

            if (! $job instanceof ProcessingJobModel || ! in_array($job->status, ['queued', 'processing'], true)) {
                return null;
            }
            if ($staleBefore !== null && ($job->status !== 'processing' || $job->updated_at?->greaterThan($staleBefore))) {
                return null;
            }

            if ($disk->exists($job->cancellationPath())) {
                $job->markCancelled();

                return null;
            }

            if ($job->started_at !== null && ! $disk->put($job->stopPath(), 'failed')) {
                report(new RuntimeException('Could not signal Python to stop failed run '.$job->getKey().'.'));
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

            if ($monitoringSession instanceof MonitoringSession) {
                Activity::record(Activity::AnalysisFailed, $monitoringSession->user, $job, [
                    'subject_label' => $monitoringSession->title,
                ]);
            }

            return $job;
        }, attempts: 3);

        if ($processingJob === null) {
            return false;
        }

        $this->clearProcessingArtifacts($processingJob, $processingJob->started_at !== null);

        $monitoringSession = $processingJob->monitoringSession;
        if ($monitoringSession instanceof MonitoringSession) {
            rescue(static fn () => $monitoringSession->user->notifyNow(new VideoProcessingFailed($processingJob, $monitoringSession)));
        }

        return true;
    }

    private function clearProcessingArtifacts(ProcessingJobModel $processingJob, bool $preserveStopMarker = false): void
    {
        $disk = Storage::disk('local');
        $files = $disk->allFiles($processingJob->storageDirectoryPath());

        $video = $processingJob->monitoringSession?->video;
        if ($video instanceof Video && ! app(FishTrackMediaStorage::class)->isLocal()) {
            $files[] = 'videos/'.$video->user_id.'/processing/'.$processingJob->getKey().'/'.basename($video->storage_path);
        }

        if ($preserveStopMarker) {
            $files = array_values(array_filter(
                $files,
                static fn (string $file): bool => $file !== $processingJob->stopPath(),
            ));
        }

        if ($files !== []) {
            $disk->delete($files);
        }

        try {
            app(FishTrackMediaStorage::class)->disk()->delete([
                'processing/jobs/'.$processingJob->getKey().'/annotated.webm',
                'processing/jobs/'.$processingJob->getKey().'/detections.jsonl',
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
