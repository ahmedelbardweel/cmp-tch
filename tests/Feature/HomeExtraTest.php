<?php

namespace Tests\Feature;

use App\Models\LandingSetting;
use App\Models\Role;
use App\Models\TeacherReview;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomeExtraTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_visitor_writes_an_opinion_that_waits_for_the_admin(): void
    {
        $this->seed([RolesAndPermissionsSeeder::class]);
        $opinion = ['author_name' => 'زائر', 'author_title' => '', 'rating' => 4, 'content' => 'ملفات مرتبة وسهلة الاستخدام.', 'status' => 'approved'];

        $this->post('/reviews', [...$opinion, 'author_name' => ''])->assertSessionHasErrors('author_name');
        $this->post('/reviews', [...$opinion, 'website' => 'https://spam.test'])->assertSessionHasNoErrors();
        $this->assertSame(0, TeacherReview::count());

        $this->post('/reviews', $opinion)->assertSessionHasNoErrors();
        $review = TeacherReview::sole();
        $this->assertSame([TeacherReview::STATUS_PENDING, null, 4], [$review->status, $review->user_id, $review->rating]);
        Cache::flush();
        $this->get('/')->assertInertia(fn (Assert $page) => $page->has('reviews', 0));

        // Someone signed in writes under their own name, once
        $teacher = User::factory()->create(['role_id' => Role::where('slug', Role::TEACHER)->value('id'), 'is_active' => true]);
        $this->actingAs($teacher)->post('/reviews', $opinion);
        $this->actingAs($teacher)->post('/reviews', $opinion);
        $this->assertSame([$teacher->name], TeacherReview::where('user_id', $teacher->id)->pluck('author_name')->all());
    }

    public function test_an_uploaded_video_is_shown_and_removed_with_its_row(): void
    {
        Storage::fake('local');
        $this->seed([RolesAndPermissionsSeeder::class]);
        $role = fn (string $slug) => User::factory()->create(['role_id' => Role::where('slug', $slug)->value('id'), 'is_active' => true, 'email_verified_at' => now()]);
        $video = fn () => ['video' => UploadedFile::fake()->create('intro.mp4', 20, 'video/mp4')];
        $this->actingAs($role(Role::TEACHER))->postJson('/landing-management/video', $video())->assertForbidden();

        $this->actingAs($role(Role::ADMIN))->postJson('/landing-management/video', ['video' => UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')])->assertUnprocessable();
        $url = $this->postJson('/landing-management/video', $video())->assertOk()->json('url');
        $file = 'public-media/'.Str::after($url, '/media/');
        Storage::disk('local')->assertExists($file);

        $form = Arr::except(array_filter(LandingSetting::current()->toArray(), fn ($value) => $value !== null), ['id', 'created_at', 'updated_at']);
        $save = fn (array $videos) => $this->put('/landing-management', [...$form, 'home_extra' => ['show_video' => true, 'videos' => $videos]]);
        $save([['title' => 'x', 'url' => '/media/../../.env']])->assertSessionHasErrors('home_extra.videos.0.url');
        $save([['title' => 'x', 'url' => $url, 'device' => 'watch']])->assertSessionHasErrors('home_extra.videos.0.device');
        $save([['title' => 'تعريف', 'url' => $url, 'device' => 'phone']])->assertSessionHasNoErrors();
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('landing.home_extra.videos.0.url', $url)->where('landing.home_extra.videos.0.device', 'phone'));
        $this->get($url)->assertOk();

        $save([])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($file);
    }

    public function test_the_admin_chooses_the_videos_and_the_app_links(): void
    {
        $this->seed([RolesAndPermissionsSeeder::class]);
        $admin = User::factory()->create(['role_id' => Role::where('slug', Role::ADMIN)->value('id'), 'is_active' => true, 'email_verified_at' => now()]);
        $form = Arr::except(array_filter(LandingSetting::current()->toArray(), fn ($value) => $value !== null), ['id', 'created_at', 'updated_at']);
        $extra = ['show_video' => true, 'videos' => [['title' => 'ابدأ من هنا', 'url' => 'https://youtu.be/abcdefghijk']], 'show_app' => true, 'app_google' => 'https://play.google.com/store/apps/details?id=a.b'];

        $this->actingAs($admin)->put('/landing-management', [...$form, 'home_extra' => [...$extra, 'videos' => [['title' => 'x', 'url' => 'https://example.test/v']], 'app_google' => 'javascript:alert(1)']])
            ->assertSessionHasErrors(['home_extra.videos.0.url', 'home_extra.app_google']);
        $this->put('/landing-management', [...$form, 'home_extra' => $extra])->assertSessionHasNoErrors();

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('landing.home_extra.videos.0.url', 'https://youtu.be/abcdefghijk')
            ->where('landing.home_extra.app_google', $extra['app_google']));
    }
}
