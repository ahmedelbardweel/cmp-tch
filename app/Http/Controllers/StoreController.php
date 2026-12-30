<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\PaymentGateway;
use App\Models\StoreCategory;
use App\Models\StoreOrder;
use App\Models\StoreProduct;
use App\Services\ActivityLogger;
use App\Services\MailOutbox;
use App\Services\PaylinkClient;
use App\Services\PrivateFileStorage;
use App\Services\R2StorageService;
use App\Support\Words;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class StoreController extends Controller
{
    public function __construct(
        private readonly R2StorageService $r2,
        private readonly PaylinkClient $paylink,
    ) {}

    public function index(Request $request): Response
    {
        $categorySlug = trim((string) $request->string('category', ''));
        $search = trim((string) $request->string('search', ''));

        $categories = StoreCategory::query()
            ->where('is_active', true)
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $query = StoreProduct::query()
            ->with('category:id,slug,name_ar,name_en')
            ->where('is_active', true);

        if ($categorySlug !== '') {
            $query->whereHas('category', fn ($q) => $q->where('slug', $categorySlug));
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title_ar', 'like', Words::like($search))
                    ->orWhere('title_en', 'like', Words::like($search))
                    ->orWhere('summary_ar', 'like', Words::like($search))
                    ->orWhere('summary_en', 'like', Words::like($search));
            });
        }

        $products = $query
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Store/Index', [
            'categories' => $categories,
            'products' => $products,
            'filters' => [
                'category' => $categorySlug,
                'search' => $search,
            ],
        ]);
    }

    public function show(string $slug): Response
    {
        $product = StoreProduct::query()
            ->with('category:id,slug,name_ar,name_en')
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $related = StoreProduct::query()
            ->with('category:id,slug,name_ar,name_en')
            ->where('is_active', true)
            ->where('id', '!=', $product->id)
            ->when($product->category_id, fn ($q) => $q->where('category_id', $product->category_id))
            ->orderBy('sort_order')
            ->limit(3)
            ->get();

        return Inertia::render('Store/Show', [
            'product' => $product,
            'related' => $related,
        ]);
    }

    public function checkout(Request $request, StoreProduct $product): SymfonyResponse
    {
        $isAr = app()->getLocale() === 'ar';

        if (! $product->is_active || ! $product->hasDeliverableFile()) {
            return back()->with('error', $isAr
                ? 'هذا المنتج غير متاح للشراء حالياً.'
                : 'This product is currently unavailable.');
        }

        $data = $request->validate([
            'buyer_name' => ['required', 'string', 'max:120'],
            'buyer_email' => ['required', 'email', 'max:160'],
            'buyer_phone' => ['required', 'string', 'min:8', 'max:40'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
        ]);

        $gateway = $this->paylink->gateway();
        $paylinkReady = $gateway?->is_active && $this->paylink->isConfigured($gateway);

        $subtotal = (float) $product->price;
        $discountAmount = 0.0;
        $appliedCouponCode = null;

        if (! empty($data['coupon_code'])) {
            $code = strtoupper(trim($data['coupon_code']));
            $coupon = Coupon::where('code', $code)->where('is_active', true)->first();

            if (! $coupon) {
                return back()->withErrors(['coupon_code' => $isAr ? 'كود الخصم غير صحيح أو غير مفعل.' : 'Invalid or inactive coupon code.']);
            }
            if ($coupon->starts_at && $coupon->starts_at->isFuture()) {
                return back()->withErrors(['coupon_code' => $isAr ? 'كود الخصم لم يبدأ بعد.' : 'Coupon is not active yet.']);
            }
            if ($coupon->expires_at && $coupon->expires_at->isPast()) {
                return back()->withErrors(['coupon_code' => $isAr ? 'انتهت صلاحية كود الخصم.' : 'Coupon has expired.']);
            }
            if ($coupon->max_uses && $coupon->used_count >= $coupon->max_uses) {
                return back()->withErrors(['coupon_code' => $isAr ? 'تم استنفاد الحد الأقصى لاستخدام الكوبون.' : 'Coupon usage limit reached.']);
            }
            if ($coupon->min_amount && $subtotal < (float) $coupon->min_amount) {
                return back()->withErrors(['coupon_code' => $isAr ? 'سعر المنتج أقل من الحد الأدنى للكوبون.' : 'Order total is below coupon minimum.']);
            }

            $discountAmount = $coupon->type === Coupon::TYPE_PERCENT
                ? round($subtotal * ((float) $coupon->value / 100), 2)
                : min($subtotal, (float) $coupon->value);

            $appliedCouponCode = $coupon->code;
        }

        $total = max(0.0, round($subtotal - $discountAmount, 2));

        // Refuse before creating an order nobody could ever pay for.
        if ($total > 0 && ! $paylinkReady && ! $this->paylink->simulatorAllowed()) {
            return back()->with('error', $isAr
                ? 'الدفع الإلكتروني غير متاح حالياً. يرجى التواصل معنا لإتمام الشراء.'
                : 'Online payment is currently unavailable. Please contact us to complete your purchase.');
        }

        $orderNumber = 'STR-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
        $token = Str::random(64);

        $order = StoreOrder::create([
            'order_number' => $orderNumber,
            'product_id' => $product->id,
            'user_id' => $request->user()?->id,
            'buyer_name' => $data['buyer_name'],
            'buyer_email' => $data['buyer_email'],
            'buyer_phone' => $data['buyer_phone'],
            'coupon_code' => $appliedCouponCode,
            'subtotal' => $subtotal,
            'discount_amount' => $discountAmount,
            'total' => $total,
            'currency' => $product->currency ?: 'SAR',
            'status' => StoreOrder::STATUS_PENDING,
            'gateway_code' => 'paylink',
            'download_token' => $token,
            'download_count' => 0,
            'max_downloads' => max($product->second_file ? 2 : 1, (int) $product->max_downloads),
            'ip_address' => $request->ip(),
        ]);

        // If 100% discounted (0 SAR), complete immediately
        if ($total <= 0) {
            $this->completeOrder($order, 'FREE_COUPON', $request);

            return redirect()->route('store.orders.show', ['token' => $order->download_token]);
        }

        if ($paylinkReady) {
            $paylinkUrl = $this->createPaylinkInvoice($gateway, $order, $product);
            if ($paylinkUrl) {
                return Inertia::location($paylinkUrl);
            }

            return back()->with('error', $isAr
                ? 'تعذر الاتصال ببوابة الدفع Paylink حالياً. يرجى المحاولة لاحقاً.'
                : 'Could not connect to Paylink right now. Please try again shortly.');
        }

        // Local development only: simulated checkout until Paylink credentials are set
        return redirect()->route('store.orders.show', ['token' => $order->download_token]);
    }

    public function showOrder(string $token): Response
    {
        $order = StoreOrder::query()
            ->with('product.category:id,slug,name_ar,name_en')
            ->where('download_token', $token)
            ->firstOrFail();

        $isSandboxSimulator = $order->status === StoreOrder::STATUS_PENDING
            && $this->paylink->simulatorAllowed()
            && ! $this->paylink->isConfigured($this->paylink->gateway());

        return Inertia::render('Store/Order', [
            'order' => $order,
            'canDownload' => $order->canDownload(),
            'remainingDownloads' => $order->remainingDownloads(),
            'isSandboxSimulator' => $isSandboxSimulator,
        ]);
    }

    public function callback(Request $request, string $token): RedirectResponse
    {
        $order = StoreOrder::with('product')
            ->where('download_token', $token)
            ->firstOrFail();

        $isAr = app()->getLocale() === 'ar';

        if ($order->status === StoreOrder::STATUS_PAID) {
            return redirect()->route('store.orders.show', ['token' => $order->download_token]);
        }

        $gateway = $this->paylink->gateway();

        if ($this->paylink->isConfigured($gateway)) {
            // Only the invoice we created for this order counts; the request cannot choose another one.
            $reference = (string) $order->gateway_reference;
            $verified = $reference !== ''
                ? $this->paylink->verify($gateway, $reference, $order->order_number, (float) $order->total)
                : false;

            if ($verified === true) {
                $this->completeOrder($order, $reference, $request);

                return redirect()->route('store.orders.show', ['token' => $order->download_token])
                    ->with('success', $isAr ? 'تم تأكيد الدفع بنجاح! يمكنك تحميل ملفك الآن.' : 'Payment confirmed! Your file is ready to download.');
            }

            if ($verified === null) {
                return redirect()->route('store.orders.show', ['token' => $order->download_token])
                    ->with('error', $isAr
                        ? 'تعذر التحقق من الدفع الآن. إذا تم الخصم فحدّث الصفحة بعد قليل أو تواصل معنا.'
                        : 'We could not verify the payment right now. If you were charged, try again shortly or contact us.');
            }

            $order->update(['status' => StoreOrder::STATUS_FAILED]);

            return redirect()->route('store.orders.show', ['token' => $order->download_token])
                ->with('error', $isAr ? 'لم تكتمل عملية الدفع عبر Paylink.' : 'Paylink payment was not completed.');
        }

        abort_unless($this->paylink->simulatorAllowed(), 404);

        // Local development simulator
        $status = strtolower((string) $request->input('status', ''));
        if (in_array($status, ['paid', 'success', 'succeeded'], true)) {
            $this->completeOrder($order, 'SBX-'.time(), $request);

            return redirect()->route('store.orders.show', ['token' => $order->download_token])
                ->with('success', $isAr ? 'تم تأكيد الدفع التجريبي! يمكنك تحميل ملفك الآن.' : 'Test payment confirmed! Your file is ready.');
        }

        $order->update(['status' => StoreOrder::STATUS_FAILED]);

        return redirect()->route('store.orders.show', ['token' => $order->download_token])
            ->with('error', $isAr ? 'تم إلغاء أو فشل عملية الدفع.' : 'Payment failed or cancelled.');
    }

    public function download(Request $request, string $token): SymfonyResponse
    {
        $order = StoreOrder::with('product')
            ->where('download_token', $token)
            ->firstOrFail();

        $isAr = app()->getLocale() === 'ar';

        if ($order->status !== StoreOrder::STATUS_PAID) {
            return redirect()->route('store.orders.show', ['token' => $token])
                ->with('error', $isAr ? 'الطلب غير مدفوع بعد.' : 'This order has not been paid yet.');
        }

        if ($order->download_count >= $order->max_downloads) {
            return redirect()->route('store.orders.show', ['token' => $token])
                ->with('error', $isAr
                    ? 'تم الوصول للحد الأقصى لعدد مرات التحميل لهذا الطلب. تواصل معنا إذا كنت بحاجة لإعادة تفعيله.'
                    : 'Download limit reached for this order. Contact support if you need assistance.');
        }

        $product = $order->product;
        if (! $product || ! $product->hasDeliverableFile()) {
            return redirect()->route('store.orders.show', ['token' => $token])
                ->with('error', $isAr ? 'ملف المنتج غير متوفر حالياً.' : 'Product file is currently unavailable.');
        }

        $second = $request->query('copy') === '2' ? $product->second_file : null;
        $files = app(PrivateFileStorage::class);
        if ($request->query('copy') === '2' && (! $second || (empty($second['url']) && ! $files->exists((string) ($second['path'] ?? ''))))) {
            return redirect()->route('store.orders.show', ['token' => $token])
                ->with('error', $isAr ? 'هذه النسخة غير متوفرة حاليًا. تواصل معنا.' : 'This copy is currently unavailable. Contact us.');
        }

        $order->increment('download_count');
        $order->update(['last_downloaded_at' => now()]);

        if ($second) {
            return empty($second['url'])
                ? $files->response($second['path'], $second['name'] ?? basename($second['path']))
                : redirect()->away($second['url']);
        }

        if ($product->file_source === StoreProduct::SOURCE_UPLOAD && $product->file_path) {
            $disk = $product->file_disk ?: 'local';
            $filename = $product->file_name ?: basename($product->file_path);

            if (in_array($disk, ['r2', 's3'], true) && $this->r2->isConfigured()) {
                $signedUrl = $this->r2->presignedDownloadUrl($product->file_path, $filename, 600);

                return redirect()->away($signedUrl);
            }

            if (Storage::disk($disk)->exists($product->file_path)) {
                return Storage::disk($disk)->download($product->file_path, $filename);
            }

            return redirect()->route('store.orders.show', ['token' => $token])
                ->with('error', $isAr ? 'تعذر العثور على الملف على الخادم.' : 'File not found on storage.');
        }

        return redirect()->away((string) $product->file_url);
    }

    public function myOrders(Request $request): Response
    {
        $user = $request->user();

        $orders = StoreOrder::query()
            ->with('product:id,slug,title_ar,title_en,file_format,cover_image_url'.(StoreProduct::secondCopyReady() ? ',second_file' : ''))
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhere('buyer_email', $user->email);
            })
            ->latest()
            ->paginate(15);

        return Inertia::render('Store/MyPurchases', [
            'orders' => $orders,
        ]);
    }

    private function completeOrder(StoreOrder $order, ?string $gatewayRef, Request $request): void
    {
        $completed = DB::transaction(function () use ($order, $gatewayRef) {
            // Lock the row so two simultaneous callbacks cannot complete the same order twice.
            $locked = StoreOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === StoreOrder::STATUS_PAID) {
                return false;
            }

            $locked->update([
                'status' => StoreOrder::STATUS_PAID,
                'gateway_reference' => $gatewayRef ?: $locked->gateway_reference,
                'paid_at' => now(),
            ]);

            $locked->product?->increment('sales_count');

            if ($locked->coupon_code) {
                Coupon::where('code', $locked->coupon_code)->increment('used_count');
            }

            return true;
        });

        if (! $completed) {
            return;
        }

        $order->refresh()->load('product');

        // The buyer is taken straight to the download page, so the email does not hold them up
        rescue(fn () => app(MailOutbox::class)->queue([$order->mailRecipient()], $order->deliveryMessage(app()->getLocale())));

        ActivityLogger::log(
            category: 'store',
            action: 'store.order_paid',
            description: "Store order {$order->order_number} paid ({$order->total} {$order->currency}) by {$order->buyer_email}",
            actor: $request->user(),
            target: $order,
            request: $request,
        );
    }

    private function createPaylinkInvoice(PaymentGateway $gateway, StoreOrder $order, StoreProduct $product): ?string
    {
        $invoice = $this->paylink->createInvoice($gateway, [
            'amount' => round((float) $order->total, 2),
            'callback_url' => route('store.orders.callback', ['token' => $order->download_token]),
            'cancel_url' => route('store.show', ['slug' => $product->slug]),
            'email' => $order->buyer_email,
            'phone' => $order->buyer_phone,
            'name' => $order->buyer_name,
            'note' => "Store Order {$order->order_number} - {$product->title_ar}",
            'order_number' => $order->order_number,
            'title' => $product->title_ar ?: $product->title_en,
        ]);

        if (! $invoice) {
            return null;
        }

        $order->update(['gateway_reference' => $invoice['transaction_no']]);

        return $invoice['url'];
    }
}
