@php
    $docControlActive = request()->routeIs('ims.document-control.*');
    $currentModule = request()->route('module');
    $canManageImsMaster = app(\App\Services\IMS\DocumentControlService::class)->isDcCenterUser(Auth::user());
@endphp

<!-- Main Menu Group -->
<div>
    <h3 class="mb-3 px-3 text-xs font-semibold tracking-wider text-gray-400 uppercase">
        <span class="sidebar-text">IMS Modules</span>
    </h3>

    <ul class="flex flex-col gap-1">
        <!-- Dashboard -->
        <li>
            <a href="{{ route('ims.dashboard') }}"
                class="group menu-item {{ request()->routeIs('ims.dashboard') ? 'menu-item-active' : 'menu-item-inactive' }}">
                <x-heroicon-o-squares-2x2
                    class="h-5 w-5 shrink-0 {{ request()->routeIs('ims.dashboard') ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}" />
                <span class="sidebar-text truncate">Dashboard</span>
            </a>
        </li>

        <!-- Document Control (Active Accordion) -->
        <li>
            <button type="button" data-submenu-toggle="submenu-doc-control"
                aria-expanded="{{ $docControlActive ? 'true' : 'false' }}"
                class="group menu-item w-full {{ $docControlActive ? 'menu-item-active' : 'menu-item-inactive' }} cursor-pointer">
                <x-heroicon-o-document-text
                    class="h-5 w-5 shrink-0 {{ $docControlActive ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}" />
                <span class="sidebar-text flex-1 truncate text-left">Document Control</span>
                <x-heroicon-o-chevron-down data-submenu-arrow
                    class="sidebar-text h-4 w-4 shrink-0 transition-transform duration-200 {{ $docControlActive ? 'rotate-180' : '' }}" />
            </button>

            <div id="submenu-doc-control"
                class="sidebar-text mt-1 space-y-1 pl-8 {{ $docControlActive ? '' : 'hidden' }}">
                <a href="{{ route('ims.document-control.create') }}"
                    class="menu-dropdown-item {{ request()->routeIs('ims.document-control.create') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}">
                    <span
                        class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('ims.document-control.create') ? 'bg-brand-500' : 'bg-gray-400' }}"></span>
                    Registrasi
                </a>
                <a href="{{ route('ims.document-control.index') }}"
                    class="menu-dropdown-item {{ request()->routeIs('ims.document-control.index') || request()->routeIs('ims.document-control.show') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}">
                    <span
                        class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('ims.document-control.index') || request()->routeIs('ims.document-control.show') ? 'bg-brand-500' : 'bg-gray-400' }}"></span>
                    Monitoring Data
                </a>
                <a href="{{ route('ims.document-control.mlod.index') }}"
                    class="menu-dropdown-item {{ request()->routeIs('ims.document-control.mlod.*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}">
                    <span
                        class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('ims.document-control.mlod.*') ? 'bg-brand-500' : 'bg-gray-400' }}"></span>
                    MLOD
                </a>
            </div>
        </li>

        <!-- MOC -->
        <li>
            <a href="{{ route('ims.module.placeholder', 'moc') }}"
                class="group menu-item {{ $currentModule === 'moc' ? 'menu-item-active' : 'menu-item-inactive' }}">
                <x-heroicon-o-arrows-right-left
                    class="h-5 w-5 shrink-0 {{ $currentModule === 'moc' ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}" />
                <span class="sidebar-text flex-1 truncate">MOC</span>
                <span
                    class="sidebar-text rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                    Soon
                </span>
            </a>
        </li>

        <!-- Audit -->
        <li>
            <a href="{{ route('ims.module.placeholder', 'audit') }}"
                class="group menu-item {{ $currentModule === 'audit' ? 'menu-item-active' : 'menu-item-inactive' }}">
                <x-heroicon-o-clipboard-document-check
                    class="h-5 w-5 shrink-0 {{ $currentModule === 'audit' ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}" />
                <span class="sidebar-text flex-1 truncate">Audit</span>
                <span
                    class="sidebar-text rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                    Soon
                </span>
            </a>
        </li>

        <!-- MR -->
        <li>
            <a href="{{ route('ims.module.placeholder', 'mr') }}"
                class="group menu-item {{ $currentModule === 'mr' ? 'menu-item-active' : 'menu-item-inactive' }}">
                <x-heroicon-o-presentation-chart-line
                    class="h-5 w-5 shrink-0 {{ $currentModule === 'mr' ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}" />
                <span class="sidebar-text flex-1 truncate">MR</span>
                <span
                    class="sidebar-text rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                    Soon
                </span>
            </a>
        </li>

        <!-- CPAR -->
        <li>
            <a href="{{ route('ims.module.placeholder', 'cpar') }}"
                class="group menu-item {{ $currentModule === 'cpar' ? 'menu-item-active' : 'menu-item-inactive' }}">
                <x-heroicon-o-exclamation-triangle
                    class="h-5 w-5 shrink-0 {{ $currentModule === 'cpar' ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}" />
                <span class="sidebar-text flex-1 truncate">CPAR</span>
                <span
                    class="sidebar-text rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                    Soon
                </span>
            </a>
        </li>

        <!-- Pest Control -->
        <li>
            <a href="{{ route('ims.module.placeholder', 'pest-control') }}"
                class="group menu-item {{ $currentModule === 'pest-control' ? 'menu-item-active' : 'menu-item-inactive' }}">
                <x-heroicon-o-bug-ant
                    class="h-5 w-5 shrink-0 {{ $currentModule === 'pest-control' ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}" />
                <span class="sidebar-text flex-1 truncate">Pest Control</span>
                <span
                    class="sidebar-text rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                    Soon
                </span>
            </a>
        </li>

        <!-- Halal -->
        <li>
            <a href="{{ route('ims.module.placeholder', 'halal') }}"
                class="group menu-item {{ $currentModule === 'halal' ? 'menu-item-active' : 'menu-item-inactive' }}">
                <x-heroicon-o-check-badge
                    class="h-5 w-5 shrink-0 {{ $currentModule === 'halal' ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}" />
                <span class="sidebar-text flex-1 truncate">Halal</span>
                <span
                    class="sidebar-text rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                    Soon
                </span>
            </a>
        </li>
    </ul>
</div>

<!-- System Group -->
<div>
    <h3 class="mb-3 px-3 text-xs font-semibold tracking-wider text-gray-400 uppercase">
        <span class="sidebar-text">System</span>
    </h3>

    <ul class="flex flex-col gap-1">
        @if ($canManageImsMaster)
            <li>
                <a href="{{ route('approval-workflows.index') }}"
                    class="group menu-item {{ request()->routeIs('approval-workflows.*') ? 'menu-item-active' : 'menu-item-inactive' }}">
                    <x-heroicon-o-shield-check
                        class="h-5 w-5 shrink-0 {{ request()->routeIs('approval-workflows.*') ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}" />
                    <span class="sidebar-text truncate">Master Approval</span>
                </a>
            </li>
            <li>
                <a href="{{ route('organization.index') }}"
                    class="group menu-item {{ request()->routeIs('organization.*') ? 'menu-item-active' : 'menu-item-inactive' }}">
                    <x-heroicon-o-building-office-2
                        class="h-5 w-5 shrink-0 {{ request()->routeIs('organization.*') ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}" />
                    <span class="sidebar-text truncate">Master Dept &amp; Divisi</span>
                </a>
            </li>
        @endif
        <li>
            <a href="{{ route('dashboard.index') }}"
                class="group menu-item {{ request()->routeIs('dashboard.*') ? 'menu-item-active' : 'menu-item-inactive' }}">
                <x-heroicon-o-home
                    class="h-5 w-5 shrink-0 {{ request()->routeIs('dashboard.*') ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}" />
                <span class="sidebar-text truncate">Main-BAS Portal</span>
            </a>
        </li>
        <li>
            <a href="{{ route('profile.show') }}"
                class="group menu-item {{ request()->routeIs('profile.*') ? 'menu-item-active' : 'menu-item-inactive' }}">
                <x-heroicon-o-user-circle
                    class="h-5 w-5 shrink-0 {{ request()->routeIs('profile.*') ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}" />
                <span class="sidebar-text truncate">My Profile</span>
            </a>
        </li>
    </ul>
</div>
