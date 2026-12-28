<?php

namespace Tests\Feature;

use App\Jobs\DeliverNotificationJob;
use App\Mail\CustomNotificationMail;
use App\Models\NotificationLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\SeedsSiteSettings;
use Tests\TestCase;

class NotificationManagementTest extends TestCase
{
    use RefreshDatabase;
    use SeedsSiteSettings;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'notification_management',
            'view_notification_management',
            'manual_notification_management',
            'logs_notification_management',
            'resend_notification_management',
            'dashboard',
            'view_dashboard',
        ] as $perm) {
            Permission::findOrCreate($perm);
        }

        Role::findOrCreate('admin');
        Role::findOrCreate('vendor');
        Role::findOrCreate('user');
    }

    private function makeStaffWithPermissions(array $permissions, string $roleName = 'staff_custom'): User
    {
        $role = Role::findOrCreate($roleName);
        $role->syncPermissions($permissions);

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_centralized_service_sends_email_push_and_both_to_users(): void
    {
        Mail::fake();

        $sender = User::factory()->create(['name' => 'Admin Sender']);
        $recipient = User::factory()->create(['name' => 'Nimal Silva', 'email' => 'nimal@example.com']);

        $result = notifier()->sendToUsers(
            users: $recipient,
            title: 'Spice Flash Sale',
            message: 'Get 25% off Ceylon cinnamon today!',
            channels: 'both',
            options: [
                'category' => 'promotion',
                'sender' => $sender,
                'action_text' => 'Shop Now',
                'action_url' => 'https://example.com/sale',
            ]
        );

        $this->assertSame(1, $result['recipients']);
        $this->assertSame(2, $result['total']);
        $this->assertSame(2, $result['sent']);
        $this->assertSame(0, $result['failed']);

        Mail::assertSent(CustomNotificationMail::class, function (CustomNotificationMail $mail) {
            return $mail->hasTo('nimal@example.com')
                && $mail->title === 'Spice Flash Sale'
                && $mail->category === 'promotion';
        });

        $this->assertCount(1, $recipient->fresh()->notifications);
        $this->assertSame('Spice Flash Sale', $recipient->fresh()->notifications->first()->data['title']);
        $this->assertDatabaseHas('notification_logs', [
            'recipient_user_id' => $recipient->id,
            'channel' => NotificationLog::CHANNEL_EMAIL,
            'status' => NotificationLog::STATUS_SENT,
            'category' => 'promotion',
        ]);
        $this->assertDatabaseHas('notification_logs', [
            'recipient_user_id' => $recipient->id,
            'channel' => NotificationLog::CHANNEL_PUSH,
            'status' => NotificationLog::STATUS_SENT,
            'category' => 'promotion',
        ]);
    }

    public function test_centralized_service_sends_role_wise_excluding_blocked_and_deduplicating(): void
    {
        Mail::fake();

        $customer = User::factory()->create(['email' => 'customer@example.com', 'is_blocked' => false]);
        $customer->assignRole('user');

        $dualRoleUser = User::factory()->create(['email' => 'dual@example.com', 'is_blocked' => false]);
        $dualRoleUser->assignRole(['user', 'vendor']);

        $blocked = User::factory()->create(['email' => 'blocked@example.com', 'is_blocked' => true]);
        $blocked->assignRole('user');

        $admin = User::factory()->create(['email' => 'admin@example.com', 'is_blocked' => false]);
        $admin->assignRole('admin');

        $result = notifier()->sendToRoles(
            roles: ['user', 'vendor'],
            title: 'Harvest Announcement',
            message: 'Fresh cardamom now in stock.',
            channels: 'email',
            options: ['category' => 'announcement']
        );

        $this->assertSame(2, $result['recipients']);
        $this->assertSame(2, $result['sent']);

        Mail::assertSentCount(2);
        Mail::assertSent(CustomNotificationMail::class, fn ($m) => $m->hasTo('customer@example.com'));
        Mail::assertSent(CustomNotificationMail::class, fn ($m) => $m->hasTo('dual@example.com'));
        Mail::assertNotSent(CustomNotificationMail::class, fn ($m) => $m->hasTo('blocked@example.com'));
        Mail::assertNotSent(CustomNotificationMail::class, fn ($m) => $m->hasTo('admin@example.com'));
    }

    public function test_centralized_service_supports_queueing_and_processing_queued_logs(): void
    {
        Queue::fake();
        Mail::fake();

        $recipient = User::factory()->create(['email' => 'queued@example.com']);

        $result = notifier()->sendToUsers(
            users: $recipient,
            title: 'Queued Promo',
            message: 'Delivered asynchronously.',
            channels: 'both',
            options: ['queue' => true]
        );

        $this->assertSame(2, $result['queued']);
        $this->assertSame(0, $result['sent']);
        Queue::assertPushed(DeliverNotificationJob::class, 2);

        $this->assertSame(2, NotificationLog::where('status', NotificationLog::STATUS_QUEUED)->count());

        // Process queued items directly via service
        $processed = notifier()->processQueued();
        $this->assertSame(2, $processed['total']);
        $this->assertSame(2, $processed['sent']);
        $this->assertSame(0, NotificationLog::where('status', NotificationLog::STATUS_QUEUED)->count());
        Mail::assertSent(CustomNotificationMail::class, fn ($m) => $m->hasTo('queued@example.com'));
        $this->assertCount(1, $recipient->fresh()->notifications);
    }

    public function test_failed_delivery_is_logged_and_can_be_resent(): void
    {
        Mail::fake();

        // Create a log with an invalid email to trigger a failure
        $log = NotificationLog::create([
            'recipient_email' => 'not-an-email',
            'recipient_name' => 'Broken Email User',
            'target_type' => 'email',
            'channel' => NotificationLog::CHANNEL_EMAIL,
            'category' => 'general',
            'title' => 'Retry Test',
            'message' => 'Hello!',
            'status' => NotificationLog::STATUS_QUEUED,
        ]);

        $failed = notifier()->deliverLog($log);
        $this->assertSame(NotificationLog::STATUS_FAILED, $failed->status);
        $this->assertNotNull($failed->error_message);
        $this->assertSame(1, $failed->attempts);

        // Fix email and resend
        $failed->update(['recipient_email' => 'fixed@example.com']);
        $resent = notifier()->resend($failed->fresh());

        $this->assertSame(NotificationLog::STATUS_SENT, $resent->status);
        $this->assertNull($resent->error_message);
        $this->assertSame(2, $resent->attempts);
        Mail::assertSent(CustomNotificationMail::class, fn ($m) => $m->hasTo('fixed@example.com'));
    }

    public function test_permissions_strictly_gate_compose_logs_and_resend_regardless_of_role(): void
    {
        Mail::fake();

        // Non-admin role with ONLY inbox view permission
        $inboxOnly = $this->makeStaffWithPermissions([
            'notification_management',
            'view_notification_management',
        ], 'support_agent');

        $this->actingAs($inboxOnly)->get('/notifications')->assertOk();
        $this->actingAs($inboxOnly)->get('/notifications?tab=compose')->assertForbidden();
        $this->actingAs($inboxOnly)->get('/notifications?tab=logs')->assertForbidden();
        $this->actingAs($inboxOnly)->post('/notifications/send', [
            'target_type' => 'all',
            'channel' => 'push',
            'title' => 'Blocked',
            'message' => 'Should be 403',
        ])->assertForbidden();

        // Non-admin role with logs permission ONLY (cannot resend)
        $auditor = $this->makeStaffWithPermissions([
            'notification_management',
            'logs_notification_management',
        ], 'log_auditor');

        $log = NotificationLog::create([
            'recipient_email' => 'someone@example.com',
            'recipient_name' => 'Someone',
            'target_type' => 'email',
            'channel' => NotificationLog::CHANNEL_EMAIL,
            'category' => 'promotion',
            'title' => 'Promo Log',
            'message' => 'Promo body',
            'status' => NotificationLog::STATUS_FAILED,
            'error_message' => 'SMTP timeout',
        ]);

        $this->actingAs($auditor)
            ->get('/notifications?tab=logs')
            ->assertOk()
            ->assertSee('Promo Log')
            ->assertDontSee('Retry all failed');

        $this->actingAs($auditor)
            ->post("/notifications/logs/{$log->id}/resend")
            ->assertForbidden();

        // Non-admin role with manual + logs + resend permissions (proves zero role_id checks!)
        $campaignManager = $this->makeStaffWithPermissions([
            'notification_management',
            'view_notification_management',
            'manual_notification_management',
            'logs_notification_management',
            'resend_notification_management',
        ], 'campaign_manager');

        $targetCustomer = User::factory()->create(['email' => 'promo.target@example.com']);
        $targetCustomer->assignRole('user');

        // Can compose & send role-wise via both channels
        $this->actingAs($campaignManager)
            ->post('/notifications/send', [
                'target_type' => 'role',
                'roles' => ['user'],
                'channel' => 'both',
                'category' => 'promotion',
                'delivery_mode' => 'now',
                'title' => 'Campaign Manager Offer',
                'message' => 'Enjoy 15% off today!',
                'action_text' => 'Shop Now',
                'action_url' => '/',
            ])
            ->assertRedirect(route('notifications.index', ['tab' => 'logs']));

        Mail::assertSent(CustomNotificationMail::class, fn ($m) => $m->hasTo('promo.target@example.com'));
        $this->assertCount(1, $targetCustomer->fresh()->notifications);

        // Can resend the previously failed log
        $this->actingAs($campaignManager)
            ->post("/notifications/logs/{$log->id}/resend")
            ->assertRedirect();

        $this->assertSame(NotificationLog::STATUS_SENT, $log->fresh()->status);
    }

    public function test_topbar_notification_dropdown_renders_cleanly_on_dashboard(): void
    {
        $manager = $this->makeStaffWithPermissions([
            'dashboard',
            'view_dashboard',
            'notification_management',
            'view_notification_management',
            'manual_notification_management',
        ], 'ops_lead');

        // Empty state first
        $this->actingAs($manager)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('adm-notif-dropdown')
            ->assertSee('All caught up');

        // Send a push notification to manager and verify dropdown shows it without stock image paths
        notifier()->sendToUsers($manager, 'Stock Low Alert', 'Black Pepper is below 5 units.', 'push', [
            'category' => 'system',
        ]);

        $this->actingAs($manager)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Stock Low Alert')
            ->assertSee('Mark all read')
            ->assertDontSee('avt2.png');
    }
}
