<?php

namespace App\Models;

use App\Notifications\SystemEventNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

class StoreOrder extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_FAILED = 'failed';

    public const STATUS_REFUNDED = 'refunded';

    protected $fillable = [
        'order_number',
        'product_id',
        'user_id',
        'buyer_name',
        'buyer_email',
        'buyer_phone',
        'coupon_code',
        'subtotal',
        'discount_amount',
        'total',
        'currency',
        'status',
        'gateway_code',
        'gateway_reference',
        'download_token',
        'download_count',
        'max_downloads',
        'paid_at',
        'last_downloaded_at',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'download_count' => 'integer',
            'max_downloads' => 'integer',
            'paid_at' => 'datetime',
            'last_downloaded_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(StoreProduct::class, 'product_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The buyer may not have an account */
    public function mailRecipient(): AnonymousNotifiable
    {
        return Notification::route('mail', $this->buyer_email);
    }

    public function deliveryMessage(?string $locale = null): SystemEventNotification
    {
        $isAr = ($locale ?? $this->user?->locale ?? 'ar') === 'ar';
        $product = $isAr ? $this->product?->title_ar : ($this->product?->title_en ?: $this->product?->title_ar);

        return new SystemEventNotification(
            actionKey: 'store.order_delivery',
            subjectLine: $isAr ? "ملفك جاهز للتحميل: {$product}" : "Your file is ready: {$product}",
            titleLine: $isAr ? 'ملفك جاهز للتحميل' : 'Your file is ready',
            bodyLine: $isAr
                ? "شكرًا لشرائك يا {$this->buyer_name}. وصلنا الدفع، ويمكنك تحميل ملفك الآن."
                : "Thank you for your purchase, {$this->buyer_name}. We received the payment and you can download your file now.",
            details: array_filter([
                $isAr ? 'المنتج' : 'Product' => $product,
                $isAr ? 'رقم الطلب' : 'Order' => $this->order_number,
                $isAr ? 'المبلغ' : 'Amount' => number_format((float) $this->total, 2).($isAr && $this->currency === 'SAR' ? ' ريال' : ' '.$this->currency),
                $isAr ? 'مرات التحميل' : 'Downloads' => (string) $this->max_downloads,
            ]),
            actionUrl: route('store.orders.show', ['token' => $this->download_token]),
            actionText: $isAr ? 'تحميل الملف' : 'Download the file',
            localeCode: $isAr ? 'ar' : 'en',
            note: $isAr
                ? 'احتفظ بهذه الرسالة للعودة إلى ملفك. الرابط خاص بك فلا تشاركه. إن واجهتك مشكلة فتواصل معنا واذكر رقم الطلب.'
                : 'Keep this message to come back to your file. The link is yours only, so do not share it. If something goes wrong, contact us with the order number.',
        );
    }

    public function canDownload(): bool
    {
        return $this->status === self::STATUS_PAID
            && $this->download_count < $this->max_downloads;
    }

    public function remainingDownloads(): int
    {
        return max(0, $this->max_downloads - $this->download_count);
    }
}
