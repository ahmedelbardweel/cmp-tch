<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\StoreOrder;
use App\Models\StoreProduct;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class StoreSwitchTest extends TestCase
{
    use RefreshDatabase;

    private function person(string $role): User
    {
        return User::factory()->create(['role_id' => Role::where('slug', $role)->value('id'), 'is_active' => true, 'email_verified_at' => now()]);
    }

    public function test_an_admin_hides_the_store_from_everyone_and_opens_it_again(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = $this->person(Role::ADMIN);
        $teacher = $this->person(Role::TEACHER);
        $product = StoreProduct::create(['slug' => 'python', 'title_ar' => 'حقيبة بايثون', 'price' => 49, 'file_source' => 'external', 'file_url' => 'https://example.test/python.pptx', 'file_format' => 'PPTX', 'max_downloads' => 3, 'is_active' => true]);
        $order = StoreOrder::create([
            'order_number' => 'STR-1', 'product_id' => $product->id, 'user_id' => $teacher->id, 'buyer_name' => 'سارة', 'buyer_email' => $teacher->email, 'buyer_phone' => '0500000000',
            'subtotal' => 49, 'total' => 49, 'status' => 'paid', 'download_token' => str()->random(40), 'max_downloads' => 3,
        ]);
        $asks = fn ($faqs) => collect($faqs)->contains(fn ($row) => str_contains($row['q_ar'], 'المتجر'));

        $this->get('/store')->assertOk();
        $this->get('/store/python')->assertOk();
        $this->get('/')->assertInertia(fn (Page $page) => $page->where('storeOpen', true)->has('products', 1)->where('landing.faqs', $asks));

        $this->actingAs($teacher)->get('/system/store')->assertForbidden();
        $this->put('/system/store', ['open' => false])->assertForbidden();
        $this->actingAs($admin)->get('/system/store')->assertInertia(fn (Page $page) => $page->component('System/Store')->where('storeOpen', true));
        $this->put('/system/store', ['open' => false])->assertSessionHas('success');

        // Hidden from the admin's own view of the site too, while the products can still be arranged
        $this->get('/store')->assertRedirect('/');
        $this->get('/store-management')->assertInertia(fn (Page $page) => $page->where('storeOpen', false)->has('products', 1));

        $this->getJson('/search?q=بايثون')->assertOk()->assertDontSee('store-management');

        $this->actingAs($teacher)->get('/store/python')->assertRedirect('/');
        $this->post("/store/{$product->id}/checkout", ['buyer_name' => 'سارة', 'buyer_email' => 'a@example.test', 'buyer_phone' => '0500000000'])->assertRedirect('/');
        $this->assertSame(1, StoreOrder::count());
        $this->getJson('/search?q=بايثون')->assertOk()->assertDontSee('/store/python');
        // A buyer still reaches the file
        $this->get('/my-purchases')->assertInertia(fn (Page $page) => $page->where('teacherMenu.has_purchases', true)->has('orders.data', 1));
        $this->get("/store/orders/{$order->download_token}")->assertOk();
        $this->get("/store/orders/{$order->download_token}/download")->assertRedirect('https://example.test/python.pptx');

        $this->app['auth']->logout();
        $this->get('/')->assertInertia(fn (Page $page) => $page->where('storeOpen', false)->has('products', 0)->where('landing.faqs', fn ($faqs) => ! $asks($faqs)));

        $this->actingAs($admin)->put('/system/store', ['open' => true]);
        $this->getJson('/search?q=بايثون')->assertOk()->assertSee('store-management');
        $this->get('/store/python')->assertOk();
        $this->get('/')->assertInertia(fn (Page $page) => $page->where('storeOpen', true)->has('products', 1));
    }
}
