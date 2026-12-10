@extends('layouts.admin')

@section('title', 'Master Departemen & Divisi / Bagian')
@section('panel_name', 'Main-BAS Panel')
@section('panel_subtitle', 'Master Organisasi')
@section('panel_home_url', route('dashboard.index'))

@section('sidebar_menu')
    @include('ims.partials.sidebar-menu')
@endsection

@section('content')
    <!-- Page Header & Breadcrumb -->
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Master Departemen &amp; Divisi / Bagian</h1>
            <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">
                Kelola data master Departemen dan Divisi / Bagian sebagai sumber utama User Management, RFD, MLOD, dan Master Approval
            </p>
        </div>

        <nav aria-label="Breadcrumb">
            <ol class="flex items-center gap-1.5 text-sm">
                <li><a href="{{ route('dashboard.index') }}" class="text-gray-500 hover:text-gray-700 dark:text-gray-400">Main-BAS</a></li>
                <li class="text-gray-400">/</li>
                <li class="font-medium text-gray-800 dark:text-white/90">Master Dept &amp; Divisi</li>
            </ol>
        </nav>
    </div>

    <!-- 4 KPI Summary Cards -->
    <div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <button type="button" onclick="switchOrgTab('departments')"
            class="rounded-2xl border border-gray-200 bg-white p-4 text-left shadow-theme-xs transition hover:border-brand-300 dark:border-gray-800 dark:bg-white/[0.03] cursor-pointer">
            <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Departemen</span>
            <p id="sumDeptTotal" class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">0</p>
        </button>

        <button type="button" onclick="switchOrgTab('departments')"
            class="rounded-2xl border border-gray-200 bg-white p-4 text-left shadow-theme-xs transition hover:border-emerald-300 dark:border-gray-800 dark:bg-white/[0.03] cursor-pointer">
            <span class="text-xs font-medium text-emerald-600 dark:text-emerald-400">Departemen Aktif</span>
            <p id="sumDeptActive" class="mt-1 text-2xl font-bold text-emerald-600 dark:text-emerald-400">0</p>
        </button>

        <button type="button" onclick="switchOrgTab('divisions')"
            class="rounded-2xl border border-gray-200 bg-white p-4 text-left shadow-theme-xs transition hover:border-brand-300 dark:border-gray-800 dark:bg-white/[0.03] cursor-pointer">
            <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Divisi / Bagian</span>
            <p id="sumDivTotal" class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">0</p>
        </button>

        <button type="button" onclick="switchOrgTab('divisions')"
            class="rounded-2xl border border-gray-200 bg-white p-4 text-left shadow-theme-xs transition hover:border-emerald-300 dark:border-gray-800 dark:bg-white/[0.03] cursor-pointer">
            <span class="text-xs font-medium text-emerald-600 dark:text-emerald-400">Divisi / Bagian Aktif</span>
            <p id="sumDivActive" class="mt-1 text-2xl font-bold text-emerald-600 dark:text-emerald-400">0</p>
        </button>
    </div>

    <!-- Client-Side Tab Navigation -->
    <div class="mb-5 border-b border-gray-200 dark:border-gray-800">
        <nav class="flex flex-wrap gap-2" aria-label="Organization Master Tabs">
            <button type="button" data-org-tab="departments"
                class="org-tab-btn inline-flex items-center gap-2 border-b-2 border-brand-600 px-4 py-3 text-sm font-semibold text-brand-600 dark:border-brand-400 dark:text-brand-400 cursor-pointer">
                MASTER DEPARTEMEN
                <span id="badgeDeptCount" class="org-tab-badge rounded-full bg-brand-50 px-2 py-0.5 text-xs font-bold text-brand-600 dark:bg-brand-500/20 dark:text-brand-300">0</span>
            </button>
            <button type="button" data-org-tab="divisions"
                class="org-tab-btn inline-flex items-center gap-2 border-b-2 border-transparent px-4 py-3 text-sm font-semibold text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200 cursor-pointer">
                MASTER DIVISI / BAGIAN
                <span id="badgeDivCount" class="org-tab-badge rounded-full bg-gray-100 px-2 py-0.5 text-xs font-bold text-gray-600 dark:bg-gray-800 dark:text-gray-400">0</span>
            </button>
        </nav>
    </div>

    <!-- ================= TAB 1: MASTER DEPARTEMEN ================= -->
    <div id="tabPanelDept" class="org-tab-panel">
        <div class="mb-5 flex flex-col gap-3 rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs lg:flex-row lg:items-center lg:justify-between dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-wrap items-center gap-2.5">
                <input type="text" id="deptSearch" placeholder="Cari Kode / Nama Departemen..."
                    class="w-full sm:w-64 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white">

                <select id="deptStatusFilter"
                    class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    <option value="">Semua Status</option>
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>

                <button type="button" onclick="loadOrganizationData(false)"
                    class="rounded-xl border border-gray-200 px-3.5 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 cursor-pointer">
                    Refresh
                </button>
            </div>

            <button type="button" onclick="openDeptModal('create')"
                class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-600 cursor-pointer">
                <x-heroicon-o-plus class="h-4 w-4" />
                Tambah Departemen
            </button>
        </div>

        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-500 dark:bg-white/[0.02] dark:text-gray-400">
                        <tr>
                            <th class="px-4 py-3">No</th>
                            <th class="px-4 py-3">Kode</th>
                            <th class="px-4 py-3">Nama Departemen</th>
                            <th class="px-4 py-3 text-center">Divisi Terkait</th>
                            <th class="px-4 py-3 text-center">User Terdaftar</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody id="deptTableBody" class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-sm text-gray-400">Memuat data departemen...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div id="deptPagination" class="mt-4 flex flex-col items-center justify-between gap-3 border-t border-gray-100 pt-4 text-xs text-gray-500 sm:flex-row dark:border-gray-800 dark:text-gray-400"></div>
        </div>
    </div>

    <!-- ================= TAB 2: MASTER DIVISI / BAGIAN ================= -->
    <div id="tabPanelDiv" class="org-tab-panel hidden">
        <div class="mb-5 flex flex-col gap-3 rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs lg:flex-row lg:items-center lg:justify-between dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-wrap items-center gap-2.5">
                <input type="text" id="divSearch" placeholder="Cari Kode / Nama Divisi atau Bagian..."
                    class="w-full sm:w-64 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white">

                <select id="divDeptFilter"
                    class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    <option value="">Semua Departemen Induk</option>
                    <option value="GENERAL">Umum (Semua Dept)</option>
                    @foreach ($departments as $d)
                        <option value="{{ $d->id }}">{{ $d->name }}</option>
                    @endforeach
                </select>

                <select id="divStatusFilter"
                    class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    <option value="">Semua Status</option>
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>

                <button type="button" onclick="loadOrganizationData(false)"
                    class="rounded-xl border border-gray-200 px-3.5 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 cursor-pointer">
                    Refresh
                </button>
            </div>

            <button type="button" onclick="openDivModal('create')"
                class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-600 cursor-pointer">
                <x-heroicon-o-plus class="h-4 w-4" />
                Tambah Divisi / Bagian
            </button>
        </div>

        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-500 dark:bg-white/[0.02] dark:text-gray-400">
                        <tr>
                            <th class="px-4 py-3">No</th>
                            <th class="px-4 py-3">Kode</th>
                            <th class="px-4 py-3">Nama Divisi / Bagian</th>
                            <th class="px-4 py-3">Departemen Induk</th>
                            <th class="px-4 py-3 text-center">User Terdaftar</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody id="divTableBody" class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-sm text-gray-400">Memuat data divisi / bagian...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div id="divPagination" class="mt-4 flex flex-col items-center justify-between gap-3 border-t border-gray-100 pt-4 text-xs text-gray-500 sm:flex-row dark:border-gray-800 dark:text-gray-400"></div>
        </div>
    </div>

    <!-- Modal: Add / Edit Departemen -->
    <div id="deptModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/60 p-4 backdrop-blur-sm">
        <div class="w-full max-w-lg overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
            <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                <h3 id="deptModalTitle" class="text-base font-bold text-gray-900 dark:text-white">Tambah Departemen</h3>
                <button type="button" onclick="closeOrgModal('deptModal')"
                    class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-gray-800 cursor-pointer">
                    <x-heroicon-o-x-mark class="h-5 w-5" />
                </button>
            </div>

            <form id="deptForm" class="space-y-4 p-6">
                @csrf
                <input type="hidden" id="deptMethod" name="_method" value="POST">

                <div>
                    <label for="dept_code" class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">
                        Kode Departemen (Opsional)
                    </label>
                    <input type="text" name="code" id="dept_code" maxlength="20" placeholder="Contoh: ENG, PRD, WRH"
                        class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm uppercase text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                </div>

                <div>
                    <label for="dept_name" class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">
                        Nama Departemen <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="name" id="dept_name" maxlength="100" required placeholder="Contoh: Engineering"
                        class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                </div>

                <div>
                    <label class="inline-flex cursor-pointer items-center gap-2.5 rounded-xl border border-gray-200 px-3.5 py-2 text-sm font-medium text-gray-700 dark:border-gray-700 dark:text-gray-200">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" id="dept_is_active" value="1" checked
                            class="h-4 w-4 rounded text-brand-500 focus:ring-brand-500">
                        <span>Departemen Aktif</span>
                    </label>
                </div>

                <div class="flex justify-end gap-3 border-t border-gray-100 pt-4 dark:border-gray-800">
                    <button type="button" onclick="closeOrgModal('deptModal')"
                        class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="rounded-xl bg-brand-500 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-600 cursor-pointer">
                        Simpan Departemen
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Add / Edit Divisi / Bagian -->
    <div id="divModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/60 p-4 backdrop-blur-sm">
        <div class="w-full max-w-lg overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
            <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                <h3 id="divModalTitle" class="text-base font-bold text-gray-900 dark:text-white">Tambah Divisi / Bagian</h3>
                <button type="button" onclick="closeOrgModal('divModal')"
                    class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-gray-800 cursor-pointer">
                    <x-heroicon-o-x-mark class="h-5 w-5" />
                </button>
            </div>

            <form id="divForm" class="space-y-4 p-6">
                @csrf
                <input type="hidden" id="divMethod" name="_method" value="POST">

                <div>
                    <label for="div_department_id" class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">
                        Departemen Induk (Opsional)
                    </label>
                    <select name="department_id" id="div_department_id"
                        class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <option value="">Umum (Berlaku untuk Semua Departemen)</option>
                        @foreach ($departments as $d)
                            <option value="{{ $d->id }}">{{ $d->name }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-[11px] text-gray-400">Kosongkan / pilih Umum jika divisi/bagian ini bisa dipakai lintas departemen.</p>
                </div>

                <div>
                    <label for="div_code" class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">
                        Kode Divisi / Bagian (Opsional)
                    </label>
                    <input type="text" name="code" id="div_code" maxlength="20" placeholder="Contoh: TEC, MFG, KAL"
                        class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm uppercase text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                </div>

                <div>
                    <label for="div_name" class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">
                        Nama Divisi / Bagian <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="name" id="div_name" maxlength="100" required placeholder="Contoh: Technical"
                        class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                </div>

                <div>
                    <label class="inline-flex cursor-pointer items-center gap-2.5 rounded-xl border border-gray-200 px-3.5 py-2 text-sm font-medium text-gray-700 dark:border-gray-700 dark:text-gray-200">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" id="div_is_active" value="1" checked
                            class="h-4 w-4 rounded text-brand-500 focus:ring-brand-500">
                        <span>Divisi / Bagian Aktif</span>
                    </label>
                </div>

                <div class="flex justify-end gap-3 border-t border-gray-100 pt-4 dark:border-gray-800">
                    <button type="button" onclick="closeOrgModal('divModal')"
                        class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="rounded-xl bg-brand-500 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-600 cursor-pointer">
                        Simpan Divisi / Bagian
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const orgRoutes = {
        data: "{{ route('organization.data') }}",
        deptStore: "{{ route('organization.departments.store') }}",
        divStore: "{{ route('organization.divisions.store') }}",
    };

    let activeOrgTab = 'departments';
    let deptRows = [];
    let divRows = [];
    let deptMap = {};
    let divMap = {};
    let deptPage = 1;
    let divPage = 1;
    const ORG_PER_PAGE = 15;

    function escHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function switchOrgTab(tab) {
        activeOrgTab = tab;

        $('.org-tab-btn').each(function() {
            const isTarget = $(this).data('org-tab') === tab;
            $(this)
                .toggleClass('border-brand-600 text-brand-600 dark:border-brand-400 dark:text-brand-400', isTarget)
                .toggleClass('border-transparent text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200', !isTarget);
            $(this).find('.org-tab-badge')
                .toggleClass('bg-brand-50 text-brand-600 dark:bg-brand-500/20 dark:text-brand-300', isTarget)
                .toggleClass('bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400', !isTarget);
        });

        $('#tabPanelDept').toggleClass('hidden', tab !== 'departments');
        $('#tabPanelDiv').toggleClass('hidden', tab !== 'divisions');
    }

    function syncDepartmentDropdowns() {
        const currentFilterVal = $('#divDeptFilter').val() || '';
        const currentModalVal = $('#div_department_id').val() || '';

        const $filter = $('#divDeptFilter');
        $filter.empty()
            .append('<option value="">Semua Departemen Induk</option>')
            .append('<option value="GENERAL">Umum (Semua Dept)</option>');

        const $modalSelect = $('#div_department_id');
        $modalSelect.empty()
            .append('<option value="">Umum (Berlaku untuk Semua Departemen)</option>');

        deptRows.forEach(function(d) {
            const label = d.is_active ? d.name : `${d.name} (Nonaktif)`;
            $filter.append($('<option>', { value: String(d.id), text: label }));
            $modalSelect.append($('<option>', { value: String(d.id), text: label }));
        });

        $filter.val(currentFilterVal);
        $modalSelect.val(currentModalVal);
    }

    function renderOrgPagination(targetSelector, tabKey, page, totalPages, totalItems, startIdx, endIdx) {
        const $target = $(targetSelector);
        if (totalItems === 0) {
            $target.html('<span>Menampilkan 0 data</span><div></div>');
            return;
        }
        let buttons = '';
        buttons += `<button type="button" data-org-tab-target="${tabKey}" data-org-page="${page - 1}" ${page <= 1 ? 'disabled' : ''} class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">Prev</button>`;

        const startPage = Math.max(1, page - 2);
        const endPage = Math.min(totalPages, page + 2);
        if (startPage > 1) {
            buttons += `<button type="button" data-org-tab-target="${tabKey}" data-org-page="1" class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">1</button>`;
            if (startPage > 2) buttons += '<span class="px-1 text-gray-400">...</span>';
        }
        for (let p = startPage; p <= endPage; p++) {
            const activeCls = p === page
                ? 'border-brand-500 bg-brand-500 text-white'
                : 'border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800';
            buttons += `<button type="button" data-org-tab-target="${tabKey}" data-org-page="${p}" class="rounded-lg border px-2.5 py-1 text-xs font-semibold ${activeCls} cursor-pointer">${p}</button>`;
        }
        if (endPage < totalPages) {
            if (endPage < totalPages - 1) buttons += '<span class="px-1 text-gray-400">...</span>';
            buttons += `<button type="button" data-org-tab-target="${tabKey}" data-org-page="${totalPages}" class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">${totalPages}</button>`;
        }
        buttons += `<button type="button" data-org-tab-target="${tabKey}" data-org-page="${page + 1}" ${page >= totalPages ? 'disabled' : ''} class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">Next</button>`;

        $target.html(`<span>Menampilkan ${startIdx + 1} - ${endIdx} dari ${totalItems} data</span><div class="flex flex-wrap items-center gap-1">${buttons}</div>`);
    }

    function renderDeptTable() {
        const keyword = ($('#deptSearch').val() || '').trim().toLowerCase();
        const stFilter = $('#deptStatusFilter').val();

        const filtered = deptRows.filter(function(row) {
            if (stFilter !== '' && String(row.is_active ? 1 : 0) !== stFilter) return false;
            if (keyword !== '') {
                const hay = [row.code, row.name].join(' ').toLowerCase();
                if (hay.indexOf(keyword) === -1) return false;
            }
            return true;
        });

        const total = filtered.length;
        const totalPages = Math.max(1, Math.ceil(total / ORG_PER_PAGE));
        if (deptPage > totalPages) deptPage = totalPages;
        if (deptPage < 1) deptPage = 1;

        const start = (deptPage - 1) * ORG_PER_PAGE;
        const end = Math.min(start + ORG_PER_PAGE, total);
        const pageRows = filtered.slice(start, end);

        const $tbody = $('#deptTableBody');
        if (pageRows.length === 0) {
            $tbody.html('<tr><td colspan="7" class="px-4 py-10 text-center text-sm text-gray-400">Tidak ada data departemen yang sesuai filter.</td></tr>');
        } else {
            $tbody.html(pageRows.map(function(row, idx) {
                const statusCls = row.is_active
                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30'
                    : 'bg-gray-100 text-gray-500 border-gray-200 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-700';

                const codeBadge = row.code
                    ? `<span class="inline-flex rounded-md border border-gray-200 bg-gray-50 px-2 py-0.5 text-xs font-bold text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">${escHtml(row.code)}</span>`
                    : '<span class="text-xs text-gray-400">-</span>';

                return `
                    <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">${start + idx + 1}</td>
                        <td class="px-4 py-3 whitespace-nowrap">${codeBadge}</td>
                        <td class="px-4 py-3 font-semibold text-gray-900 dark:text-white">${escHtml(row.name)}</td>
                        <td class="px-4 py-3 text-center text-gray-700 dark:text-gray-300">${row.divisions_count}</td>
                        <td class="px-4 py-3 text-center text-gray-700 dark:text-gray-300">${row.users_count}</td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <button type="button" onclick="toggleOrgItem('department', ${row.id})"
                                class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold ${statusCls} cursor-pointer">
                                ${row.is_active ? 'Aktif' : 'Nonaktif'}
                            </button>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button" onclick="openDeptModal('edit', ${row.id})"
                                    class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800 cursor-pointer">
                                    Edit
                                </button>
                                <button type="button" onclick="deleteOrgItem('department', ${row.id})"
                                    class="rounded-lg border border-red-200 px-2.5 py-1 text-xs font-medium text-red-600 hover:bg-red-50 dark:border-red-500/30 dark:text-red-400 cursor-pointer">
                                    Delete
                                </button>
                            </div>
                        </td>
                    </tr>`;
            }).join(''));
        }

        renderOrgPagination('#deptPagination', 'departments', deptPage, totalPages, total, start, end);
    }

    function renderDivTable() {
        const keyword = ($('#divSearch').val() || '').trim().toLowerCase();
        const deptFilter = $('#divDeptFilter').val();
        const stFilter = $('#divStatusFilter').val();

        const filtered = divRows.filter(function(row) {
            if (deptFilter === 'GENERAL' && row.department_id !== null) return false;
            if (deptFilter && deptFilter !== 'GENERAL' && String(row.department_id || '') !== deptFilter) return false;
            if (stFilter !== '' && String(row.is_active ? 1 : 0) !== stFilter) return false;
            if (keyword !== '') {
                const hay = [row.code, row.name, row.department_name].join(' ').toLowerCase();
                if (hay.indexOf(keyword) === -1) return false;
            }
            return true;
        });

        const total = filtered.length;
        const totalPages = Math.max(1, Math.ceil(total / ORG_PER_PAGE));
        if (divPage > totalPages) divPage = totalPages;
        if (divPage < 1) divPage = 1;

        const start = (divPage - 1) * ORG_PER_PAGE;
        const end = Math.min(start + ORG_PER_PAGE, total);
        const pageRows = filtered.slice(start, end);

        const $tbody = $('#divTableBody');
        if (pageRows.length === 0) {
            $tbody.html('<tr><td colspan="7" class="px-4 py-10 text-center text-sm text-gray-400">Tidak ada data divisi / bagian yang sesuai filter.</td></tr>');
        } else {
            $tbody.html(pageRows.map(function(row, idx) {
                const statusCls = row.is_active
                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30'
                    : 'bg-gray-100 text-gray-500 border-gray-200 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-700';

                const codeBadge = row.code
                    ? `<span class="inline-flex rounded-md border border-gray-200 bg-gray-50 px-2 py-0.5 text-xs font-bold text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">${escHtml(row.code)}</span>`
                    : '<span class="text-xs text-gray-400">-</span>';

                const deptParentBadge = row.department_id
                    ? `<span class="inline-flex rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">${escHtml(row.department_name)}</span>`
                    : `<span class="inline-flex rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-semibold text-blue-700 dark:bg-blue-500/15 dark:text-blue-300">Umum (Semua Dept)</span>`;

                return `
                    <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">${start + idx + 1}</td>
                        <td class="px-4 py-3 whitespace-nowrap">${codeBadge}</td>
                        <td class="px-4 py-3 font-semibold text-gray-900 dark:text-white">${escHtml(row.name)}</td>
                        <td class="px-4 py-3 whitespace-nowrap">${deptParentBadge}</td>
                        <td class="px-4 py-3 text-center text-gray-700 dark:text-gray-300">${row.users_count}</td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <button type="button" onclick="toggleOrgItem('division', ${row.id})"
                                class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold ${statusCls} cursor-pointer">
                                ${row.is_active ? 'Aktif' : 'Nonaktif'}
                            </button>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button" onclick="openDivModal('edit', ${row.id})"
                                    class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800 cursor-pointer">
                                    Edit
                                </button>
                                <button type="button" onclick="deleteOrgItem('division', ${row.id})"
                                    class="rounded-lg border border-red-200 px-2.5 py-1 text-xs font-medium text-red-600 hover:bg-red-50 dark:border-red-500/30 dark:text-red-400 cursor-pointer">
                                    Delete
                                </button>
                            </div>
                        </td>
                    </tr>`;
            }).join(''));
        }

        renderOrgPagination('#divPagination', 'divisions', divPage, totalPages, total, start, end);
    }

    function loadOrganizationData(resetPage = true) {
        if (resetPage) {
            deptPage = 1;
            divPage = 1;
        }
        $.get(orgRoutes.data)
            .done(function(res) {
                deptRows = res.departments || [];
                divRows = res.divisions || [];
                deptMap = {};
                divMap = {};
                deptRows.forEach(r => { deptMap[r.id] = r; });
                divRows.forEach(r => { divMap[r.id] = r; });

                const sum = res.summary || {};
                $('#sumDeptTotal').text(sum.dept_total ?? deptRows.length);
                $('#sumDeptActive').text(sum.dept_active ?? 0);
                $('#sumDivTotal').text(sum.div_total ?? divRows.length);
                $('#sumDivActive').text(sum.div_active ?? 0);
                $('#badgeDeptCount').text(deptRows.length);
                $('#badgeDivCount').text(divRows.length);

                syncDepartmentDropdowns();
                renderDeptTable();
                renderDivTable();
            })
            .fail(function() {
                $('#deptTableBody').html('<tr><td colspan="7" class="px-4 py-10 text-center text-sm text-red-500">Gagal memuat data departemen.</td></tr>');
                $('#divTableBody').html('<tr><td colspan="7" class="px-4 py-10 text-center text-sm text-red-500">Gagal memuat data divisi.</td></tr>');
            });
    }

    function openDeptModal(mode, id = null) {
        const $form = $('#deptForm');
        $form[0].reset();

        if (mode === 'edit' && id && deptMap[id]) {
            const row = deptMap[id];
            $('#deptModalTitle').text('Edit Departemen');
            $form.attr('action', row.update_url);
            $('#deptMethod').val('PUT');
            $('#dept_code').val(row.code || '');
            $('#dept_name').val(row.name || '');
            $('#dept_is_active').prop('checked', !!row.is_active);
        } else {
            $('#deptModalTitle').text('Tambah Departemen');
            $form.attr('action', orgRoutes.deptStore);
            $('#deptMethod').val('POST');
            $('#dept_is_active').prop('checked', true);
        }

        $('#deptModal').removeClass('hidden').addClass('flex');
    }

    function openDivModal(mode, id = null) {
        const $form = $('#divForm');
        $form[0].reset();
        syncDepartmentDropdowns();

        if (mode === 'edit' && id && divMap[id]) {
            const row = divMap[id];
            $('#divModalTitle').text('Edit Divisi / Bagian');
            $form.attr('action', row.update_url);
            $('#divMethod').val('PUT');
            $('#div_department_id').val(row.department_id ? String(row.department_id) : '');
            $('#div_code').val(row.code || '');
            $('#div_name').val(row.name || '');
            $('#div_is_active').prop('checked', !!row.is_active);
        } else {
            $('#divModalTitle').text('Tambah Divisi / Bagian');
            $form.attr('action', orgRoutes.divStore);
            $('#divMethod').val('POST');
            $('#div_department_id').val('');
            $('#div_is_active').prop('checked', true);
        }

        $('#divModal').removeClass('hidden').addClass('flex');
    }

    function closeOrgModal(id) {
        $(`#${id}`).addClass('hidden').removeClass('flex');
    }

    function toggleOrgItem(type, id) {
        const row = type === 'department' ? deptMap[id] : divMap[id];
        if (!row) return;

        $.ajax({
            url: row.toggle_url,
            method: 'PATCH',
            success: function(res) {
                loadOrganizationData(false);
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: res.message || 'Status diperbarui',
                    showConfirmButton: false,
                    timer: 2000
                });
            },
            error: function(xhr) {
                Swal.fire({ icon: 'error', title: 'Gagal', text: xhr.responseJSON?.message || 'Gagal mengubah status.' });
            }
        });
    }

    function deleteOrgItem(type, id) {
        const row = type === 'department' ? deptMap[id] : divMap[id];
        if (!row) return;
        const labelType = type === 'department' ? 'Departemen' : 'Divisi / Bagian';

        Swal.fire({
            title: `Hapus ${labelType}?`,
            text: `${row.name} akan dihapus permanen jika tidak sedang digunakan.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d32f2f',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (!result.isConfirmed) return;

            $.ajax({
                url: row.delete_url,
                method: 'DELETE',
                success: function(res) {
                    Swal.fire({ icon: 'success', title: 'Terhapus', text: res.message || 'Data berhasil dihapus.' });
                    loadOrganizationData(false);
                },
                error: function(xhr) {
                    Swal.fire({ icon: 'error', title: 'Tidak Dapat Menghapus', text: xhr.responseJSON?.message || 'Data sedang digunakan.' });
                }
            });
        });
    }

    function bindOrgAjaxForm(formSelector, modalId) {
        $(formSelector).on('submit', function(e) {
            e.preventDefault();
            const $form = $(this);

            Swal.fire({
                title: 'Menyimpan...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.ajax({
                url: $form.attr('action'),
                method: 'POST',
                data: $form.serialize(),
                success: function(res) {
                    closeOrgModal(modalId);
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message || 'Data tersimpan.' });
                    loadOrganizationData(false);
                },
                error: function(xhr) {
                    let htmlMsg = xhr.responseJSON?.message || 'Gagal menyimpan data.';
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
    }

    $(document).ready(function() {
        loadOrganizationData(true);

        $('.org-tab-btn').on('click', function() {
            switchOrgTab($(this).data('org-tab'));
        });

        $('#deptSearch, #deptStatusFilter').on('input change', function() {
            deptPage = 1;
            renderDeptTable();
        });

        $('#divSearch, #divDeptFilter, #divStatusFilter').on('input change', function() {
            divPage = 1;
            renderDivTable();
        });

        $(document).on('click', '[data-org-page]', function() {
            const tabTarget = $(this).data('org-tab-target');
            const p = parseInt($(this).data('org-page'), 10);
            if (isNaN(p) || p < 1) return;
            if (tabTarget === 'departments') {
                deptPage = p;
                renderDeptTable();
            } else if (tabTarget === 'divisions') {
                divPage = p;
                renderDivTable();
            }
        });

        bindOrgAjaxForm('#deptForm', 'deptModal');
        bindOrgAjaxForm('#divForm', 'divModal');
    });
</script>
@endpush
