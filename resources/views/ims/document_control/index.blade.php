@extends('layouts.admin')

@section('title', 'Monitoring Data - Document Control')
@section('panel_name', 'IMS Panel')
@section('panel_subtitle', 'Document Control')
@section('panel_home_url', route('ims.dashboard'))

@section('sidebar_menu')
    @include('ims.partials.sidebar-menu')
@endsection

@section('content')
    <!-- Page Header & Breadcrumb -->
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Monitoring Data</h1>
            <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">
                Pantau progres approval pengajuan dokumen RFD secara real-time
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('ims.document-control.create') }}"
                class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-theme-xs hover:bg-brand-600">
                <x-heroicon-o-plus class="h-4 w-4" />
                Registrasi Baru
            </a>
        </div>
    </div>

    @if (session('success'))
        <div
            class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
            {{ session('success') }}
        </div>
    @endif

    <!-- Status Summary Chips -->
    <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-5">
        <button type="button" data-status-chip=""
            class="text-left rounded-xl border border-gray-200 bg-white p-3.5 shadow-theme-xs transition-colors hover:border-brand-300 dark:border-gray-800 dark:bg-white/[0.03] cursor-pointer">
            <span class="text-xs text-gray-500 dark:text-gray-400">Total RFD</span>
            <p id="sumAll" class="mt-1 text-xl font-bold text-gray-900 dark:text-white">{{ $summary['all'] }}</p>
        </button>
        <button type="button" data-status-chip="Pending"
            class="text-left rounded-xl border border-gray-200 bg-white p-3.5 shadow-theme-xs transition-colors hover:border-brand-300 dark:border-gray-800 dark:bg-white/[0.03] cursor-pointer">
            <span class="text-xs text-gray-500 dark:text-gray-400">Pending / Progress</span>
            <p id="sumPending" class="mt-1 text-xl font-bold text-brand-600 dark:text-brand-400">{{ $summary['pending'] }}
            </p>
        </button>
        <button type="button" data-status-chip="Revision"
            class="text-left rounded-xl border border-gray-200 bg-white p-3.5 shadow-theme-xs transition-colors hover:border-amber-300 dark:border-gray-800 dark:bg-white/[0.03] cursor-pointer">
            <span class="text-xs text-gray-500 dark:text-gray-400">Revision</span>
            <p id="sumRevision" class="mt-1 text-xl font-bold text-amber-600 dark:text-amber-400">{{ $summary['revision'] }}
            </p>
        </button>
        <button type="button" data-status-chip="Completed"
            class="text-left rounded-xl border border-gray-200 bg-white p-3.5 shadow-theme-xs transition-colors hover:border-emerald-300 dark:border-gray-800 dark:bg-white/[0.03] cursor-pointer">
            <span class="text-xs text-gray-500 dark:text-gray-400">Completed</span>
            <p id="sumCompleted" class="mt-1 text-xl font-bold text-emerald-600 dark:text-emerald-400">
                {{ $summary['completed'] }}</p>
        </button>
        <button type="button" data-status-chip="Rejected"
            class="text-left rounded-xl border border-gray-200 bg-white p-3.5 shadow-theme-xs transition-colors hover:border-red-300 dark:border-gray-800 dark:bg-white/[0.03] cursor-pointer">
            <span class="text-xs text-gray-500 dark:text-gray-400">Rejected</span>
            <p id="sumRejected" class="mt-1 text-xl font-bold text-red-600 dark:text-red-400">{{ $summary['rejected'] }}</p>
        </button>
    </div>

    <!-- Filter Bar -->
    <div
        class="mb-6 rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        @if (!$canViewAllDepts)
            <div class="mb-3 flex items-center gap-2 text-xs font-medium text-gray-500 dark:text-gray-400">
                <span class="rounded-full bg-brand-50 px-2.5 py-0.5 font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                    Departemen: {{ $user->departemen ?: '-' }}
                </span>
                <span>Menampilkan data pengajuan dokumen departemen Anda.</span>
            </div>
        @endif
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <input type="text" id="filterSearch" placeholder="Cari Req No / Doc No / Judul / Nama..."
                class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white {{ $canViewAllDepts ? '' : 'lg:col-span-2' }}">

            <select id="filterStatus"
                class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                <option value="">Semua Status</option>
                @foreach (['Pending', 'In Progress', 'Revision', 'Completed', 'Rejected'] as $st)
                    <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>
                        {{ $st }}</option>
                @endforeach
            </select>

            <select id="filterTypeOfDoc"
                class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                <option value="">Semua Jenis Dokumen</option>
                @foreach (config('ims.document_types', []) as $dt)
                    <option value="{{ $dt }}" {{ request('type_of_doc') === $dt ? 'selected' : '' }}>
                        {{ $dt }}</option>
                @endforeach
            </select>

            @if ($canViewAllDepts)
                <select id="filterDept"
                    class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    <option value="">Semua Departemen</option>
                    @foreach ($departments as $dp)
                        <option value="{{ $dp }}" {{ request('dept') === $dp ? 'selected' : '' }}>
                            {{ $dp }}</option>
                    @endforeach
                </select>
            @endif

            <input type="date" id="filterDateFrom" value="{{ request('date_from') }}" title="Tanggal Mulai (Req Date)"
                aria-label="Dari Tanggal"
                class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white">

            <input type="date" id="filterDateTo" value="{{ request('date_to') }}" title="Tanggal Akhir (Req Date)"
                aria-label="Sampai Tanggal"
                class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white">
        </div>

        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 pt-3 dark:border-gray-800">
            <span class="text-xs text-gray-400">Filter tanggal berdasarkan Req Date (Dari Tanggal &ndash; Sampai Tanggal).</span>
            <div class="flex items-center gap-2">
                <button type="button" id="refreshMonitoringBtn"
                    class="rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">
                    Refresh Data
                </button>
                <button type="button" id="resetFilterBtn"
                    class="rounded-xl border border-gray-200 px-3.5 py-2 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">
                    Reset Filter
                </button>
            </div>
        </div>
    </div>

    <!-- Monitoring Table -->
    <div
        class="overflow-hidden rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="overflow-x-auto">
            <table id="monitoringTable" class="w-full text-left text-sm">
                <thead
                    class="bg-gray-50 text-xs font-semibold uppercase text-gray-500 dark:bg-white/[0.02] dark:text-gray-400">
                    <tr>
                        <th class="px-3 py-3">No.</th>
                        <th class="px-4 py-3">Req No. &amp; Tanggal</th>
                        <th class="px-4 py-3">Pemohon / Dept</th>
                        <th class="px-4 py-3">Dokumen</th>
                        <th class="px-4 py-3">Jenis &amp; Req</th>
                        <th class="px-4 py-3">Approval Flow</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-center">Action</th>
                    </tr>
                </thead>
                <tbody id="monitoringTableBody" class="divide-y divide-gray-100 dark:divide-gray-800">
                    <tr>
                        <td colspan="8" class="px-4 py-10 text-center text-sm text-gray-400">Memuat data pengajuan...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div id="monitoringPagination"
            class="mt-4 flex flex-col items-center justify-between gap-3 border-t border-gray-100 pt-4 text-xs text-gray-500 sm:flex-row dark:border-gray-800 dark:text-gray-400">
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        let allMonitoringRows = [];
        let monitoringPage = 1;
        const MONITORING_PER_PAGE = 15;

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
            $('#sumAll').text(summary.all ?? 0);
            $('#sumPending').text(summary.pending ?? 0);
            $('#sumRevision').text(summary.revision ?? 0);
            $('#sumCompleted').text(summary.completed ?? 0);
            $('#sumRejected').text(summary.rejected ?? 0);
        }

        function renderPaginationHtml(page, totalPages, totalItems, startIdx, endIdx, targetAttr) {
            if (totalItems === 0) {
                return '<span>Menampilkan 0 data</span><div></div>';
            }
            let buttons = '';
            buttons +=
                `<button type="button" data-${targetAttr}-page="${page - 1}" ${page <= 1 ? 'disabled' : ''} class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">Prev</button>`;

            const startPage = Math.max(1, page - 2);
            const endPage = Math.min(totalPages, page + 2);
            if (startPage > 1) {
                buttons +=
                    `<button type="button" data-${targetAttr}-page="1" class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">1</button>`;
                if (startPage > 2) buttons += '<span class="px-1 text-gray-400">...</span>';
            }
            for (let p = startPage; p <= endPage; p++) {
                const activeCls = p === page ?
                    'border-brand-500 bg-brand-500 text-white' :
                    'border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800';
                buttons +=
                    `<button type="button" data-${targetAttr}-page="${p}" class="rounded-lg border px-2.5 py-1 text-xs font-semibold ${activeCls} cursor-pointer">${p}</button>`;
            }
            if (endPage < totalPages) {
                if (endPage < totalPages - 1) buttons += '<span class="px-1 text-gray-400">...</span>';
                buttons +=
                    `<button type="button" data-${targetAttr}-page="${totalPages}" class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">${totalPages}</button>`;
            }

            buttons +=
                `<button type="button" data-${targetAttr}-page="${page + 1}" ${page >= totalPages ? 'disabled' : ''} class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">Next</button>`;

            return `<span>Menampilkan ${startIdx + 1} - ${endIdx} dari ${totalItems} data</span><div class="flex flex-wrap items-center gap-1">${buttons}</div>`;
        }

        function renderMonitoringTable() {
            const keyword = ($('#filterSearch').val() || '').trim().toLowerCase();
            const filtered = keyword === '' ?
                allMonitoringRows :
                allMonitoringRows.filter(function(row) {
                    const hay = [
                        row.req_number,
                        row.request_date_formatted,
                        row.requester_name,
                        row.dept,
                        row.div,
                        row.doc_number,
                        row.doc_title,
                        row.type_of_doc,
                        row.type_of_req,
                        row.status,
                    ].join(' ').toLowerCase();
                    return hay.indexOf(keyword) !== -1;
                });

            const total = filtered.length;
            const totalPages = Math.max(1, Math.ceil(total / MONITORING_PER_PAGE));
            if (monitoringPage > totalPages) monitoringPage = totalPages;
            if (monitoringPage < 1) monitoringPage = 1;

            const start = (monitoringPage - 1) * MONITORING_PER_PAGE;
            const end = Math.min(start + MONITORING_PER_PAGE, total);
            const pageRows = filtered.slice(start, end);

            const $tbody = $('#monitoringTableBody');
            if (pageRows.length === 0) {
                $tbody.html(
                    '<tr><td colspan="8" class="px-4 py-10 text-center text-sm text-gray-400">Tidak ada data pengajuan yang sesuai filter.</td></tr>'
                );
            } else {
                const html = pageRows.map(function(row, index) {
                    const revText = (row.type_of_req === 'Revise' && row.revision_number) ?
                        ` (Rev. ${escHtml(row.revision_number)})` : '';

                    const pills = (row.approval_steps || []).map(function(step) {
                        const isActive = ['Pending', 'In Progress'].includes(row.status) && row
                            .current_step_order === step.step_order;
                        let cls =
                            'bg-gray-50 text-gray-500 border-gray-200 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-700';
                        if (step.status === 'Approved') {
                            cls =
                                'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30';
                        } else if (step.status === 'Revision') {
                            cls =
                                'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30';
                        } else if (step.status === 'Rejected') {
                            cls =
                                'bg-red-50 text-red-700 border-red-200 dark:bg-red-500/15 dark:text-red-300 dark:border-red-500/30';
                        } else if (isActive) {
                            cls =
                                'bg-brand-50 text-brand-700 border-brand-300 ring-1 ring-brand-400/40 dark:bg-brand-500/20 dark:text-brand-300 dark:border-brand-500/40';
                        }
                        return `<span class="rounded-md border px-1.5 py-0.5 text-[10px] font-semibold ${cls}">${escHtml(step.approver_role)}</span>`;
                    }).join('');

                    let badgeCls = 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300';
                    if (row.status === 'Completed') badgeCls =
                        'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400';
                    else if (row.status === 'Revision') badgeCls =
                        'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400';
                    else if (row.status === 'Rejected') badgeCls =
                        'bg-red-50 text-red-700 dark:bg-red-500/15 dark:text-red-400';
                    else if (row.status === 'In Progress') badgeCls =
                        'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400';

                    const actionNote = row.can_approve ?
                        `<span class="mt-1 block text-[10px] font-bold uppercase tracking-wide text-brand-600 dark:text-brand-400">Action Needed (${escHtml(row.current_step_role)})</span>` :
                        '';

                    return `
                    <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                        <td class="px-4 py-3 align-top">
                            <p class="font-semibold text-gray-900 dark:text-white">${escHtml(index + 1)}</p>
                        </td>
                        <td class="px-4 py-3 align-top">
                            <p class="font-semibold text-gray-900 dark:text-white">${escHtml(row.req_number)}</p>
                            <p class="text-xs text-gray-400">${escHtml(row.request_date_formatted)}</p>
                        </td>
                        <td class="px-4 py-3 align-top">
                            <p class="font-medium text-gray-900 dark:text-white">${escHtml(row.requester_name)}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">${escHtml(row.dept)} / ${escHtml(row.div)}</p>
                        </td>
                        <td class="px-4 py-3 align-top">
                            <p class="font-semibold text-gray-900 dark:text-white">${escHtml(row.doc_number)}</p>
                            <p class="max-w-xs truncate text-xs text-gray-500 dark:text-gray-400">${escHtml(row.doc_title)}</p>
                        </td>
                        <td class="px-4 py-3 align-top">
                            <span class="block text-xs font-semibold text-gray-800 dark:text-gray-200">${escHtml(row.type_of_doc)}</span>
                            <span class="text-[11px] text-gray-500 dark:text-gray-400">${escHtml(row.type_of_req)}${revText}</span>
                        </td>
                        <td class="px-4 py-3 align-top">
                            <div class="flex flex-wrap items-center gap-1">${pills}</div>
                        </td>
                        <td class="px-4 py-3 align-top">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ${badgeCls}">${escHtml(row.status)}</span>${actionNote}
                        </td>
                        <td class="px-4 py-3 text-center align-top">
                            <a href="${escHtml(row.show_url)}" class="inline-flex items-center gap-1 rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">Detail</a>
                        </td>
                    </tr>`;
                }).join('');
                $tbody.html(html);
            }

            $('#monitoringPagination').html(renderPaginationHtml(monitoringPage, totalPages, total, start, end,
                'monitoring'));
        }

        function loadMonitoringData(resetPage = true) {
            if (resetPage) monitoringPage = 1;
            $('#monitoringTableBody').html(
                '<tr><td colspan="8" class="px-4 py-10 text-center text-sm text-gray-400">Memuat data pengajuan...</td></tr>'
            );
            $.get("{{ route('ims.document-control.data') }}", {
                status: $('#filterStatus').val(),
                type_of_doc: $('#filterTypeOfDoc').val(),
                dept: $('#filterDept').length ? $('#filterDept').val() : '',
                date_from: $('#filterDateFrom').val(),
                date_to: $('#filterDateTo').val()
            }).done(function(res) {
                updateSummary(res.summary);
                allMonitoringRows = res.data || [];
                renderMonitoringTable();
            }).fail(function() {
                $('#monitoringTableBody').html(
                    '<tr><td colspan="8" class="px-4 py-10 text-center text-sm text-red-500">Gagal memuat data monitoring.</td></tr>'
                );
            });
        }

        $(document).ready(function() {
            loadMonitoringData(true);

            $('#filterStatus, #filterTypeOfDoc, #filterDept, #filterDateFrom, #filterDateTo').on('change', function() {
                loadMonitoringData(true);
            });

            $('#filterSearch').on('input', function() {
                monitoringPage = 1;
                renderMonitoringTable();
            });

            $('#refreshMonitoringBtn').on('click', function() {
                loadMonitoringData(false);
            });

            $('#resetFilterBtn').on('click', function() {
                $('#filterSearch, #filterStatus, #filterTypeOfDoc, #filterDept, #filterDateFrom, #filterDateTo').val('');
                loadMonitoringData(true);
            });

            $('[data-status-chip]').on('click', function() {
                $('#filterStatus').val($(this).data('status-chip'));
                loadMonitoringData(true);
            });

            $(document).on('click', '[data-monitoring-page]', function() {
                const p = parseInt($(this).data('monitoring-page'), 10);
                if (!isNaN(p) && p >= 1) {
                    monitoringPage = p;
                    renderMonitoringTable();
                }
            });
        });
    </script>
@endpush
