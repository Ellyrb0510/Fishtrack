<?php

namespace Tests\Feature;

use App\Models\MonitoringSession;
use App\Models\ProcessingJob;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdminDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_administrators_can_open_data_management(): void
    {
        $researcher = User::factory()->create();
        $video = Video::factory()->for($researcher)->create();

        $this->get(route('admin.data.index'))->assertRedirectToRoute('login');
        $this->get(route('admin.data.show', $video))->assertRedirectToRoute('login');
        $this->get(route('admin.data.download', $video))->assertRedirectToRoute('login');
        $this->actingAs($researcher)->get(route('admin.data.index'))->assertForbidden();
        $this->get(route('admin.data.show', $video))->assertForbidden();
        $this->get(route('admin.data.download', $video))->assertForbidden();
    }

    #[TestWith(['north-reef'])]
    #[TestWith(['Ari dela Rosa'])]
    public function test_admin_can_search_the_inventory_by_filename_or_owner(string $search): void
    {
        $administrator = User::factory()->create(['role' => User::AdministratorRole]);
        $owner = User::factory()->create(['name' => 'Ari dela Rosa']);
        $video = Video::factory()->for($owner)->create(['original_filename' => 'north-reef.mp4']);
        Video::factory()->create(['original_filename' => 'south-transect.mp4']);

        $this->actingAs($administrator)->get(route('admin.data.index', ['q' => $search]))
            ->assertOk()
            ->assertSee('north-reef.mp4')
            ->assertSee('href="'.route('admin.data.show', $video).'"', false)
            ->assertDontSee('south-transect.mp4');
    }

    public function test_inventory_reports_all_account_totals_and_identifies_retained_survey_data(): void
    {
        $administrator = User::factory()->create(['role' => User::AdministratorRole]);
        $owner = User::factory()->create();
        $activeVideo = Video::factory()->for($owner)->create(['original_filename' => 'linked-reef.mp4', 'file_size' => 1024]);
        $archivedVideo = Video::factory()->for($owner)->create(['original_filename' => 'archived-reef.mp4', 'file_size' => 2048]);
        Video::factory()->create(['original_filename' => 'unlinked-reef.mp4', 'file_size' => 4096]);
        $activeSurvey = MonitoringSession::factory()->for($owner)->for($activeVideo)->create();
        $archivedSurvey = MonitoringSession::factory()->for($owner)->for($archivedVideo)->create();
        ProcessingJob::factory()->for($activeSurvey)->completed()->create();
        ProcessingJob::factory()->for($archivedSurvey)->completed()->create();
        $archivedSurvey->delete();

        $this->actingAs($administrator)->get(route('admin.data.index', ['linkage' => 'linked']))
            ->assertOk()
            ->assertViewHasAll(['uploadCount' => 3, 'originalBytes' => 7168, 'reportCount' => 2])
            ->assertSee('linked-reef.mp4')
            ->assertViewHas('videos', fn ($videos): bool => $videos->getCollection()
                ->firstWhere('id', $archivedVideo->id)?->report_count === 1)
            ->assertSee('1 survey · 1 report')
            ->assertSee('archived-reef.mp4')
            ->assertSee('Archived survey data retained')
            ->assertDontSee('unlinked-reef.mp4');
        $this->get(route('admin.data.index', ['linkage' => 'unlinked']))->assertOk()
            ->assertSee('unlinked-reef.mp4')
            ->assertDontSee('archived-reef.mp4');
    }

    public function test_admin_can_open_an_upload_and_its_linked_reports(): void
    {
        Storage::fake('local');
        $administrator = User::factory()->create(['role' => User::AdministratorRole]);
        $owner = User::factory()->create();
        $video = Video::factory()->for($owner)->create(['original_filename' => 'bobon-reef.mp4']);
        $unrelatedVideo = Video::factory()->for($owner)->create();
        $completed = MonitoringSession::factory()->for($owner)->for($video)->create(['title' => 'Completed Bobon transect']);
        $draft = MonitoringSession::factory()->for($owner)->for($video)->create(['title' => 'Draft Bobon transect']);
        MonitoringSession::factory()->for($owner)->for($unrelatedVideo)->create(['title' => 'Unrelated survey']);
        ProcessingJob::factory()->for($completed)->completed()->create();
        Storage::disk('local')->put($video->storage_path, 'test video');

        $this->actingAs($administrator)->get(route('admin.data.show', $video))
            ->assertOk()
            ->assertSee('bobon-reef.mp4')
            ->assertSee('Download original')
            ->assertSee('href="'.route('admin.data.download', $video).'"', false)
            ->assertSee('src="'.route('videos.preview', $video).'"', false)
            ->assertSee('Completed Bobon transect')
            ->assertSee('Draft Bobon transect')
            ->assertSee('href="'.route('admin.monitoring.report', $completed).'"', false)
            ->assertDontSee('href="'.route('admin.monitoring.report', $draft).'"', false)
            ->assertDontSee('Unrelated survey')
            ->assertDontSee($video->storage_path);
    }

    public function test_missing_original_keeps_the_linked_survey_available(): void
    {
        Storage::fake('local');
        $administrator = User::factory()->create(['role' => User::AdministratorRole]);
        $owner = User::factory()->create();
        $video = Video::factory()->for($owner)->create();
        $survey = MonitoringSession::factory()->for($owner)->for($video)->create();

        $this->actingAs($administrator)->get(route('admin.data.show', $video))
            ->assertOk()
            ->assertSee('The original file is unavailable in storage.')
            ->assertSee('href="'.route('admin.monitoring.show', $survey).'"', false)
            ->assertDontSee('Download original');
    }

    public function test_admin_can_open_retained_archived_surveys_reports_and_downloads(): void
    {
        Storage::fake('local');
        $administrator = User::factory()->create(['role' => User::AdministratorRole]);
        $researcher = User::factory()->create();
        $owner = User::factory()->create();
        $video = Video::factory()->for($owner)->create(['original_filename' => 'archived-reef.mp4']);
        $archived = MonitoringSession::factory()->for($owner)->for($video)->create([
            'title' => 'Archived reef transect',
            'status' => 'completed',
        ]);
        $run = ProcessingJob::factory()->for($archived)->completed()->create([
            'annotated_video_path' => 'processing/jobs/archived/annotated.webm',
        ]);
        Storage::disk('local')->put($run->annotated_video_path, 'annotated video');
        $archived->delete();

        $this->actingAs($administrator)->get(route('admin.data.show', $video))
            ->assertOk()
            ->assertSee('Archived reef transect')
            ->assertSee('Archived')
            ->assertSee('href="'.route('admin.monitoring.archived.show', $archived).'"', false)
            ->assertSee('href="'.route('admin.monitoring.archived.report', $archived).'"', false);

        $this->get(route('admin.monitoring.archived.show', $archived))
            ->assertOk()
            ->assertSee('Archived reef transect')
            ->assertSee('Archived')
            ->assertDontSee('Edit survey details')
            ->assertDontSee('Analyze video');
        $this->get(route('admin.monitoring.archived.report', $archived))
            ->assertOk()
            ->assertSee('Archived reef transect')
            ->assertSee('href="'.route('admin.monitoring.archived.csv', ['archivedMonitoringSession' => $archived]).'"', false);
        $this->get(route('admin.monitoring.archived.csv', ['archivedMonitoringSession' => $archived]))
            ->assertDownload('archived-reef-transect_fishtrack_report.csv');
        $this->get(route('processing-jobs.annotated-video', $run))
            ->assertOk()
            ->assertHeader('Content-Type', 'video/webm');

        $this->actingAs($researcher)->get(route('admin.monitoring.archived.show', $archived))->assertForbidden();
        $this->get(route('admin.monitoring.archived.report', $archived))->assertForbidden();
        $this->get(route('admin.monitoring.archived.csv', ['archivedMonitoringSession' => $archived]))->assertForbidden();
    }

    public function test_admin_can_download_the_private_original_file(): void
    {
        Storage::fake('local');
        $administrator = User::factory()->create(['role' => User::AdministratorRole]);
        $video = Video::factory()->for($administrator)->create(['original_filename' => 'private-reef.mp4']);
        Storage::disk('local')->put($video->storage_path, 'original video contents');

        $response = $this->actingAs($administrator)->get(route('admin.data.download', $video))
            ->assertOk()
            ->assertDownload('private-reef.mp4')
            ->assertHeader('Content-Type', 'video/mp4')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $cacheControl = $response->headers->get('Cache-Control');
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl);
    }
}
