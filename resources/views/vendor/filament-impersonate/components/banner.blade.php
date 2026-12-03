@props(['style', 'display', 'fixed', 'position'])

@php
use App\Models\User;
use Filament\Facades\Filament;
use STS\FilamentImpersonate\Facades\Impersonation;

$impersonatorGuard = Impersonation::getImpersonatorGuardUsingName();
$currentPanelGuard = Filament::getAuthGuard();
$shouldShowBanner = Impersonation::isImpersonating()
    && $currentPanelGuard
    && $impersonatorGuard === $currentPanelGuard;
@endphp

@if($shouldShowBanner)

@php
$user = Filament::auth()->user();
$impersonatedName = blank($user)
    ? '(No user found)'
    : ($display ?? Filament::getUserName($user));
$impersonatedMeta = $user instanceof User
    ? ($user->email ?: $user->username)
    : null;
$impersonator = Impersonation::getImpersonator();
$impersonatorName = $impersonator instanceof User ? $impersonator->name : null;

$fixed = $fixed ?? config('filament-impersonate.banner.fixed', true);
$position = $position ?? config('filament-impersonate.banner.position', 'top');
$borderPosition = $position === 'top' ? 'bottom' : 'top';
@endphp

<style>
    :root {
        --impersonate-banner-height: 44px;
    }

    @if($fixed)
        body {
            margin-{{ $position }}: var(--impersonate-banner-height);
        }

        body.fi-body {
            min-height: calc(100dvh - var(--impersonate-banner-height));
        }

        body.fi-body .fi-main-ctn {
            min-height: calc(100dvh - var(--impersonate-banner-height));
        }

        body.fi-body-has-topbar .fi-main-ctn {
            min-height: calc(100dvh - 4rem - var(--impersonate-banner-height));
        }
    @else
        html {
            margin-{{ $position }}: var(--impersonate-banner-height);
        }
    @endif

    #impersonate-banner {
        position: {{ $fixed ? 'fixed' : 'absolute' }};
        height: var(--impersonate-banner-height);
        {{ $position }}: 0;
        left: 0;
        right: 0;
        width: 100%;
        padding: 0 1rem;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.75rem;
        background: rgba(255, 251, 235, 0.96);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        color: #0f172a;
        border-{{ $borderPosition }}: 1px solid rgba(249, 115, 22, 0.25);
        font-family: var(--font-sans, 'Plus Jakarta Sans', system-ui, sans-serif);
        font-size: 0.8125rem;
        z-index: 45;
    }

    :is(.dark, :root.dark) #impersonate-banner {
        background: linear-gradient(90deg, #0b0f19 0%, #141926 50%, #0b0f19 100%);
        color: #f8fafc;
        border-{{ $borderPosition }}: 1px solid rgba(249, 115, 22, 0.28);
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.35);
    }

    #impersonate-banner .imp-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.2rem 0.6rem;
        border-radius: 9999px;
        background: rgba(249, 115, 22, 0.12);
        border: 1px solid rgba(249, 115, 22, 0.28);
        color: #c2410c;
        font-size: 0.6875rem;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        flex-shrink: 0;
    }

    :is(.dark, :root.dark) #impersonate-banner .imp-badge {
        background: rgba(249, 115, 22, 0.14);
        border-color: rgba(251, 146, 60, 0.3);
        color: #fb923c;
    }

    #impersonate-banner .imp-dot {
        width: 6px;
        height: 6px;
        border-radius: 9999px;
        background: #f97316;
        box-shadow: 0 0 8px rgba(249, 115, 22, 0.75);
    }

    #impersonate-banner .imp-identity {
        display: flex;
        align-items: center;
        gap: 0.4rem;
        min-width: 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    #impersonate-banner .imp-label {
        color: #475569;
        font-weight: 500;
    }

    :is(.dark, :root.dark) #impersonate-banner .imp-label {
        color: #94a3b8;
    }

    #impersonate-banner .imp-target {
        color: #0f172a;
        font-weight: 700;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    :is(.dark, :root.dark) #impersonate-banner .imp-target {
        color: #ffffff;
    }

    #impersonate-banner .imp-meta {
        color: #64748b;
        font-family: var(--font-mono, monospace);
        font-size: 0.72rem;
    }

    :is(.dark, :root.dark) #impersonate-banner .imp-meta {
        color: #94a3b8;
    }

    #impersonate-banner .imp-by {
        display: none;
        align-items: center;
        gap: 0.35rem;
        padding: 0.15rem 0.55rem;
        border-radius: 9999px;
        background: rgba(15, 23, 42, 0.05);
        border: 1px solid rgba(15, 23, 42, 0.08);
        color: #475569;
        font-size: 0.72rem;
        flex-shrink: 0;
    }

    :is(.dark, :root.dark) #impersonate-banner .imp-by {
        background: rgba(255, 255, 255, 0.05);
        border-color: rgba(255, 255, 255, 0.09);
        color: #cbd5e1;
    }

    @media (min-width: 768px) {
        #impersonate-banner .imp-by {
            display: inline-flex;
        }
    }

    #impersonate-banner a.imp-leave-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.375rem;
        padding: 0.3rem 0.8rem;
        border-radius: 0.55rem;
        background: linear-gradient(135deg, #f97316, #ea580c);
        color: #ffffff;
        font-size: 0.75rem;
        font-weight: 700;
        text-decoration: none;
        box-shadow: 0 2px 10px rgba(249, 115, 22, 0.28);
        flex-shrink: 0;
        white-space: nowrap;
        transition: transform 0.15s ease, box-shadow 0.15s ease, filter 0.15s ease;
    }

    #impersonate-banner a.imp-leave-btn:hover {
        filter: brightness(1.06);
        box-shadow: 0 4px 14px rgba(249, 115, 22, 0.4);
        transform: translateY(-1px);
    }

    #impersonate-banner a.imp-leave-btn:active {
        transform: scale(0.97);
    }

    @media (max-width: 639px) {
        #impersonate-banner .imp-badge-text,
        #impersonate-banner .imp-meta,
        #impersonate-banner .imp-label {
            display: none;
        }
    }

    @if($fixed)
        @if($position === 'top')
            body.fi-body .fi-sidebar {
                top: calc(4rem + var(--impersonate-banner-height));
                height: calc(100dvh - 4rem - var(--impersonate-banner-height));
            }
            .fi-topbar-ctn {
                top: var(--impersonate-banner-height);
            }
            .fi-modal.fi-modal-slide-over > .fi-modal-window-ctn > .fi-modal-window {
                padding-top: var(--impersonate-banner-height);
            }
        @else
            body.fi-body .fi-sidebar {
                height: calc(100dvh - 4rem - var(--impersonate-banner-height));
            }
            .fi-page-main {
                padding-bottom: var(--impersonate-banner-height);
            }
            .fi-modal.fi-modal-slide-over > .fi-modal-window-ctn > .fi-modal-window {
                padding-bottom: var(--impersonate-banner-height);
            }
        @endif
    @endif

    @media print {
        html, body {
            margin-top: 0;
            margin-bottom: 0;
        }

        body.fi-body {
            min-height: auto;
        }

        #impersonate-banner {
            display: none;
        }
    }
</style>

<div id="impersonate-banner" role="status" aria-live="polite">
    <span class="imp-badge">
        <span class="imp-dot" aria-hidden="true"></span>
        <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
        </svg>
        <span class="imp-badge-text">Impersonating</span>
    </span>

    <div class="imp-identity">
        <span class="imp-label">Viewing as</span>
        <strong class="imp-target">{{ $impersonatedName }}</strong>
        @if($impersonatedMeta)
            <span class="imp-meta">({{ $impersonatedMeta }})</span>
        @endif
    </div>

    @if($impersonatorName)
        <span class="imp-by">
            from <strong>{{ $impersonatorName }}</strong>
        </span>
    @endif

    <a href="{{ route('filament-impersonate.leave') }}" class="imp-leave-btn">
        <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3" />
        </svg>
        <span>Leave</span>
    </a>
</div>
@endif
