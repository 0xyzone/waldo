@php
    $isLocal = \App\Helpers\FaviconHelper::isLocal();
    $heading = $this->getHeading();
    $subheading = $this->getSubheading();
@endphp

<div class="fi-simple-page wk-login-page">
    {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::SIMPLE_PAGE_START, scopes: $this->getRenderHookScopes()) }}

    {{-- Full-Bleed Edge-to-Edge Viewport 3D Brand Canvas --}}
    <div wire:ignore class="wk-login-bg-stage" aria-hidden="true">
        <canvas
            id="waldo-3d-canvas"
            data-mode="login-full"
            data-env="{{ $isLocal ? 'local' : 'prod' }}"
            class="block h-full w-full"
        ></canvas>
        @vite(['resources/js/welcome-3d.js'])
    </div>

    <div class="wk-login-viewport" data-env="{{ $isLocal ? 'local' : 'prod' }}">
        {{-- Left Full-Bleed Open Editorial Space --}}
        <section class="wk-login-editorial" aria-label="Waldo Kamkaj identity">
            <div class="wk-login-editorial-top">
                <span class="wk-login-env-badge">
                    <span class="wk-login-env-dot" aria-hidden="true"></span>
                    <span>{{ $isLocal ? 'Local Sandbox' : 'Enterprise Portal' }}</span>
                </span>

                <a href="{{ url('/') }}" class="wk-login-home-link">
                    <span>Homepage</span>
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 19.5 15-15m0 0H8.25m11.25 0v11.25" />
                    </svg>
                </a>

                <button
                    type="button"
                    wire:ignore
                    onclick="(function(){var d=document.documentElement;var next=d.classList.contains('dark')?'light':'dark';d.classList.toggle('dark',next==='dark');try{localStorage.setItem('theme',next);localStorage.removeItem('waldo_welcome_theme');}catch(_){}window.dispatchEvent(new CustomEvent('theme-changed',{detail:next}));})()"
                    class="wk-login-theme-btn"
                    title="Toggle Dark / Light Theme"
                    aria-label="Toggle Dark / Light Theme"
                >
                    <svg class="wk-icon-to-light h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
                    </svg>
                    <svg class="wk-icon-to-dark h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z" />
                    </svg>
                </button>
            </div>

            <div class="wk-login-editorial-hero">
                <div class="wk-login-accent-rule" aria-hidden="true"></div>
                <h2 class="wk-login-display">
                    <span class="block">Waldo</span>
                    <span class="block wk-login-display-accent">Kamkaj.</span>
                </h2>
                <p class="wk-login-tagline">
                    HR, attendance, payroll, and documents in one place.
                </p>
            </div>

            <div class="wk-login-editorial-foot">
                <span>Staff</span>
                <span class="wk-login-sep" aria-hidden="true"></span>
                <span>Biometrics</span>
                <span class="wk-login-sep" aria-hidden="true"></span>
                <span>Overtime</span>
                <span class="wk-login-sep" aria-hidden="true"></span>
                <span>Documents</span>
            </div>
        </section>

        {{-- Right Docked Frosted Auth Form Card --}}
        <section class="wk-login-card-wrap">
            <div class="flex w-full max-w-[460px] flex-col">
                <div wire:ignore class="w-full">
                    <x-panel-notices-banner variant="login" />
                </div>

                <div class="wk-login-card">
                <div class="wk-login-mobile-top">
                    <span class="wk-login-env-badge">
                        <span class="wk-login-env-dot" aria-hidden="true"></span>
                        <span>{{ $isLocal ? 'Local Sandbox' : 'Enterprise Portal' }}</span>
                    </span>

                    <button
                        type="button"
                        wire:ignore
                        onclick="(function(){var d=document.documentElement;var next=d.classList.contains('dark')?'light':'dark';d.classList.toggle('dark',next==='dark');try{localStorage.setItem('theme',next);localStorage.removeItem('waldo_welcome_theme');}catch(_){}window.dispatchEvent(new CustomEvent('theme-changed',{detail:next}));})()"
                        class="wk-login-theme-btn"
                        title="Toggle Dark / Light Theme"
                        aria-label="Toggle Dark / Light Theme"
                    >
                        <svg class="wk-icon-to-light h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
                        </svg>
                        <svg class="wk-icon-to-dark h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z" />
                        </svg>
                    </button>
                </div>

                <header class="fi-simple-header">
                    <x-filament-panels::logo />

                    @if (filled($heading))
                        <h1 class="fi-simple-header-heading">
                            {{ $heading }}
                        </h1>
                    @endif

                    @if (filled($subheading))
                        <p class="fi-simple-header-subheading">
                            {{ $subheading }}
                        </p>
                    @endif
                </header>

                <div class="wk-login-form-body">
                    {{ $this->content }}
                </div>

                <div class="wk-login-mobile-foot">
                    <a href="{{ url('/') }}" class="wk-login-home-link">
                        <span>Explore Homepage</span>
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 19.5 15-15m0 0H8.25m11.25 0v11.25" />
                        </svg>
                    </a>
                </div>
                </div>
            </div>
        </section>
    </div>

    @if (! $this instanceof \Filament\Tables\Contracts\HasTable)
        <x-filament-actions::modals />
    @endif

    {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::SIMPLE_PAGE_END, scopes: $this->getRenderHookScopes()) }}
</div>
