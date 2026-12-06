{{-- PWA Meta Tags, iOS Startup Splash Images & Cold-Launch Splash Screen --}}
@php
    $isLocalEnv = \App\Helpers\FaviconHelper::isLocal();
    $icon32 = $isLocalEnv ? asset('img/logo-http.png') : asset('pwa-icons/favicon-32x32.png');
    $icon16 = $isLocalEnv ? asset('img/logo-http.png') : asset('pwa-icons/favicon-16x16.png');
    $appVersion = \App\Services\ChangelogService::getCurrentVersion();
@endphp
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="Kamkaj">
<link rel="apple-touch-icon" href="{{ asset('pwa-icons/apple-touch-icon.png') }}">
<link rel="apple-touch-startup-image" href="{{ asset('pwa-icons/splash-1290x2796.png') }}" media="(device-width: 430px) and (device-height: 932px) and (-webkit-device-pixel-ratio: 3)">
<link rel="apple-touch-startup-image" href="{{ asset('pwa-icons/splash-1179x2556.png') }}" media="(device-width: 393px) and (device-height: 852px) and (-webkit-device-pixel-ratio: 3)">
<link rel="apple-touch-startup-image" href="{{ asset('pwa-icons/splash-1170x2532.png') }}" media="(device-width: 390px) and (device-height: 844px) and (-webkit-device-pixel-ratio: 3)">
<link rel="apple-touch-startup-image" href="{{ asset('pwa-icons/splash-828x1792.png') }}" media="(device-width: 414px) and (device-height: 896px) and (-webkit-device-pixel-ratio: 2)">
<link rel="apple-touch-startup-image" href="{{ asset('pwa-icons/splash-2048x2732.png') }}" media="(device-width: 1024px) and (device-height: 1366px) and (-webkit-device-pixel-ratio: 2)">
<link rel="icon" type="image/png" sizes="32x32" href="{{ $icon32 }}">
<link rel="icon" type="image/png" sizes="16x16" href="{{ $icon16 }}">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" media="(prefers-color-scheme: light)" content="#f6f7fa">
<meta name="theme-color" media="(prefers-color-scheme: dark)" content="#06070a">
<meta name="vapid-public-key" content="{{ config('webpush.vapid.public_key') ?: env('VAPID_PUBLIC_KEY', '') }}">
<meta name="csrf-token" content="{{ csrf_token() }}">

<style>
    #kamkaj-pwa-splash {
        position: fixed;
        inset: 0;
        z-index: 99999;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 1.35rem;
        background-color: #06070a;
        background-image:
            radial-gradient(ellipse 46% 38% at 50% 46%, {{ $isLocalEnv ? 'rgba(56, 189, 248, 0.16)' : 'rgba(249, 115, 22, 0.16)' }}, transparent 72%),
            linear-gradient(to right, rgba(255, 255, 255, 0.032) 1px, transparent 1px),
            linear-gradient(to bottom, rgba(255, 255, 255, 0.032) 1px, transparent 1px);
        background-size: 100% 100%, 56px 56px, 56px 56px;
        opacity: 1;
        transition: opacity 0.42s cubic-bezier(0.16, 1, 0.3, 1), transform 0.42s cubic-bezier(0.16, 1, 0.3, 1);
    }

    #kamkaj-pwa-splash.is-leaving {
        opacity: 0;
        transform: scale(1.03);
        pointer-events: none;
    }

    #kamkaj-pwa-splash-bar {
        width: 120px;
        height: 2px;
        border-radius: 99px;
        background: rgba(255, 255, 255, 0.08);
        overflow: hidden;
    }

    #kamkaj-pwa-splash-bar > span {
        display: block;
        width: 100%;
        height: 100%;
        transform-origin: left center;
        transform: scaleX(0);
        background: linear-gradient(90deg, {{ $isLocalEnv ? '#38bdf8, #3b82f6' : '#f97316, #facc15' }});
        animation: kamkaj-splash-load 0.65s cubic-bezier(0.22, 1, 0.36, 1) forwards;
    }

    @keyframes kamkaj-splash-load {
        to { transform: scaleX(1); }
    }
</style>

<script>
    (function () {
        var isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        var hasSeenSplash = false;
        try {
            hasSeenSplash = sessionStorage.getItem('kamkaj_pwa_splash_v2') === '1';
        } catch (_) {}

        if (isStandalone && !hasSeenSplash && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            try {
                sessionStorage.setItem('kamkaj_pwa_splash_v2', '1');
            } catch (_) {}

            document.addEventListener('DOMContentLoaded', function () {
                if (document.getElementById('kamkaj-pwa-splash')) return;

                var splash = document.createElement('div');
                splash.id = 'kamkaj-pwa-splash';
                splash.setAttribute('aria-hidden', 'true');
                splash.innerHTML = '' +
                    '<svg width="88" height="58" viewBox="0 0 960 640" fill="none" style="overflow:visible">' +
                    '  <defs>' +
                    '    <linearGradient id="kk-sp-a" x1="0" y1="60" x2="0" y2="590" gradientUnits="userSpaceOnUse">' +
                    '      <stop offset="0%" stop-color="{{ $isLocalEnv ? "#3bd8ed" : "#ed4f3b" }}"/>' +
                    '      <stop offset="50%" stop-color="{{ $isLocalEnv ? "#3a98f7" : "#f79a3b" }}"/>' +
                    '      <stop offset="100%" stop-color="{{ $isLocalEnv ? "#0933fd" : "#fdd40a" }}"/>' +
                    '    </linearGradient>' +
                    '    <linearGradient id="kk-sp-b" x1="0" y1="60" x2="0" y2="590" gradientUnits="userSpaceOnUse">' +
                    '      <stop offset="0%" stop-color="{{ $isLocalEnv ? "#29e4e8" : "#e82d2a" }}"/>' +
                    '      <stop offset="50%" stop-color="{{ $isLocalEnv ? "#2589f5" : "#f26b2a" }}"/>' +
                    '      <stop offset="100%" stop-color="{{ $isLocalEnv ? "#1751fb" : "#f7a41a" }}"/>' +
                    '    </linearGradient>' +
                    '  </defs>' +
                    '  <path d="M 110 114 Q 235 290 295 523" stroke="url(#kk-sp-a)" stroke-width="156" stroke-linecap="round" opacity="0.9"/>' +
                    '  <path d="M 295 523 Q 355 290 480 114" stroke="url(#kk-sp-b)" stroke-width="156" stroke-linecap="round" opacity="0.9"/>' +
                    '  <path d="M 480 114 Q 605 290 665 523" stroke="url(#kk-sp-a)" stroke-width="156" stroke-linecap="round" opacity="0.9"/>' +
                    '  <path d="M 665 523 Q 725 290 850 114" stroke="url(#kk-sp-b)" stroke-width="156" stroke-linecap="round" opacity="0.9"/>' +
                    '</svg>' +
                    '<div style="display:flex;align-items:center;gap:0.65rem;font-family:\'Plus Jakarta Sans\',system-ui,sans-serif;font-weight:300;letter-spacing:-0.02em;font-size:1.35rem;color:#f8fafc;">' +
                    '  <span>Waldo <strong style="font-weight:600;color:{{ $isLocalEnv ? "#38bdf8" : "#fb923c" }};">Kamkaj</strong></span>' +
                    '  <span style="font-family:monospace;font-size:0.68rem;padding:0.2rem 0.55rem;border-radius:9999px;border:1px solid {{ $isLocalEnv ? "rgba(56,189,248,0.34)" : "rgba(249,115,22,0.34)" }};color:{{ $isLocalEnv ? "#7dd3fc" : "#fdba74" }};">v{{ $appVersion }}</span>' +
                    '</div>' +
                    '<div id="kamkaj-pwa-splash-bar"><span></span></div>';

                document.body.appendChild(splash);

                setTimeout(function () {
                    splash.classList.add('is-leaving');
                    setTimeout(function () {
                        splash.remove();
                    }, 460);
                }, 720);
            }, { once: true });
        }

        // Register Service Worker
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/sw.js', { scope: '/' })
                    .then(function (registration) {
                        registration.update().catch(function() {});
                        registration.addEventListener('updatefound', function () {
                            var installingWorker = registration.installing;
                            if (installingWorker) {
                                installingWorker.addEventListener('statechange', function () {
                                    if (installingWorker.state === 'installed' && navigator.serviceWorker.controller) {
                                        console.log('[PWA] New version of Kamkaj available.');
                                    }
                                });
                            }
                        });
                    })
                    .catch(function (error) {
                        console.warn('[PWA] Service Worker registration failed:', error);
                    });
            });
        }

        window.deferredPWAInstallPrompt = null;
        window.isPWAInstalled = isStandalone;

        window.addEventListener('beforeinstallprompt', function (e) {
            e.preventDefault();
            window.deferredPWAInstallPrompt = e;
            window.dispatchEvent(new CustomEvent('pwa-prompt-available'));
        });

        window.addEventListener('appinstalled', function () {
            window.deferredPWAInstallPrompt = null;
            window.isPWAInstalled = true;
            window.dispatchEvent(new CustomEvent('pwa-installed'));
            console.log('[PWA] Kamkaj was successfully installed.');
        });
    })();
</script>
