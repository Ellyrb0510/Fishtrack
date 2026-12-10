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
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InterpretBiodiversityTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_zero_detected_fish_shows_no_target_species_and_no_diversity_indices(): void
    {
        $user = User::factory()->create();
        $job = $this->surveyRun($user, ['Spiny Chromis' => 0]);

        $response = $this->actingAs($user)->get($this->analysisUrl($job));

        $response->assertOk()->assertSee('No target fish species were detected in this monitoring session.')
            ->assertSee('This result does not establish the absence of fish from the monitoring site.')
            ->assertDontSee('Theoretical maximum for this survey’s richness');
        $report = $response->viewData('scientificInterpretation');
        $this->assertSame(0, $report['classified']);
        $this->assertSame(0, $report['richness']);
        $this->assertNull($report['shannon']);
        $this->assertNull($report['evenness']);
    }

    public function test_one_species_shows_zero_shannon_and_excludes_unclassified_tracks(): void
    {
        $user = User::factory()->create();
        $job = $this->surveyRun($user, ['Spiny Chromis' => 4]);
        AbundanceResult::factory()->for($job)->create([
            'class_label' => 'Unclassified Fish',
            'fish_species_id' => null,
            'is_unclassified' => true,
            'estimated_unique_fish' => 3,
        ]);
        AbundanceResult::factory()->for($job)->create([
            'class_label' => 'Unmapped model label',
            'fish_species_id' => null,
            'estimated_unique_fish' => 2,
        ]);

        $response = $this->actingAs($user)->get($this->analysisUrl($job));

        $response->assertOk()->assertSee('Only one target fish species was observed.')
            ->assertSee('Theoretical maximum for this survey’s richness is 0.000.')
            ->assertSee('Pielou’s Evenness is not applicable.')
            ->assertSee('The species shares and diversity metrics cover only the classified portion');
        $report = $response->viewData('scientificInterpretation');
        $this->assertSame(1, $report['richness']);
        $this->assertSame(4, $report['classified']);
        $this->assertSame(5, $report['unclassified']);
        $this->assertSame(0.0, $report['shannon']);
        $this->assertNull($report['evenness']);
        $this->assertSame([['name' => 'Spiny Chromis', 'count' => 4, 'share' => 100.0]], $report['species']);
    }

    /**
     * @return array<string, array{array<string, int>, float, float, string}>
     */
    public static function observedSpeciesCounts(): array
    {
        return [
            'two equal species' => [['Peacock Grouper' => 1, 'Striped Eel Catfish' => 1], 0.6931471805599453, 1.0, 'The observed species have equal relative abundance.'],
            'two unequal species' => [['Peacock Grouper' => 3, 'Striped Eel Catfish' => 1], 0.5623351446188083, 0.8112781244591328, 'Peacock Grouper contributed the largest share (75.00%)'],
            'three species with a tie' => [['Peacock Grouper' => 3, 'Striped Eel Catfish' => 3, 'Spiny Chromis' => 1], 1.0042424730540764, 0.9141008920185653, 'Peacock Grouper and Striped Eel Catfish shared the largest contribution'],
        ];
    }

    /** @param array<string, int> $counts */
    #[DataProvider('observedSpeciesCounts')]
    public function test_analysis_interprets_valid_track_counts(array $counts, float $shannon, float $evenness, string $composition): void
    {
        $user = User::factory()->create();
        $job = $this->surveyRun($user, $counts);

        $response = $this->actingAs($user)->get($this->analysisUrl($job));

        $response->assertOk()->assertSee('Scientific Basis')->assertSee($composition);
        $report = $response->viewData('scientificInterpretation');
        $this->assertSame(count($counts), $report['richness']);
        $this->assertSame(array_sum($counts), $report['classified']);
        $this->assertEqualsWithDelta($shannon, $report['shannon'], 1e-12);
        $this->assertEqualsWithDelta($evenness, $report['evenness'], 1e-12);
        $this->assertTrue($report['recalculated']);
    }

    public function test_analysis_reports_incomplete_run_without_claiming_that_no_fish_were_detected(): void
    {
        $user = User::factory()->create();
        $job = $this->surveyRun($user, []);
        BiodiversityResult::factory()->for($job)->create();

        $this->actingAs($user)->get($this->analysisUrl($job))
            ->assertOk()
            ->assertViewHas('scientificInterpretation', null)
            ->assertSee('This completed run has missing or inconsistent species counts.')
            ->assertDontSee('No target fish species were detected');
    }

    public function test_analysis_abstains_when_a_saved_count_conflicts_with_the_track_estimates(): void
    {
        $user = User::factory()->create();
        $job = $this->surveyRun($user, ['Peacock Grouper' => 2]);
        BiodiversityResult::factory()->for($job)->create([
            'classified_fish_count' => 3,
            'observed_species_richness' => 2,
        ]);

        $this->actingAs($user)->get($this->analysisUrl($job))
            ->assertOk()
            ->assertViewHas('scientificInterpretation', null)
            ->assertSee('Survey metrics are unavailable for this run.');
    }

    public function test_analysis_recalculates_missing_or_invalid_indices_from_valid_tracked_counts(): void
    {
        $user = User::factory()->create();
        $job = $this->surveyRun($user, ['Peacock Grouper' => 1, 'Striped Eel Catfish' => 1]);
        BiodiversityResult::factory()->for($job)->create([
            'observed_species_richness' => 2,
            'classified_fish_count' => 2,
            'shannon_index' => -4,
            'species_evenness' => null,
        ]);

        $response = $this->actingAs($user)->get($this->analysisUrl($job));

        $response->assertOk()->assertSee('the stored biodiversity summary was missing or inconsistent');
        $report = $response->viewData('scientificInterpretation');
        $this->assertEqualsWithDelta(0.6931471805599453, $report['shannon'], 1e-12);
        $this->assertSame(1.0, $report['evenness']);
        $this->assertDatabaseHas('biodiversity_results', ['processing_job_id' => $job->id, 'shannon_index' => -4]);
    }

    public function test_comparison_uses_nearest_eligible_reference_and_describes_changes_in_saved_estimates(): void
    {
        $disk = Storage::fake('local');
        $user = User::factory()->create();
        $sampling = ['sampling_protocol' => 'bobon-transect-v1', 'sampling_effort_seconds' => 300];
        $reference = $this->surveyRun($user, ['Peacock Grouper' => 4, 'Striped Eel Catfish' => 1],
            $sampling + ['survey_date' => '2026-01-01', 'title' => 'Reference survey with matching metadata']);
        $disk->put($reference->countingMethodPath(), $reference->counting_method_version);
        $reference->update(['counting_method_version' => null]);
        $differentSettings = $this->surveyRun($user, ['Peacock Grouper' => 1],
            $sampling + ['survey_date' => '2026-02-01']);
        ProcessingJob::factory()->for($differentSettings->monitoringSession)->completed()->create([
            'confidence_threshold' => 0.35,
            'model_sha256' => $reference->model_sha256,
        ]);
        $this->surveyRun($user, ['Peacock Grouper' => 10],
            ['sampling_effort_seconds' => 600, 'survey_date' => '2026-03-01'] + $sampling);
        $this->surveyRun($user, ['Peacock Grouper' => 1],
            ['sampling_protocol' => 'different-protocol', 'survey_date' => '2026-04-01'] + $sampling);
        $this->surveyRun($user, ['Peacock Grouper' => 1],
            $sampling + ['study_site' => 'Other study site', 'survey_date' => '2026-05-01']);
        $this->surveyRun($user, [], $sampling + ['survey_date' => '2026-06-01']);
        $differentModel = $this->surveyRun($user, ['Peacock Grouper' => 15], $sampling + ['survey_date' => '2026-06-15']);
        $differentModel->update(['model_sha256' => hash('sha256', 'new checkpoint')]);
        $unknownModel = $this->surveyRun($user, ['Peacock Grouper' => 7], $sampling + ['survey_date' => '2026-06-20']);
        $unknownModel->update(['model_sha256' => null]);
        $differentCountingRules = $this->surveyRun($user, ['Peacock Grouper' => 12], $sampling + ['survey_date' => '2026-06-25']);
        $differentCountingRules->update(['counting_method_version' => 'bytetrack-observations-v1']);
        $job = $this->surveyRun($user, ['Peacock Grouper' => 1, 'Striped Eel Catfish' => 1],
            $sampling + ['survey_date' => '2026-07-01']);
        AbundanceResult::factory()->for($job)->create([
            'class_label' => 'Unclassified Fish',
            'fish_species_id' => null,
            'is_unclassified' => true,
            'estimated_unique_fish' => 2,
        ]);

        $response = $this->actingAs($user)->get($this->analysisUrl($job));

        $response->assertOk()->assertSee('Reference survey with matching metadata')
            ->assertSeeInOrder(['Lower by 1', 'Unchanged', 'Higher by 0.193', 'Higher by 0.278']);
        $this->assertSame($reference->monitoring_session_id, $response->viewData('scientificInterpretation')['comparison']['survey']->id);

        $job->update(['model_sha256' => null]);
        $legacy = $this->get($this->analysisUrl($job))->assertOk()->viewData('scientificInterpretation');
        $this->assertSame(2, $legacy['classified']);
        $this->assertNull($legacy['comparison']);
    }

    public function test_analysis_does_not_compare_sessions_without_a_recorded_protocol_and_effort(): void
    {
        $user = User::factory()->create();
        $this->surveyRun($user, ['Peacock Grouper' => 1], ['survey_date' => '2026-01-01']);
        $job = $this->surveyRun($user, ['Peacock Grouper' => 2], ['survey_date' => '2026-02-01']);

        $response = $this->actingAs($user)->get($this->analysisUrl($job));

        $response->assertOk()->assertSee('A comparison is available when there is an earlier completed survey');
        $this->assertNull($response->viewData('scientificInterpretation')['comparison']);
    }

    public function test_analysis_preserves_unclassified_counts_when_no_target_species_was_detected(): void
    {
        $user = User::factory()->create();
        $job = $this->surveyRun($user, []);
        AbundanceResult::factory()->for($job)->create([
            'class_label' => 'Unclassified Fish',
            'fish_species_id' => null,
            'is_unclassified' => true,
            'estimated_unique_fish' => 7,
        ]);

        $response = $this->actingAs($user)->get($this->analysisUrl($job));

        $response->assertOk()->assertSee('No target fish species were detected');
        $report = $response->viewData('scientificInterpretation');
        $this->assertSame(7, $report['unclassified']);
        $this->assertSame(0, $report['classified']);
        $this->assertNull($report['shannon']);
    }

    public function test_an_older_completed_survey_can_be_opened_from_its_session_details(): void
    {
        $user = User::factory()->create();
        $oldest = $this->surveyRun($user, ['Peacock Grouper' => 2], ['survey_date' => '2026-01-01']);
        for ($day = 10; $day < 20; $day++) {
            $this->surveyRun($user, ['Peacock Grouper' => 3], ['survey_date' => "2026-02-{$day}"]);
        }
        $analysisUrl = $this->analysisUrl($oldest);
        $dashboardUrl = route('dashboard', ['interpretation_session' => $oldest->monitoring_session_id]);

        $this->actingAs($user)->get(route('monitoring-sessions.show', $oldest->monitoringSession))
            ->assertOk()->assertSee($analysisUrl);
        $this->get($dashboardUrl)->assertRedirect($analysisUrl);
        $response = $this->get($analysisUrl);

        $response->assertOk();
        $this->assertSame(2, $response->viewData('scientificInterpretation')['classified']);
    }

    public function test_legacy_overview_links_only_redirect_to_authorized_model_results(): void
    {
        $user = User::factory()->create();
        $real = $this->surveyRun($user, ['Peacock Grouper' => 2]);
        $mock = $this->surveyRun($user, ['Mock Species' => 99]);
        $mock->update(['processing_mode' => 'mock']);
        $other = $this->surveyRun(User::factory()->create(), ['Private Species' => 99]);

        $this->actingAs($user)->get(route('dashboard', ['interpretation_session' => $real->monitoring_session_id]))
            ->assertRedirect($this->analysisUrl($real));
        foreach ([$mock, $other] as $selected) {
            $this->get(route('dashboard', ['interpretation_session' => $selected->monitoring_session_id]))
                ->assertOk()->assertDontSee('Survey analytics')->assertDontSee('Mock Species')->assertDontSee('Private Species');
        }
    }

    public function test_analysis_uses_the_selected_historical_run_and_scopes_it_to_the_session(): void
    {
        $user = User::factory()->create();
        $earlierRun = $this->surveyRun($user, ['Peacock Grouper' => 2]);
        $latestRun = ProcessingJob::factory()->for($earlierRun->monitoringSession)->completed()->create();
        $species = FishSpecies::query()->where('name', 'Peacock Grouper')->firstOrFail();
        AbundanceResult::factory()->for($latestRun)->for($species)->create(['estimated_unique_fish' => 8]);
        $otherRun = $this->surveyRun($user, ['Spiny Chromis' => 9]);
        $earlierRunUrl = $this->analysisUrl($earlierRun).'&run='.$earlierRun->id;

        $this->actingAs($user)->get(route('monitoring-sessions.show', $earlierRun->monitoringSession))
            ->assertOk()->assertSee('Processing history')->assertSee($earlierRunUrl);
        $this->get($this->analysisUrl($earlierRun))
            ->assertOk()->assertDontSee('Processing history')
            ->assertViewHas('scientificInterpretation', fn (array $report): bool => $report['classified'] === 8);
        $this->get($earlierRunUrl)
            ->assertOk()->assertViewHas('scientificInterpretation', fn (array $report): bool => $report['classified'] === 2);
        $this->get($this->analysisUrl($earlierRun).'&run='.$otherRun->id)->assertNotFound();
    }

    private function analysisUrl(ProcessingJob $job): string
    {
        return route('monitoring-sessions.show', ['monitoringSession' => $job->monitoring_session_id, 'tab' => 'analysis']);
    }

    /**
     * @param  array<string, int>  $counts
     * @param  array<string, mixed>  $surveyAttributes
     */
    private function surveyRun(User $user, array $counts, array $surveyAttributes = []): ProcessingJob
    {
        $video = Video::factory()->for($user)->create();
        $survey = MonitoringSession::factory()->for($user)->for($video)->create($surveyAttributes);
        $job = ProcessingJob::factory()->for($survey)->completed()->create([
            'confidence_threshold' => 0.25,
            'model_sha256' => hash('sha256', 'survey checkpoint'),
            'counting_method_version' => 'bytetrack-observations-v2',
        ]);

        foreach ($counts as $name => $count) {
            $species = FishSpecies::query()->firstWhere('name', $name) ?? FishSpecies::factory()->create(['name' => $name]);
            AbundanceResult::factory()->for($job)->for($species)->create([
                'class_label' => $name,
                'detection_count' => 24,
                'estimated_unique_fish' => $count,
            ]);
        }

        return $job;
    }
}
