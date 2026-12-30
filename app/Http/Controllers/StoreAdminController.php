<?php

namespace App\Http\Controllers;

use App\Models\StoreCategory;
use App\Models\StoreOrder;
use App\Models\StoreProduct;
use App\Services\ActivityLogger;
use App\Services\MailOutbox;
use App\Services\PrivateFileStorage;
use App\Services\R2StorageService;
use App\Support\Words;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class StoreAdminController extends Controller
{
    public function __construct(private readonly R2StorageService $r2) {}

    public function manage(Request $request): Response
    {
        $search = trim((string) $request->input('search'));
        $categories = StoreCategory::query()
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $products = StoreProduct::query()
            ->with('category:id,name_ar,name_en')
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('title_ar', 'like', Words::like($search))
                ->orWhere('title_en', 'like', Words::like($search))))
            ->orderBy('sort_order')
            ->latest('id')
            ->get()
            ->makeVisible(['file_url', 'file_path', 'file_disk', 'second_file']);

        $hasCloudStorage = $this->r2->isConfigured();

        return Inertia::render('Store/Manage', [
            'categories' => $categories,
            'products' => $products,
            'filters' => ['search' => $search],
            'hasCloudStorage' => $hasCloudStorage,
            'canAddSecondCopy' => StoreProduct::secondCopyReady(),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:140'],
            'name_en' => ['nullable', 'string', 'max:140'],
            'description_ar' => ['nullable', 'string', 'max:300'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $baseSlug = Str::slug(($data['name_en'] ?? null) ?: $data['name_ar']) ?: 'category';
        $slug = $baseSlug;
        $i = 1;
        while (StoreCategory::where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$i++;
        }

        $cat = StoreCategory::create([
            'slug' => $slug,
            'name_ar' => $data['name_ar'],
            'name_en' => ($data['name_en'] ?? null) ?: $data['name_ar'],
            'description_ar' => $data['description_ar'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => true,
        ]);

        ActivityLogger::log(
            category: 'store',
            action: 'store.category_created',
            description: "Created store category: {$cat->name_ar}",
            actor: $request->user(),
            target: $cat,
            request: $request,
        );

        return back()->with('added', $cat->id)->with('success', app()->getLocale() === 'ar'
            ? 'تمت إضافة التصنيف بنجاح.'
            : 'Category created successfully.');
    }

    public function destroyCategory(Request $request, StoreCategory $category): RedirectResponse
    {
        $name = $category->name_ar;
        $category->delete();

        ActivityLogger::log(
            category: 'store',
            action: 'store.category_deleted',
            description: "Deleted store category: {$name}",
            actor: $request->user(),
            request: $request,
        );

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم حذف التصنيف.'
            : 'Category deleted.');
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $data = $this->validateProduct($request, false);

        $baseSlug = Str::slug(($data['title_en'] ?? null) ?: $data['title_ar']) ?: 'product';
        $slug = $baseSlug;
        $i = 1;
        while (StoreProduct::where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$i++;
        }

        $payload = $this->buildProductPayload($request, $data, $slug);
        $product = StoreProduct::create($payload);

        ActivityLogger::log(
            category: 'store',
            action: 'store.product_created',
            description: "Created store product: {$product->title_ar}",
            actor: $request->user(),
            target: $product,
            request: $request,
        );

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تمت إضافة المنتج إلى المتجر بنجاح.'
            : 'Product added to store successfully.');
    }

    public function updateProduct(Request $request, StoreProduct $product): RedirectResponse
    {
        $data = $this->validateProduct($request, true);
        $payload = $this->buildProductPayload($request, $data, $product->slug, $product);

        $oldCopy = $product->second_file['path'] ?? null;
        $product->update($payload);
        if ($oldCopy && $oldCopy !== ($product->second_file['path'] ?? null)) {
            app(PrivateFileStorage::class)->delete($oldCopy);
        }

        ActivityLogger::log(
            category: 'store',
            action: 'store.product_updated',
            description: "Updated store product: {$product->title_ar}",
            actor: $request->user(),
            target: $product,
            request: $request,
        );

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم تحديث بيانات المنتج بنجاح.'
            : 'Product updated successfully.');
    }

    public function toggleProduct(Request $request, StoreProduct $product): RedirectResponse
    {
        $product->update(['is_active' => ! $product->is_active]);

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم تحديث حالة ظهور المنتج.'
            : 'Product visibility updated.');
    }

    public function destroyProduct(Request $request, StoreProduct $product): RedirectResponse
    {
        $title = $product->title_ar;
        if ($product->file_source === StoreProduct::SOURCE_UPLOAD && $product->file_path) {
            try {
                if (($product->file_disk ?: 'local') === 'r2') {
                    $this->r2->deleteObject($product->file_path);
                } elseif ($product->file_disk !== 'samples') {
                    Storage::disk($product->file_disk ?: 'local')->delete($product->file_path);
                }
            } catch (\Throwable) {
            }
        }
        app(PrivateFileStorage::class)->delete($product->second_file['path'] ?? null);
        $product->delete();

        ActivityLogger::log(
            category: 'store',
            action: 'store.product_deleted',
            description: "Deleted store product: {$title}",
            actor: $request->user(),
            request: $request,
        );

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم حذف المنتج من المتجر.'
            : 'Product deleted.');
    }

    public function orders(Request $request): Response
    {
        $status = (string) $request->string('status', 'all');
        $search = trim((string) $request->string('search', ''));

        $query = StoreOrder::query()
            ->with('product:id,slug,title_ar,title_en')
            ->latest();

        if (in_array($status, [StoreOrder::STATUS_PAID, StoreOrder::STATUS_PENDING, StoreOrder::STATUS_FAILED], true)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', Words::like($search))
                    ->orWhere('buyer_name', 'like', Words::like($search))
                    ->orWhere('buyer_email', 'like', Words::like($search))
                    ->orWhere('buyer_phone', 'like', Words::like($search))
                    ->orWhere('gateway_reference', 'like', Words::like($search));
            });
        }

        $orders = $query->paginate(20)->withQueryString();

        $stats = [
            'all' => StoreOrder::count(),
            'paid' => StoreOrder::where('status', StoreOrder::STATUS_PAID)->count(),
            'pending' => StoreOrder::where('status', StoreOrder::STATUS_PENDING)->count(),
            'failed' => StoreOrder::where('status', StoreOrder::STATUS_FAILED)->count(),
            'revenue' => round((float) StoreOrder::where('status', StoreOrder::STATUS_PAID)->sum('total'), 2),
        ];

        return Inertia::render('Store/Orders', [
            'orders' => $orders,
            'stats' => $stats,
            'filters' => [
                'status' => $status,
                'search' => $search,
            ],
        ]);
    }

    public function resendEmail(StoreOrder $order): RedirectResponse
    {
        $isAr = app()->getLocale() === 'ar';

        if ($order->status !== StoreOrder::STATUS_PAID) {
            return back()->with('error', $isAr ? 'لا يمكن إرسال رابط التحميل لطلب غير مدفوع.' : 'Cannot send download link for unpaid order.');
        }

        return app(MailOutbox::class)->sendNow($order->mailRecipient(), $order->deliveryMessage())
            ? back()->with('success', $isAr ? 'تمت إعادة إرسال رابط التحميل إلى بريد المشتري.' : 'Download link resent to buyer email.')
            : back()->with('error', $isAr ? 'تعذر إرسال البريد الإلكتروني حالياً.' : 'Failed to send email right now.');
    }

    public function resetDownloads(StoreOrder $order): RedirectResponse
    {
        $order->update(['download_count' => 0]);

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم تصفير عداد التحميل لهذا الطلب بنجاح.'
            : 'Download counter reset for this order.');
    }

    public function markPaid(Request $request, StoreOrder $order): RedirectResponse
    {
        if ($order->status !== StoreOrder::STATUS_PAID) {
            $order->update([
                'status' => StoreOrder::STATUS_PAID,
                'paid_at' => now(),
                'gateway_reference' => $order->gateway_reference ?: 'MANUAL-ADMIN',
            ]);
            $order->product?->increment('sales_count');

            rescue(fn () => app(MailOutbox::class)->queue([$order->mailRecipient()], $order->deliveryMessage()));

            ActivityLogger::log(
                category: 'store',
                action: 'store.order_marked_paid',
                description: "Admin marked store order {$order->order_number} as paid",
                actor: $request->user(),
                target: $order,
                request: $request,
            );
        }

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم تأكيد سداد الطلب وإرسال رابط التحميل للمشتري.'
            : 'Order marked as paid and delivery email sent.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateProduct(Request $request, bool $isUpdate): array
    {
        return $request->validate([
            'category_id' => ['nullable', 'exists:store_categories,id'],
            'title_ar' => ['required', 'string', 'max:200'],
            'title_en' => ['nullable', 'string', 'max:200'],
            'summary_ar' => ['nullable', 'string', 'max:300'],
            'summary_en' => ['nullable', 'string', 'max:300'],
            'description_ar' => ['nullable', 'string', 'max:5000'],
            'description_en' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999'],
            'compare_at_price' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'cover_image_url' => ['nullable', 'string', 'max:500'],
            'preview_url' => ['nullable', 'string', 'max:500'],
            'file_source' => ['required', 'in:upload,external'],
            'file_url' => ['nullable', 'required_if:file_source,external', 'url', 'max:1000'],
            'file_upload' => [
                'nullable',
                'file',
                'mimes:pptx,ppt,pdf,zip,rar,docx,doc,xlsx,xls',
                'max:51200',
            ],
            'r2_file_key' => ['nullable', 'string', 'max:500'],
            'r2_file_name' => ['nullable', 'string', 'max:255'],
            'file_format' => ['nullable', 'string', 'max:40'],
            'has_second' => ['boolean'],
            'second_source' => ['nullable', 'required_if_accepted:has_second', 'in:upload,external'],
            'second_url' => ['nullable', 'url:http,https', 'max:1000'],
            'second_upload' => ['nullable', 'file', 'mimes:pptx,ppt,pdf,zip,rar,docx,doc,xlsx,xls', 'max:51200'],
            'second_r2_key' => ['nullable', 'string', 'max:500'],
            'second_r2_name' => ['nullable', 'string', 'max:255'],
            'second_format' => ['nullable', 'string', 'max:20'],
            'max_downloads' => ['required', 'integer', 'min:1', 'max:100'],
            'is_active' => ['required', 'boolean'],
            'is_featured' => ['required', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function buildProductPayload(Request $request, array $data, string $slug, ?StoreProduct $existing = null): array
    {
        $payload = [
            'category_id' => ($data['category_id'] ?? null) ?: null,
            'slug' => $slug,
            'title_ar' => $data['title_ar'],
            'title_en' => ($data['title_en'] ?? null) ?: $data['title_ar'],
            'summary_ar' => $data['summary_ar'] ?? null,
            'summary_en' => $data['summary_en'] ?? null,
            'description_ar' => $data['description_ar'] ?? null,
            'description_en' => $data['description_en'] ?? null,
            'price' => $data['price'],
            'compare_at_price' => ($data['compare_at_price'] ?? null) ?: null,
            'currency' => 'SAR',
            'cover_image_url' => $data['cover_image_url'] ?? null,
            'preview_url' => $data['preview_url'] ?? null,
            'file_source' => $data['file_source'],
            'file_format' => ($data['file_format'] ?? null) ?: ($existing?->file_format ?: 'PPTX'),
            'max_downloads' => (int) $data['max_downloads'],
            'is_active' => (bool) $data['is_active'],
            'is_featured' => (bool) $data['is_featured'],
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ];

        // First, so a mistake in the second copy stops before the first file is replaced
        if (StoreProduct::secondCopyReady() && array_key_exists('has_second', $data)) {
            $payload['second_file'] = $this->secondFile($request, $data, $existing);
        }

        if ($data['file_source'] === StoreProduct::SOURCE_EXTERNAL) {
            $payload['file_url'] = $data['file_url'] ?? $existing?->file_url;
        } elseif (! empty($data['r2_file_key'])) {
            app(PrivateFileStorage::class)->assertDirectKey($data['r2_file_key'], 'store-products', 'file_upload');
            if ($existing && $existing->file_path && $existing->file_disk === 'r2') {
                try {
                    $this->r2->deleteObject($existing->file_path);
                } catch (\Throwable) {
                }
            }
            $payload['file_disk'] = 'r2';
            $payload['file_path'] = $data['r2_file_key'];
            $payload['file_name'] = ($data['r2_file_name'] ?? null) ?: basename($data['r2_file_key']);
            $payload['file_format'] = strtoupper(pathinfo($payload['file_name'], PATHINFO_EXTENSION) ?: 'PPTX');
        } elseif ($request->hasFile('file_upload')) {
            $file = $request->file('file_upload');
            $useR2 = $this->r2->isConfigured();
            $disk = $useR2 ? 'r2' : 'local';

            if (! $useR2 && ! is_writable(storage_path('app'))) {
                throw ValidationException::withMessages([
                    'file_upload' => app()->getLocale() === 'ar'
                        ? 'استضافة Vercel لا تسمح بحفظ الملفات المرفوعة محلياً. استخدم خيار «رابط ملف خارجي آمن» (مثل Google Drive) الآن، أو اربط تخزين Cloudflare R2 في إعدادات Vercel.'
                        : 'Vercel does not allow local file storage. Use "External File URL" (e.g. Google Drive) now, or connect Cloudflare R2 in Vercel settings.',
                ]);
            }

            try {
                if ($useR2) {
                    $ext = $file->getClientOriginalExtension() ?: 'bin';
                    $storedPath = 'store-products/'.date('Y/m').'/'.Str::uuid().'.'.$ext;
                    $contents = file_get_contents($file->getRealPath());
                    $mime = $file->getMimeType() ?: 'application/octet-stream';
                    if ($contents === false || ! $this->r2->putObject($storedPath, $contents, $mime)) {
                        throw new \RuntimeException('Failed to upload file to Cloudflare R2.');
                    }
                } else {
                    $storedPath = $file->store('store-products', 'local');
                    if (! $storedPath) {
                        throw new \RuntimeException('Failed to store uploaded file.');
                    }
                }
            } catch (\Throwable) {
                throw ValidationException::withMessages([
                    'file_upload' => app()->getLocale() === 'ar'
                        ? 'تعذر رفع الملف إلى وحدة التخزين. تأكد أن صلاحية التوكن في Cloudflare R2 هي (Object Read & Write) أو استخدم «رابط ملف خارجي آمن».'
                        : 'Could not upload file to storage. Ensure your R2 API token has Object Read & Write permission, or use External File URL.',
                ]);
            }

            if ($existing && $existing->file_path && $existing->file_disk) {
                try {
                    if ($existing->file_disk === 'r2') {
                        $this->r2->deleteObject($existing->file_path);
                    } elseif ($existing->file_disk !== 'samples') {
                        Storage::disk($existing->file_disk)->delete($existing->file_path);
                    }
                } catch (\Throwable) {
                }
            }

            $payload['file_disk'] = $disk;
            $payload['file_path'] = $storedPath;
            $payload['file_name'] = $file->getClientOriginalName();
            $payload['file_format'] = strtoupper($file->getClientOriginalExtension() ?: 'PPTX');
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string>|null
     */
    private function secondFile(Request $request, array $data, ?StoreProduct $existing): ?array
    {
        if (! $data['has_second']) {
            return null;
        }

        if ($data['second_source'] === StoreProduct::SOURCE_EXTERNAL) {
            if (empty($data['second_url'])) {
                throw ValidationException::withMessages(['second_url' => 'أضف رابط النسخة الثانية.']);
            }

            return ['format' => strtoupper(trim((string) ($data['second_format'] ?? ''))) ?: 'PDF', 'url' => $data['second_url']];
        }

        $files = app(PrivateFileStorage::class);
        if (! empty($data['second_r2_key'])) {
            $path = $files->fromDirectUpload($data['second_r2_key'], 'store-products', 'second_upload');
            $name = ($data['second_r2_name'] ?? null) ?: basename($path);
        } elseif ($request->hasFile('second_upload')) {
            $path = $files->store($request->file('second_upload'), 'store-products', 'second_upload');
            $name = $request->file('second_upload')->getClientOriginalName();
        } elseif (! empty($existing?->second_file['path'])) {
            return $existing->second_file;
        } else {
            throw ValidationException::withMessages(['second_upload' => 'اختر ملف النسخة الثانية.']);
        }

        return ['format' => strtoupper(pathinfo($path, PATHINFO_EXTENSION)), 'path' => $path, 'name' => $name];
    }
}
