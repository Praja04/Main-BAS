<!-- Sidebar Backdrop (Mobile) -->
<div id="adminSidebarBackdrop"
    class="fixed inset-0 z-30 hidden bg-gray-900/50 backdrop-blur-sm transition-opacity xl:hidden"
    aria-hidden="true"></div>

<aside id="adminSidebar"
    class="fixed top-0 left-0 z-40 flex h-screen w-[290px] -translate-x-full flex-col border-r border-gray-200 bg-white px-5 transition-all duration-300 xl:static xl:w-[290px] xl:translate-x-0 dark:border-gray-800 dark:bg-gray-900"
    aria-label="Sidebar Navigation">

    <!-- Sidebar Header -->
    <div id="sidebarBrandHeader" class="flex items-center justify-between gap-3 pt-6 pb-6">
        <a href="@yield('panel_home_url', route('dashboard.index'))" class="flex items-center gap-3 overflow-hidden">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gray-50 border border-gray-200 dark:bg-gray-800 dark:border-gray-700">
                <img src="{{ asset('assets/images/logo/kecap.png') }}" alt="PT BAS Logo" class="h-7 w-7 object-contain">
            </div>
            <div class="sidebar-text min-w-0">
                <span class="block truncate text-base font-bold tracking-tight text-gray-900 dark:text-white">
                    @yield('panel_name', 'Admin Panel')
                </span>
                <span class="block truncate text-xs font-medium text-gray-500 dark:text-gray-400">
                    @yield('panel_subtitle', 'PT. Bumi Alam Segar')
                </span>
            </div>
        </a>
    </div>

    <!-- Scrollable Sidebar Navigation -->
    <div class="no-scrollbar flex flex-1 flex-col overflow-y-auto duration-300 ease-linear">
        <nav aria-label="Main Menu" class="flex-1 space-y-6">
            @hasSection('sidebar_menu')
                @yield('sidebar_menu')
            @else
                <div>
                    <h3 class="mb-3 px-3 text-xs font-semibold tracking-wider text-gray-400 uppercase">
                        <span class="sidebar-text">Menu</span>
                    </h3>
                    <ul class="flex flex-col gap-1">
                        <li>
                            <a href="{{ route('dashboard.index') }}"
                                class="group menu-item {{ request()->routeIs('dashboard.*') ? 'menu-item-active' : 'menu-item-inactive' }}">
                                <x-heroicon-o-squares-2x2
                                    class="h-5 w-5 shrink-0 {{ request()->routeIs('dashboard.*') ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}" />
                                <span class="sidebar-text truncate">Main Portal</span>
                            </a>
                        </li>
                    </ul>
                </div>
            @endif
        </nav>
    </div>

    <!-- Sidebar Footer: Back to Main-BAS -->
    <div class="border-t border-gray-200 py-4 dark:border-gray-800">
        <a href="{{ route('dashboard.index') }}"
            class="group flex items-center gap-3 rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm font-medium text-gray-700 transition-colors hover:border-brand-200 hover:bg-brand-50 hover:text-brand-600 dark:border-gray-800 dark:bg-white/[0.03] dark:text-gray-300 dark:hover:border-brand-500/30 dark:hover:bg-brand-500/10 dark:hover:text-brand-400"
            title="Back to Main-BAS">
            <x-heroicon-o-arrow-left-on-rectangle class="h-5 w-5 shrink-0 text-gray-500 group-hover:text-brand-600 dark:text-gray-400 dark:group-hover:text-brand-400" />
            <span class="sidebar-text truncate">Back to Main-BAS</span>
        </a>
    </div>
</aside>
