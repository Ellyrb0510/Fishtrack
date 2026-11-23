<?php

namespace Tests\Feature;

use App\Jobs\ProcessMonitoringVideo;
use App\Models\MonitoringSession;
use App\Models\ProcessingJob;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProcessingPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_see_live_frames_and_progress_before_completion(): void
    {
        $this->freezeTime();
        Storage::fake('local');
        $job = $this->createRun([
            'status' => 'processing',
            'progress' => 5,
            'started_at' => now()->subSeconds(42),
        ]);
        $directory = 'processing/jobs/'.$job->id;
        $jpeg = "\xFF\xD8\xFF\xD9";
        Storage::disk('local')->put($directory.'/preview.jpg', $jpeg);
        Storage::disk('local')->put($directory.'/progress.json', json_encode([
            'frames_processed' => 20,
            'source_frame_count' => 50,
            'frame_detections' => 3,
            'preview_frame' => 20,
            'species_counts' => [
                ['class_label' => 'Peacock Grouper', 'count' => 2, 'track_ids' => ['2', '10']],
                ['class_label' => 'Spiny Chromis', 'count' => 1, 'track_ids' => ['3']],
            ],
        ], JSON_THROW_ON_ERROR));

        $this->actingAs($job->monitoringSession->user);
        $this->get(route('monitoring-sessions.show', $job->monitoringSession))
            ->assertOk()
            ->assertSee('Survey details')
            ->assertSee('View analysis')
            ->assertDontSee('data-processing-preview');
        $this->get(route('processing-jobs.live', $job))->assertRedirect($this->analysisUrl($job));
        $this->get($this->analysisUrl($job))
            ->assertOk()
            ->assertSee('Live detection preview')
            ->assertSee('Survey details')
            ->assertSee('Tracked fish by species')
            ->assertSee('Cancel analysis')
            ->assertSee(route('processing-jobs.cancel', $job))
            ->assertSee('data-preview-track-ids')
            ->assertSee(route('processing-jobs.status', $job));

        $previewUrl = route('processing-jobs.preview', ['processingJob' => $job, 'frame' => 20]);
        $this->getJson(route('processing-jobs.status', $job))->assertOk()->assertJson([
            'stage' => 'processing',
            'frames_processed' => 20,
            'source_frame_count' => 50,
            'frame_detections' => 3,
            'percent' => 40,
            'elapsed_seconds' => 42,
            'preview_url' => $previewUrl,
        ])->assertJsonPath('species_counts', [
            ['class_label' => 'Peacock Grouper', 'count' => 2, 'track_ids' => ['2', '10']],
            ['class_label' => 'Spiny Chromis', 'count' => 1, 'track_ids' => ['3']],
        ]);
        $this->get($previewUrl)->assertOk()->assertHeader('Content-Type', 'image/jpeg')->assertContent($jpeg);
    }

    public function test_run_status_reports_queue_saving_completion_and_failure(): void
    {
        $this->freezeTime();
        Storage::fake('local');
        $job = $this->createRun(['created_at' => now()->subSeconds(10)]);
        $this->actingAs($job->monitoringSession->user);
        $statusUrl = route('processing-jobs.status', $job);

        $this->getJson($statusUrl)->assertOk()->assertJson([
            'stage' => 'queued',
            'elapsed_seconds' => 10,
            'percent' => null,
            'preview_url' => null,
        ])->assertJsonPath('species_counts', null);

        $job->update(['status' => 'processing', 'progress' => 75, 'started_at' => now()->subSeconds(3)]);
        $this->getJson($statusUrl)->assertJsonPath('stage', 'saving');

        $job->update(['status' => 'failed', 'error_message' => 'Video could not be read.', 'completed_at' => now()]);
        $this->getJson($statusUrl)->assertJson(['stage' => 'failed', 'error' => 'Video could not be read.', 'elapsed_seconds' => 3]);

        $job->update(['status' => 'completed', 'progress' => 100, 'completed_at' => now()]);
        $this->getJson($statusUrl)->assertJson(['stage' => 'completed', 'percent' => 100, 'error' => null]);
    }

    public function test_species_counts_distinguish_no_tracks_from_legacy_progress(): void
    {
        Storage::fake('local');
        $job = $this->createRun(['status' => 'processing']);
        $progressPath = 'processing/jobs/'.$job->id.'/progress.json';
        $this->actingAs($job->monitoringSession->user);
        $statusUrl = route('processing-jobs.status', $job);

        Storage::disk('local')->put($progressPath, '{"frames_processed":1,"frame_detections":0}');
        $this->getJson($statusUrl)->assertOk()->assertJsonPath('species_counts', null);

        Storage::disk('local')->put($progressPath, '{"frames_processed":2,"frame_detections":0,"species_counts":[]}');
        $this->getJson($statusUrl)->assertOk()->assertJsonPath('species_counts', []);
    }

    public function test_other_researchers_cannot_read_live_run_status_or_preview(): void
    {
        Storage::fake('local');
        $job = $this->createRun(['status' => 'processing']);
        Storage::disk('local')->put('processing/jobs/'.$job->id.'/preview.jpg', "\xFF\xD8\xFF\xD9");

        $this->actingAs(User::factory()->create());
        $this->get(route('processing-jobs.live', $job))->assertNotFound();
        $this->get($this->analysisUrl($job))->assertNotFound();
        $this->getJson(route('processing-jobs.status', $job))->assertNotFound();
        $this->get(route('processing-jobs.preview', $job))->assertNotFound();
    }

    public function test_guest_is_sent_to_sign_in_before_opening_the_live_page(): void
    {
        $job = $this->createRun(['status' => 'processing']);

        $this->get(route('processing-jobs.live', $job))->assertRedirectToRoute('login');
    }

    public function test_administrator_can_monitor_another_users_run_without_the_cancel_button(): void
    {
        $job = $this->createRun(['status' => 'processing']);
        $administrator = User::factory()->create(['role' => User::AdministratorRole]);

        $adminAnalysisUrl = $this->analysisUrl($job, 'admin.monitoring.show');
        $this->actingAs($administrator)->get(route('processing-jobs.live', $job))->assertRedirect($adminAnalysisUrl);
        $this->get($adminAnalysisUrl)
            ->assertOk()
            ->assertSee(route('admin.monitoring.show', $job->monitoringSession))
            ->assertDontSee('Cancel analysis');
    }

    public function test_the_same_analysis_tab_shows_playback_when_the_run_finishes(): void
    {
        Storage::fake('local');
        $job = $this->createRun(['status' => 'processing']);
        $session = $job->monitoringSession;
        $analysisUrl = $this->analysisUrl($job);
        $this->actingAs($session->user)->get($analysisUrl)
            ->assertOk()->assertSee('Live detection preview')->assertSee('data-processing-preview');

        $job->update([
            'status' => 'completed',
            'progress' => 100,
            'annotated_video_path' => 'processing/annotated-test.webm',
        ]);
        $videoUrl = route('processing-jobs.annotated-video', $job);

        $this->get(route('monitoring-sessions.show', $session))
            ->assertOk()
            ->assertSee('View results')
            ->assertSee('Processing history')
            ->assertSee($analysisUrl);
        $this->get($analysisUrl)
            ->assertOk()
            ->assertSee('src="'.$videoUrl.'"', false)
            ->assertSee('Survey analytics')
            ->assertDontSee('data-processing-preview')
            ->assertDontSee('Cancel analysis');
        $this->getJson(route('processing-jobs.status', $job))
            ->assertOk()
            ->assertJsonPath('annotated_video_url', $videoUrl);
    }

    public function test_only_the_survey_owner_can_cancel_its_analysis(): void
    {
        Storage::fake('local');
        $job = $this->createRun(['status' => 'processing']);

        $this->actingAs(User::factory()->create())
            ->post(route('processing-jobs.cancel', $job))
            ->assertNotFound();

        $this->assertDatabaseHas('processing_jobs', ['id' => $job->id, 'status' => 'processing']);
        Storage::disk('local')->assertMissing($job->cancellationPath());
    }

    public function test_owner_can_cancel_a_queued_job_and_keep_earlier_results(): void
    {
        Storage::fake('local');
        $job = $this->createRun(['status' => 'queued']);
        $session = $job->monitoringSession;
        $previousRun = ProcessingJob::factory()->for($session)->completed()->create();
        $sourcePath = $session->video->storage_path;
        Storage::disk('local')->put($sourcePath, 'source video');

        $this->actingAs($session->user)->post(route('processing-jobs.cancel', $job))
            ->assertRedirect($this->analysisUrl($job))
            ->assertSessionHas('status', 'Analysis cancelled.');

        $this->assertDatabaseHas('monitoring_sessions', ['id' => $session->id, 'status' => 'cancelled']);
        $this->assertDatabaseHas('processing_jobs', ['id' => $previousRun->id, 'status' => 'completed']);
        $this->assertDatabaseHas('videos', ['id' => $session->video_id, 'processing_status' => 'processed']);
        Storage::disk('local')->assertExists($sourcePath);
        $this->getJson(route('processing-jobs.status', $job))
            ->assertOk()
            ->assertJsonPath('stage', 'cancelled');
        $this->get($this->analysisUrl($job))->assertOk()->assertDontSee('Analyze video');
    }

    public function test_owner_returns_to_the_analysis_tab_after_requesting_cancellation(): void
    {
        Storage::fake('local');
        $job = $this->createRun(['status' => 'processing']);
        $analysisUrl = $this->analysisUrl($job);

        $this->actingAs($job->monitoringSession->user)->post(route('processing-jobs.cancel', $job))
            ->assertRedirect($analysisUrl);
        Storage::disk('local')->assertExists($job->cancellationPath());
        $this->get($analysisUrl)
            ->assertOk()
            ->assertSee('Analysis cancelled.')
            ->assertDontSee('Cancel analysis');
    }

    public function test_interrupted_analysis_can_be_cancelled_and_retried_before_the_queue_reservation_expires(): void
    {
        Storage::fake('local');
        config(['queue.default' => 'database']);
        $job = $this->createRun(['status' => 'processing', 'progress' => ProcessingJob::SavingProgress]);
        $session = $job->monitoringSession;
        $queue = Queue::connection('database');
        $queue->pushOn('video-processing', new ProcessMonitoringVideo($job->id));
        $this->assertSame(1, $queue->pop('video-processing')->attempts());
        Storage::disk('local')->put($session->video->storage_path, 'source video');
        Http::preventStrayRequests();
        Http::fake(['*127.0.0.1:8100/model/status' => Http::response(['load_status' => 'loaded'])]);

        $this->actingAs($session->user)
            ->post(route('processing-jobs.cancel', $job))
            ->assertSessionHas('status', 'Analysis cancelled.');
        $this->post(route('monitoring-sessions.processing-jobs.store', $session))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('processing_jobs', ['id' => $job->id, 'status' => 'cancelled']);
        $this->assertDatabaseHas('processing_jobs', ['monitoring_session_id' => $session->id, 'status' => 'queued']);
        Storage::disk('local')->assertExists($job->cancellationPath());
        $this->assertSame(1, $queue->pop('video-processing')->attempts());
    }

    public function test_species_counts_remain_visible_when_a_run_does_not_report_track_ids(): void
    {
        Storage::fake('local');
        $job = $this->createRun(['status' => 'processing']);
        $counts = [
            ['class_label' => 'Spiny Chromis', 'count' => 2],
            ['class_label' => 'Peacock Grouper', 'count' => 1],
        ];
        Storage::disk('local')->put('processing/jobs/'.$job->id.'/progress.json', json_encode([
            'frames_processed' => 20,
            'species_counts' => [
                $counts[0],
                [...$counts[1], 'track_ids' => ['invalid-id']],
            ],
        ], JSON_THROW_ON_ERROR));

        $this->actingAs($job->monitoringSession->user)
            ->getJson(route('processing-jobs.status', $job))
            ->assertOk()
            ->assertJsonPath('species_counts', $counts);
    }

    public function test_preview_is_unavailable_until_the_first_image_exists(): void
    {
        Storage::fake('local');
        $job = $this->createRun(['status' => 'processing']);

        $this->actingAs($job->monitoringSession->user)
            ->get(route('processing-jobs.preview', $job))
            ->assertNotFound();
    }

    private function analysisUrl(ProcessingJob $job, string $route = 'monitoring-sessions.show'): string
    {
        return route($route, ['monitoringSession' => $job->monitoring_session_id, 'tab' => 'analysis', 'run' => $job->id]);
    }

    /** @param array<string, mixed> $attributes */
    private function createRun(array $attributes): ProcessingJob
    {
        $user = User::factory()->create();
        $video = Video::factory()->for($user)->create();
        $session = MonitoringSession::factory()->for($user)->for($video)->create();

        return ProcessingJob::factory()->for($session)->create($attributes);
    }
}
