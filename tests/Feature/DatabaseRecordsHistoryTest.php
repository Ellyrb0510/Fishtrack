<?php

namespace Tests\Feature;

use App\Models\AbundanceResult;
use App\Models\BiodiversityResult;
use App\Models\FishDetection;
use App\Models\FishSpecies;
use App\Models\FishTrack;
use App\Models\MonitoringSession;
use App\Models\ProcessingJob;
use App\Models\User;
use App\Models\Video;
use Database\Seeders\FishSpeciesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DatabaseRecordsHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_session_history_shows_source_video_and_empty_results_before_processing(): void
    {
        $user = User::factory()->create();
        $video = Video::factory()->for($user)->create(['original_filename' => 'reef-session.mp4']);
        $monitoringSession = MonitoringSession::factory()->for($user)->for($video)->create();

        $this->actingAs($user)
            ->get(route('monitoring-sessions.show', $monitoringSession))
            ->assertOk()
            ->assertSee('Original survey video')
            ->assertSee('reef-session.mp4')
            ->assertSeeInOrder(['reef-session.mp4</p>', 'Analyze video', 'id="survey-details-title"'], false)
            ->assertDontSee('No analysis yet')
            ->assertDontSee('Shannon index');
        $this->get(route('monitoring-sessions.show', ['monitoringSession' => $monitoringSession, 'tab' => 'analysis']))
            ->assertOk()->assertSee('No analysis yet')->assertDontSee('Analyze video')->assertDontSee('Original survey video');
    }

    public function test_species_catalog_seeder_is_repeatable_and_leaves_model_labels_unmapped(): void
    {
        $this->seed(FishSpeciesSeeder::class);
        $this->seed(FishSpeciesSeeder::class);

        $this->assertDatabaseCount('fish_species', 11);
        $this->assertDatabaseHas('fish_species', [
            'name' => 'Blue-barred Parrotfish',
            'slug' => 'blue-barred-parrotfish',
            'model_class_name' => 'Blue-barred parrotfish',
            'is_unclassified' => false,
        ]);
        $this->assertDatabaseHas('fish_species', [
            'name' => 'Spiny Chromis',
            'slug' => 'spiny-chromis',
            'model_class_name' => 'Spiny Chromis',
            'is_unclassified' => false,
        ]);
        $this->assertDatabaseHas('fish_species', [
            'name' => 'Unclassified Fish',
            'model_class_name' => 'Unclassified Fish',
            'is_unclassified' => true,
        ]);
    }

    public function test_completed_model_run_history_shows_detections_tracks_and_distinct_results(): void
    {
        $user = User::factory()->create();
        $video = Video::factory()->for($user)->create();
        $monitoringSession = MonitoringSession::factory()->for($user)->for($video)->create();
        $species = FishSpecies::factory()->create([
            'name' => 'Spiny Chromis',
            'slug' => 'spiny-chromis',
        ]);
        $processingJob = ProcessingJob::factory()
            ->for($monitoringSession, 'monitoringSession')
            ->completed()
            ->create(['processing_mode' => 'model']);
        $fishTrack = FishTrack::factory()
            ->for($processingJob, 'processingJob')
            ->for($species, 'fishSpecies')
            ->create([
                'external_track_id' => 'track-17',
                'class_label' => 'Spiny Chromis',
                'detection_count' => 6,
            ]);

        FishDetection::factory()
            ->for($processingJob, 'processingJob')
            ->for($fishTrack, 'fishTrack')
            ->for($species, 'fishSpecies')
            ->create(['class_label' => 'Spiny Chromis']);

        AbundanceResult::factory()
            ->for($processingJob, 'processingJob')
            ->for($species, 'fishSpecies')
            ->create([
                'class_label' => 'Spiny Chromis',
                'detection_count' => 6,
                'estimated_unique_fish' => 1,
            ]);

        BiodiversityResult::factory()
            ->for($processingJob, 'processingJob')
            ->create([
                'observed_species_richness' => 1,
                'classified_fish_count' => 1,
                'shannon_index' => 0,
                'species_evenness' => null,
                'excludes_unclassified' => true,
            ]);

        $this->actingAs($user)
            ->get(route('monitoring-sessions.show', ['monitoringSession' => $monitoringSession, 'tab' => 'analysis']))
            ->assertOk()
            ->assertSee('Survey analytics')
            ->assertSee('Detection records')
            ->assertSee('Tracked fish')
            ->assertSee('#track-17')
            ->assertSee('Abundance by model class')
            ->assertSee('Spiny Chromis')
            ->assertSee('Shannon Diversity Index')
            ->assertSee('Pielou’s Evenness')
            ->assertDontSee('Biodiversity summary');
    }

    public function test_archived_simulation_still_shows_its_saved_biodiversity_values(): void
    {
        $user = User::factory()->create();
        $video = Video::factory()->for($user)->create();
        $session = MonitoringSession::factory()->for($user)->for($video)->create();
        $run = ProcessingJob::factory()->for($session)->completed()->create(['processing_mode' => 'mock']);
        BiodiversityResult::factory()->for($run)->create(['shannon_index' => 0.693147]);

        $this->actingAs($user)->get(route('monitoring-sessions.show', ['monitoringSession' => $session, 'tab' => 'analysis']))
            ->assertOk()
            ->assertSee('Simulated biodiversity')
            ->assertSee('0.693')
            ->assertDontSee('Survey analytics');
    }

    public function test_user_cannot_view_another_users_session_history(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $video = Video::factory()->for($owner)->create();
        $monitoringSession = MonitoringSession::factory()->for($owner)->for($video)->create();

        $this->actingAs($otherUser)
            ->get(route('monitoring-sessions.show', $monitoringSession))
            ->assertNotFound();
    }

    public function test_annotated_video_is_served_privately_to_its_session_owner(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $video = Video::factory()->for($user)->create();
        $monitoringSession = MonitoringSession::factory()->for($user)->for($video)->create();
        $processingJob = ProcessingJob::factory()
            ->for($monitoringSession, 'monitoringSession')
            ->create(['annotated_video_path' => 'annotated/reef-output.mp4']);
        Storage::disk('local')->put($processingJob->annotated_video_path, 'annotated video content');

        $response = $this->actingAs($user)
            ->get(route('processing-jobs.annotated-video', $processingJob));

        $response->assertOk()
            ->assertHeader('Content-Type', 'video/mp4')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('public', $response->headers->get('Cache-Control'));

        $otherUser = User::factory()->create();

        $this->actingAs($otherUser)
            ->get(route('processing-jobs.annotated-video', $processingJob))
            ->assertNotFound();
    }
}
