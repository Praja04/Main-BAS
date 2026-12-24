<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Division;
use App\Models\IMS\ImsApprovalFlowOverride;
use App\Models\User;
use App\Services\IMS\DocumentControlService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImsApprovalFlowOverrideTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeUser(string $role, string $jabatan = 'staff', string $dept = 'IMS', string $div = 'Document Control'): User
    {
        return User::create([
            'username' => 'usr_' . uniqid(),
            'email' => 'usr_' . uniqid() . '@example.com',
            'password' => Hash::make('password123'),
            'nama_lengkap' => 'User ' . strtoupper($role),
            'nik' => random_int(10000000, 99999999),
            'role' => $role,
            'departemen' => $dept,
            'bagian' => $div,
            'jabatan' => $jabatan,
            'is_active' => true,
        ]);
    }

    public function test_admin_and_dc_center_can_manage_flow_overrides_and_dc_center_is_enforced_last(): void
    {
        $dept = Department::firstOrCreate(
            ['code' => 'TRND'],
            ['name' => 'RND Test Dept', 'is_active' => true]
        );
        Division::firstOrCreate(
            ['department_id' => $dept->id, 'code' => 'TRND-D'],
            ['name' => 'RND Formulation', 'is_active' => true]
        );

        $regular = $this->makeUser('user', 'staff', $dept->name, 'RND Formulation');
        $dc = $this->makeUser('user', 'dc_center', 'IMS', 'Document Control');
        $admin = $this->makeUser('admin', 'admin', 'IMS', 'Document Control');

        // Regular user is forbidden
        $this->actingAs($regular)
            ->postJson(route('approval-workflows.flow-overrides.store'), [
                'dept' => $dept->name,
                'div' => 'ALL',
                'type_of_doc' => 'ALL',
                'flow_roles' => ['FM'],
            ])
            ->assertForbidden();

        // DC Center can create an override; DC Center is enforced even if omitted in payload
        $createResp = $this->actingAs($dc)
            ->postJson(route('approval-workflows.flow-overrides.store'), [
                'dept' => $dept->name,
                'div' => 'ALL',
                'type_of_doc' => 'ALL',
                'flow_roles' => ['FM'],
                'notes' => 'RND skip SPV & DH',
            ]);
        $createResp->assertOk()->assertJson(['success' => true]);

        $override = ImsApprovalFlowOverride::where('dept', $dept->name)
            ->where('div', 'ALL')
            ->where('type_of_doc', 'ALL')
            ->firstOrFail();

        $this->assertSame(['FM', 'DC Center'], $override->flow_roles);

        // Admin can toggle & update
        $this->actingAs($admin)
            ->patchJson(route('approval-workflows.flow-overrides.toggle', $override))
            ->assertOk()
            ->assertJson(['is_active' => false]);

        $this->actingAs($admin)
            ->putJson(route('approval-workflows.flow-overrides.update', $override), [
                'dept' => $dept->name,
                'div' => 'ALL',
                'type_of_doc' => 'ALL',
                'flow_roles' => ['MR', 'FM'],
                'is_active' => true,
            ])
            ->assertOk();

        $this->assertSame(['MR', 'FM', 'DC Center'], $override->fresh()->flow_roles);

        // Delete
        $this->actingAs($dc)
            ->deleteJson(route('approval-workflows.flow-overrides.destroy', $override))
            ->assertOk();

        $this->assertDatabaseMissing('ims_approval_flow_overrides', ['id' => $override->id]);
    }

    public function test_rfd_creation_uses_most_specific_flow_override_and_falls_back_to_default_matrix(): void
    {
        Storage::fake('public');

        $deptRnd = Department::firstOrCreate(
            ['code' => 'TRND2'],
            ['name' => 'RND Override Dept', 'is_active' => true]
        );
        $divRnd = Division::firstOrCreate(
            ['department_id' => $deptRnd->id, 'code' => 'TRND2-D'],
            ['name' => 'RND Lab', 'is_active' => true]
        );

        $rndUser = $this->makeUser('user', 'staff', $deptRnd->name, $divRnd->name);

        // General override for RND (all div, all doc types): FM -> DC Center
        ImsApprovalFlowOverride::create([
            'dept' => $deptRnd->name,
            'div' => 'ALL',
            'type_of_doc' => 'ALL',
            'flow_roles' => ['FM'],
            'is_active' => true,
        ]);

        // More specific override for RND + SOP: MR -> FM -> DC Center
        ImsApprovalFlowOverride::create([
            'dept' => $deptRnd->name,
            'div' => 'ALL',
            'type_of_doc' => 'SOP',
            'flow_roles' => ['MR', 'FM'],
            'is_active' => true,
        ]);

        /** @var DocumentControlService $service */
        $service = app(DocumentControlService::class);

        $this->assertSame(['FM', 'DC Center'], $service->getApprovalFlow('Form Digital', $deptRnd->name, $divRnd->name));
        $this->assertSame(['MR', 'FM', 'DC Center'], $service->getApprovalFlow('SOP', $deptRnd->name, $divRnd->name));
        $this->assertSame(['SPV', 'DH', 'DC Center'], $service->getApprovalFlow('Form Digital', 'Engineering', 'Manufacturing'));

        // Creating an actual RFD for RND Form Digital initializes only FM -> DC Center
        $docRequest = $service->createRequest($rndUser, [
            'requester_name' => $rndUser->nama_lengkap,
            'dept' => $deptRnd->name,
            'div' => $divRnd->name,
            'type_of_req' => 'New Doc.',
            'type_of_doc' => 'Form Digital',
            'doc_number' => 'FRM/RND/' . uniqid(),
            'doc_title' => 'Form Uji Lab RND',
            'detail_before' => '-',
            'detail_after' => 'Form baru RND',
        ], UploadedFile::fake()->create('rnd-form.pdf', 50, 'application/pdf'));

        $steps = $docRequest->approvalSteps->sortBy('step_order')->pluck('approver_role')->values()->all();
        $this->assertSame(['FM', 'DC Center'], $steps);
        $this->assertSame('FM', $docRequest->current_step_role);
    }
}
