@extends('layouts.admin')

@section('title', 'IMS Dashboard')
@section('panel_name', 'IMS Panel')
@section('panel_subtitle', 'Document Control')
@section('panel_home_url', route('ims.dashboard'))

@section('sidebar_menu')
    @include('ims.partials.sidebar-menu')
@endsection

@section('content')
    @php
        $user = Auth::user();
        $displayName = $user?->nama_lengkap ?: $user?->username ?? 'User';
    @endphp

    <!-- Page Header & Breadcrumb -->
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">IMS Dashboard</h1>
            <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">
                Integrated Management System &mdash; Document Control Workspace
            </p>
        </div>

        <nav aria-label="Breadcrumb">
            <ol class="flex items-center gap-1.5 text-sm">
                <li>
                    <a href="{{ route('ims.dashboard') }}"
                        class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                        IMS
                    </a>
                </li>
                <li class="text-gray-400">/</li>
                <li class="font-medium text-gray-800 dark:text-white/90">Dashboard</li>
            </ol>
        </nav>
    </div>

    <!-- Greeting Banner & Quick Actions -->
    <div
        class="mb-6 rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] sm:p-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <span
                    class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-500"></span>
                    Document Control Active
                </span>
                <h2 class="mt-3 text-lg font-semibold text-gray-900 dark:text-white">
                    Selamat datang, {{ $displayName }}
                </h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Departemen: <span
                        class="font-medium text-gray-700 dark:text-gray-300">{{ $user?->departemen ?? '-' }}</span>
                    &bull;
                    Jabatan: <span class="font-medium text-gray-700 dark:text-gray-300">{{ $user?->jabatan ?? '-' }}</span>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('ims.document-control.create') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-theme-xs transition-colors hover:bg-brand-600">
                    <x-heroicon-o-plus class="h-4 w-4" />
                    Registrasi Dokumen
                </a>
                <a href="{{ route('ims.document-control.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-theme-xs transition-colors hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                    <x-heroicon-o-table-cells class="h-4 w-4" />
                    Monitoring Data
                </a>
            </div>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4 md:gap-6">
        <div
            class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <div
                class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                <x-heroicon-o-document-text class="h-6 w-6" />
            </div>
            <div class="mt-4">
                <span class="text-sm text-gray-500 dark:text-gray-400">Active MLOD Documents</span>
                <h3 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $totalMasterDocs }}</h3>
                <div class="mt-2.5 flex flex-wrap items-center gap-1.5 text-[11px] font-semibold">
                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                        Ada File: {{ $mlodWithFileCount }}
                    </span>
                    <span class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">
                        Belum Ada File: {{ $mlodWithoutFileCount }}
                    </span>
                </div>
            </div>
        </div>

        <div
            class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <div
                class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400">
                <x-heroicon-o-clock class="h-6 w-6" />
            </div>
            <div class="mt-4">
                <span class="text-sm text-gray-500 dark:text-gray-400">Pending / In Progress</span>
                <h3 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $pendingCount }}</h3>
            </div>
        </div>

        <div
            class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <div
                class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
                <x-heroicon-o-check-circle class="h-6 w-6" />
            </div>
            <div class="mt-4">
                <span class="text-sm text-gray-500 dark:text-gray-400">Completed Requests</span>
                <h3 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $completedCount }}</h3>
            </div>
        </div>

        <div
            class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <div
                class="flex h-11 w-11 items-center justify-center rounded-xl bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-400">
                <x-heroicon-o-arrow-path class="h-6 w-6" />
            </div>
            <div class="mt-4">
                <span class="text-sm text-gray-500 dark:text-gray-400">Revision / Rejected</span>
                <h3 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $revisionOrRejectedCount }}</h3>
            </div>
        </div>
    </div>

    <!-- Recent Requests Table -->
    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4 dark:border-gray-800">
            <div>
                <h3 class="text-base font-semibold text-gray-900 dark:text-white">Pengajuan Terbaru</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">5 pengajuan RFD terakhir di Document Control</p>
            </div>
            <a href="{{ route('ims.document-control.index') }}"
                class="text-sm font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400">
                Lihat Semua &rarr;
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead
                    class="bg-gray-50 text-xs font-semibold uppercase text-gray-500 dark:bg-white/[0.02] dark:text-gray-400">
                    <tr>
                        <th class="px-6 py-3">Req No.</th>
                        <th class="px-6 py-3">Document</th>
                        <th class="px-6 py-3">Type</th>
                        <th class="px-6 py-3">Dept</th>
                        <th class="px-6 py-3">Current Step</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse ($recentRequests as $item)
                        @php
                            $badgeClass = match ($item->status) {
                                'Completed'
                                    => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400',
                                'Revision' => 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400',
                                'Rejected' => 'bg-red-50 text-red-700 dark:bg-red-500/15 dark:text-red-400',
                                'In Progress' => 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400',
                                default => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
                            };
                        @endphp
                        <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                            <td class="whitespace-nowrap px-6 py-3.5 font-semibold text-gray-900 dark:text-white">
                                {{ $item->req_number }}
                            </td>
                            <td class="px-6 py-3.5">
                                <p class="font-medium text-gray-900 dark:text-white">{{ $item->doc_number }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $item->doc_title }}</p>
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-gray-600 dark:text-gray-300">
                                <span class="block text-xs font-medium">{{ $item->type_of_doc }}</span>
                                <span class="text-[11px] text-gray-400">{{ $item->type_of_req }}</span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-gray-600 dark:text-gray-300">
                                {{ $item->dept }}
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5">
                                @if ($item->current_step_role)
                                    <span
                                        class="rounded-md bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                        {{ $item->current_step_role }}
                                    </span>
                                @else
                                    <span class="text-xs text-gray-400">&mdash;</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5">
                                <span
                                    class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badgeClass }}">
                                    {{ $item->status }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-right">
                                <a href="{{ route('ims.document-control.show', $item) }}"
                                    class="inline-flex items-center gap-1 rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                Belum ada data pengajuan dokumen. Klik <a href="{{ route('ims.document-control.create') }}"
                                    class="font-semibold text-brand-600 hover:underline">Registrasi Dokumen</a> untuk
                                membuat pengajuan pertama.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
