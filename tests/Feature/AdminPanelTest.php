<?php

namespace Tests\Feature;

use App\Models\MonitoringSession;
use App\Models\ProcessingJob;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_artisan_can_grant_access_to_an_existing_active_account(): void
    {
        $monitor = User::factory()->create(['email' => 'lead@example.test']);
        $inactive = User::factory()->create(['is_active' => false]);

        $this->artisan('fishtrack:grant-admin', ['email' => 'LEAD@example.test'])->assertSuccessful();
        $this->artisan('fishtrack:grant-admin', ['email' => $inactive->email])->assertFailed();

        $this->assertTrue($monitor->fresh()->isAdministrator());
        $this->assertSame(User::ResearcherRole, $inactive->fresh()->role);
    }

    public function test_guest_is_redirected_and_researcher_cannot_open_or_change_admin_resources(): void
    {
        $monitor = User::factory()->create();

        $this->get(route('admin.dashboard'))->assertRedirectToRoute('login');
        $this->get(route('admin.users.index'))->assertRedirectToRoute('login');
        $this->actingAs($monitor)->get(route('dashboard'))->assertOk()
            ->assertSee('<span>Settings</span>', false)
            ->assertSee('href="'.route('dashboard').'" aria-label="FishTrack home"', false)
            ->assertDontSee('Administration');
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->get(route('admin.monitoring.index'))->assertForbidden();
        $this->post(route('admin.users.store'), ['role' => User::AdministratorRole])->assertForbidden();
        $this->patch(route('admin.users.update', $monitor), ['role' => User::AdministratorRole])->assertForbidden();
        $this->assertDatabaseCount('users', 1);
        $this->assertSame(User::ResearcherRole, $monitor->fresh()->role);
    }

    public function test_administrator_navigation_has_direct_links_to_the_admin_tools(): void
    {
        $administrator = User::factory()->create(['role' => User::AdministratorRole]);

        $this->actingAs($administrator)->get(route('admin.users.index'))
            ->assertOk()
            ->assertDontSee('<span>Settings</span>', false)
            ->assertDontSee('aria-label="Primary navigation"', false)
            ->assertDontSee('>Workspace</p>', false)
            ->assertSee('href="'.route('admin.dashboard').'" aria-label="FishTrack home"', false)
            ->assertSeeInOrder([
                'aria-label="Administration"',
                'href="'.route('admin.dashboard').'"',
                'href="'.route('admin.users.index').'"',
                'aria-current="page"',
                'href="'.route('admin.monitoring.index').'"',
                'href="'.route('admin.data.index').'"',
                'href="'.route('settings.index').'#model-settings"',
            ], false)
            ->assertSeeInOrder(['Account settings</a>', 'Signed in as', 'Account settings</a>', 'Sign out'], false);
    }

    public function test_admin_overview_counts_active_surveys_across_accounts_and_completed_model_runs_once(): void
    {
        $administrator = User::factory()->create(['role' => User::AdministratorRole]);
        $firstOwner = User::factory()->create();
        $secondOwner = User::factory()->create();
        $firstVideo = Video::factory()->for($firstOwner)->create(['file_size' => 1048576]);
        $secondVideo = Video::factory()->for($secondOwner)->create(['file_size' => 524288]);
        $firstSurvey = MonitoringSession::factory()->for($firstOwner)->for($firstVideo)->create();
        $secondSurvey = MonitoringSession::factory()->for($secondOwner)->for($secondVideo)->create();
        $mockSurvey = MonitoringSession::factory()->for($secondOwner)->for($secondVideo)->create();
        $archivedSurvey = MonitoringSession::factory()->for($firstOwner)->for($firstVideo)->create();
        ProcessingJob::factory()->for($firstSurvey)->completed()->count(2)->create();
        ProcessingJob::factory()->for($secondSurvey)->completed()->create();
        ProcessingJob::factory()->for($mockSurvey)->completed()->create(['processing_mode' => 'mock']);
        ProcessingJob::factory()->for($archivedSurvey)->completed()->create();
        $archivedSurvey->delete();

        $this->actingAs($administrator)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewIs('admin.dashboard')
            ->assertViewHasAll(['totalUsers' => 3, 'monitoringSessionCount' => 3, 'completedAnalysisCount' => 2, 'originalBytes' => 1572864])
            ->assertSee('Completed analyses')
            ->assertSeeInOrder(['Total data size', '1.5 MB', 'Original video uploads']);
    }

    public function test_administrator_can_create_find_and_update_an_account(): void
    {
        $administrator = User::factory()->create(['role' => User::AdministratorRole]);
        $this->actingAs($administrator)->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('Researcher')
            ->assertDontSee('Monitoring User')
            ->assertDontSee('Account status')
            ->assertSee('New accounts start inactive.');

        $this->post(route('admin.users.store'), [
            'name' => 'Transect Monitor',
            'email' => 'Transect@example.test',
            'password' => 'survey-passphrase',
            'password_confirmation' => 'survey-passphrase',
            'role' => User::ResearcherRole,
            'is_active' => '1',
        ])->assertRedirectToRoute('admin.users.index');

        $monitor = User::query()->where('email', 'transect@example.test')->firstOrFail();
        $originalPassword = $monitor->password;
        $this->assertFalse($monitor->is_active);
        $this->assertDatabaseHas('users', ['id' => $monitor->id, 'is_active' => false]);
        $this->assertTrue(Hash::check('survey-passphrase', $originalPassword));

        $this->get(route('admin.users.index', ['q' => 'Transect', 'role' => User::ResearcherRole]))
            ->assertOk()->assertSee('Transect Monitor')->assertDontSee(route('admin.users.edit', $administrator));

        $this->get(route('admin.users.edit', $monitor))->assertOk()
            ->assertSee('Transect Monitor')
            ->assertSee('Account status');
        $this->patch(route('admin.users.update', $monitor), [
            'name' => 'Lead Monitor',
            'email' => $monitor->email,
            'role' => User::AdministratorRole,
            'is_active' => '1',
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirectToRoute('admin.users.index');

        $this->assertDatabaseHas('users', ['id' => $monitor->id, 'name' => 'Lead Monitor', 'role' => User::AdministratorRole]);
        $this->assertSame($originalPassword, $monitor->fresh()->password);
    }

    public function test_administrator_can_use_hash_shaped_text_as_a_literal_password(): void
    {
        $administrator = User::factory()->create(['role' => User::AdministratorRole]);
        $monitor = User::factory()->create();
        $password = Hash::make('example passphrase for this test');

        $this->actingAs($administrator)->patch(route('admin.users.update', $monitor), [
            'name' => $monitor->name,
            'email' => $monitor->email,
            'role' => User::ResearcherRole,
            'is_active' => '1',
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertRedirectToRoute('admin.users.index');

        $this->assertTrue(Hash::check($password, $monitor->fresh()->password));
    }

    public function test_administrator_cannot_disable_or_demote_their_own_account(): void
    {
        $administrator = User::factory()->create(['role' => User::AdministratorRole]);
        $payload = ['name' => $administrator->name, 'email' => $administrator->email];

        $this->actingAs($administrator)->patch(route('admin.users.update', $administrator), [
            ...$payload, 'role' => User::ResearcherRole, 'is_active' => '1',
        ])->assertSessionHasErrors('role');

        $this->patch(route('admin.users.update', $administrator), [
            ...$payload, 'role' => User::AdministratorRole, 'is_active' => '0',
        ])->assertSessionHasErrors('role');

        $this->assertTrue($administrator->fresh()->isAdministrator());
    }

    public function test_inactive_account_cannot_sign_in_or_continue_an_authenticated_session(): void
    {
        $administrator = User::factory()->create(['role' => User::AdministratorRole]);
        $monitor = User::factory()->create(['password' => 'survey-passphrase', 'remember_token' => 'previous-token']);

        $this->actingAs($administrator)->patch(route('admin.users.update', $monitor), [
            'name' => $monitor->name,
            'email' => $monitor->email,
            'role' => User::ResearcherRole,
            'is_active' => '0',
        ])->assertRedirectToRoute('admin.users.index');

        $monitor->refresh();
        $this->assertFalse($monitor->is_active);
        $this->assertNotSame('previous-token', $monitor->remember_token);

        $this->actingAs($monitor)->get(route('dashboard'))->assertRedirectToRoute('login');
        $this->assertGuest();
        $this->post(route('login.store'), ['email' => $monitor->email, 'password' => 'survey-passphrase'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_administrator_can_review_and_update_surveys_with_reports_across_accounts(): void
    {
        Storage::fake('local');
        $administrator = User::factory()->create(['role' => User::AdministratorRole]);
        $monitor = User::factory()->create();
        $video = Video::factory()->for($monitor)->create();
        Storage::disk('local')->put($video->storage_path, 'input video');
        $survey = MonitoringSession::factory()->for($monitor)->for($video)->create([
            'title' => 'North transect survey',
            'status' => 'completed',
        ]);
        $run = ProcessingJob::factory()->for($survey)->completed()->create([
            'annotated_video_path' => 'processing/jobs/1/annotated.webm',
        ]);
        Storage::disk('local')->put($run->annotated_video_path, 'annotated video');
        MonitoringSession::factory()->for($monitor)->for($video)->create(['title' => 'Draft transect survey']);

        $this->actingAs($administrator)->get(route('admin.monitoring.index', ['q' => 'transect', 'reports' => 1]))
            ->assertOk()->assertSee('North transect survey')->assertDontSee('Draft transect survey');
        $this->get(route('admin.monitoring.show', $survey))
            ->assertOk()->assertSee('View results')->assertSee('Edit survey details')->assertDontSee('Analyze video');
        $this->get(route('videos.preview', $video))->assertOk();
        $this->get(route('processing-jobs.annotated-video', $run))->assertOk()->assertHeader('Content-Type', 'video/webm');
        $this->get(route('admin.monitoring.report', $survey))->assertOk()
            ->assertSee('>Administration</h1>', false)
            ->assertSee('Download CSV');
        $this->get(route('reports.csv', $survey))->assertDownload('north-transect-survey_fishtrack_report.csv');

        $this->patch(route('admin.monitoring.update', $survey), ['title' => 'North site corrected', 'study_site' => 'Pujada Bay', 'notes' => 'Private field notes for this survey'])
            ->assertRedirectToRoute('admin.monitoring.show', $survey);
        $this->assertDatabaseHas('monitoring_sessions', [
            'id' => $survey->id,
            'title' => 'North site corrected',
            'study_site' => 'Pujada Bay',
            'notes' => 'Private field notes for this survey',
            'status' => 'completed',
        ]);
        $this->assertModelExists($run);
        $this->post(route('monitoring-sessions.processing-jobs.store', $survey))->assertNotFound();
    }

    public function test_activity_log_is_no_longer_available_to_administrators(): void
    {
        $administrator = User::factory()->create(['role' => User::AdministratorRole]);

        $this->actingAs($administrator)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Activity logs');
        $this->get('/admin/activity')->assertNotFound();
    }

    public function test_administrator_cannot_edit_survey_details_during_an_active_analysis(): void
    {
        Storage::fake('local');
        $administrator = User::factory()->create(['role' => User::AdministratorRole]);
        $owner = User::factory()->create();
        $video = Video::factory()->for($owner)->create();
        Storage::disk('local')->put($video->storage_path, 'input video');
        $survey = MonitoringSession::factory()->for($owner)->for($video)->create(['title' => 'Active transect']);
        ProcessingJob::factory()->for($survey)->create(['status' => 'processing']);

        $this->actingAs($administrator)->get(route('admin.monitoring.show', $survey))
            ->assertOk()
            ->assertDontSee('Edit survey details');

        $this->patch(route('admin.monitoring.update', $survey), [
            'title' => 'Changed during processing',
            'study_site' => 'Pujada Bay',
        ])->assertSessionHasErrors('status');

        $this->assertDatabaseHas('monitoring_sessions', ['id' => $survey->id, 'title' => 'Active transect']);
    }

    public function test_notification_links_use_admin_routes_for_administrators(): void
    {
        $administrator = User::factory()->create(['role' => User::AdministratorRole]);

        $this->actingAs($administrator)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(
                'data-session-url="'.route('admin.monitoring.show', ['monitoringSession' => 'SESSION_ID', 'tab' => 'analysis']).'"',
                false,
            );
    }
}
