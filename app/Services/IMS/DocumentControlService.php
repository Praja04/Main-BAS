<?php

namespace App\Services\IMS;

use App\Jobs\GenerateRfdPdfJob;
use App\Jobs\SendImsApprovalEmailJob;
use App\Models\IMS\ImsApprovalFlowOverride;
use App\Models\IMS\ImsDocumentApprovalStep;
use App\Models\IMS\ImsDocumentRequest;
use App\Models\IMS\ImsMasterDocument;
use App\Models\IMS\ImsNotification;
use App\Models\User;
use App\Services\ApprovalWorkflowService;
use App\Services\OrganizationMasterService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class DocumentControlService
{
    public function __construct(
        protected ApprovalWorkflowService $workflowService,
        protected DocumentHistoryService $historyService,
        protected OrganizationMasterService $orgService
    ) {
    }

    /**
     * Storage path on public disk for the pre-rendered RFD PDF.
     */
    public function getRfdPdfPath(ImsDocumentRequest $docRequest): string
    {
        $safeReqNumber = preg_replace('/[^A-Za-z0-9._-]/', '-', (string) $docRequest->req_number);

        return 'ims/rfd/' . $safeReqNumber . '.pdf';
    }

    /**
     * Render and store (replacing any existing file) the RFD PDF in public storage.
     */
    public function generateAndStoreRfdPdf(ImsDocumentRequest $docRequest): string
    {
        $documentRequest = $docRequest->fresh(['user', 'masterDocument', 'approvalSteps.approver']) ?? $docRequest;
        $departments = $this->orgService->getDepartmentNames();

        $pdfBytes = Pdf::loadView('ims.pdf.rfd', compact('documentRequest', 'departments'))
            ->setPaper('a4', 'portrait')
            ->output();

        $path = $this->getRfdPdfPath($documentRequest);
        $disk = Storage::disk('public');

        if ($disk->exists($path)) {
            $disk->delete($path);
        }

        $disk->put($path, $pdfBytes);

        return $path;
    }

    /**
     * Delete the stored RFD PDF from public storage if it exists.
     */
    public function deleteRfdPdf(ImsDocumentRequest $docRequest): void
    {
        $path = $this->getRfdPdfPath($docRequest);
        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Invalidate old stored RFD PDF and dispatch background regeneration when using an async queue.
     */
    public function refreshRfdPdf(ImsDocumentRequest $docRequest): void
    {
        $this->deleteRfdPdf($docRequest);

        if (config('queue.default') !== 'sync') {
            GenerateRfdPdfJob::dispatch($docRequest->id);
        }
    }

    /**
     * Normalize approval flow roles in canonical hierarchy order and always enforce DC Center as final step.
     *
     * @param  array<int, mixed>  $roles
     * @return array<int, string>
     */
    public function normalizeFlowRoles(array $roles): array
    {
        $hierarchyOrder = array_values(array_filter(
            config('ims.approval_roles', ['SPV', 'DH', 'MR', 'FM', 'DC Center']),
            fn ($r) => $r !== 'DC Center'
        ));

        $selected = collect($roles)
            ->map(fn ($r) => trim((string) $r))
            ->filter(fn ($r) => $r !== '' && $r !== 'DC Center')
            ->unique()
            ->values()
            ->all();

        $ordered = [];
        foreach ($hierarchyOrder as $role) {
            if (in_array($role, $selected, true)) {
                $ordered[] = $role;
            }
        }

        $ordered[] = 'DC Center';

        return $ordered;
    }

    /**
     * Fetch all active approval flow overrides for resolution and UI preview.
     *
     * @return array<int, array{id: int, dept: string, div: string, type_of_doc: string, flow_roles: array<int, string>, notes: string}>
     */
    public function getActiveFlowOverrides(): array
    {
        if (!Schema::hasTable('ims_approval_flow_overrides')) {
            return [];
        }

        return ImsApprovalFlowOverride::active()
            ->orderBy('dept')
            ->orderBy('div')
            ->orderBy('type_of_doc')
            ->get()
            ->map(fn (ImsApprovalFlowOverride $o) => [
                'id' => $o->id,
                'dept' => (string) $o->dept,
                'div' => (string) $o->div,
                'type_of_doc' => (string) $o->type_of_doc,
                'flow_roles' => $this->normalizeFlowRoles($o->flow_roles ?? []),
                'notes' => (string) ($o->notes ?? ''),
            ])
            ->values()
            ->all();
    }

    /**
     * Get the ordered approval flow roles for a given document type, dept, and div.
     * Checks dynamic overrides first (most specific match wins), then falls back to config matrix.
     *
     * @return array<int, string>
     */
    public function getApprovalFlow(string $typeOfDoc, ?string $dept = null, ?string $div = null): array
    {
        $deptNorm = strtolower(trim((string) $dept));
        $divNorm = strtolower(trim((string) $div));
        $docNorm = strtolower(trim($typeOfDoc));

        $bestMatch = null;
        $bestScore = -1;

        foreach ($this->getActiveFlowOverrides() as $override) {
            $oDept = strtolower(trim($override['dept']));
            $oDiv = strtolower(trim($override['div']));
            $oDoc = strtolower(trim($override['type_of_doc']));

            $deptMatches = ($oDept === 'all') || ($deptNorm !== '' && $oDept === $deptNorm);
            $divMatches = ($oDiv === 'all') || ($divNorm !== '' && $oDiv === $divNorm);
            $docMatches = ($oDoc === 'all') || ($docNorm !== '' && $oDoc === $docNorm);

            if (!$deptMatches || !$divMatches || !$docMatches) {
                continue;
            }

            $score = ($oDept !== 'all' ? 4 : 0)
                + ($oDiv !== 'all' ? 2 : 0)
                + ($oDoc !== 'all' ? 1 : 0);

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestMatch = $override;
            }
        }

        if ($bestMatch !== null) {
            return $this->normalizeFlowRoles($bestMatch['flow_roles']);
        }

        return $this->normalizeFlowRoles(config("ims.approval_matrix.{$typeOfDoc}", ['DH', 'DC Center']));
    }

    /**
     * Get maximum allowed combined revision requests across all approval steps.
     */
    public function getMaxRevisions(): int
    {
        return max(1, (int) config('ims.max_revisions', 2));
    }

    /**
     * Generate a unique monthly RFD number (e.g. RFD-202612-001).
     */
    public function generateReqNumber(): string
    {
        $monthYear = now()->format('Ym');
        $prefix = "RFD-{$monthYear}-";

        $last = ImsDocumentRequest::where('req_number', 'like', "{$prefix}%")
            ->orderByDesc('req_number')
            ->lockForUpdate()
            ->first();

        $sequence = $last ? ((int) substr($last->req_number, -3)) + 1 : 1;

        return $prefix . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Create a new RFD submission, initialize its approval steps, and notify DC Center.
     */
    public function createRequest(User $user, array $validated, UploadedFile $file): ImsDocumentRequest
    {
        $created = DB::transaction(function () use ($user, $validated, $file) {
            $flow = $this->getApprovalFlow(
                $validated['type_of_doc'],
                $validated['dept'] ?? null,
                $validated['div'] ?? null
            );
            $reqNumber = $this->generateReqNumber();

            $originalName = $file->getClientOriginalName();
            $storedName = $reqNumber . '_' . time() . '.pdf';
            $filePath = $file->storeAs('ims/documents', $storedName, 'public');

            $masterDocumentId = $validated['master_document_id'] ?? null;
            if (!$masterDocumentId && !empty($validated['doc_number'])) {
                $masterDocumentId = ImsMasterDocument::where('doc_number', $validated['doc_number'])->value('id');
            }

            $docRequest = ImsDocumentRequest::create([
                'req_number' => $reqNumber,
                'request_date' => now()->toDateString(),
                'user_id' => $user->id,
                'requester_name' => $validated['requester_name'],
                'dept' => $validated['dept'],
                'div' => $validated['div'],
                'type_of_req' => $validated['type_of_req'],
                'revision_number' => $validated['type_of_req'] === 'Revise'
                    ? (int) $validated['revision_number']
                    : null,
                'type_of_doc' => $validated['type_of_doc'],
                'master_document_id' => $masterDocumentId,
                'doc_number' => $validated['doc_number'],
                'doc_title' => $validated['doc_title'],
                'detail_before' => $validated['detail_before'],
                'detail_after' => $validated['detail_after'],
                'file_path' => $filePath,
                'original_file_name' => $originalName,
                'current_step_order' => 1,
                'current_step_role' => $flow[0],
                'status' => 'Pending',
                'revision_count' => 0,
            ]);

            foreach ($flow as $index => $role) {
                ImsDocumentApprovalStep::create([
                    'document_request_id' => $docRequest->id,
                    'step_order' => $index + 1,
                    'approver_role' => $role,
                    'status' => 'Pending',
                ]);
            }

            $requesterName = $docRequest->requester_name;
            $firstRole = $flow[0];

            $notifiedIds = $this->notifyRoleApprovers(
                $docRequest,
                $firstRole,
                "Menunggu Approval {$firstRole}: {$reqNumber}",
                "{$requesterName} ({$docRequest->dept} / {$docRequest->div}) mengajukan {$docRequest->type_of_req} [{$docRequest->type_of_doc}] {$docRequest->doc_number}. Silakan review & lakukan approval."
            );

            if ($firstRole !== 'DC Center') {
                $this->notifyDcCenter(
                    $docRequest,
                    "Pengajuan Baru {$reqNumber}",
                    "{$requesterName} ({$docRequest->dept} / {$docRequest->div}) mengajukan {$docRequest->type_of_req} [{$docRequest->type_of_doc}] {$docRequest->doc_number}. Menunggu approval {$firstRole}.",
                    array_merge($notifiedIds, [$user->id])
                );
            }

            return $docRequest->load('approvalSteps');
        });

        $this->refreshRfdPdf($created);

        return $created;
    }

    /**
     * Check whether the user is allowed to act on the current approval step.
     */
    public function canUserApprove(?User $user, ImsDocumentRequest $docRequest): bool
    {
        if (!$user) {
            return false;
        }

        if (!in_array($docRequest->status, ['Pending', 'In Progress'], true) || !$docRequest->current_step_role) {
            return false;
        }

        return $this->workflowService->canUserApprove(
            $user,
            $docRequest->current_step_role,
            (string) $docRequest->dept,
            (string) $docRequest->div,
            'document_control'
        );
    }

    /**
     * Describe the scope/target criteria for a given approval step role.
     */
    public function getStepScopeLabel(string $role, string $dept, string $div): string
    {
        return $this->workflowService->getScopeLabel($role, $dept, $div);
    }

    /**
     * Fetch users eligible to approve the given step (Master Plotting first, then profile fallback).
     *
     * @return Collection<int, User>
     */
    public function getEligibleApproversForStep(string $role, string $dept, string $div): Collection
    {
        return $this->workflowService->resolveApprovers($role, $dept, $div, 'document_control')['users'];
    }

    /**
     * Get full step resolution metadata (scope label, users, and resolution source).
     *
     * @return array{scope: string, users: Collection<int, User>, source: string}
     */
    public function getStepResolution(string $role, string $dept, string $div): array
    {
        $resolved = $this->workflowService->resolveApprovers($role, $dept, $div, 'document_control');

        return [
            'scope' => $this->workflowService->getScopeLabel($role, $dept, $div),
            'users' => $resolved['users'],
            'source' => $resolved['source'],
        ];
    }

    /**
     * Check whether the user belongs to DC Center / IMS / admin to see DC Center notifications.
     */
    public function isDcCenterUser(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return $user->role === 'admin'
            || strtolower(trim((string) $user->jabatan)) === 'dc_center'
            || strcasecmp(trim((string) $user->departemen), 'IMS') === 0
            || $this->workflowService->isUserPlottedForRole($user, 'DC Center', 'document_control');
    }

    /**
     * Process an approval, revision request, or rejection for the active step.
     */
    public function processApproval(
        User $approver,
        ImsDocumentRequest $docRequest,
        string $action,
        ?string $remarks = null,
        ?string $issueDate = null
    ): ImsDocumentRequest {
        $updated = DB::transaction(function () use ($approver, $docRequest, $action, $remarks, $issueDate) {
            $currentStep = $docRequest->approvalSteps()
                ->where('step_order', $docRequest->current_step_order)
                ->firstOrFail();

            $stepRole = $currentStep->approver_role;
            $approverName = $approver->nama_lengkap ?: $approver->username;

            $currentStep->update([
                'approver_id' => $approver->id,
                'status' => $action,
                'remarks' => $remarks,
                'acted_at' => now(),
            ]);

            $this->markActorNotificationsRead($docRequest, $approver);

            if ($action === 'Approved') {
                $nextStep = $docRequest->approvalSteps()
                    ->where('step_order', $docRequest->current_step_order + 1)
                    ->first();

                if ($nextStep) {
                    $docRequest->update([
                        'current_step_order' => $nextStep->step_order,
                        'current_step_role' => $nextStep->approver_role,
                        'status' => 'In Progress',
                    ]);

                    $notifiedNextIds = $this->notifyRoleApprovers(
                        $docRequest,
                        $nextStep->approver_role,
                        "Menunggu Approval {$nextStep->approver_role}: {$docRequest->req_number}",
                        "Step {$stepRole} telah disetujui oleh {$approverName}. Dokumen {$docRequest->doc_number} ({$docRequest->dept} / {$docRequest->div}) menunggu approval Anda."
                    );

                    if ($nextStep->approver_role !== 'DC Center') {
                        $this->notifyDcCenter(
                            $docRequest,
                            "{$docRequest->req_number}: Approved oleh {$stepRole}",
                            "Step {$stepRole} disetujui oleh {$approverName}. Lanjut menunggu approval {$nextStep->approver_role}.",
                            array_merge($notifiedNextIds, [$approver->id])
                        );
                    }
                } else {
                    $reqDate = $docRequest->request_date?->toDateString() ?? now()->toDateString();

                    $docRequest->update([
                        'current_step_role' => null,
                        'status' => 'Completed',
                        'issue_date' => $reqDate,
                        'completed_at' => now(),
                    ]);

                    $this->syncMasterDocument($docRequest, $reqDate, $approver);

                    $this->notifyUser(
                        $docRequest,
                        $docRequest->user_id,
                        'Requester',
                        "{$docRequest->req_number}: Pengajuan Selesai (Completed)",
                        "Seluruh step approval telah disetujui oleh {$stepRole}. Dokumen {$docRequest->doc_number} kini aktif di MLOD."
                    );

                    $this->notifyDcCenter(
                        $docRequest,
                        "{$docRequest->req_number}: Selesai (Completed)",
                        "Seluruh step approval selesai oleh {$stepRole}. Dokumen {$docRequest->doc_number} telah disinkronkan ke MLOD.",
                        array_filter([$approver->id, $docRequest->user_id])
                    );
                }
            } elseif ($action === 'Revision') {
                $maxRevisions = $this->getMaxRevisions();
                $nextRevisionCount = $docRequest->revision_count + 1;

                if ($nextRevisionCount > $maxRevisions) {
                    $autoRejectNote = "[Auto-Rejected: batas maksimal revisi ({$maxRevisions}x) tercapai] " . ($remarks ?: '-');

                    $currentStep->update([
                        'status' => 'Rejected',
                        'remarks' => $autoRejectNote,
                    ]);

                    $docRequest->update([
                        'status' => 'Rejected',
                        'current_step_role' => null,
                        'revision_count' => $nextRevisionCount,
                    ]);

                    $this->notifyUser(
                        $docRequest,
                        $docRequest->user_id,
                        'Requester',
                        "{$docRequest->req_number}: Auto-Rejected (Batas Revisi Tercapai)",
                        "Pengajuan {$docRequest->doc_number} otomatis ditolak (Rejected) oleh sistem karena telah melewati batas maksimal {$maxRevisions}x revisi saat diperiksa {$stepRole} ({$approverName}). Catatan: " . ($remarks ?: '-')
                    );

                    $this->notifyDcCenter(
                        $docRequest,
                        "{$docRequest->req_number}: Auto-Rejected oleh Sistem",
                        "Pengajuan {$docRequest->doc_number} otomatis ditolak karena melebihi batas maksimal {$maxRevisions}x revisi saat pemeriksaan {$stepRole}. Catatan: " . ($remarks ?: '-'),
                        array_filter([$approver->id, $docRequest->user_id])
                    );
                } else {
                    $docRequest->update([
                        'status' => 'Revision',
                        'revision_count' => $nextRevisionCount,
                    ]);

                    $this->notifyUser(
                        $docRequest,
                        $docRequest->user_id,
                        'Requester',
                        "{$docRequest->req_number}: Diminta Revisi ({$nextRevisionCount}/{$maxRevisions}) oleh {$stepRole}",
                        "{$stepRole} ({$approverName}) meminta revisi ke-{$nextRevisionCount} dari {$maxRevisions} pada {$docRequest->doc_number}. Catatan: " . ($remarks ?: '-')
                    );

                    $this->notifyDcCenter(
                        $docRequest,
                        "{$docRequest->req_number}: Diminta Revisi ({$nextRevisionCount}/{$maxRevisions}) oleh {$stepRole}",
                        "{$stepRole} meminta revisi ke-{$nextRevisionCount}/{$maxRevisions} pada {$docRequest->doc_number}. Catatan: " . ($remarks ?: '-'),
                        array_filter([$approver->id, $docRequest->user_id])
                    );
                }
            } else {
                $docRequest->update([
                    'status' => 'Rejected',
                    'current_step_role' => null,
                ]);

                $this->notifyUser(
                    $docRequest,
                    $docRequest->user_id,
                    'Requester',
                    "{$docRequest->req_number}: Pengajuan Ditolak oleh {$stepRole}",
                    "{$stepRole} ({$approverName}) menolak pengajuan {$docRequest->doc_number}. Alasan: " . ($remarks ?: '-')
                );

                $this->notifyDcCenter(
                    $docRequest,
                    "{$docRequest->req_number}: Ditolak oleh {$stepRole}",
                    "{$stepRole} menolak pengajuan {$docRequest->doc_number}. Alasan: " . ($remarks ?: '-'),
                    array_filter([$approver->id, $docRequest->user_id])
                );
            }

            return $docRequest->fresh(['approvalSteps.approver', 'masterDocument']);
        });

        $this->refreshRfdPdf($updated);

        return $updated;
    }

    /**
     * Resubmit a document request that was returned for revision.
     */
    public function resubmitRevision(
        User $user,
        ImsDocumentRequest $docRequest,
        array $validated,
        ?UploadedFile $file = null
    ): ImsDocumentRequest {
        $updated = DB::transaction(function () use ($user, $docRequest, $validated, $file) {
            if ($file) {
                if ($docRequest->file_path && Storage::disk('public')->exists($docRequest->file_path)) {
                    Storage::disk('public')->delete($docRequest->file_path);
                }

                $storedName = $docRequest->req_number . '_rev_' . time() . '.pdf';
                $docRequest->file_path = $file->storeAs('ims/documents', $storedName, 'public');
                $docRequest->original_file_name = $file->getClientOriginalName();
            }

            $docRequest->doc_number = $validated['doc_number'];
            $docRequest->doc_title = $validated['doc_title'];
            $docRequest->detail_before = $validated['detail_before'];
            $docRequest->detail_after = $validated['detail_after'];
            if ($docRequest->type_of_req === 'Revise' && isset($validated['revision_number'])) {
                $docRequest->revision_number = (int) $validated['revision_number'];
            }
            $docRequest->status = $docRequest->current_step_order === 1 ? 'Pending' : 'In Progress';
            $docRequest->save();

            $docRequest->approvalSteps()
                ->where('step_order', $docRequest->current_step_order)
                ->update([
                    'approver_id' => null,
                    'status' => 'Pending',
                    'remarks' => null,
                    'acted_at' => null,
                ]);

            $this->markActorNotificationsRead($docRequest, $user);

            $requesterName = $user->nama_lengkap ?: $user->username;
            $currentRole = (string) $docRequest->current_step_role;

            $notifiedIds = $this->notifyRoleApprovers(
                $docRequest,
                $currentRole,
                "Revisi Disubmit Ulang ({$currentRole}): {$docRequest->req_number}",
                "{$requesterName} telah mengirim ulang revisi dokumen {$docRequest->doc_number}. Silakan periksa kembali."
            );

            if ($currentRole !== 'DC Center') {
                $this->notifyDcCenter(
                    $docRequest,
                    "{$docRequest->req_number}: Revisi Disubmit Ulang",
                    "{$requesterName} telah mengirim ulang revisi dokumen {$docRequest->doc_number} untuk diperiksa kembali oleh {$currentRole}.",
                    array_merge($notifiedIds, [$user->id])
                );
            }

            return $docRequest->fresh(['approvalSteps.approver']);
        });

        $this->refreshRfdPdf($updated);

        return $updated;
    }

    protected function syncMasterDocument(ImsDocumentRequest $docRequest, ?string $dcIssueDate = null, ?User $actor = null): void
    {
        $isObsolete = $docRequest->type_of_req === 'Obsolete';
        $isRevise = $docRequest->type_of_req === 'Revise';
        $revNumber = $isRevise
            ? (int) ($docRequest->revision_number ?? 1)
            : 0;

        $mlod = null;
        if ($docRequest->master_document_id) {
            $mlod = ImsMasterDocument::find($docRequest->master_document_id);
        }

        if (!$mlod) {
            $mlod = ImsMasterDocument::where('doc_number', $docRequest->doc_number)->first();
        }

        $previousSnapshot = $mlod ? $this->historyService->snapshot($mlod) : null;

        $reqDate = $docRequest->request_date?->toDateString() ?? now()->toDateString();

        $issueDate = $isRevise || $isObsolete
            ? ($mlod?->issue_date?->toDateString() ?? $reqDate)
            : ($dcIssueDate ?: $reqDate);

        $revisionDate = ($isRevise || $isObsolete)
            ? $reqDate
            : null;

        $payload = [
            'doc_number' => $docRequest->doc_number,
            'doc_title' => $docRequest->doc_title,
            'type_of_doc' => $docRequest->type_of_doc,
            'dept' => $docRequest->dept,
            'div' => $docRequest->div,
            'revision_number' => $isObsolete && $mlod ? $mlod->revision_number : $revNumber,
            'file_path' => $docRequest->file_path,
            'original_file_name' => $docRequest->original_file_name,
            'effective_date' => $revisionDate ?? $issueDate,
            'issue_date' => $issueDate,
            'revision_date' => $revisionDate,
            'status' => $isObsolete ? 'Tidak Aktif' : 'Aktif',
            'pic' => $docRequest->requester_name,
        ];

        if ($mlod) {
            $mlod->update($payload);
        } else {
            $mlod = ImsMasterDocument::create($payload);
        }

        if ($docRequest->master_document_id !== $mlod->id) {
            $docRequest->update(['master_document_id' => $mlod->id]);
        }

        $this->historyService->recordFromRfd(
            $mlod->fresh(),
            $docRequest,
            $actor,
            $previousSnapshot
        );
    }

    /**
     * @param  array<int, int|string>  $excludeUserIds
     * @return array<int, int>
     */
    protected function notifyRoleApprovers(
        ImsDocumentRequest $docRequest,
        string $role,
        string $title,
        string $message,
        array $excludeUserIds = []
    ): array {
        $excluded = array_map('intval', $excludeUserIds);
        $approvers = $this->getEligibleApproversForStep(
            $role,
            (string) $docRequest->dept,
            (string) $docRequest->div
        );

        $sentIds = [];
        foreach ($approvers as $approver) {
            if (in_array((int) $approver->id, $excluded, true)) {
                continue;
            }
            $this->notifyUser($docRequest, $approver->id, $role, $title, $message);
            $sentIds[] = (int) $approver->id;
        }

        return $sentIds;
    }

    protected function notifyUser(
        ImsDocumentRequest $docRequest,
        ?int $userId,
        string $role,
        string $title,
        string $message
    ): void {
        if (!$userId) {
            return;
        }

        ImsNotification::create([
            'target_role' => $role,
            'target_user_id' => $userId,
            'document_request_id' => $docRequest->id,
            'title' => $title,
            'message' => $message,
            'is_read' => false,
        ]);

        $email = trim((string) User::whereKey($userId)->value('email'));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
            SendImsApprovalEmailJob::dispatch(
                (int) $userId,
                (int) $docRequest->id,
                $role,
                $title,
                $message
            )->afterCommit();
        }
    }

    protected function markActorNotificationsRead(ImsDocumentRequest $docRequest, User $actor): void
    {
        ImsNotification::where('document_request_id', $docRequest->id)
            ->where('target_user_id', $actor->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
    }

    /**
     * Send personal notifications to DC Center users (never creates null target_user_id rows).
     *
     * @param  array<int, int|string>  $excludeUserIds
     * @return array<int, int>
     */
    protected function notifyDcCenter(
        ImsDocumentRequest $docRequest,
        string $title,
        string $message,
        array $excludeUserIds = []
    ): array {
        return $this->notifyRoleApprovers($docRequest, 'DC Center', $title, $message, $excludeUserIds);
    }
}
