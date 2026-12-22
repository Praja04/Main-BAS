<?php

namespace App\Http\Controllers;

use App\Models\ApprovalWorkflow;
use App\Models\Department;
use App\Models\Division;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class OrganizationMasterController extends Controller
{
    public function index()
    {
        return view('system.organization.index', [
            'departments' => Department::orderBy('name')->get(['id', 'code', 'name', 'is_active']),
        ]);
    }

    public function data()
    {
        $departments = Department::withCount('divisions')->orderBy('name')->get();
        $divisions = Division::with('department:id,name')->orderBy('name')->get();

        $users = User::select('departemen', 'bagian')->get();
        $deptUserCounts = [];
        $divUserCounts = [];

        foreach ($users as $u) {
            $dKey = strtolower(trim((string) $u->departemen));
            if ($dKey !== '') {
                $deptUserCounts[$dKey] = ($deptUserCounts[$dKey] ?? 0) + 1;
            }
            $vKey = strtolower(trim((string) $u->bagian));
            if ($vKey !== '') {
                $divUserCounts[$vKey] = ($divUserCounts[$vKey] ?? 0) + 1;
            }
        }

        $deptRows = $departments->map(function (Department $dept) use ($deptUserCounts) {
            $key = strtolower(trim($dept->name));

            return [
                'id' => $dept->id,
                'code' => $dept->code ?? '',
                'name' => $dept->name,
                'is_active' => (bool) $dept->is_active,
                'divisions_count' => $dept->divisions_count,
                'users_count' => $deptUserCounts[$key] ?? 0,
                'update_url' => route('organization.departments.update', $dept),
                'toggle_url' => route('organization.departments.toggle', $dept),
                'delete_url' => route('organization.departments.destroy', $dept),
            ];
        });

        $divRows = $divisions->map(function (Division $div) use ($divUserCounts) {
            $key = strtolower(trim($div->name));

            return [
                'id' => $div->id,
                'department_id' => $div->department_id,
                'department_name' => $div->department?->name ?? 'Umum (Semua Dept)',
                'code' => $div->code ?? '',
                'name' => $div->name,
                'is_active' => (bool) $div->is_active,
                'users_count' => $divUserCounts[$key] ?? 0,
                'update_url' => route('organization.divisions.update', $div),
                'toggle_url' => route('organization.divisions.toggle', $div),
                'delete_url' => route('organization.divisions.destroy', $div),
            ];
        });

        return response()->json([
            'departments' => $deptRows,
            'divisions' => $divRows,
            'summary' => [
                'dept_total' => $departments->count(),
                'dept_active' => $departments->where('is_active', true)->count(),
                'div_total' => $divisions->count(),
                'div_active' => $divisions->where('is_active', true)->count(),
            ],
        ]);
    }

    public function storeDepartment(Request $request)
    {
        $validated = $this->validateDepartment($request);

        Department::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Departemen baru berhasil ditambahkan.',
        ]);
    }

    public function updateDepartment(Request $request, Department $department)
    {
        $validated = $this->validateDepartment($request, $department->id);

        $department->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Data departemen berhasil diperbarui.',
        ]);
    }

    public function toggleDepartment(Department $department)
    {
        $department->update(['is_active' => !$department->is_active]);

        return response()->json([
            'success' => true,
            'is_active' => $department->is_active,
            'message' => $department->is_active ? 'Departemen diaktifkan.' : 'Departemen dinonaktifkan.',
        ]);
    }

    public function destroyDepartment(Department $department)
    {
        $cleanName = trim($department->name);

        $usedByUser = User::whereRaw('LOWER(TRIM(departemen)) = ?', [strtolower($cleanName)])->exists();
        $usedByWorkflow = Schema::hasTable('approval_workflows')
            && ApprovalWorkflow::pluck('dept')->contains(fn($d) => strcasecmp(trim((string) $d), $cleanName) === 0);

        if ($usedByUser || $usedByWorkflow) {
            return response()->json([
                'message' => "Departemen \"{$department->name}\" masih digunakan oleh data User atau Master Approval. Silakan nonaktifkan statusnya atau pindahkan datanya terlebih dahulu.",
            ], 422);
        }

        $department->delete();

        return response()->json([
            'success' => true,
            'message' => 'Departemen berhasil dihapus.',
        ]);
    }

    public function storeDivision(Request $request)
    {
        $validated = $this->validateDivision($request);

        Division::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Divisi / Bagian baru berhasil ditambahkan.',
        ]);
    }

    public function updateDivision(Request $request, Division $division)
    {
        $validated = $this->validateDivision($request, $division->id);

        $division->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Data Divisi / Bagian berhasil diperbarui.',
        ]);
    }

    public function toggleDivision(Division $division)
    {
        $division->update(['is_active' => !$division->is_active]);

        return response()->json([
            'success' => true,
            'is_active' => $division->is_active,
            'message' => $division->is_active ? 'Divisi / Bagian diaktifkan.' : 'Divisi / Bagian dinonaktifkan.',
        ]);
    }

    public function destroyDivision(Division $division)
    {
        $cleanName = trim($division->name);

        $usedByUser = User::whereRaw('LOWER(TRIM(bagian)) = ?', [strtolower($cleanName)])->exists();
        $usedByWorkflow = Schema::hasTable('approval_workflows')
            && ApprovalWorkflow::pluck('div')->contains(fn($d) => strcasecmp(trim((string) $d), $cleanName) === 0);

        if ($usedByUser || $usedByWorkflow) {
            return response()->json([
                'message' => "Divisi/Bagian \"{$division->name}\" masih digunakan oleh data User atau Master Approval. Silakan nonaktifkan statusnya atau pindahkan datanya terlebih dahulu.",
            ], 422);
        }

        $division->delete();

        return response()->json([
            'success' => true,
            'message' => 'Divisi / Bagian berhasil dihapus.',
        ]);
    }

    protected function validateDepartment(Request $request, ?int $ignoreId = null): array
    {
        $rawCode = trim((string) $request->input('code', ''));
        $request->merge([
            'code' => $rawCode !== '' ? strtoupper($rawCode) : null,
            'name' => trim((string) $request->input('name', '')),
        ]);

        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:20', Rule::unique('departments', 'code')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:100', Rule::unique('departments', 'name')->ignore($ignoreId)],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'code.unique' => 'Kode departemen sudah terdaftar. Gunakan kode lain.',
            'code.max' => 'Kode departemen maksimal 20 karakter.',
            'name.required' => 'Nama departemen wajib diisi.',
            'name.unique' => 'Nama departemen sudah terdaftar. Gunakan nama lain.',
            'name.max' => 'Nama departemen maksimal 100 karakter.',
        ]);

        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;

        return $validated;
    }

    protected function validateDivision(Request $request, ?int $ignoreId = null): array
    {
        $rawCode = trim((string) $request->input('code', ''));
        $deptId = $request->input('department_id');
        $request->merge([
            'department_id' => $deptId !== '' && $deptId !== null ? (int) $deptId : null,
            'code' => $rawCode !== '' ? strtoupper($rawCode) : null,
            'name' => trim((string) $request->input('name', '')),
        ]);

        $validated = $request->validate([
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'code' => ['nullable', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:100', Rule::unique('divisions', 'name')->ignore($ignoreId)],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'department_id.exists' => 'Departemen induk yang dipilih tidak ditemukan.',
            'code.max' => 'Kode divisi/bagian maksimal 20 karakter.',
            'name.required' => 'Nama divisi/bagian wajib diisi.',
            'name.unique' => 'Nama divisi/bagian sudah terdaftar. Gunakan nama lain.',
            'name.max' => 'Nama divisi/bagian maksimal 100 karakter.',
        ]);

        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;

        return $validated;
    }
}
