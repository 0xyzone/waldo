@props(['style', 'display', 'fixed', 'position'])

@php
use App\Http\Controllers\ImpersonationSwitchController;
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
$canSwitchUsers = ImpersonationSwitchController::impersonatorCanSwitch(
    $impersonator instanceof User ? $impersonator : null
);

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
        #impersonate-banner .imp-label,
        #impersonate-banner .imp-switch-word-user {
            display: none;
        }
    }

    #impersonate-banner .imp-switch-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.28rem 0.65rem;
        border-radius: 0.55rem;
        background: rgba(15, 23, 42, 0.06);
        border: 1px solid rgba(15, 23, 42, 0.14);
        color: #1e293b;
        font-size: 0.75rem;
        font-weight: 600;
        cursor: pointer;
        flex-shrink: 0;
        white-space: nowrap;
        transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    #impersonate-banner .imp-switch-btn:hover,
    #impersonate-banner .imp-switch-btn.is-open {
        background: rgba(249, 115, 22, 0.12);
        border-color: rgba(249, 115, 22, 0.45);
        color: #c2410c;
    }

    :is(.dark, :root.dark) #impersonate-banner .imp-switch-btn {
        background: rgba(255, 255, 255, 0.07);
        border-color: rgba(255, 255, 255, 0.14);
        color: #e2e8f0;
    }

    :is(.dark, :root.dark) #impersonate-banner .imp-switch-btn:hover,
    :is(.dark, :root.dark) #impersonate-banner .imp-switch-btn.is-open {
        background: rgba(249, 115, 22, 0.16);
        border-color: rgba(251, 146, 60, 0.45);
        color: #fdba74;
    }

    #impersonate-banner .imp-switch-chevron {
        transition: transform 0.16s ease;
    }

    #impersonate-banner .imp-switch-btn.is-open .imp-switch-chevron {
        transform: rotate(180deg);
    }

    #imp-switch-popover {
        position: fixed;
        width: min(360px, calc(100vw - 1.5rem));
        border-radius: 0.75rem;
        background: rgba(255, 255, 255, 0.98);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        border: 1px solid rgba(249, 115, 22, 0.25);
        box-shadow: 0 18px 40px rgba(15, 23, 42, 0.18), 0 0 0 1px rgba(15, 23, 42, 0.05);
        color: #0f172a;
        z-index: 65;
        overflow: hidden;
    }

    #imp-switch-popover[hidden] {
        display: none;
    }

    :is(.dark, :root.dark) #imp-switch-popover {
        background: rgba(15, 20, 32, 0.98);
        border-color: rgba(251, 146, 60, 0.28);
        box-shadow: 0 22px 48px rgba(0, 0, 0, 0.55), 0 0 0 1px rgba(255, 255, 255, 0.06);
        color: #f8fafc;
    }

    .imp-popover-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.55rem 0.75rem 0.35rem;
        font-size: 0.6875rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
    }

    :is(.dark, :root.dark) .imp-popover-head {
        color: #94a3b8;
    }

    .imp-kbd {
        padding: 0.08rem 0.35rem;
        border-radius: 0.25rem;
        font-size: 0.625rem;
        font-family: var(--font-mono, monospace);
        border: 1px solid rgba(100, 116, 139, 0.3);
        color: #64748b;
    }

    .imp-search-wrap {
        position: relative;
        padding: 0.25rem 0.75rem 0.55rem;
        border-bottom: 1px solid rgba(148, 163, 184, 0.18);
    }

    .imp-search-icon {
        position: absolute;
        left: 1.25rem;
        top: 50%;
        transform: translateY(-60%);
        color: #94a3b8;
        pointer-events: none;
    }

    #imp-switch-search {
        width: 100%;
        height: 2rem;
        padding: 0 0.75rem 0 1.85rem;
        border-radius: 0.5rem;
        border: 1px solid rgba(148, 163, 184, 0.32);
        background: rgba(248, 250, 252, 0.9);
        color: #0f172a;
        font-size: 0.78rem;
        outline: none;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    #imp-switch-search:focus {
        border-color: #f97316;
        box-shadow: 0 0 0 2px rgba(249, 115, 22, 0.18);
    }

    :is(.dark, :root.dark) #imp-switch-search {
        background: rgba(255, 255, 255, 0.05);
        border-color: rgba(255, 255, 255, 0.12);
        color: #f8fafc;
    }

    :is(.dark, :root.dark) #imp-switch-search::placeholder {
        color: #64748b;
    }

    #imp-switch-list {
        max-height: 270px;
        overflow-y: auto;
        padding: 0.35rem;
    }

    .imp-switch-item {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.6rem;
        padding: 0.45rem 0.55rem;
        border-radius: 0.5rem;
        border: 0;
        background: transparent;
        color: inherit;
        text-align: left;
        cursor: pointer;
        transition: background 0.12s ease;
    }

    .imp-switch-item:hover,
    .imp-switch-item.is-active {
        background: rgba(249, 115, 22, 0.11);
    }

    :is(.dark, :root.dark) .imp-switch-item:hover,
    :is(.dark, :root.dark) .imp-switch-item.is-active {
        background: rgba(249, 115, 22, 0.16);
    }

    .imp-item-left {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        min-width: 0;
        flex: 1;
    }

    .imp-item-avatar {
        width: 1.75rem;
        height: 1.75rem;
        border-radius: 9999px;
        object-fit: cover;
        flex-shrink: 0;
        border: 1px solid rgba(148, 163, 184, 0.25);
    }

    .imp-item-text {
        min-width: 0;
        display: flex;
        flex-direction: column;
    }

    .imp-item-name {
        font-size: 0.78rem;
        font-weight: 600;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .imp-item-meta {
        font-size: 0.68rem;
        color: #64748b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    :is(.dark, :root.dark) .imp-item-meta {
        color: #94a3b8;
    }

    .imp-item-roles {
        display: flex;
        align-items: center;
        gap: 0.25rem;
        flex-shrink: 0;
    }

    .imp-role-pill {
        padding: 0.12rem 0.42rem;
        border-radius: 9999px;
        font-size: 0.625rem;
        font-weight: 600;
        background: rgba(249, 115, 22, 0.12);
        color: #c2410c;
        border: 1px solid rgba(249, 115, 22, 0.22);
        max-width: 6.5rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    :is(.dark, :root.dark) .imp-role-pill {
        background: rgba(249, 115, 22, 0.15);
        color: #fdba74;
        border-color: rgba(251, 146, 60, 0.25);
    }

    .imp-list-empty {
        padding: 1.25rem 0.75rem;
        text-align: center;
        font-size: 0.76rem;
        color: #64748b;
    }

    :is(.dark, :root.dark) .imp-list-empty {
        color: #94a3b8;
    }

    .imp-popover-foot {
        padding: 0.4rem 0.75rem;
        border-top: 1px solid rgba(148, 163, 184, 0.16);
        font-size: 0.675rem;
        color: #64748b;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    :is(.dark, :root.dark) .imp-popover-foot {
        color: #94a3b8;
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

    @if($canSwitchUsers)
        <button type="button"
            id="imp-switch-trigger"
            class="imp-switch-btn"
            aria-expanded="false"
            aria-haspopup="listbox"
            aria-controls="imp-switch-popover">
            <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
            </svg>
            <span>Switch <span class="imp-switch-word-user">User</span></span>
            <svg width="12" height="12" class="imp-switch-chevron" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.3" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
            </svg>
        </button>
    @endif

    <a href="{{ route('filament-impersonate.leave') }}" class="imp-leave-btn">
        <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3" />
        </svg>
        <span>Leave</span>
    </a>
</div>

@if($canSwitchUsers)
<div id="imp-switch-popover" hidden role="dialog" aria-label="Switch impersonated user" data-position="{{ $position }}">
    <div class="imp-popover-head">
        <span>Switch User</span>
        <span class="imp-kbd">Esc</span>
    </div>
    <div class="imp-search-wrap">
        <svg width="13" height="13" class="imp-search-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
        </svg>
        <input type="text"
            id="imp-switch-search"
            autocomplete="off"
            placeholder="Search name, email, or role..."
            aria-label="Search users" />
    </div>
    <div id="imp-switch-list" role="listbox" aria-label="Active users"></div>
    <div id="imp-switch-footer" class="imp-popover-foot">
        <span>Click user or press Enter</span>
    </div>
</div>

<form id="imp-switch-form" method="POST" action="{{ route('impersonation.switch') }}" style="display: none;">
    @csrf
    <input type="hidden" name="user_id" id="imp-switch-user-id" value="" />
</form>

<script>
    (function () {
        const trigger = document.getElementById('imp-switch-trigger');
        const popover = document.getElementById('imp-switch-popover');
        const searchInput = document.getElementById('imp-switch-search');
        const listEl = document.getElementById('imp-switch-list');
        const footerEl = document.getElementById('imp-switch-footer');
        const formEl = document.getElementById('imp-switch-form');
        const userIdInput = document.getElementById('imp-switch-user-id');

        if (!trigger || !popover || !searchInput || !listEl || !formEl || !userIdInput) {
            return;
        }

        const usersEndpoint = @json(route('impersonation.switch.users'));
        let isOpen = false;
        let users = [];
        let activeIndex = -1;
        let debounceTimer = null;
        let activeAbort = null;
        let isSubmitting = false;

        function positionPopover() {
            const rect = trigger.getBoundingClientRect();
            const width = Math.min(360, window.innerWidth - 24);
            const left = Math.max(12, Math.min(rect.right - width, window.innerWidth - width - 12));
            popover.style.width = width + 'px';
            popover.style.left = left + 'px';

            if (popover.dataset.position === 'bottom') {
                popover.style.top = 'auto';
                popover.style.bottom = (window.innerHeight - rect.top + 8) + 'px';
            } else {
                popover.style.bottom = 'auto';
                popover.style.top = (rect.bottom + 8) + 'px';
            }
        }

        function setEmptyState(message) {
            listEl.textContent = '';
            const empty = document.createElement('div');
            empty.className = 'imp-list-empty';
            empty.textContent = message;
            listEl.appendChild(empty);
        }

        function updateActiveHighlight() {
            const items = listEl.querySelectorAll('.imp-switch-item');
            items.forEach((btn, idx) => {
                const selected = idx === activeIndex;
                btn.classList.toggle('is-active', selected);
                btn.setAttribute('aria-selected', selected ? 'true' : 'false');
                if (selected) {
                    btn.scrollIntoView({ block: 'nearest' });
                }
            });
        }

        function submitSwitch(userId) {
            if (isSubmitting || !userId) return;
            isSubmitting = true;
            userIdInput.value = String(userId);
            trigger.disabled = true;
            formEl.submit();
        }

        function renderUsers(items, totalMatching) {
            users = Array.isArray(items) ? items : [];
            activeIndex = users.length > 0 ? 0 : -1;
            listEl.textContent = '';

            if (users.length === 0) {
                setEmptyState(searchInput.value.trim() ? 'No matching active users found.' : 'No other active users available.');
                footerEl.textContent = '0 users';
                return;
            }

            users.forEach((u, idx) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'imp-switch-item' + (idx === 0 ? ' is-active' : '');
                btn.setAttribute('role', 'option');
                btn.setAttribute('aria-selected', idx === 0 ? 'true' : 'false');

                const left = document.createElement('div');
                left.className = 'imp-item-left';

                const img = document.createElement('img');
                img.className = 'imp-item-avatar';
                img.src = u.avatar || '';
                img.alt = '';
                left.appendChild(img);

                const text = document.createElement('div');
                text.className = 'imp-item-text';

                const name = document.createElement('span');
                name.className = 'imp-item-name';
                name.textContent = u.name || 'User';
                text.appendChild(name);

                if (u.meta) {
                    const meta = document.createElement('span');
                    meta.className = 'imp-item-meta';
                    meta.textContent = u.meta;
                    text.appendChild(meta);
                }

                left.appendChild(text);
                btn.appendChild(left);

                if (Array.isArray(u.roles) && u.roles.length > 0) {
                    const rolesWrap = document.createElement('div');
                    rolesWrap.className = 'imp-item-roles';
                    u.roles.slice(0, 2).forEach((roleName) => {
                        const pill = document.createElement('span');
                        pill.className = 'imp-role-pill';
                        pill.textContent = roleName;
                        rolesWrap.appendChild(pill);
                    });
                    if (u.roles.length > 2) {
                        const extra = document.createElement('span');
                        extra.className = 'imp-role-pill';
                        extra.textContent = '+' + (u.roles.length - 2);
                        rolesWrap.appendChild(extra);
                    }
                    btn.appendChild(rolesWrap);
                }

                btn.addEventListener('mouseenter', () => {
                    activeIndex = idx;
                    updateActiveHighlight();
                });

                btn.addEventListener('click', () => submitSwitch(u.id));
                listEl.appendChild(btn);
            });

            footerEl.textContent = totalMatching > users.length
                ? `Showing ${users.length} of ${totalMatching} — refine search`
                : `${users.length} active user${users.length === 1 ? '' : 's'} available`;
        }

        async function fetchUsers(query) {
            if (activeAbort) {
                activeAbort.abort();
            }
            activeAbort = new AbortController();
            setEmptyState('Loading active users...');

            try {
                const url = new URL(usersEndpoint, window.location.origin);
                if (query) {
                    url.searchParams.set('q', query);
                }
                const response = await fetch(url.toString(), {
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json' },
                    signal: activeAbort.signal,
                });
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                const payload = await response.json();
                renderUsers(payload.users || [], Number(payload.total_matching || 0));
            } catch (err) {
                if (err && err.name === 'AbortError') return;
                setEmptyState('Could not load users. Refresh and try again.');
                footerEl.textContent = 'Error';
            }
        }

        function openPopover() {
            if (isOpen) return;
            isOpen = true;
            popover.hidden = false;
            trigger.classList.add('is-open');
            trigger.setAttribute('aria-expanded', 'true');
            positionPopover();
            searchInput.value = '';
            fetchUsers('');
            requestAnimationFrame(() => searchInput.focus());
        }

        function closePopover() {
            if (!isOpen) return;
            isOpen = false;
            popover.hidden = true;
            trigger.classList.remove('is-open');
            trigger.setAttribute('aria-expanded', 'false');
        }

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            if (isOpen) {
                closePopover();
            } else {
                openPopover();
            }
        });

        searchInput.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            const q = searchInput.value.trim();
            debounceTimer = setTimeout(() => fetchUsers(q), 150);
        });

        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (users.length > 0) {
                    activeIndex = (activeIndex + 1) % users.length;
                    updateActiveHighlight();
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (users.length > 0) {
                    activeIndex = (activeIndex - 1 + users.length) % users.length;
                    updateActiveHighlight();
                }
            } else if (e.key === 'Enter') {
                e.preventDefault();
                const selected = users[activeIndex];
                if (selected) {
                    submitSwitch(selected.id);
                }
            } else if (e.key === 'Escape') {
                e.preventDefault();
                closePopover();
                trigger.focus();
            }
        });

        if (window.__waldoImpSwitchCleanup) {
            window.__waldoImpSwitchCleanup();
        }

        const onDocClick = (e) => {
            if (!isOpen) return;
            if (!popover.contains(e.target) && !trigger.contains(e.target)) {
                closePopover();
            }
        };

        const onDocKeydown = (e) => {
            if (e.key === 'Escape' && isOpen) {
                closePopover();
            }
        };

        const onWindowResize = () => {
            if (isOpen) {
                positionPopover();
            }
        };

        document.addEventListener('click', onDocClick);
        document.addEventListener('keydown', onDocKeydown);
        window.addEventListener('resize', onWindowResize);

        window.__waldoImpSwitchCleanup = () => {
            document.removeEventListener('click', onDocClick);
            document.removeEventListener('keydown', onDocKeydown);
            window.removeEventListener('resize', onWindowResize);
        };
    })();
</script>
@endif
@endif
