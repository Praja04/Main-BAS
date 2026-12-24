@extends('layouts.admin')

@section('title', 'MLOD - Master List of Documents')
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
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-xl font-bold text-gray-900 dark:text-white">MLOD (Master List of Documents)</h1>
                @if (!$canManageMlod)
                    <span
                        class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                        View &amp; Download
                    </span>
                @endif
            </div>
            <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">
                {{ $canManageMlod
                    ? 'Pengelolaan Master List Dokumen Internal, Dokumen Eksternal, dan Archive'
                    : 'Daftar Master Dokumen Internal, Dokumen Eksternal, dan Archive (Akses Lihat & Unduh)' }}
            </p>
        </div>

        <nav aria-label="Breadcrumb">
            <ol class="flex items-center gap-1.5 text-sm">
                <li><a href="{{ route('ims.dashboard') }}"
                        class="text-gray-500 hover:text-gray-700 dark:text-gray-400">IMS</a></li>
                <li class="text-gray-400">/</li>
                <li><a href="{{ route('ims.document-control.index') }}"
                        class="text-gray-500 hover:text-gray-700 dark:text-gray-400">Document Control</a></li>
                <li class="text-gray-400">/</li>
                <li class="font-medium text-gray-800 dark:text-white/90">MLOD</li>
            </ol>
        </nav>
    </div>

    <!-- Client-Side Tabs Navigation -->
    <div class="mb-6 border-b border-gray-200 dark:border-gray-800">
        <div class="flex flex-wrap gap-2">
            <button type="button" data-mlod-tab="internal"
                class="mlod-tab-btn inline-flex items-center gap-2 border-b-2 px-4 py-3 text-sm font-semibold transition-colors cursor-pointer {{ $tab === 'internal' ? 'border-brand-600 text-brand-600 dark:border-brand-400 dark:text-brand-400' : 'border-transparent text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200' }}">
                MLOD INTERNAL
                <span id="badgeInternalCount"
                    class="mlod-tab-badge rounded-full px-2 py-0.5 text-xs {{ $tab === 'internal' ? 'bg-brand-50 text-brand-600 dark:bg-brand-500/20 dark:text-brand-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">
                    {{ $internalCount }}
                </span>
            </button>

            <button type="button" data-mlod-tab="external"
                class="mlod-tab-btn inline-flex items-center gap-2 border-b-2 px-4 py-3 text-sm font-semibold transition-colors cursor-pointer {{ $tab === 'external' ? 'border-brand-600 text-brand-600 dark:border-brand-400 dark:text-brand-400' : 'border-transparent text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200' }}">
                MLOD EXTERNAL
                <span id="badgeExternalCount"
                    class="mlod-tab-badge rounded-full px-2 py-0.5 text-xs {{ $tab === 'external' ? 'bg-brand-50 text-brand-600 dark:bg-brand-500/20 dark:text-brand-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">
                    {{ $externalCount }}
                </span>
            </button>

            <button type="button" data-mlod-tab="archive"
                class="mlod-tab-btn inline-flex items-center gap-2 border-b-2 px-4 py-3 text-sm font-semibold transition-colors cursor-pointer {{ $tab === 'archive' ? 'border-brand-600 text-brand-600 dark:border-brand-400 dark:text-brand-400' : 'border-transparent text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200' }}">
                ARCHIVE
                <span id="badgeArchiveCount"
                    class="mlod-tab-badge rounded-full px-2 py-0.5 text-xs {{ $tab === 'archive' ? 'bg-brand-50 text-brand-600 dark:bg-brand-500/20 dark:text-brand-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">
                    {{ $archiveCount }}
                </span>
            </button>
        </div>
    </div>

    <!-- ================= TAB 1: MLOD INTERNAL ================= -->
    <div id="tabPanelInternal" class="mlod-tab-panel {{ $tab === 'internal' ? '' : 'hidden' }}">
        <div
            class="mb-4 rounded-xl border border-brand-200 bg-brand-50/50 px-4 py-3 text-xs font-medium text-brand-700 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-300">
            MLOD Internal ini otomatis ter-update saat akun IMS / DC Center menyetujui pengajuan dokumen di menu Registrasi
            / Monitoring Data.
        </div>

        <div
            class="mb-4 flex flex-col gap-2 rounded-2xl border border-gray-200 bg-white p-3 shadow-theme-xs lg:flex-row lg:items-center lg:justify-between xl:flex-nowrap dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-wrap items-center gap-1.5 min-w-0 flex-1 xl:flex-nowrap">
                <input type="text" id="internalSearch" placeholder="Cari Doc. Number / Title / Dept / PIC..."
                    class="w-full sm:w-52 min-w-0 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs text-gray-800 placeholder:text-gray-400 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                <select id="internalStatusFilter"
                    class="w-28 shrink-0 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    <option value="">Semua Status</option>
                    <option value="Aktif">Aktif</option>
                    <option value="Tidak Aktif">Tidak Aktif</option>
                </select>

                <!-- Multiselect Dept Dropdown -->
                <div class="relative shrink-0" id="internalDeptDropdown">
                    <button type="button" id="internalDeptToggle"
                        class="inline-flex w-32 items-center justify-between gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs text-gray-800 hover:bg-gray-50 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                        <span id="internalDeptLabel" class="truncate">Semua Dept</span>
                        <x-heroicon-o-chevron-down class="h-3.5 w-3.5 shrink-0 text-gray-400" />
                    </button>
                    <div id="internalDeptMenu"
                        class="absolute left-0 z-30 mt-1.5 hidden w-56 rounded-xl border border-gray-200 bg-white p-2 shadow-theme-lg dark:border-gray-700 dark:bg-gray-900">
                        <div
                            class="mb-1.5 flex items-center justify-between border-b border-gray-100 pb-1.5 px-1 dark:border-gray-800">
                            <button type="button" onclick="setAllInternalFilter('dept', true)"
                                class="text-[11px] font-semibold text-brand-600 hover:underline cursor-pointer">Pilih
                                Semua</button>
                            <button type="button" onclick="setAllInternalFilter('dept', false)"
                                class="text-[11px] font-medium text-gray-500 hover:text-gray-800 dark:text-gray-400 cursor-pointer">Reset</button>
                        </div>
                        <div class="custom-scrollbar max-h-48 space-y-0.5 overflow-y-auto">
                            @foreach ($internalDepts as $deptOpt)
                                <label
                                    class="flex items-center gap-2 rounded-lg px-2 py-1 text-xs text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800 cursor-pointer">
                                    <input type="checkbox" value="{{ $deptOpt }}"
                                        class="internal-dept-cb h-3.5 w-3.5 rounded border-gray-300 text-brand-500 focus:ring-brand-500"
                                        @checked(in_array(strtolower($deptOpt), array_map('strtolower', $deptFilters ?? []), true))>
                                    <span class="truncate">{{ $deptOpt }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Multiselect Divisi Dropdown -->
                <div class="relative shrink-0" id="internalDivDropdown">
                    <button type="button" id="internalDivToggle"
                        class="inline-flex w-32 items-center justify-between gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs text-gray-800 hover:bg-gray-50 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                        <span id="internalDivLabel" class="truncate">Semua Divisi</span>
                        <x-heroicon-o-chevron-down class="h-3.5 w-3.5 shrink-0 text-gray-400" />
                    </button>
                    <div id="internalDivMenu"
                        class="absolute left-0 z-30 mt-1.5 hidden w-56 rounded-xl border border-gray-200 bg-white p-2 shadow-theme-lg dark:border-gray-700 dark:bg-gray-900">
                        <div
                            class="mb-1.5 flex items-center justify-between border-b border-gray-100 pb-1.5 px-1 dark:border-gray-800">
                            <button type="button" onclick="setAllInternalFilter('div', true)"
                                class="text-[11px] font-semibold text-brand-600 hover:underline cursor-pointer">Pilih
                                Semua</button>
                            <button type="button" onclick="setAllInternalFilter('div', false)"
                                class="text-[11px] font-medium text-gray-500 hover:text-gray-800 dark:text-gray-400 cursor-pointer">Reset</button>
                        </div>
                        <div class="custom-scrollbar max-h-48 space-y-0.5 overflow-y-auto">
                            @foreach ($internalDivs as $divOpt)
                                <label
                                    class="flex items-center gap-2 rounded-lg px-2 py-1 text-xs text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800 cursor-pointer">
                                    <input type="checkbox" value="{{ $divOpt }}"
                                        class="internal-div-cb h-3.5 w-3.5 rounded border-gray-300 text-brand-500 focus:ring-brand-500"
                                        @checked(in_array(strtolower($divOpt), array_map('strtolower', $divFilters ?? []), true))>
                                    <span class="truncate">{{ $divOpt }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>
                <button type="button" onclick="reloadMlodTable('internal', false)" title="Refresh Data"
                    class="inline-flex shrink-0 items-center justify-center rounded-lg border border-gray-200 p-1.5 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">
                    <x-heroicon-o-arrow-path class="h-4 w-4" />
                </button>
            </div>

            <div class="flex items-center justify-end shrink-0">
                @if ($canManageMlod)
                    <div class="relative mlod-action-dropdown">
                        <button type="button" data-action-toggle="internalActionMenu"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-brand-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">
                            <x-heroicon-o-ellipsis-vertical class="h-4 w-4" />
                            <span>Actions</span>
                            <x-heroicon-o-chevron-down class="h-3.5 w-3.5 opacity-80" />
                        </button>
                        <div id="internalActionMenu"
                            class="mlod-action-menu absolute right-0 z-30 mt-1.5 hidden w-52 rounded-xl border border-gray-200 bg-white py-1.5 shadow-theme-lg dark:border-gray-700 dark:bg-gray-900">
                            <button type="button" onclick="openInternalModal('create')"
                                class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-xs font-medium text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800 cursor-pointer">
                                <x-heroicon-o-plus class="h-4 w-4 text-brand-500" />
                                Add Row
                            </button>
                            <button type="button" onclick="openImportModal('internal')"
                                class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-xs font-medium text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800 cursor-pointer">
                                <x-heroicon-o-table-cells class="h-4 w-4 text-brand-500" />
                                Import Excel / CSV
                            </button>
                            <button type="button" onclick="openBulkUploadModal('internal')"
                                class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-xs font-medium text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800 cursor-pointer">
                                <x-heroicon-o-archive-box-arrow-down class="h-4 w-4 text-brand-500" />
                                Upload PDF / ZIP
                            </button>
                            <div class="my-1 border-t border-gray-100 dark:border-gray-800"></div>
                            @if (Auth::user()?->role === 'admin')
                                <button type="button" onclick="syncMlodInternalOrg()"
                                    class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-xs font-medium text-amber-700 hover:bg-amber-50 dark:text-amber-300 dark:hover:bg-amber-500/10 cursor-pointer">
                                    <x-heroicon-o-arrow-path class="h-4 w-4 text-amber-600" />
                                    Sync Dept
                                </button>
                            @endif
                            <a id="exportInternalBtn" href="{{ route('ims.document-control.mlod.internal.export') }}"
                                class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-xs font-medium text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800">
                                <x-heroicon-o-arrow-down-tray class="h-4 w-4 text-gray-500" />
                                Export PDF
                            </a>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div
            class="overflow-hidden rounded-2xl border border-gray-200 bg-white p-3 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="overflow-x-auto lg:overflow-x-visible">
                <table id="internalTable" class="w-full table-fixed text-left text-xs">
                    <thead
                        class="bg-gray-50 text-[11px] font-semibold uppercase text-gray-500 dark:bg-white/[0.02] dark:text-gray-400">
                        <tr>
                            <th class="w-[4%] px-2 py-2.5">No</th>
                            <th class="px-3 py-2.5">Dokumen</th>
                            <th class="px-3 py-2.5">Dept / Divisi</th>
                            <th class="px-3 py-2.5">Versi &amp; Tanggal</th>
                            <th class="px-3 py-2.5">PIC</th>
                            <th class="px-3 py-2.5">Status</th>
                            <th class="w-[15%] px-2 py-2.5 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody id="internalTableBody" class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-sm text-gray-400">Memuat data MLOD
                                Internal...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div id="internalPagination"
                class="mt-4 flex flex-col items-center justify-between gap-3 border-t border-gray-100 pt-4 text-xs text-gray-500 sm:flex-row dark:border-gray-800 dark:text-gray-400">
            </div>
        </div>
    </div>

    <!-- ================= TAB 2: MLOD EXTERNAL ================= -->
    <div id="tabPanelExternal" class="mlod-tab-panel {{ $tab === 'external' ? '' : 'hidden' }}">
        <div
            class="mb-4 flex flex-col gap-2 rounded-2xl border border-gray-200 bg-white p-3 shadow-theme-xs lg:flex-row lg:items-center lg:justify-between xl:flex-nowrap dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-wrap items-center gap-1.5 min-w-0 flex-1 xl:flex-nowrap">
                <input type="text" id="externalSearch" placeholder="Cari Doc. Title / Source / Year..."
                    class="w-full sm:w-52 xl:w-64 min-w-0 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs text-gray-800 placeholder:text-gray-400 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                <select id="externalStatusFilter"
                    class="w-28 shrink-0 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    <option value="">Semua Status</option>
                    <option value="Aktif">Aktif</option>
                    <option value="Tidak Aktif">Tidak Aktif</option>
                </select>

                <!-- Multiselect Source Dropdown (External) -->
                <div class="relative shrink-0 mlod-multi-dropdown" data-multi-key="externalSource">
                    <button type="button" data-multi-toggle="externalSourceMenu"
                        class="inline-flex w-32 items-center justify-between gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs text-gray-800 hover:bg-gray-50 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                        <span id="externalSourceLabel" class="truncate">Semua Source</span>
                        <x-heroicon-o-chevron-down class="h-3.5 w-3.5 shrink-0 text-gray-400" />
                    </button>
                    <div id="externalSourceMenu"
                        class="mlod-multi-menu absolute left-0 z-30 mt-1.5 hidden w-56 rounded-xl border border-gray-200 bg-white p-2 shadow-theme-lg dark:border-gray-700 dark:bg-gray-900">
                        <div
                            class="mb-1.5 flex items-center justify-between border-b border-gray-100 pb-1.5 px-1 dark:border-gray-800">
                            <button type="button" onclick="setAllMultiFilter('externalSource', true)"
                                class="text-[11px] font-semibold text-brand-600 hover:underline cursor-pointer">Pilih
                                Semua</button>
                            <button type="button" onclick="setAllMultiFilter('externalSource', false)"
                                class="text-[11px] font-medium text-gray-500 hover:text-gray-800 dark:text-gray-400 cursor-pointer">Reset</button>
                        </div>
                        <div class="custom-scrollbar max-h-48 space-y-0.5 overflow-y-auto">
                            @foreach ($externalSources as $srcOpt)
                                <label
                                    class="flex items-center gap-2 rounded-lg px-2 py-1 text-xs text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800 cursor-pointer">
                                    <input type="checkbox" value="{{ $srcOpt }}"
                                        class="external-source-cb h-3.5 w-3.5 rounded border-gray-300 text-brand-500 focus:ring-brand-500"
                                        @checked(($tab ?? '') === 'external' && in_array(strtolower($srcOpt), array_map('strtolower', $sourceFilters ?? []), true))>
                                    <span class="truncate">{{ $srcOpt }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Multiselect Year Dropdown (External) -->
                <div class="relative shrink-0 mlod-multi-dropdown" data-multi-key="externalYear">
                    <button type="button" data-multi-toggle="externalYearMenu"
                        class="inline-flex w-28 items-center justify-between gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs text-gray-800 hover:bg-gray-50 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                        <span id="externalYearLabel" class="truncate">Semua Year</span>
                        <x-heroicon-o-chevron-down class="h-3.5 w-3.5 shrink-0 text-gray-400" />
                    </button>
                    <div id="externalYearMenu"
                        class="mlod-multi-menu absolute left-0 z-30 mt-1.5 hidden w-44 rounded-xl border border-gray-200 bg-white p-2 shadow-theme-lg dark:border-gray-700 dark:bg-gray-900">
                        <div
                            class="mb-1.5 flex items-center justify-between border-b border-gray-100 pb-1.5 px-1 dark:border-gray-800">
                            <button type="button" onclick="setAllMultiFilter('externalYear', true)"
                                class="text-[11px] font-semibold text-brand-600 hover:underline cursor-pointer">Pilih
                                Semua</button>
                            <button type="button" onclick="setAllMultiFilter('externalYear', false)"
                                class="text-[11px] font-medium text-gray-500 hover:text-gray-800 dark:text-gray-400 cursor-pointer">Reset</button>
                        </div>
                        <div class="custom-scrollbar max-h-48 space-y-0.5 overflow-y-auto">
                            @foreach ($externalYears as $yrOpt)
                                <label
                                    class="flex items-center gap-2 rounded-lg px-2 py-1 text-xs text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800 cursor-pointer">
                                    <input type="checkbox" value="{{ $yrOpt }}"
                                        class="external-year-cb h-3.5 w-3.5 rounded border-gray-300 text-brand-500 focus:ring-brand-500"
                                        @checked(($tab ?? '') === 'external' && in_array((string) $yrOpt, $yearFilters ?? [], true))>
                                    <span class="truncate">{{ $yrOpt }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>
                <button type="button" onclick="reloadMlodTable('external', false)" title="Refresh Data"
                    class="inline-flex shrink-0 items-center justify-center rounded-lg border border-gray-200 p-1.5 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">
                    <x-heroicon-o-arrow-path class="h-4 w-4" />
                </button>
            </div>

            <div class="flex items-center justify-end shrink-0">
                @if ($canManageMlod)
                    <div class="relative mlod-action-dropdown">
                        <button type="button" data-action-toggle="externalActionMenu"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-brand-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">
                            <x-heroicon-o-ellipsis-vertical class="h-4 w-4" />
                            <span>Actions</span>
                            <x-heroicon-o-chevron-down class="h-3.5 w-3.5 opacity-80" />
                        </button>
                        <div id="externalActionMenu"
                            class="mlod-action-menu absolute right-0 z-30 mt-1.5 hidden w-52 rounded-xl border border-gray-200 bg-white py-1.5 shadow-theme-lg dark:border-gray-700 dark:bg-gray-900">
                            <button type="button" onclick="openExternalModal('create')"
                                class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-xs font-medium text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800 cursor-pointer">
                                <x-heroicon-o-plus class="h-4 w-4 text-brand-500" />
                                Add Row
                            </button>
                            <button type="button" onclick="openImportModal('external')"
                                class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-xs font-medium text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800 cursor-pointer">
                                <x-heroicon-o-table-cells class="h-4 w-4 text-brand-500" />
                                Import Excel / CSV
                            </button>
                            <button type="button" onclick="openBulkUploadModal('external')"
                                class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-xs font-medium text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800 cursor-pointer">
                                <x-heroicon-o-archive-box-arrow-down class="h-4 w-4 text-brand-500" />
                                Upload File / ZIP
                            </button>
                            <button type="button" onclick="openUploadModal('external')"
                                class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-xs font-medium text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800 cursor-pointer">
                                <x-heroicon-o-arrow-up-tray class="h-4 w-4 text-gray-500" />
                                Upload 1 Row
                            </button>
                            <div class="my-1 border-t border-gray-100 dark:border-gray-800"></div>
                            <a id="exportExternalBtn" href="{{ route('ims.document-control.mlod.external.export') }}"
                                class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-xs font-medium text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800">
                                <x-heroicon-o-arrow-down-tray class="h-4 w-4 text-gray-500" />
                                Export PDF
                            </a>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div
            class="overflow-hidden rounded-2xl border border-gray-200 bg-white p-3 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="overflow-x-auto lg:overflow-x-visible">
                <table id="externalTable" class="w-full table-fixed text-left text-xs">
                    <thead
                        class="bg-gray-50 text-[11px] font-semibold uppercase text-gray-500 dark:bg-white/[0.02] dark:text-gray-400">
                        <tr>
                            <th class="w-[5%] px-3 py-2.5">No</th>
                            <th class="w-[45%] px-3 py-2.5">Dokumen</th>
                            <th class="w-[20%] px-3 py-2.5">Source</th>
                            <th class="w-[14%] px-3 py-2.5">Status</th>
                            <th class="w-[16%] px-3 py-2.5 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody id="externalTableBody" class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-sm text-gray-400">Memuat data MLOD
                                External...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div id="externalPagination"
                class="mt-4 flex flex-col items-center justify-between gap-3 border-t border-gray-100 pt-4 text-xs text-gray-500 sm:flex-row dark:border-gray-800 dark:text-gray-400">
            </div>
        </div>
    </div>

    <!-- ================= TAB 3: ARCHIVE ================= -->
    <div id="tabPanelArchive" class="mlod-tab-panel {{ $tab === 'archive' ? '' : 'hidden' }}">
        <div
            class="mb-4 flex flex-col gap-2 rounded-2xl border border-gray-200 bg-white p-3 shadow-theme-xs lg:flex-row lg:items-center lg:justify-between xl:flex-nowrap dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-wrap items-center gap-1.5 min-w-0 flex-1 xl:flex-nowrap">
                <input type="text" id="archiveSearch" placeholder="Cari Doc. Title / Source / Year..."
                    class="w-full sm:w-52 xl:w-64 min-w-0 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs text-gray-800 placeholder:text-gray-400 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                <select id="archiveStatusFilter"
                    class="w-32 shrink-0 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    <option value="">Semua Status</option>
                    <option value="Tersimpan">Tersimpan</option>
                    <option value="Sudah dimusnahkan">Sudah dimusnahkan</option>
                    <option value="Tidak Aktif">Tidak Aktif</option>
                </select>

                <!-- Multiselect Source Dropdown (Archive) -->
                <div class="relative shrink-0 mlod-multi-dropdown" data-multi-key="archiveSource">
                    <button type="button" data-multi-toggle="archiveSourceMenu"
                        class="inline-flex w-32 items-center justify-between gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs text-gray-800 hover:bg-gray-50 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                        <span id="archiveSourceLabel" class="truncate">Semua Source</span>
                        <x-heroicon-o-chevron-down class="h-3.5 w-3.5 shrink-0 text-gray-400" />
                    </button>
                    <div id="archiveSourceMenu"
                        class="mlod-multi-menu absolute left-0 z-30 mt-1.5 hidden w-56 rounded-xl border border-gray-200 bg-white p-2 shadow-theme-lg dark:border-gray-700 dark:bg-gray-900">
                        <div
                            class="mb-1.5 flex items-center justify-between border-b border-gray-100 pb-1.5 px-1 dark:border-gray-800">
                            <button type="button" onclick="setAllMultiFilter('archiveSource', true)"
                                class="text-[11px] font-semibold text-brand-600 hover:underline cursor-pointer">Pilih
                                Semua</button>
                            <button type="button" onclick="setAllMultiFilter('archiveSource', false)"
                                class="text-[11px] font-medium text-gray-500 hover:text-gray-800 dark:text-gray-400 cursor-pointer">Reset</button>
                        </div>
                        <div class="custom-scrollbar max-h-48 space-y-0.5 overflow-y-auto">
                            @foreach ($archiveSources as $srcOpt)
                                <label
                                    class="flex items-center gap-2 rounded-lg px-2 py-1 text-xs text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800 cursor-pointer">
                                    <input type="checkbox" value="{{ $srcOpt }}"
                                        class="archive-source-cb h-3.5 w-3.5 rounded border-gray-300 text-brand-500 focus:ring-brand-500"
                                        @checked(($tab ?? '') === 'archive' && in_array(strtolower($srcOpt), array_map('strtolower', $sourceFilters ?? []), true))>
                                    <span class="truncate">{{ $srcOpt }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Multiselect Year Dropdown (Archive) -->
                <div class="relative shrink-0 mlod-multi-dropdown" data-multi-key="archiveYear">
                    <button type="button" data-multi-toggle="archiveYearMenu"
                        class="inline-flex w-28 items-center justify-between gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs text-gray-800 hover:bg-gray-50 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                        <span id="archiveYearLabel" class="truncate">Semua Year</span>
                        <x-heroicon-o-chevron-down class="h-3.5 w-3.5 shrink-0 text-gray-400" />
                    </button>
                    <div id="archiveYearMenu"
                        class="mlod-multi-menu absolute left-0 z-30 mt-1.5 hidden w-44 rounded-xl border border-gray-200 bg-white p-2 shadow-theme-lg dark:border-gray-700 dark:bg-gray-900">
                        <div
                            class="mb-1.5 flex items-center justify-between border-b border-gray-100 pb-1.5 px-1 dark:border-gray-800">
                            <button type="button" onclick="setAllMultiFilter('archiveYear', true)"
                                class="text-[11px] font-semibold text-brand-600 hover:underline cursor-pointer">Pilih
                                Semua</button>
                            <button type="button" onclick="setAllMultiFilter('archiveYear', false)"
                                class="text-[11px] font-medium text-gray-500 hover:text-gray-800 dark:text-gray-400 cursor-pointer">Reset</button>
                        </div>
                        <div class="custom-scrollbar max-h-48 space-y-0.5 overflow-y-auto">
                            @foreach ($archiveYears as $yrOpt)
                                <label
                                    class="flex items-center gap-2 rounded-lg px-2 py-1 text-xs text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800 cursor-pointer">
                                    <input type="checkbox" value="{{ $yrOpt }}"
                                        class="archive-year-cb h-3.5 w-3.5 rounded border-gray-300 text-brand-500 focus:ring-brand-500"
                                        @checked(($tab ?? '') === 'archive' && in_array((string) $yrOpt, $yearFilters ?? [], true))>
                                    <span class="truncate">{{ $yrOpt }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>
                <button type="button" onclick="reloadMlodTable('archive', false)" title="Refresh Data"
                    class="inline-flex shrink-0 items-center justify-center rounded-lg border border-gray-200 p-1.5 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">
                    <x-heroicon-o-arrow-path class="h-4 w-4" />
                </button>
            </div>

            <div class="flex items-center justify-end shrink-0">
                @if ($canManageMlod)
                    <div class="relative mlod-action-dropdown">
                        <button type="button" data-action-toggle="archiveActionMenu"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-brand-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">
                            <x-heroicon-o-ellipsis-vertical class="h-4 w-4" />
                            <span>Actions</span>
                            <x-heroicon-o-chevron-down class="h-3.5 w-3.5 opacity-80" />
                        </button>
                        <div id="archiveActionMenu"
                            class="mlod-action-menu absolute right-0 z-30 mt-1.5 hidden w-52 rounded-xl border border-gray-200 bg-white py-1.5 shadow-theme-lg dark:border-gray-700 dark:bg-gray-900">
                            <button type="button" onclick="openArchiveModal('create')"
                                class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-xs font-medium text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800 cursor-pointer">
                                <x-heroicon-o-plus class="h-4 w-4 text-brand-500" />
                                Add Row
                            </button>
                            <button type="button" onclick="openImportModal('archive')"
                                class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-xs font-medium text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800 cursor-pointer">
                                <x-heroicon-o-table-cells class="h-4 w-4 text-brand-500" />
                                Import Excel / CSV
                            </button>
                            <button type="button" onclick="openBulkUploadModal('archive')"
                                class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-xs font-medium text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800 cursor-pointer">
                                <x-heroicon-o-archive-box-arrow-down class="h-4 w-4 text-brand-500" />
                                Upload File / ZIP
                            </button>
                            <button type="button" onclick="openUploadModal('archive')"
                                class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-xs font-medium text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800 cursor-pointer">
                                <x-heroicon-o-arrow-up-tray class="h-4 w-4 text-gray-500" />
                                Upload 1 Row
                            </button>
                            <div class="my-1 border-t border-gray-100 dark:border-gray-800"></div>
                            <a id="exportArchiveBtn" href="{{ route('ims.document-control.mlod.archive.export') }}"
                                class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-xs font-medium text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800">
                                <x-heroicon-o-arrow-down-tray class="h-4 w-4 text-gray-500" />
                                Export PDF
                            </a>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div
            class="overflow-hidden rounded-2xl border border-gray-200 bg-white p-3 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="overflow-x-auto lg:overflow-x-visible">
                <table id="archiveTable" class="w-full table-fixed text-left text-xs">
                    <thead
                        class="bg-gray-50 text-[11px] font-semibold uppercase text-gray-500 dark:bg-white/[0.02] dark:text-gray-400">
                        <tr>
                            <th class="w-[5%] px-3 py-2.5">No</th>
                            <th class="w-[45%] px-3 py-2.5">Dokumen</th>
                            <th class="w-[20%] px-3 py-2.5">Source</th>
                            <th class="w-[14%] px-3 py-2.5">Status</th>
                            <th class="w-[16%] px-3 py-2.5 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody id="archiveTableBody" class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-sm text-gray-400">Memuat data Archive...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div id="archivePagination"
                class="mt-4 flex flex-col items-center justify-between gap-3 border-t border-gray-100 pt-4 text-xs text-gray-500 sm:flex-row dark:border-gray-800 dark:text-gray-400">
            </div>
        </div>
    </div>

    @if ($canManageMlod)
        <!-- Modal: Internal Add/Edit -->
        <div id="internalModal"
            class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/60 p-4 backdrop-blur-sm">
            <div
                class="w-full max-w-2xl overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                    <h3 id="internalModalTitle" class="text-base font-bold text-gray-900 dark:text-white">Add MLOD
                        Internal</h3>
                    <button type="button" onclick="closeModal('internalModal')"
                        class="text-gray-400 hover:text-gray-700 cursor-pointer">
                        <x-heroicon-o-x-mark class="h-5 w-5" />
                    </button>
                </div>
                <form id="internalForm" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    @csrf
                    <input type="hidden" name="_method" id="internalMethod" value="POST">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">Doc.
                                Number</label>
                            <input type="text" name="doc_number" id="int_doc_number" required
                                class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">Type
                                of Doc</label>
                            <select name="type_of_doc" id="int_type_of_doc" required
                                class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                @foreach ($documentTypes as $dt)
                                    <option value="{{ $dt }}">{{ $dt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">Doc.
                                Title</label>
                            <input type="text" name="doc_title" id="int_doc_title" required
                                class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </div>
                        <div>
                            <label
                                class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">Dept</label>
                            <select name="dept" id="int_dept" required
                                class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                @foreach ($departments as $dp)
                                    <option value="{{ $dp }}">{{ $dp }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label
                                class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">Div</label>
                            <select name="div" id="int_div" required
                                class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                @foreach ($divisions as $dv)
                                    <option value="{{ $dv }}">{{ $dv }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label
                                class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">Versi
                                (Revisi)</label>
                            <input type="number" name="revision_number" id="int_revision_number" min="0"
                                value="0" required
                                class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </div>
                        <div>
                            <label
                                class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">Usage
                                Status</label>
                            <select name="status" id="int_status" required
                                class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                <option value="Aktif">Aktif</option>
                                <option value="Tidak Aktif">Tidak Aktif</option>
                            </select>
                        </div>
                        <div>
                            <label
                                class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">Issue
                                Date</label>
                            <input type="date" name="issue_date" id="int_issue_date"
                                class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </div>
                        <div>
                            <label
                                class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">Revision
                                Date</label>
                            <input type="date" name="revision_date" id="int_revision_date"
                                class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </div>
                        <div>
                            <label
                                class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">PIC</label>
                            <input type="text" name="pic" id="int_pic"
                                class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">File
                                PDF (Opsional)</label>
                            <input type="file" name="file_upload" accept="application/pdf,.pdf"
                                class="w-full rounded-xl border border-gray-200 p-1.5 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" onclick="closeModal('internalModal')"
                            class="rounded-xl border border-gray-200 px-4 py-2 text-sm font-medium text-gray-600 dark:border-gray-700 dark:text-gray-300 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                            class="rounded-xl bg-brand-500 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-600 cursor-pointer">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: External Add/Edit -->
        <div id="externalModal"
            class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/60 p-4 backdrop-blur-sm">
            <div
                class="w-full max-w-lg overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                    <h3 id="externalModalTitle" class="text-base font-bold text-gray-900 dark:text-white">Add MLOD
                        External</h3>
                    <button type="button" onclick="closeModal('externalModal')"
                        class="text-gray-400 hover:text-gray-700 cursor-pointer">
                        <x-heroicon-o-x-mark class="h-5 w-5" />
                    </button>
                </div>
                <form id="externalForm" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    @csrf
                    <input type="hidden" name="_method" id="externalMethod" value="POST">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">Year
                                Of Issue</label>
                            <input type="number" name="year_of_issue" id="ext_year" min="1900" max="2100"
                                required
                                class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </div>
                        <div>
                            <label
                                class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">Status</label>
                            <select name="status" id="ext_status" required
                                class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                <option value="Aktif">Aktif</option>
                                <option value="Tidak Aktif">Tidak Aktif</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label
                            class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">Source</label>
                        <input type="text" name="source" id="ext_source"
                            placeholder="Contoh: ISO, BPOM RI, Kemenaker" required
                            class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">Doc.
                            Title</label>
                        <textarea name="doc_title" id="ext_doc_title" rows="3" required
                            class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">Upload
                            File (PDF / Office, Opsional)</label>
                        <input type="file" name="file_upload" accept=".pdf,.doc,.docx,.xls,.xlsx"
                            class="w-full rounded-xl border border-gray-200 p-1.5 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" onclick="closeModal('externalModal')"
                            class="rounded-xl border border-gray-200 px-4 py-2 text-sm font-medium text-gray-600 dark:border-gray-700 dark:text-gray-300 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                            class="rounded-xl bg-brand-500 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-600 cursor-pointer">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Archive Add/Edit -->
        <div id="archiveModal"
            class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/60 p-4 backdrop-blur-sm">
            <div
                class="w-full max-w-lg overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                    <h3 id="archiveModalTitle" class="text-base font-bold text-gray-900 dark:text-white">Add Archive</h3>
                    <button type="button" onclick="closeModal('archiveModal')"
                        class="text-gray-400 hover:text-gray-700 cursor-pointer">
                        <x-heroicon-o-x-mark class="h-5 w-5" />
                    </button>
                </div>
                <form id="archiveForm" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    @csrf
                    <input type="hidden" name="_method" id="archiveMethod" value="POST">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label
                                class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">Year</label>
                            <input type="number" name="year" id="arc_year" min="1900" max="2100" required
                                class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </div>
                        <div>
                            <label
                                class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">Status</label>
                            <select name="status" id="arc_status" required
                                class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                <option value="Tersimpan">Tersimpan</option>
                                <option value="Sudah dimusnahkan">Sudah dimusnahkan</option>
                                <option value="Tidak Aktif">Tidak Aktif</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label
                            class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">Source</label>
                        <input type="text" name="source" id="arc_source" placeholder="Contoh: WRH, PRD, BPOM RI"
                            required
                            class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">Doc.
                            Title / Name</label>
                        <textarea name="doc_title" id="arc_doc_title" rows="3" required
                            class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">Upload
                            File (PDF / Office, Opsional)</label>
                        <input type="file" name="file_upload" accept=".pdf,.doc,.docx,.xls,.xlsx"
                            class="w-full rounded-xl border border-gray-200 p-1.5 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" onclick="closeModal('archiveModal')"
                            class="rounded-xl border border-gray-200 px-4 py-2 text-sm font-medium text-gray-600 dark:border-gray-700 dark:text-gray-300 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                            class="rounded-xl bg-brand-500 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-600 cursor-pointer">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Quick Upload File (External / Archive) -->
        <div id="uploadModal"
            class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/60 p-4 backdrop-blur-sm">
            <div
                class="w-full max-w-md overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                    <h3 id="uploadModalTitle" class="text-base font-bold text-gray-900 dark:text-white">Upload File</h3>
                    <button type="button" onclick="closeModal('uploadModal')"
                        class="text-gray-400 hover:text-gray-700 cursor-pointer">
                        <x-heroicon-o-x-mark class="h-5 w-5" />
                    </button>
                </div>
                <form id="uploadForm" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">Pilih
                            Dokumen</label>
                        <select name="document_id" id="uploadDocSelect" required
                            class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">File
                            (PDF / Word / Excel)</label>
                        <input type="file" name="file_upload" accept=".pdf,.doc,.docx,.xls,.xlsx" required
                            class="w-full rounded-xl border border-gray-200 p-1.5 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" onclick="closeModal('uploadModal')"
                            class="rounded-xl border border-gray-200 px-4 py-2 text-sm font-medium text-gray-600 dark:border-gray-700 dark:text-gray-300 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                            class="rounded-xl bg-brand-500 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-600 cursor-pointer">
                            Upload
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Import Excel / CSV -->
        <div id="importModal"
            class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/60 p-4 backdrop-blur-sm">
            <div
                class="w-full max-w-lg overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                    <h3 id="importModalTitle" class="text-base font-bold text-gray-900 dark:text-white">Import Excel / CSV
                    </h3>
                    <button type="button" onclick="closeModal('importModal')"
                        class="text-gray-400 hover:text-gray-700 cursor-pointer">
                        <x-heroicon-o-x-mark class="h-5 w-5" />
                    </button>
                </div>
                <form id="importForm" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    @csrf
                    <div
                        class="rounded-xl border border-brand-200 bg-brand-50/50 p-3.5 text-xs text-brand-800 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-300">
                        <p class="font-semibold">Kolom yang didukung:</p>
                        <p id="importColumnsHint" class="mt-1 leading-relaxed"></p>
                        <a id="importTemplateLink" href="#"
                            class="mt-2 inline-flex items-center gap-1 font-semibold underline hover:text-brand-600">
                            <x-heroicon-o-arrow-down-tray class="h-3.5 w-3.5" />
                            Download Template Excel (.xlsx)
                        </a>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">
                            Pilih File (.xlsx atau .csv)
                        </label>
                        <input type="file" name="import_file" accept=".xlsx,.csv,.txt" required
                            class="w-full rounded-xl border border-gray-200 p-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" onclick="closeModal('importModal')"
                            class="rounded-xl border border-gray-200 px-4 py-2 text-sm font-medium text-gray-600 dark:border-gray-700 dark:text-gray-300 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                            class="rounded-xl bg-brand-500 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-600 cursor-pointer">
                            Import Sekarang
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Bulk Multi-File Upload -->
        <div id="bulkUploadModal"
            class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/60 p-4 backdrop-blur-sm">
            <div
                class="w-full max-w-lg overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                    <h3 id="bulkUploadModalTitle" class="text-base font-bold text-gray-900 dark:text-white">Upload File
                        Massal</h3>
                    <button type="button" onclick="closeModal('bulkUploadModal')"
                        class="text-gray-400 hover:text-gray-700 cursor-pointer">
                        <x-heroicon-o-x-mark class="h-5 w-5" />
                    </button>
                </div>
                <form id="bulkUploadForm" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    @csrf
                    <div id="bulkUploadHint"
                        class="rounded-xl border border-brand-200 bg-brand-50/50 p-3.5 text-xs text-brand-800 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-300">
                    </div>

                    <div id="bulkDefaultsFields" class="hidden space-y-3">
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label id="bulkYearLabel"
                                    class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">Year</label>
                                <input type="number" id="bulkYearInput" min="1900" max="2100"
                                    class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            </div>
                            <div>
                                <label
                                    class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">Default
                                    Status</label>
                                <select name="status" id="bulkStatusSelect"
                                    class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                </select>
                            </div>
                        </div>
                        <div>
                            <label
                                class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">Default
                                Source</label>
                            <input type="text" name="source" id="bulkSourceInput"
                                placeholder="Contoh: ISO / BPOM RI / WRH"
                                class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </div>
                        <label
                            class="flex items-center gap-2 text-xs font-medium text-gray-700 dark:text-gray-300 cursor-pointer">
                            <input type="checkbox" name="auto_create" value="1" checked
                                class="h-4 w-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                            Buat baris baru otomatis jika nama file belum ada di tabel
                        </label>
                    </div>

                    <div>
                        <label id="bulkFilesLabel"
                            class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">
                            Pilih File PDF atau Arsip (.zip)
                        </label>
                        <input type="file" name="upload_files[]" id="bulkFilesInput" multiple
                            accept=".pdf,.zip,application/pdf,application/zip,application/x-zip-compressed" required
                            class="w-full rounded-xl border border-gray-200 p-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        <p id="bulkFilesCount" class="mt-1.5 text-xs font-medium text-gray-500 dark:text-gray-400">Belum
                            ada file dipilih.</p>
                        <ul id="bulkFilesPreview"
                            class="custom-scrollbar mt-2 max-h-32 space-y-1 overflow-y-auto text-xs text-gray-600 dark:text-gray-300">
                        </ul>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" onclick="closeModal('bulkUploadModal')"
                            class="rounded-xl border border-gray-200 px-4 py-2 text-sm font-medium text-gray-600 dark:border-gray-700 dark:text-gray-300 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                            class="rounded-xl bg-brand-500 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-600 cursor-pointer">
                            Upload Sekarang
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Modal: Document Revision History & Audit Log (All Users) -->
    <div id="historyModal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/60 p-4 backdrop-blur-sm">
        <div
            class="flex max-h-[88vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
            <div class="flex items-start justify-between gap-3 border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 id="historyModalTitle" class="text-base font-bold text-gray-900 dark:text-white">Riwayat
                            Perubahan Dokumen</h3>
                        <span id="historyModalBadge"
                            class="hidden rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300"></span>
                    </div>
                    <p id="historyModalMeta" class="mt-0.5 text-xs text-gray-500 dark:text-gray-400"></p>
                </div>
                <button type="button" onclick="closeModal('historyModal')"
                    class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-gray-800 cursor-pointer">
                    <x-heroicon-o-x-mark class="h-5 w-5" />
                </button>
            </div>

            <div id="historyTimelineBody" class="custom-scrollbar flex-1 overflow-y-auto p-6 space-y-4">
                <div class="py-10 text-center text-sm text-gray-400">Memuat riwayat dokumen...</div>
            </div>

            <div class="flex justify-end border-t border-gray-100 px-6 py-3 dark:border-gray-800">
                <button type="button" onclick="closeModal('historyModal')"
                    class="rounded-xl border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const mlodRoutes = {
            dataBase: "{{ url('/ims/document-control/mlod/data') }}",
            internalStore: "{{ route('ims.document-control.mlod.internal.store') }}",
            internalUpdateBase: "{{ url('/ims/document-control/mlod/internal') }}",
            internalImport: "{{ route('ims.document-control.mlod.internal.import') }}",
            internalSyncOrg: "{{ route('ims.document-control.mlod.internal.sync-org') }}",
            internalBulkUpload: "{{ route('ims.document-control.mlod.internal.bulk-upload') }}",
            internalExportBase: "{{ route('ims.document-control.mlod.internal.export') }}",
            externalStore: "{{ route('ims.document-control.mlod.external.store') }}",
            externalUpdateBase: "{{ url('/ims/document-control/mlod/external') }}",
            externalUpload: "{{ route('ims.document-control.mlod.external.upload') }}",
            externalImport: "{{ route('ims.document-control.mlod.external.import') }}",
            externalBulkUpload: "{{ route('ims.document-control.mlod.external.bulk-upload') }}",
            externalExportBase: "{{ route('ims.document-control.mlod.external.export') }}",
            archiveStore: "{{ route('ims.document-control.mlod.archive.store') }}",
            archiveUpdateBase: "{{ url('/ims/document-control/mlod/archive') }}",
            archiveUpload: "{{ route('ims.document-control.mlod.archive.upload') }}",
            archiveImport: "{{ route('ims.document-control.mlod.archive.import') }}",
            archiveBulkUpload: "{{ route('ims.document-control.mlod.archive.bulk-upload') }}",
            archiveExportBase: "{{ route('ims.document-control.mlod.archive.export') }}",
            templateBase: "{{ url('/ims/document-control/mlod/template') }}",
        };

        let activeTab = @json($tab);
        const canManageMlod = @json($canManageMlod);
        let internalRows = {};
        let externalRows = {};
        let archiveRows = {};
        let externalOptions = @json($externalOptions);
        let archiveOptions = @json($archiveOptions);

        const mlodState = {
            internal: {
                rows: [],
                loaded: false,
                page: 1
            },
            external: {
                rows: [],
                loaded: false,
                page: 1
            },
            archive: {
                rows: [],
                loaded: false,
                page: 1
            },
        };
        const MLOD_PER_PAGE = 15;

        function escHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function updateCounts(counts) {
            if (!counts) return;
            $('#badgeInternalCount').text(counts.internal ?? 0);
            $('#badgeExternalCount').text(counts.external ?? 0);
            $('#badgeArchiveCount').text(counts.archive ?? 0);
        }

        function openModal(id) {
            $(`#${id}`).removeClass('hidden').addClass('flex');
        }

        function closeModal(id) {
            $(`#${id}`).addClass('hidden').removeClass('flex');
        }

        function showAjaxError(xhr) {
            const summaryMsg = xhr.responseJSON?.message || 'Terjadi kesalahan saat memproses permintaan.';
            const errors = xhr.responseJSON?.errors;
            let htmlMsg = `<p class="text-sm text-gray-700">${escHtml(summaryMsg)}</p>`;

            if (errors) {
                const flatErrors = Object.values(errors).flat();
                if (flatErrors.length > 0) {
                    htmlMsg +=
                        '<div class="mt-3 max-h-56 overflow-y-auto rounded-lg border border-red-200 bg-red-50/70 p-3 text-left text-xs text-red-700">' +
                        '<ul class="list-disc space-y-1 pl-4">' +
                        flatErrors.map(msg => `<li>${escHtml(msg)}</li>`).join('') +
                        '</ul></div>';
                }
            }

            Swal.fire({
                icon: 'error',
                title: 'Gagal',
                width: errors ? 600 : undefined,
                html: htmlMsg
            });
        }

        function handleAjaxSuccess(res, tab, modalId) {
            if (modalId) closeModal(modalId);
            if (res.counts) updateCounts(res.counts);
            reloadMlodTable(tab);

            const details = Array.isArray(res.details) ? res.details : [];
            if (res.warning || details.length > 0) {
                const isError = res.status === 'error';
                const detailsHtml = details.length > 0 ?
                    `<div class="mt-3 max-h-56 overflow-y-auto rounded-lg border ${isError ? 'border-red-200 bg-red-50/70 text-red-700' : 'border-amber-200 bg-amber-50/70 text-amber-800'} p-3 text-left text-xs">` +
                    '<ul class="list-disc space-y-1 pl-4">' +
                    details.map(item => `<li>${escHtml(item)}</li>`).join('') +
                    '</ul></div>' :
                    '';

                Swal.fire({
                    icon: isError ? 'error' : 'warning',
                    title: isError ? 'Gagal / Tidak Ada Data Valid' : 'Selesai dengan Catatan',
                    width: 600,
                    html: `<p class="mb-2 text-sm text-gray-700">${escHtml(res.message || '')}</p>` +
                        (res.warning ?
                            `<p class="text-xs font-semibold ${isError ? 'text-red-600' : 'text-amber-700'}">${escHtml(res.warning)}</p>` :
                            '') +
                        detailsHtml
                });
            } else {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: res.message || 'Operasi berhasil dijalankan.'
                });
            }
        }

        function renderMlodPagination(tab, page, totalPages, totalItems, startIdx, endIdx) {
            const $target = $(`#${tab}Pagination`);
            if (totalItems === 0) {
                $target.html('<span>Menampilkan 0 data</span><div></div>');
                return;
            }
            let buttons = '';
            buttons +=
                `<button type="button" data-mlod-tab-target="${tab}" data-mlod-page="${page - 1}" ${page <= 1 ? 'disabled' : ''} class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">Prev</button>`;

            const startPage = Math.max(1, page - 2);
            const endPage = Math.min(totalPages, page + 2);
            if (startPage > 1) {
                buttons +=
                    `<button type="button" data-mlod-tab-target="${tab}" data-mlod-page="1" class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">1</button>`;
                if (startPage > 2) buttons += '<span class="px-1 text-gray-400">...</span>';
            }
            for (let p = startPage; p <= endPage; p++) {
                const activeCls = p === page ?
                    'border-brand-500 bg-brand-500 text-white' :
                    'border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800';
                buttons +=
                    `<button type="button" data-mlod-tab-target="${tab}" data-mlod-page="${p}" class="rounded-lg border px-2.5 py-1 text-xs font-semibold ${activeCls} cursor-pointer">${p}</button>`;
            }
            if (endPage < totalPages) {
                if (endPage < totalPages - 1) buttons += '<span class="px-1 text-gray-400">...</span>';
                buttons +=
                    `<button type="button" data-mlod-tab-target="${tab}" data-mlod-page="${totalPages}" class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">${totalPages}</button>`;
            }

            buttons +=
                `<button type="button" data-mlod-tab-target="${tab}" data-mlod-page="${page + 1}" ${page >= totalPages ? 'disabled' : ''} class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">Next</button>`;

            $target.html(
                `<span>Menampilkan ${startIdx + 1} - ${endIdx} dari ${totalItems} data</span><div class="flex flex-wrap items-center gap-1">${buttons}</div>`
            );
        }

        function renderMlodTable(tab) {
            const state = mlodState[tab];
            const keyword = ($(`#${tab}Search`).val() || '').trim().toLowerCase();

            const filtered = keyword === '' ?
                state.rows :
                state.rows.filter(function(row) {
                    const parts = tab === 'internal' ? [row.doc_number, row.doc_title, row.type_of_doc, row.dept, row
                        .div, row.revision_number, row
                        .status, row.pic
                    ] : [row.year_of_issue, row.year, row.doc_title, row.source, row.status];
                    return parts.join(' ').toLowerCase().indexOf(keyword) !== -1;
                });

            const total = filtered.length;
            const totalPages = Math.max(1, Math.ceil(total / MLOD_PER_PAGE));
            if (state.page > totalPages) state.page = totalPages;
            if (state.page < 1) state.page = 1;

            const start = (state.page - 1) * MLOD_PER_PAGE;
            const end = Math.min(start + MLOD_PER_PAGE, total);
            const pageRows = filtered.slice(start, end);

            const colspan = tab === 'internal' ? 7 : 5;
            const emptyMsg = tab === 'internal' ?
                'Belum ada data di MLOD Internal.' :
                (tab === 'external' ? 'Belum ada dokumen di MLOD External.' : 'Belum ada data di Archive.');

            const iconDownload =
                `<svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>`;
            const iconHistory =
                `<svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>`;
            const iconEdit =
                `<svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10"/></svg>`;
            const iconDelete =
                `<svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>`;

            const $tbody = $(`#${tab}TableBody`);
            if (pageRows.length === 0) {
                $tbody.html(
                    `<tr><td colspan="${colspan}" class="px-4 py-10 text-center text-sm text-gray-400">${emptyMsg}</td></tr>`
                );
            } else if (tab === 'internal') {
                $tbody.html(pageRows.map(function(row, idx) {
                    const aktif = row.status === 'Aktif';
                    const statusCls = aktif ?
                        'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400' :
                        'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400';
                    const fileBtns = row.has_file ?
                        `<button type="button" onclick="openMlodDocumentViewer('internal', ${row.id})" title="Preview / Download PDF" aria-label="Preview / Download PDF" class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300 cursor-pointer">${iconDownload}</button>` :
                        `<span class="px-1 text-[11px] text-gray-400" title="Belum ada file">-</span>`;
                    const accessStatsHtml = renderAccessStatsBadge('internal', row);
                    const historyCount = Number(row.history_count || 0);
                    const historyTitle = `Riwayat Dokumen${historyCount > 0 ? ` (${historyCount})` : ''}`;
                    const historyBtn =
                        `<button type="button" onclick="openHistoryModal(${row.id})" title="${historyTitle}" aria-label="${historyTitle}" class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 dark:border-indigo-500/30 dark:bg-indigo-500/15 dark:text-indigo-300 cursor-pointer">${iconHistory}</button>`;

                    return `
                    <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                        <td class="px-2 py-2.5 text-gray-500 dark:text-gray-400">${start + idx + 1}</td>
                        <td class="px-3 py-2.5 break-words">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="font-semibold text-gray-900 dark:text-white">${escHtml(row.doc_number)}</span>
                                <span class="rounded bg-gray-100 px-1.5 py-0.5 text-[10px] font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300">${escHtml(row.type_of_doc)}</span>
                            </div>
                            <div class="mt-0.5 text-xs text-gray-600 dark:text-gray-300">${escHtml(row.doc_title)}</div>
                            ${accessStatsHtml}
                        </td>
                        <td class="px-3 py-2.5 break-words">
                            <div class="font-medium text-gray-800 dark:text-gray-200">${escHtml(row.dept || '-')}</div>
                            <div class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">${escHtml(row.div || '-')}</div>
                        </td>
                        <td class="px-3 py-2.5">
                            <div class="text-xs font-medium text-gray-800 dark:text-gray-200">Rev. ${escHtml(row.revision_number)} &bull; <span class="font-normal text-gray-600 dark:text-gray-400">${escHtml(row.issue_date_formatted)}</span></div>
                            <div class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">Rev Date: ${escHtml(row.revision_date_formatted)}</div>
                        </td>
                        <td class="px-3 py-2.5 text-gray-700 dark:text-gray-300 break-words">${escHtml(row.pic || '-')}</td>
                        <td class="px-3 py-2.5"><span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold ${statusCls}">${escHtml(row.status)}</span></td>
                        <td class="px-2 py-2.5 text-center">
                            <div class="inline-flex items-center justify-center gap-1">${fileBtns}${historyBtn}${canManageMlod ? `
                                                    <button type="button" onclick="openInternalModal('edit', ${row.id})" title="Edit Data" aria-label="Edit Data" class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300 cursor-pointer">${iconEdit}</button>
                                                    <button type="button" onclick="deleteMlodRow('internal', ${row.id})" title="Hapus Data" aria-label="Hapus Data" class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-red-200 bg-red-50 text-red-700 hover:bg-red-100 dark:border-red-500/30 dark:bg-red-500/15 dark:text-red-300 cursor-pointer">${iconDelete}</button>` : ''}
                            </div>
                        </td>
                    </tr>`;
                }).join(''));
            } else if (tab === 'external') {
                $tbody.html(pageRows.map(function(row, idx) {
                    const statusCls = row.status === 'Aktif' ?
                        'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400' :
                        'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400';
                    const dl = row.has_file ?
                        `<button type="button" onclick="openMlodDocumentViewer('external', ${row.id})" title="Preview / Download Dokumen" aria-label="Preview / Download Dokumen" class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300 cursor-pointer">${iconDownload}</button>` :
                        (!canManageMlod ?
                            '<span class="px-1 text-[11px] text-gray-400" title="Belum ada file">-</span>' : ''
                        );
                    const accessStatsHtml = renderAccessStatsBadge('external', row);

                    return `
                    <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                        <td class="px-3 py-2.5 text-gray-500 dark:text-gray-400">${start + idx + 1}</td>
                        <td class="px-3 py-2.5 break-words">
                            <div class="font-medium text-gray-900 dark:text-white">${escHtml(row.doc_title)}</div>
                            <div class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">Tahun Terbit: ${escHtml(row.year_of_issue)}</div>
                            ${accessStatsHtml}
                        </td>
                        <td class="px-3 py-2.5 text-gray-700 dark:text-gray-300 break-words">${escHtml(row.source)}</td>
                        <td class="px-3 py-2.5"><span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold ${statusCls}">${escHtml(row.status)}</span></td>
                        <td class="px-3 py-2.5 text-center">
                            <div class="inline-flex items-center justify-center gap-1">${dl}${canManageMlod ? `
                                                    <button type="button" onclick="openExternalModal('edit', ${row.id})" title="Edit Data" aria-label="Edit Data" class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300 cursor-pointer">${iconEdit}</button>
                                                    <button type="button" onclick="deleteMlodRow('external', ${row.id})" title="Hapus Data" aria-label="Hapus Data" class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-red-200 bg-red-50 text-red-700 hover:bg-red-100 dark:border-red-500/30 dark:bg-red-500/15 dark:text-red-300 cursor-pointer">${iconDelete}</button>` : ''}
                            </div>
                        </td>
                    </tr>`;
                }).join(''));
            } else {
                $tbody.html(pageRows.map(function(row, idx) {
                    let statusCls = 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400';
                    if (row.status === 'Tersimpan') statusCls =
                        'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400';
                    else if (row.status === 'Sudah dimusnahkan') statusCls =
                        'bg-red-50 text-red-700 dark:bg-red-500/15 dark:text-red-400';

                    const dl = row.has_file ?
                        `<button type="button" onclick="openMlodDocumentViewer('archive', ${row.id})" title="Preview / Download Dokumen" aria-label="Preview / Download Dokumen" class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300 cursor-pointer">${iconDownload}</button>` :
                        (!canManageMlod ?
                            '<span class="px-1 text-[11px] text-gray-400" title="Belum ada file">-</span>' : ''
                        );
                    const accessStatsHtml = renderAccessStatsBadge('archive', row);

                    return `
                    <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                        <td class="px-3 py-2.5 text-gray-500 dark:text-gray-400">${start + idx + 1}</td>
                        <td class="px-3 py-2.5 break-words">
                            <div class="font-medium text-gray-900 dark:text-white">${escHtml(row.doc_title)}</div>
                            <div class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">Tahun: ${escHtml(row.year)}</div>
                            ${accessStatsHtml}
                        </td>
                        <td class="px-3 py-2.5 text-gray-700 dark:text-gray-300 break-words">${escHtml(row.source)}</td>
                        <td class="px-3 py-2.5"><span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold ${statusCls}">${escHtml(row.status)}</span></td>
                        <td class="px-3 py-2.5 text-center">
                            <div class="inline-flex items-center justify-center gap-1">${dl}${canManageMlod ? `
                                                    <button type="button" onclick="openArchiveModal('edit', ${row.id})" title="Edit Data" aria-label="Edit Data" class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300 cursor-pointer">${iconEdit}</button>
                                                    <button type="button" onclick="deleteMlodRow('archive', ${row.id})" title="Hapus Data" aria-label="Hapus Data" class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-red-200 bg-red-50 text-red-700 hover:bg-red-100 dark:border-red-500/30 dark:bg-red-500/15 dark:text-red-300 cursor-pointer">${iconDelete}</button>` : ''}
                            </div>
                        </td>
                    </tr>`;
                }).join(''));
            }

            renderMlodPagination(tab, state.page, totalPages, total, start, end);
        }

        const mlodMultiFilterConfig = {
            dept: {
                tab: 'internal',
                cb: '.internal-dept-cb',
                label: '#internalDeptLabel',
                allText: 'Semua Dept',
                plural: 'Dept'
            },
            div: {
                tab: 'internal',
                cb: '.internal-div-cb',
                label: '#internalDivLabel',
                allText: 'Semua Divisi',
                plural: 'Divisi'
            },
            externalSource: {
                tab: 'external',
                cb: '.external-source-cb',
                label: '#externalSourceLabel',
                allText: 'Semua Source',
                plural: 'Source'
            },
            externalYear: {
                tab: 'external',
                cb: '.external-year-cb',
                label: '#externalYearLabel',
                allText: 'Semua Year',
                plural: 'Year'
            },
            archiveSource: {
                tab: 'archive',
                cb: '.archive-source-cb',
                label: '#archiveSourceLabel',
                allText: 'Semua Source',
                plural: 'Source'
            },
            archiveYear: {
                tab: 'archive',
                cb: '.archive-year-cb',
                label: '#archiveYearLabel',
                allText: 'Semua Year',
                plural: 'Year'
            },
        };

        function getSelectedFilterValues(key) {
            const cfg = mlodMultiFilterConfig[key];
            if (!cfg) return [];
            return $(`${cfg.cb}:checked`).map(function() {
                return $(this).val();
            }).get();
        }

        function updateMultiSelectLabel(key) {
            const cfg = mlodMultiFilterConfig[key];
            if (!cfg) return;
            const selected = getSelectedFilterValues(key);
            const $label = $(cfg.label);
            if (selected.length === 0) {
                $label.text(cfg.allText);
            } else if (selected.length === 1) {
                $label.text(selected[0]);
            } else {
                $label.text(`${selected.length} ${cfg.plural}`);
            }
        }

        function setAllInternalFilter(type, checked) {
            setAllMultiFilter(type, checked);
        }

        function setAllMultiFilter(key, checked) {
            const cfg = mlodMultiFilterConfig[key];
            if (!cfg) return;
            $(cfg.cb).prop('checked', checked);
            updateMultiSelectLabel(key);
            syncExportUrl(cfg.tab);
            reloadMlodTable(cfg.tab, true);
        }

        function reloadMlodTable(tab, resetPage = false) {
            if (resetPage) mlodState[tab].page = 1;
            const colspan = tab === 'internal' ? 7 : 5;
            $(`#${tab}TableBody`).html(
                `<tr><td colspan="${colspan}" class="px-4 py-10 text-center text-sm text-gray-400">Memuat data...</td></tr>`
            );

            const queryParams = {
                status: $(`#${tab}StatusFilter`).val()
            };
            if (tab === 'internal') {
                const depts = getSelectedFilterValues('dept');
                const divs = getSelectedFilterValues('div');
                if (depts.length > 0) queryParams.dept = depts;
                if (divs.length > 0) queryParams.div = divs;
            } else if (tab === 'external') {
                const sources = getSelectedFilterValues('externalSource');
                const years = getSelectedFilterValues('externalYear');
                if (sources.length > 0) queryParams.source = sources;
                if (years.length > 0) queryParams.year = years;
            } else {
                const sources = getSelectedFilterValues('archiveSource');
                const years = getSelectedFilterValues('archiveYear');
                if (sources.length > 0) queryParams.source = sources;
                if (years.length > 0) queryParams.year = years;
            }

            $.get(`${mlodRoutes.dataBase}/${tab}`, queryParams).done(function(res) {
                updateCounts(res.counts);
                const rows = res.data || [];
                mlodState[tab].rows = rows;
                mlodState[tab].loaded = true;

                if (tab === 'internal') {
                    internalRows = {};
                    rows.forEach(r => {
                        internalRows[r.id] = r;
                    });
                } else if (tab === 'external') {
                    externalRows = {};
                    externalOptions = rows.map(r => {
                        externalRows[r.id] = r;
                        return {
                            id: r.id,
                            year_of_issue: r.year_of_issue,
                            doc_title: r.doc_title
                        };
                    });
                } else {
                    archiveRows = {};
                    archiveOptions = rows.map(r => {
                        archiveRows[r.id] = r;
                        return {
                            id: r.id,
                            year: r.year,
                            doc_title: r.doc_title
                        };
                    });
                }

                renderMlodTable(tab);
            }).fail(function() {
                $(`#${tab}TableBody`).html(
                    `<tr><td colspan="${colspan}" class="px-4 py-10 text-center text-sm text-red-500">Gagal memuat data.</td></tr>`
                );
            });
        }

        function syncExportUrl(tab) {
            const params = new URLSearchParams();
            const st = ($(`#${tab}StatusFilter`).val() || '').trim();
            const kw = ($(`#${tab}Search`).val() || '').trim();
            if (st) params.set('status', st);
            if (kw) params.set('search', kw);
            if (tab === 'internal') {
                const depts = getSelectedFilterValues('dept');
                const divs = getSelectedFilterValues('div');
                depts.forEach(v => params.append('dept[]', v));
                divs.forEach(v => params.append('div[]', v));
            } else if (tab === 'external') {
                const sources = getSelectedFilterValues('externalSource');
                const years = getSelectedFilterValues('externalYear');
                sources.forEach(v => params.append('source[]', v));
                years.forEach(v => params.append('year[]', v));
            } else {
                const sources = getSelectedFilterValues('archiveSource');
                const years = getSelectedFilterValues('archiveYear');
                sources.forEach(v => params.append('source[]', v));
                years.forEach(v => params.append('year[]', v));
            }
            const qs = params.toString();

            if (tab === 'internal') {
                $('#exportInternalBtn').attr('href', `${mlodRoutes.internalExportBase}${qs ? '?' + qs : ''}`);
            } else if (tab === 'external') {
                $('#exportExternalBtn').attr('href', `${mlodRoutes.externalExportBase}${qs ? '?' + qs : ''}`);
            } else {
                $('#exportArchiveBtn').attr('href', `${mlodRoutes.archiveExportBase}${qs ? '?' + qs : ''}`);
            }
        }

        function switchMlodTab(tab) {
            activeTab = tab;

            $('.mlod-tab-btn').each(function() {
                const isTarget = $(this).data('mlod-tab') === tab;
                $(this)
                    .toggleClass('border-brand-600 text-brand-600 dark:border-brand-400 dark:text-brand-400',
                        isTarget)
                    .toggleClass(
                        'border-transparent text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200',
                        !isTarget);
                $(this).find('.mlod-tab-badge')
                    .toggleClass('bg-brand-50 text-brand-600 dark:bg-brand-500/20 dark:text-brand-300', isTarget)
                    .toggleClass('bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400', !isTarget);
            });

            $('#tabPanelInternal').toggleClass('hidden', tab !== 'internal');
            $('#tabPanelExternal').toggleClass('hidden', tab !== 'external');
            $('#tabPanelArchive').toggleClass('hidden', tab !== 'archive');

            if (window.history && window.history.replaceState) {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', tab);
                window.history.replaceState({}, '', url.toString());
            }

            if (!mlodState[tab].loaded) {
                reloadMlodTable(tab, true);
            } else {
                renderMlodTable(tab);
            }
        }

        function renderAccessStatsBadge(tab, row) {
            const views = Number(row.view_count || 0);
            const downloads = Number(row.download_count || 0);
            const text = `View: ${views} &bull; Download: ${downloads}`;
            const title = tab === 'internal' ?
                `${row.doc_number || ''} — ${row.doc_title || ''}` :
                (row.doc_title || '');

            if (canManageMlod && row.access_logs_url) {
                return `<div class="mt-1"><button type="button" onclick="openMlodAccessLogs('${tab}', ${row.id})" title="Lihat riwayat siapa saja yang view/download" class="inline-flex items-center gap-1 rounded-md bg-gray-100 px-1.5 py-0.5 text-[10px] font-medium text-gray-600 hover:bg-brand-50 hover:text-brand-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-brand-500/15 dark:hover:text-brand-300 cursor-pointer">${text}</button></div>`;
            }

            return `<div class="mt-1"><span class="inline-flex items-center rounded-md bg-gray-100 px-1.5 py-0.5 text-[10px] font-medium text-gray-500 dark:bg-gray-800 dark:text-gray-400">${text}</span></div>`;
        }

        function openMlodAccessLogs(tab, id) {
            const row = tab === 'internal' ? internalRows[id] : (tab === 'external' ? externalRows[id] : archiveRows[id]);
            if (!row || !row.access_logs_url || typeof window.openDocumentAccessLogModal !== 'function') return;
            const title = tab === 'internal' ?
                `${row.doc_number || ''} — ${row.doc_title || ''}` :
                (row.doc_title || '');
            window.openDocumentAccessLogModal(row.access_logs_url, title);
        }

        function openMlodDocumentViewer(tab, id) {
            const row = tab === 'internal' ? internalRows[id] : (tab === 'external' ? externalRows[id] : archiveRows[id]);
            if (!row || !row.has_file || typeof window.openCustomPdfViewer !== 'function') return;

            const title = tab === 'internal' ?
                `${row.doc_number || ''} — ${row.doc_title || ''}` :
                (row.doc_title || '');

            window.openCustomPdfViewer({
                title: title,
                streamUrl: row.stream_url || row.view_url || row.download_url,
                downloadUrl: row.download_url,
                isPdf: row.is_pdf !== false,
                onDownloaded: function() {
                    reloadMlodTable(tab, false);
                }
            });
        }

        function openHistoryDocumentViewer(idx) {
            const entries = window.currentHistoryEntries || [];
            const entry = entries[idx];
            if (!entry || !entry.has_file || typeof window.openCustomPdfViewer !== 'function') return;
            window.openCustomPdfViewer({
                title: `${entry.doc_number || ''} Rev.${entry.revision_number ?? 0}`,
                streamUrl: entry.view_url,
                downloadUrl: entry.download_url,
                isPdf: true,
                onDownloaded: () => reloadMlodTable('internal', false)
            });
        }

        function getHistoryEventBadgeClass(eventType) {
            switch (eventType) {
                case 'Issued':
                    return 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30';
                case 'Revised':
                    return 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30';
                case 'Obsoleted':
                    return 'bg-red-50 text-red-700 border-red-200 dark:bg-red-500/15 dark:text-red-300 dark:border-red-500/30';
                case 'Created':
                    return 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-500/15 dark:text-sky-300 dark:border-sky-500/30';
                case 'Updated':
                case 'Imported':
                case 'File Uploaded':
                    return 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30';
                default:
                    return 'bg-gray-100 text-gray-700 border-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700';
            }
        }

        function openHistoryModal(id) {
            const row = internalRows[id];
            if (!row || !row.history_url) return;

            $('#historyModalTitle').text(`Riwayat Dokumen: ${row.doc_number || ''}`);
            $('#historyModalBadge').text(`Versi Aktif: Rev. ${row.revision_number ?? 0}`).removeClass('hidden');
            $('#historyModalMeta').text(
                `${row.doc_title || '-'} • Issue Date: ${row.issue_date_formatted || '-'} • Status: ${row.status || '-'}`
            );
            $('#historyTimelineBody').html(
                '<div class="py-10 text-center text-sm text-gray-400">Memuat riwayat dokumen...</div>');
            openModal('historyModal');

            $.get(row.history_url).done(function(res) {
                const doc = res.document || {};
                const items = res.history || [];
                window.currentHistoryEntries = items;

                $('#historyModalTitle').text(`Riwayat Dokumen: ${doc.doc_number || row.doc_number}`);
                $('#historyModalBadge').text(`Versi Aktif: Rev. ${doc.revision_number ?? 0}`).removeClass('hidden');
                $('#historyModalMeta').text(
                    `${doc.doc_title || '-'} • Issue Date: ${doc.issue_date_formatted || '-'} • Status: ${doc.status || '-'}`
                );

                if (!items.length) {
                    $('#historyTimelineBody').html(
                        '<div class="py-10 text-center text-sm text-gray-400">Belum ada riwayat perubahan untuk dokumen ini.</div>'
                    );
                    return;
                }

                const html = items.map(function(entry, idx) {
                    const eventCls = getHistoryEventBadgeClass(entry.event_type);
                    const changesHtml = Array.isArray(entry.changes) && entry.changes.length ?
                        `<div class="mt-2.5 rounded-xl border border-gray-200 bg-gray-50/70 p-3 dark:border-gray-800 dark:bg-gray-800/40">
                            <p class="mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Perubahan Field</p>
                            <ul class="space-y-1 text-xs text-gray-700 dark:text-gray-300">
                                ${entry.changes.map(c => `<li><span class="font-semibold">${escHtml(c.label)}:</span> <span class="text-gray-500 line-through">${escHtml(c.old)}</span> &rarr; <span class="font-semibold text-gray-900 dark:text-white">${escHtml(c.new)}</span></li>`).join('')}
                            </ul>
                        </div>` : '';

                    const beforeAfterHtml = (entry.detail_before || entry.detail_after) ?
                        `<div class="mt-2.5 grid grid-cols-1 gap-2 sm:grid-cols-2">
                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-2.5 text-xs dark:border-gray-800 dark:bg-gray-800/40">
                                <span class="text-[10px] font-semibold uppercase text-gray-500">Before</span>
                                <p class="mt-0.5 whitespace-pre-line text-gray-700 dark:text-gray-300">${escHtml(entry.detail_before || '-')}</p>
                            </div>
                            <div class="rounded-xl border border-brand-200 bg-brand-50/40 p-2.5 text-xs dark:border-brand-500/30 dark:bg-brand-500/10">
                                <span class="text-[10px] font-semibold uppercase text-brand-700 dark:text-brand-300">After</span>
                                <p class="mt-0.5 whitespace-pre-line text-gray-800 dark:text-gray-200">${escHtml(entry.detail_after || '-')}</p>
                            </div>
                        </div>` : '';

                    const rfdLinkHtml = entry.rfd_url ?
                        `<a href="${escHtml(entry.rfd_url)}" class="inline-flex items-center gap-1 rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700 hover:bg-indigo-100 dark:border-indigo-500/30 dark:bg-indigo-500/15 dark:text-indigo-300">${escHtml(entry.req_number || 'Lihat RFD')}</a>` :
                        '';

                    const fileActionsHtml = entry.has_file ?
                        `<button type="button" onclick="openHistoryDocumentViewer(${idx})" class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 hover:bg-emerald-100 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300 cursor-pointer">Preview / Download</button>` :
                        '';

                    return `
                        <div class="rounded-2xl border ${idx === 0 ? 'border-indigo-200 bg-indigo-50/20 dark:border-indigo-500/30 dark:bg-indigo-500/5' : 'border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.02]'} p-4">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold ${eventCls}">${escHtml(entry.event_type)}</span>
                                    <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300">Rev. ${escHtml(entry.revision_number)}</span>
                                    <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-400">${escHtml(entry.source)}</span>
                                    ${idx === 0 ? '<span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold uppercase text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">Terbaru</span>' : ''}
                                </div>
                                <span class="text-xs font-medium text-gray-500 dark:text-gray-400">${escHtml(entry.event_at_formatted)}</span>
                            </div>

                            <div class="mt-2 text-xs text-gray-600 dark:text-gray-300">
                                <span class="font-semibold text-gray-800 dark:text-white">${escHtml(entry.doc_title)}</span>
                                &bull; Oleh: <span class="font-medium">${escHtml(entry.actor_name)}</span>
                                &bull; Issue Date: <span>${escHtml(entry.issue_date_formatted)}</span>
                                ${entry.revision_date_formatted && entry.revision_date_formatted !== '-' ? `&bull; Rev Date: <span>${escHtml(entry.revision_date_formatted)}</span>` : ''}
                            </div>

                            ${entry.notes ? `<p class="mt-1.5 text-xs text-gray-500 dark:text-gray-400">${escHtml(entry.notes)}</p>` : ''}
                            ${beforeAfterHtml}
                            ${changesHtml}

                            ${(rfdLinkHtml || fileActionsHtml) ? `
                                                    <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-gray-100 pt-2.5 dark:border-gray-800">
                                                        ${fileActionsHtml}
                                                        ${rfdLinkHtml}
                                                        ${entry.original_file_name ? `<span class="ml-auto truncate text-[11px] text-gray-400">${escHtml(entry.original_file_name)}</span>` : ''}
                                                    </div>` : ''}
                        </div>`;
                }).join('');

                $('#historyTimelineBody').html(html);
            }).fail(function() {
                $('#historyTimelineBody').html(
                    '<div class="py-10 text-center text-sm text-red-500">Gagal memuat riwayat dokumen.</div>');
            });
        }

        @if ($canManageMlod)
            function openInternalModal(mode, id = null) {
                const $form = $('#internalForm');
                $form[0].reset();

                if (mode === 'edit' && id && internalRows[id]) {
                    const row = internalRows[id];
                    $('#internalModalTitle').text('Edit MLOD Internal');
                    $form.attr('action', `${mlodRoutes.internalUpdateBase}/${row.id}`);
                    $('#internalMethod').val('PUT');
                    $('#int_doc_number').val(row.doc_number || '');
                    $('#int_doc_title').val(row.doc_title || '');
                    $('#int_type_of_doc').val(row.type_of_doc || 'SOP');
                    $('#int_dept').val(row.dept || 'Engineering');
                    $('#int_div').val(row.div || 'Technical');
                    $('#int_revision_number').val(row.revision_number ?? 0);
                    $('#int_issue_date').val(row.issue_date || '');
                    $('#int_revision_date').val(row.revision_date || '');
                    $('#int_status').val(row.status || 'Aktif');
                    $('#int_pic').val(row.pic || '');
                } else {
                    $('#internalModalTitle').text('Add MLOD Internal');
                    $form.attr('action', mlodRoutes.internalStore);
                    $('#internalMethod').val('POST');
                }
                openModal('internalModal');
            }

            function openExternalModal(mode, id = null) {
                const $form = $('#externalForm');
                $form[0].reset();

                if (mode === 'edit' && id && externalRows[id]) {
                    const row = externalRows[id];
                    $('#externalModalTitle').text('Edit MLOD External');
                    $form.attr('action', `${mlodRoutes.externalUpdateBase}/${row.id}`);
                    $('#externalMethod').val('PUT');
                    $('#ext_year').val(row.year_of_issue || '');
                    $('#ext_status').val(row.status || 'Aktif');
                    $('#ext_source').val(row.source || '');
                    $('#ext_doc_title').val(row.doc_title || '');
                } else {
                    $('#externalModalTitle').text('Add MLOD External');
                    $form.attr('action', mlodRoutes.externalStore);
                    $('#externalMethod').val('POST');
                    $('#ext_year').val(new Date().getFullYear());
                }
                openModal('externalModal');
            }

            function openArchiveModal(mode, id = null) {
                const $form = $('#archiveForm');
                $form[0].reset();

                if (mode === 'edit' && id && archiveRows[id]) {
                    const row = archiveRows[id];
                    $('#archiveModalTitle').text('Edit Archive');
                    $form.attr('action', `${mlodRoutes.archiveUpdateBase}/${row.id}`);
                    $('#archiveMethod').val('PUT');
                    $('#arc_year').val(row.year || '');
                    $('#arc_status').val(row.status || 'Tersimpan');
                    $('#arc_source').val(row.source || '');
                    $('#arc_doc_title').val(row.doc_title || '');
                } else {
                    $('#archiveModalTitle').text('Add Archive');
                    $form.attr('action', mlodRoutes.archiveStore);
                    $('#archiveMethod').val('POST');
                    $('#arc_year').val(new Date().getFullYear());
                }
                openModal('archiveModal');
            }

            function openUploadModal(type) {
                const $form = $('#uploadForm');
                const $select = $('#uploadDocSelect');
                $form[0].reset();
                $select.empty();

                const list = type === 'external' ? externalOptions : archiveOptions;
                $('#uploadModalTitle').text(type === 'external' ? 'Upload File - MLOD External' : 'Upload File - Archive');
                $form.attr('action', type === 'external' ? mlodRoutes.externalUpload : mlodRoutes.archiveUpload);
                $form.data('target-tab', type);

                if (!list.length) {
                    $select.append('<option value="">Belum ada data — tambahkan row terlebih dahulu</option>');
                } else {
                    list.forEach(item => {
                        const yr = item.year_of_issue ?? item.year;
                        const label = `${yr} - ${item.doc_title}`;
                        const trimmed = label.length > 75 ? label.substring(0, 72) + '...' : label;
                        $select.append($('<option>', {
                            value: item.id,
                            text: trimmed
                        }));
                    });
                }
                openModal('uploadModal');
            }

            function openImportModal(tab) {
                const $form = $('#importForm');
                $form[0].reset();
                $form.data('target-tab', tab);
                $('#importTemplateLink').attr('href', `${mlodRoutes.templateBase}/${tab}`);

                if (tab === 'internal') {
                    $('#importModalTitle').text('Import Excel / CSV - MLOD Internal');
                    $form.attr('action', mlodRoutes.internalImport);
                    $('#importColumnsHint').text(
                        'Doc. Number, Doc. Title, Type of Doc, Dept, Div, Versi, Issue Date, Revision Date, Usage Status, PIC. Jika ada Doc. Number duplikat (di file atau sudah terdaftar), import akan ditolak untuk diperbaiki.'
                    );
                } else if (tab === 'external') {
                    $('#importModalTitle').text('Import Excel / CSV - MLOD External');
                    $form.attr('action', mlodRoutes.externalImport);
                    $('#importColumnsHint').text(
                        'Year Of Issue, Doc. Title, Source, Status (Aktif / Tidak Aktif). Jika ada data duplikat (di file atau sudah terdaftar), import akan ditolak untuk diperbaiki.'
                    );
                } else {
                    $('#importModalTitle').text('Import Excel / CSV - Archive');
                    $form.attr('action', mlodRoutes.archiveImport);
                    $('#importColumnsHint').text(
                        'Year, Doc. Title, Source, Status (Tersimpan / Sudah dimusnahkan / Tidak Aktif). Jika ada data duplikat (di file atau sudah terdaftar), import akan ditolak untuk diperbaiki.'
                    );
                }
                openModal('importModal');
            }

            function openBulkUploadModal(tab) {
                const $form = $('#bulkUploadForm');
                $form[0].reset();
                $form.data('target-tab', tab);
                $('#bulkFilesCount').text('Belum ada file dipilih.');
                $('#bulkFilesPreview').empty();

                const $defaultsBox = $('#bulkDefaultsFields');
                const $yearInput = $('#bulkYearInput');
                const $sourceInput = $('#bulkSourceInput');
                const $statusSelect = $('#bulkStatusSelect');
                const $filesInput = $('#bulkFilesInput');

                if (tab === 'internal') {
                    $('#bulkUploadModalTitle').text('Upload PDF / ZIP - MLOD Internal');
                    $('#bulkFilesLabel').text('Pilih File PDF (Satu/Banyak) atau Arsip (.zip)');
                    $filesInput.attr('accept', '.pdf,.zip,application/pdf,application/zip,application/x-zip-compressed');
                    $form.attr('action', mlodRoutes.internalBulkUpload);
                    $('#bulkUploadHint').html(
                        'Bisa pilih <strong>1 atau beberapa file PDF langsung</strong>, atau unggah <strong>.zip</strong> jika banyak (otomatis diekstrak). Karakter terlarang di Windows (<code>\\ / : * ? &quot; &lt; &gt; |</code>) pada <strong>Doc. Number</strong> cukup diganti <strong>spasi</strong>, <code>-</code>, atau <code>_</code> (misalnya <code>BAS MNL 01.pdf</code>, <code>BAS - MNL - 01.pdf</code>, atau <code>BAS-MNL-01.pdf</code> otomatis cocok ke <code>BAS/MNL/01</code>).'
                    );
                    $defaultsBox.addClass('hidden');
                    $yearInput.prop('required', false).removeAttr('name');
                    $sourceInput.prop('required', false);
                } else {
                    $defaultsBox.removeClass('hidden');
                    $yearInput.prop('required', true).val(new Date().getFullYear());
                    $sourceInput.prop('required', true);
                    $('#bulkFilesLabel').text('Pilih File Dokumen (PDF/Word/Excel) atau Arsip (.zip)');
                    $filesInput.attr('accept', '.pdf,.doc,.docx,.xls,.xlsx,.zip');

                    if (tab === 'external') {
                        $('#bulkUploadModalTitle').text('Upload File / ZIP - MLOD External');
                        $form.attr('action', mlodRoutes.externalBulkUpload);
                        $('#bulkUploadHint').text(
                            'Bisa pilih 1 atau beberapa file PDF/Word/Excel langsung, atau unggah .zip (otomatis diekstrak). Nama file dicocokkan berdasarkan Doc. Title. Jika belum ada dan opsi buat baris otomatis dicentang, baris baru dibuat memakai nama file.'
                        );
                        $('#bulkYearLabel').text('Default Year Of Issue');
                        $yearInput.attr('name', 'year_of_issue');
                        $sourceInput.val('External');
                        $statusSelect.html(
                            '<option value="Aktif">Aktif</option><option value="Tidak Aktif">Tidak Aktif</option>');
                    } else {
                        $('#bulkUploadModalTitle').text('Upload File / ZIP - Archive');
                        $form.attr('action', mlodRoutes.archiveBulkUpload);
                        $('#bulkUploadHint').text(
                            'Bisa pilih 1 atau beberapa file PDF/Word/Excel langsung, atau unggah .zip (otomatis diekstrak). Nama file dicocokkan berdasarkan Doc. Title. Jika belum ada dan opsi buat baris otomatis dicentang, baris baru dibuat memakai nama file.'
                        );
                        $('#bulkYearLabel').text('Default Year');
                        $yearInput.attr('name', 'year');
                        $sourceInput.val('Archive');
                        $statusSelect.html(
                            '<option value="Tersimpan">Tersimpan</option><option value="Sudah dimusnahkan">Sudah dimusnahkan</option><option value="Tidak Aktif">Tidak Aktif</option>'
                        );
                    }
                }
                openModal('bulkUploadModal');
            }

            @if (Auth::user()?->role === 'admin')
                function syncMlodInternalOrg() {
                    Swal.fire({
                        title: 'Sinkronkan Dept & Divisi?',
                        text: 'Kode Dept / Divisi (misal ENG, PRD, WRH) di MLOD Internal akan disesuaikan menjadi nama resmi sesuai Master Dept & Divisi.',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#af101a',
                        confirmButtonText: 'Ya, Sinkronkan',
                        cancelButtonText: 'Batal'
                    }).then(result => {
                        if (!result.isConfirmed) return;
                        Swal.fire({
                            title: 'Menyinkronkan...',
                            allowOutsideClick: false,
                            didOpen: () => Swal.showLoading()
                        });
                        $.ajax({
                            url: mlodRoutes.internalSyncOrg,
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') ||
                                    '{{ csrf_token() }}',
                                'Accept': 'application/json'
                            },
                            success: res => handleAjaxSuccess(res, 'internal', null),
                            error: showAjaxError
                        });
                    });
                }
            @endif

            function deleteMlodRow(tab, id) {
                const row = tab === 'internal' ?
                    internalRows[id] :
                    (tab === 'external' ? externalRows[id] : archiveRows[id]);
                if (!row) return;

                let confirmText = row.doc_title || 'Data akan dihapus permanen.';
                if (tab === 'internal') {
                    const relatedCount = row.related_requests_count || 0;
                    confirmText = relatedCount > 0 ?
                        `Dokumen ${row.doc_number} beserta ${relatedCount} data transaksi registrasi (RFD) yang terhubung akan ikut terhapus permanen.` :
                        `Dokumen ${row.doc_number} (${row.doc_title || ''}) akan dihapus permanen dari MLOD Internal.`;
                }

                Swal.fire({
                    title: 'Hapus data ini?',
                    text: confirmText,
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
                        success: res => handleAjaxSuccess(res, tab, null),
                        error: showAjaxError
                    });
                });
            }

            function bindAjaxForm(formSelector, fixedTab, modalId) {
                $(formSelector).on('submit', function(e) {
                    e.preventDefault();
                    const $form = $(this);
                    const targetTab = fixedTab || $form.data('target-tab') || activeTab;
                    const formData = new FormData(this);

                    Swal.fire({
                        title: 'Memproses...',
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    });

                    $.ajax({
                        url: $form.attr('action'),
                        method: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        success: res => handleAjaxSuccess(res, targetTab, modalId),
                        error: showAjaxError
                    });
                });
            }
        @endif

        $(document).ready(function() {
            switchMlodTab(activeTab);

            $('.mlod-tab-btn').on('click', function() {
                switchMlodTab($(this).data('mlod-tab'));
            });

            $('#internalStatusFilter').on('change', function() {
                syncExportUrl('internal');
                reloadMlodTable('internal', true);
            });

            Object.keys(mlodMultiFilterConfig).forEach(updateMultiSelectLabel);

            $('#internalDeptToggle').on('click', function(e) {
                e.stopPropagation();
                $('.mlod-action-menu, .mlod-multi-menu').addClass('hidden');
                $('#internalDivMenu').addClass('hidden');
                $('#internalDeptMenu').toggleClass('hidden');
            });
            $('#internalDivToggle').on('click', function(e) {
                e.stopPropagation();
                $('.mlod-action-menu, .mlod-multi-menu').addClass('hidden');
                $('#internalDeptMenu').addClass('hidden');
                $('#internalDivMenu').toggleClass('hidden');
            });
            $(document).on('click', '[data-multi-toggle]', function(e) {
                e.stopPropagation();
                const targetId = $(this).data('multi-toggle');
                $('.mlod-action-menu, #internalDeptMenu, #internalDivMenu').addClass('hidden');
                $('.mlod-multi-menu').not(`#${targetId}`).addClass('hidden');
                $(`#${targetId}`).toggleClass('hidden');
            });
            $(document).on('click', '[data-action-toggle]', function(e) {
                e.stopPropagation();
                const targetId = $(this).data('action-toggle');
                $('#internalDeptMenu, #internalDivMenu, .mlod-multi-menu').addClass('hidden');
                $('.mlod-action-menu').not(`#${targetId}`).addClass('hidden');
                $(`#${targetId}`).toggleClass('hidden');
            });
            $(document).on('click', '.mlod-action-menu button, .mlod-action-menu a', function() {
                $('.mlod-action-menu').addClass('hidden');
            });
            $(document).on('click', function(e) {
                if (!$(e.target).closest('#internalDeptDropdown').length) {
                    $('#internalDeptMenu').addClass('hidden');
                }
                if (!$(e.target).closest('#internalDivDropdown').length) {
                    $('#internalDivMenu').addClass('hidden');
                }
                if (!$(e.target).closest('.mlod-multi-dropdown').length) {
                    $('.mlod-multi-menu').addClass('hidden');
                }
                if (!$(e.target).closest('.mlod-action-dropdown').length) {
                    $('.mlod-action-menu').addClass('hidden');
                }
            });
            Object.entries(mlodMultiFilterConfig).forEach(([key, cfg]) => {
                $(document).on('change', cfg.cb, function() {
                    updateMultiSelectLabel(key);
                    syncExportUrl(cfg.tab);
                    reloadMlodTable(cfg.tab, true);
                });
            });
            $('#externalStatusFilter').on('change', function() {
                syncExportUrl('external');
                reloadMlodTable('external', true);
            });
            $('#archiveStatusFilter').on('change', function() {
                syncExportUrl('archive');
                reloadMlodTable('archive', true);
            });

            $('#internalSearch').on('input', function() {
                mlodState.internal.page = 1;
                syncExportUrl('internal');
                renderMlodTable('internal');
            });
            $('#externalSearch').on('input', function() {
                mlodState.external.page = 1;
                syncExportUrl('external');
                renderMlodTable('external');
            });
            $('#archiveSearch').on('input', function() {
                mlodState.archive.page = 1;
                syncExportUrl('archive');
                renderMlodTable('archive');
            });

            $(document).on('click', '[data-mlod-page]', function() {
                const tabTarget = $(this).data('mlod-tab-target');
                const p = parseInt($(this).data('mlod-page'), 10);
                if (tabTarget && mlodState[tabTarget] && !isNaN(p) && p >= 1) {
                    mlodState[tabTarget].page = p;
                    renderMlodTable(tabTarget);
                }
            });

            if (canManageMlod) {
                $('#bulkFilesInput').on('change', function() {
                    const files = this.files ? Array.from(this.files) : [];
                    if (files.length > 0) {
                        $('#bulkFilesCount').text(`${files.length} file siap diunggah:`);
                        $('#bulkFilesPreview').html(files.map(file => {
                            const kb = Math.max(1, Math.round(file.size / 1024));
                            const tag = file.name.toLowerCase().endsWith('.zip') ? '[ZIP] ' :
                                '';
                            return `<li class="truncate">&bull; ${tag}${escHtml(file.name)} (${kb} KB)</li>`;
                        }).join(''));
                    } else {
                        $('#bulkFilesCount').text('Belum ada file dipilih.');
                        $('#bulkFilesPreview').empty();
                    }
                });

                bindAjaxForm('#internalForm', 'internal', 'internalModal');
                bindAjaxForm('#externalForm', 'external', 'externalModal');
                bindAjaxForm('#archiveForm', 'archive', 'archiveModal');
                bindAjaxForm('#uploadForm', null, 'uploadModal');
                bindAjaxForm('#importForm', null, 'importModal');
                bindAjaxForm('#bulkUploadForm', null, 'bulkUploadModal');
            }
        });
    </script>
@endpush
