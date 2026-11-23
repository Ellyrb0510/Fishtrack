<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_opening_the_notification_endpoint_in_the_browser_redirects_to_the_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('notifications.index'), ['Accept' => 'text/html'])
            ->assertRedirectToRoute('dashboard');
    }

    public function test_background_notification_requests_return_401_after_sign_out(): void
    {
        $this->getJson(route('notifications.index'))
            ->assertUnauthorized();
    }

    public function test_notifications_and_unread_counts_are_private_to_the_signed_in_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $notification = $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'test',
            'data' => ['title' => 'Your survey is ready'],
        ]);
        $otherUser->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'test',
            'data' => ['title' => 'Another survey is ready'],
        ]);

        $this->actingAs($user)
            ->getJson(route('notifications.index'))
            ->assertOk()
            ->assertJsonCount(1, 'notifications')
            ->assertJsonPath('notifications.0.id', $notification->id)
            ->assertJsonPath('unread_count', 1);
    }

    public function test_marking_all_notifications_as_read_only_updates_the_signed_in_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $notification = $user->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'test', 'data' => []]);
        $otherNotification = $otherUser->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'test', 'data' => []]);

        $this->actingAs($user)
            ->postJson(route('notifications.read-all'))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertNotNull($notification->fresh()->read_at);
        $this->assertNull($otherNotification->fresh()->read_at);
    }

    public function test_deleting_all_notifications_clears_the_signed_in_users_read_and_unread_history(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $otherNotification = $otherUser->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'test', 'data' => []]);

        for ($index = 0; $index < 12; $index++) {
            $user->notifications()->create([
                'id' => (string) Str::uuid(),
                'type' => 'test',
                'data' => [],
                'read_at' => $index < 6 ? now() : null,
            ]);
        }

        $this->actingAs($user)->deleteJson(route('notifications.destroy'))->assertNoContent();

        $this->assertDatabaseCount('notifications', 1);
        $this->assertModelExists($otherNotification);
        $this->getJson(route('notifications.index'))->assertOk()->assertExactJson([
            'notifications' => [],
            'unread_count' => 0,
        ]);
        $this->deleteJson(route('notifications.destroy'))->assertNoContent();
    }

    public function test_guest_cannot_delete_notifications(): void
    {
        $user = User::factory()->create();
        $notification = $user->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'test', 'data' => []]);

        $this->deleteJson(route('notifications.destroy'))->assertUnauthorized();

        $this->assertModelExists($notification);
    }
}
