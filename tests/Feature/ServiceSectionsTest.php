<?php

namespace Tests\Feature;

use App\Models\ContentType;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\ServicesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceSectionsTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role_id' => Role::where('slug', $role)->firstOrFail()->id, 'is_active' => true, 'email_verified_at' => now()]);
    }

    public function test_every_service_of_the_list_has_a_known_section(): void
    {
        $this->seed(ServicesSeeder::class);

        $this->assertEmpty(ContentType::pluck('category')->unique()->diff(ContentType::CATEGORIES)->all());
        $this->assertEmpty(array_diff(ContentType::CATEGORIES, ContentType::pluck('category')->all()));
    }

    public function test_the_update_moves_only_what_an_admin_did_not_move(): void
    {
        $this->seed(ServicesSeeder::class);
        ContentType::where('slug', 'online-homework')->update(['category' => 'exams']);
        ContentType::where('slug', 'weekly-plan')->update(['category' => 'plans']);
        ContentType::where('slug', 'remedial')->update(['category' => 'records']);
        $migration = require database_path('migrations/2026_12_31_020001_give_services_their_sections.php');

        $migration->up();
        $migration->up();

        $this->assertSame('homework', ContentType::firstWhere('slug', 'online-homework')->category);
        $this->assertSame('booklets', ContentType::firstWhere('slug', 'weekly-plan')->category);
        $this->assertSame('records', ContentType::firstWhere('slug', 'remedial')->category);
        $this->assertSame('exams', ContentType::firstWhere('slug', 'final-exam')->category);
    }

    public function test_an_admin_puts_a_service_in_a_section_and_a_teacher_cannot(): void
    {
        $this->seed([RolesAndPermissionsSeeder::class, ServicesSeeder::class]);
        $service = ContentType::firstWhere('slug', 'summary');
        $headers = ['X-Device-ID' => 'sections-001'];

        $this->actingAs($this->user(Role::TEACHER))->withHeaders($headers)->patch("/edu/services/{$service->id}", ['category' => 'exams'])->assertForbidden();
        $this->assertSame('booklets', $service->fresh()->category);

        $this->actingAs($this->user(Role::ADMIN))->withHeaders($headers);
        $this->patch("/edu/services/{$service->id}", ['category' => 'exams'])->assertSessionHasNoErrors();
        $this->assertSame('exams', $service->fresh()->category);
        $this->patch("/edu/services/{$service->id}", ['category' => 'nothing'])->assertSessionHasErrors('category');
        $this->patch("/edu/services/{$service->id}", ['category' => ''])->assertSessionHasNoErrors();
        $this->assertNull($service->fresh()->category);

        $this->post('/edu/taxonomy', ['kind' => 'content_type', 'name_ar' => 'اختبار عملي', 'category' => 'exams'])->assertSessionHasNoErrors();
        $this->assertSame('exams', ContentType::firstWhere('name_ar', 'اختبار عملي')->category);
    }
}
