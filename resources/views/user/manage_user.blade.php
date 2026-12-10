@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-[1440px] px-6 py-8">
    <!-- Page Header & Breadcrumb -->
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">User Management</h1>
            <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">
                Kelola akun pengguna, role akses, departemen, divisi/bagian, dan jabatan approval IMS
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <nav aria-label="Breadcrumb" class="hidden sm:block">
                <ol class="flex items-center gap-1.5 text-sm">
                    <li><a href="{{ route('dashboard.index') }}" class="text-gray-500 hover:text-gray-700 dark:text-gray-400">Main-BAS</a></li>
                    <li class="text-gray-400">/</li>
                    <li class="font-medium text-gray-800 dark:text-white/90">User Management</li>
                </ol>
            </nav>

            <button type="button" onclick="openUserModal('create')"
                class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-theme-xs transition-colors hover:bg-brand-600 cursor-pointer">
                <x-heroicon-o-plus class="h-4 w-4" />
                Tambah User
            </button>
        </div>
    </div>

    <!-- Summary KPI Chips -->
    <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        <button type="button" data-kpi-reset
            class="rounded-2xl border border-gray-200 bg-white p-4 text-left shadow-theme-xs transition hover:border-brand-300 dark:border-gray-800 dark:bg-white/[0.03] cursor-pointer">
            <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Users</span>
            <p id="sumTotalUsers" class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">0</p>
        </button>

        <button type="button" data-role-chip="admin"
            class="rounded-2xl border border-gray-200 bg-white p-4 text-left shadow-theme-xs transition hover:border-brand-300 dark:border-gray-800 dark:bg-white/[0.03] cursor-pointer">
            <span class="text-xs font-medium text-brand-600 dark:text-brand-400">Admin</span>
            <p id="sumAdminUsers" class="mt-1 text-2xl font-bold text-brand-600 dark:text-brand-400">0</p>
        </button>

        <button type="button" data-jabatan-chip="supervisor"
            class="rounded-2xl border border-gray-200 bg-white p-4 text-left shadow-theme-xs transition hover:border-amber-300 dark:border-gray-800 dark:bg-white/[0.03] cursor-pointer">
            <span class="text-xs font-medium text-amber-600 dark:text-amber-400">Supervisor (SPV)</span>
            <p id="sumSpvUsers" class="mt-1 text-2xl font-bold text-amber-600 dark:text-amber-400">0</p>
        </button>

        <button type="button" data-jabatan-chip="dept_head"
            class="rounded-2xl border border-gray-200 bg-white p-4 text-left shadow-theme-xs transition hover:border-blue-300 dark:border-gray-800 dark:bg-white/[0.03] cursor-pointer">
            <span class="text-xs font-medium text-blue-600 dark:text-blue-400">Dept Head (DH)</span>
            <p id="sumDhUsers" class="mt-1 text-2xl font-bold text-blue-600 dark:text-blue-400">0</p>
        </button>

        <button type="button" data-ims-chip
            class="rounded-2xl border border-gray-200 bg-white p-4 text-left shadow-theme-xs transition hover:border-emerald-300 dark:border-gray-800 dark:bg-white/[0.03] cursor-pointer">
            <span class="text-xs font-medium text-emerald-600 dark:text-emerald-400">IMS / DC Center</span>
            <p id="sumImsUsers" class="mt-1 text-2xl font-bold text-emerald-600 dark:text-emerald-400">0</p>
        </button>
    </div>

    <!-- Filter Bar Card -->
    <div class="mb-6 rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <input type="text" id="userSearch" placeholder="Cari Nama / Username / Email / NIK..."
                class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white">

            <select id="userDeptFilter"
                class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                <option value="">Semua Departemen</option>
                @foreach ($departments as $dept)
                    <option value="{{ $dept }}">{{ $dept }}</option>
                @endforeach
            </select>

            <select id="userDivFilter"
                class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                <option value="">Semua Divisi / Bagian</option>
                @foreach ($divisions as $div)
                    <option value="{{ $div }}">{{ $div }}</option>
                @endforeach
            </select>

            <select id="userJabatanFilter"
                class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                <option value="">Semua Jabatan</option>
                @foreach ($jabatanOptions as $val => $label)
                    <option value="{{ $val }}">{{ $label }}</option>
                @endforeach
            </select>

            <select id="userRoleFilter"
                class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                <option value="">Semua Role</option>
                <option value="admin">Admin</option>
                <option value="user">User</option>
            </select>

            <div class="flex items-center gap-2">
                <button type="button" id="refreshUsersBtn"
                    class="flex-1 rounded-xl bg-brand-500 px-3.5 py-2 text-sm font-semibold text-white hover:bg-brand-600 cursor-pointer">
                    Refresh
                </button>
                <button type="button" id="resetUserFilterBtn"
                    class="rounded-xl border border-gray-200 px-3.5 py-2 text-sm font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">
                    Reset
                </button>
            </div>
        </div>
    </div>

    <!-- Plain Tailwind Users Table -->
    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="overflow-x-auto">
            <table id="userTable" class="w-full text-left text-sm">
                <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-500 dark:bg-white/[0.02] dark:text-gray-400">
                    <tr>
                        <th class="px-4 py-3">No</th>
                        <th class="px-4 py-3">User</th>
                        <th class="px-4 py-3">NIK</th>
                        <th class="px-4 py-3">Departemen &amp; Divisi / Bagian</th>
                        <th class="px-4 py-3">Jabatan</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody id="userTableBody" class="divide-y divide-gray-100 dark:divide-gray-800">
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-sm text-gray-400">Memuat data user...</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div id="userPagination" class="mt-4 flex flex-col items-center justify-between gap-3 border-t border-gray-100 pt-4 text-xs text-gray-500 sm:flex-row dark:border-gray-800 dark:text-gray-400"></div>
    </div>

    <!-- Modal: Add / Edit User -->
    <div id="userModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/60 p-4 backdrop-blur-sm">
        <div class="w-full max-w-2xl overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
            <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                <div>
                    <h3 id="modalTitle" class="text-base font-bold text-gray-900 dark:text-white">Tambah User</h3>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Pastikan Departemen, Divisi/Bagian, dan Jabatan sesuai dengan struktur approval IMS.</p>
                </div>
                <button type="button" onclick="closeUserModal()"
                    class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-gray-800 cursor-pointer">
                    <x-heroicon-o-x-mark class="h-5 w-5" />
                </button>
            </div>

            <form id="userForm" enctype="multipart/form-data">
                @csrf
                <input type="hidden" id="userId" name="id">

                <div class="custom-scrollbar grid max-h-[70vh] grid-cols-1 gap-4 overflow-y-auto p-6 sm:grid-cols-2">
                    <div>
                        <label for="nama_lengkap" class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">
                            Nama Lengkap <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="nama_lengkap" id="nama_lengkap" required
                            placeholder="Contoh: Budi Santoso"
                            class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    </div>

                    <div>
                        <label for="username" class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">
                            Username <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="username" id="username" required
                            placeholder="Contoh: budi.santoso"
                            class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    </div>

                    <div>
                        <label for="email" class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">
                            Email <span class="text-red-500">*</span>
                        </label>
                        <input type="email" name="email" id="email" required
                            placeholder="nama@bas.co.id"
                            class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    </div>

                    <div>
                        <label for="password" class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">
                            Password <span id="passwordReqStar" class="text-red-500">*</span>
                        </label>
                        <input type="password" name="password" id="password"
                            placeholder="Minimal 6 karakter"
                            class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <p id="passwordHelp" class="mt-1 hidden text-[11px] text-gray-400">Kosongkan jika tidak ingin mengubah password</p>
                    </div>

                    <div>
                        <label for="nik" class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">
                            NIK <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="nik" id="nik" required
                            placeholder="Nomor Induk Karyawan"
                            class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    </div>

                    <div>
                        <label for="role" class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">
                            Role Akses <span class="text-red-500">*</span>
                        </label>
                        <select name="role" id="role" required
                            class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>

                    <div>
                        <label for="departemen" class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">
                            Departemen (Dept) <span class="text-red-500">*</span>
                        </label>
                        <select name="departemen" id="departemen" required
                            class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="">-- Pilih Departemen --</option>
                            @foreach ($departments as $dept)
                                <option value="{{ $dept }}">{{ $dept }}</option>
                            @endforeach
                        </select>
                        <p id="legacyDeptHint" class="mt-1 hidden text-[11px] font-medium text-amber-600 dark:text-amber-400"></p>
                    </div>

                    <div>
                        <label for="bagian" class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">
                            Divisi / Bagian <span class="text-red-500">*</span>
                        </label>
                        <select name="bagian" id="bagian" required
                            class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="">-- Pilih Divisi / Bagian --</option>
                            @if (isset($divisionItems) && $divisionItems->isNotEmpty())
                                @foreach ($divisionItems as $divItem)
                                    <option value="{{ $divItem->name }}" data-dept-name="{{ $divItem->department?->name ?? '' }}">
                                        {{ $divItem->name }}{{ $divItem->department ? ' (' . $divItem->department->name . ')' : '' }}
                                    </option>
                                @endforeach
                            @else
                                @foreach ($divisions as $div)
                                    <option value="{{ $div }}" data-dept-name="">{{ $div }}</option>
                                @endforeach
                            @endif
                        </select>
                        <p id="legacyBagianHint" class="mt-1 hidden text-[11px] font-medium text-amber-600 dark:text-amber-400"></p>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="jabatan" class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">
                            Jabatan (Position / Level Approval) <span class="text-red-500">*</span>
                        </label>
                        <select name="jabatan" id="jabatan" required
                            class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            @foreach ($jabatanOptions as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="image" class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">
                            Foto Profil (Opsional)
                        </label>
                        <input type="file" name="image" id="image" accept="image/*"
                            class="w-full rounded-xl border border-gray-200 bg-white p-2 text-sm text-gray-700 file:mr-4 file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-brand-700 hover:file:bg-brand-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:file:bg-brand-500/20 dark:file:text-brand-300">
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-gray-100 bg-gray-50/60 px-6 py-4 dark:border-gray-800 dark:bg-white/[0.02]">
                    <button type="button" onclick="closeUserModal()"
                        class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="rounded-xl bg-brand-500 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-600 cursor-pointer">
                        Simpan Data User
                    </button>
                </div>
            </form>
        </div>
    </div>
    </div>
@endsection

@section('scripts')
<script>
    const userRoutes = {
        list: "{{ route('users.get') }}",
        store: "{{ route('users.store') }}",
        base: "{{ url('/users') }}",
    };

    const jabatanLabels = @json($jabatanOptions);
    const standardDepts = @json($departments);
    const standardDivs = @json($divisions);

    const userBagianCache = $('#bagian option').map(function() {
        return {
            value: $(this).attr('value') || '',
            text: $(this).text().trim(),
            deptName: String($(this).data('dept-name') || '').trim().toLowerCase()
        };
    }).get();

    function filterUserBagianOptions(preferredVal = null) {
        const deptVal = ($('#departemen').val() || '').trim().toLowerCase();
        const $bagianSelect = $('#bagian');
        const targetVal = preferredVal !== null ? preferredVal : ($bagianSelect.val() || '');
        $bagianSelect.empty();

        let hasTarget = false;
        userBagianCache.forEach(function(item) {
            if (item.value === '') {
                $bagianSelect.append($('<option>', { value: '', text: item.text }));
                return;
            }
            const matches = !deptVal || item.deptName === '' || item.deptName === deptVal;
            if (matches) {
                $bagianSelect.append($('<option>', { value: item.value, text: item.text }));
                if (item.value === targetVal) hasTarget = true;
            }
        });

        $bagianSelect.val(hasTarget ? targetVal : '');
    }

    let allUsers = [];
    let usersPage = 1;
    const USERS_PER_PAGE = 15;
    let imsChipActive = false;

    function escHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function findCaseInsensitiveMatch(options, value) {
        const clean = String(value ?? '').trim().toLowerCase();
        if (!clean) return '';
        const found = options.find(opt => String(opt).trim().toLowerCase() === clean);
        return found || '';
    }

    function updateUserSummary(users) {
        const total = users.length;
        const adminCount = users.filter(u => String(u.role || '').toLowerCase() === 'admin').length;
        const spvCount = users.filter(u => String(u.jabatan || '').trim().toLowerCase() === 'supervisor').length;
        const dhCount = users.filter(u => String(u.jabatan || '').trim().toLowerCase() === 'dept_head').length;
        const imsCount = users.filter(u => {
            const j = String(u.jabatan || '').trim().toLowerCase();
            const d = String(u.departemen || '').trim().toUpperCase();
            return j === 'dc_center' || d === 'IMS';
        }).length;

        $('#sumTotalUsers').text(total);
        $('#sumAdminUsers').text(adminCount);
        $('#sumSpvUsers').text(spvCount);
        $('#sumDhUsers').text(dhCount);
        $('#sumImsUsers').text(imsCount);
    }

    function renderUsersPagination(page, totalPages, totalItems, startIdx, endIdx) {
        const $target = $('#userPagination');
        if (totalItems === 0) {
            $target.html('<span>Menampilkan 0 data</span><div></div>');
            return;
        }
        let buttons = '';
        buttons += `<button type="button" data-users-page="${page - 1}" ${page <= 1 ? 'disabled' : ''} class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">Prev</button>`;

        const startPage = Math.max(1, page - 2);
        const endPage = Math.min(totalPages, page + 2);
        if (startPage > 1) {
            buttons += `<button type="button" data-users-page="1" class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">1</button>`;
            if (startPage > 2) buttons += '<span class="px-1 text-gray-400">...</span>';
        }
        for (let p = startPage; p <= endPage; p++) {
            const activeCls = p === page
                ? 'border-brand-500 bg-brand-500 text-white'
                : 'border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800';
            buttons += `<button type="button" data-users-page="${p}" class="rounded-lg border px-2.5 py-1 text-xs font-semibold ${activeCls} cursor-pointer">${p}</button>`;
        }
        if (endPage < totalPages) {
            if (endPage < totalPages - 1) buttons += '<span class="px-1 text-gray-400">...</span>';
            buttons += `<button type="button" data-users-page="${totalPages}" class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">${totalPages}</button>`;
        }
        buttons += `<button type="button" data-users-page="${page + 1}" ${page >= totalPages ? 'disabled' : ''} class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">Next</button>`;

        $target.html(`<span>Menampilkan ${startIdx + 1} - ${endIdx} dari ${totalItems} user</span><div class="flex flex-wrap items-center gap-1">${buttons}</div>`);
    }

    function renderUsersTable() {
        const keyword = ($('#userSearch').val() || '').trim().toLowerCase();
        const deptFilter = ($('#userDeptFilter').val() || '').trim().toLowerCase();
        const divFilter = ($('#userDivFilter').val() || '').trim().toLowerCase();
        const jabatanFilter = ($('#userJabatanFilter').val() || '').trim().toLowerCase();
        const roleFilter = ($('#userRoleFilter').val() || '').trim().toLowerCase();

        const filtered = allUsers.filter(function(u) {
            const uDept = String(u.departemen || '').trim().toLowerCase();
            const uDiv = String(u.bagian || '').trim().toLowerCase();
            const uJab = String(u.jabatan || '').trim().toLowerCase();
            const uRole = String(u.role || '').trim().toLowerCase();

            if (imsChipActive && !(uJab === 'dc_center' || uDept === 'ims')) return false;
            if (deptFilter && uDept !== deptFilter) return false;
            if (divFilter && uDiv !== divFilter) return false;
            if (jabatanFilter && uJab !== jabatanFilter) return false;
            if (roleFilter && uRole !== roleFilter) return false;

            if (keyword !== '') {
                const jabLabel = jabatanLabels[uJab] || u.jabatan || '';
                const hay = [u.nama_lengkap, u.username, u.email, u.nik, u.departemen, u.bagian, u.jabatan, jabLabel, u.role]
                    .join(' ')
                    .toLowerCase();
                if (hay.indexOf(keyword) === -1) return false;
            }
            return true;
        });

        const total = filtered.length;
        const totalPages = Math.max(1, Math.ceil(total / USERS_PER_PAGE));
        if (usersPage > totalPages) usersPage = totalPages;
        if (usersPage < 1) usersPage = 1;

        const start = (usersPage - 1) * USERS_PER_PAGE;
        const end = Math.min(start + USERS_PER_PAGE, total);
        const pageRows = filtered.slice(start, end);

        const $tbody = $('#userTableBody');
        if (pageRows.length === 0) {
            $tbody.html('<tr><td colspan="7" class="px-4 py-10 text-center text-sm text-gray-400">Tidak ada data user yang sesuai filter.</td></tr>');
        } else {
            const html = pageRows.map(function(u, idx) {
                const displayName = u.nama_lengkap || u.username || '-';
                const initials = String(displayName).trim().substring(0, 2).toUpperCase();
                const avatarHtml = u.image
                    ? `<img src="/uploads/users/${escHtml(u.image)}" alt="${escHtml(displayName)}" class="h-9 w-9 shrink-0 rounded-full object-cover border border-gray-200 dark:border-gray-700">`
                    : `<span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-bold text-brand-600 dark:bg-brand-500/20 dark:text-brand-400">${escHtml(initials)}</span>`;

                const isStdDept = findCaseInsensitiveMatch(standardDepts, u.departemen) !== '';
                const isStdDiv = findCaseInsensitiveMatch(standardDivs, u.bagian) !== '';
                const legacyTag = (!isStdDept || !isStdDiv)
                    ? `<span class="ml-1.5 inline-flex rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-semibold text-amber-700 dark:bg-amber-500/15 dark:text-amber-300" title="Perlu disamakan dengan master IMS">Non-Standar</span>`
                    : '';

                const jabKey = String(u.jabatan || '').trim().toLowerCase();
                const jabText = jabatanLabels[jabKey] || (u.jabatan ? u.jabatan.replace(/_/g, ' ').toUpperCase() : '-');

                const isAdmin = String(u.role || '').toLowerCase() === 'admin';
                const roleBadge = isAdmin
                    ? '<span class="inline-flex rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-semibold uppercase text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">Admin</span>'
                    : '<span class="inline-flex rounded-full bg-gray-100 px-2.5 py-0.5 text-[11px] font-semibold uppercase text-gray-600 dark:bg-gray-800 dark:text-gray-300">User</span>';

                return `
                    <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">${start + idx + 1}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                ${avatarHtml}
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-gray-900 dark:text-white">${escHtml(displayName)}</p>
                                    <p class="truncate text-xs text-gray-500 dark:text-gray-400">@${escHtml(u.username)} &bull; ${escHtml(u.email)}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3 font-medium text-gray-700 dark:text-gray-300 whitespace-nowrap">${escHtml(u.nik || '-')}</td>
                        <td class="px-4 py-3">
                            <p class="font-semibold text-gray-900 dark:text-white">${escHtml(u.departemen || '-')}${legacyTag}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">${escHtml(u.bagian || '-')}</p>
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-lg border border-gray-200 bg-gray-50 px-2.5 py-1 text-xs font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                                ${escHtml(jabText)}
                            </span>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">${roleBadge}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button" onclick="openUserModal('edit', ${u.id})"
                                    class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800 cursor-pointer">
                                    Edit
                                </button>
                                <button type="button" onclick="deleteUser(${u.id})"
                                    class="rounded-lg border border-red-200 px-2.5 py-1 text-xs font-medium text-red-600 hover:bg-red-50 dark:border-red-500/30 dark:text-red-400 cursor-pointer">
                                    Delete
                                </button>
                            </div>
                        </td>
                    </tr>`;
            }).join('');
            $tbody.html(html);
        }

        renderUsersPagination(usersPage, totalPages, total, start, end);
    }

    function loadUsers(resetPage = true) {
        if (resetPage) usersPage = 1;
        $('#userTableBody').html('<tr><td colspan="7" class="px-4 py-10 text-center text-sm text-gray-400">Memuat data user...</td></tr>');
        $.get(userRoutes.list)
            .done(function(res) {
                allUsers = Array.isArray(res) ? res : (res.data || []);
                updateUserSummary(allUsers);
                renderUsersTable();
            })
            .fail(function() {
                $('#userTableBody').html('<tr><td colspan="7" class="px-4 py-10 text-center text-sm text-red-500">Gagal memuat data user.</td></tr>');
            });
    }

    function openUserModal(mode, id = null) {
        $('#userForm')[0].reset();
        $('#userId').val('');
        $('#legacyDeptHint').addClass('hidden').text('');
        $('#legacyBagianHint').addClass('hidden').text('');

        if (mode === 'create') {
            $('#modalTitle').text('Tambah User Baru');
            $('#password').prop('required', true);
            $('#passwordReqStar').removeClass('hidden');
            $('#passwordHelp').addClass('hidden');
            filterUserBagianOptions('');
            $('#userModal').removeClass('hidden').addClass('flex');
            return;
        }

        $('#modalTitle').text('Edit Data User');
        $('#password').prop('required', false);
        $('#passwordReqStar').addClass('hidden');
        $('#passwordHelp').removeClass('hidden');

        $.get(`${userRoutes.base}/${id}/edit`)
            .done(function(user) {
                $('#userId').val(user.id);
                $('#nama_lengkap').val(user.nama_lengkap || '');
                $('#username').val(user.username || '');
                $('#email').val(user.email || '');
                $('#role').val(user.role || 'user');
                $('#nik').val(user.nik || '');

                const jabKey = String(user.jabatan || '').trim().toLowerCase();
                if (jabKey && $(`#jabatan option[value="${jabKey}"]`).length) {
                    $('#jabatan').val(jabKey);
                }

                const matchedDept = findCaseInsensitiveMatch(standardDepts, user.departemen);
                if (matchedDept) {
                    $('#departemen').val(matchedDept);
                } else {
                    $('#departemen').val('');
                    if (user.departemen) {
                        $('#legacyDeptHint').removeClass('hidden').text(`Data lama: "${user.departemen}" — silakan pilih Dept standar IMS.`);
                    }
                }

                const matchedDiv = findCaseInsensitiveMatch(standardDivs, user.bagian);
                filterUserBagianOptions(matchedDiv);
                if (!matchedDiv && user.bagian) {
                    $('#legacyBagianHint').removeClass('hidden').text(`Data lama: "${user.bagian}" — silakan pilih Divisi/Bagian standar IMS.`);
                }

                $('#userModal').removeClass('hidden').addClass('flex');
            })
            .fail(function() {
                Swal.fire({ icon: 'error', title: 'Gagal', text: 'Tidak dapat mengambil detail user.' });
            });
    }

    function closeUserModal() {
        $('#userModal').addClass('hidden').removeClass('flex');
    }

    function deleteUser(id) {
        const target = allUsers.find(u => u.id === id);
        const label = target ? (target.nama_lengkap || target.username) : 'user ini';

        Swal.fire({
            title: 'Hapus user?',
            text: `Akun "${label}" akan dihapus permanen.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d32f2f',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (!result.isConfirmed) return;

            $.ajax({
                url: `${userRoutes.base}/${id}`,
                method: 'DELETE',
                success: function(res) {
                    Swal.fire({ icon: 'success', title: 'Terhapus', text: res.success || 'User berhasil dihapus.' });
                    loadUsers(false);
                },
                error: function(xhr) {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: xhr.responseJSON?.message || 'Gagal menghapus user.' });
                }
            });
        });
    }

    $(document).ready(function() {
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        loadUsers(true);

        $('#departemen').on('change', function() {
            filterUserBagianOptions();
        });

        $('#userSearch').on('input', function() {
            usersPage = 1;
            renderUsersTable();
        });

        $('#userDeptFilter, #userDivFilter, #userJabatanFilter, #userRoleFilter').on('change', function() {
            imsChipActive = false;
            usersPage = 1;
            renderUsersTable();
        });

        $('#refreshUsersBtn').on('click', function() {
            loadUsers(false);
        });

        $('#resetUserFilterBtn, [data-kpi-reset]').on('click', function() {
            imsChipActive = false;
            $('#userSearch, #userDeptFilter, #userDivFilter, #userJabatanFilter, #userRoleFilter').val('');
            usersPage = 1;
            renderUsersTable();
        });

        $('[data-role-chip]').on('click', function() {
            imsChipActive = false;
            $('#userJabatanFilter').val('');
            $('#userRoleFilter').val($(this).data('role-chip'));
            usersPage = 1;
            renderUsersTable();
        });

        $('[data-jabatan-chip]').on('click', function() {
            imsChipActive = false;
            $('#userRoleFilter').val('');
            $('#userJabatanFilter').val($(this).data('jabatan-chip'));
            usersPage = 1;
            renderUsersTable();
        });

        $('[data-ims-chip]').on('click', function() {
            $('#userDeptFilter, #userDivFilter, #userJabatanFilter, #userRoleFilter').val('');
            imsChipActive = true;
            usersPage = 1;
            renderUsersTable();
        });

        $(document).on('click', '[data-users-page]', function() {
            const p = parseInt($(this).data('users-page'), 10);
            if (!isNaN(p) && p >= 1) {
                usersPage = p;
                renderUsersTable();
            }
        });

        $('#userForm').on('submit', function(e) {
            e.preventDefault();
            const id = $('#userId').val();
            const url = id ? `${userRoutes.base}/${id}` : userRoutes.store;
            const formData = new FormData(this);

            Swal.fire({
                title: 'Menyimpan...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.ajax({
                url: url,
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(res) {
                    closeUserModal();
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: res.success || 'Data user tersimpan.' });
                    loadUsers(false);
                },
                error: function(xhr) {
                    let htmlMsg = xhr.responseJSON?.message || 'Gagal menyimpan data user.';
                    const errors = xhr.responseJSON?.errors;
                    if (errors) {
                        htmlMsg = '<ul class="text-left text-sm list-disc pl-5 space-y-1">' +
                            Object.values(errors).flat().map(msg => `<li>${escHtml(msg)}</li>`).join('') +
                            '</ul>';
                    }
                    Swal.fire({ icon: 'error', title: 'Validasi Gagal', html: htmlMsg });
                }
            });
        });
    });
</script>
@endsection
