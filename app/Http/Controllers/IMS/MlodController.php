<?php

namespace App\Http\Controllers\IMS;

use App\Http\Controllers\Controller;
use App\Models\IMS\ImsArchiveDocument;
use App\Models\IMS\ImsDocumentHistory;
use App\Models\IMS\ImsDocumentRequest;
use App\Models\IMS\ImsExternalDocument;
use App\Models\IMS\ImsMasterDocument;
use App\Services\IMS\DocumentAccessLogService;
use App\Services\IMS\DocumentControlService;
use App\Services\IMS\DocumentHistoryService;
use App\Services\IMS\MlodImportService;
use App\Services\IMS\PdfWatermarkService;
use App\Services\OrganizationMasterService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MlodController extends Controller
{
    public function __construct(
        protected DocumentControlService $service,
        protected MlodImportService $importService,
        protected OrganizationMasterService $orgService,
        protected DocumentHistoryService $historyService,
        protected PdfWatermarkService $watermarkService,
        protected DocumentAccessLogService $accessLogService
    ) {
    }

    protected function authorizeImsUser(): void
    {
        abort_unless(
            $this->service->isDcCenterUser(Auth::user()),
            403,
            'Aksi pengelolaan MLOD hanya dapat dilakukan oleh user IMS / DC Center / Admin.'
        );
    }

    /**
     * Parse single, comma-separated, or array filter values from request query.
     *
     * @return array<int, string>
     */
    protected function parseMultiFilter(Request $request, string $key): array
    {
        $raw = $request->query($key);
        $items = [];

        if (is_array($raw)) {
            $items = $raw;
        } elseif (is_string($raw) && trim($raw) !== '') {
            $items = explode(',', $raw);
        }

        $unique = [];
        foreach ($items as $item) {
            $clean = trim((string) $item);
            if ($clean !== '') {
                $unique[strtolower($clean)] = $clean;
            }
        }

        return array_values($unique);
    }

    /**
     * Display MLOD workspace with tabs: internal, external, archive.
     */
    public function index(Request $request)
    {
        $canManageMlod = $this->service->isDcCenterUser(Auth::user());

        $tab = $request->query('tab', 'internal');
        if (!in_array($tab, ['internal', 'external', 'archive'], true)) {
            $tab = 'internal';
        }

        $search = trim((string) $request->query('search', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $deptFilters = $this->parseMultiFilter($request, 'dept');
        $divFilters = $this->parseMultiFilter($request, 'div');

        $internalQuery = ImsMasterDocument::query()->orderBy('doc_number');
        if ($tab === 'internal') {
            if ($search !== '') {
                $internalQuery->where(function ($q) use ($search) {
                    $q->where('doc_number', 'like', "%{$search}%")
                        ->orWhere('doc_title', 'like', "%{$search}%")
                        ->orWhere('type_of_doc', 'like', "%{$search}%")
                        ->orWhere('dept', 'like', "%{$search}%")
                        ->orWhere('pic', 'like', "%{$search}%");
                });
            }
            if ($statusFilter !== '') {
                $internalQuery->where('status', $statusFilter);
            }
            if ($deptFilters !== []) {
                $internalQuery->whereIn(
                    DB::raw('LOWER(TRIM(dept))'),
                    array_map('strtolower', $deptFilters)
                );
            }
            if ($divFilters !== []) {
                $internalQuery->whereIn(
                    DB::raw('LOWER(TRIM(`div`))'),
                    array_map('strtolower', $divFilters)
                );
            }
        }

        $externalQuery = ImsExternalDocument::query()->orderByDesc('year_of_issue')->orderBy('doc_title');
        if ($tab === 'external') {
            if ($search !== '') {
                $externalQuery->where(function ($q) use ($search) {
                    $q->where('doc_title', 'like', "%{$search}%")
                        ->orWhere('source', 'like', "%{$search}%")
                        ->orWhere('year_of_issue', 'like', "%{$search}%");
                });
            }
            if ($statusFilter !== '') {
                $externalQuery->where('status', $statusFilter);
            }
        }

        $archiveQuery = ImsArchiveDocument::query()->orderByDesc('year')->orderBy('doc_title');
        if ($tab === 'archive') {
            if ($search !== '') {
                $archiveQuery->where(function ($q) use ($search) {
                    $q->where('doc_title', 'like', "%{$search}%")
                        ->orWhere('source', 'like', "%{$search}%")
                        ->orWhere('year', 'like', "%{$search}%");
                });
            }
            if ($statusFilter !== '') {
                $archiveQuery->where('status', $statusFilter);
            }
        }

        $departments = $this->orgService->getDepartmentNames();
        $existingInternalDepts = ImsMasterDocument::query()
            ->whereNotNull('dept')
            ->where('dept', '!=', '')
            ->distinct()
            ->pluck('dept')
            ->all();

        $internalDeptsMap = [];
        foreach (array_merge($departments, $existingInternalDepts) as $deptName) {
            $cleanDept = trim((string) $deptName);
            if ($cleanDept === '') {
                continue;
            }
            $key = strtolower($cleanDept);
            if (!isset($internalDeptsMap[$key])) {
                $internalDeptsMap[$key] = $cleanDept;
            }
        }
        $internalDepts = array_values($internalDeptsMap);
        natcasesort($internalDepts);
        $internalDepts = array_values($internalDepts);

        $divisions = $this->orgService->getDivisionNames();
        $existingInternalDivs = ImsMasterDocument::query()
            ->whereNotNull('div')
            ->where('div', '!=', '')
            ->distinct()
            ->pluck('div')
            ->all();

        $internalDivsMap = [];
        foreach (array_merge($divisions, $existingInternalDivs) as $divName) {
            $cleanDiv = trim((string) $divName);
            if ($cleanDiv === '') {
                continue;
            }
            $key = strtolower($cleanDiv);
            if (!isset($internalDivsMap[$key])) {
                $internalDivsMap[$key] = $cleanDiv;
            }
        }
        $internalDivs = array_values($internalDivsMap);
        natcasesort($internalDivs);
        $internalDivs = array_values($internalDivs);

        $sourceFilters = $this->parseMultiFilter($request, 'source');
        $yearFilters = $this->parseMultiFilter($request, 'year');

        $externalSources = $this->distinctSortedStrings(
            ImsExternalDocument::query()->whereNotNull('source')->where('source', '!=', '')->distinct()->pluck('source')->all()
        );
        $externalYears = ImsExternalDocument::query()
            ->whereNotNull('year_of_issue')
            ->distinct()
            ->orderByDesc('year_of_issue')
            ->pluck('year_of_issue')
            ->map(fn ($y) => (string) $y)
            ->all();

        $archiveSources = $this->distinctSortedStrings(
            ImsArchiveDocument::query()->whereNotNull('source')->where('source', '!=', '')->distinct()->pluck('source')->all()
        );
        $archiveYears = ImsArchiveDocument::query()
            ->whereNotNull('year')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year')
            ->map(fn ($y) => (string) $y)
            ->all();

        return view('ims.document_control.mlod', [
            'tab' => $tab,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'deptFilters' => $deptFilters,
            'divFilters' => $divFilters,
            'sourceFilters' => $sourceFilters,
            'yearFilters' => $yearFilters,
            'canManageMlod' => $canManageMlod,
            'internalDocs' => $internalQuery->paginate(15, ['*'], 'internal_page')->withQueryString(),
            'externalDocs' => $externalQuery->paginate(15, ['*'], 'external_page')->withQueryString(),
            'archiveDocs' => $archiveQuery->paginate(15, ['*'], 'archive_page')->withQueryString(),
            'internalCount' => ImsMasterDocument::count(),
            'externalCount' => ImsExternalDocument::count(),
            'archiveCount' => ImsArchiveDocument::count(),
            'externalOptions' => $canManageMlod
                ? ImsExternalDocument::orderByDesc('year_of_issue')->get(['id', 'year_of_issue', 'doc_title'])
                : collect(),
            'archiveOptions' => $canManageMlod
                ? ImsArchiveDocument::orderByDesc('year')->get(['id', 'year', 'doc_title'])
                : collect(),
            'departments' => $departments,
            'internalDepts' => $internalDepts,
            'internalDivs' => $internalDivs,
            'externalSources' => $externalSources,
            'externalYears' => $externalYears,
            'archiveSources' => $archiveSources,
            'archiveYears' => $archiveYears,
            'divisions' => $divisions,
            'documentTypes' => config('ims.document_types', []),
        ]);
    }

    protected function getCounts(): array
    {
        return [
            'internal' => ImsMasterDocument::count(),
            'external' => ImsExternalDocument::count(),
            'archive' => ImsArchiveDocument::count(),
        ];
    }

    protected function respondResult(
        Request $request,
        string $tab,
        string $message,
        ?string $warning = null,
        array $details = [],
        ?string $status = null
    ) {
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'status' => $status,
                'message' => $message,
                'warning' => $warning,
                'details' => $details,
                'counts' => $this->getCounts(),
            ]);
        }

        $redirect = redirect()
            ->route('ims.document-control.mlod.index', ['tab' => $tab])
            ->with('success', $message);

        if ($warning) {
            $redirect->with('warning', $warning);
        }

        return $redirect;
    }

    /**
     * Format import result into structured warning/error payload when issues exist.
     *
     * @param  array{created: int, updated: int, skipped: int, issues?: array<int, string>}  $res
     * @return array{warning: ?string, details: array<int, string>, status: ?string}
     */
    protected function buildImportFeedback(array $res): array
    {
        $issues = $res['issues'] ?? [];
        if ($issues === []) {
            return ['warning' => null, 'details' => [], 'status' => null];
        }

        $nothingImported = ($res['created'] === 0 && $res['updated'] === 0);
        $status = $nothingImported ? 'error' : 'warning';
        $warning = $nothingImported
            ? 'Tidak ada data yang berhasil diimpor. Periksa ketidaksesuaian berikut:'
            : count($issues) . ' catatan / ketidaksesuaian ditemukan saat import:';

        return [
            'warning' => $warning,
            'details' => $issues,
            'status' => $status,
        ];
    }

    protected function rejectDuplicateImport(Request $request, array $duplicates)
    {
        $message = 'Import dibatalkan karena ditemukan data duplikat. Silakan perbaiki file Excel/CSV Anda terlebih dahulu lalu upload ulang.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => $message,
                'errors' => [
                    'import_file' => $duplicates,
                ],
            ], 422);
        }

        return back()->withErrors(['import_file' => $duplicates])->with('error', $message);
    }

    /**
     * JSON dataset for MLOD client-side DataTables.
     */
    public function data(Request $request, string $tab)
    {
        if (!in_array($tab, ['internal', 'external', 'archive'], true)) {
            abort(404);
        }

        $canManage = $this->service->isDcCenterUser(Auth::user());
        $statusFilter = trim((string) $request->query('status', ''));

        if ($tab === 'internal') {
            $query = ImsMasterDocument::query()->orderBy('doc_number');
            if ($statusFilter !== '') {
                $query->where('status', $statusFilter);
            }
            $deptFilters = $this->parseMultiFilter($request, 'dept');
            if ($deptFilters !== []) {
                $query->whereIn(
                    DB::raw('LOWER(TRIM(dept))'),
                    array_map('strtolower', $deptFilters)
                );
            }
            $divFilters = $this->parseMultiFilter($request, 'div');
            if ($divFilters !== []) {
                $query->whereIn(
                    DB::raw('LOWER(TRIM(`div`))'),
                    array_map('strtolower', $divFilters)
                );
            }

            $docs = $query->get();
            $docIds = $docs->pluck('id')->all();
            $docNumbers = $docs->pluck('doc_number')->filter()->unique()->values()->all();

            $relatedRequests = ($docIds !== [] || $docNumbers !== [])
                ? ImsDocumentRequest::query()
                    ->where(function ($q) use ($docIds, $docNumbers) {
                        if ($docIds !== []) {
                            $q->whereIn('master_document_id', $docIds);
                        }
                        if ($docNumbers !== []) {
                            $q->orWhereIn('doc_number', $docNumbers);
                        }
                    })
                    ->get(['id', 'master_document_id', 'doc_number'])
                : collect();

            $historyCounts = $docIds !== []
                ? ImsDocumentHistory::query()
                    ->whereIn('master_document_id', $docIds)
                    ->selectRaw('master_document_id, COUNT(*) as aggregate')
                    ->groupBy('master_document_id')
                    ->pluck('aggregate', 'master_document_id')
                : collect();

            $accessCounts = $this->accessLogService->getCountsMap('mlod_internal', $docIds);

            $rows = $docs->map(function (ImsMasterDocument $doc) use ($canManage, $relatedRequests, $historyCounts, $accessCounts) {
                $isAktif = in_array($doc->status, ['Aktif', 'Active'], true);
                $relatedCount = $relatedRequests->filter(
                    fn (ImsDocumentRequest $req) => (int) $req->master_document_id === (int) $doc->id
                        || strcasecmp((string) $req->doc_number, (string) $doc->doc_number) === 0
                )->unique('id')->count();

                $historyCount = (int) ($historyCounts->get($doc->id) ?? 0);
                if ($historyCount === 0) {
                    $historyCount = max(1, $relatedCount);
                }

                $counts = $accessCounts[$doc->id] ?? ['views' => 0, 'downloads' => 0];
                $fileNameCheck = (string) ($doc->original_file_name ?: $doc->file_path);

                return [
                    'id' => $doc->id,
                    'doc_number' => $doc->doc_number,
                    'doc_title' => $doc->doc_title,
                    'type_of_doc' => $doc->type_of_doc,
                    'dept' => $doc->dept,
                    'div' => $doc->div,
                    'revision_number' => $doc->revision_number,
                    'issue_date' => $doc->issue_date?->format('Y-m-d'),
                    'issue_date_formatted' => $doc->issue_date?->format('d M Y') ?? '-',
                    'revision_date' => $doc->revision_date?->format('Y-m-d'),
                    'revision_date_formatted' => $doc->revision_date?->format('d M Y') ?? '-',
                    'status' => $isAktif ? 'Aktif' : 'Tidak Aktif',
                    'pic' => $doc->pic,
                    'has_file' => (bool) $doc->file_path,
                    'is_pdf' => $doc->file_path ? str_ends_with(strtolower($fileNameCheck), '.pdf') : false,
                    'stream_url' => $doc->file_path ? route('ims.document-control.mlod.internal.view', $doc) : null,
                    'view_url' => $doc->file_path ? route('ims.document-control.mlod.internal.view', $doc) : null,
                    'download_url' => $doc->file_path ? route('ims.document-control.mlod.internal.download', $doc) : null,
                    'view_count' => $counts['views'],
                    'download_count' => $counts['downloads'],
                    'access_logs_url' => $canManage ? route('ims.document-control.mlod.access-logs', ['type' => 'internal', 'id' => $doc->id]) : null,
                    'history_url' => route('ims.document-control.mlod.internal.history', $doc),
                    'history_count' => $historyCount,
                    'update_url' => $canManage ? route('ims.document-control.mlod.internal.update', $doc) : null,
                    'delete_url' => $canManage ? route('ims.document-control.mlod.internal.destroy', $doc) : null,
                    'related_requests_count' => $relatedCount,
                ];
            })->values();
        } elseif ($tab === 'external') {
            $query = ImsExternalDocument::query()->orderByDesc('year_of_issue')->orderBy('doc_title');
            if ($statusFilter !== '') {
                $query->where('status', $statusFilter);
            }
            $sourceFilters = $this->parseMultiFilter($request, 'source');
            if ($sourceFilters !== []) {
                $query->whereIn(
                    DB::raw('LOWER(TRIM(source))'),
                    array_map('strtolower', $sourceFilters)
                );
            }
            $yearFilters = array_values(array_filter(array_map('intval', $this->parseMultiFilter($request, 'year')), fn ($y) => $y > 0));
            if ($yearFilters !== []) {
                $query->whereIn('year_of_issue', $yearFilters);
            }

            $docs = $query->get();
            $accessCounts = $this->accessLogService->getCountsMap('mlod_external', $docs->pluck('id')->all());

            $rows = $docs->map(function (ImsExternalDocument $doc) use ($canManage, $accessCounts) {
                $counts = $accessCounts[$doc->id] ?? ['views' => 0, 'downloads' => 0];
                $fileNameCheck = (string) ($doc->original_file_name ?: $doc->file_path);

                return [
                    'id' => $doc->id,
                    'year_of_issue' => $doc->year_of_issue,
                    'doc_title' => $doc->doc_title,
                    'source' => $doc->source,
                    'status' => $doc->status,
                    'has_file' => (bool) $doc->file_path,
                    'is_pdf' => $doc->file_path ? str_ends_with(strtolower($fileNameCheck), '.pdf') : false,
                    'stream_url' => $doc->file_path ? route('ims.document-control.mlod.external.download', $doc) : null,
                    'download_url' => $doc->file_path ? route('ims.document-control.mlod.external.download', ['document' => $doc, 'download' => 1]) : null,
                    'view_count' => $counts['views'],
                    'download_count' => $counts['downloads'],
                    'access_logs_url' => $canManage ? route('ims.document-control.mlod.access-logs', ['type' => 'external', 'id' => $doc->id]) : null,
                    'update_url' => $canManage ? route('ims.document-control.mlod.external.update', $doc) : null,
                    'delete_url' => $canManage ? route('ims.document-control.mlod.external.destroy', $doc) : null,
                ];
            })->values();
        } else {
            $query = ImsArchiveDocument::query()->orderByDesc('year')->orderBy('doc_title');
            if ($statusFilter !== '') {
                $query->where('status', $statusFilter);
            }
            $sourceFilters = $this->parseMultiFilter($request, 'source');
            if ($sourceFilters !== []) {
                $query->whereIn(
                    DB::raw('LOWER(TRIM(source))'),
                    array_map('strtolower', $sourceFilters)
                );
            }
            $yearFilters = array_values(array_filter(array_map('intval', $this->parseMultiFilter($request, 'year')), fn ($y) => $y > 0));
            if ($yearFilters !== []) {
                $query->whereIn('year', $yearFilters);
            }

            $docs = $query->get();
            $accessCounts = $this->accessLogService->getCountsMap('mlod_archive', $docs->pluck('id')->all());

            $rows = $docs->map(function (ImsArchiveDocument $doc) use ($canManage, $accessCounts) {
                $counts = $accessCounts[$doc->id] ?? ['views' => 0, 'downloads' => 0];
                $fileNameCheck = (string) ($doc->original_file_name ?: $doc->file_path);

                return [
                    'id' => $doc->id,
                    'year' => $doc->year,
                    'doc_title' => $doc->doc_title,
                    'source' => $doc->source,
                    'status' => $doc->status,
                    'has_file' => (bool) $doc->file_path,
                    'is_pdf' => $doc->file_path ? str_ends_with(strtolower($fileNameCheck), '.pdf') : false,
                    'stream_url' => $doc->file_path ? route('ims.document-control.mlod.archive.download', $doc) : null,
                    'download_url' => $doc->file_path ? route('ims.document-control.mlod.archive.download', ['document' => $doc, 'download' => 1]) : null,
                    'view_count' => $counts['views'],
                    'download_count' => $counts['downloads'],
                    'access_logs_url' => $canManage ? route('ims.document-control.mlod.access-logs', ['type' => 'archive', 'id' => $doc->id]) : null,
                    'update_url' => $canManage ? route('ims.document-control.mlod.archive.update', $doc) : null,
                    'delete_url' => $canManage ? route('ims.document-control.mlod.archive.destroy', $doc) : null,
                ];
            })->values();
        }

        return response()->json([
            'data' => $rows,
            'counts' => $this->getCounts(),
            'can_manage' => $canManage,
        ]);
    }

    // ==================== MLOD INTERNAL ====================

    public function storeInternal(Request $request)
    {
        $this->authorizeImsUser();

        $validated = $request->validate([
            'doc_number' => ['required', 'string', 'max:100', 'unique:ims_master_documents,doc_number'],
            'doc_title' => ['required', 'string', 'max:255'],
            'type_of_doc' => ['required', 'string', Rule::in(config('ims.document_types', []))],
            'dept' => ['required', 'string', 'max:100'],
            'div' => ['required', 'string', 'max:100'],
            'revision_number' => ['required', 'integer', 'min:0', 'max:999'],
            'issue_date' => ['nullable', 'date'],
            'revision_date' => ['nullable', 'date'],
            'status' => ['required', 'string', Rule::in(['Aktif', 'Tidak Aktif'])],
            'pic' => ['nullable', 'string', 'max:255'],
            'file_upload' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ], [
            'doc_number.required' => 'Nomor dokumen (Doc. Number) wajib diisi.',
            'doc_number.unique' => 'Nomor dokumen (Doc. Number) sudah terdaftar di MLOD Internal.',
            'doc_title.required' => 'Judul dokumen (Doc. Title) wajib diisi.',
            'file_upload.mimes' => 'File dokumen MLOD Internal harus berformat PDF.',
            'file_upload.max' => 'Ukuran file PDF maksimal 10 MB.',
        ]);

        $filePath = null;
        $originalName = null;
        if ($request->hasFile('file_upload')) {
            $file = $request->file('file_upload');
            $originalName = $file->getClientOriginalName();
            $ext = strtolower($file->getClientOriginalExtension() ?: pathinfo($originalName, PATHINFO_EXTENSION) ?: 'pdf');
            $storedName = $this->importService->buildInternalStorageFilename(
                (string) $validated['doc_number'],
                (int) $validated['revision_number'],
                $ext
            );
            $filePath = $file->storeAs('ims/mlod/internal', $storedName, 'public');
        }

        $doc = ImsMasterDocument::create([
            'doc_number' => $validated['doc_number'],
            'doc_title' => $validated['doc_title'],
            'type_of_doc' => $validated['type_of_doc'],
            'dept' => $validated['dept'],
            'div' => $validated['div'],
            'revision_number' => $validated['revision_number'],
            'issue_date' => $validated['issue_date'] ?? null,
            'revision_date' => $validated['revision_date'] ?? null,
            'effective_date' => $validated['revision_date'] ?? $validated['issue_date'] ?? now()->toDateString(),
            'status' => $validated['status'],
            'pic' => $validated['pic'] ?? null,
            'file_path' => $filePath,
            'original_file_name' => $originalName,
        ]);

        $this->historyService->recordManualChange(
            $doc,
            'Created',
            'MLOD Manual',
            Auth::user(),
            null,
            'Dokumen ditambahkan manual di MLOD Internal.'
        );

        return $this->respondResult($request, 'internal', "Dokumen internal {$validated['doc_number']} berhasil ditambahkan ke MLOD.");
    }

    public function updateInternal(Request $request, ImsMasterDocument $document)
    {
        $this->authorizeImsUser();

        $validated = $request->validate([
            'doc_number' => ['required', 'string', 'max:100', Rule::unique('ims_master_documents', 'doc_number')->ignore($document->id)],
            'doc_title' => ['required', 'string', 'max:255'],
            'type_of_doc' => ['required', 'string', Rule::in(config('ims.document_types', []))],
            'dept' => ['required', 'string', 'max:100'],
            'div' => ['required', 'string', 'max:100'],
            'revision_number' => ['required', 'integer', 'min:0', 'max:999'],
            'issue_date' => ['nullable', 'date'],
            'revision_date' => ['nullable', 'date'],
            'status' => ['required', 'string', Rule::in(['Aktif', 'Tidak Aktif'])],
            'pic' => ['nullable', 'string', 'max:255'],
            'file_upload' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ], [
            'doc_number.required' => 'Nomor dokumen (Doc. Number) wajib diisi.',
            'doc_number.unique' => 'Nomor dokumen (Doc. Number) sudah digunakan oleh dokumen lain di MLOD Internal.',
            'doc_title.required' => 'Judul dokumen (Doc. Title) wajib diisi.',
            'file_upload.mimes' => 'File dokumen MLOD Internal harus berformat PDF.',
            'file_upload.max' => 'Ukuran file PDF maksimal 10 MB.',
        ]);

        $previousSnapshot = $this->historyService->snapshot($document);

        if ($request->hasFile('file_upload')) {
            $oldPath = $document->file_path;
            if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                $referencedInHistory = ImsDocumentHistory::where('file_path', $oldPath)->exists()
                    || ImsDocumentRequest::where('file_path', $oldPath)->exists();
                if (!$referencedInHistory) {
                    Storage::disk('public')->delete($oldPath);
                }
            }
            $file = $request->file('file_upload');
            $originalName = $file->getClientOriginalName();
            $ext = strtolower($file->getClientOriginalExtension() ?: pathinfo($originalName, PATHINFO_EXTENSION) ?: 'pdf');
            $storedName = $this->importService->buildInternalStorageFilename(
                (string) $validated['doc_number'],
                (int) $validated['revision_number'],
                $ext,
                $document->file_path
            );
            $document->file_path = $file->storeAs('ims/mlod/internal', $storedName, 'public');
            $document->original_file_name = $originalName;
        }

        $document->fill([
            'doc_number' => $validated['doc_number'],
            'doc_title' => $validated['doc_title'],
            'type_of_doc' => $validated['type_of_doc'],
            'dept' => $validated['dept'],
            'div' => $validated['div'],
            'revision_number' => $validated['revision_number'],
            'issue_date' => $validated['issue_date'] ?? null,
            'revision_date' => $validated['revision_date'] ?? null,
            'status' => $validated['status'],
            'pic' => $validated['pic'] ?? null,
        ]);
        $document->save();

        $this->historyService->recordManualChange(
            $document->fresh(),
            'Updated',
            'MLOD Manual',
            Auth::user(),
            $previousSnapshot,
            'Metadata / file dokumen diperbarui melalui Edit MLOD.'
        );

        return $this->respondResult($request, 'internal', "Dokumen internal {$document->doc_number} berhasil diperbarui.");
    }

    public function destroyInternal(Request $request, ImsMasterDocument $document)
    {
        $this->authorizeImsUser();

        $docNumber = $document->doc_number;
        $candidateFiles = [];
        $deletedRequestsCount = 0;

        DB::transaction(function () use ($document, &$candidateFiles, &$deletedRequestsCount) {
            if ($document->file_path) {
                $candidateFiles[] = $document->file_path;
            }

            $historyFiles = $document->histories()
                ->whereNotNull('file_path')
                ->pluck('file_path')
                ->all();
            $candidateFiles = array_merge($candidateFiles, $historyFiles);

            $relatedRequests = ImsDocumentRequest::query()
                ->where('master_document_id', $document->id)
                ->orWhere('doc_number', $document->doc_number)
                ->get();

            foreach ($relatedRequests as $docRequest) {
                if ($docRequest->file_path) {
                    $candidateFiles[] = $docRequest->file_path;
                }
                $candidateFiles[] = $this->service->getRfdPdfPath($docRequest);
                $docRequest->delete();
                $deletedRequestsCount++;
            }

            $document->delete();
        });

        foreach (array_unique(array_filter($candidateFiles)) as $path) {
            $stillReferenced = ImsMasterDocument::where('file_path', $path)->exists()
                || ImsDocumentRequest::where('file_path', $path)->exists()
                || ImsDocumentHistory::where('file_path', $path)->exists();

            if (!$stillReferenced && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }

        $message = $deletedRequestsCount > 0
            ? "Dokumen internal {$docNumber} beserta {$deletedRequestsCount} data transaksi registrasi (RFD) terkait berhasil dihapus."
            : "Dokumen internal {$docNumber} berhasil dihapus.";

        return $this->respondResult($request, 'internal', $message);
    }

    public function internalHistory(ImsMasterDocument $document)
    {
        $isAktif = in_array($document->status, ['Aktif', 'Active'], true);

        return response()->json([
            'document' => [
                'id' => $document->id,
                'doc_number' => $document->doc_number,
                'doc_title' => $document->doc_title,
                'type_of_doc' => $document->type_of_doc,
                'dept' => $document->dept,
                'div' => $document->div,
                'revision_number' => (int) ($document->revision_number ?? 0),
                'issue_date_formatted' => $document->issue_date?->format('d M Y') ?? '-',
                'revision_date_formatted' => $document->revision_date?->format('d M Y') ?? '-',
                'status' => $isAktif ? 'Aktif' : 'Tidak Aktif',
            ],
            'history' => $this->historyService->getTimelineForDocument($document),
        ]);
    }

    public function viewHistoryFile(Request $request, ImsDocumentHistory $history)
    {
        if (!$history->file_path || !Storage::disk('public')->exists($history->file_path)) {
            abort(404, 'File versi historis tidak ditemukan.');
        }

        $history->loadMissing(['documentRequest', 'masterDocument']);
        $fullPath = Storage::disk('public')->path($history->file_path);
        $filename = $history->original_file_name ?: $this->sanitizeFilename($history->doc_number . '-rev' . $history->revision_number . '.pdf');

        $this->accessLogService->record(
            'mlod_internal',
            (int) ($history->master_document_id ?: $history->id),
            'view',
            Auth::user(),
            $history->doc_number,
            $history->doc_title,
            $request->ip(),
            $request->hasHeader('Range')
        );

        return $this->watermarkService->buildFileResponse(
            $fullPath,
            $filename,
            'inline',
            Auth::user(),
            $history
        );
    }

    public function downloadHistoryFile(Request $request, ImsDocumentHistory $history)
    {
        if (!$history->file_path || !Storage::disk('public')->exists($history->file_path)) {
            abort(404, 'File versi historis tidak ditemukan.');
        }

        $history->loadMissing(['documentRequest', 'masterDocument']);
        $fullPath = Storage::disk('public')->path($history->file_path);
        $filename = $history->original_file_name ?: $this->sanitizeFilename($history->doc_number . '-rev' . $history->revision_number . '.pdf');

        $this->accessLogService->record(
            'mlod_internal',
            (int) ($history->master_document_id ?: $history->id),
            'download',
            Auth::user(),
            $history->doc_number,
            $history->doc_title,
            $request->ip()
        );

        return $this->watermarkService->buildFileResponse(
            $fullPath,
            $filename,
            'attachment',
            Auth::user(),
            $history
        );
    }

    public function viewInternalFile(Request $request, ImsMasterDocument $document)
    {
        if (!$document->file_path || !Storage::disk('public')->exists($document->file_path)) {
            abort(404, 'File dokumen tidak ditemukan.');
        }

        $fullPath = Storage::disk('public')->path($document->file_path);
        $filename = $document->original_file_name ?: $this->sanitizeFilename($document->doc_number . '.pdf');

        $this->accessLogService->record(
            'mlod_internal',
            (int) $document->id,
            'view',
            Auth::user(),
            $document->doc_number,
            $document->doc_title,
            $request->ip(),
            $request->hasHeader('Range')
        );

        return $this->watermarkService->buildFileResponse(
            $fullPath,
            $filename,
            'inline',
            Auth::user(),
            $document
        );
    }

    public function downloadInternalFile(Request $request, ImsMasterDocument $document)
    {
        if (!$document->file_path || !Storage::disk('public')->exists($document->file_path)) {
            abort(404, 'File dokumen tidak ditemukan.');
        }

        $fullPath = Storage::disk('public')->path($document->file_path);
        $filename = $document->original_file_name ?: $this->sanitizeFilename($document->doc_number . '.pdf');

        $this->accessLogService->record(
            'mlod_internal',
            (int) $document->id,
            'download',
            Auth::user(),
            $document->doc_number,
            $document->doc_title,
            $request->ip()
        );

        return $this->watermarkService->buildFileResponse(
            $fullPath,
            $filename,
            'attachment',
            Auth::user(),
            $document
        );
    }

    public function accessLogs(string $type, int $id)
    {
        $this->authorizeImsUser();

        if (!in_array($type, ['internal', 'external', 'archive'], true)) {
            abort(404);
        }

        $docType = match ($type) {
            'internal' => 'mlod_internal',
            'external' => 'mlod_external',
            'archive' => 'mlod_archive',
        };

        $title = match ($type) {
            'internal' => optional(ImsMasterDocument::find($id), fn ($d) => "{$d->doc_number} — {$d->doc_title}") ?? 'MLOD Internal',
            'external' => optional(ImsExternalDocument::find($id), fn ($d) => $d->doc_title) ?? 'MLOD External',
            'archive' => optional(ImsArchiveDocument::find($id), fn ($d) => $d->doc_title) ?? 'MLOD Archive',
        };

        $result = $this->accessLogService->getLogsForDocument([$docType], $id);

        return response()->json([
            'success' => true,
            'title' => $title,
            'summary' => $result['summary'],
            'logs' => $result['logs'],
        ]);
    }

    protected function sanitizeFilename(string $name): string
    {
        return (string) preg_replace('/[\\\\\/:*?"<>|]+/', '-', $name);
    }

    public function exportInternal(Request $request)
    {
        $this->authorizeImsUser();

        @ini_set('memory_limit', '512M');
        @set_time_limit(180);

        $query = ImsMasterDocument::query()->orderBy('doc_number');
        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('doc_number', 'like', "%{$search}%")
                    ->orWhere('doc_title', 'like', "%{$search}%")
                    ->orWhere('dept', 'like', "%{$search}%");
            });
        }
        $status = trim((string) $request->query('status', ''));
        if ($status !== '') {
            $query->where('status', $status);
        }
        $deptValues = $this->parseMultiFilter($request, 'dept');
        if ($deptValues !== []) {
            $query->whereIn(
                DB::raw('LOWER(TRIM(dept))'),
                array_map('strtolower', $deptValues)
            );
        }
        $divValues = $this->parseMultiFilter($request, 'div');
        if ($divValues !== []) {
            $query->whereIn(
                DB::raw('LOWER(TRIM(`div`))'),
                array_map('strtolower', $divValues)
            );
        }

        $dept = implode(', ', $deptValues);
        $div = implode(', ', $divValues);

        $rows = $query->get([
            'doc_number',
            'doc_title',
            'type_of_doc',
            'dept',
            'div',
            'revision_number',
            'issue_date',
            'revision_date',
            'status',
            'pic',
        ]);
        $filename = 'mlod-internal-' . now()->format('Ymd') . '.pdf';

        return Pdf::loadView('ims.pdf.mlod-internal', compact('rows', 'status', 'dept', 'div'))
            ->setPaper('a4', 'landscape')
            ->download($filename);
    }

    // ==================== MLOD EXTERNAL ====================

    public function storeExternal(Request $request)
    {
        $this->authorizeImsUser();

        $validated = $request->validate([
            'year_of_issue' => ['required', 'integer', 'min:1900', 'max:2100'],
            'doc_title' => ['required', 'string'],
            'source' => ['required', 'string', 'max:255'],
            'status' => ['required', 'string', Rule::in(['Aktif', 'Tidak Aktif'])],
            'file_upload' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx', 'max:15360'],
        ]);

        $filePath = null;
        $originalName = null;
        if ($request->hasFile('file_upload')) {
            $file = $request->file('file_upload');
            $originalName = $file->getClientOriginalName();
            $ext = strtolower($file->getClientOriginalExtension() ?: pathinfo($originalName, PATHINFO_EXTENSION) ?: 'pdf');
            $storedName = $this->importService->buildTitledStorageFilename(
                'ims/mlod/external',
                (int) $validated['year_of_issue'],
                (string) $validated['doc_title'],
                $ext
            );
            $filePath = $file->storeAs('ims/mlod/external', $storedName, 'public');
        }

        ImsExternalDocument::create([
            'year_of_issue' => $validated['year_of_issue'],
            'doc_title' => $validated['doc_title'],
            'source' => $validated['source'],
            'status' => $validated['status'],
            'file_path' => $filePath,
            'original_file_name' => $originalName,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ]);

        return $this->respondResult($request, 'external', 'Dokumen eksternal berhasil ditambahkan.');
    }

    public function updateExternal(Request $request, ImsExternalDocument $document)
    {
        $this->authorizeImsUser();

        $validated = $request->validate([
            'year_of_issue' => ['required', 'integer', 'min:1900', 'max:2100'],
            'doc_title' => ['required', 'string'],
            'source' => ['required', 'string', 'max:255'],
            'status' => ['required', 'string', Rule::in(['Aktif', 'Tidak Aktif'])],
            'file_upload' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx', 'max:15360'],
        ]);

        if ($request->hasFile('file_upload')) {
            if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
                Storage::disk('public')->delete($document->file_path);
            }
            $file = $request->file('file_upload');
            $originalName = $file->getClientOriginalName();
            $ext = strtolower($file->getClientOriginalExtension() ?: pathinfo($originalName, PATHINFO_EXTENSION) ?: 'pdf');
            $storedName = $this->importService->buildTitledStorageFilename(
                'ims/mlod/external',
                (int) $validated['year_of_issue'],
                (string) $validated['doc_title'],
                $ext,
                $document->file_path
            );
            $document->file_path = $file->storeAs('ims/mlod/external', $storedName, 'public');
            $document->original_file_name = $originalName;
        }

        $document->fill([
            'year_of_issue' => $validated['year_of_issue'],
            'doc_title' => $validated['doc_title'],
            'source' => $validated['source'],
            'status' => $validated['status'],
            'updated_by' => Auth::id(),
        ]);
        $document->save();

        return $this->respondResult($request, 'external', 'Dokumen eksternal berhasil diperbarui.');
    }

    public function uploadExternalFile(Request $request)
    {
        $this->authorizeImsUser();

        $validated = $request->validate([
            'document_id' => ['required', 'integer', 'exists:ims_external_documents,id'],
            'file_upload' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx', 'max:15360'],
        ]);

        $document = ImsExternalDocument::findOrFail($validated['document_id']);
        if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
            Storage::disk('public')->delete($document->file_path);
        }

        $file = $request->file('file_upload');
        $originalName = $file->getClientOriginalName();
        $ext = strtolower($file->getClientOriginalExtension() ?: pathinfo($originalName, PATHINFO_EXTENSION) ?: 'pdf');
        $storedName = $this->importService->buildTitledStorageFilename(
            'ims/mlod/external',
            (int) $document->year_of_issue,
            (string) $document->doc_title,
            $ext,
            $document->file_path
        );
        $document->update([
            'file_path' => $file->storeAs('ims/mlod/external', $storedName, 'public'),
            'original_file_name' => $originalName,
            'updated_by' => Auth::id(),
        ]);

        return $this->respondResult($request, 'external', 'File dokumen eksternal berhasil diunggah.');
    }

    public function downloadExternalFile(Request $request, ImsExternalDocument $document)
    {
        if (!$document->file_path || !Storage::disk('public')->exists($document->file_path)) {
            abort(404, 'File dokumen eksternal belum diunggah.');
        }

        $fullPath = Storage::disk('public')->path($document->file_path);
        $filename = $document->original_file_name ?: ('external-' . $document->id . '.pdf');
        $isDownload = $request->boolean('download');
        $disposition = (!$isDownload && $this->watermarkService->isPdfFile($fullPath, $filename))
            ? 'inline'
            : 'attachment';

        $this->accessLogService->record(
            'mlod_external',
            (int) $document->id,
            $isDownload ? 'download' : 'view',
            Auth::user(),
            null,
            $document->doc_title,
            $request->ip(),
            $request->hasHeader('Range')
        );

        return $this->watermarkService->buildFileResponse(
            $fullPath,
            $filename,
            $disposition,
            Auth::user(),
            $document
        );
    }

    public function destroyExternal(Request $request, ImsExternalDocument $document)
    {
        $this->authorizeImsUser();

        if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
            Storage::disk('public')->delete($document->file_path);
        }
        $document->delete();

        return $this->respondResult($request, 'external', 'Dokumen eksternal berhasil dihapus.');
    }

    public function exportExternal(Request $request)
    {
        $this->authorizeImsUser();

        @ini_set('memory_limit', '512M');
        @set_time_limit(180);

        $query = ImsExternalDocument::query()->orderByDesc('year_of_issue')->orderBy('doc_title');
        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('doc_title', 'like', "%{$search}%")
                    ->orWhere('source', 'like', "%{$search}%");
            });
        }
        $status = trim((string) $request->query('status', ''));
        if ($status !== '') {
            $query->where('status', $status);
        }
        $sourceValues = $this->parseMultiFilter($request, 'source');
        if ($sourceValues !== []) {
            $query->whereIn(
                DB::raw('LOWER(TRIM(source))'),
                array_map('strtolower', $sourceValues)
            );
        }
        $yearValues = array_values(array_filter(array_map('intval', $this->parseMultiFilter($request, 'year')), fn ($y) => $y > 0));
        if ($yearValues !== []) {
            $query->whereIn('year_of_issue', $yearValues);
        }

        $source = implode(', ', $sourceValues);
        $year = implode(', ', $yearValues);

        $rows = $query->get(['year_of_issue', 'doc_title', 'source', 'status']);
        $filename = 'mlod-external-' . now()->format('Ymd') . '.pdf';

        return Pdf::loadView('ims.pdf.mlod-external', compact('rows', 'status', 'source', 'year'))
            ->setPaper('a4', 'portrait')
            ->download($filename);
    }

    // ==================== ARCHIVE ====================

    public function storeArchive(Request $request)
    {
        $this->authorizeImsUser();

        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:1900', 'max:2100'],
            'doc_title' => ['required', 'string'],
            'source' => ['required', 'string', 'max:255'],
            'status' => ['required', 'string', Rule::in(['Tersimpan', 'Sudah dimusnahkan', 'Tidak Aktif'])],
            'file_upload' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx', 'max:15360'],
        ]);

        $filePath = null;
        $originalName = null;
        if ($request->hasFile('file_upload')) {
            $file = $request->file('file_upload');
            $originalName = $file->getClientOriginalName();
            $ext = strtolower($file->getClientOriginalExtension() ?: pathinfo($originalName, PATHINFO_EXTENSION) ?: 'pdf');
            $storedName = $this->importService->buildTitledStorageFilename(
                'ims/mlod/archive',
                (int) $validated['year'],
                (string) $validated['doc_title'],
                $ext
            );
            $filePath = $file->storeAs('ims/mlod/archive', $storedName, 'public');
        }

        ImsArchiveDocument::create([
            'year' => $validated['year'],
            'doc_title' => $validated['doc_title'],
            'source' => $validated['source'],
            'status' => $validated['status'],
            'file_path' => $filePath,
            'original_file_name' => $originalName,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ]);

        return $this->respondResult($request, 'archive', 'Data Archive berhasil ditambahkan.');
    }

    public function updateArchive(Request $request, ImsArchiveDocument $document)
    {
        $this->authorizeImsUser();

        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:1900', 'max:2100'],
            'doc_title' => ['required', 'string'],
            'source' => ['required', 'string', 'max:255'],
            'status' => ['required', 'string', Rule::in(['Tersimpan', 'Sudah dimusnahkan', 'Tidak Aktif'])],
            'file_upload' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx', 'max:15360'],
        ]);

        if ($request->hasFile('file_upload')) {
            if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
                Storage::disk('public')->delete($document->file_path);
            }
            $file = $request->file('file_upload');
            $originalName = $file->getClientOriginalName();
            $ext = strtolower($file->getClientOriginalExtension() ?: pathinfo($originalName, PATHINFO_EXTENSION) ?: 'pdf');
            $storedName = $this->importService->buildTitledStorageFilename(
                'ims/mlod/archive',
                (int) $validated['year'],
                (string) $validated['doc_title'],
                $ext,
                $document->file_path
            );
            $document->file_path = $file->storeAs('ims/mlod/archive', $storedName, 'public');
            $document->original_file_name = $originalName;
        }

        $document->fill([
            'year' => $validated['year'],
            'doc_title' => $validated['doc_title'],
            'source' => $validated['source'],
            'status' => $validated['status'],
            'updated_by' => Auth::id(),
        ]);
        $document->save();

        return $this->respondResult($request, 'archive', 'Data Archive berhasil diperbarui.');
    }

    public function uploadArchiveFile(Request $request)
    {
        $this->authorizeImsUser();

        $validated = $request->validate([
            'document_id' => ['required', 'integer', 'exists:ims_archive_documents,id'],
            'file_upload' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx', 'max:15360'],
        ]);

        $document = ImsArchiveDocument::findOrFail($validated['document_id']);
        if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
            Storage::disk('public')->delete($document->file_path);
        }

        $file = $request->file('file_upload');
        $originalName = $file->getClientOriginalName();
        $ext = strtolower($file->getClientOriginalExtension() ?: pathinfo($originalName, PATHINFO_EXTENSION) ?: 'pdf');
        $storedName = $this->importService->buildTitledStorageFilename(
            'ims/mlod/archive',
            (int) $document->year,
            (string) $document->doc_title,
            $ext,
            $document->file_path
        );
        $document->update([
            'file_path' => $file->storeAs('ims/mlod/archive', $storedName, 'public'),
            'original_file_name' => $originalName,
            'updated_by' => Auth::id(),
        ]);

        return $this->respondResult($request, 'archive', 'File Archive berhasil diunggah.');
    }

    public function downloadArchiveFile(Request $request, ImsArchiveDocument $document)
    {
        if (!$document->file_path || !Storage::disk('public')->exists($document->file_path)) {
            abort(404, 'File archive belum diunggah.');
        }

        $fullPath = Storage::disk('public')->path($document->file_path);
        $filename = $document->original_file_name ?: ('archive-' . $document->id . '.pdf');
        $isDownload = $request->boolean('download');
        $disposition = (!$isDownload && $this->watermarkService->isPdfFile($fullPath, $filename))
            ? 'inline'
            : 'attachment';

        $this->accessLogService->record(
            'mlod_archive',
            (int) $document->id,
            $isDownload ? 'download' : 'view',
            Auth::user(),
            null,
            $document->doc_title,
            $request->ip(),
            $request->hasHeader('Range')
        );

        return $this->watermarkService->buildFileResponse(
            $fullPath,
            $filename,
            $disposition,
            Auth::user(),
            $document
        );
    }

    public function destroyArchive(Request $request, ImsArchiveDocument $document)
    {
        $this->authorizeImsUser();

        if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
            Storage::disk('public')->delete($document->file_path);
        }
        $document->delete();

        return $this->respondResult($request, 'archive', 'Data Archive berhasil dihapus.');
    }

    public function exportArchive(Request $request)
    {
        $this->authorizeImsUser();

        @ini_set('memory_limit', '512M');
        @set_time_limit(180);

        $query = ImsArchiveDocument::query()->orderByDesc('year')->orderBy('doc_title');
        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('doc_title', 'like', "%{$search}%")
                    ->orWhere('source', 'like', "%{$search}%");
            });
        }
        $status = trim((string) $request->query('status', ''));
        if ($status !== '') {
            $query->where('status', $status);
        }
        $sourceValues = $this->parseMultiFilter($request, 'source');
        if ($sourceValues !== []) {
            $query->whereIn(
                DB::raw('LOWER(TRIM(source))'),
                array_map('strtolower', $sourceValues)
            );
        }
        $yearValues = array_values(array_filter(array_map('intval', $this->parseMultiFilter($request, 'year')), fn ($y) => $y > 0));
        if ($yearValues !== []) {
            $query->whereIn('year', $yearValues);
        }

        $source = implode(', ', $sourceValues);
        $year = implode(', ', $yearValues);

        $rows = $query->get(['year', 'doc_title', 'source', 'status']);
        $filename = 'mlod-archive-' . now()->format('Ymd') . '.pdf';

        return Pdf::loadView('ims.pdf.mlod-archive', compact('rows', 'status', 'source', 'year'))
            ->setPaper('a4', 'portrait')
            ->download($filename);
    }

    /**
     * @param  array<int, string>  $items
     * @return array<int, string>
     */
    protected function distinctSortedStrings(array $items): array
    {
        $map = [];
        foreach ($items as $item) {
            $clean = trim((string) $item);
            if ($clean === '') {
                continue;
            }
            $key = strtolower($clean);
            if (!isset($map[$key])) {
                $map[$key] = $clean;
            }
        }
        $list = array_values($map);
        natcasesort($list);

        return array_values($list);
    }

    // ==================== BULK IMPORT & BULK UPLOAD ====================

    public function downloadTemplate(string $tab)
    {
        $this->authorizeImsUser();

        if (!in_array($tab, ['internal', 'external', 'archive'], true)) {
            abort(404);
        }

        $xlsxPath = $this->importService->generateXlsxTemplate($tab);
        $filename = "template-mlod-{$tab}.xlsx";

        return response()
            ->download($xlsxPath, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    public function importInternal(Request $request)
    {
        $this->authorizeImsUser();

        $request->validate([
            'import_file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:10240'],
        ]);

        $res = $this->importService->importInternal($request->file('import_file'), Auth::user());
        if (!empty($res['duplicates'])) {
            return $this->rejectDuplicateImport($request, $res['duplicates']);
        }
        $feedback = $this->buildImportFeedback($res);

        return $this->respondResult(
            $request,
            'internal',
            "Import MLOD Internal selesai: {$res['created']} baru, {$res['updated']} diperbarui, {$res['skipped']} dilewati.",
            $feedback['warning'],
            $feedback['details'],
            $feedback['status']
        );
    }

    public function syncInternalOrg(Request $request)
    {
        abort_unless(Auth::user()?->role === 'admin', 403, 'Aksi sinkronisasi Dept hanya dapat dilakukan oleh Admin.');

        $res = $this->importService->syncMasterDeptAndDiv();
        $message = $res['updated_rows'] > 0
            ? "Sinkronisasi selesai: {$res['updated_rows']} baris MLOD diperbarui ({$res['updated_dept']} Dept, {$res['updated_div']} Divisi)."
            : 'Semua Dept & Divisi di MLOD Internal sudah sesuai dengan Master Dept & Divisi.';

        $details = $res['unmapped_depts'] ?? [];
        $warning = $details !== []
            ? 'Beberapa Dept di MLOD belum terdaftar di Master Dept:'
            : null;
        $status = $details !== [] ? 'warning' : null;

        return $this->respondResult(
            $request,
            'internal',
            $message,
            $warning,
            $details,
            $status
        );
    }

    /**
     * Collect direct uploaded files and/or extract files from uploaded ZIP archives.
     *
     * @param  array<int, string>  $allowedExtensions
     * @return array{files: array<int, \Illuminate\Http\UploadedFile>, invalid_files: array<int, string>, temp_dirs: array<int, string>}
     */
    protected function collectBulkUploadFiles(Request $request, array $allowedExtensions): array
    {
        $uploaded = [];
        if ($request->hasFile('upload_files')) {
            $raw = $request->file('upload_files');
            $uploaded = is_array($raw) ? $raw : [$raw];
        } elseif ($request->hasFile('zip_file')) {
            $uploaded = [$request->file('zip_file')];
        }

        $files = [];
        $invalidFiles = [];
        $tempDirs = [];

        foreach ($uploaded as $file) {
            if (!$file) {
                continue;
            }
            $ext = strtolower($file->getClientOriginalExtension());
            if ($ext === 'zip') {
                $extracted = $this->importService->extractFilesFromZip($file, $allowedExtensions);
                $files = array_merge($files, $extracted['files']);
                $invalidFiles = array_merge($invalidFiles, $extracted['invalid_files']);
                if (!empty($extracted['temp_dir'])) {
                    $tempDirs[] = $extracted['temp_dir'];
                }
            } elseif (in_array($ext, $allowedExtensions, true)) {
                $files[] = $file;
            } else {
                $invalidFiles[] = $file->getClientOriginalName();
            }
        }

        return [
            'files' => $files,
            'invalid_files' => $invalidFiles,
            'temp_dirs' => $tempDirs,
        ];
    }

    public function bulkUploadInternalFiles(Request $request)
    {
        $this->authorizeImsUser();

        $request->validate([
            'upload_files' => ['required_without:zip_file', 'array', 'min:1'],
            'upload_files.*' => ['file', 'mimes:pdf,zip', 'max:51200'],
            'zip_file' => ['required_without:upload_files', 'file', 'mimes:zip', 'max:51200'],
        ], [
            'upload_files.required_without' => 'Pilih minimal 1 file PDF atau arsip ZIP.',
            'upload_files.*.mimes' => 'File harus berformat PDF atau ZIP.',
            'upload_files.*.max' => 'Ukuran maksimal tiap file adalah 50 MB.',
            'zip_file.mimes' => 'File arsip harus berformat ZIP.',
            'zip_file.max' => 'Ukuran maksimal file ZIP adalah 50 MB.',
        ]);

        $collected = $this->collectBulkUploadFiles($request, ['pdf']);

        try {
            if (empty($collected['files'])) {
                return response()->json([
                    'message' => 'Tidak ada file PDF valid yang ditemukan.',
                    'errors' => ['upload_files' => ['Pilih minimal 1 file PDF atau arsip ZIP berisi PDF yang valid.']],
                ], 422);
            }

            $res = $this->importService->bulkUploadInternalFiles($collected['files'], Auth::user());
        } finally {
            foreach ($collected['temp_dirs'] as $dir) {
                $this->importService->cleanupTempDir($dir);
            }
        }

        $details = [];
        if (!empty($res['unmatched'])) {
            $details[] = 'File tidak cocok dengan Doc. Number di MLOD Internal: ' . implode(', ', $res['unmatched']);
        }
        if (!empty($collected['invalid_files'])) {
            $details[] = 'File non-PDF diabaikan: ' . implode(', ', $collected['invalid_files']);
        }
        $status = $details !== [] ? ($res['matched'] === 0 ? 'error' : 'warning') : null;
        $warning = $details !== [] ? 'Sebagian file tidak dapat diproses:' : null;

        return $this->respondResult(
            $request,
            'internal',
            "{$res['matched']} file PDF berhasil dicocokkan & diunggah ke MLOD Internal.",
            $warning,
            $details,
            $status
        );
    }

    public function importExternal(Request $request)
    {
        $this->authorizeImsUser();

        $request->validate([
            'import_file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:10240'],
        ]);

        $res = $this->importService->importExternal($request->file('import_file'), (int) Auth::id());
        if (!empty($res['duplicates'])) {
            return $this->rejectDuplicateImport($request, $res['duplicates']);
        }
        $feedback = $this->buildImportFeedback($res);

        return $this->respondResult(
            $request,
            'external',
            "Import MLOD External selesai: {$res['created']} baru, {$res['updated']} diperbarui, {$res['skipped']} dilewati.",
            $feedback['warning'],
            $feedback['details'],
            $feedback['status']
        );
    }

    public function bulkUploadExternalFiles(Request $request)
    {
        $this->authorizeImsUser();

        $validated = $request->validate([
            'upload_files' => ['required_without:zip_file', 'array', 'min:1'],
            'upload_files.*' => ['file', 'mimes:pdf,doc,docx,xls,xlsx,zip', 'max:51200'],
            'zip_file' => ['required_without:upload_files', 'file', 'mimes:zip', 'max:51200'],
            'year_of_issue' => ['required', 'integer', 'min:1900', 'max:2100'],
            'source' => ['required', 'string', 'max:255'],
            'status' => ['required', 'string', Rule::in(['Aktif', 'Tidak Aktif'])],
            'auto_create' => ['nullable', 'boolean'],
        ]);

        $collected = $this->collectBulkUploadFiles($request, ['pdf', 'doc', 'docx', 'xls', 'xlsx']);

        try {
            if (empty($collected['files'])) {
                return response()->json([
                    'message' => 'Tidak ada file dokumen valid (PDF/Word/Excel) yang ditemukan.',
                    'errors' => ['upload_files' => ['Pilih minimal 1 file dokumen (PDF/Word/Excel) atau arsip ZIP yang valid.']],
                ], 422);
            }

            $res = $this->importService->bulkUploadExternalFiles(
                $collected['files'],
                [
                    'year_of_issue' => (int) $validated['year_of_issue'],
                    'source' => $validated['source'],
                    'status' => $validated['status'],
                    'auto_create' => $request->boolean('auto_create'),
                ],
                (int) Auth::id()
            );
        } finally {
            foreach ($collected['temp_dirs'] as $dir) {
                $this->importService->cleanupTempDir($dir);
            }
        }

        $details = [];
        if (!empty($res['skipped'])) {
            $details[] = 'File dilewati karena tidak cocok judul: ' . implode(', ', $res['skipped']);
        }
        if (!empty($collected['invalid_files'])) {
            $details[] = 'File format tidak didukung diabaikan: ' . implode(', ', $collected['invalid_files']);
        }
        $status = $details !== [] ? (($res['matched'] === 0 && $res['created'] === 0) ? 'error' : 'warning') : null;
        $warning = $details !== [] ? 'Sebagian file tidak dapat diproses:' : null;

        return $this->respondResult(
            $request,
            'external',
            "Upload file MLOD External selesai: {$res['matched']} cocok dengan baris lama, {$res['created']} baris baru dibuat.",
            $warning,
            $details,
            $status
        );
    }

    public function importArchive(Request $request)
    {
        $this->authorizeImsUser();

        $request->validate([
            'import_file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:10240'],
        ]);

        $res = $this->importService->importArchive($request->file('import_file'), (int) Auth::id());
        if (!empty($res['duplicates'])) {
            return $this->rejectDuplicateImport($request, $res['duplicates']);
        }
        $feedback = $this->buildImportFeedback($res);

        return $this->respondResult(
            $request,
            'archive',
            "Import Archive selesai: {$res['created']} baru, {$res['updated']} diperbarui, {$res['skipped']} dilewati.",
            $feedback['warning'],
            $feedback['details'],
            $feedback['status']
        );
    }

    public function bulkUploadArchiveFiles(Request $request)
    {
        $this->authorizeImsUser();

        $validated = $request->validate([
            'upload_files' => ['required_without:zip_file', 'array', 'min:1'],
            'upload_files.*' => ['file', 'mimes:pdf,doc,docx,xls,xlsx,zip', 'max:51200'],
            'zip_file' => ['required_without:upload_files', 'file', 'mimes:zip', 'max:51200'],
            'year' => ['required', 'integer', 'min:1900', 'max:2100'],
            'source' => ['required', 'string', 'max:255'],
            'status' => ['required', 'string', Rule::in(['Tersimpan', 'Sudah dimusnahkan', 'Tidak Aktif'])],
            'auto_create' => ['nullable', 'boolean'],
        ]);

        $collected = $this->collectBulkUploadFiles($request, ['pdf', 'doc', 'docx', 'xls', 'xlsx']);

        try {
            if (empty($collected['files'])) {
                return response()->json([
                    'message' => 'Tidak ada file dokumen valid (PDF/Word/Excel) yang ditemukan.',
                    'errors' => ['upload_files' => ['Pilih minimal 1 file dokumen (PDF/Word/Excel) atau arsip ZIP yang valid.']],
                ], 422);
            }

            $res = $this->importService->bulkUploadArchiveFiles(
                $collected['files'],
                [
                    'year' => (int) $validated['year'],
                    'source' => $validated['source'],
                    'status' => $validated['status'],
                    'auto_create' => $request->boolean('auto_create'),
                ],
                (int) Auth::id()
            );
        } finally {
            foreach ($collected['temp_dirs'] as $dir) {
                $this->importService->cleanupTempDir($dir);
            }
        }

        $details = [];
        if (!empty($res['skipped'])) {
            $details[] = 'File dilewati karena tidak cocok judul: ' . implode(', ', $res['skipped']);
        }
        if (!empty($collected['invalid_files'])) {
            $details[] = 'File format tidak didukung diabaikan: ' . implode(', ', $collected['invalid_files']);
        }
        $status = $details !== [] ? (($res['matched'] === 0 && $res['created'] === 0) ? 'error' : 'warning') : null;
        $warning = $details !== [] ? 'Sebagian file tidak dapat diproses:' : null;

        return $this->respondResult(
            $request,
            'archive',
            "Upload file Archive selesai: {$res['matched']} cocok dengan baris lama, {$res['created']} baris baru dibuat.",
            $warning,
            $details,
            $status
        );
    }
}
