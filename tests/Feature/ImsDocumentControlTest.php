<?php

namespace Tests\Feature;

use App\Models\ApprovalWorkflow;
use App\Models\IMS\ImsDocumentRequest;
use App\Models\IMS\ImsMasterDocument;
use App\Models\IMS\ImsNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImsDocumentControlTest extends TestCase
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
            'username' => 'user_' . uniqid(),
            'nama_lengkap' => 'Test User',
            'email' => uniqid('u_') . '@bas.test',
            'password' => bcrypt('password'),
            'jabatan' => 'staff',
            'role' => 'user',
            'departemen' => 'Engineering',
            'bagian' => 'Technical',
            'nik' => random_int(100000, 999999),
        ], $overrides));
    }

    protected function validPayload(array $overrides = []): array
    {
        return array_merge([
            'requester_name' => 'Budi Santoso',
            'dept' => 'Engineering',
            'div' => 'Technical',
            'type_of_req' => 'New Doc.',
            'type_of_doc' => 'Form Digital',
            'doc_number' => 'FRM-ENG-' . random_int(100, 999),
            'doc_title' => 'Form Pengecekan Mesin',
            'detail_before' => '-',
            'detail_after' => 'Penambahan form digital pengecekan harian mesin',
            'file_upload' => UploadedFile::fake()->create('dokumen.pdf', 120, 'application/pdf'),
        ], $overrides);
    }

    public function test_ims_pages_render_with_http_200(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->get(route('ims.dashboard'))->assertStatus(200);
        $this->actingAs($user)->get(route('ims.document-control.index'))->assertStatus(200);
        $this->actingAs($user)->get(route('ims.document-control.create'))->assertStatus(200);
        $this->actingAs($user)->get(route('ims.module.placeholder', 'moc'))->assertStatus(200);
    }

    public function test_form_digital_generates_spv_dh_dc_center_flow_and_notification(): void
    {
        Storage::fake('public');
        $user = $this->makeUser();
        $spv = $this->makeUser(['departemen' => 'Engineering', 'bagian' => 'Technical', 'jabatan' => 'supervisor']);
        $dc = $this->makeUser(['departemen' => 'IMS', 'bagian' => 'Quality', 'jabatan' => 'dc_center']);

        $response = $this->actingAs($user)
            ->post(route('ims.document-control.store'), $this->validPayload([
                'type_of_doc' => 'Form Digital',
            ]));

        $docRequest = ImsDocumentRequest::latest('id')->first();
        $response->assertRedirect(route('ims.document-control.show', $docRequest));

        $this->assertEquals('Pending', $docRequest->status);
        $this->assertEquals('SPV', $docRequest->current_step_role);
        $this->assertEquals(['SPV', 'DH', 'DC Center'], $docRequest->approvalSteps->pluck('approver_role')->all());

        $this->assertDatabaseHas('ims_notifications', [
            'document_request_id' => $docRequest->id,
            'target_role' => 'SPV',
            'target_user_id' => $spv->id,
            'is_read' => false,
        ]);

        $this->assertDatabaseHas('ims_notifications', [
            'document_request_id' => $docRequest->id,
            'target_role' => 'DC Center',
            'target_user_id' => $dc->id,
            'is_read' => false,
        ]);

        $this->assertEquals(0, ImsNotification::where('document_request_id', $docRequest->id)
            ->whereNull('target_user_id')
            ->count());
    }

    public function test_sop_and_wi_generate_expected_approval_flows(): void
    {
        Storage::fake('public');
        $user = $this->makeUser();

        $this->actingAs($user)->post(route('ims.document-control.store'), $this->validPayload([
            'type_of_doc' => 'SOP',
        ]));
        $sop = ImsDocumentRequest::latest('id')->first();
        $this->assertEquals(['DH', 'MR', 'FM', 'DC Center'], $sop->approvalSteps->pluck('approver_role')->all());

        $this->actingAs($user)->post(route('ims.document-control.store'), $this->validPayload([
            'type_of_doc' => 'WI',
        ]));
        $wi = ImsDocumentRequest::latest('id')->first();
        $this->assertEquals(['SPV', 'DH', 'MR', 'DC Center'], $wi->approvalSteps->pluck('approver_role')->all());
    }

    public function test_validation_requires_revision_number_for_revise_and_pdf_file(): void
    {
        Storage::fake('public');
        $user = $this->makeUser();

        $this->actingAs($user)
            ->post(route('ims.document-control.store'), $this->validPayload([
                'type_of_req' => 'Revise',
                'revision_number' => null,
                'file_upload' => UploadedFile::fake()->create('dokumen.docx', 50, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
            ]))
            ->assertSessionHasErrors(['revision_number', 'file_upload']);
    }

    public function test_step_by_step_approval_advances_notifies_dc_center_and_syncs_mlod(): void
    {
        Storage::fake('public');

        $requester = $this->makeUser(['departemen' => 'Engineering', 'bagian' => 'Technical', 'jabatan' => 'staff']);
        $spv = $this->makeUser(['departemen' => 'Engineering', 'bagian' => 'Technical', 'jabatan' => 'supervisor']);
        $wrongDivSpv = $this->makeUser(['departemen' => 'Engineering', 'bagian' => 'Manufacturing', 'jabatan' => 'supervisor']);
        $dh = $this->makeUser(['departemen' => 'Engineering', 'bagian' => 'Manufacturing', 'jabatan' => 'dept_head']);
        $dc = $this->makeUser(['departemen' => 'IMS', 'bagian' => 'Quality', 'jabatan' => 'dc_center']);
        $otherUser = $this->makeUser(['departemen' => 'Warehouse', 'bagian' => 'Supply Chain', 'jabatan' => 'supervisor']);

        $docNumber = 'FRM-ENG-' . random_int(1000, 9999);

        $this->actingAs($requester)->post(route('ims.document-control.store'), $this->validPayload([
            'type_of_doc' => 'Form Digital',
            'dept' => 'Engineering',
            'div' => 'Technical',
            'doc_number' => $docNumber,
            'doc_title' => 'Form Kalibrasi Test',
        ]));

        $docRequest = ImsDocumentRequest::where('doc_number', $docNumber)->firstOrFail();

        // After submit: SPV (Engineering / Technical) gets unread SPV notif; wrong div SPV and DH do not
        $this->assertDatabaseHas('ims_notifications', [
            'document_request_id' => $docRequest->id,
            'target_role' => 'SPV',
            'target_user_id' => $spv->id,
            'is_read' => false,
        ]);
        $this->assertDatabaseMissing('ims_notifications', [
            'document_request_id' => $docRequest->id,
            'target_user_id' => $wrongDivSpv->id,
        ]);
        $this->assertDatabaseMissing('ims_notifications', [
            'document_request_id' => $docRequest->id,
            'target_user_id' => $dh->id,
        ]);

        // Unauthorized approver (wrong dept) cannot approve SPV step
        $this->actingAs($otherUser)
            ->post(route('ims.document-control.approve', $docRequest), ['action' => 'Approved'])
            ->assertStatus(403);

        // Unauthorized approver (same dept, wrong divisi/bagian) cannot approve SPV step
        $this->actingAs($wrongDivSpv)
            ->post(route('ims.document-control.approve', $docRequest), ['action' => 'Approved'])
            ->assertStatus(403);

        // SPV show page does NOT show issue_date input
        $this->actingAs($spv)
            ->get(route('ims.document-control.show', $docRequest))
            ->assertStatus(200)
            ->assertDontSee('name="issue_date"', false);

        // Step 1: SPV (same dept & same divisi/bagian) approves
        $this->actingAs($spv)
            ->post(route('ims.document-control.approve', $docRequest), ['action' => 'Approved'])
            ->assertRedirect();

        $docRequest->refresh();
        $this->assertEquals('In Progress', $docRequest->status);
        $this->assertEquals('DH', $docRequest->current_step_role);

        // SPV notification is auto-read; DH now gets unread DH notif
        $this->assertDatabaseMissing('ims_notifications', [
            'document_request_id' => $docRequest->id,
            'target_user_id' => $spv->id,
            'is_read' => false,
        ]);
        $this->assertDatabaseHas('ims_notifications', [
            'document_request_id' => $docRequest->id,
            'target_role' => 'DH',
            'target_user_id' => $dh->id,
            'is_read' => false,
        ]);

        // Step 2: DH approves
        $this->actingAs($dh)
            ->post(route('ims.document-control.approve', $docRequest), ['action' => 'Approved'])
            ->assertRedirect();

        $docRequest->refresh();
        $this->assertEquals('In Progress', $docRequest->status);
        $this->assertEquals('DC Center', $docRequest->current_step_role);

        // DH notification auto-read; DC Center has 3 personal unread notifs (creation + SPV approved + waiting DC Center), without duplicate step action
        $this->assertDatabaseMissing('ims_notifications', [
            'document_request_id' => $docRequest->id,
            'target_user_id' => $dh->id,
            'is_read' => false,
        ]);
        $this->assertEquals(3, ImsNotification::where('document_request_id', $docRequest->id)
            ->where('target_role', 'DC Center')
            ->where('target_user_id', $dc->id)
            ->where('is_read', false)
            ->count());
        $this->assertEquals(1, ImsNotification::where('document_request_id', $docRequest->id)
            ->where('target_user_id', $dc->id)
            ->where('title', "Menunggu Approval DC Center: {$docRequest->req_number}")
            ->count());

        // DC Center show page renders manual Issue Date input (empty by default, not auto-filled)
        $this->actingAs($dc)
            ->get(route('ims.document-control.show', $docRequest))
            ->assertStatus(200)
            ->assertSee('name="issue_date"', false);

        // Step 3a: DC Center approving WITHOUT issue_date fails validation and stays In Progress
        $this->actingAs($dc)
            ->post(route('ims.document-control.approve', $docRequest), ['action' => 'Approved'])
            ->assertSessionHasErrors('issue_date');
        $this->assertEquals('In Progress', $docRequest->fresh()->status);

        // Step 3b: DC Center approves WITH manual issue_date -> Completed + MLOD created with exact issue_date
        $this->actingAs($dc)
            ->post(route('ims.document-control.approve', $docRequest), [
                'action' => 'Approved',
                'issue_date' => '2026-11-15',
            ])
            ->assertRedirect();

        $docRequest->refresh();
        $this->assertEquals('Completed', $docRequest->status);
        $this->assertNull($docRequest->current_step_role);
        $this->assertNotNull($docRequest->completed_at);
        $this->assertEquals('2026-11-15', $docRequest->issue_date?->toDateString());

        // Requester receives completion notification
        $this->assertDatabaseHas('ims_notifications', [
            'document_request_id' => $docRequest->id,
            'target_role' => 'Requester',
            'target_user_id' => $requester->id,
            'is_read' => false,
        ]);

        $mlod = ImsMasterDocument::where('doc_number', $docNumber)->first();
        $this->assertNotNull($mlod);
        $this->assertEquals('Aktif', $mlod->status);
        $this->assertEquals('Budi Santoso', $mlod->pic);
        $this->assertEquals('2026-11-15', $mlod->issue_date?->toDateString());
        $this->assertEquals($mlod->id, $docRequest->master_document_id);

        // Non-target admin must not see notifications intended for other users
        $nonTargetAdmin = $this->makeUser([
            'role' => 'admin',
            'departemen' => 'Finance',
            'bagian' => 'Corporate Support',
            'jabatan' => 'staff',
        ]);

        // All notification rows always specify target_user_id (no null broadcast rows)
        $this->assertEquals(0, ImsNotification::where('document_request_id', $docRequest->id)
            ->whereNull('target_user_id')
            ->count());

        $this->assertEquals(0, ImsNotification::forUser($nonTargetAdmin)->where('document_request_id', $docRequest->id)->count());

        // DC Center received personal notifications across submission and transitions
        $this->assertGreaterThanOrEqual(3, ImsNotification::where('document_request_id', $docRequest->id)
            ->where('target_role', 'DC Center')
            ->where('target_user_id', $dc->id)
            ->count());

        // Main-BAS topbar & IMS topbar & unified JSON feed all show Requester's notification
        $this->actingAs($requester)->get(route('dashboard.index'))
            ->assertStatus(200)
            ->assertSee($docRequest->req_number);
        $this->actingAs($requester)->get(route('ims.dashboard'))
            ->assertStatus(200)
            ->assertSee($docRequest->req_number);
        $this->actingAs($requester)->getJson(route('notifications.all'))
            ->assertStatus(200)
            ->assertJson(['success' => true, 'ims_unread_count' => 1])
            ->assertJsonFragment(['source' => 'ims', 'target_role' => 'Requester']);

        // Non-target admin sees 0 IMS unread notifications in unified feed
        $this->actingAs($nonTargetAdmin)->getJson(route('notifications.all'))
            ->assertStatus(200)
            ->assertJson(['success' => true, 'ims_unread_count' => 0])
            ->assertJsonMissing(['req_number' => $docRequest->req_number]);

        // Official RFD PDF is generated once, stored in ims/rfd/{req_number}.pdf, and served directly
        $storedRfdPath = "ims/rfd/{$docRequest->req_number}.pdf";
        $pdfResp = $this->actingAs($dc)->get(route('ims.document-control.pdf', $docRequest));
        $pdfResp->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('content-type'));
        Storage::disk('public')->assertExists($storedRfdPath);
        $this->assertStringStartsWith('%PDF-', (string) Storage::disk('public')->get($storedRfdPath));
        $this->assertStringStartsWith('%PDF-', (string) file_get_contents($pdfResp->baseResponse->getFile()->getPathname()));
    }

    public function test_client_side_ajax_json_endpoints_work_for_monitoring_store_and_approve(): void
    {
        Storage::fake('public');

        $requester = $this->makeUser(['departemen' => 'Engineering', 'jabatan' => 'staff']);
        $spv = $this->makeUser(['departemen' => 'Engineering', 'jabatan' => 'supervisor']);

        $storeResp = $this->actingAs($requester)
            ->postJson(route('ims.document-control.store'), $this->validPayload([
                'type_of_doc' => 'Form Digital',
                'dept' => 'Engineering',
            ]));

        $storeResp->assertStatus(200)
            ->assertJsonStructure(['success', 'message', 'redirect'])
            ->assertJson(['success' => true]);

        $docRequest = ImsDocumentRequest::latest('id')->firstOrFail();

        $dataResp = $this->actingAs($spv)->getJson(route('ims.document-control.data'));
        $dataResp->assertStatus(200)
            ->assertJsonStructure(['data', 'summary' => ['all', 'pending', 'revision', 'completed', 'rejected']]);

        $approveResp = $this->actingAs($spv)
            ->postJson(route('ims.document-control.approve', $docRequest), [
                'action' => 'Approved',
                'remarks' => 'OK via AJAX',
            ]);

        $approveResp->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    public function test_workflow_notifications_for_master_plotting_revision_resubmit_and_read_isolation(): void
    {
        Storage::fake('public');

        $requester = $this->makeUser(['departemen' => 'Engineering', 'bagian' => 'Technical', 'jabatan' => 'staff']);
        $plottedSpv = $this->makeUser(['nama_lengkap' => 'Plotted SPV Notif', 'departemen' => 'PPIC', 'bagian' => 'Supply Chain', 'jabatan' => 'staff']);
        $outsider = $this->makeUser(['departemen' => 'Warehouse', 'bagian' => 'Supply Chain', 'jabatan' => 'staff']);

        ApprovalWorkflow::create([
            'module' => 'document_control',
            'approval_role' => 'SPV',
            'dept' => 'Engineering',
            'div' => 'Technical',
            'user_id' => $plottedSpv->id,
            'is_active' => true,
        ]);

        $docNumber = 'FRM-NOTIF-' . random_int(100, 999);
        $this->actingAs($requester)->post(route('ims.document-control.store'), $this->validPayload([
            'type_of_doc' => 'Form Digital',
            'dept' => 'Engineering',
            'div' => 'Technical',
            'doc_number' => $docNumber,
        ]));

        $docRequest = ImsDocumentRequest::where('doc_number', $docNumber)->firstOrFail();

        // Plotted SPV receives unread SPV notification
        $spvNotif = ImsNotification::where('document_request_id', $docRequest->id)
            ->where('target_user_id', $plottedSpv->id)
            ->firstOrFail();
        $this->assertFalse($spvNotif->is_read);

        // Another user cannot mark SPV notification as read (403)
        $this->actingAs($outsider)
            ->post(route('ims.notifications.read', $spvNotif))
            ->assertStatus(403);

        // SPV returns for Revision -> requester gets unread Requester notif
        $this->actingAs($plottedSpv)
            ->post(route('ims.document-control.approve', $docRequest), [
                'action' => 'Revision',
                'remarks' => 'Perbaiki header lampiran',
            ])
            ->assertRedirect();

        $reqNotif = ImsNotification::where('document_request_id', $docRequest->id)
            ->where('target_user_id', $requester->id)
            ->where('target_role', 'Requester')
            ->firstOrFail();
        $this->assertFalse($reqNotif->is_read);

        // Outsider calling markAllNotificationsRead must NOT mark requester's notif as read
        $this->actingAs($outsider)->post(route('ims.notifications.read-all'))->assertRedirect();
        $this->assertFalse($reqNotif->fresh()->is_read);

        // Requester submits revision -> requester's notif auto-read, SPV gets new unread notif
        $this->actingAs($requester)->post(route('ims.document-control.resubmit', $docRequest), [
            'doc_number' => $docNumber,
            'doc_title' => 'Form Revisi OK',
            'detail_before' => '-',
            'detail_after' => 'Sudah diperbaiki sesuai catatan SPV',
        ])->assertRedirect();

        $this->assertTrue($reqNotif->fresh()->is_read);
        $this->assertEquals(1, ImsNotification::where('document_request_id', $docRequest->id)
            ->where('target_user_id', $plottedSpv->id)
            ->where('is_read', false)
            ->count());

        // Both Main-BAS topbar and IMS topbar display Notifications, Hapus semua, and show the unread alert to plotted SPV
        $this->actingAs($plottedSpv)
            ->get(route('dashboard.index'))
            ->assertStatus(200)
            ->assertSee('Notifications')
            ->assertSee('Hapus semua')
            ->assertSee($docRequest->req_number);

        $this->actingAs($plottedSpv)
            ->get(route('ims.dashboard'))
            ->assertStatus(200)
            ->assertSee('Notifications')
            ->assertSee('Hapus semua')
            ->assertSee($docRequest->req_number);

        // Unified notification feed includes delete_url and ims_total_count
        $this->actingAs($plottedSpv)
            ->getJson(route('notifications.all'))
            ->assertStatus(200)
            ->assertJsonFragment(['delete_url' => route('ims.notifications.destroy', $spvNotif)])
            ->assertJsonStructure(['success', 'unread_count', 'ims_unread_count', 'ims_total_count', 'data']);

        // Outsider cannot delete another user's notification (403)
        $this->actingAs($outsider)
            ->delete(route('ims.notifications.destroy', $spvNotif))
            ->assertStatus(403);
        $this->assertNotNull(ImsNotification::find($spvNotif->id));

        // Owner deletes a single notification by id & target_user_id
        $this->actingAs($plottedSpv)
            ->deleteJson(route('ims.notifications.destroy', $spvNotif))
            ->assertStatus(200)
            ->assertJson(['success' => true]);
        $this->assertNull(ImsNotification::find($spvNotif->id));

        // Owner deletes all their remaining notifications; requester's notification remains intact
        $this->actingAs($plottedSpv)
            ->deleteJson(route('ims.notifications.destroy-all'))
            ->assertStatus(200)
            ->assertJson(['success' => true]);
        $this->assertEquals(0, ImsNotification::forUser($plottedSpv)->count());
        $this->assertNotNull(ImsNotification::find($reqNotif->id));
    }

    public function test_rfd_pdf_template_renders_official_layout_with_logo_and_status_stickers(): void
    {
        Storage::fake('public');

        $requester = $this->makeUser(['departemen' => 'Engineering', 'bagian' => 'Technical', 'jabatan' => 'staff']);
        $spv = $this->makeUser(['nama_lengkap' => 'Spv Satu', 'departemen' => 'Engineering', 'bagian' => 'Technical', 'jabatan' => 'supervisor']);
        $dh = $this->makeUser(['nama_lengkap' => 'Dh Dua', 'departemen' => 'Engineering', 'bagian' => 'Manufacturing', 'jabatan' => 'dept_head']);
        $dc = $this->makeUser(['nama_lengkap' => 'Dc Tiga', 'departemen' => 'IMS', 'bagian' => 'Quality', 'jabatan' => 'dc_center']);

        // 1. Completed document -> approved.png + CONTROLLED DOCUMENT
        $completedNum = 'SOP-EUT-' . random_int(10, 99);
        $this->actingAs($requester)->post(route('ims.document-control.store'), $this->validPayload([
            'type_of_doc' => 'Form Digital',
            'dept' => 'Engineering',
            'div' => 'Technical',
            'doc_number' => $completedNum,
            'doc_title' => 'Prosedur Pengoperasian dan Perawatan',
        ]));

        $completedReq = ImsDocumentRequest::where('doc_number', $completedNum)->firstOrFail();
        $this->actingAs($spv)->post(route('ims.document-control.approve', $completedReq), ['action' => 'Approved'])->assertRedirect();
        $this->actingAs($dh)->post(route('ims.document-control.approve', $completedReq), ['action' => 'Approved'])->assertRedirect();

        // While still in approval (before DC Center approves), no Controlled/Draft stamp should appear
        $completedReq->refresh();
        $completedReq->load(['user', 'masterDocument', 'approvalSteps.approver']);
        $inProgressHtml = view('ims.pdf.rfd', [
            'documentRequest' => $completedReq,
            'departments' => ['Engineering', 'Warehouse', 'Production', 'IMS'],
        ])->render();
        $this->assertStringNotContainsString('CONTROLLED DOCUMENT', $inProgressHtml);
        $this->assertStringNotContainsString('DRAFT / UNCONTROLLED', $inProgressHtml);
        $this->assertStringNotContainsString('REJECTED DOCUMENT', $inProgressHtml);

        // Once DC Center approves with issue_date, status becomes Completed and CONTROLLED DOCUMENT appears
        $this->actingAs($dc)->post(route('ims.document-control.approve', $completedReq), [
            'action' => 'Approved',
            'issue_date' => '2026-10-14',
        ])->assertRedirect();

        $completedReq->refresh();
        $this->assertEquals('Completed', $completedReq->status);
        $completedReq->load(['user', 'masterDocument', 'approvalSteps.approver']);
        $completedHtml = view('ims.pdf.rfd', [
            'documentRequest' => $completedReq,
            'departments' => ['Engineering', 'Warehouse', 'Production', 'IMS'],
        ])->render();

        $this->assertStringContainsString('14/10/2026', $completedHtml);

        $this->assertStringContainsString('logo.png', $completedHtml);
        $this->assertStringContainsString('approved.png', $completedHtml);
        $this->assertStringContainsString('PENGESAHAN', $completedHtml);
        $this->assertStringContainsString('DISUSUN OLEH', $completedHtml);
        $this->assertStringContainsString('DIPERIKSA OLEH', $completedHtml);
        $this->assertStringContainsString('DISAHKAN OLEH', $completedHtml);
        $this->assertStringContainsString('DAFTAR DISTRIBUSI', $completedHtml);
        $this->assertStringContainsString('CONTROLLED DOCUMENT', $completedHtml);
        $this->assertStringContainsString('PROSEDUR PENGOPERASIAN DAN PERAWATAN', $completedHtml);
        $this->assertStringContainsString('Spv Satu', $completedHtml);
        $this->assertStringContainsString('Supervisor Engineering', $completedHtml);
        $this->assertStringContainsString($completedReq->approvalSteps->first()->acted_at->format('H:i'), $completedHtml);
        $this->assertStringNotContainsString('JABATAN', $completedHtml);
        $this->assertStringNotContainsString('<td class="sign-label">NAMA</td>', $completedHtml);

        // Generate via GenerateRfdPdfJob (worker) -> stores ims/rfd/{req_number}.pdf
        $completedRfdPath = "ims/rfd/{$completedReq->req_number}.pdf";
        (new \App\Jobs\GenerateRfdPdfJob($completedReq->id))->handle(app(\App\Services\IMS\DocumentControlService::class));
        Storage::disk('public')->assertExists($completedRfdPath);

        $pdfCompleted = $this->actingAs($dc)->get(route('ims.document-control.pdf', $completedReq));
        $pdfCompleted->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', (string) file_get_contents($pdfCompleted->baseResponse->getFile()->getPathname()));

        // Deleting stored RFD PDF triggers automatic lazy regeneration on exportPdf
        Storage::disk('public')->delete($completedRfdPath);
        Storage::disk('public')->assertMissing($completedRfdPath);
        $pdfRegen = $this->actingAs($dc)->get(route('ims.document-control.pdf', $completedReq));
        $pdfRegen->assertStatus(200);
        Storage::disk('public')->assertExists($completedRfdPath);

        // 2. Rejected document -> rejected.png + REJECTED DOCUMENT
        $rejectedNum = 'SOP-REJ-' . random_int(10, 99);
        $this->actingAs($requester)->post(route('ims.document-control.store'), $this->validPayload([
            'type_of_doc' => 'Form Digital',
            'dept' => 'Engineering',
            'div' => 'Technical',
            'doc_number' => $rejectedNum,
            'doc_title' => 'Dokumen Uji Ditolak',
        ]));

        $rejectedReq = ImsDocumentRequest::where('doc_number', $rejectedNum)->firstOrFail();
        $this->actingAs($spv)->post(route('ims.document-control.approve', $rejectedReq), [
            'action' => 'Rejected',
            'remarks' => 'Format tidak sesuai',
        ])->assertRedirect();

        $rejectedReq->refresh();
        $this->assertEquals('Rejected', $rejectedReq->status);
        $rejectedReq->load(['user', 'masterDocument', 'approvalSteps.approver']);
        $rejectedHtml = view('ims.pdf.rfd', [
            'documentRequest' => $rejectedReq,
            'departments' => ['Engineering', 'Warehouse', 'IMS'],
        ])->render();

        $this->assertStringContainsString('rejected.png', $rejectedHtml);
        $this->assertStringContainsString('REJECTED DOCUMENT', $rejectedHtml);

        $pdfRejected = $this->actingAs($dc)->get(route('ims.document-control.pdf', $rejectedReq));
        $pdfRejected->assertStatus(200);
        Storage::disk('public')->assertExists("ims/rfd/{$rejectedReq->req_number}.pdf");
        $this->assertStringStartsWith('%PDF-', (string) file_get_contents($pdfRejected->baseResponse->getFile()->getPathname()));
    }

    public function test_detail_view_provides_inline_pdf_review_and_optional_download_headers(): void
    {
        Storage::fake('public');

        $requester = $this->makeUser(['departemen' => 'Engineering', 'bagian' => 'Technical', 'jabatan' => 'staff']);
        $spv = $this->makeUser(['departemen' => 'Engineering', 'bagian' => 'Technical', 'jabatan' => 'supervisor']);

        $this->actingAs($requester)->post(route('ims.document-control.store'), $this->validPayload([
            'type_of_doc' => 'Form Digital',
            'dept' => 'Engineering',
            'div' => 'Technical',
        ]));

        $docRequest = ImsDocumentRequest::latest('id')->firstOrFail();

        $showResp = $this->actingAs($spv)->get(route('ims.document-control.show', $docRequest));
        $showResp->assertStatus(200);
        $showResp->assertSee('Review Dokumen PDF');
        $showResp->assertSee('inlinePdfFrame', false);
        $showResp->assertSee('pdfReviewModal', false);
        $showResp->assertSee('Review PDF');
        $showResp->assertSee('Unduh Lampiran');

        $inlineResp = $this->actingAs($spv)->get(route('ims.document-control.download', $docRequest));
        $inlineResp->assertStatus(200);
        $this->assertStringStartsWith('inline;', (string) $inlineResp->headers->get('content-disposition'));

        $attachResp = $this->actingAs($spv)->get(route('ims.document-control.download', [$docRequest, 'download' => 1]));
        $attachResp->assertStatus(200);
        $this->assertStringStartsWith('attachment;', (string) $attachResp->headers->get('content-disposition'));
    }

    public function test_third_revision_across_steps_auto_rejects_request(): void
    {
        Storage::fake('public');

        $requester = $this->makeUser(['departemen' => 'Engineering', 'bagian' => 'Technical', 'jabatan' => 'staff']);
        $spv = $this->makeUser(['departemen' => 'Engineering', 'bagian' => 'Technical', 'jabatan' => 'supervisor']);
        $dh = $this->makeUser(['departemen' => 'Engineering', 'bagian' => 'Manufacturing', 'jabatan' => 'dept_head']);

        $docNum = 'FRM-REV2-' . random_int(100, 999);
        $this->actingAs($requester)->post(route('ims.document-control.store'), $this->validPayload([
            'type_of_doc' => 'Form Digital',
            'dept' => 'Engineering',
            'div' => 'Technical',
            'doc_number' => $docNum,
        ]));

        $docRequest = ImsDocumentRequest::where('doc_number', $docNum)->firstOrFail();

        // Revision 1 by SPV -> Revision (revision_count = 1) -> Resubmit OK
        $this->actingAs($spv)->post(route('ims.document-control.approve', $docRequest), [
            'action' => 'Revision',
            'remarks' => 'Revisi pertama oleh SPV',
        ])->assertRedirect();

        $docRequest->refresh();
        $this->assertEquals('Revision', $docRequest->status);
        $this->assertEquals(1, $docRequest->revision_count);

        $this->actingAs($requester)->post(route('ims.document-control.resubmit', $docRequest), [
            'doc_number' => $docNum,
            'doc_title' => 'Revisi 1',
            'detail_before' => '-',
            'detail_after' => 'Perbaikan ke-1',
        ])->assertRedirect();

        $docRequest->refresh();
        $this->assertEquals('Pending', $docRequest->status);

        // SPV approves -> moves to DH
        $this->actingAs($spv)->post(route('ims.document-control.approve', $docRequest), [
            'action' => 'Approved',
        ])->assertRedirect();

        $docRequest->refresh();
        $this->assertEquals('DH', $docRequest->current_step_role);

        // Revision 2 by DH (combined count across steps = 2) -> Revision -> Resubmit OK
        $this->actingAs($dh)->post(route('ims.document-control.approve', $docRequest), [
            'action' => 'Revision',
            'remarks' => 'Revisi kedua oleh DH',
        ])->assertRedirect();

        $docRequest->refresh();
        $this->assertEquals('Revision', $docRequest->status);
        $this->assertEquals(2, $docRequest->revision_count);

        // Resubmit page shows final revision warning
        $this->actingAs($requester)->get(route('ims.document-control.show', $docRequest))
            ->assertStatus(200)
            ->assertSee('Revisi ke-2 dari 2');

        $this->actingAs($requester)->post(route('ims.document-control.resubmit', $docRequest), [
            'doc_number' => $docNum,
            'doc_title' => 'Revisi 2',
            'detail_before' => '-',
            'detail_after' => 'Perbaikan ke-2',
        ])->assertRedirect();

        $docRequest->refresh();
        $this->assertEquals('In Progress', $docRequest->status);
        $this->assertEquals('DH', $docRequest->current_step_role);

        // DH detail page warns that next Revision will auto-reject
        $this->actingAs($dh)->get(route('ims.document-control.show', $docRequest))
            ->assertStatus(200)
            ->assertSee('otomatis mengubah status pengajuan menjadi');

        // Revision 3 by DH -> exceeds max 2x -> Auto-Rejected
        $thirdRevResp = $this->actingAs($dh)->postJson(route('ims.document-control.approve', $docRequest), [
            'action' => 'Revision',
            'remarks' => 'Masih tidak sesuai standar',
        ]);
        $thirdRevResp->assertStatus(200)
            ->assertJson(['success' => true]);
        $this->assertStringContainsString('otomatis ditolak', (string) $thirdRevResp->json('message'));

        $docRequest->refresh();
        $this->assertEquals('Rejected', $docRequest->status);
        $this->assertNull($docRequest->current_step_role);
        $this->assertEquals(3, $docRequest->revision_count);

        $dhStep = $docRequest->approvalSteps()->where('approver_role', 'DH')->firstOrFail();
        $this->assertEquals('Rejected', $dhStep->status);
        $this->assertStringContainsString('[Auto-Rejected: batas maksimal revisi (2x) tercapai]', (string) $dhStep->remarks);

        // Requester receives auto-reject notification
        $this->assertDatabaseHas('ims_notifications', [
            'document_request_id' => $docRequest->id,
            'target_user_id' => $requester->id,
            'target_role' => 'Requester',
            'title' => "{$docRequest->req_number}: Auto-Rejected (Batas Revisi Tercapai)",
        ]);

        // Subsequent resubmit is blocked (403)
        $this->actingAs($requester)->post(route('ims.document-control.resubmit', $docRequest), [
            'doc_number' => $docNum,
            'doc_title' => 'Coba Resubmit Lagi',
            'detail_before' => '-',
            'detail_after' => 'Tidak boleh',
        ])->assertStatus(403);
    }

    public function test_dc_center_can_revise_or_reject_without_issue_date(): void
    {
        Storage::fake('public');

        $requester = $this->makeUser(['departemen' => 'Engineering', 'bagian' => 'Technical', 'jabatan' => 'staff']);
        $spv = $this->makeUser(['departemen' => 'Engineering', 'bagian' => 'Technical', 'jabatan' => 'supervisor']);
        $dh = $this->makeUser(['departemen' => 'Engineering', 'bagian' => 'Manufacturing', 'jabatan' => 'dept_head']);
        $dc = $this->makeUser(['departemen' => 'IMS', 'bagian' => 'Quality', 'jabatan' => 'dc_center']);

        $this->actingAs($requester)->post(route('ims.document-control.store'), $this->validPayload([
            'type_of_doc' => 'Form Digital',
            'dept' => 'Engineering',
            'div' => 'Technical',
        ]));

        $docRequest = ImsDocumentRequest::latest('id')->firstOrFail();
        $this->actingAs($spv)->post(route('ims.document-control.approve', $docRequest), ['action' => 'Approved'])->assertRedirect();
        $this->actingAs($dh)->post(route('ims.document-control.approve', $docRequest), ['action' => 'Approved'])->assertRedirect();

        // Revision by DC Center succeeds without issue_date
        $this->actingAs($dc)->postJson(route('ims.document-control.approve', $docRequest), [
            'action' => 'Revision',
            'remarks' => 'Perbaiki header lampiran',
        ])->assertStatus(200)->assertJson(['success' => true]);
        $this->assertEquals('Revision', $docRequest->fresh()->status);

        $this->actingAs($requester)->post(route('ims.document-control.resubmit', $docRequest), [
            'doc_number' => $docRequest->doc_number,
            'doc_title' => $docRequest->doc_title,
            'detail_before' => $docRequest->detail_before,
            'detail_after' => 'Header diperbaiki',
        ])->assertRedirect();

        // Rejected by DC Center also succeeds without issue_date
        $this->actingAs($dc)->postJson(route('ims.document-control.approve', $docRequest), [
            'action' => 'Rejected',
            'remarks' => 'Ditolak DC Center',
        ])->assertStatus(200)->assertJson(['success' => true]);
        $this->assertEquals('Rejected', $docRequest->fresh()->status);
    }
}
