<?php

namespace App\Console\Commands;

use App\Models\IMS\ImsArchiveDocument;
use App\Models\IMS\ImsDocumentHistory;
use App\Models\IMS\ImsDocumentRequest;
use App\Models\IMS\ImsExternalDocument;
use App\Models\IMS\ImsMasterDocument;
use App\Services\IMS\MlodImportService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class NormalizeMlodFilenamesCommand extends Command
{
    protected $signature = 'mlod:normalize-filenames {--dry-run : Preview perubahan nama file tanpa mengubah disk atau database}';

    protected $description = 'Merapikan nama file MLOD (Internal, External, Archive) di disk sekaligus memperbarui path di database';

    public function handle(MlodImportService $importService): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $disk = Storage::disk('public');

        $stats = [
            'renamed' => 0,
            'skipped' => 0,
            'missing' => 0,
            'errors' => 0,
        ];

        $this->info($dryRun
            ? '=== DRY RUN: Preview Normalisasi Nama File MLOD ==='
            : '=== Menjalankan Normalisasi Nama File MLOD ===');

        // 1. MLOD Internal (Master Documents + sync matching history/request paths)
        ImsMasterDocument::query()
            ->whereNotNull('file_path')
            ->where('file_path', 'like', 'ims/mlod/internal/%')
            ->orderBy('id')
            ->chunkById(200, function ($docs) use ($importService, $disk, $dryRun, &$stats) {
                foreach ($docs as $doc) {
                    $oldPath = (string) $doc->file_path;
                    $ext = strtolower(pathinfo($oldPath, PATHINFO_EXTENSION) ?: 'pdf');
                    $targetName = $importService->buildInternalStorageFilename(
                        (string) $doc->doc_number,
                        (int) ($doc->revision_number ?? 0),
                        $ext,
                        $oldPath
                    );
                    $newPath = "ims/mlod/internal/{$targetName}";

                    $this->processRename(
                        'Internal',
                        $oldPath,
                        $newPath,
                        $disk,
                        $dryRun,
                        $stats,
                        function () use ($doc, $oldPath, $newPath) {
                            ImsMasterDocument::whereKey($doc->id)->update(['file_path' => $newPath]);
                            ImsDocumentHistory::where('file_path', $oldPath)->update(['file_path' => $newPath]);
                            ImsDocumentRequest::where('file_path', $oldPath)->update(['file_path' => $newPath]);
                        }
                    );
                }
            });

        // 2. Remaining historical MLOD Internal revision files
        ImsDocumentHistory::query()
            ->whereNotNull('file_path')
            ->where('file_path', 'like', 'ims/mlod/internal/%')
            ->orderBy('id')
            ->chunkById(200, function ($histories) use ($importService, $disk, $dryRun, &$stats) {
                foreach ($histories as $history) {
                    $oldPath = (string) $history->file_path;
                    $ext = strtolower(pathinfo($oldPath, PATHINFO_EXTENSION) ?: 'pdf');
                    $targetName = $importService->buildInternalStorageFilename(
                        (string) $history->doc_number,
                        (int) ($history->revision_number ?? 0),
                        $ext,
                        $oldPath
                    );
                    $newPath = "ims/mlod/internal/{$targetName}";

                    $this->processRename(
                        'History',
                        $oldPath,
                        $newPath,
                        $disk,
                        $dryRun,
                        $stats,
                        function () use ($history, $oldPath, $newPath) {
                            ImsDocumentHistory::where('file_path', $oldPath)->update(['file_path' => $newPath]);
                            ImsDocumentRequest::where('file_path', $oldPath)->update(['file_path' => $newPath]);
                        }
                    );
                }
            });

        // 3. MLOD External
        ImsExternalDocument::query()
            ->whereNotNull('file_path')
            ->where('file_path', 'like', 'ims/mlod/external/%')
            ->orderBy('id')
            ->chunkById(200, function ($docs) use ($importService, $disk, $dryRun, &$stats) {
                foreach ($docs as $doc) {
                    $oldPath = (string) $doc->file_path;
                    $ext = strtolower(pathinfo($oldPath, PATHINFO_EXTENSION) ?: 'pdf');
                    $targetName = $importService->buildTitledStorageFilename(
                        'ims/mlod/external',
                        (int) $doc->year_of_issue,
                        (string) $doc->doc_title,
                        $ext,
                        $oldPath
                    );
                    $newPath = "ims/mlod/external/{$targetName}";

                    $this->processRename(
                        'External',
                        $oldPath,
                        $newPath,
                        $disk,
                        $dryRun,
                        $stats,
                        fn () => ImsExternalDocument::whereKey($doc->id)->update(['file_path' => $newPath])
                    );
                }
            });

        // 4. MLOD Archive
        ImsArchiveDocument::query()
            ->whereNotNull('file_path')
            ->where('file_path', 'like', 'ims/mlod/archive/%')
            ->orderBy('id')
            ->chunkById(200, function ($docs) use ($importService, $disk, $dryRun, &$stats) {
                foreach ($docs as $doc) {
                    $oldPath = (string) $doc->file_path;
                    $ext = strtolower(pathinfo($oldPath, PATHINFO_EXTENSION) ?: 'pdf');
                    $targetName = $importService->buildTitledStorageFilename(
                        'ims/mlod/archive',
                        (int) $doc->year,
                        (string) $doc->doc_title,
                        $ext,
                        $oldPath
                    );
                    $newPath = "ims/mlod/archive/{$targetName}";

                    $this->processRename(
                        'Archive',
                        $oldPath,
                        $newPath,
                        $disk,
                        $dryRun,
                        $stats,
                        fn () => ImsArchiveDocument::whereKey($doc->id)->update(['file_path' => $newPath])
                    );
                }
            });

        $this->newLine();
        $this->table(
            ['Renamed', 'Skipped (Sudah Rapi)', 'Missing (File Tidak Ada di Disk)', 'Errors'],
            [[$stats['renamed'], $stats['skipped'], $stats['missing'], $stats['errors']]]
        );

        return $stats['errors'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Move a file on disk and execute DB path update transactionally with rollback on error.
     *
     * @param  \Illuminate\Contracts\Filesystem\Filesystem  $disk
     * @param  array{renamed: int, skipped: int, missing: int, errors: int}  $stats
     */
    protected function processRename(
        string $scope,
        string $oldPath,
        string $newPath,
        $disk,
        bool $dryRun,
        array &$stats,
        callable $updateDatabase
    ): void {
        if ($oldPath === $newPath) {
            $stats['skipped']++;
            return;
        }

        if (!$disk->exists($oldPath)) {
            $stats['missing']++;
            $this->warn("[{$scope}] File hilang di disk: {$oldPath}");
            return;
        }

        if ($dryRun) {
            $stats['renamed']++;
            $this->line("[{$scope}] {$oldPath} -> {$newPath}");
            return;
        }

        $moved = false;
        try {
            DB::transaction(function () use ($disk, $oldPath, $newPath, $updateDatabase, &$moved) {
                if (!$disk->move($oldPath, $newPath)) {
                    throw new \RuntimeException("Gagal memindahkan file ke {$newPath}");
                }
                $moved = true;
                $updateDatabase();
            });

            $stats['renamed']++;
            $this->line("[{$scope}] {$oldPath} -> {$newPath}");
        } catch (Throwable $e) {
            if ($moved && $disk->exists($newPath) && !$disk->exists($oldPath)) {
                $disk->move($newPath, $oldPath);
            }
            $stats['errors']++;
            $this->error("[{$scope}] Gagal rename {$oldPath}: {$e->getMessage()}");
        }
    }
}
