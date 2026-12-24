<!-- App Topbar Header -->
<header class="sticky top-0 z-20 flex w-full shrink-0 border-b border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
    <div class="flex grow items-center justify-between gap-4 px-4 py-3 xl:px-6 xl:py-3.5">
        <!-- Left Side: Sidebar Toggle + Mobile Logo + Search -->
        <div class="flex items-center gap-3 sm:gap-4">
            <!-- Sidebar Toggle Button -->
            <button type="button" id="sidebarToggleBtn" aria-label="Toggle Sidebar"
                class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 shadow-theme-xs transition-colors hover:bg-gray-50 hover:text-gray-800 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white cursor-pointer">
                <svg id="sidebarIconHamburger" class="h-5 w-5" width="20" height="20" viewBox="0 0 16 12" fill="none"
                    xmlns="http://www.w3.org/2000/svg">
                    <path fill-rule="evenodd" clip-rule="evenodd"
                        d="M0.583252 1C0.583252 0.585788 0.919038 0.25 1.33325 0.25H14.6666C15.0808 0.25 15.4166 0.585786 15.4166 1C15.4166 1.41421 15.0808 1.75 14.6666 1.75L1.33325 1.75C0.919038 1.75 0.583252 1.41422 0.583252 1ZM0.583252 11C0.583252 10.5858 0.919038 10.25 1.33325 10.25L14.6666 10.25C15.0808 10.25 15.4166 10.5858 15.4166 11C15.4166 11.4142 15.0808 11.75 14.6666 11.75L1.33325 11.75C0.919038 11.75 0.583252 11.4142 0.583252 11ZM1.33325 5.25C0.919038 5.25 0.583252 5.58579 0.583252 6C0.583252 6.41421 0.919038 6.75 1.33325 6.75L7.99992 6.75C8.41413 6.75 8.74992 6.41421 8.74992 6C8.74992 5.58579 8.41413 5.25 7.99992 5.25L1.33325 5.25Z"
                        fill="currentColor" />
                </svg>
                <svg id="sidebarIconClose" class="hidden h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none"
                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>

            <!-- Mobile Brand -->
            <a href="@yield('panel_home_url', route('dashboard.index'))" class="flex items-center gap-2 xl:hidden">
                <img src="{{ asset('assets/images/logo/kecap.png') }}" alt="PT BAS Logo" class="h-8 w-8 object-contain">
                <span class="text-sm font-bold text-gray-900 dark:text-white">@yield('panel_name', 'Admin Panel')</span>
            </a>

            <!-- Desktop Search Bar -->
            <div class="hidden lg:block">
                <div class="relative flex h-10 w-80 items-center rounded-lg border border-gray-200 bg-gray-50/70 px-3 shadow-theme-xs focus-within:border-brand-300 focus-within:bg-white focus-within:ring-2 focus-within:ring-brand-500/20 dark:border-gray-800 dark:bg-white/[0.03] dark:focus-within:border-brand-500/40">
                    <x-heroicon-o-magnifying-glass class="h-4 w-4 shrink-0 text-gray-400" />
                    <input id="adminSearchInput" type="text" placeholder="Search or type command..."
                        class="h-full w-full border-0 bg-transparent px-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:outline-none dark:text-white/90 dark:placeholder:text-gray-500" />
                    <span class="inline-flex shrink-0 items-center gap-0.5 rounded border border-gray-200 bg-white px-1.5 py-0.5 text-[11px] font-medium text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                        ⌘ K
                    </span>
                </div>
            </div>
        </div>

        <!-- Right Side: Theme Toggle + Notifications + User Dropdown -->
        <div class="flex items-center gap-2 sm:gap-3">
            <!-- Theme Toggler -->
            <button type="button" id="themeToggleBtn" aria-label="Toggle theme"
                class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-gray-200 bg-white text-gray-500 shadow-theme-xs transition-colors hover:bg-gray-100 hover:text-gray-800 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white cursor-pointer">
                <x-heroicon-o-sun id="themeIconSun" class="hidden h-5 w-5" />
                <x-heroicon-o-moon id="themeIconMoon" class="h-5 w-5" />
            </button>

            <!-- Notification Dropdown -->
            <div class="relative">
                <button type="button" id="adminNotifBtn" aria-label="Notifications"
                    class="relative inline-flex h-10 w-10 items-center justify-center rounded-full border border-gray-200 bg-white text-gray-500 shadow-theme-xs transition-colors hover:bg-gray-100 hover:text-gray-800 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white cursor-pointer">
                    <x-heroicon-o-bell class="h-5 w-5" />
                    @if (($imsUnreadNotifCount ?? 0) > 0)
                        <span
                            class="absolute -top-0.5 -right-0.5 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white">
                            {{ $imsUnreadNotifCount > 9 ? '9+' : $imsUnreadNotifCount }}
                        </span>
                    @endif
                </button>

                <div id="adminNotifDropdown"
                    class="absolute right-0 mt-2 hidden w-80 sm:w-96 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-lg dark:border-gray-800 dark:bg-gray-900">
                    <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3 dark:border-gray-800">
                        <div class="flex items-center gap-2">
                            <h6 class="text-sm font-semibold text-gray-900 dark:text-white">Notifications</h6>
                            @if (($imsUnreadNotifCount ?? 0) > 0)
                                <span class="rounded-full bg-brand-50 px-2 py-0.5 text-[11px] font-semibold text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                                    {{ $imsUnreadNotifCount }} Baru
                                </span>
                            @endif
                        </div>

                        <div class="flex items-center gap-2.5">
                            @if (($imsUnreadNotifCount ?? 0) > 0)
                                <form method="POST" action="{{ route('ims.notifications.read-all') }}">
                                    @csrf
                                    <button type="submit"
                                        class="text-xs font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400 cursor-pointer">
                                        Tandai dibaca
                                    </button>
                                </form>
                            @endif

                            @if (isset($imsNotifications) && $imsNotifications->isNotEmpty())
                                <form method="POST" action="{{ route('ims.notifications.destroy-all') }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="text-xs font-medium text-red-600 hover:text-red-700 dark:text-red-400 cursor-pointer">
                                        Hapus semua
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    @if (isset($imsNotifications) && $imsNotifications->isNotEmpty())
                        <div class="custom-scrollbar max-h-80 divide-y divide-gray-100 overflow-y-auto dark:divide-gray-800">
                            @foreach ($imsNotifications as $notif)
                                <div class="flex items-start transition-colors hover:bg-gray-50 dark:hover:bg-white/[0.03] {{ !$notif->is_read ? 'bg-brand-50/40 dark:bg-brand-500/5' : '' }}">
                                    <form method="POST" action="{{ route('ims.notifications.read', $notif) }}" class="min-w-0 flex-1">
                                        @csrf
                                        <button type="submit"
                                            class="flex w-full items-start gap-3 px-4 py-3 text-left cursor-pointer">
                                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ !$notif->is_read ? 'bg-brand-500' : 'bg-gray-300 dark:bg-gray-700' }}"></span>
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center justify-between gap-2">
                                                    <p class="truncate text-xs font-semibold text-gray-900 dark:text-white">
                                                        {{ $notif->title }}
                                                    </p>
                                                    <span class="shrink-0 text-[10px] text-gray-400">
                                                        {{ $notif->created_at?->diffForHumans() }}
                                                    </span>
                                                </div>
                                                @if ($notif->target_role)
                                                    <span class="mt-0.5 inline-flex rounded bg-brand-50 px-1.5 py-0.5 text-[10px] font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                                                        {{ $notif->target_role }}
                                                    </span>
                                                @endif
                                                <p class="mt-0.5 line-clamp-2 text-xs text-gray-500 dark:text-gray-400">
                                                    {{ $notif->message }}
                                                </p>
                                            </div>
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('ims.notifications.destroy', $notif) }}" class="shrink-0 pr-3 pt-3">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Hapus notifikasi" aria-label="Hapus notifikasi"
                                            class="rounded-lg p-1 text-gray-400 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/10 dark:hover:text-red-400 cursor-pointer">
                                            <x-heroicon-o-trash class="h-3.5 w-3.5" />
                                        </button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="px-4 py-8 text-center">
                            <div class="mx-auto mb-2 flex h-10 w-10 items-center justify-center rounded-full bg-gray-100 dark:bg-gray-800">
                                <x-heroicon-o-bell-slash class="h-5 w-5 text-gray-400" />
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Belum ada notifikasi</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- User Dropdown -->
            @php
                $authUser = Auth::user();
                $displayName = $authUser?->nama_lengkap ?: ($authUser?->username ?? 'User');
                $initials = strtoupper(substr($displayName, 0, 2));
            @endphp
            <div class="relative">
                <button type="button" id="adminUserBtn"
                    class="flex items-center gap-2.5 rounded-full py-1 pl-1 pr-2 text-gray-700 transition-colors hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">
                    @if ($authUser?->image)
                        <img src="{{ asset('uploads/users/' . $authUser->image) }}" alt="{{ $displayName }}"
                            class="h-9 w-9 rounded-full object-cover border border-gray-200 dark:border-gray-700">
                    @else
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-50 text-xs font-bold text-brand-600 dark:bg-brand-500/20 dark:text-brand-400">
                            {{ $initials }}
                        </span>
                    @endif
                    <span class="hidden text-left sm:block">
                        <span class="block text-sm font-medium leading-tight text-gray-800 dark:text-white/90">
                            {{ \Illuminate\Support\Str::before(trim((string) ($authUser?->username ?? 'User')), ' ') }}
                        </span>
                    </span>
                    <x-heroicon-o-chevron-down id="adminUserChevron" class="h-4 w-4 text-gray-500 transition-transform duration-200 dark:text-gray-400" />
                </button>

                <div id="adminUserDropdown"
                    class="absolute right-0 mt-2 hidden w-64 rounded-2xl border border-gray-200 bg-white p-3 shadow-theme-lg dark:border-gray-800 dark:bg-gray-900">
                    <div class="px-2 py-2">
                        <p class="truncate text-sm font-semibold text-gray-900 dark:text-white">{{ $displayName }}</p>
                        <p class="truncate text-xs text-gray-500 dark:text-gray-400">{{ $authUser?->email ?? '-' }}</p>
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @if ($authUser?->departemen)
                                <span class="inline-flex items-center rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                                    {{ $authUser->departemen }}
                                </span>
                            @endif
                            @if ($authUser?->role)
                                <span class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                    {{ $authUser->role }}
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="my-2 h-px bg-gray-100 dark:bg-gray-800"></div>

                    <div class="flex flex-col gap-1">
                        <a href="{{ route('profile.show') }}"
                            class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5">
                            <x-heroicon-o-user class="h-4 w-4 text-gray-500 dark:text-gray-400" />
                            My Profile
                        </a>
                        <a href="{{ route('profile.change-password') }}"
                            class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5">
                            <x-heroicon-o-lock-closed class="h-4 w-4 text-gray-500 dark:text-gray-400" />
                            Change Password
                        </a>
                        <a href="{{ route('dashboard.index') }}"
                            class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5">
                            <x-heroicon-o-squares-2x2 class="h-4 w-4 text-gray-500 dark:text-gray-400" />
                            Main-BAS Portal
                        </a>
                    </div>

                    <div class="my-2 h-px bg-gray-100 dark:bg-gray-800"></div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                            class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-red-600 transition-colors hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10 cursor-pointer">
                            <x-heroicon-o-arrow-right-on-rectangle class="h-4 w-4" />
                            Sign out
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>
