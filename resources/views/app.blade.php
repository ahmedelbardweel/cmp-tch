<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @php
            $ogTitle = app()->getLocale() === 'ar'
                ? 'مُعَلِّمُ الحَاسِب — منصة تعليمية متكاملة لمعلمي الحاسب'
                : 'cmp-tch — Computer Teacher Platform';
            $ogDescription = app()->getLocale() === 'ar'
                ? 'منصة تعليمية آمنة ومنظمة لمعلمي الحاسب والمهارات الرقمية: مناهج مرتبة، تحاضير، أوراق عمل، ودورات مهنية متخصصة.'
                : 'Calm, secure platform for computer science teachers: organized curricula, worksheets, resources, and professional courses.';
            $ogImage = url('/images/og-cover.png');
        @endphp
        <meta name="description" content="{{ $ogDescription }}">
        <meta name="theme-color" content="#1B2222">

        <!-- Open Graph / WhatsApp / Telegram / Facebook -->
        <meta property="og:site_name" content="{{ app()->getLocale() === 'ar' ? 'مُعَلِّمُ الحَاسِب' : 'cmp-tch' }}">
        <meta property="og:title" content="{{ $ogTitle }}">
        <meta property="og:description" content="{{ $ogDescription }}">
        <meta property="og:type" content="website">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:locale" content="{{ app()->getLocale() === 'ar' ? 'ar_SA' : 'en_US' }}">
        <meta property="og:image" content="{{ $ogImage }}">
        <meta property="og:image:secure_url" content="{{ $ogImage }}">
        <meta property="og:image:type" content="image/png">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:image:alt" content="{{ $ogTitle }}">

        <!-- Twitter / X Card -->
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $ogTitle }}">
        <meta name="twitter:description" content="{{ $ogDescription }}">
        <meta name="twitter:image" content="{{ $ogImage }}">

        <link rel="canonical" href="{{ url()->current() }}">
        <title inertia>{{ config('app.name', 'مُعَلِّمُ الحَاسِب') }}</title>
        <link rel="icon" type="image/png" href="/images/logo.png">
        <link rel="apple-touch-icon" href="/images/logo.png">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" onload="this.onload=null;this.rel='stylesheet'">
        <noscript>
            <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
        </noscript>
        @if ($page['component'] === 'Welcome')
            <link rel="preload" as="image" type="image/webp" href="/images/hero-poster-768.webp" imagesrcset="/images/hero-poster-768.webp 768w, /images/hero-poster.webp 1600w" imagesizes="100vw" fetchpriority="high">
        @endif
        <script>
            (function () {
                try {
                    const saved = localStorage.getItem('theme');
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                    if (saved === 'dark' || (!saved && prefersDark)) {
                        document.documentElement.classList.add('dark');
                    }
                } catch (e) {}
            })();
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased bg-canvas text-ink selection:bg-accent-soft selection:text-primary-dark">
        @inertia
    </body>
</html>
