<nav
    class="fixed top-0 w-full z-50 border-b bg-white/80 dark:bg-gray-900/80 backdrop-blur-md border-gray-200 dark:border-gray-800 shadow-sm">
    <div class="max-w-[1440px] mx-auto px-6 h-16 flex items-center justify-between">
        <div class="flex items-center gap-8">
            <a href="{{ route('dashboard.index') }}"
                class="flex items-center gap-2 text-xl font-bold tracking-tighter text-on-surface italic">
                <img src="{{ asset('assets/images/logo/kecap.png') }}" alt="BAS Logo" class="w-8 h-8 object-contain">
                PT. BAS
            </a>


        </div>

        <div class="flex items-center gap-4">
            <div class="flex items-center gap-2">
                <!-- Main Navigation -->
                @auth
                    <div class="hidden md:flex items-center gap-1">
                        {{-- <a href="{{ route('dashboard.index') }}" 
                        class="px-4 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('dashboard.*') ? 'bg-primary-container text-on-primary-container' : 'text-secondary hover:bg-gray-100' }} transition-all flex items-center gap-2">
                        <x-heroicon-o-squares-2x2 class="w-5 h-5" />
                        Dashboard
                    </a> --}}

                        <div class="relative" id="userMgmtContainer">
                            <button type="button" id="userMgmtBtn"
                                class="px-4 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('users.*', 'approval-workflows.*', 'organization.*') ? 'bg-primary-container text-on-primary-container' : 'text-secondary hover:bg-gray-100' }} transition-all flex items-center gap-2 cursor-pointer">
                                <x-heroicon-o-squares-2x2 class="w-5 h-5" />
                                Portals
                                <x-heroicon-o-chevron-down id="userMgmtChevron"
                                    class="w-4 h-4 transition-transform duration-200" />
                            </button>

                            @php
                                $topbarUser = Auth::user();
                                $isAdminUser = $topbarUser?->role === 'admin';
                                $canManageImsMaster = app(\App\Services\IMS\DocumentControlService::class)->isDcCenterUser($topbarUser);
                            @endphp
                            <div id="userMgmtDropdown"
                                class="absolute right-0 mt-2 w-60 bg-white rounded-xl shadow-xl py-2 hidden border border-gray-100 z-50 transform origin-top-right transition-all">
                                @if ($isAdminUser || $canManageImsMaster)
                                    <div class="px-4 py-1.5">
                                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">
                                            Master Data
                                        </p>
                                    </div>
                                    @if ($isAdminUser)
                                        <a href="{{ route('users.index') }}"
                                            class="flex items-center gap-3 px-4 py-2.5 text-sm transition-colors {{ request()->routeIs('users.*') ? 'bg-primary-container/10 text-primary font-semibold' : 'text-on-surface hover:bg-primary-container/5 hover:text-primary' }}">
                                            <x-heroicon-o-users class="w-5 h-5" />
                                            Master User
                                        </a>
                                    @endif
                                    @if ($canManageImsMaster)
                                        <a href="{{ route('approval-workflows.index') }}"
                                            class="flex items-center gap-3 px-4 py-2.5 text-sm transition-colors {{ request()->routeIs('approval-workflows.*') ? 'bg-primary-container/10 text-primary font-semibold' : 'text-on-surface hover:bg-primary-container/5 hover:text-primary' }}">
                                            <x-heroicon-o-shield-check class="w-5 h-5" />
                                            Master Approval
                                        </a>
                                        <a href="{{ route('organization.index') }}"
                                            class="flex items-center gap-3 px-4 py-2.5 text-sm transition-colors {{ request()->routeIs('organization.*') ? 'bg-primary-container/10 text-primary font-semibold' : 'text-on-surface hover:bg-primary-container/5 hover:text-primary' }}">
                                            <x-heroicon-o-building-office-2 class="w-5 h-5" />
                                            Master Dept &amp; Divisi
                                        </a>
                                    @endif

                                    <div class="h-px bg-gray-100 my-1.5 mx-2"></div>
                                @endif

                                <div class="px-4 py-1.5">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">
                                        Portals
                                    </p>
                                </div>
                                <a href="{{ route('ims.dashboard') }}"
                                    class="flex items-center gap-3 px-4 py-2.5 text-sm text-on-surface hover:bg-primary-container/5 hover:text-primary transition-colors">
                                    <x-heroicon-o-document-text class="w-5 h-5" />
                                    IMS
                                </a>
                                <a href="{{ route('portal.redirect.get', 'warehouse') }}" target="_blank"
                                    rel="noopener"
                                    class="flex items-center justify-between px-4 py-2.5 text-sm text-on-surface hover:bg-primary-container/5 hover:text-primary transition-colors">
                                    <span class="flex items-center gap-3">
                                        <x-heroicon-o-archive-box class="w-5 h-5" />
                                        Warehouse
                                    </span>
                                    <x-heroicon-o-arrow-top-right-on-square class="w-4 h-4 text-gray-400" />
                                </a>
                                <a href="{{ route('portal.redirect.get', 'engineering') }}" target="_blank"
                                    rel="noopener"
                                    class="flex items-center justify-between px-4 py-2.5 text-sm text-on-surface hover:bg-primary-container/5 hover:text-primary transition-colors">
                                    <span class="flex items-center gap-3">
                                        <x-heroicon-o-beaker class="w-5 h-5" />
                                        Engineering
                                    </span>
                                    <x-heroicon-o-arrow-top-right-on-square class="w-4 h-4 text-gray-400" />
                                </a>
                                <a href="{{ route('portal.redirect.get', 'qc') }}" target="_blank"
                                    rel="noopener"
                                    class="flex items-center justify-between px-4 py-2.5 text-sm text-on-surface hover:bg-primary-container/5 hover:text-primary transition-colors">
                                    <span class="flex items-center gap-3">
                                        <x-heroicon-o-check-badge class="w-5 h-5" />
                                        Quality Control
                                    </span>
                                    <x-heroicon-o-arrow-top-right-on-square class="w-4 h-4 text-gray-400" />
                                </a>
                            </div>
                        </div>
                    </div>
                @endauth
                <div class="relative" id="notifContainer">
                    <button id="notifBtn" type="button" aria-label="Notifications"
                        class="relative inline-flex h-10 w-10 items-center justify-center rounded-full border border-gray-200 bg-white text-gray-500 transition-colors hover:bg-gray-100 hover:text-gray-800 cursor-pointer active:opacity-70">
                        <x-heroicon-o-bell class="h-5 w-5" />
                        <span id="notifBadge"
                            class="absolute -top-0.5 -right-0.5 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white {{ ($imsUnreadNotifCount ?? 0) > 0 ? '' : 'hidden' }}">
                            {{ ($imsUnreadNotifCount ?? 0) > 9 ? '9+' : ($imsUnreadNotifCount ?? 0) }}
                        </span>
                    </button>
                    <div id="notifDropdown"
                        class="absolute right-0 mt-2 hidden w-80 sm:w-96 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl z-50 transform origin-top-right transition-all duration-200">
                        <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3 bg-white">
                            <div class="flex items-center gap-2">
                                <h6 class="text-sm font-semibold text-gray-900">Notifications</h6>
                                <span id="notifCount"
                                    class="rounded-full bg-brand-50 px-2 py-0.5 text-[11px] font-semibold text-brand-600 {{ ($imsUnreadNotifCount ?? 0) > 0 ? '' : 'hidden' }}">
                                    {{ $imsUnreadNotifCount ?? 0 }} Baru
                                </span>
                            </div>

                            <div class="flex items-center gap-2.5">
                                <form id="notifReadAllForm" method="POST" action="{{ route('ims.notifications.read-all') }}"
                                    class="{{ ($imsUnreadNotifCount ?? 0) > 0 ? '' : 'hidden' }}">
                                    @csrf
                                    <button type="submit"
                                        class="text-xs font-medium text-brand-600 hover:text-brand-700 cursor-pointer">
                                        Tandai dibaca
                                    </button>
                                </form>

                                <form id="notifDeleteAllForm" method="POST" action="{{ route('ims.notifications.destroy-all') }}"
                                    class="{{ isset($imsNotifications) && $imsNotifications->isNotEmpty() ? '' : 'hidden' }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="text-xs font-medium text-red-600 hover:text-red-700 cursor-pointer">
                                        Hapus semua
                                    </button>
                                </form>
                            </div>
                        </div>
                        <div id="notifList" class="max-h-80 overflow-y-auto divide-y divide-gray-100">
                            @if (isset($imsNotifications) && $imsNotifications->isNotEmpty())
                                @foreach ($imsNotifications as $notif)
                                    <div class="flex items-start transition-colors hover:bg-gray-50 {{ !$notif->is_read ? 'bg-brand-50/40' : '' }}">
                                        <form method="POST" action="{{ route('ims.notifications.read', $notif) }}" class="min-w-0 flex-1">
                                            @csrf
                                            <button type="submit"
                                                class="flex w-full items-start gap-3 px-4 py-3 text-left cursor-pointer">
                                                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ !$notif->is_read ? 'bg-brand-500' : 'bg-gray-300' }}"></span>
                                                <div class="min-w-0 flex-1">
                                                    <div class="flex items-center justify-between gap-2">
                                                        <p class="truncate text-xs font-semibold text-gray-900">
                                                            {{ $notif->title }}
                                                        </p>
                                                        <span class="shrink-0 text-[10px] text-gray-400">
                                                            {{ $notif->created_at?->diffForHumans() }}
                                                        </span>
                                                    </div>
                                                    @if ($notif->target_role)
                                                        <span class="mt-0.5 inline-flex rounded bg-brand-50 px-1.5 py-0.5 text-[10px] font-semibold text-brand-700">
                                                            {{ $notif->target_role }}
                                                        </span>
                                                    @endif
                                                    <p class="mt-0.5 line-clamp-2 text-xs text-gray-500">
                                                        {{ $notif->message }}
                                                    </p>
                                                </div>
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('ims.notifications.destroy', $notif) }}" class="shrink-0 pr-3 pt-3">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Hapus notifikasi" aria-label="Hapus notifikasi"
                                                class="rounded-lg p-1 text-gray-400 hover:bg-red-50 hover:text-red-600 cursor-pointer">
                                                <x-heroicon-o-trash class="h-3.5 w-3.5" />
                                            </button>
                                        </form>
                                    </div>
                                @endforeach
                            @else
                                <div class="px-4 py-8 text-center">
                                    <div class="mx-auto mb-2 flex h-10 w-10 items-center justify-center rounded-full bg-gray-100">
                                        <x-heroicon-o-bell-slash class="h-5 w-5 text-gray-400" />
                                    </div>
                                    <p class="text-xs text-gray-500">Belum ada notifikasi</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="relative" id="userMenuContainer">
                    <button id="userMenuBtn"
                        class="flex items-center gap-2 p-1.5 pr-3 text-secondary hover:bg-gray-100 rounded-full transition-colors cursor-pointer active:opacity-70 border border-gray-100">
                        @if (Auth::user()?->image)
                            <img src="{{ asset('uploads/users/' . Auth::user()->image) }}"
                                class="w-8 h-8 rounded-full object-cover">
                        @else
                            <x-heroicon-o-user-circle class="w-8 h-8" />
                        @endif
                        <span class="text-sm font-bold hidden sm:block">{{ \Illuminate\Support\Str::before(trim((string) Auth::user()?->username), ' ') }}</span>
                        <x-heroicon-o-chevron-down class="w-4 h-4" />
                    </button>
                    <div id="userMenuDropdown"
                        class="absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-xl py-2 hidden border border-gray-100 z-50 transform origin-top-right transition-all">
                        <div class="px-4 py-3 text-sm border-b border-gray-100 mb-1">
                            <p class="font-bold text-on-surface">{{ Auth::user()?->username }}</p>
                            <p class="text-xs text-secondary truncate">{{ Auth::user()?->email }}</p>
                            <span
                                class="inline-block mt-2 px-2 py-0.5 bg-primary-fixed text-on-primary-fixed-variant text-[10px] font-bold rounded-full uppercase tracking-wider">
                                {{ Auth::user()?->role }}
                            </span>
                        </div>

                        <a href="{{ route('profile.show') }}"
                            class="flex items-center gap-3 px-4 py-2.5 text-sm text-on-surface hover:bg-primary-container/5 hover:text-primary transition-colors">
                            <x-heroicon-o-user class="w-5 h-5" />
                            My Profile
                        </a>
                        <a href="{{ route('profile.change-password') }}"
                            class="flex items-center gap-3 px-4 py-2.5 text-sm text-on-surface hover:bg-primary-container/5 hover:text-primary transition-colors">
                            <x-heroicon-o-lock-closed class="w-5 h-5" />
                            Change Password
                        </a>

                        <div class="h-px bg-gray-100 my-1 mx-2"></div>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                class="flex w-full items-center gap-3 px-4 py-2.5 text-sm text-error hover:bg-error-container/20 transition-colors cursor-pointer">
                                <x-heroicon-o-arrow-right-on-rectangle class="w-5 h-5" />
                                Sign out
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</nav>
