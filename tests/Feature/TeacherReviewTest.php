<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\TeacherReview;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_submits_review_and_admin_approves_it_for_landing_page(): void
    {
        $this->seed([RolesAndPermissionsSeeder::class]);

        $admin = User::factory()->create([
            'role_id' => Role::where('slug', Role::ADMIN)->firstOrFail()->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $teacher = User::factory()->create([
            'role_id' => Role::where('slug', Role::TEACHER)->firstOrFail()->id,
            'name' => 'أ. خالد السبيعي',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $teacherHeaders = ['X-Device-ID' => 'teacher-rev-001'];
        $adminHeaders = ['X-Device-ID' => 'admin-rev-001'];

        // Teacher submits review -> saved as pending
        $this->actingAs($teacher)->withHeaders($teacherHeaders)->post('/my-review', [
            'author_title' => 'معلم مهارات رقمية — المرحلة المتوسطة',
            'rating' => 5,
            'content' => 'منصة رائعة ومنظمة جداً وتوفر عليّ الكثير من الوقت في التحضير.',
        ])->assertRedirect();

        $review = TeacherReview::where('user_id', $teacher->id)->firstOrFail();
        $this->assertEquals(TeacherReview::STATUS_PENDING, $review->status);

        // Teacher cannot access admin reviews management
        $this->actingAs($teacher)->withHeaders($teacherHeaders)->get('/reviews-management')->assertForbidden();

        // Admin approves review
        $this->actingAs($admin)->withHeaders($adminHeaders)->get('/reviews-management')->assertOk();
        $this->actingAs($admin)->withHeaders($adminHeaders)
            ->patch("/reviews-management/{$review->id}/status", ['status' => 'approved'])
            ->assertRedirect();

        $review->refresh();
        $this->assertEquals(TeacherReview::STATUS_APPROVED, $review->status);
        $this->assertNotNull($review->approved_at);

        // Landing page loads successfully and includes the approved review
        $this->get('/')->assertOk()->assertSee(json_encode('أ. خالد السبيعي'), false);
    }
}
