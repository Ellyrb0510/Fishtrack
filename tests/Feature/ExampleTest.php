<?php

namespace Tests\Feature;

use App\Models\FishSpecies;
use App\Models\MonitoringSession;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_from_the_protected_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirectToRoute('login');
    }

    public function test_public_root_shows_the_catalog_and_keeps_survey_records_private(): void
    {
        FishSpecies::factory()->create([
            'name' => 'Blue-barred Parrotfish',
            'slug' => 'blue-barred-parrotfish',
            'description' => 'A parrotfish species found on tropical reefs.',
        ]);
        FishSpecies::factory()->create([
            'name' => 'Peacock Grouper',
            'slug' => 'peacock-grouper',
            'is_active' => false,
        ]);
        FishSpecies::factory()->create([
            'name' => "Alex's Damsel",
            'slug' => 'alexs-damsel',
            'model_class_name' => 'Alexanders Damsel',
        ]);
        FishSpecies::factory()->create([
            'name' => 'Spiny Chromis',
            'slug' => 'spiny-chromis',
        ]);
        FishSpecies::factory()->create([
            'name' => 'Unclassified Fish',
            'slug' => 'unclassified-fish',
            'is_unclassified' => true,
        ]);
        MonitoringSession::factory()->create(['title' => 'Private transect record']);

        Http::preventStrayRequests();
        Http::fake([
            '*127.0.0.1:8100/model/status' => Http::response([
                'load_status' => 'loaded',
                'class_names' => [
                    ['class_id' => 0, 'name' => 'Alexanders Damsel'],
                    ['class_id' => 1, 'name' => 'Blue-barred parrotfish'],
                    ['class_id' => 5, 'name' => 'Peacock Grouper'],
                    ['class_id' => 9, 'name' => 'Unclassified Fish'],
                ],
            ]),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSeeText('Discover Beneath the Surface.')
            ->assertSeeText('Access Dashboard')
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('reef-detection-preview.webp')
            ->assertSeeText('Model detections in the reference photo.')
            ->assertSeeText('Scarus ghobban')
            ->assertSeeText('A parrotfish species found on tropical reefs.')
            ->assertSeeText("Alex's Damsel")
            ->assertSee('model-species/alexanders-damsel.jpg')
            ->assertSee('href="'.route('privacy').'"', false)
            ->assertDontSeeText('Peacock Grouper')
            ->assertDontSeeText('Spiny Chromis')
            ->assertDontSeeText('Unclassified Fish')
            ->assertDontSeeText('Private transect record');
    }

    public function test_landing_page_remains_available_when_the_model_service_is_down(): void
    {
        Http::preventStrayRequests();
        Http::fake(['*127.0.0.1:8100/model/status' => Http::failedConnection()]);

        $this->get(route('landing'))
            ->assertOk()
            ->assertSeeText('The model’s species list is currently unavailable.');
    }

    public function test_signed_in_administrator_can_open_the_workspace_from_the_landing_page(): void
    {
        $user = User::factory()->create(['role' => User::AdministratorRole]);
        Http::preventStrayRequests();
        Http::fake(['*127.0.0.1:8100/model/status' => Http::response(['load_status' => 'loaded'])]);

        $this->actingAs($user)->get(route('landing'))
            ->assertOk()
            ->assertSee('href="'.route('admin.dashboard').'"', false)
            ->assertSeeText('Open the workspace');
    }

    public function test_guest_can_read_the_privacy_policy(): void
    {
        $this->get(route('privacy'))
            ->assertOk()
            ->assertSeeText('Privacy Policy')
            ->assertSeeText('Footage and survey records');
    }
}
