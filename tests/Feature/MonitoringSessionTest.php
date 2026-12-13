<?php

namespace Tests\Feature;

use App\Models\MonitoringSession;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonitoringSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_session_form_preselects_a_video_from_the_users_library(): void
    {
        $user = User::factory()->create();
        $video = Video::factory()->for($user)->create();

        $this->actingAs($user)->get(route('monitoring-sessions.index', ['video_id' => $video->id]))
            ->assertOk()
            ->assertSee('id="create-session"', false)
            ->assertSee('<option value="'.$video->id.'" selected>', false);
    }

    public function test_previous_form_input_takes_precedence_over_video_preselection(): void
    {
        $user = User::factory()->create();
        $requestedVideo = Video::factory()->for($user)->create();
        $submittedVideo = Video::factory()->for($user)->create();

        $this->actingAs($user)->withSession(['_old_input' => ['video_id' => (string) $submittedVideo->id]])
            ->get(route('monitoring-sessions.index', ['video_id' => $requestedVideo->id]))
            ->assertOk()
            ->assertSee('<option value="'.$submittedVideo->id.'" selected>', false)
            ->assertDontSee('<option value="'.$requestedVideo->id.'" selected>', false);
    }

    public function test_create_session_form_ignores_a_video_from_another_account(): void
    {
        $user = User::factory()->create();
        $ownVideo = Video::factory()->for($user)->create();
        $privateVideo = Video::factory()->create(['original_filename' => 'private-survey.mp4']);

        $this->actingAs($user)->get(route('monitoring-sessions.index', ['video_id' => $privateVideo->id]))
            ->assertOk()
            ->assertDontSee($privateVideo->original_filename)
            ->assertDontSee('<option value="'.$ownVideo->id.'" selected>', false);
    }

    public function test_create_session_form_ignores_a_malformed_video_id(): void
    {
        $user = User::factory()->create();
        $video = Video::factory()->for($user)->create();

        $this->actingAs($user)->get(route('monitoring-sessions.index', ['video_id' => $video->id.'-invalid']))
            ->assertOk()
            ->assertDontSee('<option value="'.$video->id.'" selected>', false);
    }

    public function test_user_can_create_a_draft_session_for_their_uploaded_video(): void
    {
        $user = User::factory()->create();
        $video = Video::factory()->for($user)->create();

        $response = $this->actingAs($user)->post(route('monitoring-sessions.store'), [
            'video_id' => $video->id,
            'title' => 'North reef transect',
            'study_site' => 'Pujada Bay, Barangay Bobon',
            'survey_date' => '2026-01-15',
            'notes' => 'Survey began near the eastern marker.',
            'sampling_protocol' => 'bobon-transect-v1',
            'sampling_effort_seconds' => 360,
        ]);

        $session = $user->monitoringSessions()->sole();
        $draftUrl = route('monitoring-sessions.show', $session);
        $response->assertRedirect($draftUrl)
            ->assertSessionHas('status', 'Draft session created.');
        $this->get(route('monitoring-sessions.index'))->assertOk()
            ->assertSee('North reef transect')
            ->assertSee('href="'.$draftUrl.'"', false);
        $this->get($draftUrl)->assertOk()
            ->assertSee('Original survey video')
            ->assertSee('Survey began near the eastern marker.')
            ->assertSee('Analyze video');

        $this->assertDatabaseHas('monitoring_sessions', [
            'user_id' => $user->id,
            'video_id' => $video->id,
            'title' => 'North reef transect',
            'status' => 'draft',
            'sampling_protocol' => 'bobon-transect-v1',
            'sampling_effort_seconds' => 360,
        ]);
    }

    public function test_sampling_records_require_a_protocol_and_positive_whole_seconds(): void
    {
        $user = User::factory()->create();
        $video = Video::factory()->for($user)->create();

        $this->actingAs($user)->postJson(route('monitoring-sessions.store'), [
            'video_id' => $video->id,
            'title' => 'North reef transect',
            'study_site' => 'Pujada Bay, Barangay Bobon',
            'sampling_effort_seconds' => -12,
        ])->assertUnprocessable()->assertJsonValidationErrors(['sampling_protocol', 'sampling_effort_seconds']);

        $this->assertDatabaseCount('monitoring_sessions', 0);
    }

    public function test_user_cannot_create_a_session_for_another_users_video(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $video = Video::factory()->for($otherUser)->create();

        $response = $this->actingAs($user)->postJson(route('monitoring-sessions.store'), [
            'video_id' => $video->id,
            'title' => 'Private video session',
            'study_site' => 'Pujada Bay',
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors('video_id');
        $this->assertDatabaseCount('monitoring_sessions', 0);
    }

    public function test_session_list_and_dashboard_only_count_the_signed_in_users_sessions(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $video = Video::factory()->for($user)->create();
        $otherVideo = Video::factory()->for($otherUser)->create();

        MonitoringSession::factory()->for($user)->for($video)->create(['title' => 'My Bobon survey']);
        MonitoringSession::factory()->for($otherUser)->for($otherVideo)->create(['title' => 'Private survey']);

        $this->actingAs($user)
            ->get(route('monitoring-sessions.index'))
            ->assertOk()
            ->assertSee('My Bobon survey')
            ->assertDontSee('Private survey');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('monitoringSessionCount', 1)
            ->assertViewHas('recentSessions', fn ($sessions): bool => $sessions->count() === 1);
    }

    public function test_user_can_search_their_monitoring_sessions_by_title_site_or_video(): void
    {
        $user = User::factory()->create();
        $matchingVideo = Video::factory()->for($user)->create(['original_filename' => 'north-reef.mp4']);
        $otherVideo = Video::factory()->for($user)->create(['original_filename' => 'south-reef.mp4']);
        MonitoringSession::factory()->for($user)->for($matchingVideo)->create(['title' => 'Transect review']);
        MonitoringSession::factory()->for($user)->for($otherVideo)->create(['title' => 'Transect review']);

        $this->actingAs($user)->get(route('monitoring-sessions.index', ['q' => 'north']))
            ->assertOk()
            ->assertSee('north-reef.mp4')
            ->assertSee('href="'.route('videos.preview', $matchingVideo).'"', false)
            ->assertDontSee('href="'.route('videos.preview', $otherVideo).'"', false)
            ->assertSee('name="q"', false)
            ->assertViewHas('search', 'north');
    }

    public function test_user_can_filter_their_monitoring_sessions_by_status(): void
    {
        $user = User::factory()->create();
        $video = Video::factory()->for($user)->create();
        MonitoringSession::factory()->for($user)->for($video)->create(['title' => 'Processing survey', 'status' => 'processing']);
        MonitoringSession::factory()->for($user)->for($video)->create(['title' => 'Draft survey', 'status' => 'draft']);

        $this->actingAs($user)->get(route('monitoring-sessions.index', ['status' => 'processing']))
            ->assertOk()
            ->assertSee('Processing survey')
            ->assertDontSee('Draft survey')
            ->assertSee('<option value="processing" selected>', false)
            ->assertViewHas('status', 'processing');
    }

    public function test_owner_can_update_and_remove_a_draft_session(): void
    {
        $user = User::factory()->create();
        $video = Video::factory()->for($user)->create();
        $monitoringSession = MonitoringSession::factory()->for($user)->for($video)->create();

        $this->actingAs($user)
            ->patch(route('monitoring-sessions.update', $monitoringSession), [
                'title' => 'Updated survey name',
                'study_site' => 'South transect',
                'survey_date' => '2026-02-10',
                'notes' => 'Updated field notes.',
                'sampling_protocol' => 'south-transect-v2',
                'sampling_effort_seconds' => 180,
            ])
            ->assertRedirect(route('monitoring-sessions.index'));

        $this->assertDatabaseHas('monitoring_sessions', [
            'id' => $monitoringSession->id,
            'title' => 'Updated survey name',
            'study_site' => 'South transect',
            'status' => 'draft',
            'sampling_protocol' => 'south-transect-v2',
            'sampling_effort_seconds' => 180,
        ]);

        $this->delete(route('monitoring-sessions.destroy', $monitoringSession))
            ->assertRedirect(route('monitoring-sessions.index'));

        $this->assertSoftDeleted('monitoring_sessions', ['id' => $monitoringSession->id]);
    }

    public function test_user_cannot_edit_or_remove_another_users_session(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $video = Video::factory()->for($owner)->create();
        $monitoringSession = MonitoringSession::factory()->for($owner)->for($video)->create();

        $this->actingAs($otherUser)
            ->patch(route('monitoring-sessions.update', $monitoringSession), [
                'title' => 'Unauthorized edit',
                'study_site' => 'Unknown site',
            ])
            ->assertNotFound();

        $this->delete(route('monitoring-sessions.destroy', $monitoringSession))->assertNotFound();
        $this->assertDatabaseHas('monitoring_sessions', ['id' => $monitoringSession->id, 'deleted_at' => null]);
    }

    public function test_non_draft_sessions_cannot_be_edited_or_removed(): void
    {
        $user = User::factory()->create();
        $video = Video::factory()->for($user)->create();
        $monitoringSession = MonitoringSession::factory()->for($user)->for($video)->create(['status' => 'processing']);

        $this->actingAs($user)
            ->patch(route('monitoring-sessions.update', $monitoringSession), [
                'title' => 'Should not change',
                'study_site' => 'Pujada Bay',
            ])
            ->assertForbidden();

        $this->delete(route('monitoring-sessions.destroy', $monitoringSession))->assertForbidden();
        $this->assertDatabaseHas('monitoring_sessions', ['id' => $monitoringSession->id, 'deleted_at' => null]);
    }

    public function test_guests_are_redirected_to_login_before_managing_sessions(): void
    {
        $this->get(route('monitoring-sessions.index'))->assertRedirect(route('login'));
    }
}
