<?php

namespace App\Http\Controllers\IMS;

use App\Http\Controllers\Controller;
use App\Models\IMS\ImsDocumentRequest;
use App\Models\IMS\ImsMasterDocument;
use App\Models\IMS\ImsNotification;
use App\Services\IMS\DocumentAccessLogService;
use App\Services\IMS\DocumentControlService;
use App\Services\IMS\DocumentHistoryService;
use App\Services\IMS\PdfWatermarkService;
use App\Services\OrganizationMasterService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DocumentControlController extends Controller
{
    public function __construct(
        protected DocumentControlService $service,
        protected OrganizationMasterService $orgService,
        protected DocumentHistoryService $historyService,
        protected PdfWatermarkService $watermarkService,
        protected DocumentAccessLogService $accessLogService
    ) {
    }

    /**
     * Restrict Monitoring Data query to the user's own department unless Admin or DC Center.
     */
    protected function applyMonitoringScope($query, $user): bool
    {
        $canViewAllDepts = $user && ($user->role === 'admin' || $this->service->isDcCenterUser($user));

        if (!$canViewAllDepts && $user) {
            $userDept = strtolower(trim((string) $user->departemen));
            $query->where(function ($q) use ($user, $userDept) {
                if ($userDept !== '') {
                    $q->whereRaw('LOWER(TRIM(dept)) = ?', [$userDept])
                        ->orWhere('user_id', $user->id);
                } else {
                    $q->where('user_id', $user->id);
                }
            });
        }

        return $canViewAllDepts;
    }

    /**
     * Monitoring Data: list all RFD requests with search, filters, and status summary.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $baseQuery = ImsDocumentRequest::query();
        $canViewAllDepts = $this->applyMonitoringScope($baseQuery, $user);

        $query = (clone $baseQuery)->with(['approvalSteps', 'user'])->latest();

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('req_number', 'like', "%{$search}%")
                    ->orWhere('doc_number', 'like', "%{$search}%")
                    ->orWhere('doc_title', 'like', "%{$search}%")
                    ->orWhere('requester_name', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($typeOfDoc = $request->query('type_of_doc')) {
            $query->where('type_of_doc', $typeOfDoc);
        }

        if ($canViewAllDepts && ($dept = $request->query('dept'))) {
            $query->where('dept', $dept);
        }

        if ($dateFrom = trim((string) $request->query('date_from', ''))) {
            $query->whereDate('request_date', '>=', $dateFrom);
        }

        if ($dateTo = trim((string) $request->query('date_to', ''))) {
            $query->whereDate('request_date', '<=', $dateTo);
        }

        $requests = $query->paginate(15)->withQueryString();

        $summary = [
            'all' => (clone $baseQuery)->count(),
            'pending' => (clone $baseQuery)->whereIn('status', ['Pending', 'In Progress'])->count(),
            'revision' => (clone $baseQuery)->where('status', 'Revision')->count(),
            'completed' => (clone $baseQuery)->where('status', 'Completed')->count(),
            'rejected' => (clone $baseQuery)->where('status', 'Rejected')->count(),
        ];

        $service = $this->service;
        $departments = $this->orgService->getDepartmentNames();

        return view('ims.document_control.index', compact(
            'requests',
            'summary',
            'user',
            'service',
            'departments',
            'canViewAllDepts'
        ));
    }

    /**
     * JSON dataset for Monitoring Data table.
     */
    public function data(Request $request)
    {
        $user = Auth::user();
        $baseQuery = ImsDocumentRequest::query();
        $canViewAllDepts = $this->applyMonitoringScope($baseQuery, $user);

        if ($dateFrom = trim((string) $request->query('date_from', ''))) {
            $baseQuery->whereDate('request_date', '>=', $dateFrom);
        }

        if ($dateTo = trim((string) $request->query('date_to', ''))) {
            $baseQuery->whereDate('request_date', '<=', $dateTo);
        }

        $query = (clone $baseQuery)->with(['approvalSteps', 'user'])->latest();

        if ($status = $request->query('status')) {
            if ($status === 'Pending') {
                $query->whereIn('status', ['Pending', 'In Progress']);
            } else {
                $query->where('status', $status);
            }
        }

        if ($typeOfDoc = $request->query('type_of_doc')) {
            $query->where('type_of_doc', $typeOfDoc);
        }

        if ($canViewAllDepts && ($dept = $request->query('dept'))) {
            $query->where('dept', $dept);
        }

        $rows = $query->get()->map(function (ImsDocumentRequest $item) use ($user) {
            return [
                'id' => $item->id,
                'req_number' => $item->req_number,
                'request_date' => $item->request_date?->format('Y-m-d'),
                'request_date_formatted' => $item->request_date?->format('d M Y') ?? '-',
                'requester_name' => $item->requester_name,
                'dept' => $item->dept,
                'div' => $item->div,
                'doc_number' => $item->doc_number,
                'doc_title' => $item->doc_title,
                'type_of_doc' => $item->type_of_doc,
                'type_of_req' => $item->type_of_req,
                'revision_number' => $item->revision_number,
                'status' => $item->status,
                'current_step_order' => $item->current_step_order,
                'current_step_role' => $item->current_step_role,
                'can_approve' => $this->service->canUserApprove($user, $item),
                'show_url' => route('ims.document-control.show', $item),
                'approval_steps' => $item->approvalSteps->map(fn ($step) => [
                    'step_order' => $step->step_order,
                    'approver_role' => $step->approver_role,
                    'status' => $step->status,
                ])->values(),
            ];
        });

        $summary = [
            'all' => (clone $baseQuery)->count(),
            'pending' => (clone $baseQuery)->whereIn('status', ['Pending', 'In Progress'])->count(),
            'revision' => (clone $baseQuery)->where('status', 'Revision')->count(),
            'completed' => (clone $baseQuery)->where('status', 'Completed')->count(),
            'rejected' => (clone $baseQuery)->where('status', 'Rejected')->count(),
        ];

        return response()->json([
            'data' => $rows,
            'summary' => $summary,
        ]);
    }

    /**
     * Registrasi: show the Add Data (RFD) form.
     */
    public function create()
    {
        $mlodDocuments = ImsMasterDocument::orderBy('doc_number')->get();
        $departments = $this->orgService->getDepartmentNames();
        $divisions = $this->orgService->getDivisionNames();
        $divisionItems = $this->orgService->getActiveDivisions();
        $user = Auth::user();

        $defaultDept = '';
        if ($user && $user->departemen) {
            foreach ($departments as $deptOption) {
                if (strcasecmp(trim((string) $user->departemen), $deptOption) === 0) {
                    $defaultDept = $deptOption;
                    break;
                }
            }
        }

        $defaultDiv = '';
        if ($user && $user->bagian) {
            foreach ($divisions as $divOption) {
                if (strcasecmp(trim((string) $user->bagian), $divOption) === 0) {
                    $defaultDiv = $divOption;
                    break;
                }
            }
        }

        $defaultRequesterName = $user ? ($user->nama_lengkap ?: $user->username) : '';

        return view('ims.document_control.create', [
            'departments' => $departments,
            'divisions' => $divisions,
            'divisionItems' => $divisionItems,
            'requestTypes' => config('ims.request_types', []),
            'documentTypes' => config('ims.document_types', []),
            'approvalMatrix' => config('ims.approval_matrix', []),
            'flowOverrides' => $this->service->getActiveFlowOverrides(),
            'mlodDocuments' => $mlodDocuments,
            'todayDate' => now()->toDateString(),
            'defaultRequesterName' => $defaultRequesterName,
            'defaultDept' => $defaultDept,
            'defaultDiv' => $defaultDiv,
        ]);
    }

    /**
     * Reject duplicate doc_number when submitting or resubmitting a "New Doc." request.
     */
    protected function newDocNumberUniqueRule(string $typeOfReq, ?int $ignoreRequestId = null): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($typeOfReq, $ignoreRequestId) {
            if ($typeOfReq !== 'New Doc.') {
                return;
            }

            $normalized = strtolower(trim((string) $value));
            if ($normalized === '') {
                return;
            }

            if (ImsMasterDocument::whereRaw('LOWER(TRIM(doc_number)) = ?', [$normalized])->exists()) {
                $fail("Doc. Number '{$value}' sudah terdaftar di MLOD. Untuk mengubah dokumen yang sudah ada, gunakan Type of Req: Revise atau Obsolete.");
                return;
            }

            $activeRequestQuery = ImsDocumentRequest::whereRaw('LOWER(TRIM(doc_number)) = ?', [$normalized])
                ->where('status', '!=', 'Rejected');

            if ($ignoreRequestId !== null) {
                $activeRequestQuery->where('id', '!=', $ignoreRequestId);
            }

            if ($activeRequestQuery->exists()) {
                $fail("Doc. Number '{$value}' sudah digunakan pada pengajuan RFD lain yang masih aktif atau sudah selesai.");
            }
        };
    }

    /**
     * Store a newly registered RFD submission.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'requester_name' => ['required', 'string', 'max:255'],
            'dept' => ['required', 'string', Rule::in($this->orgService->getDepartmentNames())],
            'div' => ['required', 'string', Rule::in($this->orgService->getDivisionNames())],
            'type_of_req' => ['required', 'string', Rule::in(config('ims.request_types', []))],
            'revision_number' => ['nullable', 'required_if:type_of_req,Revise', 'integer', 'min:1', 'max:999'],
            'type_of_doc' => ['required', 'string', Rule::in(config('ims.document_types', []))],
            'master_document_id' => ['nullable', 'integer', 'exists:ims_master_documents,id'],
            'doc_number' => [
                'required',
                'string',
                'max:100',
                $this->newDocNumberUniqueRule((string) $request->input('type_of_req')),
            ],
            'doc_title' => ['required', 'string', 'max:255'],
            'detail_before' => ['required', 'string'],
            'detail_after' => ['required', 'string'],
            'file_upload' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ], [
            'revision_number.required_if' => 'Nomor revisi wajib diisi jika Type of Req adalah Revise.',
            'file_upload.mimes' => 'File dokumen harus berformat PDF.',
        ]);

        $docRequest = $this->service->createRequest(
            Auth::user(),
            $validated,
            $request->file('file_upload')
        );

        $message = "Pengajuan {$docRequest->req_number} berhasil disubmit dan diteruskan ke approval {$docRequest->current_step_role}.";
        $redirectUrl = route('ims.document-control.show', $docRequest);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'redirect' => $redirectUrl,
            ]);
        }

        return redirect($redirectUrl)->with('success', $message);
    }

    /**
     * Show RFD detail, approval stepper, PDF file, and action controls.
     */
    public function show(ImsDocumentRequest $documentRequest)
    {
        $documentRequest->load(['user', 'masterDocument', 'approvalSteps.approver']);

        $user = Auth::user();
        $maxRevisions = $this->service->getMaxRevisions();
        $canApprove = $this->service->canUserApprove($user, $documentRequest);
        $canResubmit = $documentRequest->status === 'Revision'
            && $documentRequest->revision_count <= $maxRevisions
            && ($user->id === $documentRequest->user_id || $user->role === 'admin');

        $stepApprovers = [];
        foreach ($documentRequest->approvalSteps as $step) {
            $stepApprovers[$step->step_order] = $this->service->getStepResolution(
                $step->approver_role,
                (string) $documentRequest->dept,
                (string) $documentRequest->div
            );
        }

        $linkedMaster = $documentRequest->masterDocument
            ?? ImsMasterDocument::where('doc_number', $documentRequest->doc_number)->first();
        $documentHistory = $linkedMaster
            ? $this->historyService->getTimelineForDocument($linkedMaster)
            : [];
        $accessCounts = $this->accessLogService->getCountsForTypes(['rfd_attachment', 'rfd_form'], (int) $documentRequest->id);
        $canViewAccessLogs = $this->service->isDcCenterUser($user);

        return view('ims.document_control.show', compact(
            'documentRequest',
            'canApprove',
            'canResubmit',
            'stepApprovers',
            'maxRevisions',
            'documentHistory',
            'accessCounts',
            'canViewAccessLogs'
        ));
    }

    /**
     * Process Approve / Revision / Reject on the active approval step.
     */
    public function approve(Request $request, ImsDocumentRequest $documentRequest)
    {
        $user = Auth::user();

        if (!$this->service->canUserApprove($user, $documentRequest)) {
            abort(403, 'Anda tidak memiliki wewenang untuk memproses step approval ini.');
        }

        $validated = $request->validate([
            'action' => ['required', 'string', Rule::in(['Approved', 'Revision', 'Rejected'])],
            'remarks' => ['nullable', 'required_if:action,Revision,Rejected', 'string', 'max:2000'],
        ], [
            'remarks.required_if' => 'Catatan/alasan wajib diisi untuk aksi Revision atau Rejected.',
        ]);

        $updated = $this->service->processApproval(
            $user,
            $documentRequest,
            $validated['action'],
            $validated['remarks'] ?? null
        );

        $maxRevisions = $this->service->getMaxRevisions();
        $message = ($validated['action'] === 'Revision' && $updated->status === 'Rejected')
            ? "Pengajuan {$updated->req_number} otomatis ditolak (Rejected) karena telah melebihi batas maksimal {$maxRevisions}x revisi."
            : "Status pengajuan {$updated->req_number} diperbarui menjadi {$updated->status}.";
        $redirectUrl = route('ims.document-control.show', $updated);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'redirect' => $redirectUrl,
            ]);
        }

        return redirect($redirectUrl)->with('success', $message);
    }

    /**
     * Resubmit an RFD returned for revision.
     */
    public function resubmit(Request $request, ImsDocumentRequest $documentRequest)
    {
        $user = Auth::user();

        if (
            $documentRequest->status !== 'Revision'
            || $documentRequest->revision_count > $this->service->getMaxRevisions()
            || ($user->id !== $documentRequest->user_id && $user->role !== 'admin')
        ) {
            abort(403, 'Pengajuan tidak dapat disubmit ulang.');
        }

        $validated = $request->validate([
            'doc_number' => [
                'required',
                'string',
                'max:100',
                $this->newDocNumberUniqueRule((string) $documentRequest->type_of_req, $documentRequest->id),
            ],
            'doc_title' => ['required', 'string', 'max:255'],
            'revision_number' => [
                'nullable',
                Rule::requiredIf($documentRequest->type_of_req === 'Revise'),
                'integer',
                'min:1',
                'max:999',
            ],
            'detail_before' => ['required', 'string'],
            'detail_after' => ['required', 'string'],
            'file_upload' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $updated = $this->service->resubmitRevision(
            $user,
            $documentRequest,
            $validated,
            $request->file('file_upload')
        );

        $message = "Revisi {$updated->req_number} berhasil dikirim ulang untuk diperiksa oleh {$updated->current_step_role}.";
        $redirectUrl = route('ims.document-control.show', $updated);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'redirect' => $redirectUrl,
            ]);
        }

        return redirect($redirectUrl)->with('success', $message);
    }

    /**
     * Stream inline for review or download the uploaded PDF when ?download=1.
     */
    public function download(Request $request, ImsDocumentRequest $documentRequest)
    {
        if (!$documentRequest->file_path || !Storage::disk('public')->exists($documentRequest->file_path)) {
            abort(404, 'File PDF tidak ditemukan.');
        }

        $fullPath = Storage::disk('public')->path($documentRequest->file_path);
        $filename = $documentRequest->original_file_name ?: ($documentRequest->req_number . '.pdf');
        $isDownload = $request->boolean('download');
        $disposition = $isDownload ? 'attachment' : 'inline';

        $this->accessLogService->record(
            'rfd_attachment',
            (int) $documentRequest->id,
            $isDownload ? 'download' : 'view',
            Auth::user(),
            $documentRequest->doc_number,
            $documentRequest->doc_title,
            $request->ip(),
            $request->hasHeader('Range')
        );

        return $this->watermarkService->buildFileResponse(
            $fullPath,
            $filename,
            $disposition,
            Auth::user(),
            $documentRequest
        );
    }

    /**
     * Serve the pre-rendered official RFD form PDF from storage (generating once if missing).
     */
    public function exportPdf(Request $request, ImsDocumentRequest $documentRequest)
    {
        $path = $this->service->getRfdPdfPath($documentRequest);

        if (!Storage::disk('public')->exists($path)) {
            $path = $this->service->generateAndStoreRfdPdf($documentRequest);
        }

        $fullPath = Storage::disk('public')->path($path);
        $filename = $documentRequest->req_number . '.pdf';
        $isDownload = $request->boolean('download');
        $disposition = $isDownload ? 'attachment' : 'inline';

        $this->accessLogService->record(
            'rfd_form',
            (int) $documentRequest->id,
            $isDownload ? 'download' : 'view',
            Auth::user(),
            $documentRequest->doc_number,
            $documentRequest->doc_title,
            $request->ip(),
            $request->hasHeader('Range')
        );

        return $this->watermarkService->buildFileResponse(
            $fullPath,
            $filename,
            $disposition,
            Auth::user(),
            $documentRequest
        );
    }

    /**
     * Return historical view & download access logs for Admin and DC Center.
     */
    public function accessLogs(ImsDocumentRequest $documentRequest)
    {
        abort_unless(
            $this->service->isDcCenterUser(Auth::user()),
            403,
            'Riwayat akses dokumen hanya dapat dilihat oleh Admin atau DC Center.'
        );

        $result = $this->accessLogService->getLogsForDocument(['rfd_attachment', 'rfd_form'], (int) $documentRequest->id);

        return response()->json([
            'success' => true,
            'title' => "{$documentRequest->req_number} — {$documentRequest->doc_title}",
            'summary' => $result['summary'],
            'logs' => $result['logs'],
        ]);
    }

    /**
     * JSON endpoint returning MLOD records for the picker modal.
     */
    public function mlodList(Request $request)
    {
        $query = ImsMasterDocument::orderBy('doc_number');

        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('doc_number', 'like', "%{$search}%")
                    ->orWhere('doc_title', 'like', "%{$search}%");
            });
        }

        return response()->json([
            'success' => true,
            'data' => $query->limit(100)->get(),
        ]);
    }

    /**
     * Mark a single IMS notification as read and redirect to its request.
     */
    public function markNotificationRead(ImsNotification $notification)
    {
        if ((int) $notification->target_user_id !== (int) Auth::id()) {
            abort(403, 'Anda tidak berhak mengakses notifikasi ini.');
        }

        if (!$notification->is_read) {
            $notification->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }

        if ($notification->document_request_id) {
            return redirect()->route('ims.document-control.show', $notification->document_request_id);
        }

        return back();
    }

    /**
     * Mark all unread IMS notifications belonging to the authenticated user as read.
     */
    public function markAllNotificationsRead()
    {
        ImsNotification::forUser(Auth::user())
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return back()->with('success', 'Semua notifikasi Anda ditandai sudah dibaca.');
    }

    /**
     * Delete a single IMS notification belonging to the authenticated user (strict id & target_user_id).
     */
    public function destroyNotification(Request $request, ImsNotification $notification)
    {
        if ((int) $notification->target_user_id !== (int) Auth::id()) {
            abort(403, 'Anda tidak berhak menghapus notifikasi ini.');
        }

        ImsNotification::where('id', $notification->id)
            ->where('target_user_id', Auth::id())
            ->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Notifikasi dihapus.',
            ]);
        }

        return back()->with('success', 'Notifikasi dihapus.');
    }

    /**
     * Delete all IMS notifications belonging to the authenticated user (strict target_user_id).
     */
    public function destroyAllNotifications(Request $request)
    {
        ImsNotification::forUser(Auth::user())->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Semua notifikasi Anda berhasil dihapus.',
            ]);
        }

        return back()->with('success', 'Semua notifikasi Anda berhasil dihapus.');
    }
}
