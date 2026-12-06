<x-favicon />

<!-- Google Fonts: Plus Jakarta Sans & JetBrains Mono -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

<!-- Dark Mode Initialization (Synced with Filament & System Theme) -->
<script>
    (function() {
        const applyTheme = (rawTheme) => {
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            const storedDarkMode = localStorage.getItem('darkMode');
            if (rawTheme === 'dark' || (!rawTheme && storedDarkMode === 'true') || ((rawTheme === 'system' || (!rawTheme && !storedDarkMode)) && prefersDark)) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        };

        try {
            applyTheme(localStorage.getItem('theme'));
        } catch (_) {}

        window.addEventListener('storage', (event) => {
            if (event.key === 'theme') {
                applyTheme(event.newValue);
            }
        });

        if (typeof BroadcastChannel !== 'undefined') {
            try {
                const channel = new BroadcastChannel('waldo-theme');
                channel.onmessage = (event) => {
                    if (event.data && typeof event.data.theme === 'string') {
                        try {
                            if (localStorage.getItem('theme') !== event.data.theme) {
                                localStorage.setItem('theme', event.data.theme);
                            }
                        } catch (_) {}
                        applyTheme(event.data.theme);
                    }
                };
            } catch (_) {}
        }
    })();
</script>
