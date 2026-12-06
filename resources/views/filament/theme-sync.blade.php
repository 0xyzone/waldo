<script>
    (function () {
        if (window.__waldoThemeSyncInitialized) {
            return;
        }
        window.__waldoThemeSyncInitialized = true;

        const channel = typeof BroadcastChannel !== 'undefined'
            ? new BroadcastChannel('waldo-theme')
            : null;

        let isApplyingRemote = false;

        const resolveTheme = (rawTheme) => {
            const theme = rawTheme || 'system';
            if (theme === 'system') {
                return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            return theme === 'dark' ? 'dark' : 'light';
        };

        const applyThemeToDomAndAlpine = (rawTheme) => {
            const resolved = resolveTheme(rawTheme);
            document.documentElement.classList.toggle('dark', resolved === 'dark');
            if (window.Alpine && typeof window.Alpine.store === 'function') {
                try {
                    if (window.Alpine.store('theme') !== resolved) {
                        window.Alpine.store('theme', resolved);
                    }
                } catch (_) {}
            }
        };

        const applyRemoteTheme = (rawTheme) => {
            if (isApplyingRemote) {
                return;
            }
            isApplyingRemote = true;
            try {
                const nextRaw = rawTheme || 'system';
                try {
                    if (localStorage.getItem('theme') !== nextRaw) {
                        localStorage.setItem('theme', nextRaw);
                    }
                } catch (_) {}
                applyThemeToDomAndAlpine(nextRaw);
            } finally {
                isApplyingRemote = false;
            }
        };

        window.addEventListener('storage', (event) => {
            if (event.key === 'theme') {
                applyRemoteTheme(event.newValue);
            }
        });

        if (channel) {
            channel.onmessage = (event) => {
                if (event.data && typeof event.data.theme === 'string') {
                    applyRemoteTheme(event.data.theme);
                }
            };
        }

        window.addEventListener('theme-changed', (event) => {
            if (isApplyingRemote) {
                return;
            }
            if (channel && event.detail) {
                try {
                    channel.postMessage({ theme: event.detail });
                } catch (_) {}
            }
        });

        document.addEventListener('livewire:navigated', () => {
            try {
                applyThemeToDomAndAlpine(localStorage.getItem('theme'));
            } catch (_) {}
        });
    })();
</script>
