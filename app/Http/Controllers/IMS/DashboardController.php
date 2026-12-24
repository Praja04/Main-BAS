<?php

namespace App\Http\Controllers\IMS;

use App\Http\Controllers\Controller;
use App\Models\IMS\ImsDocumentRequest;
use App\Models\IMS\ImsMasterDocument;
use App\Services\IMS\DocumentControlService;

class DashboardController extends Controller
{
    public function __construct(protected DocumentControlService $documentControlService)
    {
    }

    /**
     * Display the IMS Admin Panel dashboard.
     */
    public function index()
    {
        $totalMasterDocs = ImsMasterDocument::whereIn('status', ['Aktif', 'Active'])->count();
        $mlodWithFileCount = ImsMasterDocument::whereIn('status', ['Aktif', 'Active'])
            ->whereNotNull('file_path')
            ->where('file_path', '!=', '')
            ->count();
        $mlodWithoutFileCount = max(0, $totalMasterDocs - $mlodWithFileCount);
        $pendingCount = ImsDocumentRequest::whereIn('status', ['Pending', 'In Progress'])->count();
        $completedCount = ImsDocumentRequest::where('status', 'Completed')->count();
        $revisionOrRejectedCount = ImsDocumentRequest::whereIn('status', ['Revision', 'Rejected'])->count();

        $recentRequests = ImsDocumentRequest::with('approvalSteps')
            ->latest()
            ->take(5)
            ->get();

        return view('ims.dashboard', compact(
            'totalMasterDocs',
            'mlodWithFileCount',
            'mlodWithoutFileCount',
            'pendingCount',
            'completedCount',
            'revisionOrRejectedCount',
            'recentRequests'
        ));
    }
}
