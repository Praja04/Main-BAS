@extends('layouts.admin')

@section('title', 'Registrasi Dokumen (RFD)')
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
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Registrasi Dokumen</h1>
            <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">
                REQUEST FOR DOCUMENT CREATION / REVISION
            </p>
        </div>

        <nav aria-label="Breadcrumb">
            <ol class="flex items-center gap-1.5 text-sm">
                <li>
                    <a href="{{ route('ims.dashboard') }}" class="text-gray-500 hover:text-gray-700 dark:text-gray-400">IMS</a>
                </li>
                <li class="text-gray-400">/</li>
                <li>
                    <a href="{{ route('ims.document-control.index') }}" class="text-gray-500 hover:text-gray-700 dark:text-gray-400">Document Control</a>
                </li>
                <li class="text-gray-400">/</li>
                <li class="font-medium text-gray-800 dark:text-white/90">Registrasi</li>
            </ol>
        </nav>
    </div>

    @if ($errors->any())
        <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
            <p class="font-semibold">Mohon lengkapi atau perbaiki isian berikut:</p>
            <ul class="mt-1.5 list-disc pl-5 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="rfdForm" action="{{ route('ims.document-control.store') }}" method="POST" enctype="multipart/form-data"
        class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        @csrf
        <input type="hidden" name="master_document_id" id="master_document_id" value="{{ old('master_document_id') }}">

        <div class="border-b border-gray-100 px-6 py-4 dark:border-gray-800">
            <h2 class="text-base font-bold tracking-wide text-gray-900 uppercase dark:text-white">
                REQUEST FOR DOCUMENT CREATION / REVISION
            </h2>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                Semua isian di RFD wajib diisi sebelum melakukan submit pengajuan.
            </p>
        </div>

        <div class="space-y-6 p-6">
            <!-- Section 1: Identitas Pengajuan -->
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="req_date" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">
                        Req Date <span class="text-red-500">*</span>
                    </label>
                    <input type="date" id="req_date" value="{{ $todayDate }}" readonly
                        class="w-full rounded-xl border border-gray-200 bg-gray-100 px-3.5 py-2.5 text-sm font-medium text-gray-700 cursor-not-allowed dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                    <p class="mt-1 text-[11px] text-gray-400">Auto fill tanggal hari ini</p>
                </div>

                <div>
                    <label for="requester_name" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">
                        Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="requester_name" id="requester_name" value="{{ old('requester_name', $defaultRequesterName ?? '') }}" required
                        placeholder="Masukkan nama pemohon"
                        class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2.5 text-sm text-gray-800 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                </div>

                <div>
                    <label for="dept" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">
                        Dept <span class="text-red-500">*</span>
                    </label>
                    <select name="dept" id="dept" required
                        class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2.5 text-sm text-gray-800 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        <option value="">-- Pilih Departemen --</option>
                        @foreach ($departments as $deptOption)
                            <option value="{{ $deptOption }}" {{ old('dept', $defaultDept ?? '') === $deptOption ? 'selected' : '' }}>
                                {{ $deptOption }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="div" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">
                        Div / Bagian <span class="text-red-500">*</span>
                    </label>
                    <select name="div" id="div" required
                        class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2.5 text-sm text-gray-800 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        <option value="">-- Pilih Divisi / Bagian --</option>
                        @if (isset($divisionItems) && $divisionItems->isNotEmpty())
                            @foreach ($divisionItems as $divItem)
                                <option value="{{ $divItem->name }}"
                                    data-dept-name="{{ $divItem->department?->name ?? '' }}"
                                    {{ old('div', $defaultDiv ?? '') === $divItem->name ? 'selected' : '' }}>
                                    {{ $divItem->name }}{{ $divItem->department ? ' (' . $divItem->department->name . ')' : '' }}
                                </option>
                            @endforeach
                        @else
                            @foreach ($divisions as $divOption)
                                <option value="{{ $divOption }}" data-dept-name=""
                                    {{ old('div', $defaultDiv ?? '') === $divOption ? 'selected' : '' }}>
                                    {{ $divOption }}
                                </option>
                            @endforeach
                        @endif
                    </select>
                </div>
            </div>

            <div class="h-px bg-gray-100 dark:bg-gray-800"></div>

            <!-- Section 2: Type of Req -->
            <div>
                <label class="mb-2 block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">
                    Type of Req <span class="text-red-500">*</span>
                </label>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    @foreach ($requestTypes as $reqType)
                        <label class="relative flex cursor-pointer items-center gap-3 rounded-xl border border-gray-200 bg-white p-3.5 transition-all hover:border-brand-300 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50/50 dark:border-gray-700 dark:bg-gray-900 dark:has-[:checked]:border-brand-400 dark:has-[:checked]:bg-brand-500/10">
                            <input type="radio" name="type_of_req" value="{{ $reqType }}"
                                {{ old('type_of_req', 'New Doc.') === $reqType ? 'checked' : '' }} required
                                class="h-4 w-4 text-brand-500 focus:ring-brand-500">
                            <span class="text-sm font-semibold text-gray-800 dark:text-white/90">{{ $reqType }}</span>
                        </label>
                    @endforeach
                </div>

                <!-- Conditional Revise Number -->
                <div id="reviseNumberWrapper" class="mt-3 {{ old('type_of_req') === 'Revise' ? '' : 'hidden' }}">
                    <div class="max-w-xs rounded-xl border border-amber-200 bg-amber-50/60 p-3.5 dark:border-amber-500/30 dark:bg-amber-500/10">
                        <label for="revision_number" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-amber-800 dark:text-amber-300">
                            Revisi Ke-Berapa <span class="text-red-500">*</span>
                        </label>
                        <input type="number" name="revision_number" id="revision_number" min="1" max="999"
                            value="{{ old('revision_number') }}" placeholder="Contoh: 1, 2, 3..."
                            class="w-full rounded-lg border border-amber-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-brand-400 focus:outline-none dark:border-amber-500/40 dark:bg-gray-900 dark:text-white">
                    </div>
                </div>
            </div>

            <!-- Section 3: Type of Doc + Live Approval Flow Preview -->
            <div>
                <label class="mb-2 block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">
                    Type of Doc <span class="text-red-500">*</span>
                </label>

                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach ($documentTypes as $docType)
                        <label class="relative flex cursor-pointer items-center gap-2.5 rounded-xl border border-gray-200 bg-white p-3 transition-all hover:border-brand-300 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50/50 dark:border-gray-700 dark:bg-gray-900 dark:has-[:checked]:border-brand-400 dark:has-[:checked]:bg-brand-500/10">
                            <input type="radio" name="type_of_doc" value="{{ $docType }}"
                                {{ old('type_of_doc') === $docType ? 'checked' : '' }} required
                                class="h-4 w-4 text-brand-500 focus:ring-brand-500">
                            <span class="text-sm font-medium text-gray-800 dark:text-white/90">{{ $docType }}</span>
                        </label>
                    @endforeach
                </div>

                <!-- Live Approval Flow Preview -->
                <div class="mt-3 rounded-xl border border-brand-200 bg-brand-50/50 p-4 dark:border-brand-500/30 dark:bg-brand-500/10">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-brand-700 dark:text-brand-300">
                            Alur Approval Otomatis
                        </span>
                        <span class="text-[11px] text-brand-600 dark:text-brand-400">
                            Setiap step akan mengirim notifikasi ke DC Center
                        </span>
                    </div>
                    <div id="approvalFlowPreview" class="mt-2.5 flex flex-wrap items-center gap-2 text-xs font-medium text-gray-500 dark:text-gray-400">
                        <span>Pilih Type of Doc untuk melihat urutan approval.</span>
                    </div>
                </div>
            </div>

            <div class="h-px bg-gray-100 dark:bg-gray-800"></div>

            <!-- Section 4: Doc. Number & Doc. Title + MLOD Picker -->
            <div>
                <div class="mb-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Informasi Dokumen</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Isi manual atau pilih dari daftar record MLOD (Master List of Documents).
                        </p>
                    </div>
                    <button type="button" id="openMlodModalBtn"
                        class="inline-flex items-center gap-2 rounded-xl border border-brand-300 bg-brand-50 px-3.5 py-2 text-xs font-semibold text-brand-700 transition-colors hover:bg-brand-100 dark:border-brand-500/40 dark:bg-brand-500/15 dark:text-brand-300 cursor-pointer">
                        <x-heroicon-o-magnifying-glass class="h-4 w-4" />
                        Pilih dari MLOD ({{ $mlodDocuments->count() }})
                    </button>
                </div>

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <div>
                        <label for="doc_number" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">
                            Doc. Number <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="doc_number" id="doc_number" value="{{ old('doc_number') }}" required
                            placeholder="Contoh: SOP-IMS-001"
                            class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2.5 text-sm text-gray-800 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                    </div>

                    <div>
                        <label for="doc_title" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">
                            Doc. Title <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="doc_title" id="doc_title" value="{{ old('doc_title') }}" required
                            placeholder="Masukkan judul dokumen"
                            class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2.5 text-sm text-gray-800 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                    </div>
                </div>
            </div>

            <!-- Section 5: Detail Before & After -->
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <label for="detail_before" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">
                        Detail &mdash; Before <span class="text-red-500">*</span>
                    </label>
                    <textarea name="detail_before" id="detail_before" rows="4" required
                        placeholder="Jelaskan kondisi sebelum perubahan (atau isi '-' / 'Dokumen Baru' untuk New Doc.)"
                        class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2.5 text-sm text-gray-800 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">{{ old('detail_before') }}</textarea>
                </div>

                <div>
                    <label for="detail_after" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">
                        Detail &mdash; After <span class="text-red-500">*</span>
                    </label>
                    <textarea name="detail_after" id="detail_after" rows="4" required
                        placeholder="Jelaskan isi / perubahan dokumen yang diajukan"
                        class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2.5 text-sm text-gray-800 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">{{ old('detail_after') }}</textarea>
                </div>
            </div>

            <!-- Section 6: Upload File PDF -->
            <div>
                <label for="file_upload" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300">
                    Upload File (Format PDF) <span class="text-red-500">*</span>
                </label>
                <input type="file" name="file_upload" id="file_upload" accept="application/pdf,.pdf" required
                    class="w-full rounded-xl border border-gray-200 bg-white p-2 text-sm text-gray-700 file:mr-4 file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-brand-700 hover:file:bg-brand-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:file:bg-brand-500/20 dark:file:text-brand-300">
                <p class="mt-2 flex items-center gap-1.5 text-xs font-semibold text-red-600 dark:text-red-400">
                    <x-heroicon-o-exclamation-circle class="h-4 w-4 shrink-0" />
                    Dokumen yang disubmit tanggal dokumennya harus sesuai dengan tgl request ({{ $todayDate }}). Maksimal 10 MB, format PDF.
                </p>
            </div>
        </div>

        <!-- Form Footer -->
        <div class="flex flex-col gap-3 border-t border-gray-100 bg-gray-50/60 px-6 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-gray-800 dark:bg-white/[0.02]">
            <p class="text-xs italic text-gray-500 dark:text-gray-400">
                Semua isian di RFD wajib diisi baru bisa disubmit.
            </p>
            <div class="flex items-center gap-3">
                <a href="{{ route('ims.document-control.index') }}"
                    class="rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                    Batal
                </a>
                <button type="submit"
                    class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-5 py-2.5 text-sm font-semibold text-white shadow-theme-xs transition-colors hover:bg-brand-600 cursor-pointer">
                    <x-heroicon-o-paper-airplane class="h-4 w-4" />
                    Submit Pengajuan
                </button>
            </div>
        </div>
    </form>

    <!-- MLOD Picker Modal -->
    <div id="mlodModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/60 p-4 backdrop-blur-sm">
        <div class="w-full max-w-3xl overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
            <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Master List of Documents (MLOD)</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Klik salah satu dokumen untuk mengisi Doc. Number & Doc. Title otomatis.</p>
                </div>
                <button type="button" id="closeMlodModalBtn"
                    class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-gray-800 cursor-pointer">
                    <x-heroicon-o-x-mark class="h-5 w-5" />
                </button>
            </div>

            <div class="border-b border-gray-100 px-6 py-3 dark:border-gray-800">
                <input type="text" id="mlodSearchInput" placeholder="Cari nomor atau judul dokumen di MLOD..."
                    class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2 text-sm text-gray-800 focus:border-brand-400 focus:bg-white focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white">
            </div>

            <div class="custom-scrollbar max-h-96 overflow-y-auto">
                @if ($mlodDocuments->isEmpty())
                    <div class="px-6 py-12 text-center text-sm text-gray-500 dark:text-gray-400">
                        Belum ada record dokumen di MLOD. Record MLOD akan otomatis terbentuk setelah pengajuan disetujui hingga DC Center.
                    </div>
                @else
                    <table class="w-full text-left text-sm">
                        <thead class="bg-gray-50 text-xs font-semibold uppercase text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                            <tr>
                                <th class="px-6 py-3">Doc. Number</th>
                                <th class="px-6 py-3">Doc. Title</th>
                                <th class="px-6 py-3">Type</th>
                                <th class="px-6 py-3">Rev</th>
                                <th class="px-6 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody id="mlodTableBody" class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach ($mlodDocuments as $mlod)
                                <tr data-mlod-row
                                    data-search="{{ strtolower($mlod->doc_number . ' ' . $mlod->doc_title . ' ' . $mlod->type_of_doc) }}"
                                    data-id="{{ $mlod->id }}"
                                    data-number="{{ $mlod->doc_number }}"
                                    data-title="{{ $mlod->doc_title }}"
                                    data-type="{{ $mlod->type_of_doc }}"
                                    data-rev="{{ $mlod->revision_number + 1 }}"
                                    class="cursor-pointer transition-colors hover:bg-brand-50/70 dark:hover:bg-brand-500/10">
                                    <td class="whitespace-nowrap px-6 py-3 font-semibold text-brand-600 dark:text-brand-400">
                                        {{ $mlod->doc_number }}
                                    </td>
                                    <td class="px-6 py-3 text-gray-800 dark:text-white/90">{{ $mlod->doc_title }}</td>
                                    <td class="whitespace-nowrap px-6 py-3 text-xs text-gray-500 dark:text-gray-400">{{ $mlod->type_of_doc }}</td>
                                    <td class="whitespace-nowrap px-6 py-3 text-xs text-gray-500 dark:text-gray-400">Rev. {{ $mlod->revision_number }}</td>
                                    <td class="whitespace-nowrap px-6 py-3">
                                        @php $isMlodActive = in_array($mlod->status, ['Aktif', 'Active']); @endphp
                                        <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $isMlodActive ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">
                                            {{ $mlod->status }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        const approvalMatrix = @json($approvalMatrix);
        const flowOverrides = @json($flowOverrides ?? []);
        const $reviseWrapper = $('#reviseNumberWrapper');
        const $reviseInput = $('#revision_number');
        const $previewEl = $('#approvalFlowPreview');

        function syncReviseVisibility() {
            const selected = $('input[name="type_of_req"]:checked').val();
            const isRevise = selected === 'Revise';
            $reviseWrapper.toggleClass('hidden', !isRevise);
            $reviseInput.prop('required', isRevise);
            if (!isRevise) {
                $reviseInput.val('');
            }
        }

        function escHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function getStepScopeText(role, deptVal, divVal) {
            if (role === 'SPV') {
                if (deptVal && divVal) return `${deptVal} • ${divVal}`;
                if (deptVal) return `${deptVal} • Pilih Div/Bagian`;
                return 'Dept & Div/Bagian terkait';
            }
            if (role === 'DH') {
                return deptVal ? `Dept ${deptVal}` : 'Dept terkait';
            }
            if (role === 'DC Center') {
                return 'IMS';
            }
            return '';
        }

        function resolveEffectiveFlow(selectedDoc, deptVal, divVal) {
            const deptNorm = String(deptVal || '').trim().toLowerCase();
            const divNorm = String(divVal || '').trim().toLowerCase();
            const docNorm = String(selectedDoc || '').trim().toLowerCase();

            let bestMatch = null;
            let bestScore = -1;

            (flowOverrides || []).forEach((ov) => {
                const oDept = String(ov.dept || '').trim().toLowerCase();
                const oDiv = String(ov.div || '').trim().toLowerCase();
                const oDoc = String(ov.type_of_doc || '').trim().toLowerCase();

                const deptOk = (oDept === 'all') || (deptNorm !== '' && oDept === deptNorm);
                const divOk = (oDiv === 'all') || (divNorm !== '' && oDiv === divNorm);
                const docOk = (oDoc === 'all') || (docNorm !== '' && oDoc === docNorm);

                if (!deptOk || !divOk || !docOk) return;

                const score = (oDept !== 'all' ? 4 : 0) + (oDiv !== 'all' ? 2 : 0) + (oDoc !== 'all' ? 1 : 0);
                if (score > bestScore) {
                    bestScore = score;
                    bestMatch = ov;
                }
            });

            if (bestMatch && Array.isArray(bestMatch.flow_roles) && bestMatch.flow_roles.length > 0) {
                return { steps: bestMatch.flow_roles, isOverride: true, notes: bestMatch.notes || '' };
            }

            return { steps: approvalMatrix[selectedDoc] || ['DH', 'DC Center'], isOverride: false, notes: '' };
        }

        function renderApprovalPreview() {
            const selectedDoc = $('input[name="type_of_doc"]:checked').val();
            if (!selectedDoc || !approvalMatrix[selectedDoc]) {
                $previewEl.html('<span>Pilih Type of Doc untuk melihat urutan approval.</span>');
                return;
            }

            const deptVal = ($('#dept').val() || '').trim();
            const divVal = ($('#div').val() || '').trim();
            const resolved = resolveEffectiveFlow(selectedDoc, deptVal, divVal);
            const steps = resolved.steps;

            const overrideBadge = resolved.isOverride
                ? `<span class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300" title="${escHtml(resolved.notes || 'Menggunakan aturan pengecualian Master Approval')}">Alur Khusus (Override)</span>`
                : '';

            const html = steps.map((role, idx) => {
                const scope = getStepScopeText(role, deptVal, divVal);
                const scopeTag = scope
                    ? `<span class="text-[11px] font-normal text-gray-500 dark:text-gray-400">(${escHtml(scope)})</span>`
                    : '';
                const badge = `<span class="inline-flex items-center gap-1.5 rounded-lg border border-brand-200 bg-white px-2.5 py-1 text-xs font-semibold text-brand-700 dark:border-brand-500/30 dark:bg-gray-900 dark:text-brand-300"><span class="flex h-4 w-4 items-center justify-center rounded-full bg-brand-500 text-[10px] text-white">${idx + 1}</span>${escHtml(role)} ${scopeTag}</span>`;
                const arrow = idx < steps.length - 1 ? '<span class="text-brand-400">&rarr;</span>' : '';
                return badge + arrow;
            }).join('');
            $previewEl.html(overrideBadge + html);
        }

        const rfdDivCache = $('#div option').map(function() {
            return {
                value: $(this).attr('value') || '',
                text: $(this).text().trim(),
                deptName: String($(this).data('dept-name') || '').trim().toLowerCase()
            };
        }).get();

        function filterRfdDivisions(preferredVal = null) {
            const deptVal = ($('#dept').val() || '').trim().toLowerCase();
            const $divSelect = $('#div');
            const targetVal = preferredVal !== null ? preferredVal : ($divSelect.val() || '');
            const targetNorm = String(targetVal).trim().toLowerCase();
            $divSelect.empty();

            let matchedValue = '';
            const availableDivs = [];
            rfdDivCache.forEach(function(item) {
                if (item.value === '') {
                    $divSelect.append($('<option>', { value: '', text: item.text }));
                    return;
                }
                const matches = !deptVal || item.deptName === '' || item.deptName === deptVal;
                if (matches) {
                    $divSelect.append($('<option>', { value: item.value, text: item.text }));
                    availableDivs.push(item.value);
                    if (targetNorm !== '' && item.value.trim().toLowerCase() === targetNorm) {
                        matchedValue = item.value;
                    }
                }
            });

            if (!matchedValue && deptVal !== '' && availableDivs.length === 1) {
                matchedValue = availableDivs[0];
            }

            $divSelect.val(matchedValue);
        }

        $('input[name="type_of_req"]').on('change', syncReviseVisibility);
        $('input[name="type_of_doc"]').on('change', renderApprovalPreview);
        $('#dept').on('change', function() {
            filterRfdDivisions();
            renderApprovalPreview();
        });
        $('#div').on('change', renderApprovalPreview);
        filterRfdDivisions(@json(old('div', $defaultDiv ?? '')));
        syncReviseVisibility();
        renderApprovalPreview();

        // Client-side AJAX form submit with SweetAlert2
        $('#rfdForm').on('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);

            Swal.fire({
                title: 'Mengirim pengajuan...',
                text: 'Mohon tunggu sebentar',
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
                        title: 'Berhasil!',
                        text: res.message || 'Pengajuan RFD berhasil disubmit.'
                    }).then(() => {
                        window.location.href = res.redirect || "{{ route('ims.document-control.index') }}";
                    });
                },
                error: function(xhr) {
                    let htmlMsg = xhr.responseJSON?.message || 'Gagal menyimpan pengajuan.';
                    const errors = xhr.responseJSON?.errors;
                    if (errors) {
                        htmlMsg = '<ul class="text-left text-sm list-disc pl-5 space-y-1">' +
                            Object.values(errors).flat().map(msg => `<li>${msg}</li>`).join('') +
                            '</ul>';
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Validasi Gagal',
                        html: htmlMsg
                    });
                }
            });
        });

        // MLOD Modal Logic (jQuery + live search)
        const $modal = $('#mlodModal');
        const $searchInput = $('#mlodSearchInput');

        function openMlodModal() {
            $modal.removeClass('hidden').addClass('flex');
            $searchInput.trigger('focus');
        }

        function closeMlodModal() {
            $modal.addClass('hidden').removeClass('flex');
        }

        $('#openMlodModalBtn').on('click', openMlodModal);
        $('#closeMlodModalBtn').on('click', closeMlodModal);
        $modal.on('click', function(e) {
            if (e.target === this) closeMlodModal();
        });

        $searchInput.on('input', function() {
            const term = $(this).val().trim().toLowerCase();
            $('[data-mlod-row]').each(function() {
                const hay = ($(this).data('search') || '').toString();
                $(this).toggleClass('hidden', term !== '' && !hay.includes(term));
            });
        });

        $(document).on('click', '[data-mlod-row]', function() {
            const $row = $(this);
            $('#master_document_id').val($row.data('id') || '');
            $('#doc_number').val($row.data('number') || '');
            $('#doc_title').val($row.data('title') || '');

            const docType = $row.data('type');
            if (docType) {
                $(`input[name="type_of_doc"][value="${docType}"]`).prop('checked', true);
                renderApprovalPreview();
            }

            if ($('input[name="type_of_req"]:checked').val() === 'Revise') {
                $reviseInput.val($row.data('rev') || '1');
            }

            closeMlodModal();
        });
    });
</script>
@endpush
