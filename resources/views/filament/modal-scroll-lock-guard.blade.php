<script>
(() => {
    if (window.__waldoModalScrollLockGuardInstalled) {
        return;
    }
    window.__waldoModalScrollLockGuardInstalled = true;

    const releaseModalTrap = (modalEl) => {
        if (!modalEl || typeof window.Alpine === 'undefined') {
            return;
        }

        const targets = [modalEl, ...modalEl.querySelectorAll('[x-data]')];
        for (const el of targets) {
            try {
                const data = window.Alpine.$data(el);
                if (data && 'isTrapActive' in data && data.isTrapActive) {
                    data.isTrapActive = false;
                }
            } catch (e) {}
        }
    };

    const hasActiveModal = () => {
        const modals = document.querySelectorAll('.fi-modal');
        for (const modal of modals) {
            if (modal.classList.contains('fi-modal-open')) {
                return true;
            }
            if (typeof window.Alpine !== 'undefined') {
                try {
                    const data = window.Alpine.$data(modal);
                    if (data && data.isOpen) {
                        return true;
                    }
                } catch (e) {}
            }
        }

        const ariaModals = document.querySelectorAll('[aria-modal="true"], dialog[open]');
        for (const el of ariaModals) {
            const style = window.getComputedStyle(el);
            if (style.display !== 'none' && style.visibility !== 'hidden') {
                return true;
            }
        }

        const deployWall = document.getElementById('waldo-deploy-maintenance-wall');
        if (deployWall && !deployWall.classList.contains('hidden')) {
            const style = window.getComputedStyle(deployWall);
            if (style.display !== 'none') {
                return true;
            }
        }

        return false;
    };

    const releaseOrphanedScrollLock = () => {
        if (hasActiveModal()) {
            return;
        }

        if (document.documentElement.style.overflow === 'hidden') {
            document.documentElement.style.overflow = '';
        }
        if (document.documentElement.style.paddingRight) {
            document.documentElement.style.paddingRight = '';
        }
        if (document.body && document.body.style.overflow === 'hidden') {
            document.body.style.overflow = '';
        }
    };

    const scheduleScrollLockCheck = (delay = 60) => {
        window.requestAnimationFrame(() => {
            releaseOrphanedScrollLock();
            window.setTimeout(releaseOrphanedScrollLock, delay);
        });
    };

    // When Filament opens a child confirmation modal over a parent slide-over/modal,
    // close-modal-quietly sets isOpen = false without clearing isTrapActive.
    // Releasing isTrapActive here ensures the background modal restores html overflow
    // before the child modal captures overflow: hidden into its own undoDisableScrolling().
    window.addEventListener('close-modal-quietly', (event) => {
        const id = event?.detail?.id;
        if (id) {
            const target = document.getElementById(id);
            const modalEl = target?.closest('.fi-modal') || target;
            releaseModalTrap(modalEl);
        }

        queueMicrotask(() => {
            if (typeof window.Alpine === 'undefined') {
                return;
            }
            document.querySelectorAll('.fi-modal').forEach((modalEl) => {
                try {
                    const data = window.Alpine.$data(modalEl);
                    if (data && data.isOpen === false && data.isTrapActive === true) {
                        data.isTrapActive = false;
                    }
                } catch (e) {}
            });
        });
    }, true);

    window.addEventListener('sync-action-modals', (event) => {
        if (event?.detail?.newActionNestingIndex == null) {
            scheduleScrollLockCheck(80);
            window.setTimeout(releaseOrphanedScrollLock, 250);
        }
    });

    window.addEventListener('close-modal', () => {
        scheduleScrollLockCheck(120);
        window.setTimeout(releaseOrphanedScrollLock, 320);
    });

    window.addEventListener('modal-closed', () => {
        scheduleScrollLockCheck(80);
    });

    const isModalElOpen = (modal) => {
        if (!modal || !modal.classList?.contains('fi-modal')) {
            return false;
        }
        if (modal.classList.contains('fi-modal-open')) {
            return true;
        }
        if (typeof window.Alpine !== 'undefined') {
            try {
                return Boolean(window.Alpine.$data(modal)?.isOpen);
            } catch (e) {}
        }
        return false;
    };

    const stripCloakFromOpenModals = (fromRoot, toRoot) => {
        if (!(fromRoot instanceof Element) || !(toRoot instanceof Element)) {
            return;
        }
        const fromModals = fromRoot.classList.contains('fi-modal')
            ? [fromRoot]
            : Array.from(fromRoot.querySelectorAll('.fi-modal'));

        for (const fromModal of fromModals) {
            if (!isModalElOpen(fromModal)) {
                continue;
            }
            const id = fromModal.id;
            const toModal = toRoot.classList.contains('fi-modal') && (!id || toRoot.id === id)
                ? toRoot
                : (id ? toRoot.querySelector(`[id="${id.replace(/"/g, '\\"')}"]`) : toRoot.querySelector('.fi-modal'));

            if (toModal && toModal.hasAttribute('x-cloak')) {
                toModal.removeAttribute('x-cloak');
            }
        }
    };

    const captureScrollSnapshots = (root) => {
        const snapshots = [];
        if (!(root instanceof Element)) {
            return snapshots;
        }
        const seen = new Set();
        const candidates = [
            root,
            ...root.querySelectorAll('.fi-modal-content, .fi-modal-window-ctn, [data-preserve-scroll], [class*="overflow-y-auto"]'),
        ];

        for (const el of candidates) {
            if (!(el instanceof Element) || seen.has(el)) {
                continue;
            }
            seen.add(el);
            const owningModal = el.closest('.fi-modal');
            if (owningModal && !isModalElOpen(owningModal)) {
                continue;
            }
            if (el.scrollTop > 0 || el.scrollLeft > 0) {
                snapshots.push({
                    el,
                    top: el.scrollTop,
                    left: el.scrollLeft,
                    hadModal: Boolean(owningModal),
                });
            }
        }
        return snapshots;
    };

    const restoreScrollSnapshots = (snapshots) => {
        for (const snap of snapshots) {
            const { el, top, left, hadModal } = snap;
            if (!el.isConnected) {
                continue;
            }
            if (hadModal) {
                const owningModal = el.closest('.fi-modal');
                if (owningModal && !isModalElOpen(owningModal)) {
                    continue;
                }
            }
            if (top > 0 && el.scrollTop !== top) {
                el.scrollTop = top;
            }
            if (left > 0 && el.scrollLeft !== left) {
                el.scrollLeft = left;
            }
        }
    };

    const installMorphScrollGuard = () => {
        if (typeof window.Alpine === 'undefined' || typeof window.Alpine.morph !== 'function') {
            return;
        }
        if (window.Alpine.morph.__waldoScrollPreserveWrapped) {
            return;
        }

        const origMorph = window.Alpine.morph;
        const wrappedMorph = function (el, to, options = {}) {
            stripCloakFromOpenModals(el, to);
            const snapshots = captureScrollSnapshots(el);
            const hadOpenModal = Boolean(el instanceof Element && (el.classList?.contains('fi-modal-open') || el.querySelector?.('.fi-modal.fi-modal-open')));
            const winX = window.scrollX;
            const winY = window.scrollY;

            const nextOptions = { ...options };
            const origUpdating = options?.updating;
            nextOptions.updating = function (cur, toEl, childrenOnly, skip, ...rest) {
                if (cur instanceof Element && cur.classList?.contains('fi-modal') && isModalElOpen(cur) && toEl instanceof Element && toEl.hasAttribute?.('x-cloak')) {
                    toEl.removeAttribute('x-cloak');
                }
                return origUpdating ? origUpdating.call(this, cur, toEl, childrenOnly, skip, ...rest) : undefined;
            };

            const result = origMorph.call(this, el, to, nextOptions);

            if (snapshots.length > 0) {
                restoreScrollSnapshots(snapshots);
                queueMicrotask(() => restoreScrollSnapshots(snapshots));
                window.requestAnimationFrame(() => restoreScrollSnapshots(snapshots));
            }

            if (
                el instanceof Element
                && el !== document.body
                && winY > 0
                && window.scrollY === 0
                && (!hadOpenModal || el.querySelector?.('.fi-modal.fi-modal-open'))
            ) {
                window.scrollTo({ left: winX, top: winY, behavior: 'instant' });
            }

            return result;
        };

        wrappedMorph.__waldoScrollPreserveWrapped = true;
        window.Alpine.morph = wrappedMorph;
    };

    const registerLivewireHooks = () => {
        installMorphScrollGuard();
        if (typeof window.Livewire === 'undefined' || typeof window.Livewire.hook !== 'function') {
            return;
        }
        if (window.__waldoModalScrollLockLivewireHooked) {
            return;
        }
        window.__waldoModalScrollLockLivewireHooked = true;

        window.Livewire.hook('morph.removed', ({ el }) => {
            if (
                el instanceof Element
                && (el.classList.contains('fi-modal') || el.querySelector?.('.fi-modal') || el.hasAttribute?.('x-trap'))
            ) {
                scheduleScrollLockCheck(60);
            }
        });

        window.Livewire.hook('commit', ({ succeed }) => {
            succeed(() => {
                scheduleScrollLockCheck(100);
            });
        });
    };

    document.addEventListener('alpine:init', installMorphScrollGuard);
    document.addEventListener('livewire:init', registerLivewireHooks);
    document.addEventListener('livewire:initialized', installMorphScrollGuard);
    registerLivewireHooks();
})();
</script>
