<?php

namespace Tests\Feature;

use App\Jobs\ProcessMonitoringVideo;
use App\Models\MonitoringSession;
use App\Models\ProcessingJob;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ProcessingJobControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_queues_a_real_model_run_when_the_checkpoint_is_loaded(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        DB::table('model_settings')->where('id', 1)->update(['confidence_threshold' => 0.4]);
        $video = Video::factory()->for($user)->create();
        $monitoringSession = MonitoringSession::factory()->for($user)->for($video)->create();
        Storage::disk('local')->put($video->storage_path, 'source video');

        Queue::fake([ProcessMonitoringVideo::class]);
        Http::preventStrayRequests();
        Http::fake([
            '*127.0.0.1:8100/model/status' => Http::response([
                'availability' => 'available',
                'load_status' => 'loaded',
                'confidence_threshold' => 0.9,
                'class_count' => 7,
                'class_names' => [],
                'error' => null,
            ]),
        ]);

        $response = $this->actingAs($user)->post(
            route('monitoring-sessions.processing-jobs.store', $monitoringSession),
            ['confidence_threshold' => '0.900'],
        );

        $processingJob = $monitoringSession->processingJobs()->sole();
        $analysisUrl = route('monitoring-sessions.show', ['monitoringSession' => $monitoringSession, 'tab' => 'analysis', 'run' => $processingJob->id]);
        $response->assertRedirect($analysisUrl);
        $this->get($analysisUrl)
            ->assertOk()
            ->assertSee('Live detection preview')
            ->assertSee(route('processing-jobs.status', $processingJob))
            ->assertSee('data-processing-preview')
            ->assertDontSee('Original survey video');
        $this->assertDatabaseHas('processing_jobs', [
            'monitoring_session_id' => $monitoringSession->id,
            'processing_mode' => 'model',
            'status' => 'queued',
            'confidence_threshold' => 0.4,
        ]);
        $this->assertDatabaseHas('videos', [
            'id' => $video->id,
            'processing_status' => 'queued',
        ]);

        Queue::assertPushed(ProcessMonitoringVideo::class, fn (ProcessMonitoringVideo $job): bool => $job->processingJobId === 1);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'http://127.0.0.1:8100/model/status');
    }

    public function test_admin_threshold_changes_apply_to_subsequently_queued_runs_across_accounts(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => User::AdministratorRole]);
        $firstOwner = User::factory()->create();
        $secondOwner = User::factory()->create();
        $firstVideo = Video::factory()->for($firstOwner)->create();
        $secondVideo = Video::factory()->for($secondOwner)->create();
        $firstSession = MonitoringSession::factory()->for($firstOwner)->for($firstVideo)->create();
        $secondSession = MonitoringSession::factory()->for($secondOwner)->for($secondVideo)->create();
        Storage::disk('local')->put($firstVideo->storage_path, 'first source video');
        Storage::disk('local')->put($secondVideo->storage_path, 'second source video');
        Queue::fake([ProcessMonitoringVideo::class]);
        Http::preventStrayRequests();
        Http::fake(['*127.0.0.1:8100/model/status' => Http::response(['load_status' => 'loaded'])]);

        $this->actingAs($firstOwner)->post(route('monitoring-sessions.processing-jobs.store', $firstSession))
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)->put(route('admin.model-settings.confidence-threshold.update'), [
            'confidence_threshold' => '0.425',
        ])->assertRedirect(route('settings.index'));
        $this->actingAs($secondOwner)->post(route('monitoring-sessions.processing-jobs.store', $secondSession))
            ->assertSessionHasNoErrors();

        $this->assertSame('0.250', $firstSession->processingJobs()->sole()->confidence_threshold);
        $this->assertSame('0.425', $secondSession->processingJobs()->sole()->confidence_threshold);
    }

    public function test_missing_shared_threshold_prevents_a_new_run(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $video = Video::factory()->for($owner)->create();
        $session = MonitoringSession::factory()->for($owner)->for($video)->create();
        Storage::disk('local')->put($video->storage_path, 'source video');
        DB::table('model_settings')->where('id', 1)->delete();
        Queue::fake([ProcessMonitoringVideo::class]);
        Http::preventStrayRequests();
        Http::fake(['*127.0.0.1:8100/model/status' => Http::response(['load_status' => 'loaded'])]);

        $this->actingAs($owner)->get(route('monitoring-sessions.show', $session))->assertOk()
            ->assertSee('The shared confidence threshold is unavailable.')
            ->assertSee('aria-describedby="analysis-confidence" disabled', false);
        $this->post(route('monitoring-sessions.processing-jobs.store', $session))
            ->assertSessionHasErrors(['processing' => 'The shared confidence threshold is unavailable. Contact an administrator before starting an analysis.']);

        $this->assertDatabaseCount('processing_jobs', 0);
        Queue::assertNothingPushed();
    }

    public function test_owner_is_told_to_load_the_model_before_queueing_a_run(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $video = Video::factory()->for($user)->create();
        $monitoringSession = MonitoringSession::factory()->for($user)->for($video)->create();
        Storage::disk('local')->put($video->storage_path, 'source video');

        Queue::fake([ProcessMonitoringVideo::class]);
        Http::preventStrayRequests();
        Http::fake([
            '*127.0.0.1:8100/model/status' => Http::response([
                'availability' => 'available',
                'load_status' => 'error',
                'error' => 'The model file could not be loaded as a supported YOLO checkpoint.',
            ]),
        ]);

        $response = $this->actingAs($user)->from(route('monitoring-sessions.show', $monitoringSession))
            ->post(route('monitoring-sessions.processing-jobs.store', $monitoringSession));

        $response->assertRedirect(route('monitoring-sessions.show', $monitoringSession))
            ->assertSessionHasErrors([
                'processing' => 'The model file could not be loaded as a supported YOLO checkpoint.',
            ]);
        $this->assertDatabaseCount('processing_jobs', 0);
        $this->assertDatabaseHas('videos', ['id' => $video->id, 'processing_status' => 'uploaded']);

        Queue::assertNothingPushed();
    }

    public function test_completed_analysis_blocks_a_repeat_submission_before_checking_the_model(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $video = Video::factory()->for($owner)->create(['processing_status' => 'processed']);
        $session = MonitoringSession::factory()->for($owner)->for($video)->create(['status' => 'failed']);
        $completedJob = ProcessingJob::factory()->for($session)->completed()->create();
        ProcessingJob::factory()->for($session)->create(['status' => 'failed']);
        Storage::disk('local')->put($video->storage_path, 'source video');
        Queue::fake([ProcessMonitoringVideo::class]);
        Http::preventStrayRequests();
        Http::fake(['*127.0.0.1:8100/model/status' => Http::response(['load_status' => 'loaded'])]);

        $this->actingAs($owner)->post(route('monitoring-sessions.processing-jobs.store', $session))
            ->assertRedirectToRoute('monitoring-sessions.show', ['monitoringSession' => $session, 'tab' => 'analysis'])
            ->assertSessionHas('status', 'This session already has analysis results.');
        $this->get(route('monitoring-sessions.show', $session))->assertOk()
            ->assertSee('View results')
            ->assertSee(route('monitoring-sessions.show', ['monitoringSession' => $session, 'tab' => 'analysis']))
            ->assertDontSee('Analyze video');
        $this->get(route('monitoring-sessions.show', ['monitoringSession' => $session, 'tab' => 'analysis']))
            ->assertOk()->assertViewHas('analysisJob', fn (ProcessingJob $job): bool => $job->is($completedJob));

        $this->assertDatabaseCount('processing_jobs', 2);
        $this->assertDatabaseHas('videos', ['id' => $video->id, 'processing_status' => 'processed']);
        Queue::assertNotPushed(ProcessMonitoringVideo::class);
        Http::assertNothingSent();
    }

    public function test_completion_during_the_model_check_blocks_a_duplicate_run(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $video = Video::factory()->for($owner)->create();
        $session = MonitoringSession::factory()->for($owner)->for($video)->create();
        $existingJob = ProcessingJob::factory()->for($session)->create(['status' => 'processing']);
        Storage::disk('local')->put($video->storage_path, 'source video');
        Queue::fake([ProcessMonitoringVideo::class]);
        Http::preventStrayRequests();
        Http::fake([
            '*127.0.0.1:8100/model/status' => function () use ($existingJob) {
                $existingJob->update(['status' => 'completed', 'progress' => 100, 'completed_at' => now()]);

                return Http::response(['load_status' => 'loaded']);
            },
        ]);

        $this->actingAs($owner)->post(route('monitoring-sessions.processing-jobs.store', $session))
            ->assertRedirectToRoute('monitoring-sessions.show', ['monitoringSession' => $session, 'tab' => 'analysis'])
            ->assertSessionHas('status', 'This session already has analysis results.');

        $this->assertDatabaseCount('processing_jobs', 1);
        Queue::assertNotPushed(ProcessMonitoringVideo::class);
    }

    #[TestWith(['failed'])]
    #[TestWith(['cancelled'])]
    public function test_owner_can_retry_a_session_after_an_unsuccessful_run(string $status): void
    {
        Storage::fake('local');
        DB::table('model_settings')->where('id', 1)->update(['confidence_threshold' => 0.375]);
        $owner = User::factory()->create();
        $video = Video::factory()->for($owner)->create();
        $session = MonitoringSession::factory()->for($owner)->for($video)->create(['status' => $status]);
        $previousJob = ProcessingJob::factory()->for($session)->create(['status' => $status, 'confidence_threshold' => 0.250]);
        Storage::disk('local')->put($video->storage_path, 'source video');
        Queue::fake([ProcessMonitoringVideo::class]);
        Http::preventStrayRequests();
        Http::fake(['*127.0.0.1:8100/model/status' => Http::response(['load_status' => 'loaded'])]);

        $this->actingAs($owner)->get(route('monitoring-sessions.show', $session))
            ->assertOk()->assertSee('Analyze video')->assertSee('YOLO confidence threshold: 0.375');
        $this->get(route('monitoring-sessions.show', ['monitoringSession' => $session, 'tab' => 'analysis']))
            ->assertOk()->assertSee('Retry analysis')->assertSee('YOLO confidence threshold: 0.375');
        $response = $this->post(route('monitoring-sessions.processing-jobs.store', $session));

        $queuedJob = $session->processingJobs()->where('status', 'queued')->sole();
        $response->assertRedirectToRoute('monitoring-sessions.show', ['monitoringSession' => $session, 'tab' => 'analysis', 'run' => $queuedJob->id])
            ->assertSessionHasNoErrors();

        $this->assertSame('0.375', $queuedJob->confidence_threshold);
        $this->assertSame('0.250', $previousJob->refresh()->confidence_threshold);
        Queue::assertPushed(ProcessMonitoringVideo::class);
    }

    public function test_user_cannot_start_a_run_for_another_users_session(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $video = Video::factory()->for($owner)->create();
        $monitoringSession = MonitoringSession::factory()->for($owner)->for($video)->create();

        Http::preventStrayRequests();

        $this->actingAs($otherUser)
            ->post(route('monitoring-sessions.processing-jobs.store', $monitoringSession))
            ->assertNotFound();

        $this->assertDatabaseCount('processing_jobs', 0);
    }

    public function test_browser_is_returned_to_the_session_after_too_many_analysis_requests(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $video = Video::factory()->for($user)->create();
        $monitoringSession = MonitoringSession::factory()->for($user)->for($video)->create();
        Queue::fake([ProcessMonitoringVideo::class]);
        $startUrl = route('monitoring-sessions.processing-jobs.store', $monitoringSession);
        $sessionUrl = route('monitoring-sessions.show', $monitoringSession);

        $this->actingAs($user)->post($startUrl)
            ->assertSessionHasErrors(['processing' => 'The source video is missing from private storage.']);
        $this->post($startUrl)
            ->assertSessionHasErrors(['processing' => 'The source video is missing from private storage.']);
        $throttledResponse = $this->post($startUrl);
        $throttledResponse->assertRedirect($sessionUrl)
            ->assertSessionHasErrors([
                'processing' => 'Too many requests to start video analysis. Wait a minute, then try again.',
            ]);

        $sessionCookie = $throttledResponse->getCookie(config('session.cookie'));
        $this->withCookie($sessionCookie->getName(), $sessionCookie->getValue())
            ->get($sessionUrl)
            ->assertOk()
            ->assertSee('Wait a minute, then try again.');
        $this->assertDatabaseCount('processing_jobs', 0);
        Queue::assertNotPushed(ProcessMonitoringVideo::class);
    }

    public function test_json_analysis_requests_return_429_with_retry_header_when_throttled(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $video = Video::factory()->for($user)->create();
        $monitoringSession = MonitoringSession::factory()->for($user)->for($video)->create();
        $startUrl = route('monitoring-sessions.processing-jobs.store', $monitoringSession);

        $this->actingAs($user)->postJson($startUrl);
        $this->postJson($startUrl);
        $this->postJson($startUrl)
            ->assertTooManyRequests()
            ->assertHeader('Retry-After')
            ->assertJsonPath('message', 'Too many requests to start video analysis. Wait a minute, then try again.');
    }

    public function test_guest_cannot_start_a_processing_run(): void
    {
        $this->post(route('monitoring-sessions.processing-jobs.store', 1))
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('processing_jobs', 0);
    }
}
