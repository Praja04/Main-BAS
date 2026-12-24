<?php

namespace Tests\Feature;

use App\Models\IMS\ImsArchiveDocument;
use App\Models\IMS\ImsExternalDocument;
use App\Models\IMS\ImsMasterDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ImsMlodImportValidationTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeDcCenterUser(): User
    {
        $suffix = uniqid();

        return User::create([
            'username' => 'dc_' . $suffix,
            'email' => 'dc_' . $suffix . '@example.com',
            'password' => Hash::make('password123'),
            'nama_lengkap' => 'DC Center ' . $suffix,
            'nik' => random_int(10000000, 99999999),
            'role' => 'user',
            'departemen' => 'IMS',
            'bagian' => 'Document Control',
            'jabatan' => 'dc_center',
            'is_active' => true,
        ]);
    }

    public function test_mlod_internal_import_rejects_in_file_duplicate_with_422_and_inserts_nothing(): void
    {
        $dc = $this->makeDcCenterUser();
        $doc1 = 'SOP/DUP-FILE/001-' . uniqid();
        $doc2 = 'SOP/DUP-FILE/002-' . uniqid();

        $csv = implode("\n", [
            'Doc. Number,Doc. Title,Type of Doc,Dept,Div,Versi,Issue Date,Revision Date,Usage Status,PIC',
            "{$doc1},SOP Pertama,SOP,Engineering,Manufacturing,1,2026-12-01,,Aktif,Budi",
            "{$doc2},SOP Kedua,SOP,Engineering,Manufacturing,1,2026-12-01,,Aktif,Budi",
            "{$doc1},SOP Duplikat di File,SOP,Engineering,Manufacturing,2,2026-12-01,,Aktif,Budi",
        ]);

        $file = UploadedFile::fake()->createWithContent('mlod-dup-file.csv', $csv);

        $response = $this->actingAs($dc)
            ->postJson(route('ims.document-control.mlod.internal.import'), [
                'import_file' => $file,
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);

        $errors = $response->json('errors.import_file');
        $this->assertIsArray($errors);
        $this->assertStringContainsString("Baris 4 ({$doc1}): duplikat Doc. Number di dalam file (sama dengan baris 2).", implode("\n", $errors));

        $this->assertDatabaseMissing('ims_master_documents', ['doc_number' => $doc1]);
        $this->assertDatabaseMissing('ims_master_documents', ['doc_number' => $doc2]);
    }

    public function test_mlod_internal_import_rejects_database_duplicate_with_422_without_overwriting(): void
    {
        $dc = $this->makeDcCenterUser();
        $existingDocNumber = 'SOP/DUP-DB/' . uniqid();

        ImsMasterDocument::create([
            'doc_number' => $existingDocNumber,
            'doc_title' => 'Judul Asli Database',
            'type_of_doc' => 'SOP',
            'dept' => 'Engineering',
            'div' => 'Manufacturing',
            'revision_number' => 1,
            'status' => 'Aktif',
        ]);

        $newDocNumber = 'SOP/NEW-BLOCKED/' . uniqid();

        $csv = implode("\n", [
            'Doc. Number,Doc. Title,Type of Doc,Dept,Div,Versi,Issue Date,Revision Date,Usage Status,PIC',
            "{$newDocNumber},Dokumen Baru Ikut Tertolak,SOP,Engineering,Manufacturing,0,2026-12-01,,Aktif,Budi",
            "{$existingDocNumber},Judul Mau Timpa,SOP,Engineering,Manufacturing,5,2026-12-01,,Aktif,Budi",
        ]);

        $file = UploadedFile::fake()->createWithContent('mlod-dup-db.csv', $csv);

        $response = $this->actingAs($dc)
            ->postJson(route('ims.document-control.mlod.internal.import'), [
                'import_file' => $file,
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);

        $errors = $response->json('errors.import_file');
        $this->assertIsArray($errors);
        $this->assertStringContainsString("Baris 3 ({$existingDocNumber}): Doc. Number sudah terdaftar di MLOD Internal.", implode("\n", $errors));

        $this->assertDatabaseHas('ims_master_documents', [
            'doc_number' => $existingDocNumber,
            'doc_title' => 'Judul Asli Database',
        ]);
        $this->assertDatabaseMissing('ims_master_documents', ['doc_number' => $newDocNumber]);
    }

    public function test_mlod_internal_import_returns_warning_and_row_details_for_non_duplicate_issues(): void
    {
        $dc = $this->makeDcCenterUser();
        $validDoc = 'SOP/IMP-OK/' . uniqid();
        $badDateDoc = 'SOP/IMP-DATE/' . uniqid();

        $csv = implode("\n", [
            'Doc. Number,Doc. Title,Type of Doc,Dept,Div,Versi,Issue Date,Revision Date,Usage Status,PIC',
            "{$validDoc},SOP Valid Pertama,SOP,Engineering,Manufacturing,1,2026-12-01,,Aktif,Budi",
            'SOP/IMP/002,,SOP,Engineering,Manufacturing,1,2026-12-01,,Aktif,Budi',
            "{$badDateDoc},SOP Tanggal Salah,SOP,Engineering,Manufacturing,abc,bukan-tanggal,,Aktif,Budi",
        ]);

        $file = UploadedFile::fake()->createWithContent('mlod-internal.csv', $csv);

        $response = $this->actingAs($dc)
            ->postJson(route('ims.document-control.mlod.internal.import'), [
                'import_file' => $file,
            ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'status' => 'warning',
            ]);

        $details = $response->json('details');
        $this->assertIsArray($details);
        $joined = implode("\n", $details);

        $this->assertStringContainsString('Baris 3: Doc. Title wajib diisi (dilewati).', $joined);
        $this->assertStringContainsString("Baris 4 ({$badDateDoc}): Versi 'abc' tidak valid", $joined);
        $this->assertStringContainsString("Baris 4 ({$badDateDoc}): format Issue Date 'bukan-tanggal' tidak dikenali", $joined);
    }

    public function test_mlod_internal_import_returns_error_status_when_no_rows_succeed(): void
    {
        $dc = $this->makeDcCenterUser();

        $csv = implode("\n", [
            'Doc. Number,Doc. Title,Type of Doc,Dept,Div,Versi,Issue Date,Revision Date,Usage Status,PIC',
            ',Judul Tanpa Nomor,SOP,Engineering,Manufacturing,0,2026-12-01,,Aktif,Budi',
            'SOP/ERR/002,,SOP,Engineering,Manufacturing,0,2026-12-01,,Aktif,Budi',
        ]);

        $file = UploadedFile::fake()->createWithContent('mlod-invalid.csv', $csv);

        $response = $this->actingAs($dc)
            ->postJson(route('ims.document-control.mlod.internal.import'), [
                'import_file' => $file,
            ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'status' => 'error',
            ]);

        $details = $response->json('details');
        $this->assertCount(2, $details);
        $this->assertStringContainsString('Baris 2: Doc. Number wajib diisi', $details[0]);
        $this->assertStringContainsString('Baris 3: Doc. Title wajib diisi', $details[1]);
    }

    public function test_mlod_external_import_rejects_duplicate_and_reports_invalid_year(): void
    {
        $dc = $this->makeDcCenterUser();

        ImsExternalDocument::create([
            'year_of_issue' => 2026,
            'doc_title' => 'ISO Duplicate Test',
            'source' => 'ISO',
            'status' => 'Aktif',
            'created_by' => $dc->id,
            'updated_by' => $dc->id,
        ]);

        $dupCsv = implode("\n", [
            'Year Of Issue,Doc. Title,Source,Status',
            '2026,ISO Duplicate Test,ISO,Aktif',
        ]);

        $dupResponse = $this->actingAs($dc)
            ->postJson(route('ims.document-control.mlod.external.import'), [
                'import_file' => UploadedFile::fake()->createWithContent('mlod-ext-dup.csv', $dupCsv),
            ]);

        $dupResponse->assertStatus(422)
            ->assertJson(['success' => false]);
        $this->assertStringContainsString('sudah terdaftar di MLOD External', implode("\n", $dupResponse->json('errors.import_file')));

        $invalidCsv = implode("\n", [
            'Year Of Issue,Doc. Title,Source,Status',
            'abc,ISO 9001:2015,ISO,Aktif',
        ]);

        $invalidResponse = $this->actingAs($dc)
            ->postJson(route('ims.document-control.mlod.external.import'), [
                'import_file' => UploadedFile::fake()->createWithContent('mlod-external.csv', $invalidCsv),
            ]);

        $invalidResponse->assertOk()
            ->assertJson([
                'success' => true,
                'status' => 'error',
            ]);

        $details = $invalidResponse->json('details');
        $this->assertStringContainsString("Baris 2: Year Of Issue 'abc' harus angka 1900-2100", $details[0]);
    }

    public function test_mlod_internal_allows_custom_type_of_doc_without_warning_and_archive_enforces_same_rules(): void
    {
        $dc = $this->makeDcCenterUser();
        $customDoc = 'CUSTOM/DOC/' . uniqid();

        $csv = implode("\n", [
            'Doc. Number,Doc. Title,Type of Doc,Dept,Div,Versi,Issue Date,Revision Date,Usage Status,PIC',
            "{$customDoc},Dokumen Type Bebas,Sertifikat Kalibrasi,Engineering,Manufacturing,0,2026-12-01,,Aktif,Budi",
        ]);

        $resp = $this->actingAs($dc)->postJson(route('ims.document-control.mlod.internal.import'), [
            'import_file' => UploadedFile::fake()->createWithContent('mlod-custom-type.csv', $csv),
        ]);

        $resp->assertOk()->assertJson([
            'success' => true,
            'status' => null,
            'warning' => null,
            'details' => [],
        ]);

        ImsArchiveDocument::create([
            'year' => 2025,
            'doc_title' => 'Archive Duplicate Test',
            'source' => 'IMS',
            'status' => 'Tersimpan',
            'created_by' => $dc->id,
            'updated_by' => $dc->id,
        ]);

        $dupArchiveCsv = implode("\n", [
            'Year,Doc. Title,Source,Status',
            '2025,Archive Duplicate Test,IMS,Tersimpan',
        ]);

        $dupArchiveResp = $this->actingAs($dc)->postJson(route('ims.document-control.mlod.archive.import'), [
            'import_file' => UploadedFile::fake()->createWithContent('mlod-arc-dup.csv', $dupArchiveCsv),
        ]);

        $dupArchiveResp->assertStatus(422)->assertJson(['success' => false]);
        $this->assertStringContainsString('sudah terdaftar di Archive', implode("\n", $dupArchiveResp->json('errors.import_file')));

        $invalidArchiveCsv = implode("\n", [
            'Year,Doc. Title,Source,Status',
            '1800,,IMS,Tersimpan',
        ]);

        $invalidArchiveResp = $this->actingAs($dc)->postJson(route('ims.document-control.mlod.archive.import'), [
            'import_file' => UploadedFile::fake()->createWithContent('mlod-arc-err.csv', $invalidArchiveCsv),
        ]);

        $invalidArchiveResp->assertOk()->assertJson([
            'success' => true,
            'status' => 'error',
        ]);
        $this->assertStringContainsString("Year '1800' harus angka 1900-2100", $invalidArchiveResp->json('details.0'));
        $this->assertStringContainsString('Doc. Title wajib diisi', $invalidArchiveResp->json('details.0'));
    }

    public function test_mlod_internal_export_pdf_succeeds(): void
    {
        $dc = $this->makeDcCenterUser();

        $response = $this->actingAs($dc)->get(route('ims.document-control.mlod.internal.export'));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
    }

    public function test_mlod_internal_filters_by_dept_on_data_and_export(): void
    {
        $dc = $this->makeDcCenterUser();
        $deptA = 'DEPT_FLT_A_' . uniqid();
        $deptB = 'DEPT_FLT_B_' . uniqid();

        ImsMasterDocument::create([
            'doc_number' => 'SOP/FLT/A-' . uniqid(),
            'doc_title' => 'Dokumen Dept A',
            'type_of_doc' => 'SOP',
            'dept' => $deptA,
            'div' => 'Manufacturing',
            'revision_number' => 0,
            'status' => 'Aktif',
        ]);

        ImsMasterDocument::create([
            'doc_number' => 'SOP/FLT/B-' . uniqid(),
            'doc_title' => 'Dokumen Dept B',
            'type_of_doc' => 'SOP',
            'dept' => $deptB,
            'div' => 'Manufacturing',
            'revision_number' => 0,
            'status' => 'Aktif',
        ]);

        $dataResp = $this->actingAs($dc)->getJson(route('ims.document-control.mlod.data', [
            'tab' => 'internal',
            'dept' => $deptA,
        ]));

        $dataResp->assertOk();
        $rows = $dataResp->json('data');
        $this->assertCount(1, $rows);
        $this->assertSame($deptA, $rows[0]['dept']);

        $exportResp = $this->actingAs($dc)->get(route('ims.document-control.mlod.internal.export', [
            'dept' => $deptA,
        ]));
        $exportResp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $exportResp->headers->get('Content-Type'));

        // Multi-select dept & div filtering
        $deptC = 'DEPT_FLT_C_' . uniqid();
        $divX = 'DIV_FLT_X_' . uniqid();
        $divY = 'DIV_FLT_Y_' . uniqid();

        ImsMasterDocument::create([
            'doc_number' => 'SOP/FLT/C-' . uniqid(),
            'doc_title' => 'Dokumen Dept C Div X',
            'type_of_doc' => 'SOP',
            'dept' => $deptC,
            'div' => $divX,
            'revision_number' => 0,
            'status' => 'Aktif',
        ]);

        ImsMasterDocument::create([
            'doc_number' => 'SOP/FLT/D-' . uniqid(),
            'doc_title' => 'Dokumen Dept C Div Y',
            'type_of_doc' => 'SOP',
            'dept' => $deptC,
            'div' => $divY,
            'revision_number' => 0,
            'status' => 'Aktif',
        ]);

        $multiResp = $this->actingAs($dc)->getJson(route('ims.document-control.mlod.data', [
            'tab' => 'internal',
            'dept' => "{$deptA},{$deptC}",
            'div' => "{$divX},Manufacturing",
        ]));

        $multiResp->assertOk();
        $multiRows = $multiResp->json('data');
        $this->assertCount(2, $multiRows);
        $this->assertEqualsCanonicalizing([$deptA, $deptC], array_column($multiRows, 'dept'));
        $this->assertEqualsCanonicalizing(['Manufacturing', $divX], array_column($multiRows, 'div'));

        $multiExportResp = $this->actingAs($dc)->get(route('ims.document-control.mlod.internal.export', [
            'dept' => "{$deptA},{$deptC}",
            'div' => "{$divX},Manufacturing",
        ]));
        $multiExportResp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $multiExportResp->headers->get('Content-Type'));
    }

    public function test_mlod_internal_bulk_upload_accepts_direct_pdf_or_zip(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $dc = $this->makeDcCenterUser();

        $docDirect = ImsMasterDocument::create([
            'doc_number' => 'SOP/DIR/001',
            'doc_title' => 'Direct PDF Match',
            'type_of_doc' => 'SOP',
            'dept' => 'Engineering',
            'div' => 'Manufacturing',
            'revision_number' => 0,
            'status' => 'Aktif',
        ]);

        $docZip = ImsMasterDocument::create([
            'doc_number' => 'SOP/ZIP/002',
            'doc_title' => 'ZIP PDF Match',
            'type_of_doc' => 'SOP',
            'dept' => 'Engineering',
            'div' => 'Manufacturing',
            'revision_number' => 0,
            'status' => 'Aktif',
        ]);

        // 1. Direct PDF upload (without zip)
        $directResp = $this->actingAs($dc)->postJson(route('ims.document-control.mlod.internal.bulk-upload'), [
            'upload_files' => [
                UploadedFile::fake()->create('SOP-DIR-001.pdf', 50, 'application/pdf'),
            ],
        ]);
        $directResp->assertOk()->assertJson(['success' => true]);
        $this->assertNotNull($docDirect->fresh()->file_path);

        // 2. ZIP upload via upload_files[]
        $tmpZip = tempnam(sys_get_temp_dir(), 'mlod_test_') . '.zip';
        $zip = new \ZipArchive();
        $zip->open($tmpZip, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('SOP-ZIP-002.pdf', '%PDF-1.4 dummy');
        $zip->close();

        $zipUpload = new UploadedFile($tmpZip, 'bundle.zip', 'application/zip', null, true);
        $zipResp = $this->actingAs($dc)->postJson(route('ims.document-control.mlod.internal.bulk-upload'), [
            'upload_files' => [$zipUpload],
        ]);
        @unlink($tmpZip);

        $zipResp->assertOk()->assertJson(['success' => true]);
        $this->assertNotNull($docZip->fresh()->file_path);
    }

    public function test_mlod_internal_upload_normalizes_spaces_dashes_and_forbidden_windows_chars(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $dc = $this->makeDcCenterUser();

        $docSpace = ImsMasterDocument::create([
            'doc_number' => 'SOP/ITE/001',
            'doc_title' => 'Space Normalized',
            'type_of_doc' => 'SOP',
            'dept' => 'Engineering',
            'div' => 'Manufacturing',
            'revision_number' => 0,
            'status' => 'Aktif',
        ]);

        $docSpacedDash = ImsMasterDocument::create([
            'doc_number' => 'SOP/ITE/002',
            'doc_title' => 'Space Dash Normalized',
            'type_of_doc' => 'SOP',
            'dept' => 'Engineering',
            'div' => 'Manufacturing',
            'revision_number' => 0,
            'status' => 'Aktif',
        ]);

        $docColonPipe = ImsMasterDocument::create([
            'doc_number' => 'FRM:ITE/03|A',
            'doc_title' => 'Forbidden Chars Normalized',
            'type_of_doc' => 'Form Manual',
            'dept' => 'Engineering',
            'div' => 'Manufacturing',
            'revision_number' => 0,
            'status' => 'Aktif',
        ]);

        $resp = $this->actingAs($dc)->postJson(route('ims.document-control.mlod.internal.bulk-upload'), [
            'upload_files' => [
                UploadedFile::fake()->create('SOP ITE 001.pdf', 20, 'application/pdf'),
                UploadedFile::fake()->create('SOP - ITE - 002.pdf', 20, 'application/pdf'),
                UploadedFile::fake()->create('FRM ITE 03 A.pdf', 20, 'application/pdf'),
            ],
        ]);

        $resp->assertOk()->assertJson([
            'success' => true,
            'warning' => null,
            'details' => [],
        ]);

        $this->assertNotNull($docSpace->fresh()->file_path);
        $this->assertNotNull($docSpacedDash->fresh()->file_path);
        $this->assertNotNull($docColonPipe->fresh()->file_path);
    }

    public function test_mlod_internal_import_and_sync_btn_normalize_dept_and_div_codes_to_master_names(): void
    {
        $dc = $this->makeDcCenterUser();

        $regular = User::create([
            'username' => 'reg_sync_' . uniqid(),
            'email' => 'reg_sync_' . uniqid() . '@example.com',
            'password' => Hash::make('password123'),
            'nama_lengkap' => 'Regular User',
            'nik' => random_int(10000000, 99999999),
            'role' => 'user',
            'departemen' => 'Engineering',
            'bagian' => 'Manufacturing',
            'jabatan' => 'Staff',
            'is_active' => true,
        ]);

        // 1. Existing rows stored with dept/div codes + 1 unknown dept code
        $rowEng = ImsMasterDocument::create([
            'doc_number' => 'SOP/SYNC/001-' . uniqid(),
            'doc_title' => 'Sync ENG',
            'type_of_doc' => 'SOP',
            'dept' => 'ENG',
            'div' => 'MFG',
            'revision_number' => 0,
            'status' => 'Aktif',
        ]);

        $rowUnknown = ImsMasterDocument::create([
            'doc_number' => 'SOP/SYNC/002-' . uniqid(),
            'doc_title' => 'Sync Unknown',
            'type_of_doc' => 'SOP',
            'dept' => 'ZZZ_UNKNOWN',
            'div' => 'TEC',
            'revision_number' => 0,
            'status' => 'Aktif',
        ]);

        $admin = User::create([
            'username' => 'adm_sync_' . uniqid(),
            'email' => 'adm_sync_' . uniqid() . '@example.com',
            'password' => Hash::make('password123'),
            'nama_lengkap' => 'Admin Sync',
            'nik' => random_int(10000000, 99999999),
            'role' => 'admin',
            'departemen' => 'IMS',
            'bagian' => 'Document Control',
            'jabatan' => 'admin',
            'is_active' => true,
        ]);

        // Non-admin (including DC Center & regular user) forbidden from sync-org
        $this->actingAs($regular)
            ->postJson(route('ims.document-control.mlod.internal.sync-org'))
            ->assertForbidden();
        $this->actingAs($dc)
            ->postJson(route('ims.document-control.mlod.internal.sync-org'))
            ->assertForbidden();

        // Only Admin sees Sync Dept button and can execute sync-org
        $this->actingAs($dc)->get(route('ims.document-control.mlod.index'))
            ->assertOk()
            ->assertDontSee('syncMlodInternalOrg()');

        $this->actingAs($admin)->get(route('ims.document-control.mlod.index'))
            ->assertOk()
            ->assertSee('syncMlodInternalOrg()');

        $syncResp = $this->actingAs($admin)
            ->postJson(route('ims.document-control.mlod.internal.sync-org'));

        $syncResp->assertOk()->assertJson([
            'success' => true,
            'status' => 'warning',
        ]);
        $this->assertContains('ZZZ_UNKNOWN', $syncResp->json('details'));

        $this->assertSame('Engineering', $rowEng->fresh()->dept);
        $this->assertSame('Manufacturing', $rowEng->fresh()->div);
        $this->assertSame('Technical', $rowUnknown->fresh()->div);

        // 2. Future Excel/CSV import using codes auto-maps to official names
        $importedNum = 'SOP/AUTO-MAP/' . uniqid();
        $csv = implode("\n", [
            'Doc. Number,Doc. Title,Type of Doc,Dept,Div,Versi,Issue Date,Revision Date,Usage Status,PIC',
            "{$importedNum},Auto Map Dept,SOP,PRD,MFG,0,2026-12-01,,Aktif,Budi",
        ]);

        $importResp = $this->actingAs($dc)->postJson(route('ims.document-control.mlod.internal.import'), [
            'import_file' => UploadedFile::fake()->createWithContent('mlod-automap.csv', $csv),
        ]);
        $importResp->assertOk();

        $this->assertDatabaseHas('ims_master_documents', [
            'doc_number' => $importedNum,
            'dept' => 'Production',
            'div' => 'Manufacturing',
        ]);
    }

    public function test_mlod_external_and_archive_support_multiselect_source_and_year_filters_and_export(): void
    {
        $dc = $this->makeDcCenterUser();

        $srcIso = 'ISO_FLT_' . uniqid();
        $srcBpom = 'BPOM_FLT_' . uniqid();

        ImsExternalDocument::create([
            'year_of_issue' => 2024,
            'doc_title' => 'Ext Doc 1',
            'source' => $srcIso,
            'status' => 'Aktif',
            'created_by' => $dc->id,
            'updated_by' => $dc->id,
        ]);
        ImsExternalDocument::create([
            'year_of_issue' => 2025,
            'doc_title' => 'Ext Doc 2',
            'source' => $srcBpom,
            'status' => 'Aktif',
            'created_by' => $dc->id,
            'updated_by' => $dc->id,
        ]);
        ImsExternalDocument::create([
            'year_of_issue' => 2023,
            'doc_title' => 'Ext Doc 3',
            'source' => $srcIso,
            'status' => 'Aktif',
            'created_by' => $dc->id,
            'updated_by' => $dc->id,
        ]);

        $extData = $this->actingAs($dc)->getJson(route('ims.document-control.mlod.data', [
            'tab' => 'external',
            'source' => "{$srcIso},{$srcBpom}",
            'year' => '2024,2025',
        ]));
        $extData->assertOk();
        $this->assertCount(2, $extData->json('data'));

        $extExport = $this->actingAs($dc)->get(route('ims.document-control.mlod.external.export', [
            'source' => $srcIso,
            'year' => '2024',
        ]));
        $extExport->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $extExport->headers->get('Content-Type'));

        $arcSrcA = 'ARC_A_' . uniqid();
        $arcSrcB = 'ARC_B_' . uniqid();

        ImsArchiveDocument::create([
            'year' => 2021,
            'doc_title' => 'Arc Doc 1',
            'source' => $arcSrcA,
            'status' => 'Tersimpan',
            'created_by' => $dc->id,
            'updated_by' => $dc->id,
        ]);
        ImsArchiveDocument::create([
            'year' => 2022,
            'doc_title' => 'Arc Doc 2',
            'source' => $arcSrcB,
            'status' => 'Tersimpan',
            'created_by' => $dc->id,
            'updated_by' => $dc->id,
        ]);

        $arcData = $this->actingAs($dc)->getJson(route('ims.document-control.mlod.data', [
            'tab' => 'archive',
            'source' => "{$arcSrcA},{$arcSrcB}",
            'year' => '2021',
        ]));
        $arcData->assertOk();
        $this->assertCount(1, $arcData->json('data'));
        $this->assertSame($arcSrcA, $arcData->json('data.0.source'));

        $arcExport = $this->actingAs($dc)->get(route('ims.document-control.mlod.archive.export', [
            'source' => $arcSrcA,
            'year' => '2021',
        ]));
        $arcExport->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $arcExport->headers->get('Content-Type'));
    }

    public function test_mlod_all_tabs_import_normalize_dept_and_div_codes_to_master_names(): void
    {
        $dc = $this->makeDcCenterUser();

        $deptHr = \App\Models\Department::firstOrCreate(
            ['code' => 'THRG'],
            ['name' => 'Human Resources & GA Test', 'is_active' => true]
        );
        $deptEng = \App\Models\Department::firstOrCreate(
            ['code' => 'TENG-M'],
            ['name' => 'Engineering Maintenance Test', 'is_active' => true]
        );

        // Two departments sharing the same division code "TOPR"
        \App\Models\Division::firstOrCreate(
            ['department_id' => $deptHr->id, 'code' => 'TOPR'],
            ['name' => 'HR Operations Test', 'is_active' => true]
        );
        \App\Models\Division::firstOrCreate(
            ['department_id' => $deptEng->id, 'code' => 'TOPR'],
            ['name' => 'Engineering Operations Test', 'is_active' => true]
        );

        // 1. MLOD Internal: spacing/dash variations on dept code + dept-scoped div code
        $intDocHr = 'SOP/NORM/HR-' . uniqid();
        $intDocEng = 'SOP/NORM/ENG-' . uniqid();
        $intCsv = implode("\n", [
            'Doc. Number,Doc. Title,Type of Doc,Dept,Div,Versi,Issue Date,Revision Date,Usage Status,PIC',
            "{$intDocHr},Norm HR Doc,SOP,thrg,topr,0,2026-12-01,,Aktif,Andi",
            "{$intDocEng},Norm Eng Doc,SOP,teng m,TOPR,0,2026-12-01,,Aktif,Budi",
        ]);

        $this->actingAs($dc)->postJson(route('ims.document-control.mlod.internal.import'), [
            'import_file' => UploadedFile::fake()->createWithContent('internal-norm.csv', $intCsv),
        ])->assertOk();

        $this->assertDatabaseHas('ims_master_documents', [
            'doc_number' => $intDocHr,
            'dept' => 'Human Resources & GA Test',
            'div' => 'HR Operations Test',
        ]);
        $this->assertDatabaseHas('ims_master_documents', [
            'doc_number' => $intDocEng,
            'dept' => 'Engineering Maintenance Test',
            'div' => 'Engineering Operations Test',
        ]);

        // 2. MLOD External: dept/div codes normalized to official names; non-master sources preserved
        $extTitleDept = 'Ext Norm Dept ' . uniqid();
        $extTitleBpom = 'Ext Keep BPOM ' . uniqid();
        $extCsv = implode("\n", [
            'Year Of Issue,Doc. Title,Source,Status',
            "2026,{$extTitleDept},thrg,Aktif",
            "2026,{$extTitleBpom},BPOM,Aktif",
        ]);

        $this->actingAs($dc)->postJson(route('ims.document-control.mlod.external.import'), [
            'import_file' => UploadedFile::fake()->createWithContent('external-norm.csv', $extCsv),
        ])->assertOk();

        $this->assertDatabaseHas('ims_external_documents', [
            'doc_title' => $extTitleDept,
            'source' => 'Human Resources & GA Test',
        ]);
        $this->assertDatabaseHas('ims_external_documents', [
            'doc_title' => $extTitleBpom,
            'source' => 'BPOM',
        ]);

        // Re-importing same External doc with official name instead of code is caught as duplicate (422)
        $extDupCsv = implode("\n", [
            'Year Of Issue,Doc. Title,Source,Status',
            "2026,{$extTitleDept},Human Resources & GA Test,Aktif",
        ]);
        $this->actingAs($dc)->postJson(route('ims.document-control.mlod.external.import'), [
            'import_file' => UploadedFile::fake()->createWithContent('external-dup.csv', $extDupCsv),
        ])->assertStatus(422);

        // 3. MLOD Archive: dept/div codes normalized to official names; non-master sources preserved
        $arcTitleDept = 'Arc Norm Dept ' . uniqid();
        $arcTitleIso = 'Arc Keep ISO ' . uniqid();
        $arcCsv = implode("\n", [
            'Year,Doc. Title,Source,Status',
            "2025,{$arcTitleDept},teng m,Tersimpan",
            "2025,{$arcTitleIso},ISO 9001,Tersimpan",
        ]);

        $this->actingAs($dc)->postJson(route('ims.document-control.mlod.archive.import'), [
            'import_file' => UploadedFile::fake()->createWithContent('archive-norm.csv', $arcCsv),
        ])->assertOk();

        $this->assertDatabaseHas('ims_archive_documents', [
            'doc_title' => $arcTitleDept,
            'source' => 'Engineering Maintenance Test',
        ]);
        $this->assertDatabaseHas('ims_archive_documents', [
            'doc_title' => $arcTitleIso,
            'source' => 'ISO 9001',
        ]);
    }

    public function test_mlod_all_tabs_filter_and_export_preserve_commas_in_array_values(): void
    {
        $dc = $this->makeDcCenterUser();

        $commaDept = 'Health, Safety, Environment';
        $commaDiv = 'Safety, Health & Env';

        ImsMasterDocument::create([
            'doc_number' => 'SOP/HSE/001-' . uniqid(),
            'doc_title' => 'HSE Policy Doc',
            'type_of_doc' => 'SOP',
            'dept' => $commaDept,
            'div' => $commaDiv,
            'revision_number' => 0,
            'status' => 'Aktif',
        ]);

        ImsMasterDocument::create([
            'doc_number' => 'SOP/OTHER/002-' . uniqid(),
            'doc_title' => 'Other Dept Doc',
            'type_of_doc' => 'SOP',
            'dept' => 'Engineering',
            'div' => 'Manufacturing',
            'revision_number' => 0,
            'status' => 'Aktif',
        ]);

        $intResp = $this->actingAs($dc)->getJson(route('ims.document-control.mlod.data', [
            'tab' => 'internal',
            'dept' => [$commaDept],
            'div' => [$commaDiv],
        ]));
        $intResp->assertOk();
        $intRows = $intResp->json('data');
        $this->assertCount(1, $intRows);
        $this->assertSame($commaDept, $intRows[0]['dept']);
        $this->assertSame($commaDiv, $intRows[0]['div']);

        $this->actingAs($dc)->get(route('ims.document-control.mlod.internal.export', [
            'dept' => [$commaDept],
            'div' => [$commaDiv],
        ]))->assertOk();

        ImsExternalDocument::create([
            'year_of_issue' => 2026,
            'doc_title' => 'HSE External Reg ' . uniqid(),
            'source' => $commaDept,
            'status' => 'Aktif',
            'created_by' => $dc->id,
            'updated_by' => $dc->id,
        ]);

        $extResp = $this->actingAs($dc)->getJson(route('ims.document-control.mlod.data', [
            'tab' => 'external',
            'source' => [$commaDept],
        ]));
        $extResp->assertOk();
        $this->assertCount(1, $extResp->json('data'));
        $this->assertSame($commaDept, $extResp->json('data.0.source'));

        $this->actingAs($dc)->get(route('ims.document-control.mlod.external.export', [
            'source' => [$commaDept],
        ]))->assertOk();

        ImsArchiveDocument::create([
            'year' => 2025,
            'doc_title' => 'HSE Archive Doc ' . uniqid(),
            'source' => $commaDept,
            'status' => 'Tersimpan',
            'created_by' => $dc->id,
            'updated_by' => $dc->id,
        ]);

        $arcResp = $this->actingAs($dc)->getJson(route('ims.document-control.mlod.data', [
            'tab' => 'archive',
            'source' => [$commaDept],
        ]));
        $arcResp->assertOk();
        $this->assertCount(1, $arcResp->json('data'));
        $this->assertSame($commaDept, $arcResp->json('data.0.source'));

        $this->actingAs($dc)->get(route('ims.document-control.mlod.archive.export', [
            'source' => [$commaDept],
        ]))->assertOk();
    }
}
