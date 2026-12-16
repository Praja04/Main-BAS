<?php

namespace App\Services\IMS;

use App\Models\IMS\ImsArchiveDocument;
use App\Models\IMS\ImsDocumentHistory;
use App\Models\IMS\ImsDocumentRequest;
use App\Models\IMS\ImsExternalDocument;
use App\Models\IMS\ImsMasterDocument;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use setasign\Fpdi\PdfParser\PdfParserException;
use setasign\Fpdi\Tcpdf\Fpdi;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class PdfWatermarkService
{
    public function __construct(
        protected DocumentControlService $documentControlService
    ) {
    }

    /**
     * Determine whether an on-the-fly NIK watermark must be stamped for the viewer.
     * Admin, DC Center, and the document's own owner receive the clean unwatermarked PDF.
     */
    public function shouldApplyWatermark(?User $user, mixed $subject = null): bool
    {
        if (!$user) {
            return false;
        }

        if ($user->role === 'admin' || $this->documentControlService->isDcCenterUser($user)) {
            return false;
        }

        if ($subject !== null && $this->isDocumentOwner($user, $subject)) {
            return false;
        }

        return true;
    }

    /**
     * Check whether the given user is considered the owner of the document/record.
     */
    public function isDocumentOwner(User $user, mixed $subject): bool
    {
        if ($subject instanceof ImsDocumentRequest) {
            return (int) $subject->user_id === (int) $user->id;
        }

        if ($subject instanceof ImsMasterDocument) {
            $pic = strtolower(trim((string) $subject->pic));
            if ($pic !== '') {
                $fullName = strtolower(trim((string) $user->nama_lengkap));
                $username = strtolower(trim((string) $user->username));
                if (($fullName !== '' && $pic === $fullName) || ($username !== '' && $pic === $username)) {
                    return true;
                }
            }

            return ImsDocumentRequest::query()
                ->where(function ($q) use ($subject) {
                    $q->where('master_document_id', $subject->id)
                        ->orWhere('doc_number', $subject->doc_number);
                })
                ->where('user_id', $user->id)
                ->exists();
        }

        if ($subject instanceof ImsDocumentHistory) {
            if ((int) $subject->actor_id === (int) $user->id) {
                return true;
            }

            $subject->loadMissing(['documentRequest', 'masterDocument']);

            if ($subject->documentRequest && (int) $subject->documentRequest->user_id === (int) $user->id) {
                return true;
            }

            if ($subject->masterDocument && $this->isDocumentOwner($user, $subject->masterDocument)) {
                return true;
            }

            return false;
        }

        if ($subject instanceof ImsExternalDocument || $subject instanceof ImsArchiveDocument) {
            return (int) $subject->created_by === (int) $user->id;
        }

        return false;
    }

    /**
     * Resolve watermark text from the logged-in user's NIK (fallback to username).
     */
    public function resolveWatermarkText(User $user): string
    {
        $nik = trim((string) $user->nik);
        if ($nik !== '') {
            return $nik;
        }

        $username = trim((string) $user->username);
        return $username !== '' ? $username : 'USER';
    }

    /**
     * Verify whether the target file is a PDF (by extension or %PDF- magic header).
     */
    public function isPdfFile(string $fullPath, ?string $filename = null): bool
    {
        $ext = strtolower(pathinfo((string) ($filename ?: $fullPath), PATHINFO_EXTENSION));
        if ($ext === 'pdf') {
            return true;
        }

        if (!is_file($fullPath) || !is_readable($fullPath)) {
            return false;
        }

        $handle = @fopen($fullPath, 'rb');
        if ($handle === false) {
            return false;
        }

        $header = fread($handle, 5);
        fclose($handle);

        return $header === '%PDF-';
    }

    /**
     * Stamp a diagonal tiled semi-transparent watermark onto every page of an existing PDF.
     */
    public function applyDiagonalTiledWatermark(string $sourceFullPath, string $watermarkText): string
    {
        $tempNormalizedPath = null;

        try {
            $pdf = $this->createFpdiInstance();

            try {
                $pageCount = $pdf->setSourceFile($sourceFullPath);
            } catch (PdfParserException $e) {
                $tempNormalizedPath = $this->normalizePdfToVersion14($sourceFullPath);
                if ($tempNormalizedPath === null) {
                    Log::warning('PDF watermark skipped: FPDI failed to parse PDF and Ghostscript fallback unavailable.', [
                        'path' => $sourceFullPath,
                        'error' => $e->getMessage(),
                    ]);
                    return (string) file_get_contents($sourceFullPath);
                }

                $pdf = $this->createFpdiInstance();
                $pageCount = $pdf->setSourceFile($tempNormalizedPath);
            }

            for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
                $tplId = $pdf->importPage($pageNo);
                $size = $pdf->getTemplateSize($tplId);
                $width = (float) $size['width'];
                $height = (float) $size['height'];
                $orientation = $width > $height ? 'L' : 'P';

                $pdf->AddPage($orientation, [$width, $height]);
                $pdf->useTemplate($tplId, 0, 0, $width, $height, true);

                $this->renderTiledWatermarkOnCurrentPage($pdf, $width, $height, $watermarkText);
            }

            return (string) $pdf->Output('', 'S');
        } catch (\Throwable $e) {
            Log::warning('PDF watermark failed, falling back to original file.', [
                'path' => $sourceFullPath,
                'error' => $e->getMessage(),
            ]);

            return (string) file_get_contents($sourceFullPath);
        } finally {
            if ($tempNormalizedPath !== null && is_file($tempNormalizedPath)) {
                @unlink($tempNormalizedPath);
            }
        }
    }

    /**
     * Build an inline or attachment HTTP response, applying watermark only when required.
     */
    public function buildFileResponse(
        string $fullPath,
        string $filename,
        string $disposition,
        ?User $user,
        mixed $subject = null
    ): Response|BinaryFileResponse {
        if ($this->isPdfFile($fullPath, $filename) && $this->shouldApplyWatermark($user, $subject)) {
            $watermarkText = $this->resolveWatermarkText($user);
            $bytes = $this->applyDiagonalTiledWatermark($fullPath, $watermarkText);

            return response($bytes, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => $disposition . '; filename="' . addslashes($filename) . '"',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            ]);
        }

        if ($disposition === 'attachment') {
            return response()->download($fullPath, $filename);
        }

        return response()->file($fullPath, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . addslashes($filename) . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }

    protected function createFpdiInstance(): Fpdi
    {
        $pdf = new Fpdi('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetAutoPageBreak(false, 0);
        $pdf->SetMargins(0, 0, 0);

        return $pdf;
    }

    protected function renderTiledWatermarkOnCurrentPage(Fpdi $pdf, float $width, float $height, string $text): void
    {
        $pdf->SetAlpha(0.15);
        $pdf->SetTextColor(120, 120, 120);
        $pdf->SetFont('helvetica', 'B', 14);

        $stepX = 46.0;
        $stepY = 34.0;
        $row = 0;

        for ($y = 6.0; $y <= $height + 16.0; $y += $stepY) {
            $offsetX = ($row % 2 === 1) ? ($stepX / 2.0) : 0.0;

            for ($x = -18.0 + $offsetX; $x <= $width + 18.0; $x += $stepX) {
                $pdf->StartTransform();
                $pdf->Rotate(35, $x, $y);
                $pdf->Text($x, $y, $text);
                $pdf->StopTransform();
            }

            $row++;
        }

        $pdf->SetAlpha(1);
    }

    /**
     * Normalize PDF 1.5+ compressed streams down to PDF 1.4 using Ghostscript when available.
     */
    protected function normalizePdfToVersion14(string $sourceFullPath): ?string
    {
        $gsBinary = $this->findGhostscriptBinary();
        if ($gsBinary === null) {
            return null;
        }

        $tmpDir = storage_path('app/private/tmp');
        if (!is_dir($tmpDir) && !@mkdir($tmpDir, 0775, true) && !is_dir($tmpDir)) {
            $tmpDir = sys_get_temp_dir();
        }

        $outputPath = $tmpDir . DIRECTORY_SEPARATOR . 'ims_pdf14_' . str_replace('.', '', uniqid('', true)) . '.pdf';

        $env = [
            'TEMP' => $tmpDir,
            'TMP' => $tmpDir,
        ];
        if (PHP_OS_FAMILY === 'Windows') {
            $systemRoot = getenv('SystemRoot') ?: 'C:\\Windows';
            $env['SystemRoot'] = $systemRoot;
            $env['WINDIR'] = getenv('WINDIR') ?: $systemRoot;
        }

        $process = new Process([
            $gsBinary,
            '-sDEVICE=pdfwrite',
            '-dCompatibilityLevel=1.4',
            '-dNOPAUSE',
            '-dQUIET',
            '-dBATCH',
            '-sOutputFile=' . $outputPath,
            $sourceFullPath,
        ], null, $env);
        $process->setTimeout(30);
        $process->run();

        if (!$process->isSuccessful() || !is_file($outputPath) || filesize($outputPath) === 0) {
            Log::warning('Ghostscript PDF normalization failed.', [
                'binary' => $gsBinary,
                'exit_code' => $process->getExitCode(),
                'stderr' => trim($process->getErrorOutput()),
                'stdout' => trim($process->getOutput()),
            ]);

            if (is_file($outputPath)) {
                @unlink($outputPath);
            }

            return null;
        }

        return $outputPath;
    }

    protected function findGhostscriptBinary(): ?string
    {
        $configured = env('GHOSTSCRIPT_BINARY');
        if (is_string($configured) && $configured !== '' && is_file($configured)) {
            return $configured;
        }

        $finder = new ExecutableFinder();
        foreach (['gs', 'gswin64c', 'gswin32c'] as $candidate) {
            $found = $finder->find($candidate);
            if ($found !== null) {
                return $found;
            }
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $patterns = [
                'C:\\Program Files\\gs\\*\\bin\\gswin64c.exe',
                'C:\\Program Files\\gs\\*\\bin\\gswin32c.exe',
                'C:\\Program Files (x86)\\gs\\*\\bin\\gswin32c.exe',
            ];

            foreach ($patterns as $pattern) {
                $matches = glob($pattern) ?: [];
                if ($matches !== []) {
                    rsort($matches, SORT_NATURAL);
                    foreach ($matches as $match) {
                        if (is_file($match)) {
                            return $match;
                        }
                    }
                }
            }
        }

        return null;
    }
}
