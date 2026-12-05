<script>
    (function () {
        if (window.__waldoSessionExpiryHooked) return;
        window.__waldoSessionExpiryHooked = true;

        const loginUrl = @js(filament()->getLoginUrl());

        function registerSessionExpiryInterceptor() {
            if (!window.Livewire || typeof window.Livewire.interceptRequest !== 'function') {
                return;
            }
            if (window.__waldoLivewireExpiryRegistered) {
                return;
            }
            window.__waldoLivewireExpiryRegistered = true;

            window.Livewire.interceptRequest(({ onError }) => {
                onError(({ response, preventDefault }) => {
                    if (!response || (response.status !== 401 && response.status !== 419)) {
                        return;
                    }

                    preventDefault();

                    if (!window.__waldoRedirectingToLogin) {
                        window.__waldoRedirectingToLogin = true;
                        window.location.assign(loginUrl);
                    }
                });
            });
        }

        if (window.Livewire) {
            registerSessionExpiryInterceptor();
        }
        document.addEventListener('livewire:init', registerSessionExpiryInterceptor);
    })();
</script>
