<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AvatarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function teacher(): User
    {
        return User::factory()->create(['role_id' => Role::where('slug', Role::TEACHER)->value('id'), 'is_active' => true, 'email_verified_at' => now()]);
    }

    private function register(string $email, string $phone, array $extra = [])
    {
        DB::table('email_registration_otps')->insert(['email' => $email, 'code_hash' => Hash::make('123456'), 'attempts' => 0, 'expires_at' => now()->addMinutes(5), 'created_at' => now()]);

        return $this->post('/register/otp/verify', ['name' => 'معلم', 'email' => $email, 'phone' => $phone, 'password' => 'password123', 'password_confirmation' => 'password123', 'otp' => '123456', ...$extra]);
    }

    public function test_a_photo_can_be_added_while_signing_up_but_is_not_required(): void
    {
        $this->register('a@example.com', '0551234567', ['avatar_file' => UploadedFile::fake()->image('me.jpg', 400, 400)])->assertRedirect('/dashboard');
        $url = User::where('email', 'a@example.com')->firstOrFail()->avatarUrl();
        $this->get($url)->assertOk();

        auth()->logout();
        $this->register('b@example.com', '0551234568')->assertRedirect('/dashboard');
        $this->assertNull(User::where('email', 'b@example.com')->firstOrFail()->avatarUrl());
    }

    public function test_a_person_changes_and_removes_their_own_photo(): void
    {
        $user = $this->teacher();
        $as = fn () => $this->actingAs($user->fresh())->withHeaders(['X-Device-ID' => 'avatar-1']);
        $files = fn () => Storage::disk('local')->allFiles('public-media');

        $as()->post('/profile/avatar', ['avatar_file' => UploadedFile::fake()->create('x.pdf', 5, 'application/pdf')])->assertSessionHasErrors('avatar_file');
        $as()->post('/profile/avatar', ['avatar_file' => UploadedFile::fake()->image('1.jpg')])->assertSessionHasNoErrors();
        $first = $user->fresh()->avatarUrl();
        $as()->get('/profile')->assertInertia(fn ($page) => $page->where('auth.user.avatar_url', $first)->where('auth.user.can_add_avatar', true)->missing('auth.user.avatar_path'));

        $as()->post('/profile/avatar', ['avatar_file' => UploadedFile::fake()->image('2.png')])->assertSessionHasNoErrors();
        $this->assertNotSame($first, $user->fresh()->avatarUrl());
        $this->assertCount(1, $files());

        $as()->delete('/profile/avatar')->assertSessionHas('success');
        $this->assertNull($user->fresh()->avatarUrl());
        $this->assertCount(0, $files());

        $as()->post('/profile/avatar', ['avatar_file' => UploadedFile::fake()->image('3.jpg')]);
        $user->fresh()->delete();
        $this->assertCount(0, $files());
    }

    public function test_everything_works_before_the_column_exists(): void
    {
        Schema::table('users', fn ($t) => $t->dropColumn('avatar_path'));

        $this->get('/register')->assertInertia(fn ($page) => $page->where('canAddAvatar', false));
        $this->register('c@example.com', '0551234569', ['avatar_file' => UploadedFile::fake()->image('me.jpg')])->assertRedirect('/dashboard');

        $user = User::where('email', 'c@example.com')->firstOrFail();
        $as = fn () => $this->actingAs($user)->withHeaders(['X-Device-ID' => 'avatar-2']);
        $as()->get('/profile')->assertInertia(fn ($page) => $page->where('auth.user.can_add_avatar', false)->where('auth.user.avatar_url', null));
        $as()->post('/profile/avatar', ['avatar_file' => UploadedFile::fake()->image('1.jpg')])->assertSessionHas('error');
        $as()->delete('/profile/avatar')->assertRedirect();
        $user->delete();
        $this->assertDatabaseMissing('users', ['email' => 'c@example.com']);
    }
}
