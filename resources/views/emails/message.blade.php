{{-- Mail clients ignore stylesheets, so every colour is inline; the <style> block only adds dark mode and small screens. --}}
@php
    $side = $isAr ? 'right' : 'left';
    $end = $isAr ? 'left' : 'right';
    $dir = $isAr ? 'rtl' : 'ltr';
    $font = "font-family:'IBM Plex Sans Arabic','Segoe UI',Tahoma,Arial,sans-serif;";
@endphp
<!DOCTYPE html>
<html lang="{{ $isAr ? 'ar' : 'en' }}" dir="{{ $dir }}" xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="supported-color-schemes" content="light dark">
    <meta name="format-detection" content="telephone=no,date=no,address=no,email=no">
    <title>{{ $subject }}</title>
    <!--[if mso]><style>table{border-collapse:collapse}td,a{font-family:Tahoma,Arial,sans-serif !important}</style><![endif]-->
    <style>
        :root { color-scheme: light dark; supported-color-schemes: light dark; }
        @media (max-width: 480px) {
            .outer { padding: 12px 8px !important; }
            .pad { padding-left: 18px !important; padding-right: 18px !important; }
            .btn, .btn a { display: block !important; width: auto !important; }
            .code { font-size: 30px !important; letter-spacing: 6px !important; }
        }
        @media (prefers-color-scheme: dark) {
            .canvas { background-color: #141919 !important; }
            .card { background-color: #1B2222 !important; border-color: #A65E18 #2D3838 #2D3838 !important; }
            .soft { background-color: #232C2C !important; }
            .line { border-color: #2D3838 !important; }
            .ink { color: #EEF2F2 !important; }
            .ink2 { color: #C2CECE !important; }
            .muted { color: #98A8A8 !important; }
            .brand { color: #E39A4E !important; }
        }
        [data-ogsc] .ink { color: #EEF2F2 !important; }
        [data-ogsc] .ink2 { color: #C2CECE !important; }
        [data-ogsc] .muted { color: #98A8A8 !important; }
        [data-ogsc] .brand { color: #E39A4E !important; }
        [data-ogsb] .canvas { background-color: #141919 !important; }
        [data-ogsb] .card { background-color: #1B2222 !important; }
        [data-ogsb] .soft { background-color: #232C2C !important; }
    </style>
</head>
<body class="canvas" dir="{{ $dir }}" style="margin:0;padding:0;width:100%;background-color:#F9FAFA;-webkit-text-size-adjust:100%;">
<div style="display:none;max-height:0;overflow:hidden;mso-hide:all;">{{ \Illuminate\Support\Str::limit($body, 110) }}{!! str_repeat('&#847;&zwnj;&nbsp;', 40) !!}</div>
<table role="presentation" class="canvas" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#F9FAFA" dir="{{ $dir }}" style="background-color:#F9FAFA;">
    <tr>
        <td class="outer" align="center" style="padding:28px 16px;">
            <!--[if mso]><table role="presentation" width="560" cellspacing="0" cellpadding="0" border="0" align="center"><tr><td><![endif]-->
            <table role="presentation" class="card" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#FFFFFF" dir="{{ $dir }}" style="max-width:560px;margin:0 auto;background-color:#FFFFFF;border:1px solid #E5E7EB;border-top:3px solid #A65E18;border-radius:5px;">
                <tr>
                    <td class="pad line" align="{{ $side }}" style="padding:16px 28px;border-bottom:1px solid #ECEEEF;">
                        <table role="presentation" cellspacing="0" cellpadding="0" border="0" dir="{{ $dir }}">
                            <tr>
                                <td style="padding-{{ $end }}:10px;"><img src="{{ asset('images/logo.png') }}" width="40" height="40" alt="" style="display:block;border:0;width:40px;height:40px;"></td>
                                <td class="brand" style="{{ $font }}font-size:17px;font-weight:700;color:#A65E18;">{{ $brand }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td class="pad" align="{{ $side }}" style="padding:26px 28px 28px;text-align:{{ $side }};">
                        <h1 class="ink" style="{{ $font }}margin:0 0 10px;font-size:20px;line-height:1.5;font-weight:700;color:#242E2E;">{{ $title }}</h1>
                        <p class="ink2" style="{{ $font }}margin:0;font-size:15px;line-height:1.8;color:#4E5B5B;">{!! nl2br(e($body)) !!}</p>

                        @if ($code)
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-top:20px;">
                                <tr>
                                    <td class="soft line ink code" align="center" dir="ltr" bgcolor="#F4F6F6" style="padding:18px 12px;background-color:#F4F6F6;border:1px solid #E5E7EB;border-radius:5px;font-family:Consolas,Menlo,'Courier New',monospace;font-size:34px;line-height:1.2;font-weight:700;letter-spacing:8px;color:#242E2E;">{{ $code }}</td>
                                </tr>
                            </table>
                        @endif

                        @if ($details)
                            <table role="presentation" class="soft line" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#F4F6F6" dir="{{ $dir }}" style="margin-top:20px;background-color:#F4F6F6;border:1px solid #E5E7EB;border-radius:5px;">
                                @foreach ($details as $label => $value)
                                    <tr>
                                        <td class="muted line" width="34%" valign="top" align="{{ $side }}" style="{{ $font }}padding:10px 14px;font-size:13px;line-height:1.6;color:#5A6666;{{ $loop->last ? '' : 'border-bottom:1px solid #E5E7EB;' }}">{{ $label }}</td>
                                        <td class="ink line" valign="top" align="{{ $side }}" style="{{ $font }}padding:10px 14px;font-size:14px;line-height:1.6;font-weight:600;color:#242E2E;word-break:break-word;{{ $loop->last ? '' : 'border-bottom:1px solid #E5E7EB;' }}"><bdi>{{ $value }}</bdi></td>
                                    </tr>
                                @endforeach
                            </table>
                        @endif

                        @if ($actionUrl && $actionText)
                            <table role="presentation" class="btn" cellspacing="0" cellpadding="0" border="0" style="margin-top:24px;">
                                <tr>
                                    <td class="btn" align="center" bgcolor="#A65E18" style="background-color:#A65E18;border-radius:5px;mso-padding-alt:12px 28px;">
                                        <a href="{{ $actionUrl }}" style="{{ $font }}display:inline-block;padding:12px 28px;font-size:15px;line-height:1.5;font-weight:700;color:#FFFFFF;text-decoration:none;border-radius:5px;">{{ $actionText }}</a>
                                    </td>
                                </tr>
                            </table>
                        @endif

                        @if ($note)
                            <p class="muted" style="{{ $font }}margin:20px 0 0;font-size:13px;line-height:1.8;color:#5A6666;">{{ $note }}</p>
                        @endif
                    </td>
                </tr>
            </table>
            <!--[if mso]></td></tr></table><![endif]-->
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:560px;margin:0 auto;">
                <tr>
                    <td class="muted" align="center" style="{{ $font }}padding:16px 12px 0;font-size:12px;line-height:1.8;color:#5A6666;">
                        {{ $isAr ? 'رسالة من منصة معلم الحاسب' : 'Sent by the Computer Teacher platform' }}
                        @if ($optional)
                            <br><a class="muted" href="{{ url('/profile') }}" style="color:#5A6666;text-decoration:underline;">{{ $isAr ? 'إيقاف رسائل البريد من ملفك الشخصي' : 'Turn these emails off in your profile' }}</a>
                        @endif
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
