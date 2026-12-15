<?php

namespace Tests\Feature;

use App\Actions\PersistVideoProcessingResults;
use App\Jobs\ProcessMonitoringVideo;
use App\Models\Activity;
use App\Models\FishSpecies;
use App\Models\MonitoringSession;
use App\Models\ProcessingJob;
use App\Models\User;
use App\Models\Video;
use App\Notifications\VideoProcessingComplete;
use App\Notifications\VideoProcessingFailed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ProcessMonitoringVideoTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith([3, 3, [], 1])]
    #[TestWith([0, null, [], 1])]
    #[TestWith([3, 3, ['is_counted_as_unique' => false], 0])]
    public function test_python_results_are_saved_with_a_legacy_species_cache_entry(
        int $reportedFrames,
        ?int $storedFrameCount,
        array $unclassifiedTrackFields,
        int $estimatedUnclassifiedFish,
    ): void {
        config(['queue.default' => 'database', 'cache.default' => 'database']);
        Storage::fake('local');
        $user = User::factory()->create();
        $video = Video::factory()->for($user)->create();
        $monitoringSession = MonitoringSession::factory()->for($user)->for($video)->create();
        $processingJob = ProcessingJob::factory()
            ->for($monitoringSession, 'monitoringSession')
            ->create([
                'processing_mode' => 'model',
                'status' => 'queued',
                'confidence_threshold' => 0.4,
            ]);
        $spinyChromis = FishSpecies::factory()->create([
            'name' => 'Spiny Chromis',
            'slug' => 'spiny-chromis',
            'model_class_name' => 'Spiny Chromis',
            'is_unclassified' => false,
        ]);
        $unclassifiedFish = FishSpecies::factory()->create([
            'name' => 'Unclassified Fish',
            'slug' => 'unclassified-fish',
            'model_class_name' => 'Unclassified Fish',
            'is_unclassified' => true,
        ]);
        FishSpecies::factory()->create([
            'name' => 'Peacock Grouper',
            'model_class_name' => 'Peacock Grouper',
        ]);
        Cache::put('fishtrack:species_by_label', ['spiny chromis' => $spinyChromis], 60);
        Storage::disk('local')->put($video->storage_path, 'source video');

        $detectionsPath = 'processing/jobs/'.$processingJob->id.'/detections.jsonl';
        $annotatedVideoPath = 'processing/jobs/'.$processingJob->id.'/annotated.webm';
        $detections = [
            [
                'external_track_id' => '2',
                'class_label' => 'Spiny Chromis',
                'frame_number' => 1,
                'timestamp_seconds' => 0.033,
                'confidence' => 0.91,
                'bounding_box' => [10, 20, 30, 40],
            ],
            [
                'external_track_id' => '2',
                'class_label' => 'Spiny Chromis',
                'frame_number' => 2,
                'timestamp_seconds' => 0.067,
                'confidence' => 0.93,
                'bounding_box' => [11, 21, 31, 41],
            ],
            [
                'external_track_id' => null,
                'class_label' => 'Spiny Chromis',
                'frame_number' => 3,
                'timestamp_seconds' => 0.1,
                'confidence' => 0.78,
                'bounding_box' => [12, 22, 32, 42],
            ],
            [
                'external_track_id' => '3',
                'class_label' => 'Unclassified Fish',
                'frame_number' => 2,
                'timestamp_seconds' => 0.067,
                'confidence' => 0.87,
                'bounding_box' => [50, 60, 80, 90],
            ],
        ];
        $tracks = [
            [
                'external_track_id' => '2',
                'class_label' => 'Spiny Chromis',
                'first_frame' => 1,
                'last_frame' => 2,
                'detection_count' => 2,
            ],
            [
                'external_track_id' => '3',
                'class_label' => 'Unclassified Fish',
                'first_frame' => 2,
                'last_frame' => 2,
                'detection_count' => 1,
                ...$unclassifiedTrackFields,
            ],
        ];

        Http::preventStrayRequests();
        Http::fake([
            '*127.0.0.1:8100/process' => function (Request $request) use ($detections, $detectionsPath, $annotatedVideoPath, $tracks, $reportedFrames) {
                Storage::disk('local')->put($annotatedVideoPath, 'annotated video');
                Storage::disk('local')->put(
                    $detectionsPath,
                    implode(
                        "\n",
                        array_map(
                            static fn (array $detection): string => json_encode($detection, JSON_THROW_ON_ERROR),
                            $detections,
                        ),
                    )."\n",
                );

                return Http::response([
                    'video_path' => 'videos/source.mp4',
                    'annotated_video_path' => $annotatedVideoPath,
                    'detections_path' => $detectionsPath,
                    'frames_processed' => 3,
                    'source_frame_count' => $reportedFrames,
                    'model_sha256' => hash('sha256', 'reef model'),
                    'counting_method_version' => 'bytetrack-observations-v2',
                    'fps' => 30.0,
                    'detection_count' => count($detections),
                    'track_count' => count($tracks),
                    'class_names' => [
                        ['class_id' => 0, 'name' => 'Spiny Chromis'],
                        ['class_id' => 1, 'name' => 'Unclassified Fish'],
                        ['class_id' => 2, 'name' => 'Peacock Grouper'],
                    ],
                    'tracks' => $tracks,
                ]);
            },
        ]);

        $job = new ProcessMonitoringVideo((int) $processingJob->getKey());
        $job->handle(app(PersistVideoProcessingResults::class));

        $this->assertDatabaseHas('processing_jobs', [
            'id' => $processingJob->id,
            'processing_mode' => 'model',
            'status' => 'completed',
            'progress' => 100,
            'annotated_video_path' => $annotatedVideoPath,
            'model_sha256' => hash('sha256', 'reef model'),
            'counting_method_version' => 'bytetrack-observations-v2',
            'frames_processed' => 3,
            'source_frame_count' => $storedFrameCount,
        ]);
        $this->assertDatabaseHas('videos', [
            'id' => $video->id,
            'processing_status' => 'processed',
        ]);
        $this->assertDatabaseHas('monitoring_sessions', [
            'id' => $monitoringSession->id,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('activities', [
            'event' => Activity::AnalysisCompleted,
            'actor_id' => $user->id,
            'subject_id' => $processingJob->id,
        ]);
        $this->assertDatabaseHas('fish_tracks', [
            'processing_job_id' => $processingJob->id,
            'external_track_id' => '2',
            'fish_species_id' => $spinyChromis->id,
            'detection_count' => 2,
        ]);
        $this->assertDatabaseHas('fish_tracks', [
            'processing_job_id' => $processingJob->id,
            'external_track_id' => '3',
            'fish_species_id' => $unclassifiedFish->id,
            'is_counted_as_unique' => $estimatedUnclassifiedFish === 1,
        ]);
        $this->assertDatabaseCount('fish_detections', 4);
        $this->assertDatabaseHas('fish_detections', [
            'processing_job_id' => $processingJob->id,
            'fish_track_id' => null,
            'fish_species_id' => $spinyChromis->id,
            'frame_number' => 3,
        ]);
        $this->assertDatabaseHas('abundance_results', [
            'processing_job_id' => $processingJob->id,
            'class_label' => 'Spiny Chromis',
            'detection_count' => 3,
            'estimated_unique_fish' => 1,
            'is_unclassified' => false,
        ]);
        $this->assertDatabaseHas('abundance_results', [
            'processing_job_id' => $processingJob->id,
            'class_label' => 'Unclassified Fish',
            'detection_count' => 1,
            'estimated_unique_fish' => $estimatedUnclassifiedFish,
            'is_unclassified' => true,
        ]);
        $this->assertDatabaseHas('biodiversity_results', [
            'processing_job_id' => $processingJob->id,
            'observed_species_richness' => 1,
            'classified_fish_count' => 1,
            'shannon_index' => 0,
            'excludes_unclassified' => true,
        ]);
        $this->assertDatabaseHas('notifications', [
            'type' => VideoProcessingComplete::class,
            'notifiable_id' => $user->id,
        ]);
        $this->assertDatabaseCount('jobs', 0);

        Storage::disk('local')->assertExists($annotatedVideoPath);
        Storage::disk('local')->assertMissing($detectionsPath);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'http://127.0.0.1:8100/process'
            && $request['video_path'] === $video->storage_path
            && $request['confidence_threshold'] === 0.4);
    }

    public function test_failed_processing_records_an_alert_without_a_second_worker(): void
    {
        config(['queue.default' => 'database']);
        Storage::fake('local');
        $user = User::factory()->create();
        $video = Video::factory()->for($user)->create();
        $session = MonitoringSession::factory()->for($user)->for($video)->create();
        $processingJob = ProcessingJob::factory()->for($session, 'monitoringSession')->create([
            'processing_mode' => 'model',
            'status' => 'processing',
        ]);

        Http::preventStrayRequests();
        Http::fake(['*127.0.0.1:8100/process' => Http::response(['detail' => ['code' => 'analysis_memory_exhausted']], 503)]);
        $response = Http::post('http://127.0.0.1:8100/process');
        (new ProcessMonitoringVideo($processingJob->id))->failed($response->toException());
        (new ProcessMonitoringVideo($processingJob->id))->failed(null);

        $this->assertDatabaseHas('processing_jobs', [
            'id' => $processingJob->id,
            'status' => 'failed',
            'error_message' => 'The analysis server ran out of memory. Try again when more memory is available.',
        ]);
        $this->assertDatabaseHas('notifications', [
            'type' => VideoProcessingFailed::class,
            'notifiable_id' => $user->id,
        ]);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_zero_detection_results_publish_a_valid_empty_abundance_report(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $video = Video::factory()->for($user)->create();
        $monitoringSession = MonitoringSession::factory()->for($user)->for($video)->create();
        $processingJob = ProcessingJob::factory()->for($monitoringSession, 'monitoringSession')->create([
            'status' => 'queued',
        ]);
        $unclassifiedFish = FishSpecies::factory()->create([
            'name' => 'Unclassified Fish',
            'slug' => 'unclassified-fish',
            'model_class_name' => 'Unclassified Fish',
            'is_unclassified' => true,
        ]);
        Storage::disk('local')->put($video->storage_path, 'source video');

        $detectionsPath = 'processing/jobs/'.$processingJob->id.'/detections.jsonl';
        $annotatedVideoPath = 'processing/jobs/'.$processingJob->id.'/annotated.webm';
        Http::preventStrayRequests();
        Http::fake([
            '*127.0.0.1:8100/process' => static function () use ($detectionsPath, $annotatedVideoPath) {
                Storage::disk('local')->put($annotatedVideoPath, 'annotated video');
                Storage::disk('local')->put($detectionsPath, '');

                return Http::response([
                    'annotated_video_path' => $annotatedVideoPath,
                    'detections_path' => $detectionsPath,
                    'frames_processed' => 3,
                    'source_frame_count' => 3,
                    'model_sha256' => hash('sha256', 'reef model'),
                    'detection_count' => 0,
                    'track_count' => 0,
                    'class_names' => [],
                    'tracks' => [],
                ]);
            },
        ]);

        (new ProcessMonitoringVideo($processingJob->id))->handle(app(PersistVideoProcessingResults::class));

        $this->assertDatabaseHas('processing_jobs', [
            'id' => $processingJob->id,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('abundance_results', [
            'processing_job_id' => $processingJob->id,
            'fish_species_id' => $unclassifiedFish->id,
            'class_label' => 'Unclassified Fish',
            'detection_count' => 0,
            'estimated_unique_fish' => 0,
            'is_unclassified' => true,
        ]);
        $this->assertDatabaseHas('biodiversity_results', [
            'processing_job_id' => $processingJob->id,
            'observed_species_richness' => 0,
            'classified_fish_count' => 0,
            'excludes_unclassified' => true,
        ]);
    }

    #[DataProvider('invalidDetectionResults')]
    public function test_worker_rejects_invalid_detections_without_saving_partial_results(array $changes, int $reportedCount): void
    {
        config(['queue.default' => 'database']);
        $disk = Storage::fake('local');
        $run = ProcessingJob::factory()->create(['status' => 'queued']);
        $disk->put($run->monitoringSession->video->storage_path, 'source video');
        $directory = 'processing/jobs/'.$run->id;
        $annotatedPath = $directory.'/annotated.webm';
        $detectionsPath = $directory.'/detections.jsonl';

        Http::preventStrayRequests();
        Http::fake([
            '*127.0.0.1:8100/process' => static function () use ($disk, $annotatedPath, $detectionsPath, $changes, $reportedCount) {
                $disk->put($annotatedPath, 'annotated video');
                $disk->put($detectionsPath, json_encode(array_replace([
                    'external_track_id' => '2',
                    'class_label' => 'Spiny Chromis',
                    'frame_number' => 1,
                    'timestamp_seconds' => 0.0,
                    'confidence' => 0.9,
                    'bounding_box' => [10, 20, 30, 40],
                ], $changes), JSON_THROW_ON_ERROR)."\n");

                return Http::response([
                    'annotated_video_path' => $annotatedPath,
                    'detections_path' => $detectionsPath,
                    'frames_processed' => 1,
                    'source_frame_count' => 1,
                    'model_sha256' => hash('sha256', 'reef model'),
                    'detection_count' => $reportedCount,
                    'track_count' => 1,
                    'tracks' => [[
                        'external_track_id' => '2',
                        'class_label' => 'Spiny Chromis',
                        'first_frame' => 1,
                        'last_frame' => 1,
                        'detection_count' => 1,
                    ]],
                ]);
            },
        ]);

        ProcessMonitoringVideo::dispatch($run->id)->onQueue('video-processing');
        $this->artisan('queue:work', ['connection' => 'database', '--queue' => 'video-processing', '--once' => true])
            ->assertSuccessful();

        $this->assertSame('failed', $run->refresh()->status);
        $this->assertSame('failed', $run->monitoringSession->status);
        $this->assertDatabaseCount('fish_detections', 0);
        $this->assertDatabaseCount('fish_tracks', 0);
        $this->assertDatabaseCount('abundance_results', 0);
        $this->assertDatabaseHas('notifications', ['type' => VideoProcessingFailed::class]);
        $this->assertDatabaseHas('activities', [
            'event' => Activity::AnalysisFailed,
            'actor_id' => $run->monitoringSession->user_id,
            'subject_id' => $run->id,
        ]);
        $disk->assertMissing([$annotatedPath, $detectionsPath]);
    }

    /** @return array<string, array{array<string, mixed>, int}> */
    public static function invalidRunMetadata(): array
    {
        return [
            'only half the footage was decoded' => [['source_frame_count' => 2], 200],
            'checkpoint identity is missing' => [['model_sha256' => null], 200],
            'checkpoint identity is invalid' => [['model_sha256' => 'best.pt'], 200],
            'service detected incomplete footage' => [['detail' => ['code' => 'incomplete_video']], 422],
        ];
    }

    /** @param array<string, mixed> $changes */
    #[DataProvider('invalidRunMetadata')]
    public function test_incomplete_or_unidentified_runs_do_not_publish_reports(array $changes, int $status): void
    {
        $disk = Storage::fake('local');
        $run = ProcessingJob::factory()->create();
        $disk->put($run->monitoringSession->video->storage_path, 'source video');
        $directory = 'processing/jobs/'.$run->id;
        $annotated = $directory.'/annotated.webm';
        $detections = $directory.'/detections.jsonl';
        Http::preventStrayRequests();
        Http::fake(['*127.0.0.1:8100/process' => static function () use ($disk, $annotated, $detections, $changes, $status) {
            $disk->put($annotated, 'output video');
            $disk->put($detections, '');

            return Http::response($changes + [
                'annotated_video_path' => $annotated, 'detections_path' => $detections,
                'frames_processed' => 1, 'source_frame_count' => 1, 'model_sha256' => hash('sha256', 'reef model'),
                'detection_count' => 0, 'track_count' => 0, 'tracks' => [], 'class_names' => [],
            ], $status);
        }]);

        ProcessMonitoringVideo::dispatch($run->id)->onConnection('database')->onQueue('video-processing');
        $this->artisan('queue:work', ['connection' => 'database', '--queue' => 'video-processing', '--once' => true])->assertSuccessful();

        $this->assertSame('failed', $run->refresh()->status);
        $this->assertNull($run->monitoringSession->latestCompletedProcessingJob);
        $this->assertDatabaseCount('biodiversity_results', 0);
        $disk->assertMissing([$annotated, $detections]);
        if ($status === 422) {
            $this->assertStringContainsString('upload a complete copy', $run->error_message);
        }
    }

    /** @return array<string, array{array<string, mixed>, int}> */
    public static function invalidDetectionResults(): array
    {
        return [
            'incomplete detection file' => [[], 2],
            'missing frame' => [['frame_number' => null], 1],
            'frame beyond video' => [['frame_number' => 2], 1],
            'negative timestamp' => [['timestamp_seconds' => -0.1], 1],
            'confidence above one' => [['confidence' => 1.5], 1],
            'invalid bounding box' => [['bounding_box' => [10, 20, 'left', 40]], 1],
            'unknown track' => [['external_track_id' => 'unknown'], 1],
            'track with no linked observations' => [['external_track_id' => null], 1],
        ];
    }

    public function test_recovery_fails_only_expired_analyses_and_signals_python_to_stop(): void
    {
        $disk = Storage::fake('local');
        $stale = ProcessingJob::factory()->create([
            'status' => 'processing',
            'started_at' => now()->subMinutes(8),
            'updated_at' => now()->subMinutes(6),
        ]);
        $healthy = ProcessingJob::factory()->create([
            'status' => 'processing',
            'started_at' => now()->subMinutes(8),
            'updated_at' => now()->subMinute(),
        ]);
        $queued = ProcessingJob::factory()->create([
            'status' => 'queued',
            'updated_at' => now()->subMinutes(10),
        ]);

        $this->artisan('fishtrack:recover-analyses')
            ->expectsOutput('Recovered interrupted analyses: 1')
            ->assertSuccessful();

        $this->assertSame('failed', $stale->refresh()->status);
        $this->assertSame('processing', $healthy->refresh()->status);
        $this->assertSame('queued', $queued->refresh()->status);
        $disk->assertExists($stale->stopPath());
        $disk->assertMissing($healthy->stopPath());
    }

    public function test_worker_signals_python_to_stop_when_the_connection_fails_after_claiming_the_run(): void
    {
        config(['queue.default' => 'database']);
        $disk = Storage::fake('local');
        $run = ProcessingJob::factory()->create(['status' => 'queued']);
        $disk->put($run->monitoringSession->video->storage_path, 'source video');
        $directory = 'processing/jobs/'.$run->id;
        $annotatedPath = $directory.'/annotated.webm';
        $detectionsPath = $directory.'/detections.jsonl';
        $disk->put($directory.'/preview.jpg', 'preview');
        $disk->put($directory.'/progress.json', '{}');
        $disk->put($run->countingMethodPath(), 'method');

        Http::preventStrayRequests();
        Http::fake(['*127.0.0.1:8100/process' => static function () use ($disk, $annotatedPath, $detectionsPath) {
            $disk->put($annotatedPath, 'partial video');
            $disk->put($detectionsPath, 'partial detections');

            throw new ConnectionException('The processing request timed out.');
        }]);

        ProcessMonitoringVideo::dispatch($run->id)->onQueue('video-processing');
        $this->artisan('queue:work', ['connection' => 'database', '--queue' => 'video-processing', '--once' => true])
            ->assertSuccessful();

        $this->assertSame('failed', $run->refresh()->status);
        $disk->assertExists($directory.'/stop.requested');
        $disk->assertMissing([
            $run->cancellationPath(),
            $annotatedPath,
            $detectionsPath,
            $directory.'/preview.jpg',
            $directory.'/progress.json',
            $run->countingMethodPath(),
        ]);
    }

    public function test_duplicate_delivery_leaves_in_progress_outputs_intact(): void
    {
        $disk = Storage::fake('local');
        $run = ProcessingJob::factory()->create(['status' => 'processing', 'progress' => 50]);
        $disk->put($run->monitoringSession->video->storage_path, 'source video');
        $detectionsPath = 'processing/jobs/'.$run->id.'/detections.jsonl';
        $disk->put($detectionsPath, 'detections being written');
        Http::preventStrayRequests();
        Http::fake();

        (new ProcessMonitoringVideo($run->id))->handle(app(PersistVideoProcessingResults::class));

        Http::assertNothingSent();
        $this->assertSame(50, $run->refresh()->progress);
        $this->assertSame('detections being written', $disk->get($detectionsPath));
    }

    public function test_failed_run_keeps_video_processed_when_another_session_completed(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $video = Video::factory()->for($user)->create(['processing_status' => 'processing']);
        $completedSession = MonitoringSession::factory()->for($user)->for($video)->create();
        ProcessingJob::factory()->for($completedSession, 'monitoringSession')->completed()->create();
        $failedSession = MonitoringSession::factory()->for($user)->for($video)->create();
        $failedJob = ProcessingJob::factory()->for($failedSession, 'monitoringSession')->create([
            'status' => 'processing',
        ]);

        (new ProcessMonitoringVideo($failedJob->id))->failed(null);

        $this->assertDatabaseHas('processing_jobs', ['id' => $failedJob->id, 'status' => 'failed']);
        $this->assertDatabaseHas('monitoring_sessions', ['id' => $failedSession->id, 'status' => 'failed']);
        $this->assertDatabaseHas('videos', ['id' => $video->id, 'processing_status' => 'processed']);
    }

    public function test_worker_skips_a_run_that_was_cancelled_while_queued(): void
    {
        Storage::fake('local');
        Http::preventStrayRequests();
        Http::fake(['*127.0.0.1:8100/process' => Http::response([])]);
        $job = ProcessingJob::factory()->create(['status' => 'cancelled']);

        (new ProcessMonitoringVideo($job->id))->handle(app(PersistVideoProcessingResults::class));

        Http::assertNothingSent();
        $this->assertDatabaseHas('processing_jobs', ['id' => $job->id, 'status' => 'cancelled']);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_running_cancellation_wins_when_accepted_before_results_are_saved(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $video = Video::factory()->for($user)->create();
        $session = MonitoringSession::factory()->for($user)->for($video)->create();
        $job = ProcessingJob::factory()->for($session)->create(['status' => 'queued']);
        Storage::disk('local')->put($video->storage_path, 'source video');
        $directory = 'processing/jobs/'.$job->id;
        $annotatedPath = $directory.'/annotated.webm';
        $detectionsPath = $directory.'/detections.jsonl';

        Http::preventStrayRequests();
        Http::fake([
            '*127.0.0.1:8100/process' => function () use ($user, $job, $annotatedPath, $detectionsPath) {
                $this->actingAs($user)->post(route('processing-jobs.cancel', $job))
                    ->assertSessionHas('status', 'Analysis cancelled.');
                Storage::disk('local')->assertExists($job->cancellationPath());
                $this->getJson(route('processing-jobs.status', $job))->assertJsonPath('stage', 'cancelled');

                Storage::disk('local')->put($annotatedPath, 'annotated video');
                Storage::disk('local')->put($detectionsPath, 'partial detections');

                return Http::response([
                    'annotated_video_path' => $annotatedPath,
                    'detections_path' => $detectionsPath,
                ]);
            },
        ]);

        (new ProcessMonitoringVideo($job->id))->handle(app(PersistVideoProcessingResults::class));

        $this->assertDatabaseHas('processing_jobs', ['id' => $job->id, 'status' => 'cancelled', 'annotated_video_path' => null]);
        $this->assertDatabaseHas('monitoring_sessions', ['id' => $session->id, 'status' => 'cancelled']);
        $this->assertDatabaseHas('videos', ['id' => $video->id, 'processing_status' => 'uploaded']);
        $this->assertDatabaseCount('fish_detections', 0);
        $this->assertDatabaseCount('notifications', 0);
        Storage::disk('local')->assertMissing([$annotatedPath, $detectionsPath]);
        Storage::disk('local')->assertExists($video->storage_path);
    }
}
