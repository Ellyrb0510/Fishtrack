<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\FishSpecies;
use App\Models\MonitoringSession;
use App\Models\ProcessingJob;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_model_settings_migration_restores_defaults_without_changing_run_thresholds(): void
    {
        $owner = User::factory()->create();
        $video = Video::factory()->for($owner)->create();
        $session = MonitoringSession::factory()->for($owner)->for($video)->create();
        $run = ProcessingJob::factory()->for($session)->completed()->create(['confidence_threshold' => 0.475]);
        $migration = require database_path('migrations/2026_11_20_014742_create_model_settings_table.php');
        $migration->down();

        $migration->up();

        $this->assertDatabaseHas('model_settings', ['id' => 1, 'confidence_threshold' => 0.250]);
        $this->assertFalse(Schema::hasColumn('users', 'default_confidence_threshold'));
        $this->assertSame('0.475', $run->refresh()->confidence_threshold);
    }

    public function test_legacy_default_confidence_threshold_column_is_dropped_and_reversible(): void
    {
        $migration = require database_path('migrations/2026_11_20_075333_drop_default_confidence_threshold_from_users_table.php');

        $this->assertFalse(Schema::hasColumn('users', 'default_confidence_threshold'));

        $migration->down();
        $this->assertTrue(Schema::hasColumn('users', 'default_confidence_threshold'));

        $migration->up();
        $this->assertFalse(Schema::hasColumn('users', 'default_confidence_threshold'));
    }

    public function test_settings_page_shows_loaded_checkpoint_and_its_actual_classes(): void
    {
        $user = User::factory()->create();
        FishSpecies::factory()->create([
            'name' => 'Spiny Chromis',
            'model_class_name' => 'Spiny Chromis',
            'scientific_name' => 'Acanthochromis polyacanthus',
            'description' => 'A model-supported reef fish.',
        ]);
        FishSpecies::factory()->create([
            'name' => 'Blue-barred Parrotfish',
            'model_class_name' => 'Blue-barred parrotfish',
            'scientific_name' => 'Scarus ghobban',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            '*127.0.0.1:8100/model/status' => Http::response([
                'availability' => 'available',
                'load_status' => 'loaded',
                'model_file' => 'best.pt',
                'class_count' => 3,
                'class_names' => [
                    ['class_id' => 0, 'name' => 'Spiny Chromis'],
                    ['class_id' => 1, 'name' => 'Blue-barred parrotfish'],
                    ['class_id' => 2, 'name' => 'Unclassified Fish'],
                ],
                'error' => null,
            ]),
        ]);

        $this->actingAs($user)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertSee('best.pt')
            ->assertSee('Ready for video analysis')
            ->assertSee('0.250')
            ->assertSee('Managed by your administrator for all accounts.')
            ->assertDontSee('name="confidence_threshold"', false)
            ->assertSee('Spiny Chromis')
            ->assertSee('model-species/spiny-chromis.jpg')
            ->assertSee('Acanthochromis polyacanthus')
            ->assertSee('A model-supported reef fish.')
            ->assertSee('Blue-barred Parrotfish')
            ->assertSee('model-species/blue-barred-parrotfish.jpg')
            ->assertSee('Scarus ghobban')
            ->assertDontSee('Unclassified Fish')
            ->assertDontSee('model-species/unclassified-fish.jpg')
            ->assertDontSee('FISHTRACK_MODEL_PATH');

        Http::assertSent(fn (Request $request): bool => $request->url() === 'http://127.0.0.1:8100/model/status');
    }

    public function test_admin_settings_hides_the_unclassified_catalog_entry(): void
    {
        $administrator = User::factory()->create(['role' => User::AdministratorRole]);
        FishSpecies::factory()->create([
            'name' => 'Unclassified Fish',
            'model_class_name' => 'Unidentified Catch',
            'is_unclassified' => true,
        ]);

        Http::preventStrayRequests();
        Http::fake([
            '*127.0.0.1:8100/model/status' => Http::response([
                'availability' => 'available',
                'load_status' => 'loaded',
                'model_file' => 'best.pt',
                'class_names' => [
                    ['class_id' => 0, 'name' => 'Unidentified Catch'],
                    ['class_id' => 1, 'name' => 'Spiny Chromis'],
                ],
            ]),
        ]);

        $this->actingAs($administrator)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertSee('>Detection engine</h1>', false)
            ->assertSee('Manage the fish detection model and analysis configuration.')
            ->assertSee('Model information')
            ->assertSee('FishTrack fish detection model')
            ->assertSee('Model filename')
            ->assertSee('Detection configuration')
            ->assertSee('Minimum model confidence required to accept a fish detection.')
            ->assertSee('Changes apply only to newly queued analyses')
            ->assertSee('1 class')
            ->assertSee('Spiny Chromis')
            ->assertDontSee('Unclassified Fish')
            ->assertDontSee('Unidentified Catch')
            ->assertDontSee('Your monitoring preferences');
    }

    public function test_loaded_checkpoint_without_reported_classes_does_not_use_database_fallbacks(): void
    {
        $administrator = User::factory()->create(['role' => User::AdministratorRole]);
        FishSpecies::factory()->create([
            'name' => 'Spiny Chromis',
            'model_class_name' => 'Spiny Chromis',
        ]);
        Http::fake([
            '*127.0.0.1:8100/model/status' => Http::response([
                'availability' => 'available',
                'load_status' => 'loaded',
                'model_file' => 'best.pt',
                'class_names' => [],
            ]),
        ]);

        $this->actingAs($administrator)->get(route('settings.index'))
            ->assertOk()
            ->assertSee('0 classes')
            ->assertSee('Supported classes are currently unavailable.')
            ->assertDontSee('Spiny Chromis');
    }

    public function test_catalog_command_seeds_an_empty_catalog_without_overwriting_existing_species(): void
    {
        $this->artisan('fishtrack:seed-catalog')
            ->assertSuccessful();

        $this->assertDatabaseCount('fish_species', 11);
        FishSpecies::query()->where('slug', 'spiny-chromis')->update(['description' => 'Custom field notes.']);

        $this->artisan('fishtrack:seed-catalog')
            ->assertSuccessful();

        $this->assertDatabaseHas('fish_species', [
            'slug' => 'spiny-chromis',
            'description' => 'Custom field notes.',
        ]);
    }

    public function test_user_can_save_private_preferences_and_the_site_prefills_new_sessions(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $video = Video::factory()->for($user)->create();

        $response = $this->actingAs($user)->put(route('settings.update'), [
            'preferred_study_site' => 'North transect',
            'model_path' => 'C:\\private\\replacement.pt',
        ]);

        $response->assertRedirect(route('settings.index'))
            ->assertSessionHas('status', 'Your monitoring preferences have been saved.');
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'preferred_study_site' => 'North transect',
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $otherUser->id,
            'preferred_study_site' => null,
        ]);
        $this->assertDatabaseHas('model_settings', ['id' => 1, 'confidence_threshold' => 0.250]);

        MonitoringSession::factory()
            ->for($user)
            ->for($video)
            ->create();

        $this->get(route('monitoring-sessions.index'))
            ->assertOk()
            ->assertSee('value="North transect"', false);
    }

    #[TestWith(['0.375'])]
    #[TestWith(['0.000'])]
    #[TestWith(['1.000'])]
    public function test_admin_can_save_the_shared_threshold(string $threshold): void
    {
        $admin = User::factory()->create(['role' => User::AdministratorRole]);
        Http::fake(['*127.0.0.1:8100/model/status' => Http::response([])]);

        $this->actingAs($admin)->put(route('admin.model-settings.confidence-threshold.update'), [
            'confidence_threshold' => $threshold,
        ])->assertRedirect(route('settings.index'))
            ->assertSessionHas('status', 'The shared confidence threshold was saved.');

        $this->assertDatabaseHas('model_settings', ['id' => 1, 'confidence_threshold' => (float) $threshold]);
        if ($threshold !== '0.250') {
            $this->assertDatabaseHas('activities', [
                'event' => Activity::ConfidenceThresholdUpdated,
                'actor_id' => $admin->id,
            ]);
        }
        $this->get(route('settings.index'))->assertOk()
            ->assertSee('id="model-settings"', false)
            ->assertSee('The shared confidence threshold was saved.')
            ->assertSee('name="confidence_threshold" type="number" value="'.$threshold.'"', false);
    }

    #[TestWith(['1.250'])]
    #[TestWith(['-0.001'])]
    #[TestWith(['0.2501'])]
    public function test_invalid_confidence_threshold_does_not_change_the_shared_value(string $threshold): void
    {
        $admin = User::factory()->create(['role' => User::AdministratorRole]);

        $this->actingAs($admin)
            ->from(route('settings.index'))
            ->put(route('admin.model-settings.confidence-threshold.update'), [
                'confidence_threshold' => $threshold,
            ])
            ->assertRedirect(route('settings.index'))
            ->assertSessionHasErrors('confidence_threshold');

        $this->assertDatabaseHas('model_settings', ['id' => 1, 'confidence_threshold' => 0.250]);
    }

    public function test_researcher_cannot_save_the_shared_threshold(): void
    {
        $researcher = User::factory()->create();

        $this->actingAs($researcher)->put(route('admin.model-settings.confidence-threshold.update'), [
            'confidence_threshold' => '0.375',
        ])->assertForbidden();

        $this->assertDatabaseHas('model_settings', ['id' => 1, 'confidence_threshold' => 0.250]);
    }

    public function test_admin_is_prompted_to_apply_the_migration_if_the_setting_table_is_missing(): void
    {
        $admin = User::factory()->create(['role' => User::AdministratorRole]);
        Schema::drop('model_settings');

        $this->actingAs($admin)->put(route('admin.model-settings.confidence-threshold.update'), [
            'confidence_threshold' => '0.375',
        ])->assertRedirect(route('settings.index'))->assertSessionHasErrors([
            'confidence_threshold' => 'Apply the model settings database migration before saving the confidence threshold.',
        ]);
    }

    public function test_guest_cannot_view_or_update_settings(): void
    {
        $this->get(route('settings.index'))
            ->assertRedirect(route('login'));

        $this->put(route('settings.update'), [
            'preferred_study_site' => 'Unauthorized site',
        ])->assertRedirect(route('login'));

        $this->put(route('admin.model-settings.confidence-threshold.update'), [
            'confidence_threshold' => '0.375',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('users', 0);
    }

    public function test_settings_still_render_when_python_service_is_unavailable(): void
    {
        $user = User::factory()->create();
        Http::preventStrayRequests();
        Http::fake([
            '*127.0.0.1:8100/model/status' => Http::response([], 503),
        ]);

        $this->actingAs($user)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertSee('Video analysis is temporarily unavailable')
            ->assertSee('Supported classes are currently unavailable.')
            ->assertDontSee('Ready for video analysis');
    }
}
