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
        {{-- Left Full-Bleed Open Editorial Space (Zero Box / Zero Card Border) --}}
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
            </div>

            <div class="wk-login-editorial-hero">
                <h2 class="wk-login-display">
                    <span class="block">Waldo</span>
                    <span class="block wk-login-display-accent">Kamkaj.</span>
                </h2>
                <p class="wk-login-tagline">
                    Official private operations portal.
                </p>
            </div>

            <div class="wk-login-editorial-foot">
                <span>Waldo Dynasty</span>
                <span class="wk-login-sep" aria-hidden="true"></span>
                <span>Biometrics</span>
                <span class="wk-login-sep" aria-hidden="true"></span>
                <span>Contracts</span>
                <span class="wk-login-sep" aria-hidden="true"></span>
                <span>Documents</span>
            </div>
        </section>

        {{-- Right Docked Frosted Auth Form Card --}}
        <section class="wk-login-card-wrap">
            <div class="wk-login-card">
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
        </section>
    </div>

    @if (! $this instanceof \Filament\Tables\Contracts\HasTable)
        <x-filament-actions::modals />
    @endif

    {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::SIMPLE_PAGE_END, scopes: $this->getRenderHookScopes()) }}
</div>
