<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>رابط تحميل طلبك — معلم الحاسب</title>
</head>
<body style="margin:0;padding:24px;background-color:#F9FAFA;font-family:'Segoe UI',Tahoma,Arial,sans-serif;color:#242E2E;direction:rtl;text-align:right;">
    <div style="max-width:580px;margin:0 auto;background:#FFFFFF;border:1px solid #E5E7EB;border-radius:5px;overflow:hidden;">
        <div style="background:#1B2222;padding:20px 24px;border-bottom:4px solid #A65E18;">
            <div style="font-size:18px;font-weight:700;color:#E39A4E;">مُعَلِّمُ الحَاسِب — متجر العروض التقديمية</div>
            <div style="font-size:12px;color:#C2CECE;margin-top:4px;">تم تأكيد الدفع بنجاح وتجهيز ملفك للتحميل</div>
        </div>

        <div style="padding:24px;line-height:1.75;font-size:14px;">
            <p style="margin:0 0 12px;">مرحباً <strong>{{ $order->buyer_name }}</strong>،</p>
            <p style="margin:0 0 16px;color:#4E5B5B;">
                شكراً لشرائك من متجر <strong>معلم الحاسب</strong>. تم تأكيد طلبك بنجاح، ويمكنك الآن تحميل ملفك مباشرة من خلال الرابط الآمن أدناه:
            </p>

            <div style="background:#F9FAFA;border:1px solid #ECEEEF;border-radius:5px;padding:14px 16px;margin-bottom:20px;">
                <div style="margin-bottom:6px;"><strong>المنتج:</strong> {{ $order->product?->title_ar }}</div>
                <div style="margin-bottom:6px;"><strong>رقم الطلب:</strong> <span dir="ltr" style="font-family:monospace;">{{ $order->order_number }}</span></div>
                <div style="margin-bottom:6px;"><strong>الإجمالي المدفوع:</strong> {{ number_format((float) $order->total, 2) }} {{ $order->currency }}</div>
                <div><strong>عدد التحميلات المتاحة:</strong> {{ $order->max_downloads }} مرات</div>
            </div>

            <div style="text-align:center;margin:24px 0;">
                <a href="{{ $downloadPageUrl }}" style="display:inline-block;background:#A65E18;color:#FFFFFF;text-decoration:none;font-weight:600;padding:12px 28px;border-radius:5px;font-size:15px;">
                    فتح صفحة التحميل
                </a>
            </div>

            <p style="margin:0;font-size:12px;color:#5A6666;">
                احتفظ بهذا البريد للرجوع لرابط التحميل لاحقاً. في حال واجهت أي مشكلة، تواصل معنا مع ذكر رقم الطلب.
            </p>
        </div>

        <div style="background:#F4F6F6;padding:14px 24px;font-size:12px;color:#5A6666;border-top:1px solid #ECEEEF;text-align:center;">
            © {{ date('Y') }} مُعَلِّمُ الحَاسِب (cmp-tch) — جميع الحقوق محفوظة.
        </div>
    </div>
</body>
</html>
