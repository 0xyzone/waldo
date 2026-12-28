{{--
    On mobile viewports (< 1024px), the navigation sidebar renders as a fixed-width
    off-canvas drawer rather than collapsing into a 4.25rem desktop icon rail.
    Stripping desktop collapse transitions, scrollHeight collapse animations, and
    hover tooltips before Alpine boots avoids ~140 simultaneous per-item reflows
    when opening the drawer via the hamburger or edge pull button.
--}}
<script>
    (function () {
        function optimizeMobileSidebarDom() {
            if (window.innerWidth >= 1024) {
                return;
            }

            var sidebar = document.querySelector('.fi-main-sidebar');
            if (!sidebar || sidebar.dataset.wkMobileOptimized === '1') {
                return;
            }

            sidebar.dataset.wkMobileOptimized = '1';

            sidebar
                .querySelectorAll('.fi-sidebar-group-btn, .fi-sidebar-item-label, .fi-sidebar-item-badge-ctn, .fi-sidebar-item-grouped-border, .fi-sidebar-header-logo-ctn')
                .forEach(function (el) {
                    el.removeAttribute('x-show');
                    el.removeAttribute('x-cloak');
                    el.removeAttribute('x-transition:enter');
                    el.removeAttribute('x-transition:enter-start');
                    el.removeAttribute('x-transition:enter-end');
                });

            sidebar.querySelectorAll('.fi-sidebar-group-items').forEach(function (el) {
                el.removeAttribute('x-collapse.duration.200ms');
                el.removeAttribute('x-transition:enter');
                el.removeAttribute('x-transition:enter-start');
                el.removeAttribute('x-transition:enter-end');

                var expr = el.getAttribute('x-show') || '';
                if (expr.indexOf('groupIsCollapsed') !== -1 && el.closest('[x-data]')) {
                    el.setAttribute('x-show', '! $store.sidebar.groupIsCollapsed(label)');
                }
            });

            sidebar
                .querySelectorAll('.fi-sidebar-item-btn, .fi-sidebar-group-dropdown-trigger-btn')
                .forEach(function (el) {
                    el.removeAttribute('x-tooltip.html');
                    el.removeAttribute('x-effect');
                    if (el.getAttribute('x-data') === '{ tooltip: false }') {
                        el.removeAttribute('x-data');
                    }
                });

            sidebar.querySelectorAll('.fi-sidebar-group > .fi-dropdown').forEach(function (el) {
                el.remove();
            });

            var searchRoot = sidebar.querySelector('[data-sidebar-search-root]');
            if (searchRoot && searchRoot.children.length >= 2) {
                searchRoot.children[0].removeAttribute('x-show');
                searchRoot.children[0].removeAttribute('x-cloak');
                searchRoot.children[1].remove();
            }
        }

        optimizeMobileSidebarDom();
        document.addEventListener('livewire:navigated', optimizeMobileSidebarDom);
    })();
</script>
