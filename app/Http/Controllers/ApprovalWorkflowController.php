<?php

namespace App\Http\Controllers;

use App\Models\ApprovalWorkflow;
use App\Models\IMS\ImsApprovalFlowOverride;
use App\Models\User;
use App\Services\ApprovalWorkflowService;
use App\Services\IMS\DocumentControlService;
use App\Services\OrganizationMasterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ApprovalWorkflowController extends Controller
{
    public function __construct(
        protected ApprovalWorkflowService $workflowService,
        protected OrganizationMasterService $orgService,
        protected DocumentControlService $docControlService
    ) {
    }

    public function index()
    {
        return view('system.approval_workflows.index', [
            'modules' => config('ims.approval_modules', []),
            'roles' => config('ims.approval_roles', []),
            'documentTypes' => config('ims.document_types', []),
            'defaultMatrix' => config('ims.approval_matrix', []),
            'departments' => $this->orgService->getDepartmentNames(),
            'divisions' => $this->orgService->getDivisionNames(),
            'divisionItems' => $this->orgService->getActiveDivisions(),
            'jabatanOptions' => config('ims.jabatan_options', []),
            'users' => User::select('id', 'nama_lengkap', 'username', 'nik', 'departemen', 'bagian', 'jabatan', 'role')
                ->orderBy('nama_lengkap')
                ->orderBy('username')
                ->get(),
        ]);
    }

    public function data()
    {
        $modules = config('ims.approval_modules', []);
        $jabatanLabels = config('ims.jabatan_options', []);

        $workflows = ApprovalWorkflow::with([
            'user' => fn ($q) => $q->select('id', 'nama_lengkap', 'username', 'nik', 'departemen', 'bagian', 'jabatan', 'role'),
        ])
            ->orderBy('module')
            ->orderBy('approval_role')
            ->orderBy('dept')
            ->orderBy('div')
            ->orderByDesc('id')
            ->get();

        $rows = $workflows->map(function (ApprovalWorkflow $wf) use ($modules, $jabatanLabels) {
            $u = $wf->user;
            $jabKey = strtolower(trim((string) ($u?->jabatan ?? '')));

            return [
                'id' => $wf->id,
                'module' => $wf->module,
                'module_label' => $modules[$wf->module] ?? $wf->module,
                'approval_role' => $wf->approval_role,
                'dept' => $wf->dept,
                'div' => $wf->div,
                'user_id' => $wf->user_id,
                'user_name' => $u ? ($u->nama_lengkap ?: $u->username) : 'User Terhapus',
                'user_username' => $u?->username ?? '-',
                'user_nik' => $u?->nik ?? '-',
                'user_dept' => $u?->departemen ?? '-',
                'user_bagian' => $u?->bagian ?? '-',
                'user_jabatan' => $jabLabels[$jabKey] ?? ($u?->jabatan ?: '-'),
                'is_active' => (bool) $wf->is_active,
                'notes' => $wf->notes ?? '',
                'update_url' => route('approval-workflows.update', $wf),
                'toggle_url' => route('approval-workflows.toggle', $wf),
                'delete_url' => route('approval-workflows.destroy', $wf),
            ];
        });

        $summary = [
            'total' => $workflows->count(),
            'active' => $workflows->where('is_active', true)->count(),
            'spv' => $workflows->where('approval_role', 'SPV')->count(),
            'dh' => $workflows->where('approval_role', 'DH')->count(),
            'mr_fm' => $workflows->whereIn('approval_role', ['MR', 'FM'])->count(),
            'dc_center' => $workflows->where('approval_role', 'DC Center')->count(),
        ];

        return response()->json([
            'data' => $rows,
            'summary' => $summary,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validatePayload($request);

        $exists = ApprovalWorkflow::where('module', $validated['module'])
            ->where('approval_role', $validated['approval_role'])
            ->where('dept', $validated['dept'])
            ->where('div', $validated['div'])
            ->where('user_id', $validated['user_id'])
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'Plotting user dengan kombinasi Modul, Role, Dept, dan Divisi tersebut sudah terdaftar.',
                'errors' => [
                    'user_id' => ['Kombinasi plotting approver ini sudah ada di Master Approval.'],
                ],
            ], 422);
        }

        ApprovalWorkflow::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Plotting Master Approval berhasil ditambahkan.',
        ]);
    }

    public function update(Request $request, ApprovalWorkflow $approvalWorkflow)
    {
        $validated = $this->validatePayload($request);

        $exists = ApprovalWorkflow::where('module', $validated['module'])
            ->where('approval_role', $validated['approval_role'])
            ->where('dept', $validated['dept'])
            ->where('div', $validated['div'])
            ->where('user_id', $validated['user_id'])
            ->where('id', '!=', $approvalWorkflow->id)
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'Plotting user dengan kombinasi Modul, Role, Dept, dan Divisi tersebut sudah terdaftar.',
                'errors' => [
                    'user_id' => ['Kombinasi plotting approver ini sudah ada di Master Approval.'],
                ],
            ], 422);
        }

        $approvalWorkflow->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Plotting Master Approval berhasil diperbarui.',
        ]);
    }

    public function toggle(ApprovalWorkflow $approvalWorkflow)
    {
        $approvalWorkflow->update([
            'is_active' => !$approvalWorkflow->is_active,
        ]);

        return response()->json([
            'success' => true,
            'is_active' => $approvalWorkflow->is_active,
            'message' => $approvalWorkflow->is_active
                ? 'Plotting approver diaktifkan.'
                : 'Plotting approver dinonaktifkan.',
        ]);
    }

    public function destroy(ApprovalWorkflow $approvalWorkflow)
    {
        $approvalWorkflow->delete();

        return response()->json([
            'success' => true,
            'message' => 'Plotting Master Approval berhasil dihapus.',
        ]);
    }

    public function resolvePreview(Request $request)
    {
        $module = (string) $request->query('module', 'document_control');
        $dept = (string) $request->query('dept', '');
        $div = (string) $request->query('div', '');

        $roles = config('ims.approval_roles', []);
        $jabatanLabels = config('ims.jabatan_options', []);

        $results = collect($roles)->map(function (string $role) use ($module, $dept, $div, $jabatanLabels) {
            $resolved = $this->workflowService->resolveApprovers($role, $dept, $div, $module);

            return [
                'role' => $role,
                'scope' => $this->workflowService->getScopeLabel($role, $dept ?: 'ALL', $div ?: 'ALL'),
                'source' => $resolved['source'],
                'users' => $resolved['users']->map(function (User $u) use ($jabatanLabels) {
                    $jabKey = strtolower(trim((string) $u->jabatan));

                    return [
                        'id' => $u->id,
                        'nama_lengkap' => $u->nama_lengkap ?: $u->username,
                        'username' => $u->username,
                        'departemen' => $u->departemen ?: '-',
                        'bagian' => $u->bagian ?: '-',
                        'jabatan' => $jabatanLabels[$jabKey] ?? ($u->jabatan ?: '-'),
                    ];
                })->values(),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => $results,
        ]);
    }

    protected function validatePayload(Request $request): array
    {
        $validated = $request->validate([
            'module' => ['required', 'string', Rule::in(array_keys(config('ims.approval_modules', [])))],
            'approval_role' => ['required', 'string', Rule::in(config('ims.approval_roles', []))],
            'dept' => ['required', 'string', Rule::in(array_merge(['ALL'], $this->orgService->getDepartmentNames()))],
            'div' => ['required', 'string', Rule::in(array_merge(['ALL'], $this->orgService->getDivisionNames()))],
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'module.required' => 'Modul wajib dipilih.',
            'module.in' => 'Modul yang dipilih tidak valid.',
            'approval_role.required' => 'Role approval wajib dipilih.',
            'approval_role.in' => 'Role approval yang dipilih tidak valid.',
            'dept.required' => 'Departemen wajib dipilih.',
            'dept.in' => 'Departemen yang dipilih tidak terdaftar di Master Dept.',
            'div.required' => 'Divisi/Bagian wajib dipilih.',
            'div.in' => 'Divisi/Bagian yang dipilih tidak terdaftar di Master Divisi.',
            'user_id.required' => 'User approver wajib dipilih.',
            'user_id.exists' => 'User approver yang dipilih tidak ditemukan.',
        ]);

        $validated['is_active'] = $request->has('is_active')
            ? $request->boolean('is_active')
            : true;

        return $validated;
    }

    public function flowOverridesData()
    {
        $overrides = ImsApprovalFlowOverride::query()
            ->orderBy('dept')
            ->orderBy('div')
            ->orderBy('type_of_doc')
            ->orderByDesc('id')
            ->get();

        $rows = $overrides->map(function (ImsApprovalFlowOverride $o) {
            return [
                'id' => $o->id,
                'dept' => $o->dept,
                'div' => $o->div,
                'type_of_doc' => $o->type_of_doc,
                'flow_roles' => $this->docControlService->normalizeFlowRoles($o->flow_roles ?? []),
                'is_active' => (bool) $o->is_active,
                'notes' => $o->notes ?? '',
                'update_url' => route('approval-workflows.flow-overrides.update', $o),
                'toggle_url' => route('approval-workflows.flow-overrides.toggle', $o),
                'delete_url' => route('approval-workflows.flow-overrides.destroy', $o),
            ];
        });

        return response()->json([
            'data' => $rows,
            'summary' => [
                'total' => $overrides->count(),
                'active' => $overrides->where('is_active', true)->count(),
            ],
        ]);
    }

    public function storeFlowOverride(Request $request)
    {
        $validated = $this->validateFlowOverridePayload($request);

        $exists = ImsApprovalFlowOverride::where('dept', $validated['dept'])
            ->where('div', $validated['div'])
            ->where('type_of_doc', $validated['type_of_doc'])
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'Aturan Override Alur dengan kombinasi Departemen, Divisi, dan Jenis Dokumen tersebut sudah terdaftar.',
                'errors' => [
                    'dept' => ['Kombinasi aturan override alur ini sudah ada.'],
                ],
            ], 422);
        }

        $validated['created_by'] = Auth::id();
        $validated['updated_by'] = Auth::id();

        ImsApprovalFlowOverride::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Override Alur Approval IMS berhasil ditambahkan.',
        ]);
    }

    public function updateFlowOverride(Request $request, ImsApprovalFlowOverride $flowOverride)
    {
        $validated = $this->validateFlowOverridePayload($request);

        $exists = ImsApprovalFlowOverride::where('dept', $validated['dept'])
            ->where('div', $validated['div'])
            ->where('type_of_doc', $validated['type_of_doc'])
            ->where('id', '!=', $flowOverride->id)
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'Aturan Override Alur dengan kombinasi Departemen, Divisi, dan Jenis Dokumen tersebut sudah terdaftar.',
                'errors' => [
                    'dept' => ['Kombinasi aturan override alur ini sudah ada.'],
                ],
            ], 422);
        }

        $validated['updated_by'] = Auth::id();
        $flowOverride->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Override Alur Approval IMS berhasil diperbarui.',
        ]);
    }

    public function toggleFlowOverride(ImsApprovalFlowOverride $flowOverride)
    {
        $flowOverride->update([
            'is_active' => !$flowOverride->is_active,
            'updated_by' => Auth::id(),
        ]);

        return response()->json([
            'success' => true,
            'is_active' => $flowOverride->is_active,
            'message' => $flowOverride->is_active
                ? 'Override alur approval diaktifkan.'
                : 'Override alur approval dinonaktifkan.',
        ]);
    }

    public function destroyFlowOverride(ImsApprovalFlowOverride $flowOverride)
    {
        $flowOverride->delete();

        return response()->json([
            'success' => true,
            'message' => 'Override Alur Approval IMS berhasil dihapus.',
        ]);
    }

    protected function validateFlowOverridePayload(Request $request): array
    {
        $validated = $request->validate([
            'dept' => ['required', 'string', Rule::in(array_merge(['ALL'], $this->orgService->getDepartmentNames()))],
            'div' => ['required', 'string', Rule::in(array_merge(['ALL'], $this->orgService->getDivisionNames()))],
            'type_of_doc' => ['required', 'string', Rule::in(array_merge(['ALL'], config('ims.document_types', [])))],
            'flow_roles' => ['nullable', 'array'],
            'flow_roles.*' => ['string', Rule::in(config('ims.approval_roles', []))],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'dept.required' => 'Departemen wajib dipilih.',
            'dept.in' => 'Departemen yang dipilih tidak terdaftar di Master Dept.',
            'div.required' => 'Divisi/Bagian wajib dipilih.',
            'div.in' => 'Divisi/Bagian yang dipilih tidak terdaftar di Master Divisi.',
            'type_of_doc.required' => 'Jenis dokumen wajib dipilih.',
            'type_of_doc.in' => 'Jenis dokumen yang dipilih tidak valid.',
            'flow_roles.array' => 'Format urutan role approval tidak valid.',
        ]);

        $validated['flow_roles'] = $this->docControlService->normalizeFlowRoles($validated['flow_roles'] ?? []);
        $validated['is_active'] = $request->has('is_active')
            ? $request->boolean('is_active')
            : true;

        return $validated;
    }
}
