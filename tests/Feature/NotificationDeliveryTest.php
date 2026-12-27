<?php

namespace Tests\Feature;

use App\Models\InAppNotification;
use App\Models\Role;
use App\Models\StoreOrder;
use App\Models\StoreProduct;
use App\Models\User;
use App\Notifications\SystemEventNotification;
use App\Services\ActivityLogger;
use App\Services\MailOutbox;
use App\Support\SiteLink;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia;
use RuntimeException;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class NotificationDeliveryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->admin = User::where('email', 'admin@cmptch.sa')->firstOrFail();
        $this->teacher = User::where('email', 'teacher@cmptch.sa')->firstOrFail();

        foreach ([$this->admin, $this->teacher] as $user) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }
    }

    /** @return list<Email> */
    private function outgoing(): array
    {
        return Mail::mailer('array')->getSymfonyTransport()->messages()
            ->map(fn ($sent) => $sent->getOriginalMessage())->values()->all();
    }

    private function breakMail(): void
    {
        Mail::shouldReceive('mailer', 'driver', 'send')->andThrow(new RuntimeException('mail server is down'));
        app()->forgetInstance(\Illuminate\Notifications\ChannelManager::class);
        Notification::clearResolvedInstances();
        app()->bind(\Illuminate\Notifications\Channels\MailChannel::class, fn () => new class
        {
            public function send(): void
            {
                throw new RuntimeException('mail server is down');
            }
        });
    }

    private function message(): SystemEventNotification
    {
        return new SystemEventNotification('test', 'Subject', 'Title', 'Body', localeCode: 'en');
    }

    /** @param array<string, mixed> $data */
    private function broadcast(array $data = [])
    {
        return $this->actingAs($this->admin)->from('/notifications-management')->post('/notifications-management/send', [
            'title' => 'ملفات جديدة', 'body' => 'أضفنا ملفات تقنية رقمية', 'type' => 'info', 'channel' => 'both', 'target_type' => 'all', ...$data,
        ]);
    }

    public function test_a_page_does_not_wait_for_mail_and_the_next_page_asks_for_a_run(): void
    {
        ActivityLogger::log('auth', 'auth.password_changed', 'x', $this->teacher, $this->teacher);

        $this->assertCount(0, $this->outgoing());
        $this->get('/login')->assertInertia(fn (AssertableInertia $page) => $page->where('mailWaiting', true));

        $this->postJson('/api/mail/run')->assertOk()->assertExactJson(['more' => false]);
        $this->assertCount(1, $this->outgoing());
        $this->assertSame(0, DB::table('jobs')->count());

        // Running again sends nothing twice, and Vercel's cron may use GET
        $this->getJson('/api/mail/run')->assertOk();
        $this->assertCount(1, $this->outgoing());
        $this->get('/login')->assertInertia(fn (AssertableInertia $page) => $page->where('mailWaiting', false));
    }

    public function test_two_runs_at_once_do_not_both_send(): void
    {
        app(MailOutbox::class)->queue([$this->teacher], $this->message());

        $lock = Cache::lock('mail-run', 60);
        $lock->get();
        $this->postJson('/api/mail/run')->assertExactJson(['more' => false]);
        $this->assertCount(0, $this->outgoing());

        $lock->release();
        $this->postJson('/api/mail/run');
        $this->assertCount(1, $this->outgoing());
    }

    public function test_a_failing_mail_server_is_tried_again_later_and_then_reported(): void
    {
        $this->breakMail();
        app(MailOutbox::class)->queue([$this->teacher], $this->message());

        foreach ([1, 10, 60, 360] as $attempt => $minutes) {
            $this->assertTrue(app(MailOutbox::class)->waiting()->exists());
            app(MailOutbox::class)->run();
            $this->assertSame($attempt + 1, DB::table('jobs')->value('attempts'));
            $this->assertFalse(app(MailOutbox::class)->waiting()->exists());
            $this->travel($minutes)->minutes();
        }

        app(MailOutbox::class)->run();
        $this->assertSame(['waiting' => 0, 'failed' => 1], app(MailOutbox::class)->status());
    }

    public function test_a_broken_mail_server_stops_the_run_instead_of_using_up_every_message(): void
    {
        $this->breakMail();
        app(MailOutbox::class)->queue(User::factory()->count(10)->create(), $this->message());

        $this->assertFalse(app(MailOutbox::class)->run());
        $this->assertSame(3, DB::table('jobs')->where('attempts', 1)->count());
        $this->assertSame(7, DB::table('jobs')->where('attempts', 0)->count());
        $this->assertFalse(app(MailOutbox::class)->waiting()->exists());
    }

    public function test_messages_are_not_readable_in_the_database_and_a_deleted_account_is_skipped(): void
    {
        app(MailOutbox::class)->queue([$this->teacher], new SystemEventNotification('test', 'Subject', 'Title', 'secret-link'));
        $this->assertStringNotContainsString('secret-link', DB::table('jobs')->value('payload'));

        $this->teacher->delete();
        app(MailOutbox::class)->run();
        $this->assertCount(0, $this->outgoing());
        $this->assertSame(0, DB::table('jobs')->count());
    }

    public function test_sign_up_says_so_when_the_code_could_not_be_sent(): void
    {
        $this->breakMail();

        $this->postJson('/register/otp/send', [
            'name' => 'New', 'email' => 'new@example.test', 'phone' => '0551234567',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertStatus(503)->assertJsonStructure(['message']);

        $this->assertDatabaseMissing('email_registration_otps', ['email' => 'new@example.test']);
    }

    public function test_password_reset_survives_a_mail_failure_and_is_sent_later(): void
    {
        $this->breakMail();

        $this->post('/forgot-password', ['email' => $this->teacher->email])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertTrue(app(MailOutbox::class)->waiting()->exists());
    }

    public function test_password_reset_email_opens_the_reset_page_in_the_readers_language(): void
    {
        foreach (['ar' => 'اختيار كلمة مرور جديدة', 'en' => 'Choose a new password'] as $locale => $button) {
            $this->teacher->forceFill(['locale' => $locale])->save();
            $this->teacher->sendPasswordResetNotification('the-token');
            $mail = collect($this->outgoing())->last();

            $this->assertStringContainsString($button, $mail->getHtmlBody());
            $this->assertStringContainsString($locale === 'ar' ? 'dir="rtl"' : 'dir="ltr"', $mail->getHtmlBody());
            preg_match('#href="([^"]*reset-password[^"]*)"#', $mail->getHtmlBody(), $match);
            $this->get(html_entity_decode($match[1]))->assertOk()
                ->assertInertia(fn (AssertableInertia $page) => $page->component('Auth/ResetPassword')->where('token', 'the-token')->where('email', $this->teacher->email));

            // The text version carries the same link, and no HTML
            $this->assertStringContainsString(html_entity_decode($match[1]), $mail->getTextBody());
            $this->assertStringNotContainsString('<', $mail->getTextBody());
        }
    }

    public function test_verification_email_confirms_the_address(): void
    {
        $this->teacher->forceFill(['email_verified_at' => null])->save();
        $this->actingAs($this->teacher)->post('/email/verification-notification')->assertRedirect();
        app(MailOutbox::class)->run();

        preg_match('#href="([^"]*email/verify[^"]*)"#', $this->outgoing()[0]->getHtmlBody(), $match);
        $this->get(html_entity_decode($match[1]))->assertRedirect();
        $this->assertNotNull($this->teacher->fresh()->email_verified_at);
    }

    public function test_store_buyer_gets_the_file_even_if_mail_is_down(): void
    {
        $product = StoreProduct::create([
            'slug' => 'p1', 'title_ar' => 'عرض الخوارزميات', 'title_en' => 'Algorithms deck', 'price' => 20, 'currency' => 'SAR',
            'file_source' => 'external', 'file_url' => 'https://example.test/file', 'max_downloads' => 3, 'is_active' => true,
        ]);
        $order = StoreOrder::create([
            'order_number' => 'STR-1', 'product_id' => $product->id, 'buyer_name' => 'سارة', 'buyer_email' => 'buyer@example.test',
            'buyer_phone' => '0500000000', 'subtotal' => 20, 'discount_amount' => 0, 'total' => 20, 'currency' => 'SAR',
            'status' => StoreOrder::STATUS_PENDING, 'gateway_code' => 'paylink', 'download_token' => 'token-1', 'download_count' => 0, 'max_downloads' => 3,
        ]);

        $this->actingAs($this->admin)->post("/store-orders/{$order->id}/mark-paid")->assertSessionHas('success');
        $this->assertSame(StoreOrder::STATUS_PAID, $order->fresh()->status);

        app(MailOutbox::class)->run();
        $mail = collect($this->outgoing())->first(fn (Email $m) => $m->getTo()[0]->getAddress() === 'buyer@example.test');
        $this->assertSame('ملفك جاهز للتحميل: عرض الخوارزميات', $mail->getSubject());
        $this->assertStringContainsString(route('store.orders.show', ['token' => 'token-1']), $mail->getHtmlBody());
        $this->assertStringContainsString('20.00 ريال', $mail->getHtmlBody());

        $this->breakMail();
        $this->actingAs($this->admin)->post("/store-orders/{$order->id}/resend-email")->assertSessionHas('error');
    }

    public function test_a_broadcast_is_stored_at_once_and_respects_who_turned_emails_off(): void
    {
        $quiet = User::factory()->create(['is_active' => true, 'email_notifications_enabled' => false]);
        $english = User::factory()->create(['is_active' => true]);
        $english->forceFill(['locale' => 'en'])->save();
        User::factory()->create(['is_active' => false]);

        $this->broadcast(['action_url' => '/library'])->assertSessionHas('success');

        $this->assertSame(4, InAppNotification::count());
        $this->assertCount(0, $this->outgoing());
        app(MailOutbox::class)->run();

        $mails = collect($this->outgoing())->keyBy(fn (Email $m) => $m->getTo()[0]->getAddress());
        $this->assertEqualsCanonicalizing([$this->admin->email, $this->teacher->email, $english->email], $mails->keys()->all());
        $this->assertStringContainsString('href="'.url('/library').'"', $mails[$this->teacher->email]->getHtmlBody());
        $this->assertStringContainsString('See the details', $mails[$english->email]->getHtmlBody());
        $this->assertStringContainsString('عرض التفاصيل', $mails[$this->teacher->email]->getHtmlBody());

        // Written to one person, so it is delivered
        $this->broadcast(['channel' => 'email', 'target_type' => 'user', 'target_user_id' => $quiet->id]);
        app(MailOutbox::class)->run();
        $this->assertSame($quiet->email, collect($this->outgoing())->last()->getTo()[0]->getAddress());
    }

    public function test_the_same_broadcast_cannot_be_sent_twice_in_a_row(): void
    {
        $this->broadcast()->assertSessionHas('success');
        $this->broadcast()->assertSessionHasErrors('title');
        $this->assertSame(2, InAppNotification::count());

        $this->broadcast(['title' => 'إعلان آخر'])->assertSessionHas('success');
        $this->assertSame(4, InAppNotification::count());
    }

    public function test_a_large_broadcast_uses_few_queries(): void
    {
        User::factory()->count(300)->create(['is_active' => true]);

        // The first visit also writes about the new device
        $this->actingAs($this->admin)->get('/dashboard');
        DB::table('jobs')->delete();

        DB::enableQueryLog();
        $this->broadcast()->assertSessionHas('success');

        $this->assertSame(302, InAppNotification::count());
        $this->assertSame(302, DB::table('jobs')->count());
        $this->assertLessThan(40, count(DB::getQueryLog()));
    }

    public function test_links_stay_on_the_site_or_open_a_real_address(): void
    {
        foreach (['javascript:alert(1)', '//evil.test', '/\\evil.test', 'library', 'ftp://x.test'] as $bad) {
            $this->broadcast(['action_url' => $bad, 'title' => $bad])->assertSessionHasErrors('action_url');
            $this->assertNull(SiteLink::clean($bad));
        }

        $this->assertSame('/library?x=1', SiteLink::clean(url('/library?x=1')));
        $this->assertSame('/', SiteLink::clean(url('/')));
        $this->assertSame('/evil.test', SiteLink::clean(url('/').'//evil.test'));
        $this->assertSame('https://moe.gov.sa/page', SiteLink::clean('https://moe.gov.sa/page'));
    }

    public function test_teacher_reads_notifications(): void
    {
        $make = fn (?string $url, ?User $user = null) => InAppNotification::create([
            'user_id' => ($user ?? $this->teacher)->id, 'title' => 'إشعار', 'body' => 'نص', 'type' => 'info', 'action_url' => $url,
        ]);
        [$inside, $plain, $outside, $unsafe] = [$make('/library'), $make(null), $make('https://moe.gov.sa'), $make('javascript:alert(1)')];
        $foreign = $make('/library', $this->admin);

        $this->actingAs($this->teacher);
        // A page only carries the number; the list is loaded when the bell is opened
        $this->get('/my-notifications')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Notifications/Mine')->where('unreadNotifications', 4)->has('items.data', 4)->missing('notifications'));
        $this->getJson('/my-notifications/latest')->assertJsonPath('unread', 4)->assertJsonPath('items.0.id', $unsafe->id)->assertJsonCount(4, 'items');

        $this->get("/my-notifications/{$inside->id}/open")->assertRedirect('/library');
        $this->get("/my-notifications/{$plain->id}/open")->assertRedirect(route('my-notifications.index'));
        $this->get("/my-notifications/{$outside->id}/open")->assertRedirect('https://moe.gov.sa');
        $this->get("/my-notifications/{$unsafe->id}/open")->assertRedirect(route('my-notifications.index'));
        $this->assertSame(0, $this->teacher->inAppNotifications()->whereNull('read_at')->count());

        $this->get("/my-notifications/{$foreign->id}/open")->assertForbidden();
        $this->post("/my-notifications/{$foreign->id}/read")->assertForbidden();

        $make('/library');
        $this->get('/my-notifications?unread=1')->assertInertia(fn (AssertableInertia $page) => $page->has('items.data', 1)->where('unreadOnly', true));
        $this->post('/my-notifications/read-all')->assertRedirect();
        $this->get('/my-notifications?unread=1')->assertInertia(fn (AssertableInertia $page) => $page->has('items.data', 0)->where('unreadNotifications', 0));
        $this->assertNull($foreign->fresh()->read_at);
    }

    public function test_only_readers_who_should_know_are_written_to(): void
    {
        // The person who deletes an account is not told that their own was deleted
        ActivityLogger::log('users', 'user.deleted', 'x', $this->admin, null, ['deleted_email' => 'gone@example.test']);
        // No wording for this action, so no email
        ActivityLogger::log('store', 'store.product_created', 'x', $this->admin);
        // A teacher is sent to a page they may open, and is not shown who did it
        ActivityLogger::log('users', 'user.updated', 'Updated user x', $this->admin, $this->teacher);
        app(MailOutbox::class)->run();

        $mails = $this->outgoing();
        $this->assertSame(['gone@example.test', $this->teacher->email], array_map(fn (Email $m) => $m->getTo()[0]->getAddress(), $mails));
        $this->assertStringContainsString('href="'.url('/profile').'"', $mails[1]->getHtmlBody());
        $this->assertStringNotContainsString($this->admin->email, $mails[1]->getHtmlBody());
        $this->assertStringNotContainsString('user.updated', $mails[1]->getHtmlBody());
    }

    public function test_language_is_remembered_and_the_site_works_before_the_database_update(): void
    {
        $this->actingAs($this->teacher)->post('/locale', ['locale' => 'en'])->assertRedirect();
        $this->assertSame('en', $this->teacher->fresh()->locale);

        Schema::table('users', fn ($table) => $table->dropColumn('locale'));
        $teacher = $this->teacher->fresh();
        $this->actingAs($teacher)->post('/locale', ['locale' => 'ar'])->assertRedirect();
        $this->actingAs($teacher)->get('/dashboard')->assertOk();
        $teacher->sendPasswordResetNotification('t');
        $this->assertCount(1, $this->outgoing());
        $this->broadcast()->assertSessionHas('success');
    }

    public function test_every_known_event_has_a_complete_message_in_both_languages(): void
    {
        $copy = (new \ReflectionClassConstant(\App\Services\EmailNotificationService::class, 'COPY'))->getValue();

        foreach ($copy as $action => $texts) {
            $this->assertCount(4, array_filter($texts), $action);
        }
    }
}
