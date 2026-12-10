@extends('layouts.app')

@section('title', 'Master Approval Workflow')

@section('content')
    <div class="mx-auto max-w-[1440px] px-6 py-8">
    <!-- Page Header & Breadcrumb -->
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Master Approval Workflow</h1>
            <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">
                Plotting user approver universal (SPV, DH, MR, FM, DC Center) berdasarkan Modul, Departemen, dan Divisi / Bagian
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <nav aria-label="Breadcrumb" class="hidden sm:block mr-1">
                <ol class="flex items-center gap-1.5 text-sm">
                    <li><a href="{{ route('dashboard.index') }}" class="text-gray-500 hover:text-gray-700 dark:text-gray-400">Main-BAS</a></li>
                    <li class="text-gray-400">/</li>
                    <li class="font-medium text-gray-800 dark:text-white/90">Master Approval</li>
                </ol>
            </nav>

            <button type="button" onclick="openSimulatorModal()"
                class="inline-flex items-center gap-2 rounded-xl border border-brand-200 bg-brand-50 px-4 py-2.5 text-sm font-semibold text-brand-700 transition-colors hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300 cursor-pointer">
                <x-heroicon-o-magnifying-glass class="h-4 w-4" />
                Simulasi / Cek Approver
            </button>

            <button type="button" onclick="openWorkflowModal('create')"
                class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-theme-xs transition-colors hover:bg-brand-600 cursor-pointer">
                <x-heroicon-o-plus class="h-4 w-4" />
                Tambah Plotting
            </button>
        </div>
    </div>

    <!-- Info Banner -->
    <div class="mb-6 rounded-2xl border border-brand-200/70 bg-brand-50/50 px-4 py-3 text-xs text-brand-800 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-200">
        <strong>Aturan Resolusi:</strong> Jika suatu kombinasi Modul, Role, Dept, &amp; Divisi memiliki plotting aktif di sini (termasuk <em>Universal / All Dept / All Div</em>), sistem memprioritaskan user yang diplotting. Jika belum diplotting, sistem otomatis fallback ke kecocokan profil User (Jabatan + Dept + Divisi).
    </div>

    <!-- Summary KPI Chips -->
    <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        <button type="button" data-wf-reset
            class="rounded-2xl border border-gray-200 bg-white p-4 text-left shadow-theme-xs transition hover:border-brand-300 dark:border-gray-800 dark:bg-white/[0.03] cursor-pointer">
            <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Plotting</span>
            <p id="sumAllPlots" class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">0</p>
        </button>

        <button type="button" data-wf-role-chip="SPV"
            class="rounded-2xl border border-gray-200 bg-white p-4 text-left shadow-theme-xs transition hover:border-amber-300 dark:border-gray-800 dark:bg-white/[0.03] cursor-pointer">
            <span class="text-xs font-medium text-amber-600 dark:text-amber-400">SPV</span>
            <p id="sumSpvPlots" class="mt-1 text-2xl font-bold text-amber-600 dark:text-amber-400">0</p>
        </button>

        <button type="button" data-wf-role-chip="DH"
            class="rounded-2xl border border-gray-200 bg-white p-4 text-left shadow-theme-xs transition hover:border-blue-300 dark:border-gray-800 dark:bg-white/[0.03] cursor-pointer">
            <span class="text-xs font-medium text-blue-600 dark:text-blue-400">DH (Dept Head)</span>
            <p id="sumDhPlots" class="mt-1 text-2xl font-bold text-blue-600 dark:text-blue-400">0</p>
        </button>

        <button type="button" data-wf-mr-fm-chip
            class="rounded-2xl border border-gray-200 bg-white p-4 text-left shadow-theme-xs transition hover:border-purple-300 dark:border-gray-800 dark:bg-white/[0.03] cursor-pointer">
            <span class="text-xs font-medium text-purple-600 dark:text-purple-400">MR &amp; FM</span>
            <p id="sumMrFmPlots" class="mt-1 text-2xl font-bold text-purple-600 dark:text-purple-400">0</p>
        </button>

        <button type="button" data-wf-role-chip="DC Center"
            class="rounded-2xl border border-gray-200 bg-white p-4 text-left shadow-theme-xs transition hover:border-emerald-300 dark:border-gray-800 dark:bg-white/[0.03] cursor-pointer">
            <span class="text-xs font-medium text-emerald-600 dark:text-emerald-400">DC Center</span>
            <p id="sumDcPlots" class="mt-1 text-2xl font-bold text-emerald-600 dark:text-emerald-400">0</p>
        </button>
    </div>

    <!-- Filter Bar Card -->
    <div class="mb-6 rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <input type="text" id="plotSearch" placeholder="Cari User / Dept / Divisi / Catatan..."
                class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white">

            <select id="plotModuleFilter"
                class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                <option value="">Semua Modul</option>
                @foreach ($modules as $modKey => $modLabel)
                    <option value="{{ $modKey }}">{{ $modLabel }}</option>
                @endforeach
            </select>

            <select id="plotRoleFilter"
                class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                <option value="">Semua Approval Role</option>
                @foreach ($roles as $r)
                    <option value="{{ $r }}">{{ $r }}</option>
                @endforeach
            </select>

            <select id="plotDeptFilter"
                class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                <option value="">Semua Filter Dept</option>
                <option value="ALL">ALL (Semua Departemen)</option>
                @foreach ($departments as $dept)
                    <option value="{{ $dept }}">{{ $dept }}</option>
                @endforeach
            </select>

            <select id="plotDivFilter"
                class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                <option value="">Semua Filter Divisi</option>
                <option value="ALL">ALL (Semua Divisi / Bagian)</option>
                @foreach ($divisions as $div)
                    <option value="{{ $div }}">{{ $div }}</option>
                @endforeach
            </select>

            <div class="flex items-center gap-2">
                <button type="button" id="refreshPlotsBtn"
                    class="flex-1 rounded-xl bg-brand-500 px-3.5 py-2 text-sm font-semibold text-white hover:bg-brand-600 cursor-pointer">
                    Refresh
                </button>
                <button type="button" id="resetPlotFilterBtn"
                    class="rounded-xl border border-gray-200 px-3.5 py-2 text-sm font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">
                    Reset
                </button>
            </div>
        </div>
    </div>

    <!-- Plain Tailwind Table -->
    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="overflow-x-auto">
            <table id="workflowTable" class="w-full text-left text-sm">
                <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-500 dark:bg-white/[0.02] dark:text-gray-400">
                    <tr>
                        <th class="px-4 py-3">No</th>
                        <th class="px-4 py-3">Modul</th>
                        <th class="px-4 py-3">Approval Role</th>
                        <th class="px-4 py-3">Cakupan Dept &amp; Divisi</th>
                        <th class="px-4 py-3">User Approver</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Catatan</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody id="workflowTableBody" class="divide-y divide-gray-100 dark:divide-gray-800">
                    <tr>
                        <td colspan="8" class="px-4 py-10 text-center text-sm text-gray-400">Memuat data Master Approval...</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div id="workflowPagination" class="mt-4 flex flex-col items-center justify-between gap-3 border-t border-gray-100 pt-4 text-xs text-gray-500 sm:flex-row dark:border-gray-800 dark:text-gray-400"></div>
    </div>

    <!-- Modal: Add / Edit Plotting -->
    <div id="workflowModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/60 p-4 backdrop-blur-sm">
        <div class="w-full max-w-2xl overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
            <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                <div>
                    <h3 id="workflowModalTitle" class="text-base font-bold text-gray-900 dark:text-white">Tambah Plotting Approver</h3>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Pilih Modul, Role Approval, Cakupan Dept/Divisi (bisa ALL), dan User Approver.</p>
                </div>
                <button type="button" onclick="closeWorkflowModal()"
                    class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-gray-800 cursor-pointer">
                    <x-heroicon-o-x-mark class="h-5 w-5" />
                </button>
            </div>

            <form id="workflowForm">
                @csrf
                <input type="hidden" id="wfMethod" name="_method" value="POST">

                <div class="custom-scrollbar max-h-[72vh] space-y-4 overflow-y-auto p-6">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="wf_module" class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">
                                Modul <span class="text-red-500">*</span>
                            </label>
                            <select name="module" id="wf_module" required
                                class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                @foreach ($modules as $modKey => $modLabel)
                                    <option value="{{ $modKey }}">{{ $modLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="wf_approval_role" class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">
                                Approval Role <span class="text-red-500">*</span>
                            </label>
                            <select name="approval_role" id="wf_approval_role" required
                                class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                @foreach ($roles as $r)
                                    <option value="{{ $r }}">{{ $r }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="wf_dept" class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">
                                Departemen (Dept) <span class="text-red-500">*</span>
                            </label>
                            <select name="dept" id="wf_dept" required
                                class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                <option value="ALL">ALL — Semua Departemen</option>
                                @foreach ($departments as $dept)
                                    <option value="{{ $dept }}">{{ $dept }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="wf_div" class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">
                                Divisi / Bagian <span class="text-red-500">*</span>
                            </label>
                            <select name="div" id="wf_div" required
                                class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                <option value="ALL">ALL — Semua Divisi / Bagian</option>
                                @foreach ($divisions as $div)
                                    <option value="{{ $div }}">{{ $div }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="wf_user_id" class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">
                            User Approver <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="userSelectSearch" placeholder="Ketik nama / username / dept untuk memfilter daftar user..."
                            class="mb-2 w-full rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2 text-xs text-gray-800 placeholder:text-gray-400 focus:border-brand-400 focus:bg-white focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <select name="user_id" id="wf_user_id" required
                            class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="">-- Pilih User Approver --</option>
                            @foreach ($users as $u)
                                @php
                                    $uLabel = ($u->nama_lengkap ?: $u->username) . ' (@' . $u->username . ') — ' . ($u->departemen ?: '-') . ' / ' . ($u->bagian ?: '-');
                                @endphp
                                <option value="{{ $u->id }}" data-search="{{ strtolower($uLabel . ' ' . ($u->nik ?? '') . ' ' . ($u->jabatan ?? '')) }}">
                                    {{ $uLabel }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="wf_notes" class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">
                                Catatan / Keterangan (Opsional)
                            </label>
                            <input type="text" name="notes" id="wf_notes" maxlength="255"
                                placeholder="Misal: Backup approver jika SPV cuti"
                                class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </div>

                        <div class="flex items-end pb-1">
                            <label class="inline-flex cursor-pointer items-center gap-2.5 rounded-xl border border-gray-200 px-3.5 py-2 text-sm font-medium text-gray-700 dark:border-gray-700 dark:text-gray-200">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" id="wf_is_active" value="1" checked
                                    class="h-4 w-4 rounded text-brand-500 focus:ring-brand-500">
                                <span>Plotting Aktif</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-gray-100 bg-gray-50/60 px-6 py-4 dark:border-gray-800 dark:bg-white/[0.02]">
                    <button type="button" onclick="closeWorkflowModal()"
                        class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="rounded-xl bg-brand-500 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-600 cursor-pointer">
                        Simpan Plotting
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Simulasi / Cek Approver -->
    <div id="simulatorModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/60 p-4 backdrop-blur-sm">
        <div class="w-full max-w-3xl overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
            <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Simulasi &amp; Cek Target Approver</h3>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Uji kombinasi Modul, Dept, &amp; Divisi untuk melihat siapa saja user yang berhak approve.</p>
                </div>
                <button type="button" onclick="closeSimulatorModal()"
                    class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-gray-800 cursor-pointer">
                    <x-heroicon-o-x-mark class="h-5 w-5" />
                </button>
            </div>

            <div class="space-y-4 p-6">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label for="sim_module" class="mb-1 block text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">Modul</label>
                        <select id="sim_module"
                            class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            @foreach ($modules as $modKey => $modLabel)
                                @if ($modKey !== 'ALL')
                                    <option value="{{ $modKey }}" {{ $modKey === 'document_control' ? 'selected' : '' }}>{{ $modLabel }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="sim_dept" class="mb-1 block text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">Departemen</label>
                        <select id="sim_dept"
                            class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            @foreach ($departments as $dept)
                                <option value="{{ $dept }}">{{ $dept }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="sim_div" class="mb-1 block text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">Divisi / Bagian</label>
                        <select id="sim_div"
                            class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            @foreach ($divisions as $div)
                                <option value="{{ $div }}">{{ $div }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div id="simulatorResults" class="custom-scrollbar max-h-[55vh] space-y-2.5 overflow-y-auto">
                    <p class="py-6 text-center text-sm text-gray-400">Memuat hasil simulasi...</p>
                </div>
            </div>
        </div>
    </div>
    </div>
@endsection

@push('scripts')
<script>
    const wfRoutes = {
        data: "{{ route('approval-workflows.data') }}",
        store: "{{ route('approval-workflows.store') }}",
        preview: "{{ route('approval-workflows.resolve-preview') }}",
    };

    const userSelectCache = $('#wf_user_id option').map(function() {
        return {
            value: $(this).attr('value') || '',
            text: $(this).text().trim(),
            search: $(this).data('search') || ''
        };
    }).get();

    let allWorkflowRows = [];
    let workflowMap = {};
    let wfPage = 1;
    const WF_PER_PAGE = 15;
    let wfMrFmChipActive = false;
    let isWorkflowEditMode = false;

    function escHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function updateSummary(summary) {
        if (!summary) return;
        $('#sumAllPlots').text(summary.total ?? 0);
        $('#sumSpvPlots').text(summary.spv ?? 0);
        $('#sumDhPlots').text(summary.dh ?? 0);
        $('#sumMrFmPlots').text(summary.mr_fm ?? 0);
        $('#sumDcPlots').text(summary.dc_center ?? 0);
    }

    function renderPagination(page, totalPages, totalItems, startIdx, endIdx) {
        const $target = $('#workflowPagination');
        if (totalItems === 0) {
            $target.html('<span>Menampilkan 0 plotting</span><div></div>');
            return;
        }
        let buttons = '';
        buttons += `<button type="button" data-wf-page="${page - 1}" ${page <= 1 ? 'disabled' : ''} class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">Prev</button>`;

        const startPage = Math.max(1, page - 2);
        const endPage = Math.min(totalPages, page + 2);
        if (startPage > 1) {
            buttons += `<button type="button" data-wf-page="1" class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">1</button>`;
            if (startPage > 2) buttons += '<span class="px-1 text-gray-400">...</span>';
        }
        for (let p = startPage; p <= endPage; p++) {
            const activeCls = p === page
                ? 'border-brand-500 bg-brand-500 text-white'
                : 'border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800';
            buttons += `<button type="button" data-wf-page="${p}" class="rounded-lg border px-2.5 py-1 text-xs font-semibold ${activeCls} cursor-pointer">${p}</button>`;
        }
        if (endPage < totalPages) {
            if (endPage < totalPages - 1) buttons += '<span class="px-1 text-gray-400">...</span>';
            buttons += `<button type="button" data-wf-page="${totalPages}" class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">${totalPages}</button>`;
        }
        buttons += `<button type="button" data-wf-page="${page + 1}" ${page >= totalPages ? 'disabled' : ''} class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">Next</button>`;

        $target.html(`<span>Menampilkan ${startIdx + 1} - ${endIdx} dari ${totalItems} plotting</span><div class="flex flex-wrap items-center gap-1">${buttons}</div>`);
    }

    function renderWorkflowTable() {
        const keyword = ($('#plotSearch').val() || '').trim().toLowerCase();
        const modFilter = ($('#plotModuleFilter').val() || '').trim();
        const roleFilter = ($('#plotRoleFilter').val() || '').trim();
        const deptFilter = ($('#plotDeptFilter').val() || '').trim().toLowerCase();
        const divFilter = ($('#plotDivFilter').val() || '').trim().toLowerCase();

        const filtered = allWorkflowRows.filter(function(r) {
            if (wfMrFmChipActive && !['MR', 'FM'].includes(r.approval_role)) return false;
            if (modFilter && r.module !== modFilter) return false;
            if (roleFilter && r.approval_role !== roleFilter) return false;
            if (deptFilter && String(r.dept || '').toLowerCase() !== deptFilter) return false;
            if (divFilter && String(r.div || '').toLowerCase() !== divFilter) return false;

            if (keyword !== '') {
                const hay = [
                    r.module_label,
                    r.approval_role,
                    r.dept,
                    r.div,
                    r.user_name,
                    r.user_username,
                    r.user_nik,
                    r.user_dept,
                    r.user_bagian,
                    r.notes
                ].join(' ').toLowerCase();
                if (hay.indexOf(keyword) === -1) return false;
            }
            return true;
        });

        const total = filtered.length;
        const totalPages = Math.max(1, Math.ceil(total / WF_PER_PAGE));
        if (wfPage > totalPages) wfPage = totalPages;
        if (wfPage < 1) wfPage = 1;

        const start = (wfPage - 1) * WF_PER_PAGE;
        const end = Math.min(start + WF_PER_PAGE, total);
        const pageRows = filtered.slice(start, end);

        const $tbody = $('#workflowTableBody');
        if (pageRows.length === 0) {
            $tbody.html('<tr><td colspan="8" class="px-4 py-10 text-center text-sm text-gray-400">Belum ada plotting Master Approval yang sesuai filter.</td></tr>');
        } else {
            $tbody.html(pageRows.map(function(row, idx) {
                const isUniversalMod = row.module === 'ALL';
                const modBadge = isUniversalMod
                    ? `<span class="inline-flex rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">Universal (Semua)</span>`
                    : `<span class="inline-flex rounded-full bg-gray-100 px-2.5 py-0.5 text-[11px] font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300">${escHtml(row.module_label)}</span>`;

                const deptBadge = String(row.dept).toUpperCase() === 'ALL'
                    ? `<span class="inline-flex rounded-md bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">All Dept</span>`
                    : `<span class="font-semibold text-gray-900 dark:text-white">${escHtml(row.dept)}</span>`;

                const divBadge = String(row.div).toUpperCase() === 'ALL'
                    ? `<span class="inline-flex rounded-md bg-blue-50 px-2 py-0.5 text-[11px] font-semibold text-blue-700 dark:bg-blue-500/15 dark:text-blue-300">All Divisi/Bagian</span>`
                    : `<span class="text-xs text-gray-600 dark:text-gray-300">${escHtml(row.div)}</span>`;

                const statusBtnCls = row.is_active
                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30'
                    : 'bg-gray-100 text-gray-500 border-gray-200 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-700';

                return `
                    <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">${start + idx + 1}</td>
                        <td class="px-4 py-3 whitespace-nowrap">${modBadge}</td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="inline-flex rounded-lg border border-brand-200 bg-brand-50/50 px-2.5 py-1 text-xs font-bold text-brand-700 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300">
                                ${escHtml(row.approval_role)}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap items-center gap-1.5">${deptBadge}<span class="text-gray-300 dark:text-gray-600">/</span>${divBadge}</div>
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-semibold text-gray-900 dark:text-white">${escHtml(row.user_name)}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">@${escHtml(row.user_username)} &bull; ${escHtml(row.user_dept)} / ${escHtml(row.user_bagian)}</p>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <button type="button" onclick="toggleWorkflow(${row.id})"
                                class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold ${statusBtnCls} cursor-pointer"
                                title="Klik untuk ubah status aktif/nonaktif">
                                ${row.is_active ? 'Aktif' : 'Nonaktif'}
                            </button>
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-500 dark:text-gray-400 max-w-xs truncate">${escHtml(row.notes || '-')}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button" onclick="openWorkflowModal('edit', ${row.id})"
                                    class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800 cursor-pointer">
                                    Edit
                                </button>
                                <button type="button" onclick="deleteWorkflow(${row.id})"
                                    class="rounded-lg border border-red-200 px-2.5 py-1 text-xs font-medium text-red-600 hover:bg-red-50 dark:border-red-500/30 dark:text-red-400 cursor-pointer">
                                    Delete
                                </button>
                            </div>
                        </td>
                    </tr>`;
            }).join(''));
        }

        renderPagination(wfPage, totalPages, total, start, end);
    }

    function loadWorkflows(resetPage = true) {
        if (resetPage) wfPage = 1;
        $('#workflowTableBody').html('<tr><td colspan="8" class="px-4 py-10 text-center text-sm text-gray-400">Memuat data Master Approval...</td></tr>');
        $.get(wfRoutes.data)
            .done(function(res) {
                updateSummary(res.summary);
                allWorkflowRows = res.data || [];
                workflowMap = {};
                allWorkflowRows.forEach(r => { workflowMap[r.id] = r; });
                renderWorkflowTable();
            })
            .fail(function() {
                $('#workflowTableBody').html('<tr><td colspan="8" class="px-4 py-10 text-center text-sm text-red-500">Gagal memuat data Master Approval.</td></tr>');
            });
    }

    function rebuildUserSelectOptions(filterText = '', selectedId = '') {
        const clean = filterText.trim().toLowerCase();
        const $select = $('#wf_user_id');
        const currentVal = selectedId || $select.val() || '';
        $select.empty();

        userSelectCache.forEach(function(item) {
            if (item.value === '') {
                $select.append($('<option>', { value: '', text: item.text }));
                return;
            }
            if (clean === '' || item.search.indexOf(clean) !== -1 || String(item.value) === String(currentVal)) {
                $select.append($('<option>', { value: item.value, text: item.text }));
            }
        });

        if (currentVal) $select.val(String(currentVal));
    }

    function applySmartScopeDefaults() {
        if (isWorkflowEditMode) return;
        const role = $('#wf_approval_role').val();
        if (['MR', 'FM', 'DC Center'].includes(role)) {
            $('#wf_dept').val('ALL');
            $('#wf_div').val('ALL');
        } else if (role === 'DH') {
            $('#wf_div').val('ALL');
        }
    }

    function openWorkflowModal(mode, id = null) {
        $('#workflowForm')[0].reset();
        $('#userSelectSearch').val('');
        rebuildUserSelectOptions('', '');

        if (mode === 'edit' && id && workflowMap[id]) {
            const row = workflowMap[id];
            isWorkflowEditMode = true;
            $('#workflowModalTitle').text('Edit Plotting Approver');
            $('#workflowForm').attr('action', row.update_url);
            $('#wfMethod').val('PUT');
            $('#wf_module').val(row.module);
            $('#wf_approval_role').val(row.approval_role);
            $('#wf_dept').val(row.dept);
            $('#wf_div').val(row.div);
            rebuildUserSelectOptions('', row.user_id);
            $('#wf_notes').val(row.notes || '');
            $('#wf_is_active').prop('checked', !!row.is_active);
        } else {
            isWorkflowEditMode = false;
            $('#workflowModalTitle').text('Tambah Plotting Approver');
            $('#workflowForm').attr('action', wfRoutes.store);
            $('#wfMethod').val('POST');
            $('#wf_module').val('ALL');
            $('#wf_approval_role').val('SPV');
            $('#wf_dept').val('ALL');
            $('#wf_div').val('ALL');
            $('#wf_is_active').prop('checked', true);
        }

        $('#workflowModal').removeClass('hidden').addClass('flex');
    }

    function closeWorkflowModal() {
        $('#workflowModal').addClass('hidden').removeClass('flex');
    }

    function toggleWorkflow(id) {
        const row = workflowMap[id];
        if (!row) return;

        $.ajax({
            url: row.toggle_url,
            method: 'PATCH',
            success: function(res) {
                loadWorkflows(false);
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
                Swal.fire({ icon: 'error', title: 'Gagal', text: xhr.responseJSON?.message || 'Tidak dapat mengubah status.' });
            }
        });
    }

    function deleteWorkflow(id) {
        const row = workflowMap[id];
        if (!row) return;

        Swal.fire({
            title: 'Hapus plotting ini?',
            text: `${row.approval_role} (${row.dept} / ${row.div}) — ${row.user_name}`,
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
                    Swal.fire({ icon: 'success', title: 'Terhapus', text: res.message || 'Plotting dihapus.' });
                    loadWorkflows(false);
                },
                error: function(xhr) {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: xhr.responseJSON?.message || 'Gagal menghapus plotting.' });
                }
            });
        });
    }

    function runSimulator() {
        $('#simulatorResults').html('<p class="py-6 text-center text-sm text-gray-400">Mencocokkan target approver...</p>');
        $.get(wfRoutes.preview, {
            module: $('#sim_module').val(),
            dept: $('#sim_dept').val(),
            div: $('#sim_div').val()
        }).done(function(res) {
            const list = res.data || [];
            if (!list.length) {
                $('#simulatorResults').html('<p class="py-6 text-center text-sm text-gray-400">Tidak ada data role.</p>');
                return;
            }
            const html = list.map(function(item) {
                const sourceBadge = item.source === 'master'
                    ? '<span class="rounded bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">Master Plotting</span>'
                    : '<span class="rounded bg-gray-100 px-2 py-0.5 text-[10px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-400">Auto Jabatan (Fallback)</span>';

                const usersHtml = (item.users || []).length
                    ? item.users.map(u => `<span class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1 text-xs font-medium text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">${escHtml(u.nama_lengkap)} <span class="text-[11px] text-gray-400">(@${escHtml(u.username)})</span></span>`).join('')
                    : '<span class="text-xs font-medium text-amber-600 dark:text-amber-400">Belum ada approver yang cocok.</span>';

                return `
                    <div class="rounded-xl border border-gray-200 bg-gray-50/70 p-3.5 dark:border-gray-800 dark:bg-white/[0.02]">
                        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="text-sm font-bold text-gray-900 dark:text-white">${escHtml(item.role)}</span>
                                <span class="ml-2 text-xs text-gray-500 dark:text-gray-400">${escHtml(item.scope)}</span>
                            </div>
                            ${sourceBadge}
                        </div>
                        <div class="flex flex-wrap gap-1.5">${usersHtml}</div>
                    </div>`;
            }).join('');
            $('#simulatorResults').html(html);
        }).fail(function() {
            $('#simulatorResults').html('<p class="py-6 text-center text-sm text-red-500">Gagal memuat simulasi.</p>');
        });
    }

    function openSimulatorModal() {
        $('#simulatorModal').removeClass('hidden').addClass('flex');
        runSimulator();
    }

    function closeSimulatorModal() {
        $('#simulatorModal').addClass('hidden').removeClass('flex');
    }

    $(document).ready(function() {
        loadWorkflows(true);

        $('#plotSearch').on('input', function() {
            wfPage = 1;
            renderWorkflowTable();
        });

        $('#plotModuleFilter, #plotRoleFilter, #plotDeptFilter, #plotDivFilter').on('change', function() {
            wfMrFmChipActive = false;
            wfPage = 1;
            renderWorkflowTable();
        });

        $('#refreshPlotsBtn').on('click', function() {
            loadWorkflows(false);
        });

        $('#resetPlotFilterBtn, [data-wf-reset]').on('click', function() {
            wfMrFmChipActive = false;
            $('#plotSearch, #plotModuleFilter, #plotRoleFilter, #plotDeptFilter, #plotDivFilter').val('');
            wfPage = 1;
            renderWorkflowTable();
        });

        $('[data-wf-role-chip]').on('click', function() {
            wfMrFmChipActive = false;
            $('#plotRoleFilter').val($(this).data('wf-role-chip'));
            wfPage = 1;
            renderWorkflowTable();
        });

        $('[data-wf-mr-fm-chip]').on('click', function() {
            $('#plotRoleFilter').val('');
            wfMrFmChipActive = true;
            wfPage = 1;
            renderWorkflowTable();
        });

        $(document).on('click', '[data-wf-page]', function() {
            const p = parseInt($(this).data('wf-page'), 10);
            if (!isNaN(p) && p >= 1) {
                wfPage = p;
                renderWorkflowTable();
            }
        });

        $('#wf_approval_role').on('change', applySmartScopeDefaults);
        $('#userSelectSearch').on('input', function() {
            rebuildUserSelectOptions($(this).val(), $('#wf_user_id').val());
        });

        $('#sim_module, #sim_dept, #sim_div').on('change', runSimulator);

        $('#workflowForm').on('submit', function(e) {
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
                    closeWorkflowModal();
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message || 'Plotting tersimpan.' });
                    loadWorkflows(false);
                },
                error: function(xhr) {
                    let htmlMsg = xhr.responseJSON?.message || 'Gagal menyimpan plotting.';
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
@endpush
