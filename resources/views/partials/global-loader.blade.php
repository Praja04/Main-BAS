{{-- Universal Full-Screen Loading Overlay (Logo Kecap Floating Animation) --}}
<style>
    @keyframes basLogoFloat {
        0%, 100% {
            transform: translateY(0) scale(1);
        }
        50% {
            transform: translateY(-16px) scale(1.04);
        }
    }

    @keyframes basLogoShadow {
        0%, 100% {
            transform: scale(1);
            opacity: 0.28;
        }
        50% {
            transform: scale(0.72);
            opacity: 0.12;
        }
    }

    .bas-loader-float {
        animation: basLogoFloat 1.15s ease-in-out infinite;
        will-change: transform;
    }

    .bas-loader-shadow {
        animation: basLogoShadow 1.15s ease-in-out infinite;
        will-change: transform, opacity;
    }
</style>

<div id="appGlobalLoader"
    role="status"
    aria-live="polite"
    aria-label="Loading"
    class="fixed inset-0 z-[99999] hidden items-center justify-center bg-white/80 backdrop-blur-sm transition-opacity duration-200 dark:bg-gray-950/80">
    <div class="flex flex-col items-center justify-center select-none">
        <img src="{{ asset('assets/images/logo/kecap.png') }}"
            alt="Loading"
            class="bas-loader-float h-20 w-20 object-contain drop-shadow-md" />
        <div class="bas-loader-shadow mt-3 h-2.5 w-14 rounded-full bg-gray-900/30 blur-[2px] dark:bg-black/60"></div>
    </div>
</div>

<script>
    (function() {
        let loaderSafetyTimer = null;

        window.showAppLoader = function(maxTimeoutMs = 20000) {
            const el = document.getElementById('appGlobalLoader');
            if (!el) return;

            el.classList.remove('hidden');
            el.classList.add('flex');

            if (loaderSafetyTimer) {
                clearTimeout(loaderSafetyTimer);
            }
            if (maxTimeoutMs > 0) {
                loaderSafetyTimer = setTimeout(function() {
                    window.hideAppLoader();
                }, maxTimeoutMs);
            }
        };

        window.hideAppLoader = function() {
            const el = document.getElementById('appGlobalLoader');
            if (!el) return;

            if (loaderSafetyTimer) {
                clearTimeout(loaderSafetyTimer);
                loaderSafetyTimer = null;
            }

            el.classList.add('hidden');
            el.classList.remove('flex');
        };

        document.addEventListener('click', function(e) {
            const trigger = e.target.closest('[data-app-loader]');
            if (trigger) {
                window.showAppLoader();
            }
        });

        window.addEventListener('pageshow', function() {
            window.hideAppLoader();
        });
    })();
</script>
