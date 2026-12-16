<?php

namespace Tests\Feature;

use App\Models\IMS\ImsArchiveDocument;
use App\Models\IMS\ImsDocumentHistory;
use App\Models\IMS\ImsDocumentRequest;
use App\Models\IMS\ImsExternalDocument;
use App\Models\IMS\ImsMasterDocument;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class ImsPdfWatermarkTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeUser(array $overrides = []): User
    {
        $suffix = uniqid();

        return User::create(array_merge([
            'username' => 'wmuser_' . $suffix,
            'password' => Hash::make('password123'),
            'nama_lengkap' => 'Watermark User ' . $suffix,
            'nik' => 'NIK-' . strtoupper($suffix),
            'role' => 'user',
            'departemen' => 'Engineering',
            'bagian' => 'Manufacturing',
            'jabatan' => 'Staff',
            'is_active' => true,
        ], $overrides));
    }

    protected function makeSamplePdfBytes(string $title = 'Sample Document'): string
    {
        return Pdf::loadHTML('<html><body><h1>' . e($title) . '</h1><p>Test PDF Body</p></body></html>')
            ->setPaper('a4', 'portrait')
            ->output();
    }

    protected function extractResponseBytes($response): string
    {
        $base = $response->baseResponse;
        if ($base instanceof BinaryFileResponse) {
            return (string) file_get_contents($base->getFile()->getPathname());
        }

        if ($base instanceof HttpResponse) {
            return (string) $base->getContent();
        }

        return (string) $response->getContent();
    }

    protected function extractReadablePdfText(string $pdfBytes): string
    {
        $chunks = [$pdfBytes];

        if (preg_match_all('/stream[\r\n]+(.*?)[\r\n]+endstream/s', $pdfBytes, $matches)) {
            foreach ($matches[1] as $stream) {
                $inflated = @gzuncompress($stream);
                if ($inflated !== false) {
                    $chunks[] = $inflated;
                }
            }
        }

        return implode("\n", $chunks);
    }

    public function test_rfd_attachment_and_export_watermark_only_for_non_owner_non_admin_non_dc_center(): void
    {
        Storage::fake('public');

        $owner = $this->makeUser(['nik' => '20260001', 'nama_lengkap' => 'Owner User']);
        $otherUser = $this->makeUser(['nik' => '20269999', 'nama_lengkap' => 'Other Viewer']);
        $admin = $this->makeUser(['nik' => '20268888', 'role' => 'admin']);
        $dcCenter = $this->makeUser(['nik' => '20267777', 'departemen' => 'IMS', 'jabatan' => 'dc_center']);

        $rawPdf = $this->makeSamplePdfBytes('Original RFD Attachment');
        $filePath = 'ims/documents/sample-rfd.pdf';
        Storage::disk('public')->put($filePath, $rawPdf);

        $docRequest = ImsDocumentRequest::create([
            'req_number' => 'RFD-WM-' . uniqid(),
            'request_date' => now()->toDateString(),
            'issue_date' => now()->toDateString(),
            'user_id' => $owner->id,
            'requester_name' => $owner->nama_lengkap,
            'dept' => 'Engineering',
            'div' => 'Manufacturing',
            'type_of_req' => 'New Doc.',
            'type_of_doc' => 'SOP',
            'doc_number' => 'SOP/WM/' . uniqid(),
            'doc_title' => 'SOP Watermark Test',
            'detail_before' => '-',
            'detail_after' => 'New SOP',
            'file_path' => $filePath,
            'original_file_name' => 'sample-rfd.pdf',
            'current_step_order' => 1,
            'current_step_role' => 'DH',
            'status' => 'Pending',
        ]);

        // 1. Other regular user: inline view AND download should have viewer NIK watermark
        $inlineResp = $this->actingAs($otherUser)->get(route('ims.document-control.download', $docRequest));
        $inlineResp->assertOk();
        $inlineBytes = $this->extractResponseBytes($inlineResp);
        $this->assertStringContainsString('20269999', $this->extractReadablePdfText($inlineBytes));

        $dlResp = $this->actingAs($otherUser)->get(route('ims.document-control.download', [$docRequest, 'download' => 1]));
        $dlResp->assertOk();
        $dlBytes = $this->extractResponseBytes($dlResp);
        $this->assertStringContainsString('20269999', $this->extractReadablePdfText($dlBytes));

        // RFD Form PDF export for other user should also have viewer NIK watermark
        $exportOtherResp = $this->actingAs($otherUser)->get(route('ims.document-control.pdf', $docRequest));
        $exportOtherResp->assertOk();
        $exportOtherBytes = $this->extractResponseBytes($exportOtherResp);
        $this->assertStringContainsString('20269999', $this->extractReadablePdfText($exportOtherBytes));

        // 2. Owner should get unwatermarked original PDF and unwatermarked RFD Form PDF
        $ownerResp = $this->actingAs($owner)->get(route('ims.document-control.download', $docRequest));
        $ownerResp->assertOk();
        $ownerBytes = $this->extractResponseBytes($ownerResp);
        $this->assertSame($rawPdf, $ownerBytes);
        $this->assertStringNotContainsString('20260001', $this->extractReadablePdfText($ownerBytes));

        $exportOwnerResp = $this->actingAs($owner)->get(route('ims.document-control.pdf', $docRequest));
        $exportOwnerResp->assertOk();
        $this->assertStringNotContainsString('20260001', $this->extractReadablePdfText($this->extractResponseBytes($exportOwnerResp)));

        // 3. Admin & DC Center should get unwatermarked PDFs
        $adminResp = $this->actingAs($admin)->get(route('ims.document-control.download', $docRequest));
        $adminResp->assertOk();
        $this->assertSame($rawPdf, $this->extractResponseBytes($adminResp));

        $dcResp = $this->actingAs($dcCenter)->get(route('ims.document-control.download', $docRequest));
        $dcResp->assertOk();
        $this->assertSame($rawPdf, $this->extractResponseBytes($dcResp));

        // 4. Original file on disk must remain untouched
        $this->assertSame($rawPdf, Storage::disk('public')->get($filePath));
    }

    public function test_mlod_internal_history_external_and_archive_pdf_watermark_rules(): void
    {
        Storage::fake('public');

        $picOwner = $this->makeUser(['nik' => '20261111', 'nama_lengkap' => 'PIC Owner']);
        $otherUser = $this->makeUser(['nik' => '20262222', 'nama_lengkap' => 'Regular Reader']);
        $noNikUser = $this->makeUser(['nik' => null, 'username' => 'reader_nonik']);
        $dcCenter = $this->makeUser(['nik' => '20263333', 'departemen' => 'IMS', 'jabatan' => 'dc_center']);

        $internalPdf = $this->makeSamplePdfBytes('MLOD Internal');
        $historyPdf = $this->makeSamplePdfBytes('MLOD History');
        $externalPdf = $this->makeSamplePdfBytes('MLOD External');
        $archivePdf = $this->makeSamplePdfBytes('MLOD Archive');

        Storage::disk('public')->put('ims/mlod/internal/doc.pdf', $internalPdf);
        Storage::disk('public')->put('ims/mlod/internal/hist.pdf', $historyPdf);
        Storage::disk('public')->put('ims/mlod/external/ext.pdf', $externalPdf);
        Storage::disk('public')->put('ims/mlod/external/ext.xlsx', 'EXCEL-BINARY-CONTENT');
        Storage::disk('public')->put('ims/mlod/archive/arc.pdf', $archivePdf);

        $master = ImsMasterDocument::create([
            'doc_number' => 'SOP/MLOD/001',
            'doc_title' => 'SOP MLOD Watermark',
            'type_of_doc' => 'SOP',
            'dept' => 'Engineering',
            'div' => 'Manufacturing',
            'revision_number' => 1,
            'status' => 'Aktif',
            'pic' => 'PIC Owner',
            'file_path' => 'ims/mlod/internal/doc.pdf',
            'original_file_name' => 'doc.pdf',
        ]);

        $history = ImsDocumentHistory::create([
            'master_document_id' => $master->id,
            'actor_id' => $dcCenter->id,
            'actor_name' => $dcCenter->nama_lengkap,
            'event_type' => 'Issued',
            'source' => 'RFD',
            'doc_number' => $master->doc_number,
            'doc_title' => $master->doc_title,
            'revision_number' => 1,
            'status' => 'Aktif',
            'file_path' => 'ims/mlod/internal/hist.pdf',
            'original_file_name' => 'hist.pdf',
            'event_at' => now(),
        ]);

        $externalPdfDoc = ImsExternalDocument::create([
            'year_of_issue' => 2026,
            'doc_title' => 'External PDF',
            'source' => 'ISO',
            'status' => 'Aktif',
            'file_path' => 'ims/mlod/external/ext.pdf',
            'original_file_name' => 'ext.pdf',
            'created_by' => $dcCenter->id,
        ]);

        $externalXlsxDoc = ImsExternalDocument::create([
            'year_of_issue' => 2026,
            'doc_title' => 'External Excel',
            'source' => 'ISO',
            'status' => 'Aktif',
            'file_path' => 'ims/mlod/external/ext.xlsx',
            'original_file_name' => 'ext.xlsx',
            'created_by' => $dcCenter->id,
        ]);

        $archiveDoc = ImsArchiveDocument::create([
            'year' => 2026,
            'doc_title' => 'Archive PDF',
            'source' => 'IMS',
            'status' => 'Tersimpan',
            'file_path' => 'ims/mlod/archive/arc.pdf',
            'original_file_name' => 'arc.pdf',
            'created_by' => $dcCenter->id,
        ]);

        // Non-owner regular user gets watermarked PDF on internal view/download, history view/download, external PDF, archive PDF
        $internalView = $this->actingAs($otherUser)->get(route('ims.document-control.mlod.internal.view', $master));
        $internalView->assertOk();
        $this->assertStringContainsString('20262222', $this->extractReadablePdfText($this->extractResponseBytes($internalView)));

        $internalDownload = $this->actingAs($otherUser)->get(route('ims.document-control.mlod.internal.download', $master));
        $internalDownload->assertOk();
        $this->assertStringContainsString('20262222', $this->extractReadablePdfText($this->extractResponseBytes($internalDownload)));

        $historyView = $this->actingAs($otherUser)->get(route('ims.document-control.mlod.internal.history.view', $history));
        $historyView->assertOk();
        $this->assertStringContainsString('20262222', $this->extractReadablePdfText($this->extractResponseBytes($historyView)));

        $historyDownload = $this->actingAs($otherUser)->get(route('ims.document-control.mlod.internal.history.download', $history));
        $historyDownload->assertOk();
        $this->assertStringContainsString('20262222', $this->extractReadablePdfText($this->extractResponseBytes($historyDownload)));

        $extPdfResp = $this->actingAs($otherUser)->get(route('ims.document-control.mlod.external.download', $externalPdfDoc));
        $extPdfResp->assertOk();
        $this->assertStringContainsString('20262222', $this->extractReadablePdfText($this->extractResponseBytes($extPdfResp)));

        $arcPdfResp = $this->actingAs($otherUser)->get(route('ims.document-control.mlod.archive.download', $archiveDoc));
        $arcPdfResp->assertOk();
        $this->assertStringContainsString('20262222', $this->extractReadablePdfText($this->extractResponseBytes($arcPdfResp)));

        // Non-PDF file (.xlsx) must NOT be touched by watermark service
        $extXlsxResp = $this->actingAs($otherUser)->get(route('ims.document-control.mlod.external.download', $externalXlsxDoc));
        $extXlsxResp->assertOk();
        $this->assertSame('EXCEL-BINARY-CONTENT', $this->extractResponseBytes($extXlsxResp));

        // User without NIK falls back to username as watermark
        $noNikResp = $this->actingAs($noNikUser)->get(route('ims.document-control.mlod.internal.view', $master));
        $noNikResp->assertOk();
        $this->assertStringContainsString('reader_nonik', $this->extractReadablePdfText($this->extractResponseBytes($noNikResp)));

        // PIC owner of MLOD internal & its history gets clean unwatermarked PDF
        $picInternalResp = $this->actingAs($picOwner)->get(route('ims.document-control.mlod.internal.view', $master));
        $picInternalResp->assertOk();
        $this->assertSame($internalPdf, $this->extractResponseBytes($picInternalResp));

        $picHistoryResp = $this->actingAs($picOwner)->get(route('ims.document-control.mlod.internal.history.view', $history));
        $picHistoryResp->assertOk();
        $this->assertSame($historyPdf, $this->extractResponseBytes($picHistoryResp));

        // DC Center gets clean unwatermarked PDF everywhere
        $dcInternalResp = $this->actingAs($dcCenter)->get(route('ims.document-control.mlod.internal.view', $master));
        $dcInternalResp->assertOk();
        $this->assertSame($internalPdf, $this->extractResponseBytes($dcInternalResp));
    }
}
