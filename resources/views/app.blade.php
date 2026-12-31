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
        @if ($page['component'] === 'Welcome' && ! empty($page['props']['landing']['hero_video_url']))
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

        {{-- Until the scripts arrive: the name of the site, filled with colour from the right, again and again. A script that is lost is asked for again. --}}
        <div id="boot" role="status">
            <svg viewBox="0 0 556 117" fill="none" aria-hidden="true">
                <defs><path id="boot-word" d="M26.8,80c5,0.8 11.1,1.2 18.4,1.2c5.4,0 10,-0.3 13.8,-0.8c3.8,-0.5 7,-1.3 9.6,-2.5c2.5,-1.2 4.5,-2.7 5.9,-4.5c1.4,-1.9 2.4,-4.2 2.9,-6.9h0.6c0.9,4.7 2.8,8.1 5.7,10.3c2.9,2.2 6.9,3.3 12,3.3c4,0 7.3,-0.3 9.9,-0.9c2.6,-0.6 5,-1.9 7,-3.9l2.1,1.2c3.1,1.8 5.5,3 7.5,3.8c1.9,0.7 3.8,1.1 5.8,1.1c3,0 5.4,-1.1 7.3,-3.4c1.8,-2.2 3,-5.8 3.5,-10.6h0.6c0.9,4.7 2.5,8.2 4.9,10.5c2.4,2.3 6,3.4 10.7,3.4c5.4,0 9.4,-1.8 11.9,-5.3c2.6,-3.5 3.9,-9 3.9,-16.4c0,-1.7 -0.1,-3.5 -0.2,-5.2c-0.1,-1.7 -0.4,-3.5 -0.7,-5.5l-0.8,-5.1l-10.9,1.8l0.9,5.1c0.3,2.1 0.6,3.8 0.8,5.3c0.2,1.4 0.3,2.6 0.3,3.5c0,2.3 -0.4,3.9 -1.3,5c-0.9,1 -2,1.6 -3.4,1.6h-1c-1.7,0 -3,-0.6 -4,-1.9c-1,-1.3 -1.4,-3.3 -1.4,-6.1v-6.3h-11v6.3c0,3.1 -0.6,5.3 -1.9,6.5c-1.3,1.2 -3.3,1.9 -6.2,1.9c-1.7,0 -3.4,-0.3 -5.1,-0.8c-1.7,-0.5 -3.3,-1.1 -4.9,-1.9l3.5,-7.3l-9.9,-4.8l-3.9,8.1c-0.9,1.9 -2.2,3.3 -3.8,4c-1.6,0.8 -4,1.1 -7.2,1.1h-3.1c-5.3,0 -8,-2.3 -8,-7v-14.3h-11v14.3c0,1.4 -0.3,2.5 -1.1,3.5c-0.7,0.9 -1.9,1.6 -3.6,2.1c-1.7,0.5 -4.1,0.9 -7.2,1.1c-3.1,0.2 -6.9,0.3 -11.6,0.3h-14c-4.3,0 -8,-0.2 -10.9,-0.6c-2.9,-0.4 -5.3,-0.9 -7.1,-1.8c-1.8,-0.8 -3.1,-1.9 -3.9,-3.1c-0.8,-1.3 -1.2,-2.9 -1.2,-4.8c0,-1.7 0.3,-3.5 0.9,-5.7c0.6,-2.1 1.5,-4.3 2.6,-6.5l-9.6,-2.8c-1.3,3.1 -2.3,6.3 -3,9.5c-0.7,3.2 -1.1,6.1 -1.1,8.8c0,4.3 0.7,8 2,10.9c1.4,2.9 3.6,5.3 6.7,7.2c3.1,1.8 7.1,3.1 12.1,4zM40.8,99.8c1.1,1.1 2.5,1.6 4.3,1.6h2c1.7,0 3.1,-0.5 4.3,-1.6c1.1,-1.1 1.6,-2.8 1.6,-5.1c0,-2.3 -0.6,-4 -1.6,-5.1c-1.1,-1.1 -2.5,-1.6 -4.3,-1.6h-2c-1.7,0 -3.1,0.5 -4.3,1.6c-1.1,1.1 -1.6,2.8 -1.6,5.1c0,2.3 0.6,4 1.6,5.1zM184.6,75.2c3.3,3.2 8.3,4.8 15,4.8h10c3.2,0 6.3,-0.1 9.2,-0.5c2.9,-0.3 6,-0.9 9.1,-1.9c3.1,-1 6.5,-2.3 9.9,-4.1c3.5,-1.8 7.5,-4.2 11.8,-7.2l0.4,-0.3c0.7,4.7 2.4,8.2 5.2,10.4c2.8,2.2 6.7,3.4 11.7,3.5h7.4c6.7,-0.1 11.4,-1.8 14.2,-5.2c2.8,-3.4 4.2,-8.7 4.2,-15.8v-53h-12v53c0,2.1 -0.4,3.6 -1.3,4.5c-0.8,1 -2.5,1.4 -5,1.4h-7.4c-2.5,0 -4.3,-0.4 -5.3,-1.1c-1,-0.7 -1.6,-2 -1.6,-3.9h7v-15h-2c-3,0 -6,-0.2 -9.1,-0.6c-3.1,-0.4 -5.9,-1 -8.6,-1.7l-19.3,-5c-1.6,-0.4 -2.9,-0.7 -4,-1c-1.1,-0.3 -2,-0.5 -2.8,-0.6c-0.8,-0.1 -1.4,-0.2 -2,-0.3c-0.6,-0.1 -1.1,-0.1 -1.6,-0.1c-4.2,0 -7.3,1.1 -9.3,3.3c-2,2.2 -3,5.7 -3,10.4v7.7h11.5v-7.5l15.1,3.7l16,3.4v0.5l-3.7,1.8c-2.9,1.4 -5.6,2.5 -8.1,3.3c-2.5,0.8 -5.1,1.4 -7.8,1.8c-2.7,0.4 -5.5,0.7 -8.4,0.8c-3,0.1 -6.3,0.1 -10.1,0.1h-9.9c-2.9,0 -5,-0.5 -6.2,-1.4c-1.2,-1 -1.8,-3 -1.8,-6v-51.6h-12v53.6c0,7.2 1.6,12.4 4.9,15.6zM316.6,6h-12v74h12zM350.9,65.8c-0.5,2.9 -0.7,6.5 -0.7,10.8v33.8h12v-33.8c0,-2.3 0.1,-4.3 0.2,-5.8c0.1,-1.6 0.3,-2.9 0.7,-3.9c0.3,-1 0.7,-1.8 1.3,-2.4c0.5,-0.6 1.2,-1.1 2.1,-1.4l2.3,-1l0.4,0.5c-1.5,2.1 -2.3,4.3 -2.3,6.6c0,3.2 1.2,5.8 3.7,7.8c2.5,2 5.7,3 9.8,3h16.9v-8.4l0.6,-0.1c1.7,2.9 3.8,5.1 6.3,6.5c2.5,1.4 6,2 10.4,2c4.2,0 7.4,-1.1 9.6,-3.3c2.2,-2.2 3.7,-5.6 4.6,-10.3h0.6c0.9,4.7 2.8,8.1 5.7,10.3c2.9,2.2 7,3.3 12.5,3.3h8.1c3.6,0 7.1,-0.4 10.5,-1.3c3.4,-0.8 6.6,-2.2 9.7,-4.2c3.1,1.9 6.5,3.3 10.3,4.2c3.8,0.8 7.5,1.3 11.2,1.3h1c3.7,0 6.7,-0.4 8.9,-1.3c2.3,-0.8 4.2,-2.3 5.8,-4.3l26.7,8.2l9.5,-14.1v-2.9c0,-8.7 -1.6,-15.6 -4.8,-20.5c-3.2,-4.9 -7.9,-7.4 -14.2,-7.4c-2.4,0 -4.5,0.4 -6.3,1.2c-1.8,0.8 -3.5,1.9 -5,3.3c-1.5,1.4 -2.7,3 -3.8,4.9c-1.1,1.9 -2,3.9 -2.9,6l-2.8,6.9c-0.7,1.9 -1.7,3.2 -2.8,3.9c-1.1,0.7 -2.9,1.1 -5.4,1.1h-12.2l-0.1,-0.3c1.6,-1.3 3,-2.4 4,-3.5c1.1,-1.1 2,-2.2 2.7,-3.4c0.7,-1.2 1.2,-2.4 1.6,-3.8c0.3,-1.4 0.5,-3 0.5,-4.8c0,-5.9 -1.8,-10.2 -5.4,-12.9c-3.6,-2.7 -9.3,-4.1 -17,-4.1c-3.5,0 -7.2,0.4 -10.8,1.3c-3.7,0.8 -7.2,2 -10.6,3.5v15.5l9.7,11.9l-0.2,0.5h-16.5c-4.7,0 -7,-2.3 -7,-7v-52h-12v52c0,4.7 -2.7,7 -8,7h-5.5c-2.2,0 -3.9,-0.3 -5,-1c-1.1,-0.7 -2,-2 -2.8,-4.1l-7.9,-21.2h-13.2l-20,9.5c-3.1,1.5 -5.6,3 -7.6,4.5c-2,1.5 -3.6,3.4 -4.8,5.5c-1.2,2.1 -2,4.7 -2.5,7.6zM375.9,64c-1,-0.7 -1.6,-1.7 -1.6,-3c0,-1.9 1.7,-3.6 5,-4.9l10.5,-4.2l5,13.2h-14.7c-1.8,0 -3.2,-0.3 -4.3,-1.1zM476.6,64.5l-13,-15.3v-0.6c1.5,-0.3 3.4,-0.6 5.5,-0.9c2.1,-0.3 4.2,-0.4 6.3,-0.4c4.6,0 7.8,0.4 9.7,1.2c1.8,0.8 2.8,2.2 2.8,4.1c0,0.7 -0.1,1.4 -0.3,1.9c-0.2,0.5 -0.5,1 -0.8,1.5c-0.4,0.5 -0.9,1 -1.6,1.6c-0.7,0.5 -1.5,1.2 -2.4,2zM538.6,66.6l-20.1,-6.1l0.2,-0.6c0.8,-2.5 2,-4.3 3.5,-5.4c1.6,-1.1 3.4,-1.7 5.5,-1.7c3.3,0 6,1.1 7.9,3.4c1.9,2.3 2.9,5.4 2.9,9.4z" /></defs>
                <use href="#boot-word" class="boot-line" />
                <use href="#boot-word" class="boot-ink" />
            </svg>
            <p id="boot-note">جارٍ تحميل الموقع…</p>
            <button id="boot-again" type="button" hidden>إعادة المحاولة</button>
        </div>
        <style>
            #boot { position: fixed; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 16px; padding: 24px; text-align: center; background: #F3F5F5; color: #4B5757; font: 500 16px/1.7 system-ui, sans-serif; }
            #boot svg { width: min(76vw, 400px); height: auto; overflow: visible; }
            .boot-line { stroke: #B9C4C4; stroke-width: 1.5; }
            .boot-ink { fill: #C87828; animation: boot-fill 2.6s cubic-bezier(0.6, 0, 0.3, 1) infinite; }
            .boot-lost .boot-ink { display: none; }
            .dark .boot-line { stroke: #465454; }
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
