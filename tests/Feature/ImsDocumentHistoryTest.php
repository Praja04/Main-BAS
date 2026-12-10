<?php

namespace Tests\Feature;

use App\Models\ApprovalWorkflow;
use App\Models\IMS\ImsDocumentHistory;
use App\Models\IMS\ImsDocumentRequest;
use App\Models\IMS\ImsMasterDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImsDocumentHistoryTest extends TestCase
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
            'username' => 'hist_' . uniqid(),
            'nama_lengkap' => 'History Test User',
            'email' => uniqid('h_') . '@bas.test',
            'password' => bcrypt('password'),
            'jabatan' => 'staff',
            'role' => 'user',
            'departemen' => 'Engineering',
            'bagian' => 'Technical',
            'nik' => random_int(100000, 999999),
        ], $overrides));
    }

    public function test_rfd_issue_and_next_year_revision_tracks_full_history_and_preserves_old_pdf(): void
    {
        Storage::fake('public');

        $requester = $this->makeUser(['nama_lengkap' => 'Budi Pemohon', 'departemen' => 'Engineering', 'bagian' => 'Technical', 'jabatan' => 'staff']);
        $spv = $this->makeUser(['nama_lengkap' => 'Siti SPV', 'departemen' => 'Engineering', 'bagian' => 'Technical', 'jabatan' => 'supervisor']);
        $dh = $this->makeUser(['nama_lengkap' => 'Edy DH', 'departemen' => 'Engineering', 'bagian' => 'Manufacturing', 'jabatan' => 'dept_head']);
        $dc = $this->makeUser(['nama_lengkap' => 'Danti DC', 'departemen' => 'IMS', 'bagian' => 'Quality', 'jabatan' => 'dc_center']);
        $viewer = $this->makeUser(['nama_lengkap' => 'User Biasa', 'departemen' => 'Production', 'bagian' => 'Process', 'jabatan' => 'staff']);

        $docNum = 'SOP/HIST/' . random_int(100, 999);

        // 1. Year 1: New Doc. submitted & approved (Rev. 0)
        $this->actingAs($requester)->post(route('ims.document-control.store'), [
            'request_date' => now()->toDateString(),
            'requester_name' => 'Budi Pemohon',
            'dept' => 'Engineering',
            'div' => 'Technical',
            'type_of_req' => 'New Doc.',
            'type_of_doc' => 'Form Digital',
            'doc_number' => $docNum,
            'doc_title' => 'Prosedur Kalibrasi Rev 0',
            'detail_before' => '-',
            'detail_after' => 'Penerbitan awal dokumen',
            'file_upload' => UploadedFile::fake()->create('kalibrasi-rev0.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $rfd0 = ImsDocumentRequest::where('doc_number', $docNum)->firstOrFail();
        $this->actingAs($spv)->post(route('ims.document-control.approve', $rfd0), ['action' => 'Approved'])->assertRedirect();
        $this->actingAs($dh)->post(route('ims.document-control.approve', $rfd0), ['action' => 'Approved'])->assertRedirect();
        $this->actingAs($dc)->post(route('ims.document-control.approve', $rfd0), [
            'action' => 'Approved',
            'issue_date' => '2026-12-10',
        ])->assertRedirect();

        $rfd0->refresh();
        $mlod = ImsMasterDocument::where('doc_number', $docNum)->firstOrFail();
        $this->assertEquals(0, $mlod->revision_number);
        $this->assertEquals('2026-12-10', $mlod->issue_date?->toDateString());

        $historyRev0 = ImsDocumentHistory::where('master_document_id', $mlod->id)
            ->where('event_type', 'Issued')
            ->firstOrFail();
        $this->assertEquals('RFD', $historyRev0->source);
        $this->assertEquals(0, $historyRev0->revision_number);
        $this->assertEquals('2026-12-10', $historyRev0->issue_date?->toDateString());
        $this->assertEquals($rfd0->id, $historyRev0->document_request_id);

        // 2. Next year: Revise (Rev. 1) submitted & approved with new PDF
        $this->actingAs($requester)->post(route('ims.document-control.store'), [
            'request_date' => now()->toDateString(),
            'requester_name' => 'Budi Pemohon',
            'dept' => 'Engineering',
            'div' => 'Technical',
            'type_of_req' => 'Revise',
            'revision_number' => 1,
            'type_of_doc' => 'Form Digital',
            'master_document_id' => $mlod->id,
            'doc_number' => $docNum,
            'doc_title' => 'Prosedur Kalibrasi Rev 1',
            'detail_before' => 'Toleransi 5%',
            'detail_after' => 'Toleransi diperketat menjadi 2%',
            'file_upload' => UploadedFile::fake()->create('kalibrasi-rev1.pdf', 120, 'application/pdf'),
        ])->assertRedirect();

        $rfd1 = ImsDocumentRequest::where('doc_number', $docNum)->where('id', '!=', $rfd0->id)->firstOrFail();
        $this->actingAs($spv)->post(route('ims.document-control.approve', $rfd1), ['action' => 'Approved'])->assertRedirect();
        $this->actingAs($dh)->post(route('ims.document-control.approve', $rfd1), ['action' => 'Approved'])->assertRedirect();
        $this->actingAs($dc)->post(route('ims.document-control.approve', $rfd1), [
            'action' => 'Approved',
            'issue_date' => '2026-12-10',
        ])->assertRedirect();

        $mlod->refresh();
        $this->assertEquals(1, $mlod->revision_number);
        $this->assertEquals('Prosedur Kalibrasi Rev 1', $mlod->doc_title);

        $histories = ImsDocumentHistory::where('master_document_id', $mlod->id)
            ->orderByDesc('id')
            ->get();
        $this->assertCount(2, $histories);

        $historyRev1 = $histories->first();
        $this->assertEquals('Revised', $historyRev1->event_type);
        $this->assertEquals(1, $historyRev1->revision_number);
        $this->assertEquals('Toleransi 5%', $historyRev1->detail_before);
        $this->assertEquals('Toleransi diperketat menjadi 2%', $historyRev1->detail_after);
        $this->assertNotEmpty($historyRev1->changes);

        // Both old Rev. 0 PDF and new Rev. 1 PDF are preserved on disk
        Storage::disk('public')->assertExists($historyRev0->file_path);
        Storage::disk('public')->assertExists($historyRev1->file_path);
        $this->assertNotEquals($historyRev0->file_path, $historyRev1->file_path);

        // Read-only user can view MLOD History JSON + view & download both historical PDFs
        $histJson = $this->actingAs($viewer)
            ->getJson(route('ims.document-control.mlod.internal.history', $mlod))
            ->assertStatus(200)
            ->assertJsonStructure([
                'document' => ['id', 'doc_number', 'doc_title', 'revision_number'],
                'history',
            ])
            ->json();

        $this->assertCount(2, $histJson['history']);
        $this->actingAs($viewer)->get(route('ims.document-control.mlod.internal.history.view', $historyRev0))->assertStatus(200);
        $this->actingAs($viewer)->get(route('ims.document-control.mlod.internal.history.download', $historyRev0))->assertStatus(200);
        $this->actingAs($viewer)->get(route('ims.document-control.mlod.internal.history.view', $historyRev1))->assertStatus(200);
        $this->actingAs($viewer)->get(route('ims.document-control.mlod.internal.history.download', $historyRev1))->assertStatus(200);

        // RFD detail page shows Riwayat Perubahan Dokumen timeline with both revisions
        $this->actingAs($viewer)
            ->get(route('ims.document-control.show', $rfd1))
            ->assertStatus(200)
            ->assertSee('Riwayat Perubahan Dokumen (History Log)')
            ->assertSee('2 Riwayat')
            ->assertSee($rfd0->req_number);
    }

    public function test_manual_mlod_crud_import_and_bulk_upload_record_audit_history_and_preserve_files(): void
    {
        Storage::fake('public');

        $imsUser = $this->makeUser(['nama_lengkap' => 'IMS Staff', 'departemen' => 'IMS', 'jabatan' => 'staff', 'role' => 'user']);
        $docNum = 'WIN/MAN/' . random_int(100, 999);

        // 1. Manual Store -> Created
        $this->actingAs($imsUser)->postJson(route('ims.document-control.mlod.internal.store'), [
            'doc_number' => $docNum,
            'doc_title' => 'WI Awal Manual',
            'type_of_doc' => 'WI',
            'dept' => 'Engineering',
            'div' => 'Technical',
            'revision_number' => 0,
            'issue_date' => '2026-01-10',
            'status' => 'Aktif',
            'pic' => 'Andi',
            'file_upload' => UploadedFile::fake()->create('wi-rev0.pdf', 80, 'application/pdf'),
        ])->assertStatus(200)->assertJson(['success' => true]);

        $doc = ImsMasterDocument::where('doc_number', $docNum)->firstOrFail();
        $oldFilePath = $doc->file_path;

        // 2. Manual Update (title, rev, new PDF) -> Updated + diff + old PDF preserved
        $this->actingAs($imsUser)->postJson(route('ims.document-control.mlod.internal.update', $doc), [
            '_method' => 'PUT',
            'doc_number' => $docNum,
            'doc_title' => 'WI Revisi Manual',
            'type_of_doc' => 'WI',
            'dept' => 'Engineering',
            'div' => 'Technical',
            'revision_number' => 1,
            'issue_date' => '2026-01-10',
            'revision_date' => '2026-06-15',
            'status' => 'Aktif',
            'pic' => 'Budi',
            'file_upload' => UploadedFile::fake()->create('wi-rev1.pdf', 90, 'application/pdf'),
        ])->assertStatus(200)->assertJson(['success' => true]);

        Storage::disk('public')->assertExists($oldFilePath);

        // 3. Import CSV -> Imported
        $csv = implode("\n", [
            'Doc. Number,Doc. Title,Type of Doc,Dept,Div,Versi,Issue Date,Revision Date,Usage Status,PIC',
            "{$docNum},WI Via Import,WI,Engineering,Technical,2,2026-01-10,2026-09-01,Aktif,Citra",
        ]);
        $this->actingAs($imsUser)->postJson(route('ims.document-control.mlod.internal.import'), [
            'import_file' => UploadedFile::fake()->createWithContent('update.csv', $csv),
        ])->assertStatus(200)->assertJson(['success' => true]);

        // 4. Bulk Upload PDF -> File Uploaded
        $bulkFileName = str_replace('/', '-', $docNum) . '.pdf';
        $this->actingAs($imsUser)->postJson(route('ims.document-control.mlod.internal.bulk-upload'), [
            'files' => [UploadedFile::fake()->create($bulkFileName, 110, 'application/pdf')],
        ])->assertStatus(200)->assertJson(['success' => true]);

        $doc->refresh();
        $histories = $doc->histories()->get();
        $this->assertCount(4, $histories);
        $this->assertEquals(
            ['File Uploaded', 'Imported', 'Updated', 'Created'],
            $histories->pluck('event_type')->all()
        );

        $updatedEntry = $histories->firstWhere('event_type', 'Updated');
        $this->assertNotNull($updatedEntry);
        $this->assertEquals('WI Awal Manual', $updatedEntry->changes['doc_title']['old']);
        $this->assertEquals('WI Revisi Manual', $updatedEntry->changes['doc_title']['new']);
        $this->assertEquals(0, $updatedEntry->changes['revision_number']['old']);
        $this->assertEquals(1, $updatedEntry->changes['revision_number']['new']);

        // Old Rev. 0 file from Created entry is still downloadable
        $createdEntry = $histories->firstWhere('event_type', 'Created');
        $this->actingAs($imsUser)
            ->get(route('ims.document-control.mlod.internal.history.download', $createdEntry))
            ->assertStatus(200);

        // 5. Destroy MLOD Internal cleans up history records & historical PDFs
        $historyPaths = $histories->pluck('file_path')->filter()->unique()->all();
        $this->actingAs($imsUser)
            ->deleteJson(route('ims.document-control.mlod.internal.destroy', $doc))
            ->assertStatus(200);

        $this->assertEquals(0, ImsDocumentHistory::where('master_document_id', $doc->id)->count());
        foreach ($historyPaths as $path) {
            Storage::disk('public')->assertMissing($path);
        }
    }
}
