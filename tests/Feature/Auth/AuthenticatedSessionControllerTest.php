<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AuthenticatedSessionControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guests_are_redirected_to_login_from_the_dashboard(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirectToRoute('login');
    }

    public function test_guest_can_view_the_login_form_and_initial_account_link(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertViewIs('auth.login')
            ->assertSee('Sign in to your account')
            ->assertSee(route('register'));
    }

    public function test_user_can_sign_in_with_valid_credentials(): void
    {
        $password = 'reef-survey-safe-passphrase';
        $user = User::factory()->create([
            'password' => $password,
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => $password,
            'remember' => '1',
        ])->assertRedirectToRoute('dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_user_is_sent_to_the_dashboard_after_signing_in_from_an_api_endpoint(): void
    {
        $password = 'reef-survey-safe-passphrase';
        $user = User::factory()->create([
            'password' => $password,
        ]);

        $this->get(route('notifications.index'), ['Accept' => 'text/html'])
            ->assertRedirectToRoute('login')
            ->assertSessionHas('url.intended', route('notifications.index'));

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => $password,
        ])->assertRedirectToRoute('dashboard');
    }

    public function test_administrator_lands_on_the_admin_overview_after_signing_in(): void
    {
        $password = 'reef-survey-safe-passphrase';
        $administrator = User::factory()->create([
            'role' => User::AdministratorRole,
            'password' => $password,
        ]);

        $this->post(route('login.store'), [
            'email' => $administrator->email,
            'password' => $password,
        ])->assertRedirectToRoute('admin.dashboard');

        $this->assertAuthenticatedAs($administrator);
    }

    public function test_invalid_credentials_are_rejected_without_authenticating_the_user(): void
    {
        $user = User::factory()->create();

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'incorrect-password',
            ])
            ->assertRedirectToRoute('login')
            ->assertSessionHasErrors([
                'email' => 'These credentials do not match our records.',
            ]);

        $this->assertGuest();
    }

    public function test_login_attempts_are_throttled_per_email_and_ip(): void
    {
        $payload = [
            'email' => 'researcher@example.test',
            'password' => 'incorrect-password',
        ];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('login'))
                ->post(route('login.store'), $payload)
                ->assertRedirectToRoute('login');
        }

        $this->from(route('login'))
            ->post(route('login.store'), $payload)
            ->assertTooManyRequests();

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => 'another@example.test',
                'password' => 'incorrect-password',
            ])
            ->assertRedirectToRoute('login');
    }

    public function test_user_can_sign_out_and_loses_access_to_the_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirectToRoute('login');

        $this->assertGuest();

        $this->get(route('dashboard'))
            ->assertRedirectToRoute('login');
    }
}
