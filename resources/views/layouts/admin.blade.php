<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Panel') | PT. BAS</title>
    <link rel="icon" href="{{ asset('assets/images/logo/kecap.png') }}" type="image/png">

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet" />

    <link rel="stylesheet" href="{{ asset('css/app.css') }}">

    <!-- jQuery & SweetAlert2 -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet" type="text/css" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        (function() {
            try {
                if (JSON.parse(localStorage.getItem('darkMode')) === true) {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>

    @yield('styles')
    @stack('styles')
</head>

<body class="bg-gray-50 font-outfit text-gray-800 antialiased dark:bg-gray-900 dark:text-white/90">
    <div class="flex h-screen overflow-hidden">
        @include('layouts.admin.sidebar')

        <div class="relative flex flex-1 flex-col overflow-hidden">
            @include('layouts.admin.topbar')

            <main id="main-content" class="custom-scrollbar flex-1 overflow-y-auto overflow-x-hidden">
                <div class="mx-auto max-w-[1536px] p-4 md:p-6">
                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('adminSidebar');
            const backdrop = document.getElementById('adminSidebarBackdrop');
            const toggleBtn = document.getElementById('sidebarToggleBtn');
            const toggleIconHamburger = document.getElementById('sidebarIconHamburger');
            const toggleIconClose = document.getElementById('sidebarIconClose');
            const sidebarBrandHeader = document.getElementById('sidebarBrandHeader');

            const isDesktop = () => window.innerWidth >= 1280;
            let desktopCollapsed = false;
            try {
                desktopCollapsed = localStorage.getItem('adminSidebarCollapsed') === 'true';
            } catch (e) {}

            function applySidebarState() {
                if (!sidebar) return;
                const textEls = sidebar.querySelectorAll('.sidebar-text');

                if (isDesktop()) {
                    backdrop?.classList.add('hidden');
                    sidebar.classList.remove('translate-x-0');
                    sidebar.classList.add('-translate-x-full');

                    if (desktopCollapsed) {
                        sidebar.classList.remove('xl:w-[290px]');
                        sidebar.classList.add('xl:w-[90px]');
                        sidebarBrandHeader?.classList.add('xl:justify-center');
                        textEls.forEach(el => el.classList.add('xl:hidden'));
                    } else {
                        sidebar.classList.remove('xl:w-[90px]');
                        sidebar.classList.add('xl:w-[290px]');
                        sidebarBrandHeader?.classList.remove('xl:justify-center');
                        textEls.forEach(el => el.classList.remove('xl:hidden'));
                    }

                    toggleIconHamburger?.classList.remove('hidden');
                    toggleIconClose?.classList.add('hidden');
                } else {
                    sidebar.classList.remove('xl:w-[90px]');
                    sidebar.classList.add('xl:w-[290px]');
                    sidebarBrandHeader?.classList.remove('xl:justify-center');
                    textEls.forEach(el => el.classList.remove('xl:hidden'));
                }
            }

            function openMobileSidebar() {
                if (!sidebar) return;
                sidebar.classList.remove('-translate-x-full');
                sidebar.classList.add('translate-x-0');
                backdrop?.classList.remove('hidden');
                toggleIconHamburger?.classList.add('hidden');
                toggleIconClose?.classList.remove('hidden');
            }

            function closeMobileSidebar() {
                if (!sidebar) return;
                sidebar.classList.remove('translate-x-0');
                sidebar.classList.add('-translate-x-full');
                backdrop?.classList.add('hidden');
                toggleIconHamburger?.classList.remove('hidden');
                toggleIconClose?.classList.add('hidden');
            }

            applySidebarState();

            if (toggleBtn) {
                toggleBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    if (isDesktop()) {
                        desktopCollapsed = !desktopCollapsed;
                        try {
                            localStorage.setItem('adminSidebarCollapsed', String(desktopCollapsed));
                        } catch (err) {}
                        applySidebarState();
                    } else {
                        const isOpen = sidebar.classList.contains('translate-x-0');
                        if (isOpen) {
                            closeMobileSidebar();
                        } else {
                            openMobileSidebar();
                        }
                    }
                });
            }

            backdrop?.addEventListener('click', closeMobileSidebar);
            window.addEventListener('resize', applySidebarState);

            // Sidebar submenu accordion toggles
            document.querySelectorAll('[data-submenu-toggle]').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const targetId = this.getAttribute('data-submenu-toggle');
                    const panel = document.getElementById(targetId);
                    const arrow = this.querySelector('[data-submenu-arrow]');
                    if (!panel) return;

                    const isHidden = panel.classList.contains('hidden');
                    panel.classList.toggle('hidden', !isHidden);
                    this.setAttribute('aria-expanded', String(isHidden));
                    if (arrow) {
                        arrow.classList.toggle('rotate-180', isHidden);
                    }
                });
            });

            // Dark / Light mode toggle
            const themeBtn = document.getElementById('themeToggleBtn');
            const sunIcon = document.getElementById('themeIconSun');
            const moonIcon = document.getElementById('themeIconMoon');

            function syncThemeIcons() {
                const isDark = document.documentElement.classList.contains('dark');
                if (isDark) {
                    sunIcon?.classList.remove('hidden');
                    moonIcon?.classList.add('hidden');
                } else {
                    sunIcon?.classList.add('hidden');
                    moonIcon?.classList.remove('hidden');
                }
            }

            syncThemeIcons();

            themeBtn?.addEventListener('click', function() {
                const isDark = document.documentElement.classList.toggle('dark');
                try {
                    localStorage.setItem('darkMode', JSON.stringify(isDark));
                } catch (e) {}
                syncThemeIcons();
            });

            // Cmd+K / Ctrl+K search focus
            const searchInput = document.getElementById('adminSearchInput');
            document.addEventListener('keydown', function(e) {
                if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                    e.preventDefault();
                    searchInput?.focus();
                }
                if (e.key === 'Escape') {
                    closeMobileSidebar();
                    closeAllDropdowns();
                }
            });

            // Topbar dropdowns (Notifications & User)
            const notifBtn = document.getElementById('adminNotifBtn');
            const notifMenu = document.getElementById('adminNotifDropdown');
            const userBtn = document.getElementById('adminUserBtn');
            const userMenu = document.getElementById('adminUserDropdown');
            const userChevron = document.getElementById('adminUserChevron');

            function closeAllDropdowns() {
                notifMenu?.classList.add('hidden');
                userMenu?.classList.add('hidden');
                userChevron?.classList.remove('rotate-180');
            }

            notifBtn?.addEventListener('click', function(e) {
                e.stopPropagation();
                const willOpen = notifMenu?.classList.contains('hidden');
                closeAllDropdowns();
                if (willOpen) {
                    notifMenu?.classList.remove('hidden');
                }
            });

            userBtn?.addEventListener('click', function(e) {
                e.stopPropagation();
                const willOpen = userMenu?.classList.contains('hidden');
                closeAllDropdowns();
                if (willOpen) {
                    userMenu?.classList.remove('hidden');
                    userChevron?.classList.add('rotate-180');
                }
            });

            document.addEventListener('click', function(e) {
                if (notifMenu && !notifMenu.contains(e.target) && !notifBtn?.contains(e.target)) {
                    notifMenu.classList.add('hidden');
                }
                if (userMenu && !userMenu.contains(e.target) && !userBtn?.contains(e.target)) {
                    userMenu.classList.add('hidden');
                    userChevron?.classList.remove('rotate-180');
                }
            });
        });

        if (window.jQuery) {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    'Accept': 'application/json'
                }
            });
        }
    </script>

    @include('partials.global-loader')
    @include('ims.partials.pdf-viewer-modal')

    @yield('scripts')
    @stack('scripts')
</body>

</html>
