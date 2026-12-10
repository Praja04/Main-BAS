<?php

namespace Tests\Feature;

use App\Models\ApprovalWorkflow;
use App\Models\IMS\ImsArchiveDocument;
use App\Models\IMS\ImsDocumentApprovalStep;
use App\Models\IMS\ImsDocumentRequest;
use App\Models\IMS\ImsExternalDocument;
use App\Models\IMS\ImsMasterDocument;
use App\Models\IMS\ImsNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImsMlodTest extends TestCase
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
            'username' => 'mlod_' . uniqid(),
            'nama_lengkap' => 'MLOD Test User',
            'email' => uniqid('m_') . '@bas.test',
            'password' => bcrypt('password'),
            'jabatan' => 'staff',
            'role' => 'user',
            'departemen' => 'Engineering',
            'bagian' => 'Process',
            'nik' => random_int(100000, 999999),
        ], $overrides));
    }

    public function test_non_ims_user_can_read_download_and_export_mlod_but_cannot_modify(): void
    {
        Storage::fake('public');
        $regularUser = $this->makeUser(['departemen' => 'Production', 'jabatan' => 'staff', 'role' => 'user']);

        Storage::disk('public')->put('ims/mlod/internal/sample.pdf', '%PDF-1.4 sample internal');
        Storage::disk('public')->put('ims/mlod/external/sample-ext.pdf', '%PDF-1.4 sample external');
        Storage::disk('public')->put('ims/mlod/archive/sample-arc.pdf', '%PDF-1.4 sample archive');

        $internal = ImsMasterDocument::create([
            'doc_number' => 'SOP/TEST/READ/01',
            'doc_title' => 'SOP Read Only Test',
            'type_of_doc' => 'SOP',
            'dept' => 'Production',
            'div' => 'Process',
            'revision_number' => 1,
            'status' => 'Aktif',
            'file_path' => 'ims/mlod/internal/sample.pdf',
            'original_file_name' => 'sample.pdf',
        ]);

        $external = ImsExternalDocument::create([
            'year_of_issue' => 2024,
            'doc_title' => 'ISO Read Only Test',
            'source' => 'ISO',
            'status' => 'Aktif',
            'file_path' => 'ims/mlod/external/sample-ext.pdf',
            'original_file_name' => 'sample-ext.pdf',
        ]);

        $archive = ImsArchiveDocument::create([
            'year' => 2022,
            'doc_title' => 'Archive Read Only Test',
            'source' => 'WRH',
            'status' => 'Tersimpan',
            'file_path' => 'ims/mlod/archive/sample-arc.pdf',
            'original_file_name' => 'sample-arc.pdf',
        ]);

        // 1. Sees MLOD sidebar link
        $dashboardHtml = $this->actingAs($regularUser)
            ->get(route('ims.dashboard'))
            ->assertStatus(200)
            ->getContent();
        $this->assertStringContainsString(route('ims.document-control.mlod.index'), $dashboardHtml);

        // 2. Can access all 3 tabs (with Export PDF visible, management buttons hidden)
        foreach (['internal', 'external', 'archive'] as $tab) {
            $resp = $this->actingAs($regularUser)
                ->get(route('ims.document-control.mlod.index', ['tab' => $tab]))
                ->assertStatus(200);
            $html = $resp->getContent();
            $this->assertStringContainsString('Export PDF', $html);
            $this->assertStringNotContainsString('Add Row', $html);
            $this->assertStringNotContainsString('Import Excel/CSV', $html);
            $this->assertStringNotContainsString('Upload PDF Massal', $html);
            $this->assertStringNotContainsString('Upload Massal', $html);
            $this->assertStringNotContainsString('Upload 1 Row', $html);
        }

        // 3. Can read JSON data on all 3 tabs with can_manage = false & null mutation URLs
        foreach (['internal', 'external', 'archive'] as $tab) {
            $json = $this->actingAs($regularUser)
                ->getJson(route('ims.document-control.mlod.data', $tab))
                ->assertStatus(200)
                ->assertJson(['can_manage' => false])
                ->assertJsonStructure(['data', 'counts' => ['internal', 'external', 'archive'], 'can_manage'])
                ->json();

            $this->assertNotEmpty($json['data']);
            $this->assertNull($json['data'][0]['update_url']);
            $this->assertNull($json['data'][0]['delete_url']);
        }

        // 4. Can read/download files & export PDFs across all 3 tabs
        $this->actingAs($regularUser)->get(route('ims.document-control.mlod.internal.view', $internal))->assertStatus(200);
        $this->actingAs($regularUser)->get(route('ims.document-control.mlod.internal.download', $internal))->assertStatus(200);
        $this->actingAs($regularUser)->get(route('ims.document-control.mlod.external.download', $external))->assertStatus(200);
        $this->actingAs($regularUser)->get(route('ims.document-control.mlod.archive.download', $archive))->assertStatus(200);

        foreach (['internal.export', 'external.export', 'archive.export'] as $exportRoute) {
            $pdf = $this->actingAs($regularUser)
                ->get(route('ims.document-control.mlod.' . $exportRoute))
                ->assertStatus(200);
            $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('content-type'));
            $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        }

        // 5. Still gets 403 on ALL create/edit/upload/import/delete/template endpoints
        $this->actingAs($regularUser)->post(route('ims.document-control.mlod.internal.store'), [])->assertStatus(403);
        $this->actingAs($regularUser)->put(route('ims.document-control.mlod.internal.update', $internal), [])->assertStatus(403);
        $this->actingAs($regularUser)->delete(route('ims.document-control.mlod.internal.destroy', $internal))->assertStatus(403);
        $this->actingAs($regularUser)->post(route('ims.document-control.mlod.external.store'), [])->assertStatus(403);
        $this->actingAs($regularUser)->put(route('ims.document-control.mlod.external.update', $external), [])->assertStatus(403);
        $this->actingAs($regularUser)->post(route('ims.document-control.mlod.external.upload'), [])->assertStatus(403);
        $this->actingAs($regularUser)->delete(route('ims.document-control.mlod.external.destroy', $external))->assertStatus(403);
        $this->actingAs($regularUser)->post(route('ims.document-control.mlod.archive.store'), [])->assertStatus(403);
        $this->actingAs($regularUser)->put(route('ims.document-control.mlod.archive.update', $archive), [])->assertStatus(403);
        $this->actingAs($regularUser)->post(route('ims.document-control.mlod.archive.upload'), [])->assertStatus(403);
        $this->actingAs($regularUser)->delete(route('ims.document-control.mlod.archive.destroy', $archive))->assertStatus(403);
        $this->actingAs($regularUser)->get(route('ims.document-control.mlod.template', 'internal'))->assertStatus(403);
        $this->actingAs($regularUser)->post(route('ims.document-control.mlod.internal.import'), [])->assertStatus(403);
        $this->actingAs($regularUser)->post(route('ims.document-control.mlod.internal.bulk-upload'), [])->assertStatus(403);
        $this->actingAs($regularUser)->post(route('ims.document-control.mlod.external.import'), [])->assertStatus(403);
        $this->actingAs($regularUser)->post(route('ims.document-control.mlod.external.bulk-upload'), [])->assertStatus(403);
        $this->actingAs($regularUser)->post(route('ims.document-control.mlod.archive.import'), [])->assertStatus(403);
        $this->actingAs($regularUser)->post(route('ims.document-control.mlod.archive.bulk-upload'), [])->assertStatus(403);
    }

    public function test_ims_user_can_access_all_three_mlod_tabs(): void
    {
        $imsUser = $this->makeUser(['departemen' => 'IMS', 'jabatan' => 'dc_center', 'role' => 'user']);

        $this->actingAs($imsUser)->get(route('ims.document-control.mlod.index', ['tab' => 'internal']))->assertStatus(200);
        $this->actingAs($imsUser)->get(route('ims.document-control.mlod.index', ['tab' => 'external']))->assertStatus(200);
        $this->actingAs($imsUser)->get(route('ims.document-control.mlod.index', ['tab' => 'archive']))->assertStatus(200);
    }

    public function test_ims_user_can_crud_upload_download_and_export_mlod_internal_external_and_archive(): void
    {
        Storage::fake('public');
        $imsUser = $this->makeUser(['departemen' => 'IMS', 'jabatan' => 'dc_center', 'role' => 'user']);

        // 1. MLOD Internal: store, update, view, download, export
        $docNum = 'SOP-IMS-' . random_int(100, 999);
        $this->actingAs($imsUser)->post(route('ims.document-control.mlod.internal.store'), [
            'doc_number' => $docNum,
            'doc_title' => 'Prosedur Pengendalian Dokumen',
            'type_of_doc' => 'SOP',
            'dept' => 'IMS',
            'div' => 'Corporate Support',
            'revision_number' => 1,
            'issue_date' => '2025-01-10',
            'status' => 'Aktif',
            'pic' => 'Danti',
            'file_upload' => UploadedFile::fake()->create('sop.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('ims.document-control.mlod.index', ['tab' => 'internal']));

        $internal = ImsMasterDocument::where('doc_number', $docNum)->firstOrFail();

        $this->actingAs($imsUser)->put(route('ims.document-control.mlod.internal.update', $internal), [
            'doc_number' => $docNum,
            'doc_title' => 'Prosedur Pengendalian Dokumen Rev',
            'type_of_doc' => 'SOP',
            'dept' => 'IMS',
            'div' => 'Corporate Support',
            'revision_number' => 2,
            'issue_date' => '2025-01-10',
            'revision_date' => '2026-01-10',
            'status' => 'Aktif',
            'pic' => 'Danti',
        ])->assertRedirect(route('ims.document-control.mlod.index', ['tab' => 'internal']));

        $this->actingAs($imsUser)->get(route('ims.document-control.mlod.internal.view', $internal))->assertStatus(200);
        $this->actingAs($imsUser)->get(route('ims.document-control.mlod.internal.download', $internal))->assertStatus(200);
        $intPdf = $this->actingAs($imsUser)->get(route('ims.document-control.mlod.internal.export'))->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $intPdf->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $intPdf->getContent());

        // 2. MLOD External: store, update, quick upload, download, export, destroy
        $this->actingAs($imsUser)->post(route('ims.document-control.mlod.external.store'), [
            'year_of_issue' => 2018,
            'doc_title' => 'ISO 22000:2018 Food safety management systems',
            'source' => 'ISO',
            'status' => 'Aktif',
        ])->assertRedirect(route('ims.document-control.mlod.index', ['tab' => 'external']));

        $external = ImsExternalDocument::latest('id')->firstOrFail();

        $this->actingAs($imsUser)->put(route('ims.document-control.mlod.external.update', $external), [
            'year_of_issue' => 2018,
            'doc_title' => 'ISO 22000:2018 Updated',
            'source' => 'ISO',
            'status' => 'Tidak Aktif',
        ])->assertRedirect(route('ims.document-control.mlod.index', ['tab' => 'external']));

        $this->actingAs($imsUser)->post(route('ims.document-control.mlod.external.upload'), [
            'document_id' => $external->id,
            'file_upload' => UploadedFile::fake()->create('iso22000.pdf', 150, 'application/pdf'),
        ])->assertRedirect(route('ims.document-control.mlod.index', ['tab' => 'external']));

        $this->actingAs($imsUser)->get(route('ims.document-control.mlod.external.download', $external))->assertStatus(200);
        $extPdf = $this->actingAs($imsUser)->get(route('ims.document-control.mlod.external.export'))->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $extPdf->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $extPdf->getContent());
        $this->actingAs($imsUser)->delete(route('ims.document-control.mlod.external.destroy', $external))
            ->assertRedirect(route('ims.document-control.mlod.index', ['tab' => 'external']));

        // 3. Archive: store, update, quick upload, download, export, destroy
        $this->actingAs($imsUser)->post(route('ims.document-control.mlod.archive.store'), [
            'year' => 2016,
            'doc_title' => 'Nota Transfer Internal WSP',
            'source' => 'WRH',
            'status' => 'Tersimpan',
        ])->assertRedirect(route('ims.document-control.mlod.index', ['tab' => 'archive']));

        $archive = ImsArchiveDocument::latest('id')->firstOrFail();

        $this->actingAs($imsUser)->put(route('ims.document-control.mlod.archive.update', $archive), [
            'year' => 2016,
            'doc_title' => 'Nota Transfer Internal WSP Updated',
            'source' => 'WRH',
            'status' => 'Sudah dimusnahkan',
        ])->assertRedirect(route('ims.document-control.mlod.index', ['tab' => 'archive']));

        $this->actingAs($imsUser)->post(route('ims.document-control.mlod.archive.upload'), [
            'document_id' => $archive->id,
            'file_upload' => UploadedFile::fake()->create('archive.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('ims.document-control.mlod.index', ['tab' => 'archive']));

        $this->actingAs($imsUser)->get(route('ims.document-control.mlod.archive.download', $archive))->assertStatus(200);
        $arcPdf = $this->actingAs($imsUser)->get(route('ims.document-control.mlod.archive.export'))->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $arcPdf->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $arcPdf->getContent());
        $this->actingAs($imsUser)->delete(route('ims.document-control.mlod.archive.destroy', $archive))
            ->assertRedirect(route('ims.document-control.mlod.index', ['tab' => 'archive']));
    }

    public function test_ims_user_can_download_templates_and_bulk_import_csv_into_all_tabs(): void
    {
        $imsUser = $this->makeUser(['departemen' => 'IMS', 'jabatan' => 'dc_center', 'role' => 'user']);

        // Download templates
        $this->actingAs($imsUser)->get(route('ims.document-control.mlod.template', 'internal'))->assertStatus(200);
        $this->actingAs($imsUser)->get(route('ims.document-control.mlod.template', 'external'))->assertStatus(200);
        $this->actingAs($imsUser)->get(route('ims.document-control.mlod.template', 'archive'))->assertStatus(200);

        // Bulk import MLOD Internal (including dates like "2 Sep 2019" & "18-Mar-2025")
        $internalCsv = implode("\n", [
            'Doc. Number,Doc. Title,Type of Doc,Dept,Div,Versi,Issue Date,Revision Date,Usage Status,PIC',
            'BAS/MNL/01,MANUAL HALAL,Manual,IMS,Corporate Support,4,2 Sep 2019,18-Mar-2025,Aktif,Danti',
            'WIN/EPR/01/007,Instruksi Kerja Perawatan Conveyor,WIN,Engineering,Technical,0,2 Sep 2019,,Aktif,Wawan',
        ]);
        $internalFile = UploadedFile::fake()->createWithContent('internal.csv', $internalCsv);

        $this->actingAs($imsUser)
            ->post(route('ims.document-control.mlod.internal.import'), ['import_file' => $internalFile])
            ->assertRedirect(route('ims.document-control.mlod.index', ['tab' => 'internal']))
            ->assertSessionHas('success');

        $manual = ImsMasterDocument::where('doc_number', 'BAS/MNL/01')->firstOrFail();
        $this->assertEquals('Manual', $manual->type_of_doc);
        $this->assertEquals('2019-09-02', $manual->issue_date?->toDateString());
        $this->assertEquals('2025-03-18', $manual->revision_date?->toDateString());
        $this->assertEquals('Danti', $manual->pic);

        $wi = ImsMasterDocument::where('doc_number', 'WIN/EPR/01/007')->firstOrFail();
        $this->assertEquals('WI', $wi->type_of_doc);

        // Re-importing same doc_number upserts instead of duplicating
        $internalFile2 = UploadedFile::fake()->createWithContent('internal2.csv', implode("\n", [
            'Doc. Number,Doc. Title,Type of Doc,Dept,Div,Versi,Issue Date,Revision Date,Usage Status,PIC',
            'BAS/MNL/01,MANUAL HALAL UPDATED,Manual,IMS,Corporate Support,5,2 Sep 2019,18-Mar-2025,Aktif,Danti',
        ]));
        $this->actingAs($imsUser)
            ->post(route('ims.document-control.mlod.internal.import'), ['import_file' => $internalFile2])
            ->assertRedirect(route('ims.document-control.mlod.index', ['tab' => 'internal']));

        $this->assertEquals(1, ImsMasterDocument::where('doc_number', 'BAS/MNL/01')->count());
        $this->assertEquals('MANUAL HALAL UPDATED', ImsMasterDocument::where('doc_number', 'BAS/MNL/01')->value('doc_title'));

        // Bulk import MLOD External
        $extFile = UploadedFile::fake()->createWithContent('external.csv', implode("\n", [
            'Year Of Issue,Doc. Title,Source,Status',
            '2018,"ISO 22000:2018 Food safety management",ISO,Aktif',
            '2017,Peraturan BPOM 22/2017,BPOM RI,Tidak Aktif',
        ]));
        $this->actingAs($imsUser)
            ->post(route('ims.document-control.mlod.external.import'), ['import_file' => $extFile])
            ->assertRedirect(route('ims.document-control.mlod.index', ['tab' => 'external']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('ims_external_documents', ['source' => 'ISO', 'year_of_issue' => 2018, 'status' => 'Aktif']);
        $this->assertDatabaseHas('ims_external_documents', ['source' => 'BPOM RI', 'year_of_issue' => 2017, 'status' => 'Tidak Aktif']);

        // Bulk import Archive
        $arcFile = UploadedFile::fake()->createWithContent('archive.csv', implode("\n", [
            'Year,Doc. Title,Source,Status',
            '2016,Nota Transfer Internal WSP,WRH,Tersimpan',
            '2019,Form Pencatatan Pasteurisasi,PRD,Sudah dimusnahkan',
        ]));
        $this->actingAs($imsUser)
            ->post(route('ims.document-control.mlod.archive.import'), ['import_file' => $arcFile])
            ->assertRedirect(route('ims.document-control.mlod.index', ['tab' => 'archive']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('ims_archive_documents', ['doc_title' => 'Nota Transfer Internal WSP', 'status' => 'Tersimpan']);
        $this->assertDatabaseHas('ims_archive_documents', ['doc_title' => 'Form Pencatatan Pasteurisasi', 'status' => 'Sudah dimusnahkan']);
    }

    public function test_ims_user_can_bulk_upload_multiple_files_across_all_tabs(): void
    {
        Storage::fake('public');
        $imsUser = $this->makeUser(['departemen' => 'IMS', 'jabatan' => 'dc_center', 'role' => 'user']);

        $internalDoc = ImsMasterDocument::create([
            'doc_number' => 'BAS/MNL/01',
            'doc_title' => 'Manual Halal',
            'type_of_doc' => 'Manual',
            'dept' => 'IMS',
            'div' => 'Corporate Support',
            'revision_number' => 4,
            'status' => 'Aktif',
        ]);

        // Bulk upload PDFs to MLOD Internal: BAS-MNL-01.pdf matches BAS/MNL/01; UNKNOWN-DOC.pdf warns
        $this->actingAs($imsUser)
            ->post(route('ims.document-control.mlod.internal.bulk-upload'), [
                'files' => [
                    UploadedFile::fake()->create('BAS-MNL-01.pdf', 120, 'application/pdf'),
                    UploadedFile::fake()->create('UNKNOWN-DOC.pdf', 100, 'application/pdf'),
                ],
            ])
            ->assertRedirect(route('ims.document-control.mlod.index', ['tab' => 'internal']))
            ->assertSessionHas('success')
            ->assertSessionHas('warning');

        $internalDoc->refresh();
        $this->assertNotNull($internalDoc->file_path);
        $this->assertEquals('BAS-MNL-01.pdf', $internalDoc->original_file_name);
        Storage::disk('public')->assertExists($internalDoc->file_path);

        // Bulk upload to MLOD External with auto_create = true
        $this->actingAs($imsUser)
            ->post(route('ims.document-control.mlod.external.bulk-upload'), [
                'year_of_issue' => 2024,
                'source' => 'BPOM RI',
                'status' => 'Aktif',
                'auto_create' => '1',
                'files' => [
                    UploadedFile::fake()->create('Regulasi Pangan 2024.pdf', 100, 'application/pdf'),
                    UploadedFile::fake()->create('Pedoman CPPOB.pdf', 100, 'application/pdf'),
                ],
            ])
            ->assertRedirect(route('ims.document-control.mlod.index', ['tab' => 'external']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('ims_external_documents', [
            'doc_title' => 'Regulasi Pangan 2024',
            'source' => 'BPOM RI',
            'year_of_issue' => 2024,
        ]);
        $this->assertDatabaseHas('ims_external_documents', [
            'doc_title' => 'Pedoman CPPOB',
            'source' => 'BPOM RI',
        ]);

        // Bulk upload to Archive with auto_create = true
        $this->actingAs($imsUser)
            ->post(route('ims.document-control.mlod.archive.bulk-upload'), [
                'year' => 2020,
                'source' => 'WRH',
                'status' => 'Tersimpan',
                'auto_create' => '1',
                'files' => [
                    UploadedFile::fake()->create('Arsip Nota 2020.pdf', 80, 'application/pdf'),
                ],
            ])
            ->assertRedirect(route('ims.document-control.mlod.index', ['tab' => 'archive']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('ims_archive_documents', [
            'doc_title' => 'Arsip Nota 2020',
            'source' => 'WRH',
            'year' => 2020,
            'status' => 'Tersimpan',
        ]);
    }

    public function test_non_ims_user_gets_403_on_bulk_import_and_bulk_upload(): void
    {
        $regularUser = $this->makeUser(['departemen' => 'Production', 'jabatan' => 'staff', 'role' => 'user']);

        $this->actingAs($regularUser)
            ->post(route('ims.document-control.mlod.internal.import'), [
                'import_file' => UploadedFile::fake()->create('a.csv', 10, 'text/csv'),
            ])
            ->assertStatus(403);

        $this->actingAs($regularUser)
            ->post(route('ims.document-control.mlod.internal.bulk-upload'), [
                'files' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')],
            ])
            ->assertStatus(403);
    }

    public function test_mlod_client_side_json_data_and_ajax_mutations_work(): void
    {
        Storage::fake('public');

        $regularUser = $this->makeUser(['departemen' => 'Production', 'jabatan' => 'staff', 'role' => 'user']);
        $imsUser = $this->makeUser(['departemen' => 'IMS', 'jabatan' => 'dc_center', 'role' => 'user']);

        // Non-IMS gets read-only JSON data (can_manage = false) and 403 on write endpoint
        $this->actingAs($regularUser)
            ->getJson(route('ims.document-control.mlod.data', 'internal'))
            ->assertStatus(200)
            ->assertJson(['can_manage' => false]);

        $this->actingAs($regularUser)
            ->postJson(route('ims.document-control.mlod.external.store'), [
                'year_of_issue' => 2025,
                'doc_title' => 'Blocked External Doc',
                'source' => 'ISO',
                'status' => 'Aktif',
            ])
            ->assertStatus(403);

        // IMS sees Add Row button on MLOD index & gets JSON data + counts + can_manage = true for all 3 tabs
        $imsHtml = $this->actingAs($imsUser)
            ->get(route('ims.document-control.mlod.index'))
            ->assertStatus(200)
            ->getContent();
        $this->assertStringContainsString('Add Row', $imsHtml);

        foreach (['internal', 'external', 'archive'] as $tab) {
            $this->actingAs($imsUser)
                ->getJson(route('ims.document-control.mlod.data', $tab))
                ->assertStatus(200)
                ->assertJson(['can_manage' => true])
                ->assertJsonStructure(['data', 'counts' => ['internal', 'external', 'archive'], 'can_manage']);
        }

        // AJAX create & delete external returns JSON
        $createResp = $this->actingAs($imsUser)
            ->postJson(route('ims.document-control.mlod.external.store'), [
                'year_of_issue' => 2025,
                'doc_title' => 'AJAX External Doc',
                'source' => 'ISO',
                'status' => 'Aktif',
            ]);
        $createResp->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonStructure(['success', 'message', 'counts']);

        $external = ImsExternalDocument::latest('id')->firstOrFail();

        $deleteResp = $this->actingAs($imsUser)
            ->deleteJson(route('ims.document-control.mlod.external.destroy', $external));
        $deleteResp->assertStatus(200)->assertJson(['success' => true]);

        // AJAX bulk upload PDF internal returns JSON
        ImsMasterDocument::create([
            'doc_number' => 'SOP/AJAX/01',
            'doc_title' => 'AJAX SOP',
            'type_of_doc' => 'SOP',
            'dept' => 'IMS',
            'div' => 'Corporate Support',
            'revision_number' => 0,
            'status' => 'Aktif',
        ]);

        $bulkResp = $this->actingAs($imsUser)
            ->postJson(route('ims.document-control.mlod.internal.bulk-upload'), [
                'files' => [UploadedFile::fake()->create('SOP-AJAX-01.pdf', 80, 'application/pdf')],
            ]);
        $bulkResp->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonStructure(['success', 'message', 'counts']);
    }

    public function test_ims_user_can_delete_mlod_internal_and_cascade_linked_rfd_transactions(): void
    {
        Storage::fake('public');

        $regularImsUser = $this->makeUser(['departemen' => 'IMS', 'jabatan' => 'staff', 'role' => 'user']);
        $requester = $this->makeUser(['departemen' => 'Engineering', 'jabatan' => 'staff', 'role' => 'user']);

        // Case A: Standalone MLOD Internal row (no linked RFD transaction)
        Storage::disk('public')->put('ims/mlod/internal/standalone.pdf', '%PDF-1.4 standalone');
        $standalone = ImsMasterDocument::create([
            'doc_number' => 'SOP/STANDALONE/01',
            'doc_title' => 'Standalone MLOD',
            'type_of_doc' => 'SOP',
            'dept' => 'IMS',
            'div' => 'Corporate Support',
            'revision_number' => 0,
            'status' => 'Aktif',
            'file_path' => 'ims/mlod/internal/standalone.pdf',
            'original_file_name' => 'standalone.pdf',
        ]);

        $standaloneResp = $this->actingAs($regularImsUser)
            ->deleteJson(route('ims.document-control.mlod.internal.destroy', $standalone));
        $standaloneResp->assertStatus(200)
            ->assertJson(['success' => true]);
        $this->assertStringNotContainsString('transaksi registrasi', (string) $standaloneResp->json('message'));
        $this->assertDatabaseMissing('ims_master_documents', ['id' => $standalone->id]);
        Storage::disk('public')->assertMissing('ims/mlod/internal/standalone.pdf');

        // Case B: MLOD Internal row linked with an RFD registration transaction (+ approval steps + notifications)
        Storage::disk('public')->put('ims/documents/linked.pdf', '%PDF-1.4 linked');
        Storage::disk('public')->put('ims/documents/unrelated.pdf', '%PDF-1.4 unrelated');

        $linkedMlod = ImsMasterDocument::create([
            'doc_number' => 'FRM/LINKED/01',
            'doc_title' => 'Linked Form Digital',
            'type_of_doc' => 'Form Digital',
            'dept' => 'Engineering',
            'div' => 'Technical',
            'revision_number' => 0,
            'issue_date' => '2026-12-01',
            'status' => 'Aktif',
            'file_path' => 'ims/documents/linked.pdf',
            'original_file_name' => 'linked.pdf',
            'pic' => $requester->nama_lengkap,
        ]);

        $linkedReq = ImsDocumentRequest::create([
            'req_number' => 'RFD-DEL-' . random_int(1000, 9999),
            'request_date' => '2026-12-01',
            'issue_date' => '2026-12-01',
            'user_id' => $requester->id,
            'requester_name' => $requester->nama_lengkap,
            'dept' => 'Engineering',
            'div' => 'Technical',
            'type_of_req' => 'New Doc.',
            'type_of_doc' => 'Form Digital',
            'master_document_id' => $linkedMlod->id,
            'doc_number' => 'FRM/LINKED/01',
            'doc_title' => 'Linked Form Digital',
            'detail_before' => '-',
            'detail_after' => 'Dokumen baru',
            'file_path' => 'ims/documents/linked.pdf',
            'original_file_name' => 'linked.pdf',
            'current_step_order' => 1,
            'current_step_role' => null,
            'status' => 'Completed',
            'completed_at' => now(),
        ]);

        $linkedStep = ImsDocumentApprovalStep::create([
            'document_request_id' => $linkedReq->id,
            'step_order' => 1,
            'approver_role' => 'DC Center',
            'approver_id' => $regularImsUser->id,
            'status' => 'Approved',
            'acted_at' => now(),
        ]);

        Storage::disk('public')->put("ims/rfd/{$linkedReq->req_number}.pdf", '%PDF-1.4 cached rfd');

        $linkedNotif = ImsNotification::create([
            'target_role' => 'Requester',
            'target_user_id' => $requester->id,
            'document_request_id' => $linkedReq->id,
            'title' => 'Completed',
            'message' => 'Done',
            'is_read' => false,
        ]);

        // Unrelated RFD transaction must NOT be deleted
        $unrelatedReq = ImsDocumentRequest::create([
            'req_number' => 'RFD-KEEP-' . random_int(1000, 9999),
            'request_date' => '2026-12-01',
            'user_id' => $requester->id,
            'requester_name' => $requester->nama_lengkap,
            'dept' => 'Engineering',
            'div' => 'Technical',
            'type_of_req' => 'New Doc.',
            'type_of_doc' => 'Form Digital',
            'doc_number' => 'FRM/KEEP/99',
            'doc_title' => 'Unrelated Form',
            'detail_before' => '-',
            'detail_after' => 'Keep me',
            'file_path' => 'ims/documents/unrelated.pdf',
            'original_file_name' => 'unrelated.pdf',
            'current_step_order' => 1,
            'current_step_role' => 'SPV',
            'status' => 'Pending',
        ]);

        // Check JSON payload exposes delete_url & related_requests_count for regular IMS user
        $dataJson = $this->actingAs($regularImsUser)
            ->getJson(route('ims.document-control.mlod.data', 'internal'))
            ->assertStatus(200)
            ->assertJson(['can_manage' => true])
            ->json();

        $linkedRow = collect($dataJson['data'])->firstWhere('id', $linkedMlod->id);
        $this->assertNotNull($linkedRow);
        $this->assertEquals(1, $linkedRow['related_requests_count']);
        $this->assertEquals(route('ims.document-control.mlod.internal.destroy', $linkedMlod), $linkedRow['delete_url']);

        // Delete MLOD Internal -> deletes MLOD, linked RFD, its steps & notifications, and file; keeps unrelated RFD
        $cascadeResp = $this->actingAs($regularImsUser)
            ->deleteJson(route('ims.document-control.mlod.internal.destroy', $linkedMlod));
        $cascadeResp->assertStatus(200)
            ->assertJson(['success' => true]);
        $this->assertStringContainsString('1 data transaksi registrasi (RFD) terkait berhasil dihapus', (string) $cascadeResp->json('message'));

        $this->assertDatabaseMissing('ims_master_documents', ['id' => $linkedMlod->id]);
        $this->assertDatabaseMissing('ims_document_requests', ['id' => $linkedReq->id]);
        $this->assertDatabaseMissing('ims_document_approval_steps', ['id' => $linkedStep->id]);
        $this->assertDatabaseMissing('ims_notifications', ['id' => $linkedNotif->id]);
        $this->assertDatabaseHas('ims_document_requests', ['id' => $unrelatedReq->id]);
        Storage::disk('public')->assertMissing('ims/documents/linked.pdf');
        Storage::disk('public')->assertMissing("ims/rfd/{$linkedReq->req_number}.pdf");
        Storage::disk('public')->assertExists('ims/documents/unrelated.pdf');
    }
}
