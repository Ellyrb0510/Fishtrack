<?php

namespace Tests\Feature;

use App\Models\AbundanceResult;
use App\Models\BiodiversityResult;
use App\Models\FishSpecies;
use App\Models\MonitoringSession;
use App\Models\ProcessingJob;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_authenticated_dashboard_shows_monitoring_summary_and_empty_states(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard')
            ->assertSee('Monitoring summary')
            ->assertSee('Species distribution')
            ->assertSee('Abundance by session')
            ->assertSee('No species results yet')
            ->assertSee('No monitoring sessions yet');
    }

    public function test_dashboard_counts_only_the_latest_completed_run_for_each_owned_survey(): void
    {
        $user = User::factory()->create();
        $video = Video::factory()->for($user)->create();
        $survey = MonitoringSession::factory()->for($user)->for($video)->create(['title' => 'North survey']);
        $species = FishSpecies::factory()->create(['name' => 'Spiny Chromis']);
        $olderRun = ProcessingJob::factory()->for($survey)->completed()->create();
        $latestRun = ProcessingJob::factory()->for($survey)->completed()->create();
        ProcessingJob::factory()->for($survey)->create();
        $otherRun = ProcessingJob::factory()->completed()->create();

        foreach ([$olderRun->id => 12, $latestRun->id => 4, $otherRun->id => 50] as $runId => $fishCount) {
            AbundanceResult::factory()->for($species)->create([
                'processing_job_id' => $runId,
                'estimated_unique_fish' => $fishCount,
            ]);
        }
        AbundanceResult::factory()->for($latestRun)->create([
            'fish_species_id' => null,
            'class_label' => 'Unclassified Fish',
            'is_unclassified' => true,
            'estimated_unique_fish' => 2,
        ]);
        AbundanceResult::factory()->for($latestRun)->create([
            'fish_species_id' => null,
            'class_label' => 'Unmapped model class',
            'is_unclassified' => false,
            'estimated_unique_fish' => 3,
        ]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('estimatedFishCount', 9)
            ->assertViewHas('identifiedSpeciesCount', 1)
            ->assertViewHas('unclassifiedFishCount', 5)
            ->assertSee('Spiny Chromis')
            ->assertSee('North survey');
    }

    public function test_overview_counts_each_uploaded_video_once_across_sessions(): void
    {
        $user = User::factory()->create();
        $video = Video::factory()->for($user)->create();
        $firstSession = MonitoringSession::factory()->for($user)->for($video)->create();
        $latestSession = MonitoringSession::factory()->for($user)->for($video)->create();
        $firstRun = ProcessingJob::factory()->for($firstSession)->completed()->create();
        $latestRun = ProcessingJob::factory()->for($latestSession)->completed()->create();
        $species = FishSpecies::factory()->create(['is_unclassified' => false]);
        AbundanceResult::factory()->for($firstRun)->for($species)->create(['estimated_unique_fish' => 3]);
        AbundanceResult::factory()->for($latestRun)->for($species)->create(['estimated_unique_fish' => 2]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('monitoringSessionCount', 2)
            ->assertViewHas('estimatedFishCount', 2)
            ->assertSee('Fish estimates count each uploaded video once')
            ->assertViewHas('abundanceBySession', fn ($sessions): bool => $sessions->pluck('id')->all() === [$latestSession->id]);
    }

    public function test_admin_overview_displays_completed_surveys_owned_by_researchers(): void
    {
        $admin = User::factory()->create(['role' => User::AdministratorRole]);
        $researcher = User::factory()->create();
        $video = Video::factory()->for($researcher)->create();
        $survey = MonitoringSession::factory()->for($researcher)->for($video)->create(['title' => 'South reef survey']);
        $run = ProcessingJob::factory()->for($survey)->completed()->create();
        foreach (['Peacock Grouper', 'Mottled Spinefoot'] as $label) {
            $species = FishSpecies::factory()->create(['name' => $label]);
            AbundanceResult::factory()->for($run)->for($species)->create([
                'class_label' => $label,
                'estimated_unique_fish' => 1,
                'is_unclassified' => false,
            ]);
        }
        BiodiversityResult::factory()->for($run)->create([
            'observed_species_richness' => 2,
            'classified_fish_count' => 2,
            'shannon_index' => 1.234,
            'species_evenness' => 1,
        ]);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('uploadedVideoCount', 1)
            ->assertViewHas('monitoringSessionCount', 1)
            ->assertViewHas('estimatedFishCount', 2)
            ->assertViewHas('abundanceBySession', fn ($surveys): bool => $surveys->first()['shannon'] === log(2))
            ->assertSee('All accounts')
            ->assertSee('Peacock Grouper')
            ->assertSee('Species totals and percentages')
            ->assertSee('South reef survey')
            ->assertSee(route('admin.monitoring.show', $survey))
            ->assertDontSee('Survey analytics')
            ->assertDontSee('No abundance results yet');

        $this->get(route('admin.monitoring.show', ['monitoringSession' => $survey, 'tab' => 'analysis']))
            ->assertOk()
            ->assertSeeInOrder([
                'id="survey-metric-abundance"',
                '2 classified · 0 unclassified',
                'Higher than a comparable survey',
                'id="survey-metric-richness"',
                '2 target fish species were observed in this recording.',
                'Fewer or more distinct target species were recorded.',
                'id="survey-metric-shannon"',
                'Theoretical maximum for this survey’s richness is 0.693.',
                'Equal estimated counts produced the maximum Shannon value',
                'Closer to 0 with several species',
                'id="survey-metric-evenness"',
                'The observed species had equal estimated counts',
                'Closer to 1',
                'id="survey-metric-relative-abundance"',
                'The observed species have equal relative abundance.',
                'Smaller or larger share',
            ], false)
            ->assertSee(route('admin.monitoring.show', $survey));
    }

    public function test_researcher_overview_explains_when_a_failed_run_has_no_graph_data(): void
    {
        $researcher = User::factory()->create();
        $video = Video::factory()->for($researcher)->create();
        $survey = MonitoringSession::factory()->for($researcher)->for($video)->create();
        ProcessingJob::factory()->for($survey)->create(['status' => 'failed']);

        $this->actingAs($researcher)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('The most recent model run failed.')
            ->assertSee(route('monitoring-sessions.show', $survey))
            ->assertViewHas('hasResults', false);
    }
}
