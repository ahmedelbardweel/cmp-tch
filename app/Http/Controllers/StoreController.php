<?php

namespace App\Http\Controllers;

use App\Mail\StoreOrderDeliveryMail;
use App\Models\Coupon;
use App\Models\PaymentGateway;
use App\Models\StoreCategory;
use App\Models\StoreOrder;
use App\Models\StoreProduct;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class StoreController extends Controller
{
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
                $q->where('title_ar', 'like', "%{$search}%")
                    ->orWhere('title_en', 'like', "%{$search}%")
                    ->orWhere('summary_ar', 'like', "%{$search}%")
                    ->orWhere('summary_en', 'like', "%{$search}%");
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
            'max_downloads' => max(1, (int) $product->max_downloads),
            'ip_address' => $request->ip(),
        ]);

        // If 100% discounted (0 SAR), complete immediately
        if ($total <= 0) {
            $this->completeOrder($order, 'FREE_COUPON', $request);

            return redirect()->route('store.orders.show', ['token' => $order->download_token]);
        }

        $gateway = PaymentGateway::where('code', 'paylink')->where('is_active', true)->first();

        if ($gateway && ! empty($gateway->config['api_id']) && ! empty($gateway->config['secret_key'])) {
            $paylinkUrl = $this->createPaylinkInvoice($gateway, $order, $product);
            if ($paylinkUrl) {
                return Inertia::location($paylinkUrl);
            }

            if ($gateway->mode === 'live') {
                return back()->with('error', $isAr
                    ? 'تعذر الاتصال ببوابة الدفع Paylink حالياً. يرجى المحاولة لاحقاً.'
                    : 'Could not connect to Paylink right now. Please try again shortly.');
            }
        }

        // Sandbox checkout fallback when Paylink credentials aren't set yet
        return redirect()->route('store.orders.show', ['token' => $order->download_token]);
    }

    public function showOrder(string $token): Response
    {
        $order = StoreOrder::query()
            ->with('product.category:id,slug,name_ar,name_en')
            ->where('download_token', $token)
            ->firstOrFail();

        $gateway = PaymentGateway::where('code', 'paylink')->first();
        $isSandboxSimulator = $order->status === StoreOrder::STATUS_PENDING
            && (! $gateway || empty($gateway->config['api_id']) || empty($gateway->config['secret_key']));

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

        $gateway = PaymentGateway::where('code', 'paylink')->first();
        $txnNo = (string) ($request->input('transactionNo') ?: $order->gateway_reference ?: '');

        if ($gateway && ! empty($gateway->config['api_id']) && ! empty($gateway->config['secret_key']) && $txnNo !== '') {
            $verified = $this->verifyPaylinkInvoice($gateway, $txnNo);

            if ($verified) {
                $this->completeOrder($order, $txnNo, $request);

                return redirect()->route('store.orders.show', ['token' => $order->download_token])
                    ->with('success', $isAr ? 'تم تأكيد الدفع بنجاح! يمكنك تحميل ملفك الآن.' : 'Payment confirmed! Your file is ready to download.');
            }

            $order->update(['status' => StoreOrder::STATUS_FAILED]);

            return redirect()->route('store.orders.show', ['token' => $order->download_token])
                ->with('error', $isAr ? 'لم تكتمل عملية الدفع عبر Paylink.' : 'Paylink payment was not completed.');
        }

        // Sandbox simulator callback (only when Paylink keys aren't configured)
        $status = strtolower((string) $request->input('status', 'paid'));
        if (in_array($status, ['paid', 'success', 'succeeded'], true)) {
            $this->completeOrder($order, 'SBX-'.time(), $request);

            return redirect()->route('store.orders.show', ['token' => $order->download_token])
                ->with('success', $isAr ? 'تم تأكيد الدفع التجريبي! يمكنك تحميل ملفك الآن.' : 'Test payment confirmed! Your file is ready.');
        }

        $order->update(['status' => StoreOrder::STATUS_FAILED]);

        return redirect()->route('store.orders.show', ['token' => $order->download_token])
            ->with('error', $isAr ? 'تم إلغاء أو فشل عملية الدفع.' : 'Payment failed or cancelled.');
    }

    public function download(string $token): SymfonyResponse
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

        $order->increment('download_count');
        $order->update(['last_downloaded_at' => now()]);

        if ($product->file_source === StoreProduct::SOURCE_UPLOAD && $product->file_path) {
            $disk = $product->file_disk ?: 'local';
            $filename = $product->file_name ?: basename($product->file_path);

            if ($disk === 's3') {
                $signedUrl = Storage::disk('s3')->temporaryUrl(
                    $product->file_path,
                    now()->addMinutes(10),
                    ['ResponseContentDisposition' => 'attachment; filename="'.$filename.'"']
                );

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
            ->with('product:id,slug,title_ar,title_en,file_format,cover_image_url')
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
        DB::transaction(function () use ($order, $gatewayRef) {
            if ($order->status === StoreOrder::STATUS_PAID) {
                return;
            }

            $order->update([
                'status' => StoreOrder::STATUS_PAID,
                'gateway_reference' => $gatewayRef ?: $order->gateway_reference,
                'paid_at' => now(),
            ]);

            $order->product?->increment('sales_count');

            if ($order->coupon_code) {
                Coupon::where('code', $order->coupon_code)->increment('used_count');
            }
        });

        $order->refresh()->load('product');

        try {
            Mail::to($order->buyer_email)->send(new StoreOrderDeliveryMail($order));
        } catch (\Throwable) {
            // Do not block buyer redirect if mail provider is unavailable
        }

        ActivityLogger::log(
            category: 'store',
            action: 'store.order_paid',
            description: "Store order {$order->order_number} paid ({$order->total} {$order->currency}) by {$order->buyer_email}",
            actor: $request->user(),
            target: $order,
            request: $request,
        );
    }

    private function paylinkBaseUrl(PaymentGateway $gateway): string
    {
        return $gateway->mode === 'live'
            ? 'https://restapi.paylink.sa'
            : 'https://restpilot.paylink.sa';
    }

    private function paylinkAuthToken(PaymentGateway $gateway, string $baseUrl): ?string
    {
        try {
            $res = Http::acceptJson()
                ->timeout(15)
                ->post("{$baseUrl}/api/auth", [
                    'apiId' => (string) ($gateway->config['api_id'] ?? ''),
                    'secretKey' => (string) ($gateway->config['secret_key'] ?? ''),
                    'persistToken' => false,
                ]);

            if ($res->successful() && $res->json('id_token')) {
                return (string) $res->json('id_token');
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    private function createPaylinkInvoice(PaymentGateway $gateway, StoreOrder $order, StoreProduct $product): ?string
    {
        $baseUrl = $this->paylinkBaseUrl($gateway);
        $token = $this->paylinkAuthToken($gateway, $baseUrl);
        if (! $token) {
            return null;
        }

        $amount = round((float) $order->total, 2);

        try {
            $res = Http::withToken($token)
                ->acceptJson()
                ->timeout(15)
                ->post("{$baseUrl}/api/addInvoice", [
                    'amount' => $amount,
                    'callBackUrl' => route('store.orders.callback', ['token' => $order->download_token]),
                    'cancelUrl' => route('store.show', ['slug' => $product->slug]),
                    'clientEmail' => $order->buyer_email,
                    'clientMobile' => $order->buyer_phone,
                    'clientName' => $order->buyer_name,
                    'note' => "Store Order {$order->order_number} - {$product->title_ar}",
                    'orderNumber' => $order->order_number,
                    'products' => [
                        [
                            'title' => $product->title_ar ?: $product->title_en,
                            'price' => $amount,
                            'qty' => 1,
                        ],
                    ],
                ]);

            if ($res->successful() && $res->json('url')) {
                $order->update(['gateway_reference' => $res->json('transactionNo')]);

                return (string) $res->json('url');
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    private function verifyPaylinkInvoice(PaymentGateway $gateway, string $transactionNo): bool
    {
        $baseUrl = $this->paylinkBaseUrl($gateway);
        $token = $this->paylinkAuthToken($gateway, $baseUrl);
        if (! $token) {
            return false;
        }

        try {
            $res = Http::withToken($token)
                ->acceptJson()
                ->timeout(15)
                ->get("{$baseUrl}/api/getInvoice/{$transactionNo}");

            return $res->successful()
                && strtolower((string) $res->json('orderStatus')) === 'paid';
        } catch (\Throwable) {
            return false;
        }
    }
}
