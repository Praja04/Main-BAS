<?php

namespace App\Services\IMS;

use App\Models\IMS\ImsDocumentHistory;
use App\Models\IMS\ImsDocumentRequest;
use App\Models\IMS\ImsMasterDocument;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

class DocumentHistoryService
{
    private const FIELD_LABELS = [
        'doc_number' => 'Doc. Number',
        'doc_title' => 'Doc. Title',
        'type_of_doc' => 'Type of Doc',
        'dept' => 'Dept',
        'div' => 'Div',
        'revision_number' => 'Versi',
        'issue_date' => 'Issue Date',
        'revision_date' => 'Revision Date',
        'status' => 'Status',
        'pic' => 'PIC',
        'original_file_name' => 'File PDF',
    ];

    /**
     * Extract a normalized scalar snapshot from an MLOD Internal record.
     *
     * @return array<string, mixed>
     */
    public function snapshot(ImsMasterDocument $doc): array
    {
        return [
            'doc_number' => $doc->doc_number,
            'doc_title' => $doc->doc_title,
            'type_of_doc' => $doc->type_of_doc,
            'dept' => $doc->dept,
            'div' => $doc->div,
            'revision_number' => (int) ($doc->revision_number ?? 0),
            'issue_date' => $doc->issue_date?->format('Y-m-d'),
            'revision_date' => $doc->revision_date?->format('Y-m-d'),
            'status' => in_array($doc->status, ['Aktif', 'Active'], true) ? 'Aktif' : 'Tidak Aktif',
            'pic' => $doc->pic,
            'original_file_name' => $doc->original_file_name ?: ($doc->file_path ? basename($doc->file_path) : null),
        ];
    }

    /**
     * Compute field-level changes between two snapshots.
     *
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>  $after
     * @return array<string, array{label: string, old: mixed, new: mixed}>
     */
    public function computeDiff(?array $before, array $after): array
    {
        if ($before === null) {
            return [];
        }

        $diff = [];
        foreach (self::FIELD_LABELS as $key => $label) {
            $oldVal = $before[$key] ?? null;
            $newVal = $after[$key] ?? null;

            $oldNorm = $oldVal === '' ? null : $oldVal;
            $newNorm = $newVal === '' ? null : $newVal;

            if ($oldNorm !== $newNorm) {
                $diff[$key] = [
                    'label' => $label,
                    'old' => $oldNorm ?? '-',
                    'new' => $newNorm ?? '-',
                ];
            }
        }

        return $diff;
    }

    /**
     * Record a history event triggered by a completed RFD request.
     *
     * @param  array<string, mixed>|null  $previousSnapshot
     */
    public function recordFromRfd(
        ImsMasterDocument $mlod,
        ImsDocumentRequest $docRequest,
        ?User $actor,
        ?array $previousSnapshot = null
    ): ImsDocumentHistory {
        $eventType = match ($docRequest->type_of_req) {
            'Revise' => 'Revised',
            'Obsolete' => 'Obsoleted',
            default => 'Issued',
        };

        $afterSnapshot = $this->snapshot($mlod);
        $changes = $this->computeDiff($previousSnapshot, $afterSnapshot);

        return ImsDocumentHistory::create([
            'master_document_id' => $mlod->id,
            'document_request_id' => $docRequest->id,
            'actor_id' => $actor?->id,
            'actor_name' => $actor ? ($actor->nama_lengkap ?: $actor->username) : 'System',
            'event_type' => $eventType,
            'source' => 'RFD',
            'doc_number' => $mlod->doc_number,
            'doc_title' => $mlod->doc_title,
            'revision_number' => (int) ($mlod->revision_number ?? 0),
            'status' => $afterSnapshot['status'],
            'issue_date' => $mlod->issue_date?->toDateString(),
            'revision_date' => $mlod->revision_date?->toDateString(),
            'detail_before' => $docRequest->detail_before,
            'detail_after' => $docRequest->detail_after,
            'changes' => $changes ?: null,
            'notes' => "Disetujui melalui {$docRequest->req_number} ({$docRequest->type_of_req}).",
            'file_path' => $docRequest->file_path ?: $mlod->file_path,
            'original_file_name' => $docRequest->original_file_name ?: $mlod->original_file_name,
            'event_at' => $docRequest->completed_at ?? now(),
        ]);
    }

    /**
     * Record a history event from manual MLOD create/update/import/bulk-upload.
     *
     * @param  array<string, mixed>|null  $previousSnapshot
     */
    public function recordManualChange(
        ImsMasterDocument $mlod,
        string $eventType,
        string $source,
        ?User $actor,
        ?array $previousSnapshot = null,
        ?string $notes = null
    ): ImsDocumentHistory {
        $afterSnapshot = $this->snapshot($mlod);
        $changes = $this->computeDiff($previousSnapshot, $afterSnapshot);

        return ImsDocumentHistory::create([
            'master_document_id' => $mlod->id,
            'document_request_id' => null,
            'actor_id' => $actor?->id,
            'actor_name' => $actor ? ($actor->nama_lengkap ?: $actor->username) : 'System',
            'event_type' => $eventType,
            'source' => $source,
            'doc_number' => $mlod->doc_number,
            'doc_title' => $mlod->doc_title,
            'revision_number' => (int) ($mlod->revision_number ?? 0),
            'status' => $afterSnapshot['status'],
            'issue_date' => $mlod->issue_date?->toDateString(),
            'revision_date' => $mlod->revision_date?->toDateString(),
            'detail_before' => null,
            'detail_after' => null,
            'changes' => $changes ?: null,
            'notes' => $notes,
            'file_path' => $mlod->file_path,
            'original_file_name' => $mlod->original_file_name,
            'event_at' => now(),
        ]);
    }

    /**
     * Build a complete chronological (newest-first) timeline for an MLOD Internal document,
     * including legacy completed RFD requests if no persisted history record existed yet.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getTimelineForDocument(ImsMasterDocument $doc): array
    {
        $persisted = $doc->histories()
            ->with(['documentRequest', 'actor'])
            ->get();

        $recordedRequestIds = $persisted->pluck('document_request_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->all();

        $entries = $persisted->map(function (ImsDocumentHistory $item) {
            $hasFile = (bool) ($item->file_path && Storage::disk('public')->exists($item->file_path));
            $req = $item->documentRequest;

            return [
                'id' => $item->id,
                'is_persisted' => true,
                'sort_ts' => $item->event_at?->getTimestamp() ?? $item->created_at?->getTimestamp() ?? 0,
                'sort_id' => $item->id,
                'event_type' => $item->event_type,
                'source' => $item->source,
                'revision_number' => (int) $item->revision_number,
                'status' => $item->status,
                'doc_number' => $item->doc_number,
                'doc_title' => $item->doc_title,
                'issue_date_formatted' => $item->issue_date?->format('d M Y') ?? '-',
                'revision_date_formatted' => $item->revision_date?->format('d M Y') ?? '-',
                'event_at_formatted' => ($item->event_at ?? $item->created_at)?->format('d M Y, H:i') ?? '-',
                'actor_name' => $item->actor_name ?: ($item->actor?->nama_lengkap ?: $item->actor?->username ?: 'System'),
                'detail_before' => $item->detail_before,
                'detail_after' => $item->detail_after,
                'changes' => array_values($item->changes ?? []),
                'notes' => $item->notes,
                'req_number' => $req?->req_number,
                'rfd_url' => $req ? route('ims.document-control.show', $req) : null,
                'has_file' => $hasFile,
                'original_file_name' => $item->original_file_name ?: ($item->file_path ? basename($item->file_path) : null),
                'view_url' => $hasFile ? route('ims.document-control.mlod.internal.history.view', $item) : null,
                'download_url' => $hasFile ? route('ims.document-control.mlod.internal.history.download', $item) : null,
            ];
        })->values();

        // Synthesize fallback entries for any legacy completed RFD not yet captured in ims_document_histories
        $legacyRfds = ImsDocumentRequest::query()
            ->where('status', 'Completed')
            ->where(function ($q) use ($doc) {
                $q->where('master_document_id', $doc->id)
                    ->orWhere('doc_number', $doc->doc_number);
            })
            ->when($recordedRequestIds !== [], fn ($q) => $q->whereNotIn('id', $recordedRequestIds))
            ->with(['approvalSteps.approver'])
            ->orderByDesc('completed_at')
            ->get();

        foreach ($legacyRfds as $req) {
            $eventType = match ($req->type_of_req) {
                'Revise' => 'Revised',
                'Obsolete' => 'Obsoleted',
                default => 'Issued',
            };
            $lastStep = $req->approvalSteps->sortByDesc('step_order')->first();
            $actor = $lastStep?->approver;
            $hasFile = (bool) ($req->file_path && Storage::disk('public')->exists($req->file_path));
            $eventDt = $req->completed_at ?? $req->updated_at ?? $req->created_at;

            $entries->push([
                'id' => 'rfd-' . $req->id,
                'is_persisted' => false,
                'sort_ts' => $eventDt?->getTimestamp() ?? 0,
                'sort_id' => 0,
                'event_type' => $eventType,
                'source' => 'RFD',
                'revision_number' => (int) ($req->revision_number ?? 0),
                'status' => $req->type_of_req === 'Obsolete' ? 'Tidak Aktif' : 'Aktif',
                'doc_number' => $req->doc_number,
                'doc_title' => $req->doc_title,
                'issue_date_formatted' => ($req->issue_date ?? $doc->issue_date)?->format('d M Y') ?? '-',
                'revision_date_formatted' => $req->type_of_req === 'New Doc.' ? '-' : ($req->request_date?->format('d M Y') ?? '-'),
                'event_at_formatted' => $eventDt?->format('d M Y, H:i') ?? '-',
                'actor_name' => $actor ? ($actor->nama_lengkap ?: $actor->username) : ($req->requester_name ?: 'System'),
                'detail_before' => $req->detail_before,
                'detail_after' => $req->detail_after,
                'changes' => [],
                'notes' => "Disetujui melalui {$req->req_number} ({$req->type_of_req}).",
                'req_number' => $req->req_number,
                'rfd_url' => route('ims.document-control.show', $req),
                'has_file' => $hasFile,
                'original_file_name' => $req->original_file_name ?: ($req->file_path ? basename($req->file_path) : null),
                'view_url' => $hasFile ? route('ims.document-control.download', $req) : null,
                'download_url' => $hasFile ? route('ims.document-control.download', [$req, 'download' => 1]) : null,
            ]);
        }

        // If a seeded/legacy MLOD row has neither history rows nor completed RFDs, synthesize a baseline entry
        if ($entries->isEmpty()) {
            $hasFile = (bool) ($doc->file_path && Storage::disk('public')->exists($doc->file_path));
            $isAktif = in_array($doc->status, ['Aktif', 'Active'], true);
            $eventDt = $doc->updated_at ?? $doc->created_at;

            $entries->push([
                'id' => 'baseline-' . $doc->id,
                'is_persisted' => false,
                'sort_ts' => $eventDt?->getTimestamp() ?? 0,
                'sort_id' => 0,
                'event_type' => 'Existing Record',
                'source' => 'MLOD',
                'revision_number' => (int) ($doc->revision_number ?? 0),
                'status' => $isAktif ? 'Aktif' : 'Tidak Aktif',
                'doc_number' => $doc->doc_number,
                'doc_title' => $doc->doc_title,
                'issue_date_formatted' => $doc->issue_date?->format('d M Y') ?? '-',
                'revision_date_formatted' => $doc->revision_date?->format('d M Y') ?? '-',
                'event_at_formatted' => $eventDt?->format('d M Y, H:i') ?? '-',
                'actor_name' => $doc->pic ?: 'System',
                'detail_before' => null,
                'detail_after' => null,
                'changes' => [],
                'notes' => 'Data dokumen awal di MLOD Internal.',
                'req_number' => null,
                'rfd_url' => null,
                'has_file' => $hasFile,
                'original_file_name' => $doc->original_file_name ?: ($doc->file_path ? basename($doc->file_path) : null),
                'view_url' => $hasFile ? route('ims.document-control.mlod.internal.view', $doc) : null,
                'download_url' => $hasFile ? route('ims.document-control.mlod.internal.download', $doc) : null,
            ]);
        }

        return $entries
            ->sortByDesc(fn ($e) => sprintf('%012d-%010d', $e['sort_ts'], $e['sort_id']))
            ->map(function ($e) {
                unset($e['sort_ts'], $e['sort_id']);
                return $e;
            })
            ->values()
            ->all();
    }
}
