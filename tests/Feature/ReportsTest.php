<?php

namespace Tests\Feature;

use App\Models\BiodiversityResult;
use App\Models\FishSpecies;
use App\Models\MonitoringSession;
use App\Models\ProcessingJob;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_index_only_lists_sessions_owned_by_the_signed_in_user(): void
    {
        $user = User::factory()->create();
        $video = Video::factory()->for($user)->create();
        $monitoringSession = MonitoringSession::factory()->for($user)->for($video)->create([
            'title' => 'Owned Reef Survey',
        ]);
        $otherUser = User::factory()->create();
        $otherVideo = Video::factory()->for($otherUser)->create();
        MonitoringSession::factory()->for($otherUser)->for($otherVideo)->create([
            'title' => 'Private Other Survey',
        ]);

        ProcessingJob::factory()
            ->completed()
            ->for($monitoringSession, 'monitoringSession')
            ->create();

        $this->actingAs($user)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('>Reports</h1>', false)
            ->assertSee('Owned Reef Survey')
            ->assertSee('View report')
            ->assertDontSee('Private Other Survey');
    }

    public function test_report_displays_real_abundance_and_biodiversity_summaries(): void
    {
        $user = User::factory()->create();
        $video = Video::factory()->for($user)->create();
        $monitoringSession = MonitoringSession::factory()->for($user)->for($video)->create([
            'title' => 'Pujada Bay Transect',
        ]);
        $processingJob = ProcessingJob::factory()
            ->completed()
            ->for($monitoringSession, 'monitoringSession')
            ->create(['confidence_threshold' => 0.375]);
        $spinyChromis = FishSpecies::factory()->create([
            'name' => 'Spiny Chromis',
            'is_unclassified' => false,
        ]);
        $unclassifiedFish = FishSpecies::factory()->create([
            'name' => 'Unclassified Fish',
            'is_unclassified' => true,
        ]);

        $processingJob->abundanceResults()->create([
            'fish_species_id' => $spinyChromis->id,
            'class_label' => 'Spiny Chromis',
            'detection_count' => 24,
            'estimated_unique_fish' => 6,
            'is_unclassified' => false,
        ]);
        $processingJob->abundanceResults()->create([
            'fish_species_id' => $unclassifiedFish->id,
            'class_label' => 'Unclassified Fish',
            'detection_count' => 7,
            'estimated_unique_fish' => 2,
            'is_unclassified' => true,
        ]);
        BiodiversityResult::factory()->for($processingJob)->create([
            'observed_species_richness' => 1,
            'classified_fish_count' => 6,
            'shannon_index' => -4,
            'species_evenness' => null,
        ]);

        $this->actingAs($user)
            ->get(route('reports.show', $monitoringSession))
            ->assertOk()
            ->assertSee('>Reports</h1>', false)
            ->assertSee('Pujada Bay Transect')
            ->assertSee('Spiny Chromis')
            ->assertSee('Unclassified Fish')
            ->assertSee('75.0%')
            ->assertSee('25.0%')
            ->assertSee('Shannon diversity')
            ->assertSee('0.000')
            ->assertSee('Model confidence threshold')
            ->assertSee('0.375')
            ->assertDontSee('-4.000')
            ->assertSee('Unclassified fish are excluded from richness, Shannon diversity, and evenness');

        $this->assertStringNotContainsString('-4.000', $this->get(route('reports.csv', $monitoringSession))->assertOk()->streamedContent());
    }

    public function test_users_cannot_view_another_users_report(): void
    {
        $owner = User::factory()->create();
        $video = Video::factory()->for($owner)->create();
        $monitoringSession = MonitoringSession::factory()->for($owner)->for($video)->create();
        $otherUser = User::factory()->create();

        $this->actingAs($otherUser)
            ->get(route('reports.show', $monitoringSession))
            ->assertNotFound();

        $this->get(route('reports.csv', $monitoringSession))->assertNotFound();
    }

    public function test_csv_exports_matching_summary_columns_and_treats_survey_text_as_text(): void
    {
        $user = User::factory()->create();
        $video = Video::factory()->for($user)->create();
        $survey = MonitoringSession::factory()->for($user)->for($video)->create([
            'title' => 'Export survey',
            'study_site' => '=1+1',
        ]);
        $fingerprint = hash('sha256', 'exported survey model');
        $run = ProcessingJob::factory()->for($survey)->completed()->create(['model_sha256' => $fingerprint, 'frames_processed' => 24]);
        $run->abundanceResults()->create([
            'class_label' => 'Unclassified Fish',
            'is_unclassified' => true,
            'detection_count' => 9,
            'estimated_unique_fish' => 2,
        ]);
        BiodiversityResult::factory()->for($run)->create([
            'observed_species_richness' => 0,
            'classified_fish_count' => 0,
        ]);

        $this->actingAs($user)->get(route('reports.show', $survey))->assertOk()
            ->assertSee($fingerprint)->assertSee('24 frames decoded. The source frame total is unknown.');
        $response = $this->get(route('reports.csv', $survey));

        $response->assertOk()->assertDownload('export-survey_fishtrack_report.csv');
        $stream = fopen('php://memory', 'r+');
        fwrite($stream, substr($response->streamedContent(), 3));
        rewind($stream);
        $header = fgetcsv($stream, escape: '');
        $summary = array_combine($header, fgetcsv($stream, escape: ''));
        $species = array_combine($header, fgetcsv($stream, escape: ''));
        fclose($stream);

        $this->assertSame("'=1+1", $summary['study_site']);
        $this->assertSame('2', $summary['estimated_unique_fish']);
        $this->assertSame('0', $summary['observed_species_richness']);
        $this->assertSame('', $summary['shannon_index']);
        $this->assertSame('100', $species['relative_abundance_percent']);
        $this->assertSame($fingerprint, $summary['model_sha256']);
        $this->assertSame($fingerprint, $species['model_sha256']);
        $this->assertSame('24', $summary['frames_processed']);
        $this->assertSame('', $summary['source_frame_count']);
    }

    public function test_report_detail_explains_when_no_model_run_has_completed(): void
    {
        $user = User::factory()->create();
        $video = Video::factory()->for($user)->create();
        $monitoringSession = MonitoringSession::factory()->for($user)->for($video)->create();

        $this->actingAs($user)
            ->get(route('reports.show', $monitoringSession))
            ->assertOk()
            ->assertSee('This report is not ready yet')
            ->assertSee('A report appears after a real model-processing run completes.');
    }
}
