<!DOCTYPE html>
<html class="light" lang="en">

    <head>
        <meta charset="utf-8" />
        <meta content="width=device-width, initial-scale=1.0" name="viewport" />
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', 'Main - BAS')</title>
        <link rel="icon" href="{{ asset('assets/images/logo/kecap.png') }}" type="image/png">

        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap"
            rel="stylesheet" />

        {{-- SweetAlert2 CSS --}}
        <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet"
            type="text/css" />

        <!-- jQuery -->
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

        <link rel="stylesheet" href="{{ asset('css/app.css') }}">
        @yield('styles')
    </head>

    <body class="bg-[#F5F7F9] font-body-md text-on-surface flex flex-col min-h-screen">
        <!-- TopNavBar -->
        @include('layouts.topbar')

        <main class="pt-16 flex-grow">
            @yield('content')
        </main>

        <!-- Footer -->
        @include('layouts.footer')

        <!-- Scripts -->
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script>
            if (window.jQuery) {
                $.ajaxSetup({
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    }
                });
            }

            document.addEventListener('DOMContentLoaded', function() {
                // User Menu Toggle
                const userBtn = document.getElementById('userMenuBtn');
                const userMenu = document.getElementById('userMenuDropdown');
                const notifBtn = document.getElementById('notifBtn');
                const notifMenu = document.getElementById('notifDropdown');
                const userMgmtBtn = document.getElementById('userMgmtBtn');
                const userMgmtMenu = document.getElementById('userMgmtDropdown');
                const userMgmtChevron = document.getElementById('userMgmtChevron');

                function closeUserMgmt() {
                    if (userMgmtMenu) userMgmtMenu.classList.add('hidden');
                    if (userMgmtChevron) userMgmtChevron.classList.remove('rotate-180');
                }

                if (userMgmtBtn && userMgmtMenu) {
                    userMgmtBtn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        const willOpen = userMgmtMenu.classList.contains('hidden');
                        userMgmtMenu.classList.toggle('hidden');
                        if (userMgmtChevron) userMgmtChevron.classList.toggle('rotate-180', willOpen);
                        if (userMenu) userMenu.classList.add('hidden');
                        if (notifMenu) notifMenu.classList.add('hidden');
                    });
                }

                if (userBtn && userMenu) {
                    userBtn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        userMenu.classList.toggle('hidden');
                        if (notifMenu) notifMenu.classList.add('hidden');
                        closeUserMgmt();
                    });
                }

                // Notifications Toggle
                if (notifBtn && notifMenu) {
                    notifBtn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        notifMenu.classList.toggle('hidden');
                        if (userMenu) userMenu.classList.add('hidden');
                        closeUserMgmt();
                        if (!notifMenu.classList.contains('hidden')) {
                            fetchNotifications();
                        }
                    });
                }

                document.addEventListener('click', (e) => {
                    if (userMenu && !userMenu.contains(e.target) && !userBtn.contains(e.target)) {
                        userMenu.classList.add('hidden');
                    }
                    if (notifMenu && !notifMenu.contains(e.target) && !notifBtn.contains(e.target)) {
                        notifMenu.classList.add('hidden');
                    }
                    if (userMgmtMenu && userMgmtBtn && !userMgmtMenu.contains(e.target) && !userMgmtBtn.contains(e.target)) {
                        closeUserMgmt();
                    }
                });

                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape') {
                        if (userMenu) userMenu.classList.add('hidden');
                        if (notifMenu) notifMenu.classList.add('hidden');
                        closeUserMgmt();
                    }
                });

                function escNotifHtml(str) {
                    return String(str ?? '')
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#39;');
                }

                // Fetch Notifications Logic (IMS user notifications + Warehouse)
                function fetchNotifications() {
                    $.ajax({
                        url: "{{ route('notifications.all') }}",
                        method: 'GET',
                        success: function(res) {
                            if (res && res.success && Array.isArray(res.data)) {
                                renderNotifications(
                                    res.data,
                                    res.unread_count ?? 0,
                                    res.ims_unread_count ?? 0,
                                    res.ims_total_count ?? 0
                                );
                            }
                        },
                        error: function() {
                            // Pertahankan tampilan server-side jika polling gagal
                        }
                    });
                }

                function renderNotifications(data, totalUnread, imsUnread, imsTotal) {
                    const list = document.getElementById('notifList');
                    const badge = document.getElementById('notifBadge');
                    const countSpan = document.getElementById('notifCount');
                    const readAllForm = document.getElementById('notifReadAllForm');
                    const deleteAllForm = document.getElementById('notifDeleteAllForm');
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

                    const unreadCount = typeof totalUnread === 'number'
                        ? totalUnread
                        : data.filter(n => !n.is_read).length;

                    if (unreadCount > 0) {
                        badge.textContent = unreadCount > 9 ? '9+' : String(unreadCount);
                        badge.classList.remove('hidden');
                        countSpan.textContent = `${unreadCount} Baru`;
                        countSpan.classList.remove('hidden');
                    } else {
                        badge.classList.add('hidden');
                        countSpan.classList.add('hidden');
                    }

                    if (readAllForm) {
                        readAllForm.classList.toggle('hidden', (imsUnread ?? unreadCount) <= 0);
                    }

                    if (deleteAllForm) {
                        deleteAllForm.classList.toggle('hidden', (imsTotal ?? 0) <= 0);
                    }

                    if (data.length === 0) {
                        list.innerHTML = `
                            <div class="px-4 py-8 text-center">
                                <div class="mx-auto mb-2 flex h-10 w-10 items-center justify-center rounded-full bg-gray-100">
                                    <svg class="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.143 17.082a24.248 24.248 0 0 0 3.844.148m-3.844-.148a23.856 23.856 0 0 1-5.455-1.31 8.964 8.964 0 0 0 2.3-5.542m3.155 6.852a3 3 0 0 0 5.667 1.97m1.965-2.277L21 21m-4.225-4.225a23.81 23.81 0 0 0 3.536-1.003A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6.53 6.53m10.245 10.245L6.53 6.53M3 3l3.53 3.53" />
                                    </svg>
                                </div>
                                <p class="text-xs text-gray-500">Belum ada notifikasi</p>
                            </div>
                        `;
                        return;
                    }

                    list.innerHTML = data.map(n => {
                        const dotCls = !n.is_read ? 'bg-brand-500' : 'bg-gray-300';
                        const rowBg = !n.is_read ? 'bg-brand-50/40' : '';
                        const rolePill = n.target_role
                            ? `<span class="mt-0.5 inline-flex rounded bg-brand-50 px-1.5 py-0.5 text-[10px] font-semibold text-brand-700">${escNotifHtml(n.target_role)}</span>`
                            : '';

                        const body = `
                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full ${dotCls}"></span>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="truncate text-xs font-semibold text-gray-900">${escNotifHtml(n.title)}</p>
                                    <span class="shrink-0 text-[10px] text-gray-400">${escNotifHtml(n.created_at_human)}</span>
                                </div>
                                ${rolePill}
                                <p class="mt-0.5 line-clamp-2 text-xs text-gray-500">${escNotifHtml(n.message)}</p>
                            </div>
                        `;

                        if (n.source === 'ims' && n.read_url) {
                            const deleteForm = n.delete_url
                                ? `<form method="POST" action="${escNotifHtml(n.delete_url)}" class="shrink-0 pr-3 pt-3">
                                       <input type="hidden" name="_token" value="${escNotifHtml(csrfToken)}">
                                       <input type="hidden" name="_method" value="DELETE">
                                       <button type="submit" title="Hapus notifikasi" aria-label="Hapus notifikasi"
                                           class="rounded-lg p-1 text-gray-400 hover:bg-red-50 hover:text-red-600 cursor-pointer">
                                           <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                               <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                           </svg>
                                       </button>
                                   </form>`
                                : '';

                            return `
                                <div class="flex items-start transition-colors hover:bg-gray-50 ${rowBg}">
                                    <form method="POST" action="${escNotifHtml(n.read_url)}" class="min-w-0 flex-1">
                                        <input type="hidden" name="_token" value="${escNotifHtml(csrfToken)}">
                                        <button type="submit" class="flex w-full items-start gap-3 px-4 py-3 text-left cursor-pointer">
                                            ${body}
                                        </button>
                                    </form>
                                    ${deleteForm}
                                </div>
                            `;
                        }

                        return `
                            <a href="${escNotifHtml(n.url)}" target="_blank" class="flex w-full items-start gap-3 px-4 py-3 text-left transition-colors hover:bg-gray-50 ${rowBg}">
                                ${body}
                            </a>
                        `;
                    }).join('');
                }

                // Initial fetch and interval
                fetchNotifications();
                setInterval(fetchNotifications, 60000); // Every 1 minute
            });
        </script>
        @include('partials.global-loader')

        @yield('scripts')
        @stack('scripts')
    </body>

</html>
