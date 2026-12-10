@extends('layouts.admin')

@section('title', $documentRequest->req_number . ' - Detail RFD')
@section('panel_name', 'IMS Panel')
@section('panel_subtitle', 'Document Control')
@section('panel_home_url', route('ims.dashboard'))

@section('sidebar_menu')
    @include('ims.partials.sidebar-menu')
@endsection

@section('content')
    @php
        $badgeClass = match ($documentRequest->status) {
            'Completed' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400',
            'Revision' => 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400',
            'Rejected' => 'bg-red-50 text-red-700 dark:bg-red-500/15 dark:text-red-400',
            'In Progress' => 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400',
            default => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
        };
    @endphp

    <!-- Page Header & Breadcrumb -->
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ route('ims.document-control.index') }}"
                class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-gray-200 bg-white text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                <x-heroicon-o-arrow-left class="h-4 w-4" />
            </a>
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-xl font-bold text-gray-900 dark:text-white">{{ $documentRequest->req_number }}</h1>
                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badgeClass }}">
                        {{ $documentRequest->status }}
                    </span>
                    @if ($documentRequest->revision_count > 0)
                        <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">
                            Revisi: {{ min($documentRequest->revision_count, $maxRevisions) }}/{{ $maxRevisions }}
                        </span>
                    @endif
                </div>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                    Diajukan {{ $documentRequest->request_date?->format('d M Y') }} oleh {{ $documentRequest->requester_name }}
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('ims.document-control.pdf', [$documentRequest, 'v' => $documentRequest->updated_at?->timestamp]) }}" target="_blank"
                class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-sm font-semibold text-white shadow-theme-xs hover:bg-brand-600">
                <x-heroicon-o-printer class="h-4 w-4" />
                Cetak Form RFD (PDF)
            </a>
            <button type="button" onclick="openPdfReviewModal('attachment')"
                class="inline-flex items-center gap-2 rounded-xl border border-brand-200 bg-brand-50 px-4 py-2 text-sm font-semibold text-brand-700 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300 cursor-pointer">
                <x-heroicon-o-eye class="h-4 w-4" />
                Review PDF
            </button>
            <a href="{{ route('ims.document-control.download', [$documentRequest, 'download' => 1]) }}"
                class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                <x-heroicon-o-document-arrow-down class="h-4 w-4" />
                Unduh Lampiran
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Row 1: Detail Pengajuan RFD + Approval Flow -->
    <div class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-12 items-start">
        <!-- Left Column: Detail Pengajuan RFD -->
        <div class="lg:col-span-8">
            <!-- RFD Metadata Card -->
            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                <h2 class="mb-4 text-base font-semibold text-gray-900 dark:text-white">Detail Pengajuan RFD</h2>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 text-sm">
                    <div>
                        <span class="text-xs text-gray-400 uppercase">Req Date</span>
                        <p class="mt-0.5 font-medium text-gray-900 dark:text-white">{{ $documentRequest->request_date?->format('d M Y') }}</p>
                    </div>
                    <div>
                        <span class="text-xs text-gray-400 uppercase">Name</span>
                        <p class="mt-0.5 font-medium text-gray-900 dark:text-white">{{ $documentRequest->requester_name }}</p>
                    </div>
                    <div>
                        <span class="text-xs text-gray-400 uppercase">Dept / Divisi (Bagian)</span>
                        <p class="mt-0.5 font-medium text-gray-900 dark:text-white">{{ $documentRequest->dept }} / {{ $documentRequest->div }}</p>
                    </div>
                    <div>
                        <span class="text-xs text-gray-400 uppercase">Type of Req</span>
                        <p class="mt-0.5 font-medium text-gray-900 dark:text-white">
                            {{ $documentRequest->type_of_req }}
                            @if ($documentRequest->type_of_req === 'Revise' && $documentRequest->revision_number)
                                (Rev. {{ $documentRequest->revision_number }})
                            @endif
                        </p>
                    </div>
                    <div>
                        <span class="text-xs text-gray-400 uppercase">Type of Doc</span>
                        <p class="mt-0.5 font-medium text-gray-900 dark:text-white">{{ $documentRequest->type_of_doc }}</p>
                    </div>
                    <div>
                        <span class="text-xs text-gray-400 uppercase">Doc. Number</span>
                        <p class="mt-0.5 font-semibold text-brand-600 dark:text-brand-400">{{ $documentRequest->doc_number }}</p>
                    </div>
                    @if ($documentRequest->issue_date || ($documentRequest->status === 'Completed' && $documentRequest->masterDocument?->issue_date))
                        <div>
                            <span class="text-xs text-gray-400 uppercase">Issue Date</span>
                            <p class="mt-0.5 font-medium text-gray-900 dark:text-white">
                                {{ ($documentRequest->issue_date ?? $documentRequest->masterDocument?->issue_date)?->format('d M Y') }}
                            </p>
                        </div>
                    @endif
                    <div class="sm:col-span-2 lg:col-span-3">
                        <span class="text-xs text-gray-400 uppercase">Doc. Title</span>
                        <p class="mt-0.5 font-medium text-gray-900 dark:text-white">{{ $documentRequest->doc_title }}</p>
                    </div>
                </div>

                <!-- Before vs After -->
                <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-900/50">
                        <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Detail &mdash; Before</span>
                        <p class="mt-2 whitespace-pre-line text-sm text-gray-700 dark:text-gray-300">{{ $documentRequest->detail_before }}</p>
                    </div>
                    <div class="rounded-xl border border-brand-200 bg-brand-50/40 p-4 dark:border-brand-500/30 dark:bg-brand-500/10">
                        <span class="text-xs font-semibold uppercase tracking-wider text-brand-700 dark:text-brand-300">Detail &mdash; After</span>
                        <p class="mt-2 whitespace-pre-line text-sm text-gray-800 dark:text-gray-200">{{ $documentRequest->detail_after }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Visual Approval Flow Stepper -->
        <div class="lg:col-span-4">
            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                <h2 class="mb-4 text-base font-semibold text-gray-900 dark:text-white">Approval Flow</h2>

                <ol class="space-y-4">
                    @foreach ($documentRequest->approvalSteps as $step)
                        @php
                            $isCurrent = in_array($documentRequest->status, ['Pending', 'In Progress', 'Revision'])
                                && $documentRequest->current_step_order === $step->step_order;

                            $circleClass = match (true) {
                                $step->status === 'Approved' => 'bg-emerald-500 text-white border-emerald-500',
                                $step->status === 'Revision' => 'bg-amber-500 text-white border-amber-500',
                                $step->status === 'Rejected' => 'bg-red-500 text-white border-red-500',
                                $isCurrent => 'bg-brand-500 text-white border-brand-500 ring-4 ring-brand-500/20',
                                default => 'bg-gray-100 text-gray-500 border-gray-300 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-700',
                            };
                        @endphp
                        <li class="relative flex gap-3.5">
                            <div class="flex flex-col items-center">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border text-xs font-bold {{ $circleClass }}">
                                    {{ $step->step_order }}
                                </span>
                                @if (!$loop->last)
                                    <span class="my-1 h-full w-px bg-gray-200 dark:bg-gray-700"></span>
                                @endif
                            </div>

                            <div class="pb-4 flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-sm font-semibold text-gray-900 dark:text-white">
                                        {{ $step->approver_role }}
                                    </p>
                                    <span class="text-[11px] font-semibold text-gray-500 dark:text-gray-400">
                                        {{ $step->status }}
                                    </span>
                                </div>

                                @php
                                    $stepInfo = $stepApprovers[$step->step_order] ?? null;
                                    $eligibleUsers = $stepInfo['users'] ?? collect();
                                    $sourceType = $stepInfo['source'] ?? 'fallback';
                                @endphp

                                @if ($stepInfo && !empty($stepInfo['scope']))
                                    <p class="mt-0.5 text-[11px] font-medium text-gray-500 dark:text-gray-400">
                                        {{ $stepInfo['scope'] }}
                                    </p>
                                @endif

                                @if ($step->status === 'Pending')
                                    @if ($eligibleUsers->isNotEmpty())
                                        <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px] text-gray-600 dark:text-gray-300">
                                            <span>Target Approver:</span>
                                            <span class="font-semibold text-gray-800 dark:text-white/90">
                                                {{ $eligibleUsers->map(fn ($u) => $u->nama_lengkap ?: $u->username)->implode(', ') }}
                                            </span>
                                            @if ($sourceType === 'master')
                                                <span class="rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                                                    Master Plotting
                                                </span>
                                            @else
                                                <span class="rounded bg-gray-100 px-1.5 py-0.5 text-[10px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-400">
                                                    Auto Jabatan
                                                </span>
                                            @endif
                                        </div>
                                    @else
                                        <p class="mt-1 text-[11px] font-medium text-amber-600 dark:text-amber-400">
                                            Belum ada user yang cocok di Master Approval / User Management untuk role &amp; dept/divisi ini.
                                            @if (Auth::user()?->role === 'admin')
                                                <a href="{{ route('approval-workflows.index') }}" class="underline hover:text-amber-700">Atur Plotting</a>
                                            @endif
                                        </p>
                                    @endif
                                @endif

                                @if ($step->approver)
                                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                        Oleh: {{ $step->approver->nama_lengkap ?: $step->approver->username }}
                                    </p>
                                @endif

                                @if ($step->acted_at)
                                    <p class="text-[11px] text-gray-400">
                                        {{ $step->acted_at->format('d M Y, H:i') }}
                                    </p>
                                @endif

                                @if ($step->remarks)
                                    <div class="mt-2 rounded-lg bg-gray-50 p-2.5 text-xs text-gray-700 dark:bg-gray-800/70 dark:text-gray-300">
                                        "{{ $step->remarks }}"
                                    </div>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </div>

    <!-- Row 2: Review Dokumen PDF + Tindakan Approval (sebelah kanan card preview) -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 items-start">
        <!-- Inline PDF Review Card -->
        <div class="{{ $canApprove ? 'lg:col-span-8' : 'lg:col-span-12' }}">
            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="flex flex-col gap-3 border-b border-gray-100 px-6 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-gray-800">
                    <div class="min-w-0">
                        <h2 class="text-base font-semibold text-gray-900 dark:text-white">Review Dokumen PDF</h2>
                        <p class="truncate text-xs text-gray-500 dark:text-gray-400">
                            File: {{ $documentRequest->original_file_name ?: basename((string) $documentRequest->file_path) }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <div class="inline-flex rounded-xl border border-gray-200 bg-gray-50 p-1 dark:border-gray-700 dark:bg-gray-800">
                            <button type="button" data-inline-pdf-tab="attachment" onclick="switchInlinePdfTab('attachment')"
                                class="inline-pdf-tab rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-brand-600 shadow-xs dark:bg-gray-900 dark:text-brand-400 cursor-pointer">
                                Lampiran Dokumen
                            </button>
                            <button type="button" data-inline-pdf-tab="rfd" onclick="switchInlinePdfTab('rfd')"
                                class="inline-pdf-tab rounded-lg px-3 py-1.5 text-xs font-medium text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white cursor-pointer">
                                Form RFD (Pengesahan)
                            </button>
                        </div>

                        <button type="button" onclick="openPdfReviewModal(currentInlinePdfTab)"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-brand-200 bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-700 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300 cursor-pointer">
                            <x-heroicon-o-arrows-pointing-out class="h-3.5 w-3.5" />
                            Perbesar
                        </button>

                        <button type="button" id="toggleInlinePdfBtn"
                            class="rounded-xl border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 cursor-pointer">
                            Sembunyikan
                        </button>
                    </div>
                </div>

                <div id="inlinePdfBody">
                    <iframe id="inlinePdfFrame"
                        src="{{ route('ims.document-control.download', $documentRequest) }}#toolbar=1&navpanes=0&view=FitH"
                        class="h-[520px] w-full border-0 bg-gray-100 dark:bg-gray-900"
                        title="Review Dokumen PDF"></iframe>
                    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 bg-gray-50/70 px-4 py-2 text-xs text-gray-500 dark:border-gray-800 dark:bg-white/[0.02] dark:text-gray-400">
                        <span>Preview tampil langsung di halaman tanpa mengunduh file.</span>
                        <div class="flex items-center gap-3">
                            <a id="inlinePdfOpenNewTab" href="{{ route('ims.document-control.download', $documentRequest) }}" target="_blank"
                                class="font-semibold text-brand-600 hover:underline dark:text-brand-400">
                                Buka di Tab Baru
                            </a>
                            <a href="{{ route('ims.document-control.download', [$documentRequest, 'download' => 1]) }}"
                                class="font-semibold text-gray-700 hover:underline dark:text-gray-200">
                                Unduh Lampiran
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Approval Action Panel -->
        @if ($canApprove)
            <div class="lg:col-span-4 lg:sticky lg:top-6">
                <div class="rounded-2xl border border-brand-200 bg-white p-6 shadow-theme-xs dark:border-brand-500/30 dark:bg-white/[0.03]">
                    <div class="mb-4">
                        <h2 class="text-base font-bold text-gray-900 dark:text-white">
                            Tindakan Approval: {{ $documentRequest->current_step_role }}
                        </h2>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            Pilih Approve untuk melanjutkan ke step berikutnya, Revision untuk mengembalikan ke pemohon, atau Reject.
                        </p>
                    </div>

                    @if ($documentRequest->revision_count >= $maxRevisions)
                        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
                            Pengajuan ini sudah menggunakan <strong>{{ $documentRequest->revision_count }}/{{ $maxRevisions }}</strong> kesempatan revisi (gabungan seluruh step). Memilih <strong>Revision</strong> lagi akan otomatis mengubah status pengajuan menjadi <strong>Rejected</strong>.
                        </div>
                    @endif

                    @php
                        $isDcCenterStep = $documentRequest->current_step_role === 'DC Center';
                    @endphp
                    <form id="approvalActionForm" method="POST" action="{{ route('ims.document-control.approve', $documentRequest) }}" class="space-y-4">
                        @csrf
                        @if ($isDcCenterStep)
                            <div>
                                <label for="issue_date" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">
                                    Issue Date <span class="text-red-500">*</span> <span class="font-normal normal-case text-gray-400">(wajib untuk Approve ke MLOD)</span>
                                </label>
                                <input type="date" name="issue_date" id="issue_date"
                                    value="{{ old('issue_date', $documentRequest->issue_date?->format('Y-m-d') ?? $documentRequest->masterDocument?->issue_date?->format('Y-m-d') ?? '') }}"
                                    class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2.5 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                                    Tanggal terbit dokumen ini akan disimpan sebagai Issue Date di MLOD Internal.
                                </p>
                            </div>
                        @endif

                        <div>
                            <label for="remarks" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">
                                Catatan / Remarks <span class="text-gray-400">(wajib untuk Revision / Reject)</span>
                            </label>
                            <textarea name="remarks" id="remarks" rows="5"
                                placeholder="Tulis catatan approval atau revisi di sini..."
                                class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2.5 text-sm text-gray-800 focus:border-brand-400 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white">{{ old('remarks') }}</textarea>
                        </div>

                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                            <button type="button" data-approval-action="Approved"
                                class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 cursor-pointer">
                                <x-heroicon-o-check class="h-4 w-4 shrink-0" />
                                Approve
                            </button>
                            <button type="button" data-approval-action="Revision"
                                class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-amber-500 px-3 py-2.5 text-sm font-semibold text-white hover:bg-amber-600 cursor-pointer">
                                <x-heroicon-o-arrow-path class="h-4 w-4 shrink-0" />
                                Revision
                            </button>
                            <button type="button" data-approval-action="Rejected"
                                class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-red-600 px-3 py-2.5 text-sm font-semibold text-white hover:bg-red-700 cursor-pointer">
                                <x-heroicon-o-x-mark class="h-4 w-4 shrink-0" />
                                Reject
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>

    <!-- Resubmit Revision Panel -->
    @if ($canResubmit)
        <div class="mt-6 rounded-2xl border border-amber-200 bg-white p-6 shadow-theme-xs dark:border-amber-500/30 dark:bg-white/[0.03]">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-gray-900 dark:text-white">Kirim Ulang Revisi Dokumen</h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Perbarui detail perubahan atau unggah ulang file PDF, lalu submit ulang ke {{ $documentRequest->current_step_role }}.
                    </p>
                </div>
                <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">
                    Revisi ke-{{ $documentRequest->revision_count }} dari {{ $maxRevisions }}
                </span>
            </div>

            @if ($documentRequest->revision_count >= $maxRevisions)
                <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50/70 px-4 py-2.5 text-xs font-medium text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                    Ini adalah kesempatan revisi terakhir ({{ $documentRequest->revision_count }}/{{ $maxRevisions }}). Jika masih dikembalikan untuk revisi lagi pada tahap mana pun, pengajuan akan otomatis ditolak (Rejected).
                </div>
            @endif

            <form id="resubmitForm" method="POST" action="{{ route('ims.document-control.resubmit', $documentRequest) }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">Doc. Number</label>
                        <input type="text" name="doc_number" value="{{ old('doc_number', $documentRequest->doc_number) }}" required
                            class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">Doc. Title</label>
                        <input type="text" name="doc_title" value="{{ old('doc_title', $documentRequest->doc_title) }}" required
                            class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    </div>
                </div>

                @if ($documentRequest->type_of_req === 'Revise')
                    <div class="max-w-xs">
                        <label class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">Revision Number</label>
                        <input type="number" name="revision_number" min="1" value="{{ old('revision_number', $documentRequest->revision_number) }}" required
                            class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    </div>
                @endif

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">Detail Before</label>
                        <textarea name="detail_before" rows="3" required
                            class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">{{ old('detail_before', $documentRequest->detail_before) }}</textarea>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">Detail After</label>
                        <textarea name="detail_after" rows="3" required
                            class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">{{ old('detail_after', $documentRequest->detail_after) }}</textarea>
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase text-gray-600 dark:text-gray-300">Ganti File PDF (Opsional)</label>
                    <input type="file" name="file_upload" accept="application/pdf,.pdf"
                        class="w-full rounded-xl border border-gray-200 bg-white p-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                </div>

                <button type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-600 cursor-pointer">
                    <x-heroicon-o-paper-airplane class="h-4 w-4" />
                    Submit Ulang Revisi
                </button>
            </form>
        </div>
    @endif

    <!-- Riwayat Perubahan Dokumen (History Log) -->
    @if (!empty($documentHistory))
        <div class="mt-6 rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-gray-900 dark:text-white">Riwayat Perubahan Dokumen (History Log)</h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Jejak penerbitan, revisi antar waktu, dan perubahan dokumen {{ $documentRequest->doc_number }} di MLOD Internal.
                    </p>
                </div>
                <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">
                    {{ count($documentHistory) }} Riwayat
                </span>
            </div>

            <div class="space-y-3">
                @foreach ($documentHistory as $entry)
                    @php
                        $isCurrentRfd = !empty($entry['req_number']) && $entry['req_number'] === $documentRequest->req_number;
                        $eventColor = match ($entry['event_type']) {
                            'Issued' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30',
                            'Revised' => 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30',
                            'Obsoleted' => 'bg-red-50 text-red-700 border-red-200 dark:bg-red-500/15 dark:text-red-300 dark:border-red-500/30',
                            'Created' => 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-500/15 dark:text-sky-300 dark:border-sky-500/30',
                            default => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30',
                        };
                    @endphp
                    <div class="rounded-xl border {{ $isCurrentRfd ? 'border-brand-300 bg-brand-50/20 dark:border-brand-500/40 dark:bg-brand-500/5' : 'border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.02]' }} p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $eventColor }}">
                                    {{ $entry['event_type'] }}
                                </span>
                                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                    Rev. {{ $entry['revision_number'] }}
                                </span>
                                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-400">
                                    {{ $entry['source'] }}
                                </span>
                                @if ($isCurrentRfd)
                                    <span class="rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-bold uppercase text-brand-700 dark:bg-brand-500/20 dark:text-brand-300">
                                        Dokumen Ini
                                    </span>
                                @endif
                            </div>
                            <span class="text-xs text-gray-500 dark:text-gray-400">{{ $entry['event_at_formatted'] }}</span>
                        </div>

                        <p class="mt-2 text-xs text-gray-600 dark:text-gray-300">
                            <span class="font-semibold text-gray-800 dark:text-white">{{ $entry['doc_title'] }}</span>
                            &bull; Oleh: <span class="font-medium">{{ $entry['actor_name'] }}</span>
                            &bull; Issue Date: {{ $entry['issue_date_formatted'] }}
                            @if ($entry['revision_date_formatted'] !== '-')
                                &bull; Rev Date: {{ $entry['revision_date_formatted'] }}
                            @endif
                        </p>

                        @if (!empty($entry['notes']))
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $entry['notes'] }}</p>
                        @endif

                        @if (!empty($entry['changes']))
                            <ul class="mt-2 space-y-0.5 rounded-lg bg-gray-50 p-2.5 text-xs text-gray-700 dark:bg-gray-800/60 dark:text-gray-300">
                                @foreach ($entry['changes'] as $change)
                                    <li>
                                        <span class="font-semibold">{{ $change['label'] }}:</span>
                                        <span class="text-gray-500 line-through">{{ $change['old'] }}</span>
                                        &rarr;
                                        <span class="font-semibold">{{ $change['new'] }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        @if (!empty($entry['has_file']) || !empty($entry['rfd_url']))
                            <div class="mt-2.5 flex flex-wrap items-center gap-2 pt-1">
                                @if (!empty($entry['has_file']))
                                    <a href="{{ $entry['view_url'] }}" target="_blank"
                                        class="rounded-lg border border-sky-200 bg-sky-50 px-2.5 py-1 text-xs font-medium text-sky-700 hover:bg-sky-100 dark:border-sky-500/30 dark:bg-sky-500/15 dark:text-sky-300">
                                        View PDF
                                    </a>
                                    <a href="{{ $entry['download_url'] }}"
                                        class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 hover:bg-emerald-100 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">
                                        Download
                                    </a>
                                @endif
                                @if (!empty($entry['rfd_url']) && !$isCurrentRfd)
                                    <a href="{{ $entry['rfd_url'] }}"
                                        class="rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700 hover:bg-indigo-100 dark:border-indigo-500/30 dark:bg-indigo-500/15 dark:text-indigo-300">
                                        Lihat {{ $entry['req_number'] }}
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Modal: Full-Width Review PDF -->
    <div id="pdfReviewModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/75 p-4 backdrop-blur-sm">
        <div class="flex h-[88vh] w-full max-w-6xl flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                <div class="flex flex-wrap items-center gap-3">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Review Dokumen PDF &mdash; {{ $documentRequest->req_number }}</h3>
                    <div class="inline-flex rounded-xl border border-gray-200 bg-gray-50 p-1 dark:border-gray-700 dark:bg-gray-800">
                        <button type="button" data-modal-pdf-tab="attachment" onclick="switchModalPdfTab('attachment')"
                            class="modal-pdf-tab rounded-lg bg-white px-3 py-1 text-xs font-semibold text-brand-600 shadow-xs dark:bg-gray-900 dark:text-brand-400 cursor-pointer">
                            Lampiran Dokumen
                        </button>
                        <button type="button" data-modal-pdf-tab="rfd" onclick="switchModalPdfTab('rfd')"
                            class="modal-pdf-tab rounded-lg px-3 py-1 text-xs font-medium text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white cursor-pointer">
                            Form RFD (Pengesahan)
                        </button>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <a id="modalPdfNewTab" href="{{ route('ims.document-control.download', $documentRequest) }}" target="_blank"
                        class="rounded-xl border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                        Buka di Tab Baru
                    </a>
                    <a id="modalPdfDownload" href="{{ route('ims.document-control.download', [$documentRequest, 'download' => 1]) }}"
                        class="rounded-xl border border-brand-200 bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-700 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300">
                        Unduh
                    </a>
                    <button type="button" onclick="closePdfReviewModal()"
                        class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-gray-800 cursor-pointer"
                        aria-label="Tutup">
                        <x-heroicon-o-x-mark class="h-5 w-5" />
                    </button>
                </div>
            </div>

            <div class="flex-1 bg-gray-100 dark:bg-gray-950">
                <iframe id="modalPdfFrame" src="about:blank" class="h-full w-full border-0" title="Review PDF Layar Lebar"></iframe>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const pdfUrls = {
        attachmentInline: "{{ route('ims.document-control.download', $documentRequest) }}",
        attachmentDownload: "{{ route('ims.document-control.download', [$documentRequest, 'download' => 1]) }}",
        rfd: "{{ route('ims.document-control.pdf', [$documentRequest, 'v' => $documentRequest->updated_at?->timestamp]) }}",
    };

    let currentInlinePdfTab = 'attachment';

    function switchInlinePdfTab(tab) {
        currentInlinePdfTab = tab;
        const targetUrl = tab === 'rfd' ? pdfUrls.rfd : pdfUrls.attachmentInline;

        $('.inline-pdf-tab').each(function() {
            const isActive = $(this).data('inline-pdf-tab') === tab;
            $(this)
                .toggleClass('bg-white text-brand-600 shadow-xs dark:bg-gray-900 dark:text-brand-400 font-semibold', isActive)
                .toggleClass('text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white font-medium', !isActive);
        });

        if ($('#inlinePdfBody').hasClass('hidden')) {
            $('#inlinePdfBody').removeClass('hidden');
            $('#toggleInlinePdfBtn').text('Sembunyikan');
        }

        if (typeof window.showAppLoader === 'function') {
            window.showAppLoader();
        }

        $('#inlinePdfFrame').attr('src', targetUrl + '#toolbar=1&navpanes=0&view=FitH');
        $('#inlinePdfOpenNewTab').attr('href', targetUrl);
    }

    function switchModalPdfTab(tab) {
        const inlineUrl = tab === 'rfd' ? pdfUrls.rfd : pdfUrls.attachmentInline;
        const downloadUrl = tab === 'rfd' ? pdfUrls.rfd : pdfUrls.attachmentDownload;

        $('.modal-pdf-tab').each(function() {
            const isActive = $(this).data('modal-pdf-tab') === tab;
            $(this)
                .toggleClass('bg-white text-brand-600 shadow-xs dark:bg-gray-900 dark:text-brand-400 font-semibold', isActive)
                .toggleClass('text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white font-medium', !isActive);
        });

        if (typeof window.showAppLoader === 'function') {
            window.showAppLoader();
        }

        $('#modalPdfFrame').attr('src', inlineUrl + '#toolbar=1&navpanes=0&view=FitH');
        $('#modalPdfNewTab').attr('href', inlineUrl);
        $('#modalPdfDownload').attr('href', downloadUrl);
    }

    function openPdfReviewModal(tab = 'attachment') {
        $('#pdfReviewModal').removeClass('hidden').addClass('flex');
        switchModalPdfTab(tab);
    }

    function closePdfReviewModal() {
        if (typeof window.hideAppLoader === 'function') {
            window.hideAppLoader();
        }
        $('#pdfReviewModal').addClass('hidden').removeClass('flex');
        $('#modalPdfFrame').attr('src', 'about:blank');
    }

    $(document).ready(function() {
        $('#inlinePdfFrame, #modalPdfFrame').on('load error', function() {
            const src = $(this).attr('src') || '';
            if (src !== '' && src !== 'about:blank' && typeof window.hideAppLoader === 'function') {
                window.hideAppLoader();
            }
        });

        $('#toggleInlinePdfBtn').on('click', function() {
            const $body = $('#inlinePdfBody');
            const willHide = !$body.hasClass('hidden');
            $body.toggleClass('hidden', willHide);
            $(this).text(willHide ? 'Tampilkan' : 'Sembunyikan');
        });

        $('#pdfReviewModal').on('click', function(e) {
            if (e.target === this) {
                closePdfReviewModal();
            }
        });

        $(document).on('keydown', function(e) {
            if (e.key === 'Escape' && !$('#pdfReviewModal').hasClass('hidden')) {
                closePdfReviewModal();
            }
        });
        function showAjaxError(xhr) {
            let htmlMsg = xhr.responseJSON?.message || 'Terjadi kesalahan saat memproses permintaan.';
            const errors = xhr.responseJSON?.errors;
            if (errors) {
                htmlMsg = '<ul class="text-left text-sm list-disc pl-5 space-y-1">' +
                    Object.values(errors).flat().map(msg => `<li>${msg}</li>`).join('') +
                    '</ul>';
            }
            Swal.fire({ icon: 'error', title: 'Gagal', html: htmlMsg });
        }

        const isDcCenterStep = @json($documentRequest->current_step_role === 'DC Center');

        $('[data-approval-action]').on('click', function() {
            const action = $(this).data('approval-action');
            const remarks = ($('#remarks').val() || '').trim();
            const issueDate = isDcCenterStep ? ($('#issue_date').val() || '').trim() : '';

            if (isDcCenterStep && action === 'Approved' && issueDate === '') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Issue Date Wajib Diisi',
                    text: 'Silakan isi Issue Date terlebih dahulu sebelum menyetujui dokumen ke MLOD.'
                });
                $('#issue_date').trigger('focus');
                return;
            }

            if ((action === 'Revision' || action === 'Rejected') && remarks === '') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Catatan Wajib Diisi',
                    text: `Silakan isi Remarks terlebih dahulu sebelum melakukan ${action}.`
                });
                $('#remarks').trigger('focus');
                return;
            }

            const willAutoReject = action === 'Revision' && {{ $documentRequest->revision_count }} >= {{ $maxRevisions }};
            const confirmTitle = willAutoReject
                ? 'Konfirmasi Auto-Reject?'
                : `Konfirmasi ${action}?`;
            const confirmText = willAutoReject
                ? `Batas maksimal {{ $maxRevisions }}x revisi sudah tercapai. Pengajuan {{ $documentRequest->req_number }} akan otomatis berstatus Rejected.`
                : (isDcCenterStep && action === 'Approved'
                    ? `Pengajuan {{ $documentRequest->req_number }} akan disetujui dengan Issue Date ${issueDate} dan disinkronkan ke MLOD.`
                    : `Pengajuan {{ $documentRequest->req_number }} akan diproses sebagai ${action}.`);

            Swal.fire({
                title: confirmTitle,
                text: confirmText,
                icon: willAutoReject ? 'warning' : 'question',
                showCancelButton: true,
                confirmButtonColor: (action === 'Approved' ? '#059669' : (willAutoReject || action === 'Rejected' ? '#dc2626' : '#d97706')),
                confirmButtonText: willAutoReject ? 'Ya, Proses Auto-Reject' : `Ya, ${action}`,
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (!result.isConfirmed) return;

                Swal.fire({
                    title: 'Memproses...',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                    url: $('#approvalActionForm').attr('action'),
                    method: 'POST',
                    data: { action: action, remarks: remarks, issue_date: issueDate },
                    success: function(res) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: res.message || 'Approval berhasil diproses.'
                        }).then(() => window.location.reload());
                    },
                    error: showAjaxError
                });
            });
        });

        $('#resubmitForm').on('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);

            Swal.fire({
                title: 'Mengirim ulang revisi...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.ajax({
                url: $(this).attr('action'),
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(res) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: res.message || 'Revisi berhasil dikirim ulang.'
                    }).then(() => window.location.reload());
                },
                error: showAjaxError
            });
        });
    });
</script>
@endpush
