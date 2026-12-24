<!-- Reusable Custom PDF.js Viewer Modal & Historical Access Log Modal -->
<div id="customPdfViewerModal"
    style="z-index: 60;"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/75 p-3 sm:p-5 backdrop-blur-sm">
    <div
        style="height: 88vh; max-height: 88vh; max-width: 860px;"
        class="flex w-full flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
        <!-- Toolbar -->
        <div
            class="flex shrink-0 flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-4 py-3 sm:px-6 dark:border-gray-800">
            <div class="min-w-0 flex-1">
                <h3 id="customPdfViewerTitle" class="truncate text-sm sm:text-base font-bold text-gray-900 dark:text-white">
                    Preview Dokumen
                </h3>
                <p id="customPdfViewerMeta" class="text-[11px] text-gray-500 dark:text-gray-400">
                    Memuat dokumen...
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                <div id="customPdfZoomControls" class="hidden inline-flex items-center gap-1 rounded-xl border border-gray-200 bg-gray-50 p-1 dark:border-gray-700 dark:bg-gray-800">
                    <button type="button" onclick="customPdfZoom(-0.2)" title="Perkecil"
                        class="rounded-lg px-2 py-1 text-xs font-bold text-gray-700 hover:bg-white dark:text-gray-200 dark:hover:bg-gray-700 cursor-pointer">
                        &minus;
                    </button>
                    <span id="customPdfZoomLabel" class="min-w-[44px] text-center text-xs font-semibold text-gray-700 dark:text-gray-200">
                        100%
                    </span>
                    <button type="button" onclick="customPdfZoom(0.2)" title="Perbesar"
                        class="rounded-lg px-2 py-1 text-xs font-bold text-gray-700 hover:bg-white dark:text-gray-200 dark:hover:bg-gray-700 cursor-pointer">
                        +
                    </button>
                </div>

                <a id="customPdfDownloadBtn" href="#"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white shadow-theme-xs hover:bg-emerald-700 cursor-pointer">
                    <x-heroicon-o-arrow-down-tray class="h-4 w-4" />
                    <span>Download File</span>
                </a>

                <button type="button" onclick="closeCustomPdfViewer()"
                    class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-gray-800 cursor-pointer">
                    <x-heroicon-o-x-mark class="h-5 w-5" />
                </button>
            </div>
        </div>

        <!-- Canvas Scroll Body -->
        <div id="customPdfCanvasContainer"
            oncontextmenu="return false;"
            style="min-height: 0; overflow: auto;"
            class="custom-scrollbar flex-1 bg-gray-100 p-4 sm:p-6 dark:bg-gray-950">
            <div id="customPdfPages" class="mx-auto flex flex-col items-center gap-4"></div>
        </div>
    </div>
</div>

<div id="documentAccessLogModal"
    style="z-index: 60;"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/65 p-4 backdrop-blur-sm">
    <div
        style="max-height: 88vh; max-width: 780px;"
        class="flex w-full flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
        <div class="flex items-start justify-between gap-3 border-b border-gray-100 px-6 py-4 dark:border-gray-800">
            <div class="min-w-0">
                <h3 id="accessLogModalTitle" class="truncate text-base font-bold text-gray-900 dark:text-white">
                    Riwayat View &amp; Download Dokumen
                </h3>
                <div class="mt-1.5 flex flex-wrap items-center gap-2 text-xs">
                    <span id="accessLogSummaryViews"
                        class="inline-flex items-center rounded-full bg-sky-50 px-2.5 py-0.5 font-semibold text-sky-700 dark:bg-sky-500/15 dark:text-sky-300">
                        View: 0
                    </span>
                    <span id="accessLogSummaryDownloads"
                        class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                        Download: 0
                    </span>
                </div>
            </div>
            <button type="button" onclick="closeDocumentAccessLogModal()"
                class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-gray-800 cursor-pointer">
                <x-heroicon-o-x-mark class="h-5 w-5" />
            </button>
        </div>

        <div class="flex items-center justify-between gap-2 border-b border-gray-100 bg-gray-50/70 px-6 py-2.5 dark:border-gray-800 dark:bg-white/[0.02]">
            <div class="inline-flex rounded-xl border border-gray-200 bg-white p-0.5 text-xs dark:border-gray-700 dark:bg-gray-900">
                <button type="button" data-access-filter="all"
                    class="access-filter-btn rounded-lg bg-brand-500 px-3 py-1 font-semibold text-white cursor-pointer">
                    Semua
                </button>
                <button type="button" data-access-filter="download"
                    class="access-filter-btn rounded-lg px-3 py-1 font-medium text-gray-600 hover:text-gray-900 dark:text-gray-300 cursor-pointer">
                    Download
                </button>
                <button type="button" data-access-filter="view"
                    class="access-filter-btn rounded-lg px-3 py-1 font-medium text-gray-600 hover:text-gray-900 dark:text-gray-300 cursor-pointer">
                    View
                </button>
            </div>
            <span class="text-[11px] text-gray-400">Menampilkan maks. 150 aktivitas terbaru</span>
        </div>

        <div style="min-height: 0; overflow-y: auto;" class="custom-scrollbar flex-1 p-6">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-gray-50 text-[11px] font-semibold uppercase text-gray-500 dark:bg-white/[0.02] dark:text-gray-400">
                        <tr>
                            <th class="px-3 py-2.5">No</th>
                            <th class="px-3 py-2.5">User / NIK</th>
                            <th class="px-3 py-2.5">Departemen</th>
                            <th class="px-3 py-2.5">Aksi</th>
                            <th class="px-3 py-2.5">Tanggal &amp; Jam</th>
                        </tr>
                    </thead>
                    <tbody id="accessLogTableBody" class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr>
                            <td colspan="5" class="px-3 py-8 text-center text-gray-400">Memuat riwayat akses...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('vendor/pdfjs/pdf.min.js') }}"></script>
<script>
    (function() {
        if (window.pdfjsLib) {
            window.pdfjsLib.GlobalWorkerOptions.workerSrc = "{{ asset('vendor/pdfjs/pdf.worker.min.js') }}";
        }

        let pdfDocInstance = null;
        let currentScale = 1.0;
        let currentOnDownloaded = null;
        let currentRenderToken = 0;

        function escHtmlLocal(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        async function renderAllPdfPages() {
            if (!pdfDocInstance) return;
            const token = ++currentRenderToken;
            const $pages = $('#customPdfPages');
            $pages.empty();
            $('#customPdfZoomLabel').text(`${Math.round(currentScale * 100)}%`);

            const total = pdfDocInstance.numPages;
            $('#customPdfViewerMeta').text(`Total ${total} halaman • Zoom ${Math.round(currentScale * 100)}%`);

            for (let pageNum = 1; pageNum <= total; pageNum++) {
                if (token !== currentRenderToken) return;
                const page = await pdfDocInstance.getPage(pageNum);
                const viewport = page.getViewport({ scale: currentScale });

                const canvas = document.createElement('canvas');
                const ctx = canvas.getContext('2d');
                const dpr = Math.min(window.devicePixelRatio || 1, 2);

                canvas.width = Math.floor(viewport.width * dpr);
                canvas.height = Math.floor(viewport.height * dpr);
                canvas.style.width = `${Math.floor(viewport.width)}px`;
                canvas.style.height = `${Math.floor(viewport.height)}px`;
                canvas.className = 'rounded-lg bg-white shadow-theme-sm max-w-full h-auto';

                ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
                $pages.append(canvas);

                await page.render({ canvasContext: ctx, viewport }).promise;
            }
        }

        window.customPdfZoom = function(delta) {
            if (!pdfDocInstance) return;
            const nextScale = Math.min(2.4, Math.max(0.6, Number((currentScale + delta).toFixed(2))));
            if (nextScale === currentScale) return;
            currentScale = nextScale;
            renderAllPdfPages();
        };

        window.openCustomPdfViewer = async function(options) {
            const opts = options || {};
            const title = opts.title || 'Preview Dokumen';
            const streamUrl = opts.streamUrl || '';
            const downloadUrl = opts.downloadUrl || streamUrl;
            const isPdf = opts.isPdf !== false;
            currentOnDownloaded = typeof opts.onDownloaded === 'function' ? opts.onDownloaded : null;

            currentScale = 1.0;
            pdfDocInstance = null;
            currentRenderToken++;

            $('#customPdfViewerTitle').text(title);
            $('#customPdfDownloadBtn').attr('href', downloadUrl || '#');
            $('#customPdfPages').html('<div class="py-12 text-center text-sm text-gray-500 dark:text-gray-400">Memuat preview dokumen...</div>');
            $('#customPdfZoomControls').addClass('hidden');
            $('#customPdfViewerModal').removeClass('hidden').addClass('flex');

            if (!isPdf) {
                $('#customPdfViewerMeta').text('File non-PDF (preview canvas tidak tersedia)');
                $('#customPdfPages').html(
                    `<div class="my-10 max-w-md rounded-2xl border border-gray-200 bg-white p-6 text-center shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                        <p class="text-sm font-semibold text-gray-800 dark:text-white">Preview langsung hanya tersedia untuk file PDF.</p>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Klik tombol <strong>Download File</strong> di kanan atas untuk mengunduh dokumen ini.</p>
                    </div>`
                );
                return;
            }

            if (!window.pdfjsLib || !streamUrl) {
                $('#customPdfViewerMeta').text('PDF Viewer tidak tersedia');
                $('#customPdfPages').html('<div class="py-12 text-center text-sm text-red-500">Gagal memuat library PDF Viewer.</div>');
                return;
            }

            try {
                $('#customPdfViewerMeta').text('Mengambil dokumen PDF...');
                const loadingTask = window.pdfjsLib.getDocument({
                    url: streamUrl,
                    withCredentials: true
                });
                pdfDocInstance = await loadingTask.promise;
                $('#customPdfZoomControls').removeClass('hidden');
                await renderAllPdfPages();
                if (currentOnDownloaded) {
                    currentOnDownloaded('view');
                }
            } catch (err) {
                $('#customPdfViewerMeta').text('Gagal memuat PDF');
                $('#customPdfPages').html(
                    `<div class="my-10 max-w-md rounded-2xl border border-red-200 bg-red-50 p-5 text-center text-xs text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
                        Gagal menampilkan preview PDF. Silakan gunakan tombol <strong>Download File</strong> di kanan atas.
                    </div>`
                );
            }
        };

        window.closeCustomPdfViewer = function() {
            currentRenderToken++;
            pdfDocInstance = null;
            $('#customPdfPages').empty();
            $('#customPdfViewerModal').addClass('hidden').removeClass('flex');
        };

        $(document).on('click', '#customPdfDownloadBtn', function(e) {
            const href = $(this).attr('href');
            if (!href || href === '#') {
                e.preventDefault();
                return;
            }
            if (currentOnDownloaded) {
                setTimeout(() => currentOnDownloaded('download'), 900);
            }
        });

        // === Historical Access Log Modal ===
        let allAccessLogs = [];
        let activeAccessFilter = 'all';

        function renderAccessLogTable() {
            const rows = allAccessLogs.filter(r => activeAccessFilter === 'all' || r.action === activeAccessFilter);
            const $tbody = $('#accessLogTableBody');

            if (rows.length === 0) {
                $tbody.html('<tr><td colspan="5" class="px-3 py-8 text-center text-gray-400">Belum ada riwayat view / download untuk filter ini.</td></tr>');
                return;
            }

            $tbody.html(rows.map((r, idx) => {
                const isDownload = r.action === 'download';
                const badgeCls = isDownload
                    ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300'
                    : 'bg-sky-50 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300';
                const label = isDownload ? 'Download' : 'View';

                return `
                    <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                        <td class="px-3 py-2 text-gray-500">${idx + 1}</td>
                        <td class="px-3 py-2">
                            <div class="font-semibold text-gray-900 dark:text-white">${escHtmlLocal(r.user_name)}</div>
                            <div class="text-[11px] text-gray-500">NIK: ${escHtmlLocal(r.user_nik)}</div>
                        </td>
                        <td class="px-3 py-2 text-gray-700 dark:text-gray-300">${escHtmlLocal(r.user_dept)}</td>
                        <td class="px-3 py-2"><span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold ${badgeCls}">${label}</span></td>
                        <td class="px-3 py-2 text-gray-600 dark:text-gray-300">${escHtmlLocal(r.accessed_at_formatted)}</td>
                    </tr>`;
            }).join(''));
        }

        window.openDocumentAccessLogModal = function(logUrl, title = '') {
            if (!logUrl) return;
            activeAccessFilter = 'all';
            $('.access-filter-btn')
                .removeClass('bg-brand-500 text-white font-semibold')
                .addClass('text-gray-600 dark:text-gray-300 font-medium');
            $('.access-filter-btn[data-access-filter="all"]')
                .addClass('bg-brand-500 text-white font-semibold')
                .removeClass('text-gray-600 dark:text-gray-300 font-medium');

            $('#accessLogModalTitle').text(title ? `Riwayat Akses: ${title}` : 'Riwayat View & Download Dokumen');
            $('#accessLogSummaryViews').text('View: -');
            $('#accessLogSummaryDownloads').text('Download: -');
            $('#accessLogTableBody').html('<tr><td colspan="5" class="px-3 py-8 text-center text-gray-400">Memuat riwayat akses...</td></tr>');
            $('#documentAccessLogModal').removeClass('hidden').addClass('flex');

            $.get(logUrl).done(function(res) {
                if (res.title) {
                    $('#accessLogModalTitle').text(`Riwayat Akses: ${res.title}`);
                }
                $('#accessLogSummaryViews').text(`View: ${res.summary?.views ?? 0}`);
                $('#accessLogSummaryDownloads').text(`Download: ${res.summary?.downloads ?? 0}`);
                allAccessLogs = res.logs || [];
                renderAccessLogTable();
            }).fail(function(xhr) {
                const msg = xhr.status === 403
                    ? 'Hanya Admin atau DC Center yang dapat melihat daftar riwayat akses.'
                    : 'Gagal memuat riwayat akses.';
                $('#accessLogTableBody').html(`<tr><td colspan="5" class="px-3 py-8 text-center text-red-500">${escHtmlLocal(msg)}</td></tr>`);
            });
        };

        window.closeDocumentAccessLogModal = function() {
            $('#documentAccessLogModal').addClass('hidden').removeClass('flex');
        };

        $(document).on('click', '.access-filter-btn', function() {
            activeAccessFilter = $(this).data('access-filter') || 'all';
            $('.access-filter-btn')
                .removeClass('bg-brand-500 text-white font-semibold')
                .addClass('text-gray-600 dark:text-gray-300 font-medium');
            $(this)
                .addClass('bg-brand-500 text-white font-semibold')
                .removeClass('text-gray-600 dark:text-gray-300 font-medium');
            renderAccessLogTable();
        });

        $('#customPdfViewerModal').on('click', function(e) {
            if (e.target === this) {
                window.closeCustomPdfViewer();
            }
        });

        $('#documentAccessLogModal').on('click', function(e) {
            if (e.target === this) {
                window.closeDocumentAccessLogModal();
            }
        });

        $(document).on('keydown', function(e) {
            if (e.key === 'Escape') {
                if (!$('#customPdfViewerModal').hasClass('hidden')) {
                    window.closeCustomPdfViewer();
                } else if (!$('#documentAccessLogModal').hasClass('hidden')) {
                    window.closeDocumentAccessLogModal();
                }
            }
        });
    })();
</script>
