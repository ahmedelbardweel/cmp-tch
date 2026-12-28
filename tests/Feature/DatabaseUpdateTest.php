<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\EducationalSystemSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class DatabaseUpdateTest extends TestCase
{
    use DatabaseMigrations;

    private const CHANGE = '2026_12_28_010001_simplify_content_experience';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, EducationalSystemSeeder::class]);
    }

    private function signIn(string $role): void
    {
        $user = User::factory()->create([
            'role_id' => Role::where('slug', $role)->value('id'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $this->actingAs($user)->withHeaders(['X-Device-ID' => "device-{$user->id}"]);
    }

    /** The database as it was before the latest version */
    private function goBack(): void
    {
        $migration = require database_path('migrations/'.self::CHANGE.'.php');
        $migration->down();
        DB::table('migrations')->where('migration', self::CHANGE)->delete();
    }

    public function test_an_admin_updates_an_old_database_from_the_site(): void
    {
        $this->goBack();
        $this->assertFalse(Schema::hasTable('teacher_subjects'));
        $users = User::count();
        $this->signIn('admin');

        $this->get('/dashboard')->assertInertia(fn (Page $p) => $p->where('needsUpdate', true));
        $this->get('/system/update')->assertInertia(fn (Page $p) => $p->component('System/Update')->where('pending', [self::CHANGE]));
        $this->post('/system/update')->assertRedirect()->assertSessionHas('success');

        $this->assertTrue(Schema::hasTable('teacher_subjects'));
        $this->assertTrue(Schema::hasColumn('content_items', 'review_note'));
        $this->assertSame($users + 1, User::count());
        $this->assertSame(1, ActivityLog::where('action', 'system.updated')->count());
        $this->get('/dashboard')->assertInertia(fn (Page $p) => $p->where('needsUpdate', false));

        // Pressing again changes nothing
        $this->post('/system/update')->assertSessionHas('success');
        $this->assertSame(1, ActivityLog::where('action', 'system.updated')->count());

        $this->signIn('teacher');
        $this->get('/library')->assertOk();
    }

    public function test_an_update_that_stopped_half_way_can_be_repeated(): void
    {
        $this->goBack();
        Schema::table('content_items', fn ($table) => $table->text('review_note')->nullable());
        $this->signIn('admin');

        $this->post('/system/update')->assertSessionHas('success');
        $this->assertTrue(Schema::hasTable('teacher_subjects'));
    }

    public function test_nobody_else_can_open_or_run_it(): void
    {
        $this->goBack();
        $this->get('/system/update')->assertRedirect('/login');

        foreach (['teacher', 'content_manager'] as $role) {
            $this->signIn($role);
            $this->get('/system/update')->assertForbidden();
            $this->post('/system/update')->assertForbidden();
            $this->get('/dashboard')->assertInertia(fn (Page $p) => $role === 'teacher'
                ? $p->component('TeacherHome')->missing('needsUpdate')
                : $p->where('needsUpdate', false));
        }

        $this->assertFalse(Schema::hasTable('teacher_subjects'));

        // Leave a complete database for the rollback after the test
        $this->artisan('migrate', ['--force' => true]);
    }
}
