<?php

namespace Tests\Feature\User;

use App\Models\Notifications;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MarkAllNotificationsReadTest extends TestCase
{
    use DatabaseTransactions;

    public function test_the_button_marks_only_the_customers_own_notifications_read()
    {
        [$user, $other] = User::factory()->count(2)->create();
        $mine = [$this->notice($user->id), $this->notice($user->id)];
        $notMine = [$this->notice($other->id), $this->notice($user->id, 'agent')]; // the agent has the same id

        $this->actingAs($user)->get(route('home.notifications.index'))->assertOk()->assertSee('Mark All as Read');
        $this->followingRedirects()->post(route('home.notifications.read-all'))->assertOk()
            ->assertSee('All notifications marked as read.')
            ->assertDontSee('Mark All as Read');

        foreach ($mine as $notice) {
            $this->assertNotNull($notice->fresh()->read_at);
        }
        foreach ($notMine as $notice) {
            $this->assertNull($notice->fresh()->read_at);
        }
        $this->getJson(route('home.notifications.unread-count'))->assertOk()->assertExactJson(['count' => 0]);
    }

    private function notice(int $userId, string $type = 'user'): Notifications
    {
        return Notifications::create(['user_id' => $userId, 'userType' => $type, 'title' => 'Test', 'message' => 'Test message']);
    }
}
