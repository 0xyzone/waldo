@php
    $isLocal = \App\Helpers\FaviconHelper::isLocal();
    $record = $employee;
@endphp

<div class="ep-root relative min-h-screen overflow-x-hidden">
    <style>
        .ep-root {
            --ep-bg: #f6f7fa;
            --ep-surface: rgba(255, 255, 255, 0.86);
            --ep-surface-2: #eef1f6;
            --ep-ink: #090d16;
            --ep-ink-soft: #526077;
            --ep-hairline: rgba(9, 13, 22, 0.09);
            --ep-accent: {{ $isLocal ? '#2563eb' : '#ea580c' }};
            --ep-accent-glow: {{ $isLocal ? 'rgba(56, 189, 248, 0.18)' : 'rgba(249, 115, 22, 0.18)' }};
            background-color: var(--ep-bg);
            color: var(--ep-ink);
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            transition: background-color 0.35s ease, color 0.35s ease;
        }

        html.dark .ep-root {
            --ep-bg: #06070a;
            --ep-surface: rgba(12, 15, 23, 0.78);
            --ep-surface-2: #121724;
            --ep-ink: #f8fafc;
            --ep-ink-soft: #94a3b8;
            --ep-hairline: rgba(248, 250, 252, 0.085);
            --ep-accent: {{ $isLocal ? '#38bdf8' : '#f97316' }};
            --ep-accent-glow: {{ $isLocal ? 'rgba(56, 189, 248, 0.24)' : 'rgba(249, 115, 22, 0.24)' }};
        }

        .ep-nav-glass {
            background: color-mix(in srgb, var(--ep-bg) 78%, transparent);
            border: 1px solid var(--ep-hairline);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
        }

        .ep-reveal {
            opacity: 0;
            transform: translateY(18px);
            transition: opacity 0.55s cubic-bezier(0.22, 1, 0.36, 1), transform 0.55s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .ep-reveal.is-visible {
            opacity: 1;
            transform: translateY(0);
        }

        @media (prefers-reduced-motion: reduce) {
            .ep-reveal {
                opacity: 1;
                transform: none;
                transition: none;
            }
        }
    </style>

    {{-- Ambient Three.js Canvas --}}
    <div class="pointer-events-none fixed inset-0 z-0 overflow-hidden">
        <canvas
            id="employee-3d-canvas"
            data-env="{{ $isLocal ? 'local' : 'production' }}"
            class="h-full w-full"
        ></canvas>
    </div>

    {{-- Floating Minimal Top Navigation --}}
    <header class="sticky top-0 z-40 px-4 pt-4 sm:px-8 sm:pt-5">
        <div class="ep-nav-glass mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 rounded-full px-4 py-2.5 sm:px-6">
            <div class="flex items-center gap-3">
                <a
                    href="{{ \App\Filament\Resources\Employees\EmployeeResource::getUrl('index') }}"
                    class="inline-flex items-center gap-2 rounded-full border border-[var(--ep-hairline)] bg-[var(--ep-surface-2)] px-3.5 py-1.5 text-xs font-medium text-[var(--ep-ink)] transition hover:opacity-80"
                >
                    <span aria-hidden="true">←</span>
                    <span>Employees</span>
                </a>

                <span class="hidden text-xs text-[var(--ep-ink-soft)] sm:inline">
                    Waldo <span style="color: var(--ep-accent);">Kamkaj</span>
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                {{ $this->editAction }}
                {{ $this->contractStatusAction }}

                <div class="relative" x-data="{ openMenu: false }">
                    <button
                        type="button"
                        @click="openMenu = !openMenu"
                        @click.outside="openMenu = false"
                        class="inline-flex items-center gap-1.5 rounded-full border border-[var(--ep-hairline)] bg-[var(--ep-surface-2)] px-3.5 py-1.5 text-xs font-medium text-[var(--ep-ink)] transition hover:opacity-85"
                    >
                        <span>Actions</span>
                        <span class="text-[10px]" aria-hidden="true">▾</span>
                    </button>

                    <div
                        x-show="openMenu"
                        x-transition.opacity.duration.150ms
                        x-cloak
                        class="ep-nav-glass absolute right-0 mt-2 flex w-52 flex-col gap-1 rounded-2xl p-2 shadow-xl"
                    >
                        @if ($this->onboardAction->isVisible())
                            <div @click="openMenu = false">{{ $this->onboardAction }}</div>
                        @endif
                        @if ($this->suspendAction->isVisible())
                            <div @click="openMenu = false">{{ $this->suspendAction }}</div>
                        @endif
                        @if ($this->terminateAction->isVisible())
                            <div @click="openMenu = false">{{ $this->terminateAction }}</div>
                        @endif
                        @if ($this->markManagerAction->isVisible())
                            <div @click="openMenu = false">{{ $this->markManagerAction }}</div>
                        @endif
                        @if ($this->removeManagerAction->isVisible())
                            <div @click="openMenu = false">{{ $this->removeManagerAction }}</div>
                        @endif
                    </div>
                </div>

                <button
                    id="ep-theme-toggle"
                    type="button"
                    aria-label="Toggle theme"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-[var(--ep-hairline)] bg-[var(--ep-surface-2)] text-xs text-[var(--ep-ink)] transition hover:opacity-80"
                >
                    <span id="ep-sun" class="hidden">☀</span>
                    <span id="ep-moon">☾</span>
                </button>
            </div>
        </div>
    </header>

    {{-- Main Standalone Editorial Content --}}
    <main class="relative z-10 mx-auto max-w-6xl px-4 py-8 sm:px-8 sm:py-12">
        <div class="ep-reveal is-visible">
            @include('filament.resources.employees.components.employee-profile-view', ['record' => $record])
        </div>
    </main>

    <x-filament-actions::modals />

    <script>
        (function () {
            const html = document.documentElement;
            const btn = document.getElementById('ep-theme-toggle');
            const sun = document.getElementById('ep-sun');
            const moon = document.getElementById('ep-moon');
            const channel = typeof BroadcastChannel !== 'undefined' ? new BroadcastChannel('waldo-theme') : null;

            function syncIcons() {
                const dark = html.classList.contains('dark');
                if (sun) sun.classList.toggle('hidden', !dark);
                if (moon) moon.classList.toggle('hidden', dark);
            }
            syncIcons();

            btn?.addEventListener('click', () => {
                const nextDark = !html.classList.contains('dark');
                const nextTheme = nextDark ? 'dark' : 'light';
                html.classList.toggle('dark', nextDark);
                try { localStorage.setItem('theme', nextTheme); } catch (_) {}
                window.dispatchEvent(new CustomEvent('theme-changed', { detail: nextTheme }));
                if (channel) {
                    try { channel.postMessage({ theme: nextTheme }); } catch (_) {}
                }
                syncIcons();
            });

            window.addEventListener('storage', (e) => {
                if (e.key === 'theme') {
                    setTimeout(syncIcons, 10);
                }
            });
            if (channel) {
                channel.addEventListener('message', () => setTimeout(syncIcons, 10));
            }
        })();
    </script>
</div>
