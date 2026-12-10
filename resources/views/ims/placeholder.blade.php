@extends('layouts.admin')

@section('title', $module['title'])
@section('panel_name', 'IMS Panel')
@section('panel_subtitle', 'Integrated Management System')
@section('panel_home_url', route('ims.dashboard'))

@section('sidebar_menu')
    @include('ims.partials.sidebar-menu')
@endsection

@section('content')
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">{{ $module['title'] }}</h1>
            <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">{{ $module['subtitle'] }}</p>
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
                <li class="font-medium text-gray-800 dark:text-white/90">{{ $module['title'] }}</li>
            </ol>
        </nav>
    </div>

    <div
        class="rounded-2xl border border-dashed border-gray-300 bg-white p-8 text-center shadow-theme-xs dark:border-gray-700 dark:bg-white/[0.03] sm:p-12">
        <div
            class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
            <x-heroicon-o-wrench-screwdriver class="h-7 w-7" />
        </div>

        <span
            class="inline-flex items-center rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-amber-700 dark:bg-amber-500/15 dark:text-amber-400">
            Coming Soon
        </span>

        <h2 class="mt-4 text-lg font-bold text-gray-900 dark:text-white">{{ $module['title'] }}</h2>
        <p class="mx-auto mt-2 max-w-xl text-sm leading-relaxed text-gray-500 dark:text-gray-400">
            {{ $module['description'] }}
        </p>

        <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
            <a href="{{ route('ims.document-control.index') }}"
                class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-theme-xs hover:bg-brand-600">
                <x-heroicon-o-document-text class="h-4 w-4" />
                Ke Document Control
            </a>
            <a href="{{ route('ims.dashboard') }}"
                class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                Kembali ke Dashboard
            </a>
        </div>
    </div>
@endsection
