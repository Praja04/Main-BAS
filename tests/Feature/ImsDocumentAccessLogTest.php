<?php

namespace Tests\Feature;

use App\Models\IMS\ImsArchiveDocument;
use App\Models\IMS\ImsDocumentAccessLog;
use App\Models\IMS\ImsDocumentRequest;
use App\Models\IMS\ImsExternalDocument;
use App\Models\IMS\ImsMasterDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImsDocumentAccessLogTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeMinimalPdfBytes(): string
    {
        return "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n";
    }

    protected function makeUser(string $role, string $jabatan = 'staff', string $dept = 'Engineering'): User
    {
        return User::create([
            'username' => 'usr_' . uniqid(),
            'email' => 'usr_' . uniqid() . '@example.com',
            'password' => Hash::make('password123'),
            'nama_lengkap' => 'User ' . strtoupper($jabatan),
            'nik' => random_int(10000000, 99999999),
            'role' => $role,
            'departemen' => $dept,
            'bagian' => $dept,
            'jabatan' => $jabatan,
            'is_active' => true,
        ]);
    }

    public function test_mlod_view_and_download_are_logged_and_counts_returned_in_data(): void
    {
        Storage::fake('public');

        $regular = $this->makeUser('user', 'staff', 'Production');
        $dc = $this->makeUser('user', 'dc_center', 'IMS');

        $pdfPathInt = 'ims/mlod/internal/test-log.pdf';
        $pdfPathExt = 'ims/mlod/external/test-ext.pdf';
        $pdfPathArc = 'ims/mlod/archive/test-arc.pdf';
        Storage::disk('public')->put($pdfPathInt, $this->makeMinimalPdfBytes());
        Storage::disk('public')->put($pdfPathExt, $this->makeMinimalPdfBytes());
        Storage::disk('public')->put($pdfPathArc, $this->makeMinimalPdfBytes());

        $internal = ImsMasterDocument::create([
            'doc_number' => 'SOP/LOG/' . uniqid(),
            'doc_title' => 'SOP Access Log',
            'type_of_doc' => 'SOP',
            'dept' => 'Engineering',
            'div' => 'Manufacturing',
            'revision_number' => 0,
            'status' => 'Aktif',
            'file_path' => $pdfPathInt,
            'original_file_name' => 'SOP-LOG.pdf',
        ]);

        $external = ImsExternalDocument::create([
            'year_of_issue' => 2026,
            'doc_title' => 'External Log ' . uniqid(),
            'source' => 'BPOM',
            'status' => 'Aktif',
            'file_path' => $pdfPathExt,
            'original_file_name' => 'EXT-LOG.pdf',
            'created_by' => $dc->id,
            'updated_by' => $dc->id,
        ]);

        $archive = ImsArchiveDocument::create([
            'year' => 2025,
            'doc_title' => 'Archive Log ' . uniqid(),
            'source' => 'ISO',
            'status' => 'Tersimpan',
            'file_path' => $pdfPathArc,
            'original_file_name' => 'ARC-LOG.pdf',
            'created_by' => $dc->id,
            'updated_by' => $dc->id,
        ]);

        // Regular user views & downloads internal, external, archive
        $this->actingAs($regular)->get(route('ims.document-control.mlod.internal.view', $internal))->assertOk();
        $this->actingAs($regular)->get(route('ims.document-control.mlod.internal.download', $internal))->assertOk();

        $this->actingAs($regular)->get(route('ims.document-control.mlod.external.download', $external))->assertOk();
        $this->actingAs($regular)->get(route('ims.document-control.mlod.external.download', ['document' => $external, 'download' => 1]))->assertOk();

        $this->actingAs($regular)->get(route('ims.document-control.mlod.archive.download', $archive))->assertOk();
        $this->actingAs($regular)->get(route('ims.document-control.mlod.archive.download', ['document' => $archive, 'download' => 1]))->assertOk();

        $this->assertDatabaseHas('ims_document_access_logs', [
            'document_type' => 'mlod_internal',
            'document_id' => $internal->id,
            'action' => 'view',
            'user_id' => $regular->id,
            'user_nik' => (string) $regular->nik,
        ]);
        $this->assertDatabaseHas('ims_document_access_logs', [
            'document_type' => 'mlod_internal',
            'document_id' => $internal->id,
            'action' => 'download',
            'user_id' => $regular->id,
        ]);

        // Counts appear in mlod.data; access_logs_url only exposed to DC Center/Admin
        $regularData = $this->actingAs($regular)->getJson(route('ims.document-control.mlod.data', ['tab' => 'internal']));
        $regularData->assertOk();
        $regRow = collect($regularData->json('data'))->firstWhere('id', $internal->id);
        $this->assertSame(1, $regRow['view_count']);
        $this->assertSame(1, $regRow['download_count']);
        $this->assertNull($regRow['access_logs_url']);

        $dcData = $this->actingAs($dc)->getJson(route('ims.document-control.mlod.data', ['tab' => 'internal']));
        $dcData->assertOk();
        $dcRow = collect($dcData->json('data'))->firstWhere('id', $internal->id);
        $this->assertNotNull($dcRow['access_logs_url']);

        // Regular user forbidden from viewing detailed historical logs; DC Center allowed
        $this->actingAs($regular)
            ->getJson(route('ims.document-control.mlod.access-logs', ['type' => 'internal', 'id' => $internal->id]))
            ->assertForbidden();

        $logsResp = $this->actingAs($dc)
            ->getJson(route('ims.document-control.mlod.access-logs', ['type' => 'internal', 'id' => $internal->id]));
        $logsResp->assertOk()
            ->assertJsonPath('summary.views', 1)
            ->assertJsonPath('summary.downloads', 1);
        $this->assertCount(2, $logsResp->json('logs'));
    }

    public function test_rfd_attachment_and_form_access_logs_and_permissions(): void
    {
        Storage::fake('public');

        $regular = $this->makeUser('user', 'staff', 'Engineering');
        $admin = $this->makeUser('admin', 'admin', 'IMS');

        $attPath = 'ims/documents/RFD-LOG-001.pdf';
        $rfdPath = 'ims/rfd/RFD-LOG-001.pdf';
        Storage::disk('public')->put($attPath, $this->makeMinimalPdfBytes());
        Storage::disk('public')->put($rfdPath, $this->makeMinimalPdfBytes());

        $docReq = ImsDocumentRequest::create([
            'req_number' => 'RFD-LOG-' . uniqid(),
            'request_date' => now()->toDateString(),
            'user_id' => $regular->id,
            'requester_name' => $regular->nama_lengkap,
            'dept' => 'Engineering',
            'div' => 'Manufacturing',
            'type_of_req' => 'New Doc.',
            'type_of_doc' => 'SOP',
            'doc_number' => 'SOP/RFD/' . uniqid(),
            'doc_title' => 'RFD Access Log Test',
            'detail_before' => '-',
            'detail_after' => 'Baru',
            'file_path' => $attPath,
            'original_file_name' => 'RFD-ATT.pdf',
            'current_step_order' => 1,
            'current_step_role' => 'DC Center',
            'status' => 'Pending',
            'revision_count' => 0,
        ]);

        // Pre-seed stored RFD PDF path matching DocumentControlService::getRfdPdfPath()
        $expectedRfdPath = 'ims/rfd/' . preg_replace('/[^A-Za-z0-9._-]/', '-', $docReq->req_number) . '.pdf';
        Storage::disk('public')->put($expectedRfdPath, $this->makeMinimalPdfBytes());

        // View & download attachment + RFD form
        $this->actingAs($regular)->get(route('ims.document-control.download', $docReq))->assertOk();
        $this->actingAs($regular)->get(route('ims.document-control.download', [$docReq, 'download' => 1]))->assertOk();
        $this->actingAs($regular)->get(route('ims.document-control.pdf', $docReq))->assertOk();
        $this->actingAs($regular)->get(route('ims.document-control.pdf', [$docReq, 'download' => 1]))->assertOk();

        $this->assertSame(2, ImsDocumentAccessLog::where('document_id', $docReq->id)->where('action', 'view')->count());
        $this->assertSame(2, ImsDocumentAccessLog::where('document_id', $docReq->id)->where('action', 'download')->count());

        // Regular user forbidden from access-logs endpoint; Admin allowed
        $this->actingAs($regular)
            ->getJson(route('ims.document-control.access-logs', $docReq))
            ->assertForbidden();

        $this->actingAs($admin)
            ->getJson(route('ims.document-control.access-logs', $docReq))
            ->assertOk()
            ->assertJsonPath('summary.views', 2)
            ->assertJsonPath('summary.downloads', 2);
    }
}
