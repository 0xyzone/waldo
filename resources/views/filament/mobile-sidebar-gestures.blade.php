{{-- Mobile Screen Gestures for Filament Sidebar Navigation --}}
<div id="mobile-sidebar-gesture-root" class="fixed inset-0 z-40 overflow-hidden pointer-events-none lg:hidden">
    {{-- Tactile edge pull tab: gives an immediate visual affordance and easy touch target --}}
    <button id="mobile-edge-handle"
            type="button"
            x-data="{}"
            x-show="! ($store.sidebar && $store.sidebar.isOpen)"
            aria-label="Open navigation sidebar"
            style="touch-action: manipulation;"
            class="pointer-events-auto fixed left-0 top-1/2 -translate-y-1/2 w-4 h-16 rounded-r-xl bg-gradient-to-b from-orange-400/85 via-orange-500/95 to-amber-500/85 text-white shadow-md shadow-orange-500/30 flex items-center justify-center transition-opacity duration-150 active:w-5 z-40 opacity-75 hover:opacity-100 touch-none">
        <svg class="w-2.5 h-2.5 text-white -ml-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
        </svg>
    </button>
</div>

<script>
    (function () {
        const TOGGLE_BTN_SELECTOR = '.fi-topbar, .fi-topbar-open-sidebar-btn, .fi-topbar-close-sidebar-btn, .fi-topbar-sidebar-toggle-btn, .fi-layout-sidebar-toggle-btn, .fi-sidebar-open-sidebar-btn, .fi-sidebar-close-sidebar-btn';
        const OUTSIDE_IGNORE_SELECTOR = '.fi-topbar-open-sidebar-btn, .fi-topbar-close-sidebar-btn, .fi-topbar-sidebar-toggle-btn, .fi-layout-sidebar-toggle-btn, .fi-sidebar-open-sidebar-btn, .fi-sidebar-close-sidebar-btn, #mobile-edge-handle';

        const SWIPE_MIN_TRIGGER = 10;
        const VELOCITY_THRESHOLD = 0.18;
        const OPEN_DISTANCE_MIN = 35;
        const ANIMATION_MS = 180;

        let startX = 0;
        let startY = 0;
        let currentX = 0;
        let currentY = 0;
        let startTime = 0;
        let isDragging = false;
        let isVerticalScroll = false;
        let gestureDirection = null; // 'open' | 'close' | null
        let moveListenerAttached = false;
        let cleanupTimer = null;
        let sidebarEl = null;
        let overlayEl = null;
        let edgeHandle = null;
        let sidebarWidth = 280;

        function getEdgeThreshold() {
            return Math.max(45, Math.min(60, Math.floor(window.innerWidth * 0.15)));
        }

        function getSidebarStore() {
            return (window.Alpine && typeof window.Alpine.store === 'function')
                ? window.Alpine.store('sidebar')
                : null;
        }

        function refreshElements() {
            sidebarEl = document.querySelector('.fi-sidebar');
            overlayEl = document.querySelector('.fi-sidebar-close-overlay');
            edgeHandle = document.getElementById('mobile-edge-handle');
        }

        function isModalActive() {
            const openModal = document.querySelector('.fi-modal:not([style*="display: none"]) .fi-modal-window');
            if (openModal && openModal.offsetParent !== null) return true;

            const chatDrawer = document.querySelector('[x-ref="chatDrawer"]');
            if (chatDrawer && chatDrawer.offsetParent !== null) return true;

            return false;
        }

        function isFormInput(target) {
            if (!target) return false;
            return !!target.closest('input, textarea, select, [contenteditable="true"], .table-editor-cell, [data-no-gesture]');
        }

        function attachMoveListeners() {
            if (moveListenerAttached) return;
            moveListenerAttached = true;
            if (window.PointerEvent) {
                document.addEventListener('pointermove', handlePointerMove, { passive: false });
            } else {
                document.addEventListener('touchmove', handlePointerMove, { passive: false });
            }
        }

        function detachMoveListeners() {
            if (!moveListenerAttached) return;
            moveListenerAttached = false;
            if (window.PointerEvent) {
                document.removeEventListener('pointermove', handlePointerMove, { passive: false });
            } else {
                document.removeEventListener('touchmove', handlePointerMove, { passive: false });
            }
        }

        function cleanupStyles() {
            detachMoveListeners();
            if (cleanupTimer) {
                clearTimeout(cleanupTimer);
                cleanupTimer = null;
            }
            if (sidebarEl) {
                sidebarEl.classList.remove('fi-sidebar-dragging');
                sidebarEl.style.removeProperty('translate');
                sidebarEl.style.removeProperty('transform');
                sidebarEl.style.removeProperty('transition');
                sidebarEl.style.removeProperty('pointer-events');
            }
            if (overlayEl) {
                overlayEl.style.removeProperty('display');
                overlayEl.style.removeProperty('opacity');
                overlayEl.style.removeProperty('pointer-events');
                overlayEl.style.removeProperty('transition');
                overlayEl.style.removeProperty('visibility');
            }
            if (edgeHandle) {
                edgeHandle.style.removeProperty('transform');
            }
            isDragging = false;
            isVerticalScroll = false;
            gestureDirection = null;
        }

        function getCoords(e) {
            if (e.touches && e.touches.length > 0) {
                return { x: e.touches[0].clientX, y: e.touches[0].clientY };
            }
            if (e.clientX !== undefined) {
                return { x: e.clientX, y: e.clientY };
            }
            return { x: 0, y: 0 };
        }

        function handlePointerStart(e) {
            if (window.innerWidth >= 1024) return;
            if (e.touches && e.touches.length > 1) return;
            if (e.pointerType === 'mouse' && e.buttons !== 1) return;

            const target = e.target;
            // Never intercept topbar or sidebar hamburger/close taps — let native Alpine toggle handle immediately
            if (target && typeof target.closest === 'function' && target.closest(TOGGLE_BTN_SELECTOR)) {
                return;
            }

            if (!edgeHandle || !edgeHandle.isConnected) {
                edgeHandle = document.getElementById('mobile-edge-handle');
            }
            if (!sidebarEl || !sidebarEl.isConnected) {
                sidebarEl = document.querySelector('.fi-sidebar');
            }
            if (!sidebarEl) return;

            const coords = getCoords(e);
            const store = getSidebarStore();
            const isOpen = store ? !!store.isOpen : sidebarEl.classList.contains('fi-sidebar-open');
            const isEdgeHandleHit = edgeHandle && edgeHandle.contains(target);

            // Fast-exit before any DOM/layout queries when sidebar is closed and tap is outside the left edge
            if (!isOpen && !isEdgeHandleHit && coords.x > getEdgeThreshold()) {
                return;
            }

            if (!isOpen && !isEdgeHandleHit && isFormInput(target)) {
                return;
            }

            if (isModalActive()) {
                return;
            }

            refreshElements();
            sidebarWidth = (sidebarEl && sidebarEl.offsetWidth) || 280;

            if (cleanupTimer) {
                clearTimeout(cleanupTimer);
                cleanupTimer = null;
            }

            startX = coords.x;
            startY = coords.y;
            currentX = startX;
            currentY = startY;
            startTime = Date.now();
            isDragging = false;
            isVerticalScroll = false;
            gestureDirection = isOpen ? 'close' : 'open';
            attachMoveListeners();
        }

        function handlePointerMove(e) {
            if (window.innerWidth >= 1024 || !gestureDirection || isVerticalScroll) return;

            const coords = getCoords(e);
            currentX = coords.x;
            currentY = coords.y;

            const deltaX = currentX - startX;
            const deltaY = currentY - startY;
            const absX = Math.abs(deltaX);
            const absY = Math.abs(deltaY);

            if (!isDragging) {
                if (absY > 12 && absY > absX * 1.4) {
                    isVerticalScroll = true;
                    cleanupStyles();
                    return;
                }

                if (absX >= SWIPE_MIN_TRIGGER && absX >= absY * 1.1) {
                    if ((gestureDirection === 'open' && deltaX > 0) || (gestureDirection === 'close' && deltaX < 0)) {
                        isDragging = true;
                    } else {
                        cleanupStyles();
                        return;
                    }
                }
            }

            if (isDragging) {
                if (e.cancelable) {
                    e.preventDefault();
                }

                sidebarEl.classList.add('fi-sidebar-dragging');
                sidebarEl.style.setProperty('transition', 'none', 'important');
                if (overlayEl) overlayEl.style.setProperty('transition', 'none', 'important');

                if (gestureDirection === 'open') {
                    const clampedDelta = Math.max(0, Math.min(deltaX, sidebarWidth));
                    const translateX = -sidebarWidth + clampedDelta;

                    sidebarEl.style.setProperty('translate', translateX + 'px 0', 'important');
                    sidebarEl.style.setProperty('transform', 'none', 'important');
                    sidebarEl.style.setProperty('pointer-events', 'none', 'important');

                    if (overlayEl && clampedDelta > 8) {
                        const progress = clampedDelta / sidebarWidth;
                        overlayEl.style.setProperty('display', 'block', 'important');
                        overlayEl.style.setProperty('opacity', (progress * 0.6).toFixed(3), 'important');
                        overlayEl.style.setProperty('pointer-events', 'auto', 'important');
                    }

                    if (edgeHandle) {
                        edgeHandle.style.transform = 'translate(' + Math.min(clampedDelta, 40) + 'px, -50%)';
                    }
                } else if (gestureDirection === 'close') {
                    const clampedDelta = Math.max(-sidebarWidth, Math.min(0, deltaX));

                    sidebarEl.style.setProperty('translate', clampedDelta + 'px 0', 'important');
                    sidebarEl.style.setProperty('transform', 'none', 'important');

                    if (overlayEl) {
                        const progress = 1 - (Math.abs(clampedDelta) / sidebarWidth);
                        overlayEl.style.setProperty('opacity', Math.max(0, progress * 0.6).toFixed(3), 'important');
                    }
                }
            }
        }

        function handlePointerEnd(e) {
            detachMoveListeners();
            if (window.innerWidth >= 1024 || !gestureDirection) return;

            const deltaX = currentX - startX;
            const absX = Math.abs(deltaX);
            const absY = Math.abs(currentY - startY);
            const isEdgeHandleHit = edgeHandle && edgeHandle.contains(e.target);
            const store = getSidebarStore();

            // Direct tap on edge handle opens immediately
            if (!isDragging && isEdgeHandleHit && absX < 12 && absY < 12) {
                if (store) store.open();
                cleanupStyles();
                return;
            }

            if (!isDragging) {
                cleanupStyles();
                return;
            }

            const elapsed = Math.max(1, Date.now() - startTime);
            const velocity = deltaX / elapsed;
            const direction = gestureDirection;
            gestureDirection = null;
            isDragging = false;

            sidebarEl.classList.remove('fi-sidebar-dragging');
            sidebarEl.style.setProperty('transition', `translate ${ANIMATION_MS}ms cubic-bezier(0.22, 1, 0.36, 1)`, 'important');
            if (overlayEl) overlayEl.style.setProperty('transition', `opacity ${ANIMATION_MS}ms ease`, 'important');

            if (direction === 'open') {
                const shouldOpen = deltaX > OPEN_DISTANCE_MIN || (velocity > VELOCITY_THRESHOLD && deltaX > 15);
                if (shouldOpen) {
                    if (store) store.open();
                    sidebarEl.style.setProperty('translate', '0 0', 'important');
                    sidebarEl.style.setProperty('transform', 'none', 'important');
                } else {
                    if (store) store.close();
                    sidebarEl.style.setProperty('translate', '-100% 0', 'important');
                    sidebarEl.style.setProperty('transform', 'none', 'important');
                    if (overlayEl) overlayEl.style.setProperty('opacity', '0', 'important');
                }
            } else {
                const shouldClose = deltaX < -OPEN_DISTANCE_MIN || (velocity < -VELOCITY_THRESHOLD && deltaX < -15);
                if (shouldClose) {
                    if (store) store.close();
                    sidebarEl.style.setProperty('translate', '-100% 0', 'important');
                    sidebarEl.style.setProperty('transform', 'none', 'important');
                    if (overlayEl) overlayEl.style.setProperty('opacity', '0', 'important');
                } else {
                    if (store) store.open();
                    sidebarEl.style.setProperty('translate', '0 0', 'important');
                    sidebarEl.style.setProperty('transform', 'none', 'important');
                }
            }

            cleanupTimer = setTimeout(cleanupStyles, ANIMATION_MS + 20);
        }

        if (window.PointerEvent) {
            document.addEventListener('pointerdown', handlePointerStart, { passive: true });
            document.addEventListener('pointerup', handlePointerEnd, { passive: true });
            document.addEventListener('pointercancel', cleanupStyles, { passive: true });
        } else {
            document.addEventListener('touchstart', handlePointerStart, { passive: true });
            document.addEventListener('touchend', handlePointerEnd, { passive: true });
            document.addEventListener('touchcancel', cleanupStyles, { passive: true });
        }

        // Click-outside handler: closes open mobile sidebar when tapping outside sidebar & toggle controls
        document.addEventListener('click', function (e) {
            if (window.innerWidth >= 1024) return;
            refreshElements();

            const store = getSidebarStore();
            const isOpen = store ? !!store.isOpen : (sidebarEl && sidebarEl.classList.contains('fi-sidebar-open'));
            if (!isOpen) return;

            if (sidebarEl && sidebarEl.contains(e.target)) {
                return;
            }

            if (e.target && typeof e.target.closest === 'function' && e.target.closest(OUTSIDE_IGNORE_SELECTOR)) {
                return;
            }

            e.preventDefault();
            e.stopPropagation();

            if (store) store.close();
            cleanupStyles();
        }, true);

        document.addEventListener('livewire:navigated', function () {
            refreshElements();
            cleanupStyles();
        });
    })();
</script>
