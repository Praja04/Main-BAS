<?php

namespace App\Services\IMS;

use App\Models\IMS\ImsDocumentAccessLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DocumentAccessLogService
{
    public function record(
        string $documentType,
        int $documentId,
        string $action,
        ?User $user,
        ?string $docNumber = null,
        ?string $docTitle = null,
        ?string $ipAddress = null,
        bool $isRangeRequest = false
    ): void {
        if (!Schema::hasTable('ims_document_access_logs')) {
            return;
        }

        if ($action === 'view' && $isRangeRequest) {
            return;
        }

        if ($action === 'view' && $user) {
            $recentExists = ImsDocumentAccessLog::query()
                ->where('document_type', $documentType)
                ->where('document_id', $documentId)
                ->where('action', 'view')
                ->where('user_id', $user->id)
                ->where('created_at', '>=', now()->subSeconds(10))
                ->exists();

            if ($recentExists) {
                return;
            }
        }

        ImsDocumentAccessLog::create([
            'document_type' => $documentType,
            'document_id' => $documentId,
            'doc_number' => $docNumber,
            'doc_title' => $docTitle,
            'action' => $action,
            'user_id' => $user?->id,
            'user_name' => $user ? ($user->nama_lengkap ?: $user->username) : 'Guest',
            'user_nik' => $user && $user->nik !== null ? (string) $user->nik : null,
            'user_dept' => $user?->departemen,
            'ip_address' => $ipAddress,
            'created_at' => now(),
        ]);
    }

    /**
     * @param  array<int, int>  $documentIds
     * @return array<int, array{views: int, downloads: int}>
     */
    public function getCountsMap(string $documentType, array $documentIds): array
    {
        if ($documentIds === [] || !Schema::hasTable('ims_document_access_logs')) {
            return [];
        }

        $rows = ImsDocumentAccessLog::query()
            ->select([
                'document_id',
                DB::raw("SUM(CASE WHEN action = 'view' THEN 1 ELSE 0 END) as view_count"),
                DB::raw("SUM(CASE WHEN action = 'download' THEN 1 ELSE 0 END) as download_count"),
            ])
            ->where('document_type', $documentType)
            ->whereIn('document_id', $documentIds)
            ->groupBy('document_id')
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row->document_id] = [
                'views' => (int) $row->view_count,
                'downloads' => (int) $row->download_count,
            ];
        }

        return $map;
    }

    /**
     * @param  array<int, string>  $documentTypes
     * @return array{views: int, downloads: int}
     */
    public function getCountsForTypes(array $documentTypes, int $documentId): array
    {
        if ($documentTypes === [] || !Schema::hasTable('ims_document_access_logs')) {
            return ['views' => 0, 'downloads' => 0];
        }

        $row = ImsDocumentAccessLog::query()
            ->select([
                DB::raw("SUM(CASE WHEN action = 'view' THEN 1 ELSE 0 END) as view_count"),
                DB::raw("SUM(CASE WHEN action = 'download' THEN 1 ELSE 0 END) as download_count"),
            ])
            ->whereIn('document_type', $documentTypes)
            ->where('document_id', $documentId)
            ->first();

        return [
            'views' => (int) ($row?->view_count ?? 0),
            'downloads' => (int) ($row?->download_count ?? 0),
        ];
    }

    /**
     * @param  array<int, string>  $documentTypes
     * @return array{summary: array{views: int, downloads: int}, logs: array<int, array<string, mixed>>}
     */
    public function getLogsForDocument(array $documentTypes, int $documentId, int $limit = 150): array
    {
        if ($documentTypes === [] || !Schema::hasTable('ims_document_access_logs')) {
            return [
                'summary' => ['views' => 0, 'downloads' => 0],
                'logs' => [],
            ];
        }

        $summary = $this->getCountsForTypes($documentTypes, $documentId);

        $logs = ImsDocumentAccessLog::query()
            ->whereIn('document_type', $documentTypes)
            ->where('document_id', $documentId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (ImsDocumentAccessLog $log) => [
                'id' => $log->id,
                'user_name' => $log->user_name,
                'user_nik' => $log->user_nik ?: '-',
                'user_dept' => $log->user_dept ?: '-',
                'action' => $log->action,
                'document_type' => $log->document_type,
                'ip_address' => $log->ip_address ?: '-',
                'accessed_at_formatted' => $log->created_at?->format('d M Y, H:i:s') ?? '-',
            ])
            ->values()
            ->all();

        return [
            'summary' => $summary,
            'logs' => $logs,
        ];
    }
}
