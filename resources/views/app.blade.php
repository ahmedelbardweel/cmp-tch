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
            $ogImage = url('/images/og-cover.png?v=2');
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
        <link rel="icon" type="image/png" href="/images/logo.png?v=2">
        {{-- The header over the picture of the home page wears the light strokes in both modes --}}
        @if (request()->is('/'))
            <link rel="preload" as="image" href="/images/brand/logo-sm-dark.webp" type="image/webp">
        @endif
        <link rel="apple-touch-icon" href="/images/brand/apple-touch-icon.png">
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
        <script>
            // A script that did not arrive (a weak connection, or a page left open while the site was updated) leaves the
            // page empty. Then everything is asked for again, past what the browser kept, at most three times in two minutes.
            (function () {
                const KEY = 'boot-retries';
                const shown = () => document.getElementById('app')?.childElementCount > 0;
                const ours = (url) => String(url || '').includes('/build/');
                let busy = false;
                let going = '';
                let lost = false;

                const again = async (asked) => {
                    if (busy) return;
                    let tries = [];
                    try { tries = JSON.parse(sessionStorage.getItem(KEY) || '[]').filter((time) => Date.now() - time < 120000); } catch (e) {}
                    if (!asked && tries.length >= 3) return stuck();
                    busy = true;
                    try { sessionStorage.setItem(KEY, JSON.stringify([...tries, Date.now()])); } catch (e) { if (!asked) return stuck(); }
                    // A moment longer each time, so a short loss of connection can pass
                    if (!asked) await new Promise((done) => setTimeout(done, [300, 2000, 5000][tries.length]));
                    const files = new Set(performance.getEntriesByType('resource').map((entry) => entry.name).filter(ours));
                    document.querySelectorAll('link[href], script[src]').forEach((tag) => { if (ours(tag.href || tag.src)) files.add(tag.href || tag.src); });
                    const fresh = [...files].map((url) => fetch(url, { cache: 'reload' }).catch(() => {}));
                    await Promise.race([Promise.all(fresh), new Promise((done) => setTimeout(done, 10000))]);
                    // On the way to another page, go there
                    if (going) location.assign(going);
                    else location.reload();
                };

                const stuck = () => {
                    const button = document.getElementById('boot-again');
                    if (!button || shown()) return;
                    lost = true;
                    document.getElementById('boot').classList.add('boot-lost');
                    document.getElementById('boot-note').textContent = 'الاتصال بالإنترنت ضعيف، ولم يكتمل تحميل الموقع.';
                    button.hidden = false;
                    button.onclick = () => { button.disabled = true; button.textContent = 'لحظة…'; again(true); };
                };

                window.addEventListener('error', (event) => {
                    const tag = event.target;
                    if (tag instanceof HTMLScriptElement && ours(tag.src) && !shown()) again();
                }, true);
                document.addEventListener('inertia:start', (event) => { going = event.detail.visit.method === 'get' ? String(event.detail.visit.url) : ''; });
                document.addEventListener('inertia:finish', () => { if (!busy) going = ''; });
                // On an open page only a visit needs its script; losing the rest (the movement) must not reload it
                window.addEventListener('vite:preloadError', () => { if (going || !shown()) again(); });
                window.addEventListener('unhandledrejection', (event) => {
                    if (!shown() && /module|preload|fetch/i.test(event.reason?.message || '')) again();
                });
                setTimeout(() => {
                    const note = document.getElementById('boot-note');
                    if (note && !lost && !shown()) note.textContent = 'الاتصال بطيء، ما زلنا نحمّل الموقع…';
                }, 7000);
                setTimeout(() => { if (!shown()) again(); }, 25000);
            })();
        </script>
        @inertiaHead
    </head>
    <body class="font-sans antialiased bg-canvas text-ink selection:bg-accent-soft selection:text-primary-dark">
        @inertia

        {{-- Until the scripts arrive: the logo, filled with colour from the right, again and again. A script that is lost is asked for again. --}}
        <div id="boot" role="status">
            <div class="boot-logo" aria-hidden="true"><i></i><i class="boot-ink"></i></div>
            <p id="boot-note">جارٍ تحميل الموقع…</p>
            <button id="boot-again" type="button" hidden>إعادة المحاولة</button>
        </div>
        <style>
            #boot { position: fixed; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 16px; padding: 24px; text-align: center; background: #F3F5F5; color: #4B5757; font: 500 16px/1.7 system-ui, sans-serif; }
            .boot-logo { position: relative; width: min(64vw, 280px); aspect-ratio: 1419 / 540; }
            .boot-logo i { position: absolute; inset: 0; background: url('/images/brand/logo-sm-light.webp') center / contain no-repeat; filter: grayscale(1); opacity: 0.22; }
            .dark .boot-logo i { background-image: url('/images/brand/logo-sm-dark.webp'); }
            .boot-logo .boot-ink { filter: none; opacity: 1; animation: boot-fill 2.6s cubic-bezier(0.6, 0, 0.3, 1) infinite; }
            .boot-lost .boot-ink { display: none; }
            #boot p { margin: 0; }
            #boot button { min-height: 48px; padding: 0 28px; border: 0; border-radius: 999px; background: #C87828; color: #1F1408; font: inherit; font-weight: 600; cursor: pointer; }
            #boot button[hidden], #app:not(:empty) ~ #boot { display: none; }
            .dark #boot { background: #141919; color: #D3DCDC; }
            @keyframes boot-fill { 0% { clip-path: inset(0 0 0 100%); } 45%, 55% { clip-path: inset(0); } 100% { clip-path: inset(0 100% 0 0); } }
            @media (prefers-reduced-motion: reduce) { .boot-ink { animation: none; } }
        </style>
        <noscript><style>#boot { display: none; }</style><p style="padding:24px;text-align:center">فعّل JavaScript في المتصفح ليعمل الموقع.</p></noscript>

        {{-- Under the loading screen, so that a slow style sheet does not hold it back --}}
        @vite(['resources/css/app.css', 'resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
    </body>
</html>
