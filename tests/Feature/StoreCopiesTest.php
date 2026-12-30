<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\StoreOrder;
use App\Models\StoreProduct;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class StoreCopiesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Storage::fake('local');
        $admin = User::factory()->create(['role_id' => Role::where('slug', Role::ADMIN)->value('id'), 'is_active' => true, 'email_verified_at' => now()]);
        $this->actingAs($admin)->withHeaders(['X-Device-ID' => 'store-admin']);
    }

    private function fields(array $with = []): array
    {
        return [
            'title_ar' => 'حقيبة بايثون', 'price' => 49, 'file_source' => 'external', 'file_url' => 'https://example.test/python.pptx', 'file_format' => 'PPTX',
            'max_downloads' => 3, 'is_active' => true, 'is_featured' => false, ...$with,
        ];
    }

    private function save(array $with = []): StoreProduct
    {
        $this->post('/store-management/products', $this->fields($with))->assertSessionHasNoErrors();

        return StoreProduct::latest('id')->firstOrFail();
    }

    private function order(StoreProduct $product, array $with = []): StoreOrder
    {
        return StoreOrder::create([
            'order_number' => 'STR-'.uniqid(), 'product_id' => $product->id, 'buyer_name' => 'سارة', 'buyer_email' => 'sara@example.test', 'buyer_phone' => '0500000000',
            'subtotal' => 49, 'total' => 49, 'status' => 'paid', 'download_token' => str()->random(40), 'max_downloads' => 3, ...$with,
        ]);
    }

    public function test_a_buyer_downloads_both_copies_and_both_count(): void
    {
        $product = $this->save(['has_second' => true, 'second_source' => 'upload', 'second_upload' => UploadedFile::fake()->create('python.pdf', 20, 'application/pdf')]);
        $this->assertSame(['PPTX', 'PDF'], $product->formats);
        Storage::disk('local')->assertExists(substr($product->second_file['path'], 6));

        $order = $this->order($product);
        $url = "/store/orders/{$order->download_token}";
        $this->get($url)->assertInertia(fn (Page $page) => $page->where('order.product.formats', ['PPTX', 'PDF'])->missing('order.product.second_file')->missing('order.product.file_url'));
        $this->get("$url/download")->assertRedirect('https://example.test/python.pptx');
        $this->get("$url/download?copy=2")->assertOk()->assertDownload('python.pdf');
        $this->assertSame(2, $order->fresh()->download_count);

        $order->update(['download_count' => 3]);
        $this->get("$url/download?copy=2")->assertRedirect($url);
        $order->update(['status' => 'pending', 'download_count' => 0]);
        $this->get("$url/download?copy=2")->assertRedirect($url);
        $this->assertSame(0, $order->fresh()->download_count);
    }

    public function test_the_second_copy_is_kept_replaced_and_removed(): void
    {
        $this->post('/store-management/products', $this->fields(['has_second' => true, 'second_source' => 'upload']))->assertSessionHasErrors('second_upload');
        $this->post('/store-management/products', $this->fields(['has_second' => true, 'second_source' => 'external']))->assertSessionHasErrors('second_url');
        $this->assertSame(0, StoreProduct::count());

        $product = $this->save(['has_second' => true, 'second_source' => 'upload', 'second_upload' => UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')]);
        $path = substr($product->second_file['path'], 6);
        $put = fn (array $with) => $this->put("/store-management/products/{$product->id}", $this->fields($with))->assertSessionHasNoErrors();

        $put(['has_second' => true, 'second_source' => 'upload']);
        $this->assertSame('a.pdf', $product->fresh()->second_file['name']);
        Storage::disk('local')->assertExists($path);

        $put(['has_second' => true, 'second_source' => 'external', 'second_url' => 'https://example.test/b.pdf', 'second_format' => 'pdf']);
        $this->assertSame(['format' => 'PDF', 'url' => 'https://example.test/b.pdf'], $product->fresh()->second_file);
        Storage::disk('local')->assertMissing($path);
        $order = $this->order($product);
        $this->get("/store/orders/{$order->download_token}/download?copy=2")->assertRedirect('https://example.test/b.pdf');

        $put(['has_second' => false]);
        $this->assertNull($product->fresh()->second_file);
        $this->get("/store/orders/{$order->download_token}/download?copy=2")->assertRedirect("/store/orders/{$order->download_token}");
        $this->assertSame(1, $order->fresh()->download_count);
    }

    public function test_the_store_works_before_the_database_update(): void
    {
        Schema::table('store_products', fn ($table) => $table->dropColumn('second_file'));
        $product = $this->save(['has_second' => true, 'second_source' => 'external', 'second_url' => 'https://example.test/b.pdf']);
        $order = $this->order($product, ['user_id' => auth()->id()]);

        $this->get('/store-management')->assertOk()->assertInertia(fn (Page $page) => $page->where('canAddSecondCopy', false));
        $this->get('/store')->assertOk();
        $this->get("/store/{$product->slug}")->assertOk();
        $this->get('/my-purchases')->assertOk()->assertInertia(fn (Page $page) => $page->where('orders.data.0.product.formats', ['PPTX']));
        $this->get("/store/orders/{$order->download_token}/download")->assertRedirect('https://example.test/python.pptx');
        $this->put("/store-management/products/{$product->id}", $this->fields(['price' => 60]))->assertSessionHasNoErrors();
        $this->delete("/store-management/products/{$product->id}")->assertSessionHasNoErrors();
    }
}
