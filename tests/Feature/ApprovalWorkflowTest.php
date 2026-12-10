<?php

namespace Tests\Feature;

use App\Models\ApprovalWorkflow;
use App\Models\IMS\ImsDocumentRequest;
use App\Models\User;
use App\Services\ApprovalWorkflowService;
use App\Services\IMS\DocumentControlService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApprovalWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        ApprovalWorkflow::query()->delete();
    }

    protected function makeUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'username' => 'wf_usr_' . uniqid(),
            'nama_lengkap' => 'Workflow User',
            'email' => uniqid('wf_') . '@bas.test',
            'password' => bcrypt('password'),
            'jabatan' => 'staff',
            'role' => 'user',
            'departemen' => 'Engineering',
            'bagian' => 'Technical',
            'nik' => (string) random_int(100000, 999999),
        ], $overrides));
    }

    public function test_non_admin_cannot_access_master_approval_workflow(): void
    {
        $user = $this->makeUser(['role' => 'user']);

        $this->actingAs($user)->get(route('approval-workflows.index'))->assertStatus(403);
        $this->actingAs($user)->getJson(route('approval-workflows.data'))->assertStatus(403);
        $this->actingAs($user)->postJson(route('approval-workflows.store'), [])->assertStatus(403);
    }

    public function test_admin_can_crud_and_toggle_master_approval_plotting_without_datatables(): void
    {
        $admin = $this->makeUser(['role' => 'admin', 'departemen' => 'IMS', 'bagian' => 'Quality']);
        $target = $this->makeUser(['nama_lengkap' => 'Target SPV', 'jabatan' => 'staff']);

        $indexResp = $this->actingAs($admin)->get(route('approval-workflows.index'));
        $indexResp->assertStatus(200);
        $indexResp->assertSee('Master Approval Workflow');
        $indexResp->assertDontSee('DataTable', false);

        // Create
        $this->actingAs($admin)->postJson(route('approval-workflows.store'), [
            'module' => 'ALL',
            'approval_role' => 'SPV',
            'dept' => 'Engineering',
            'div' => 'Technical',
            'user_id' => $target->id,
            'is_active' => true,
            'notes' => 'SPV utama',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $plot = ApprovalWorkflow::where('user_id', $target->id)->firstOrFail();

        // Duplicate rejected
        $this->actingAs($admin)->postJson(route('approval-workflows.store'), [
            'module' => 'ALL',
            'approval_role' => 'SPV',
            'dept' => 'Engineering',
            'div' => 'Technical',
            'user_id' => $target->id,
        ])->assertStatus(422);

        // Update
        $this->actingAs($admin)->putJson(route('approval-workflows.update', $plot), [
            'module' => 'document_control',
            'approval_role' => 'DH',
            'dept' => 'Engineering',
            'div' => 'ALL',
            'user_id' => $target->id,
            'is_active' => true,
            'notes' => 'Dipindah ke DH All Div',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $plot->refresh();
        $this->assertEquals('document_control', $plot->module);
        $this->assertEquals('DH', $plot->approval_role);
        $this->assertEquals('ALL', $plot->div);

        // Toggle inactive -> active
        $this->actingAs($admin)->patchJson(route('approval-workflows.toggle', $plot))
            ->assertStatus(200)
            ->assertJson(['success' => true, 'is_active' => false]);
        $this->assertFalse($plot->fresh()->is_active);

        // Data JSON contains plotting
        $this->actingAs($admin)->getJson(route('approval-workflows.data'))
            ->assertStatus(200)
            ->assertJsonStructure(['data', 'summary']);

        // Delete
        $this->actingAs($admin)->deleteJson(route('approval-workflows.destroy', $plot))
            ->assertStatus(200)
            ->assertJson(['success' => true]);
        $this->assertNull(ApprovalWorkflow::find($plot->id));
    }

    public function test_master_plotting_overrides_fallback_and_respects_all_dept_all_div_and_active_flag(): void
    {
        Storage::fake('public');

        $requester = $this->makeUser(['departemen' => 'Engineering', 'bagian' => 'Technical', 'jabatan' => 'staff']);
        $plottedSpv = $this->makeUser(['nama_lengkap' => 'Plotted Staff As SPV', 'departemen' => 'PPIC', 'bagian' => 'Supply Chain', 'jabatan' => 'staff']);
        $unplottedSpv = $this->makeUser(['nama_lengkap' => 'Unplotted Profile SPV', 'departemen' => 'Engineering', 'bagian' => 'Technical', 'jabatan' => 'supervisor']);
        $plottedDh = $this->makeUser(['nama_lengkap' => 'Plotted DH', 'jabatan' => 'staff']);
        $plottedDc = $this->makeUser(['nama_lengkap' => 'Plotted DC', 'departemen' => 'Production', 'bagian' => 'Manufacturing', 'jabatan' => 'staff']);

        $dcService = app(DocumentControlService::class);
        $wfService = app(ApprovalWorkflowService::class);

        // Plot SPV specifically for Engineering / Technical
        $spvPlot = ApprovalWorkflow::create([
            'module' => 'ALL',
            'approval_role' => 'SPV',
            'dept' => 'Engineering',
            'div' => 'Technical',
            'user_id' => $plottedSpv->id,
            'is_active' => true,
        ]);

        // Plot DH for Engineering / ALL div
        ApprovalWorkflow::create([
            'module' => 'ALL',
            'approval_role' => 'DH',
            'dept' => 'Engineering',
            'div' => 'ALL',
            'user_id' => $plottedDh->id,
            'is_active' => true,
        ]);

        // Plot DC Center for ALL / ALL
        ApprovalWorkflow::create([
            'module' => 'ALL',
            'approval_role' => 'DC Center',
            'dept' => 'ALL',
            'div' => 'ALL',
            'user_id' => $plottedDc->id,
            'is_active' => true,
        ]);

        // Create RFD for Engineering / Technical
        $this->actingAs($requester)->post(route('ims.document-control.store'), [
            'requester_name' => 'Pemohon RFD',
            'dept' => 'Engineering',
            'div' => 'Technical',
            'type_of_req' => 'New Doc.',
            'type_of_doc' => 'Form Digital',
            'doc_number' => 'FRM-ENG-WF-01',
            'doc_title' => 'Form Workflow Test',
            'detail_before' => '-',
            'detail_after' => 'Baru',
            'file_upload' => UploadedFile::fake()->create('test.pdf', 100, 'application/pdf'),
        ]);

        $docReq = ImsDocumentRequest::where('doc_number', 'FRM-ENG-WF-01')->firstOrFail();

        // Master plotting active: plottedSpv CAN approve, unplotted profile supervisor CANNOT (403)
        $this->assertTrue($dcService->canUserApprove($plottedSpv, $docReq));
        $this->assertFalse($dcService->canUserApprove($unplottedSpv, $docReq));
        $this->assertFalse($wfService->canUserApprove($plottedSpv, 'SPV', 'Engineering', 'Manufacturing', 'document_control'));

        $this->actingAs($unplottedSpv)
            ->post(route('ims.document-control.approve', $docReq), ['action' => 'Approved'])
            ->assertStatus(403);

        $this->actingAs($plottedSpv)
            ->post(route('ims.document-control.approve', $docReq), ['action' => 'Approved'])
            ->assertRedirect();

        // Now step is DH (Engineering / Technical)
        $docReq->refresh();
        $this->assertEquals('DH', $docReq->current_step_role);
        $this->assertTrue($wfService->canUserApprove($plottedDh, 'DH', 'Engineering', 'Manufacturing', 'document_control'));
        $this->assertFalse($wfService->canUserApprove($plottedDh, 'DH', 'Warehouse', 'Supply Chain', 'document_control'));

        $this->actingAs($plottedDh)
            ->post(route('ims.document-control.approve', $docReq), ['action' => 'Approved'])
            ->assertRedirect();

        // Now step is DC Center (ALL / ALL) -> also grants MLOD access
        $docReq->refresh();
        $this->assertEquals('DC Center', $docReq->current_step_role);
        $this->assertTrue($dcService->isDcCenterUser($plottedDc));
        $this->actingAs($plottedDc)->get(route('ims.document-control.mlod.index'))->assertStatus(200);

        $this->actingAs($plottedDc)
            ->post(route('ims.document-control.approve', $docReq), [
                'action' => 'Approved',
                'issue_date' => '2026-11-20',
            ])
            ->assertRedirect();
        $this->assertEquals('Completed', $docReq->fresh()->status);
        $this->assertEquals('2026-11-20', $docReq->fresh()->issue_date?->toDateString());

        // Inactive plotting no longer grants SPV approval -> falls back to profile
        $spvPlot->update(['is_active' => false]);
        $this->assertFalse($wfService->canUserApprove($plottedSpv, 'SPV', 'Engineering', 'Technical', 'document_control'));
        $this->assertTrue($wfService->canUserApprove($unplottedSpv, 'SPV', 'Engineering', 'Technical', 'document_control'));
    }

    public function test_universal_and_module_specific_scoping_and_resolve_preview_endpoint(): void
    {
        $admin = $this->makeUser(['role' => 'admin', 'departemen' => 'IMS', 'bagian' => 'Quality']);
        $universalMr = $this->makeUser(['nama_lengkap' => 'MR Universal']);
        $mocMr = $this->makeUser(['nama_lengkap' => 'MR Khusus MOC']);

        $wfService = app(ApprovalWorkflowService::class);

        ApprovalWorkflow::create([
            'module' => 'ALL',
            'approval_role' => 'MR',
            'dept' => 'ALL',
            'div' => 'ALL',
            'user_id' => $universalMr->id,
            'is_active' => true,
        ]);

        ApprovalWorkflow::create([
            'module' => 'moc',
            'approval_role' => 'MR',
            'dept' => 'ALL',
            'div' => 'ALL',
            'user_id' => $mocMr->id,
            'is_active' => true,
        ]);

        // document_control uses ALL plotting
        $dcMrResolved = $wfService->resolveApprovers('MR', 'Engineering', 'Technical', 'document_control');
        $this->assertEquals('master', $dcMrResolved['source']);
        $this->assertTrue($dcMrResolved['users']->contains('id', $universalMr->id));
        $this->assertFalse($dcMrResolved['users']->contains('id', $mocMr->id));

        // moc uses moc-specific plotting over ALL
        $mocMrResolved = $wfService->resolveApprovers('MR', 'Engineering', 'Technical', 'moc');
        $this->assertEquals('master', $mocMrResolved['source']);
        $this->assertTrue($mocMrResolved['users']->contains('id', $mocMr->id));
        $this->assertFalse($mocMrResolved['users']->contains('id', $universalMr->id));

        // Preview endpoint returns expected JSON structure
        $previewResp = $this->actingAs($admin)->getJson(route('approval-workflows.resolve-preview', [
            'module' => 'document_control',
            'dept' => 'Engineering',
            'div' => 'Technical',
        ]));

        $previewResp->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonFragment(['role' => 'MR', 'source' => 'master'])
            ->assertJsonFragment(['id' => $universalMr->id]);
    }
}
