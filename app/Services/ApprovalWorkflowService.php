<?php

namespace App\Services;

use App\Models\ApprovalWorkflow;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class ApprovalWorkflowService
{
    /**
     * Resolve eligible approver users for a given role, dept, div, and module.
     * Priority 1: Active plotting in `approval_workflows` (module-specific first, then universal 'ALL').
     * Priority 2: Fallback to user profile (`jabatan`, `departemen`, `bagian`).
     *
     * @return array{users: Collection<int, User>, source: string, plottings: Collection<int, ApprovalWorkflow>}
     */
    public function resolveApprovers(
        string $approvalRole,
        string $dept,
        string $div,
        string $module = 'document_control'
    ): array {
        $cleanRole = trim($approvalRole);
        $cleanDept = trim($dept);
        $cleanDiv = trim($div);
        $cleanModule = trim($module) ?: 'ALL';

        if (Schema::hasTable('approval_workflows')) {
            $plottings = $this->fetchPlottings($cleanModule, $cleanRole, $cleanDept, $cleanDiv);

            if ($plottings->isEmpty() && strcasecmp($cleanModule, 'ALL') !== 0) {
                $plottings = $this->fetchPlottings('ALL', $cleanRole, $cleanDept, $cleanDiv);
            }

            if ($plottings->isNotEmpty()) {
                $users = $plottings
                    ->pluck('user')
                    ->filter()
                    ->unique('id')
                    ->sortBy(fn (User $u) => strtolower($u->nama_lengkap ?: $u->username))
                    ->values();

                if ($users->isNotEmpty()) {
                    return [
                        'users' => $users,
                        'source' => 'master',
                        'plottings' => $plottings,
                    ];
                }
            }
        }

        return [
            'users' => $this->resolveFallbackUsers($cleanRole, $cleanDept, $cleanDiv),
            'source' => 'fallback',
            'plottings' => collect(),
        ];
    }

    /**
     * Determine whether the user can approve the given role/scope for a module.
     */
    public function canUserApprove(
        ?User $user,
        string $approvalRole,
        string $dept,
        string $div,
        string $module = 'document_control'
    ): bool {
        if (!$user) {
            return false;
        }

        if ($user->role === 'admin') {
            return true;
        }

        $resolved = $this->resolveApprovers($approvalRole, $dept, $div, $module);

        return $resolved['users']->contains('id', $user->id);
    }

    /**
     * Check whether a user has an active plotting for the given approval role.
     */
    public function isUserPlottedForRole(
        ?User $user,
        string $approvalRole,
        string $module = 'document_control'
    ): bool {
        if (!$user || !Schema::hasTable('approval_workflows')) {
            return false;
        }

        $cleanModule = trim($module) ?: 'ALL';
        $cleanRole = trim($approvalRole);

        return ApprovalWorkflow::query()
            ->active()
            ->where('user_id', $user->id)
            ->get()
            ->contains(function (ApprovalWorkflow $wf) use ($cleanModule, $cleanRole) {
                $roleMatches = strcasecmp(trim((string) $wf->approval_role), $cleanRole) === 0;
                $wfMod = trim((string) $wf->module);
                $modMatches = strcasecmp($wfMod, $cleanModule) === 0 || strcasecmp($wfMod, 'ALL') === 0;

                return $roleMatches && $modMatches;
            });
    }

    /**
     * Describe the scope/target criteria for a given approval step role.
     */
    public function getScopeLabel(string $role, string $dept, string $div): string
    {
        return match ($role) {
            'SPV' => "Dept {$dept} • Divisi/Bagian {$div}",
            'DH' => "Dept {$dept} (Semua Divisi/Bagian)",
            'MR' => 'Management Representative (Lintas Dept)',
            'FM' => 'Factory Manager (Lintas Dept)',
            'DC Center' => 'IMS / DC Center',
            default => $role,
        };
    }

    protected function fetchPlottings(string $module, string $role, string $dept, string $div): Collection
    {
        $cleanModule = trim($module);
        $cleanRole = trim($role);
        $cleanDept = trim($dept);
        $cleanDiv = trim($div);

        return ApprovalWorkflow::query()
            ->with([
                'user' => fn ($q) => $q->select('id', 'nama_lengkap', 'username', 'nik', 'jabatan', 'departemen', 'bagian', 'role'),
            ])
            ->active()
            ->get()
            ->filter(function (ApprovalWorkflow $wf) use ($cleanModule, $cleanRole, $cleanDept, $cleanDiv) {
                if (strcasecmp(trim((string) $wf->module), $cleanModule) !== 0) {
                    return false;
                }
                if (strcasecmp(trim((string) $wf->approval_role), $cleanRole) !== 0) {
                    return false;
                }

                $wfDept = trim((string) $wf->dept);
                $deptOk = strcasecmp($wfDept, 'ALL') === 0
                    || ($cleanDept !== '' && strcasecmp($wfDept, $cleanDept) === 0);
                if (!$deptOk) {
                    return false;
                }

                $wfDiv = trim((string) $wf->div);
                return strcasecmp($wfDiv, 'ALL') === 0
                    || ($cleanDiv !== '' && strcasecmp($wfDiv, $cleanDiv) === 0);
            })
            ->values();
    }

    /**
     * Fallback resolution from User profile (`jabatan`, `departemen`, `bagian`).
     *
     * @return Collection<int, User>
     */
    protected function resolveFallbackUsers(string $role, string $dept, string $div): Collection
    {
        $cleanDept = strtolower(trim($dept));
        $cleanDiv = strtolower(trim($div));

        $query = User::query()
            ->select('id', 'nama_lengkap', 'username', 'nik', 'jabatan', 'departemen', 'bagian', 'role');

        switch ($role) {
            case 'SPV':
                $query->whereRaw('LOWER(TRIM(jabatan)) = ?', ['supervisor']);
                if ($cleanDept !== '' && $cleanDept !== 'all') {
                    $query->whereRaw('LOWER(TRIM(departemen)) = ?', [$cleanDept]);
                }
                if ($cleanDiv !== '' && $cleanDiv !== 'all') {
                    $query->whereRaw('LOWER(TRIM(bagian)) = ?', [$cleanDiv]);
                }
                break;

            case 'DH':
                $query->whereRaw('LOWER(TRIM(jabatan)) = ?', ['dept_head']);
                if ($cleanDept !== '' && $cleanDept !== 'all') {
                    $query->whereRaw('LOWER(TRIM(departemen)) = ?', [$cleanDept]);
                }
                break;

            case 'MR':
                $query->whereRaw('LOWER(TRIM(jabatan)) = ?', ['mr']);
                break;

            case 'FM':
                $query->whereRaw('LOWER(TRIM(jabatan)) = ?', ['fm']);
                break;

            case 'DC Center':
                $query->where(function ($q) {
                    $q->whereRaw('LOWER(TRIM(jabatan)) = ?', ['dc_center'])
                        ->orWhereRaw('LOWER(TRIM(departemen)) = ?', ['ims']);
                });
                break;

            default:
                return collect();
        }

        return $query->orderBy('nama_lengkap')->get();
    }
}
