<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\MonitoringSession;
use App\Models\ProcessingJob;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VideoUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_upload_a_video_to_private_storage(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(route('videos.store'), [
            'video' => UploadedFile::fake()->create('reef-survey.mp4', 24, 'video/mp4'),
        ]);

        $response->assertCreated()
            ->assertJsonPath('video.original_filename', 'reef-survey.mp4')
            ->assertJsonPath('video.processing_status', 'uploaded')
            ->assertJsonMissingPath('video.storage_path');

        $video = Video::query()->firstOrFail();

        $this->assertSame($user->id, $video->user_id);
        $this->assertSame('reef-survey.mp4', $video->original_filename);
        $this->assertDatabaseHas('activities', [
            'event' => Activity::VideoUploaded,
            'actor_id' => $user->id,
            'subject_id' => $video->id,
        ]);
        Storage::disk('local')->assertExists($video->storage_path);
    }

    public function test_non_video_file_is_rejected_without_saving_a_record(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(route('videos.store'), [
            'video' => UploadedFile::fake()->create('field-notes.txt', 10, 'text/plain'),
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors('video');
        $this->assertDatabaseCount('videos', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('videos'));
    }

    public function test_video_library_only_shows_the_signed_in_users_uploads(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $ownVideo = Video::factory()->for($user)->create(['original_filename' => 'my-survey.mp4']);
        Video::factory()->for($otherUser)->create(['original_filename' => 'private-survey.mp4']);

        $response = $this->actingAs($user)->get(route('videos.index'));

        $response->assertOk()
            ->assertSee('my-survey.mp4')
            ->assertDontSee('private-survey.mp4')
            ->assertDontSee('Original footage hidden')
            ->assertDontSee('data-video-player', false)
            ->assertDontSee(route('videos.preview', $ownVideo), false)
            ->assertSee('href="'.route('monitoring-sessions.index', ['video_id' => $ownVideo->id]).'#create-session"', false);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('uploadedVideoCount', 1);
    }

    public function test_video_library_can_search_the_signed_in_users_uploads_by_filename(): void
    {
        $user = User::factory()->create();
        Video::factory()->for($user)->create(['original_filename' => 'north-reef.mp4']);
        Video::factory()->for($user)->create(['original_filename' => 'south-transect.mp4']);

        $this->actingAs($user)->get(route('videos.index', ['search' => 'north']))
            ->assertOk()
            ->assertSee('north-reef.mp4')
            ->assertDontSee('south-transect.mp4')
            ->assertSee('name="search"', false)
            ->assertViewHas('search', 'north');
    }

    public function test_video_library_links_to_the_newest_current_session(): void
    {
        $user = User::factory()->create();
        $video = Video::factory()->for($user)->create();
        $olderSession = MonitoringSession::factory()->for($user)->for($video)->create();
        $currentSession = MonitoringSession::factory()->for($user)->for($video)->create();
        $archivedSession = MonitoringSession::factory()->for($user)->for($video)->create();
        $archivedSession->delete();

        $this->actingAs($user)->get(route('videos.index'))
            ->assertOk()
            ->assertSee('Open session')
            ->assertSee('href="'.route('monitoring-sessions.show', $currentSession).'"', false)
            ->assertDontSee('href="'.route('monitoring-sessions.show', $olderSession).'"', false)
            ->assertDontSee('href="'.route('monitoring-sessions.show', $archivedSession).'"', false);
    }

    public function test_video_library_offers_a_new_session_for_an_upload_with_archived_analysis(): void
    {
        $user = User::factory()->create();
        $video = Video::factory()->for($user)->create();
        $archivedSession = MonitoringSession::factory()->for($user)->for($video)->create(['status' => 'completed']);
        ProcessingJob::factory()->for($archivedSession)->completed()->create();
        $archivedSession->delete();

        $this->actingAs($user)->get(route('videos.index'))
            ->assertOk()
            ->assertSee('Archived survey data retained')
            ->assertSee('href="'.route('monitoring-sessions.index', ['video_id' => $video->id]).'#create-session"', false)
            ->assertDontSee('href="'.route('monitoring-sessions.show', $archivedSession).'"', false)
            ->assertDontSee('action="'.route('videos.destroy', $video).'"', false);
    }

    public function test_user_cannot_preview_another_users_video(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $video = Video::factory()->for($otherUser)->create();

        $this->actingAs($user)
            ->get(route('videos.preview', $video))
            ->assertNotFound();
        $this->postJson(route('videos.prepare-preview', $video))->assertNotFound();
    }

    public function test_owner_can_preview_a_video_from_private_storage(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $video = Video::factory()->for($user)->create();
        Storage::disk('local')->put($video->storage_path, 'private video contents');

        $response = $this->actingAs($user)->get(route('videos.preview', $video));

        $response->assertOk()
            ->assertHeader('Content-Type', 'video/mp4')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $cacheControl = $response->headers->get('Cache-Control');

        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringNotContainsString('public', $cacheControl);
    }

    public function test_owner_can_request_and_play_a_browser_compatible_copy_of_an_avi(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $video = Video::factory()->for($owner)->create([
            'original_filename' => 'survey.avi',
            'mime_type' => 'video/x-msvideo',
            'storage_path' => 'videos/'.$owner->id.'/survey.avi',
        ]);
        Storage::disk('local')->put($video->storage_path, 'original video');
        Http::preventStrayRequests();
        Http::fake(['*127.0.0.1:8100/video-preview' => Http::response(['status' => 'preparing'])]);

        $this->actingAs($owner)->postJson(route('videos.prepare-preview', $video))
            ->assertAccepted()->assertJsonPath('status', 'preparing');

        Storage::disk('local')->put($video->storage_path.'.browser.webm', 'preview video');
        $previewUrl = route('videos.preview', ['video' => $video, 'variant' => 'browser']);
        $this->postJson(route('videos.prepare-preview', $video))->assertOk()->assertJsonPath('url', $previewUrl);
        $this->get($previewUrl)->assertOk()->assertHeader('Content-Type', 'video/webm');
        $this->get(route('videos.preview', $video))->assertOk()->assertHeader('Content-Type', 'video/x-msvideo');
        Http::assertSentCount(1);
    }

    public function test_guests_are_redirected_to_login_before_viewing_video_library(): void
    {
        $this->get(route('videos.index'))->assertRedirect(route('login'));
    }

    public function test_the_owner_can_delete_an_unused_upload_and_its_preview_files(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $video = Video::factory()->for($owner)->create(['original_filename' => 'wrong-survey.mp4']);
        $paths = [$video->storage_path, $video->storage_path.'.browser.webm', $video->storage_path.'.converting.webm'];
        foreach ($paths as $path) {
            Storage::disk('local')->put($path, 'video contents');
        }

        $this->actingAs($owner)->get(route('videos.index'))
            ->assertOk()->assertSee('action="'.route('videos.destroy', $video).'"', false);
        $this->delete(route('videos.destroy', $video))
            ->assertRedirectToRoute('videos.index')->assertSessionHas('status', 'Video deleted.');

        $this->assertModelMissing($video);
        Storage::disk('local')->assertMissing([...$paths, $video->storage_path.'.deleting']);
        $this->get(route('videos.preview', $video))->assertNotFound();
    }

    public function test_an_upload_can_be_deleted_after_its_only_linked_draft_is_removed(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $video = Video::factory()->for($owner)->create();
        $draft = MonitoringSession::factory()->for($owner)->for($video)->create();
        Storage::disk('local')->put($video->storage_path, 'original video');

        $this->actingAs($owner)->delete(route('videos.destroy', $video))->assertSessionHasErrors('video');
        $this->assertModelExists($draft);
        Storage::disk('local')->assertExists($video->storage_path);

        $this->delete(route('monitoring-sessions.destroy', $draft))->assertRedirectToRoute('monitoring-sessions.index');
        $this->delete(route('videos.destroy', $video))->assertSessionHas('status', 'Video deleted.');

        $this->assertModelMissing($video);
        Storage::disk('local')->assertMissing($video->storage_path);
    }

    public function test_video_deletion_removes_processing_files_for_archived_failed_sessions(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $video = Video::factory()->for($owner)->create();
        $session = MonitoringSession::factory()->for($owner)->for($video)->create(['status' => 'failed']);
        $job = ProcessingJob::factory()->for($session, 'monitoringSession')->create(['status' => 'failed']);
        $session->delete();
        $directory = 'processing/jobs/'.$job->id;
        $files = [
            $directory.'/preview.jpg',
            $directory.'/progress.json',
            $directory.'/stop.requested',
            $directory.'/annotated.webm',
        ];
        foreach ($files as $file) {
            Storage::disk('local')->put($file, 'processing artifact');
        }

        $this->actingAs($owner)
            ->delete(route('videos.destroy', $video))
            ->assertRedirectToRoute('videos.index')
            ->assertSessionHas('status', 'Video deleted.');

        Storage::disk('local')->assertMissing($files);
        $this->assertDatabaseMissing('processing_jobs', ['id' => $job->id]);
    }

    public function test_a_video_with_a_saved_analysis_cannot_be_deleted(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $video = Video::factory()->for($owner)->create();
        $session = MonitoringSession::factory()->for($owner)->for($video)->create(['status' => 'completed']);
        $run = ProcessingJob::factory()->for($session)->completed()->create();
        Storage::disk('local')->put($video->storage_path, 'original video');

        $this->actingAs($owner)->get(route('videos.index'))
            ->assertOk()->assertSee('Linked to a survey')->assertDontSee('action="'.route('videos.destroy', $video).'"', false);
        $this->delete(route('videos.destroy', $video))
            ->assertRedirectToRoute('videos.index')->assertSessionHasErrors('video');

        $this->assertModelExists($video);
        $this->assertModelExists($run);
        Storage::disk('local')->assertExists($video->storage_path);
    }

    public function test_an_upload_with_an_archived_report_keeps_its_original_and_analysis(): void
    {
        $disk = Storage::fake('local');
        $owner = User::factory()->create();
        $video = Video::factory()->for($owner)->create();
        $survey = MonitoringSession::factory()->for($owner)->for($video)->create();
        $run = ProcessingJob::factory()->for($survey)->completed()->create();
        $survey->delete();
        $disk->put($video->storage_path, 'original footage');

        $this->actingAs($owner)->delete(route('videos.destroy', $video))
            ->assertRedirectToRoute('videos.index')->assertSessionHasErrors('video');

        $this->assertModelExists($video);
        $this->assertSoftDeleted($survey);
        $this->assertModelExists($run);
        $this->assertSame('original footage', $disk->get($video->storage_path));
    }

    public function test_an_administrator_cannot_delete_another_users_upload(): void
    {
        $owner = User::factory()->create();
        $administrator = User::factory()->create(['role' => User::AdministratorRole]);
        $video = Video::factory()->for($owner)->create();

        $this->actingAs($administrator)->delete(route('videos.destroy', $video))->assertNotFound();

        $this->assertModelExists($video);
    }

    public function test_the_original_is_restored_if_the_video_record_cannot_be_deleted(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $video = Video::factory()->for($owner)->create();
        Storage::disk('local')->put($video->storage_path, 'original video');
        Video::deleting(static fn (): bool => false);

        $this->actingAs($owner)->delete(route('videos.destroy', $video))
            ->assertRedirectToRoute('videos.index')->assertSessionHasErrors('video');

        $this->assertModelExists($video);
        $this->assertSame('original video', Storage::disk('local')->get($video->storage_path));
        Storage::disk('local')->assertMissing($video->storage_path.'.deleting');
    }
}
