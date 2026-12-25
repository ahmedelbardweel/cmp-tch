<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subject }}</title>
</head>
<body style="margin:0;padding:24px;background-color:#F9FAFA;font-family:'IBM Plex Sans Arabic','Segoe UI',Tahoma,Arial,sans-serif;color:#242E2E;line-height:1.7;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:580px;margin:0 auto;background-color:#FFFFFF;border:1px solid #E5E7EB;border-radius:5px;overflow:hidden;">
        <tr>
            <td style="background-color:#485858;padding:18px 24px;border-bottom:3px solid #C87828;">
                <span style="color:#FFFFFF;font-size:18px;font-weight:700;letter-spacing:-0.01em;">
                    {{ $locale === 'ar' ? 'معلم الحاسب' : 'Computer Teacher' }}
                </span>
            </td>
        </tr>
        <tr>
            <td style="padding:24px;">
                <h2 style="margin:0 0 12px 0;font-size:17px;color:#2C3737;">{{ $title }}</h2>
                <p style="margin:0 0 16px 0;font-size:14px;color:#5C6969;">{{ $body }}</p>

                @if(!empty($details))
                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#F9FAFA;border:1px solid #E5E7EB;border-radius:5px;margin:16px 0;">
                        @foreach($details as $label => $value)
                            <tr>
                                <td style="padding:8px 14px;font-size:13px;color:#859191;border-bottom:1px solid #ECEEEF;width:38%;">{{ $label }}</td>
                                <td style="padding:8px 14px;font-size:13px;color:#242E2E;font-weight:600;border-bottom:1px solid #ECEEEF;">{{ $value }}</td>
                            </tr>
                        @endforeach
                    </table>
                @endif

                @if(!empty($actionUrl) && !empty($actionText))
                    <div style="margin-top:20px;">
                        <a href="{{ $actionUrl }}" style="display:inline-block;background-color:#485858;color:#FFFFFF;text-decoration:none;font-size:14px;font-weight:600;padding:10px 20px;border-radius:5px;">
                            {{ $actionText }}
                        </a>
                    </div>
                @endif
            </td>
        </tr>
        <tr>
            <td style="padding:14px 24px;background-color:#F4F6F6;border-top:1px solid #E5E7EB;font-size:12px;color:#859191;">
                {{ $locale === 'ar' ? 'هذا إشعار تلقائي من منصة معلم الحاسب.' : 'This is an automated notification from Computer Teacher.' }}
            </td>
        </tr>
    </table>
</body>
</html>
