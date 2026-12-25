<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="description" content="منصة مُعَلِّمُ الحَاسِب — منصة تعليمية متكاملة لمعلمي الحاسب والمهارات الرقمية: مكتبة مناهج وأوراق عمل وتحضير، دورات مهنية، اشتراكات مرنة، وإدارة آمنة للأجهزة.">
        <meta name="theme-color" content="#485858">
        <meta property="og:title" content="{{ config('app.name', 'مُعَلِّمُ الحَاسِب') }}">
        <meta property="og:description" content="منصة تعليمية متكاملة لمعلمي الحاسب والمهارات الرقمية: مناهج، تحاضير، أوراق عمل، ودورات مهنية.">
        <meta property="og:type" content="website">
        <link rel="canonical" href="{{ url()->current() }}">
        <title inertia>{{ config('app.name', 'مُعَلِّمُ الحَاسِب') }}</title>
        <link rel="icon" type="image/png" href="/images/logo.png">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" onload="this.onload=null;this.rel='stylesheet'">
        <noscript>
            <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
        </noscript>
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
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @inertiaHead
    </head>
    <body class="font-sans antialiased bg-canvas text-ink selection:bg-accent-soft selection:text-primary-dark">
        @inertia
    </body>
</html>
