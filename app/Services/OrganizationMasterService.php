<?php

namespace App\Services;

use App\Models\Department;
use App\Models\Division;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class OrganizationMasterService
{
    /**
     * Get department names from master database table.
     *
     * @return array<int, string>
     */
    public function getDepartmentNames(bool $onlyActive = true): array
    {
        if (!Schema::hasTable('departments')) {
            return [];
        }

        $query = Department::query()->orderBy('name');
        if ($onlyActive) {
            $query->active();
        }

        return $query->pluck('name')->all();
    }

    /**
     * Get division/bagian names from master database table.
     *
     * @return array<int, string>
     */
    public function getDivisionNames(bool $onlyActive = true, ?string $departmentName = null): array
    {
        if (!Schema::hasTable('divisions')) {
            return [];
        }

        $query = Division::query()->orderBy('name');
        if ($onlyActive) {
            $query->active();
        }

        if ($departmentName !== null && trim($departmentName) !== '') {
            $cleanDept = trim($departmentName);
            $query->where(function ($q) use ($cleanDept) {
                $q->whereNull('department_id')
                    ->orWhereHas('department', function ($dq) use ($cleanDept) {
                        $dq->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($cleanDept)]);
                    });
            });
        }

        return $query->pluck('name')->all();
    }

    /**
     * Get active departments collection.
     *
     * @return Collection<int, Department>
     */
    public function getActiveDepartments(): Collection
    {
        if (!Schema::hasTable('departments')) {
            return collect();
        }

        return Department::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'code', 'name']);
    }

    /**
     * Get active divisions collection with optional parent department.
     *
     * @return Collection<int, Division>
     */
    public function getActiveDivisions(): Collection
    {
        if (!Schema::hasTable('divisions')) {
            return collect();
        }

        return Division::query()
            ->with('department:id,name')
            ->active()
            ->orderBy('name')
            ->get(['id', 'department_id', 'code', 'name']);
    }
}
