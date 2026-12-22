<?php

namespace Tests\Feature;

use App\Models\IMS\ImsDocumentRequest;
use App\Models\IMS\ImsMasterDocument;
use App\Models\User;
use App\Services\OrganizationMasterService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImsNewDocDuplicateValidationTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeUser(): User
    {
        $suffix = uniqid();

        return User::create([
            'username' => 'nduser_' . $suffix,
            'email' => 'nduser_' . $suffix . '@example.com',
            'password' => Hash::make('password123'),
            'nama_lengkap' => 'NewDoc User ' . $suffix,
            'nik' => random_int(10000000, 99999999),
            'role' => 'user',
            'departemen' => 'Engineering',
            'bagian' => 'Manufacturing',
            'jabatan' => 'Staff',
            'is_active' => true,
        ]);
    }

    protected function validOrgPair(): array
    {
        $org = app(OrganizationMasterService::class);
        $dept = $org->getDepartmentNames()[0] ?? 'Engineering';
        $div = $org->getDivisionNames()[0] ?? 'Manufacturing';

        return [$dept, $div];
    }

    public function test_new_doc_rejects_doc_number_already_in_mlod_or_active_rfd(): void
    {
        Storage::fake('public');
        Queue::fake();

        $user = $this->makeUser();
        [$dept, $div] = $this->validOrgPair();

        $mlodDocNumber = 'SOP/MLOD-DUP/' . uniqid();
        ImsMasterDocument::create([
            'doc_number' => $mlodDocNumber,
            'doc_title' => 'Existing MLOD Doc',
            'type_of_doc' => 'SOP',
            'dept' => $dept,
            'div' => $div,
            'revision_number' => 0,
            'status' => 'Aktif',
        ]);

        $activeRfdDocNumber = 'SOP/RFD-DUP/' . uniqid();
        ImsDocumentRequest::create([
            'req_number' => 'RFD-ACT-' . uniqid(),
            'request_date' => now()->toDateString(),
            'user_id' => $user->id,
            'requester_name' => $user->nama_lengkap,
            'dept' => $dept,
            'div' => $div,
            'type_of_req' => 'New Doc.',
            'type_of_doc' => 'SOP',
            'doc_number' => $activeRfdDocNumber,
            'doc_title' => 'Active RFD',
            'detail_before' => '-',
            'detail_after' => 'Baru',
            'file_path' => 'ims/documents/a.pdf',
            'original_file_name' => 'a.pdf',
            'current_step_order' => 1,
            'current_step_role' => 'DH',
            'status' => 'Pending',
        ]);

        // 1. Duplicate against MLOD (case-insensitive)
        $respMlod = $this->actingAs($user)->postJson(route('ims.document-control.store'), [
            'requester_name' => $user->nama_lengkap,
            'dept' => $dept,
            'div' => $div,
            'type_of_req' => 'New Doc.',
            'type_of_doc' => 'SOP',
            'doc_number' => strtolower($mlodDocNumber),
            'doc_title' => 'Attempt Duplicate MLOD',
            'detail_before' => '-',
            'detail_after' => 'Baru',
            'file_upload' => UploadedFile::fake()->create('doc.pdf', 50, 'application/pdf'),
        ]);
        $respMlod->assertStatus(422)->assertJsonValidationErrors(['doc_number']);

        // 2. Duplicate against active RFD
        $respRfd = $this->actingAs($user)->postJson(route('ims.document-control.store'), [
            'requester_name' => $user->nama_lengkap,
            'dept' => $dept,
            'div' => $div,
            'type_of_req' => 'New Doc.',
            'type_of_doc' => 'SOP',
            'doc_number' => $activeRfdDocNumber,
            'doc_title' => 'Attempt Duplicate RFD',
            'detail_before' => '-',
            'detail_after' => 'Baru',
            'file_upload' => UploadedFile::fake()->create('doc.pdf', 50, 'application/pdf'),
        ]);
        $respRfd->assertStatus(422)->assertJsonValidationErrors(['doc_number']);

        // 3. Revise IS allowed when doc_number exists in MLOD
        $respRevise = $this->actingAs($user)->postJson(route('ims.document-control.store'), [
            'requester_name' => $user->nama_lengkap,
            'dept' => $dept,
            'div' => $div,
            'type_of_req' => 'Revise',
            'revision_number' => 1,
            'type_of_doc' => 'SOP',
            'doc_number' => $mlodDocNumber,
            'doc_title' => 'Valid Revise',
            'detail_before' => 'Lama',
            'detail_after' => 'Baru',
            'file_upload' => UploadedFile::fake()->create('doc.pdf', 50, 'application/pdf'),
        ]);
        $respRevise->assertOk()->assertJson(['success' => true]);
    }

    public function test_new_doc_allows_rejected_doc_number_and_resubmit_keeps_own_number(): void
    {
        Storage::fake('public');
        Queue::fake();

        $user = $this->makeUser();
        [$dept, $div] = $this->validOrgPair();

        $rejectedDocNumber = 'SOP/REJ/' . uniqid();
        ImsDocumentRequest::create([
            'req_number' => 'RFD-REJ-' . uniqid(),
            'request_date' => now()->toDateString(),
            'user_id' => $user->id,
            'requester_name' => $user->nama_lengkap,
            'dept' => $dept,
            'div' => $div,
            'type_of_req' => 'New Doc.',
            'type_of_doc' => 'SOP',
            'doc_number' => $rejectedDocNumber,
            'doc_title' => 'Rejected RFD',
            'detail_before' => '-',
            'detail_after' => 'Baru',
            'file_path' => 'ims/documents/r.pdf',
            'original_file_name' => 'r.pdf',
            'current_step_order' => 1,
            'current_step_role' => null,
            'status' => 'Rejected',
        ]);

        // Rejected doc_number can be reused in a fresh New Doc.
        $respOk = $this->actingAs($user)->postJson(route('ims.document-control.store'), [
            'requester_name' => $user->nama_lengkap,
            'dept' => $dept,
            'div' => $div,
            'type_of_req' => 'New Doc.',
            'type_of_doc' => 'SOP',
            'doc_number' => $rejectedDocNumber,
            'doc_title' => 'Re-submitted Fresh New Doc',
            'detail_before' => '-',
            'detail_after' => 'Baru',
            'file_upload' => UploadedFile::fake()->create('doc.pdf', 50, 'application/pdf'),
        ]);
        $respOk->assertOk()->assertJson(['success' => true]);

        // Resubmit in Revision status: keeping own doc_number works, switching to existing MLOD doc_number fails
        $existingMlodNumber = 'SOP/MLOD-RESUB/' . uniqid();
        ImsMasterDocument::create([
            'doc_number' => $existingMlodNumber,
            'doc_title' => 'Existing MLOD',
            'type_of_doc' => 'SOP',
            'dept' => $dept,
            'div' => $div,
            'revision_number' => 0,
            'status' => 'Aktif',
        ]);

        $revisionRequest = ImsDocumentRequest::create([
            'req_number' => 'RFD-REV-' . uniqid(),
            'request_date' => now()->toDateString(),
            'user_id' => $user->id,
            'requester_name' => $user->nama_lengkap,
            'dept' => $dept,
            'div' => $div,
            'type_of_req' => 'New Doc.',
            'type_of_doc' => 'SOP',
            'doc_number' => 'SOP/OWN-REV/' . uniqid(),
            'doc_title' => 'Own Revision Doc',
            'detail_before' => '-',
            'detail_after' => 'Awal',
            'file_path' => 'ims/documents/rev.pdf',
            'original_file_name' => 'rev.pdf',
            'current_step_order' => 1,
            'current_step_role' => 'DH',
            'status' => 'Revision',
            'revision_count' => 1,
        ]);

        $resubmitDup = $this->actingAs($user)->postJson(route('ims.document-control.resubmit', $revisionRequest), [
            'doc_number' => $existingMlodNumber,
            'doc_title' => 'Own Revision Doc',
            'detail_before' => '-',
            'detail_after' => 'Updated',
        ]);
        $resubmitDup->assertStatus(422)->assertJsonValidationErrors(['doc_number']);

        $resubmitOwn = $this->actingAs($user)->postJson(route('ims.document-control.resubmit', $revisionRequest), [
            'doc_number' => $revisionRequest->doc_number,
            'doc_title' => 'Own Revision Doc Updated',
            'detail_before' => '-',
            'detail_after' => 'Updated',
        ]);
        $resubmitOwn->assertOk()->assertJson(['success' => true]);
    }
}
