<?php

namespace Tests\Feature;

use App\Jobs\SendImsApprovalEmailJob;
use App\Mail\ImsApprovalNotificationMail;
use App\Models\ApprovalWorkflow;
use App\Models\IMS\ImsDocumentRequest;
use App\Models\User;
use App\Services\IMS\DocumentControlService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImsApprovalEmailNotificationTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeUser(array $overrides = []): User
    {
        $suffix = uniqid();

        return User::create(array_merge([
            'username' => 'emuser_' . $suffix,
            'email' => 'emuser_' . $suffix . '@example.com',
            'password' => Hash::make('password123'),
            'nama_lengkap' => 'Email User ' . $suffix,
            'nik' => random_int(10000000, 99999999),
            'role' => 'user',
            'departemen' => 'DEPT_TEST_' . $suffix,
            'bagian' => 'DIV_TEST_' . $suffix,
            'jabatan' => 'Staff',
            'is_active' => true,
        ], $overrides));
    }

    public function test_create_and_process_approval_dispatch_email_jobs_on_emails_queue(): void
    {
        Storage::fake('public');
        Queue::fake();

        $dept = 'TEST_DEPT_' . uniqid();
        $div = 'TEST_DIV_' . uniqid();

        $requester = $this->makeUser([
            'email' => 'requester@example.com',
            'departemen' => $dept,
            'bagian' => $div,
        ]);

        $spvWithEmail = $this->makeUser([
            'email' => 'spv@example.com',
            'departemen' => $dept,
            'bagian' => $div,
            'jabatan' => 'spv',
        ]);

        $spvNoEmail = $this->makeUser([
            'email' => null,
            'departemen' => $dept,
            'bagian' => $div,
            'jabatan' => 'spv',
        ]);

        $dh = $this->makeUser([
            'email' => 'dh@example.com',
            'departemen' => $dept,
            'bagian' => $div,
            'jabatan' => 'dh',
        ]);

        ApprovalWorkflow::create([
            'module' => 'document_control',
            'approval_role' => 'SPV',
            'dept' => $dept,
            'div' => $div,
            'user_id' => $spvWithEmail->id,
            'is_active' => true,
        ]);

        ApprovalWorkflow::create([
            'module' => 'document_control',
            'approval_role' => 'SPV',
            'dept' => $dept,
            'div' => $div,
            'user_id' => $spvNoEmail->id,
            'is_active' => true,
        ]);

        ApprovalWorkflow::create([
            'module' => 'document_control',
            'approval_role' => 'DH',
            'dept' => $dept,
            'div' => $div,
            'user_id' => $dh->id,
            'is_active' => true,
        ]);

        $service = app(DocumentControlService::class);

        $pdf = UploadedFile::fake()->create('test.pdf', 100, 'application/pdf');
        $docRequest = $service->createRequest($requester, [
            'requester_name' => $requester->nama_lengkap,
            'dept' => $dept,
            'div' => $div,
            'type_of_req' => 'New Doc.',
            'type_of_doc' => 'Form Digital', // Flow: SPV -> DH -> DC Center
            'doc_number' => 'FRM/EM/' . uniqid(),
            'doc_title' => 'Form Email Notif Test',
            'detail_before' => '-',
            'detail_after' => 'New Form',
        ], $pdf);

        Queue::assertPushedOn('emails', SendImsApprovalEmailJob::class, function (SendImsApprovalEmailJob $job) use ($spvWithEmail, $docRequest) {
            return $job->userId === $spvWithEmail->id
                && $job->documentRequestId === $docRequest->id
                && $job->targetRole === 'SPV';
        });

        Queue::assertNotPushed(SendImsApprovalEmailJob::class, function (SendImsApprovalEmailJob $job) use ($spvNoEmail) {
            return $job->userId === $spvNoEmail->id;
        });

        // SPV approves -> DH gets notified via email
        $service->processApproval($spvWithEmail, $docRequest->fresh(), 'Approved', 'OK');

        Queue::assertPushedOn('emails', SendImsApprovalEmailJob::class, function (SendImsApprovalEmailJob $job) use ($dh, $docRequest) {
            return $job->userId === $dh->id
                && $job->documentRequestId === $docRequest->id
                && $job->targetRole === 'DH';
        });

        // DH requests Revision -> Requester gets notified via email
        $service->processApproval($dh, $docRequest->fresh(), 'Revision', 'Perbaiki format');

        Queue::assertPushedOn('emails', SendImsApprovalEmailJob::class, function (SendImsApprovalEmailJob $job) use ($requester, $docRequest) {
            return $job->userId === $requester->id
                && $job->documentRequestId === $docRequest->id
                && $job->targetRole === 'Requester'
                && str_contains($job->title, 'Diminta Revisi');
        });

        // Resubmit then Reject -> Requester gets Rejected email
        $docRequest = $service->resubmitRevision($requester, $docRequest->fresh(), [
            'doc_number' => $docRequest->doc_number,
            'doc_title' => $docRequest->doc_title,
            'detail_before' => '-',
            'detail_after' => 'Updated Form',
        ]);

        $service->processApproval($dh, $docRequest->fresh(), 'Rejected', 'Tidak sesuai standar');

        Queue::assertPushedOn('emails', SendImsApprovalEmailJob::class, function (SendImsApprovalEmailJob $job) use ($requester, $docRequest) {
            return $job->userId === $requester->id
                && $job->documentRequestId === $docRequest->id
                && $job->targetRole === 'Requester'
                && str_contains($job->title, 'Ditolak');
        });
    }

    public function test_send_ims_approval_email_job_sends_rendered_mail_and_skips_invalid_email(): void
    {
        Mail::fake();

        $user = $this->makeUser(['email' => 'approver.ims@example.com', 'nama_lengkap' => 'Budi Approver']);
        $noEmailUser = $this->makeUser(['email' => 'invalid-email']);

        $docRequest = ImsDocumentRequest::create([
            'req_number' => 'RFD-EM-' . uniqid(),
            'request_date' => now()->toDateString(),
            'user_id' => $user->id,
            'requester_name' => 'Pemohon Test',
            'dept' => 'Engineering',
            'div' => 'Manufacturing',
            'type_of_req' => 'New Doc.',
            'type_of_doc' => 'SOP',
            'doc_number' => 'SOP/EM/001',
            'doc_title' => 'SOP Pengujian Email Worker',
            'detail_before' => '-',
            'detail_after' => 'Dokumen baru',
            'file_path' => 'ims/documents/dummy.pdf',
            'original_file_name' => 'dummy.pdf',
            'current_step_order' => 1,
            'current_step_role' => 'DH',
            'status' => 'Pending',
        ]);

        $job = new SendImsApprovalEmailJob(
            $user->id,
            $docRequest->id,
            'DH',
            'Menunggu Approval DH: ' . $docRequest->req_number,
            'Dokumen menunggu persetujuan Anda.'
        );
        $job->handle();

        Mail::assertSent(ImsApprovalNotificationMail::class, function (ImsApprovalNotificationMail $mail) use ($user, $docRequest) {
            $html = $mail->render();

            return $mail->hasTo($user->email)
                && str_contains($mail->envelope()->subject, $docRequest->req_number)
                && str_contains($html, $docRequest->req_number)
                && str_contains($html, $docRequest->doc_number)
                && str_contains($html, $docRequest->doc_title)
                && str_contains($html, 'Dokumen menunggu persetujuan Anda.')
                && str_contains($html, route('ims.document-control.show', $docRequest));
        });

        // Invalid/empty email must be skipped cleanly
        Mail::fake();
        (new SendImsApprovalEmailJob(
            $noEmailUser->id,
            $docRequest->id,
            'DH',
            'Test Skip',
            'Should skip'
        ))->handle();

        Mail::assertNothingSent();
    }

    public function test_unauthenticated_click_to_detail_document_redirects_back_after_login(): void
    {
        $user = $this->makeUser(['password' => Hash::make('secret123')]);

        $docRequest = ImsDocumentRequest::create([
            'req_number' => 'RFD-RED-' . uniqid(),
            'request_date' => now()->toDateString(),
            'user_id' => $user->id,
            'requester_name' => $user->nama_lengkap,
            'dept' => 'Engineering',
            'div' => 'Manufacturing',
            'type_of_req' => 'New Doc.',
            'type_of_doc' => 'SOP',
            'doc_number' => 'SOP/RED/001',
            'doc_title' => 'SOP Redirect Test',
            'detail_before' => '-',
            'detail_after' => 'Dokumen baru',
            'file_path' => 'ims/documents/dummy.pdf',
            'original_file_name' => 'dummy.pdf',
            'current_step_order' => 1,
            'current_step_role' => 'DH',
            'status' => 'Pending',
        ]);

        $detailUrl = route('ims.document-control.show', $docRequest);

        $guestResponse = $this->get($detailUrl);
        $guestResponse->assertRedirect(route('login'));

        $loginResponse = $this->postJson(route('login.submit'), [
            'username' => $user->username,
            'password' => 'secret123',
        ]);

        $loginResponse->assertOk()
            ->assertJson([
                'success' => true,
                'redirect' => $detailUrl,
            ]);
    }
}
