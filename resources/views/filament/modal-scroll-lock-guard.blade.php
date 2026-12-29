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

    const registerLivewireHooks = () => {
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

    document.addEventListener('livewire:init', registerLivewireHooks);
    registerLivewireHooks();
})();
</script>
