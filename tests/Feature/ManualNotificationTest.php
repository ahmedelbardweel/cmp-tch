<?php

namespace Tests\Feature;

use App\Models\InAppNotification;
use App\Models\Role;
use App\Models\User;
use App\Notifications\SystemEventNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ManualNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_can_send_manual_notifications_by_all_role_and_user(): void
    {
        Notification::fake();

        $admin = User::where('email', 'admin@cmptch.sa')->firstOrFail();
        $teacher = User::where('email', 'teacher@cmptch.sa')->firstOrFail();
        $teacherRole = Role::where('slug', Role::TEACHER)->firstOrFail();

        $token = $this->withHeaders(['X-Device-ID' => 'manual-notif-admin'])
            ->postJson('/api/v1/auth/login', [
                'email' => 'admin@cmptch.sa',
                'password' => 'password',
            ])->json('token');

        Notification::fake(); // reset after login notification

        // 1. Send to ALL via both (site + email)
        $this->withToken($token)
            ->postJson('/api/v1/notifications/send', [
                'title' => 'Global Announcement',
                'body' => 'Welcome everyone!',
                'type' => 'info',
                'channel' => 'both',
                'target_type' => 'all',
            ])
            ->assertCreated()
            ->assertJsonPath('broadcast.recipients_count', 2);

        $this->assertEquals(2, InAppNotification::count());
        Notification::assertSentTo($admin, SystemEventNotification::class, fn ($n) => $n->actionKey === 'notification.manual');
        Notification::assertSentTo($teacher, SystemEventNotification::class, fn ($n) => $n->actionKey === 'notification.manual');

        // 2. Send to Role (Teacher) via site only
        Notification::fake();
        $this->withToken($token)
            ->postJson('/api/v1/notifications/send', [
                'title' => 'Teachers Notice',
                'body' => 'Only for teachers',
                'type' => 'success',
                'channel' => 'site',
                'target_type' => 'role',
                'target_role_id' => $teacherRole->id,
            ])
            ->assertCreated()
            ->assertJsonPath('broadcast.recipients_count', 1);

        $this->assertEquals(2, $teacher->inAppNotifications()->count());
        $this->assertEquals(1, $admin->inAppNotifications()->count());
        Notification::assertNothingSent();

        // 3. Send to specific User via email only
        $this->withToken($token)
            ->postJson('/api/v1/notifications/send', [
                'title' => 'Direct Email',
                'body' => 'Private message',
                'type' => 'warning',
                'channel' => 'email',
                'target_type' => 'user',
                'target_user_id' => $teacher->id,
            ])
            ->assertCreated()
            ->assertJsonPath('broadcast.recipients_count', 1);

        Notification::assertSentTo($teacher, SystemEventNotification::class, fn ($n) => $n->titleLine === 'Direct Email');
        Notification::assertNotSentTo($admin, SystemEventNotification::class);

        // 4. Mark all read for admin
        $this->withToken($token)->postJson('/api/v1/notifications/read-all')->assertOk();
        $this->withToken($token)->getJson('/api/v1/notifications/me')
            ->assertOk()
            ->assertJsonPath('unread_count', 0);
    }
}
