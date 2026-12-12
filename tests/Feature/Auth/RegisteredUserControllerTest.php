<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegisteredUserControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_first_account_can_be_created_with_a_hashed_password_and_signed_in(): void
    {
        $password = str_repeat("\u{00E9}", 36);

        $this->post(route('register.store'), [
            'name' => 'Researcher One',
            'email' => 'researcher@example.test',
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertRedirectToRoute('dashboard');

        $user = User::query()->where('email', 'researcher@example.test')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('users', [
            'name' => 'Researcher One',
            'email' => 'researcher@example.test',
        ]);
        $this->assertNotSame($password, $user->password);
        $this->assertTrue(Hash::check($password, $user->password));
    }

    public function test_first_account_setup_is_closed_after_a_user_exists(): void
    {
        User::factory()->create();

        $this->get(route('register'))
            ->assertNotFound();

        $this->post(route('register.store'), [
            'name' => 'Second Researcher',
            'email' => 'second@example.test',
            'password' => 'another-long-password',
            'password_confirmation' => 'another-long-password',
        ])->assertNotFound();

        $this->assertDatabaseCount('users', 1);
    }

    public function test_first_account_setup_is_unavailable_in_production(): void
    {
        $this->app->detectEnvironment(static fn (): string => 'production');

        $this->get(route('register'))
            ->assertNotFound();
    }

    public function test_first_account_setup_can_be_enabled_in_production_for_deployment_bootstrap(): void
    {
        $this->app->detectEnvironment(static fn (): string => 'production');
        config(['services.fishtrack.initial_registration' => true]);

        $this->get(route('register'))
            ->assertOk();
    }

    public function test_first_account_setup_rejects_a_second_request_while_creation_is_in_progress(): void
    {
        $lock = Cache::lock('fishtrack:first-account-setup', 30);
        $this->assertTrue($lock->get());

        try {
            $this->from(route('register'))
                ->post(route('register.store'), [
                    'name' => 'Concurrent Researcher',
                    'email' => 'concurrent@example.test',
                    'password' => 'concurrent-researcher-password',
                    'password_confirmation' => 'concurrent-researcher-password',
                ])
                ->assertRedirectToRoute('register')
                ->assertSessionHasErrors(['email' => 'Account setup is already in progress. Try signing in shortly.']);

            $this->assertDatabaseCount('users', 0);
            $this->assertGuest();
        } finally {
            $lock->release();
        }
    }

    public function test_registration_rejects_passwords_shorter_than_twelve_characters(): void
    {
        $this->from(route('register'))
            ->post(route('register.store'), [
                'name' => 'Researcher One',
                'email' => 'researcher@example.test',
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertRedirectToRoute('register')
            ->assertSessionHasErrors([
                'password' => 'The password field must be at least 12 characters.',
            ]);

        $this->assertDatabaseCount('users', 0);
    }

    #[DataProvider('invalidPasswords')]
    public function test_registration_rejects_passwords_bcrypt_cannot_hash_safely(string $password, string $message): void
    {
        $this->postJson(route('register.store'), [
            'name' => 'Researcher One',
            'email' => 'researcher@example.test',
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertUnprocessable()->assertJsonPath('errors.password.0', $message);

        $this->assertDatabaseCount('users', 0);
    }

    /** @return array<string, array{string, string}> */
    public static function invalidPasswords(): array
    {
        return [
            'more than 72 bytes' => [str_repeat("\u{00E9}", 37), 'The password must be 72 bytes or fewer.'],
            'embedded null byte' => ["survey\0passphrase", 'The password contains an unsupported character.'],
        ];
    }
}
