<?php

namespace App\Services\IMS;

use App\Models\Department;
use App\Models\Division;
use App\Models\IMS\ImsArchiveDocument;
use App\Models\IMS\ImsDocumentHistory;
use App\Models\IMS\ImsDocumentRequest;
use App\Models\IMS\ImsExternalDocument;
use App\Models\IMS\ImsMasterDocument;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use SimpleXMLElement;
use ZipArchive;

class MlodImportService
{
    public function __construct(protected DocumentHistoryService $historyService)
    {
    }
    /**
     * Parse an uploaded .csv or .xlsx file into normalized associative rows.
     *
     * @return array<int, array<string, string>>
     */
    public function parseSpreadsheet(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $path = $file->getRealPath();

        $rawRows = $ext === 'xlsx'
            ? $this->readXlsxRows($path)
            : $this->readCsvRows($path);

        if (count($rawRows) < 2) {
            return [];
        }

        $headers = array_map(
            fn ($h) => $this->normalizeHeader((string) $h),
            $rawRows[0]
        );

        $rows = [];
        for ($i = 1, $len = count($rawRows); $i < $len; $i++) {
            $raw = $rawRows[$i];
            $assoc = [];
            $hasValue = false;

            foreach ($headers as $colIdx => $key) {
                if ($key === '') {
                    continue;
                }
                $val = trim((string) ($raw[$colIdx] ?? ''));
                if ($val !== '') {
                    $hasValue = true;
                }
                $assoc[$key] = $val;
            }

            if ($hasValue) {
                $assoc['_row_number'] = $i + 1;
                $rows[] = $assoc;
            }
        }

        return $rows;
    }

    /**
     * Import MLOD Internal records from CSV/XLSX.
     * Rejects the entire import if duplicate Doc. Numbers exist in the file or database.
     *
     * @return array{created: int, updated: int, skipped: int, issues: array<int, string>, duplicates: array<int, string>}
     */
    public function importInternal(UploadedFile $file, ?User $actor = null): array
    {
        $rows = $this->parseSpreadsheet($file);
        $created = 0;
        $updated = 0;
        $skipped = 0;
        $issues = [];
        $duplicates = [];

        if ($rows === []) {
            $issues[] = 'File Excel/CSV kosong atau tidak memiliki baris data setelah header.';
            return compact('created', 'updated', 'skipped', 'issues', 'duplicates');
        }

        $seenDocNumbers = [];
        $candidateKeys = [];

        foreach ($rows as $idx => $row) {
            $rowNum = (int) ($row['_row_number'] ?? ($idx + 2));
            $docNumber = $this->firstNonEmpty($row, ['docnumber', 'nodokumen', 'nomor']);
            $docTitle = $this->firstNonEmpty($row, ['doctitle', 'docname', 'docnametitle', 'judul']);

            if ($docNumber === '' || $docTitle === '') {
                continue;
            }

            $docKey = strtolower($docNumber);
            if (isset($seenDocNumbers[$docKey])) {
                $duplicates[] = "Baris {$rowNum} ({$docNumber}): duplikat Doc. Number di dalam file (sama dengan baris {$seenDocNumbers[$docKey]}).";
            } else {
                $seenDocNumbers[$docKey] = $rowNum;
                $candidateKeys[] = $docKey;
            }
        }

        if ($candidateKeys !== []) {
            $existingDocs = ImsMasterDocument::query()
                ->whereIn(DB::raw('LOWER(TRIM(doc_number))'), array_values(array_unique($candidateKeys)))
                ->pluck('doc_number')
                ->mapWithKeys(fn ($num) => [strtolower(trim((string) $num)) => (string) $num])
                ->all();

            foreach ($seenDocNumbers as $docKey => $rowNum) {
                if (isset($existingDocs[$docKey])) {
                    $duplicates[] = "Baris {$rowNum} ({$existingDocs[$docKey]}): Doc. Number sudah terdaftar di MLOD Internal.";
                }
            }
        }

        if ($duplicates !== []) {
            return compact('created', 'updated', 'skipped', 'issues', 'duplicates');
        }

        $deptLookup = $this->buildDepartmentLookup();
        $divLookup = $this->buildDivisionLookup();

        DB::transaction(function () use ($rows, $actor, $deptLookup, $divLookup, &$created, &$skipped, &$issues) {
            foreach ($rows as $idx => $row) {
                $rowNum = (int) ($row['_row_number'] ?? ($idx + 2));
                $docNumber = $this->firstNonEmpty($row, ['docnumber', 'nodokumen', 'nomor']);
                $docTitle = $this->firstNonEmpty($row, ['doctitle', 'docname', 'docnametitle', 'judul']);

                if ($docNumber === '' || $docTitle === '') {
                    $missing = [];
                    if ($docNumber === '') {
                        $missing[] = 'Doc. Number';
                    }
                    if ($docTitle === '') {
                        $missing[] = 'Doc. Title';
                    }
                    $issues[] = "Baris {$rowNum}: " . implode(' & ', $missing) . ' wajib diisi (dilewati).';
                    $skipped++;
                    continue;
                }

                $typeRaw = $this->firstNonEmpty($row, ['typeofdoc', 'type', 'jenisdokumen']);
                $typeOfDoc = $this->normalizeTypeOfDoc($typeRaw !== '' ? $typeRaw : 'SOP');

                $rawDept = $this->firstNonEmpty($row, ['dept', 'departemen', 'department', 'kodedept', 'deptcode']);
                $rawDiv = $this->firstNonEmpty($row, ['div', 'divisi', 'division', 'bagian', 'divisibagian', 'kodediv', 'divcode']);
                $dept = $this->resolveMasterName($rawDept !== '' ? $rawDept : null, $deptLookup);
                $div = $this->resolveDivisionName($rawDiv !== '' ? $rawDiv : null, $dept, $divLookup);

                $versiRaw = $this->firstNonEmpty($row, ['versi', 'revision', 'revisionnumber', 'rev']);
                if ($versiRaw !== '' && (!is_numeric($versiRaw) || (int) $versiRaw < 0)) {
                    $issues[] = "Baris {$rowNum} ({$docNumber}): Versi '{$versiRaw}' tidak valid, diset ke 0.";
                    $revisionNumber = 0;
                } else {
                    $revisionNumber = is_numeric($versiRaw) ? max(0, (int) $versiRaw) : 0;
                }

                $issueDateRaw = $this->firstNonEmpty($row, ['issuedate', 'tglterbit']);
                $issueDate = $this->parseDate($issueDateRaw);
                if ($issueDateRaw !== '' && $issueDateRaw !== '-' && $issueDate === null) {
                    $issues[] = "Baris {$rowNum} ({$docNumber}): format Issue Date '{$issueDateRaw}' tidak dikenali (dikosongkan).";
                }

                $revisionDateRaw = $this->firstNonEmpty($row, ['revisiondate', 'tglrevisi']);
                $revisionDate = $this->parseDate($revisionDateRaw);
                if ($revisionDateRaw !== '' && $revisionDateRaw !== '-' && $revisionDate === null) {
                    $issues[] = "Baris {$rowNum} ({$docNumber}): format Revision Date '{$revisionDateRaw}' tidak dikenali (dikosongkan).";
                }

                $statusRaw = $this->firstNonEmpty($row, ['usagestatus', 'status', 'statusdoc']);
                $status = $this->normalizeAktifStatus($statusRaw);
                $pic = $this->firstNonEmpty($row, ['pic', 'name', 'nama']) ?: null;

                $createdDoc = ImsMasterDocument::create([
                    'doc_number' => $docNumber,
                    'doc_title' => $docTitle,
                    'type_of_doc' => $typeOfDoc,
                    'dept' => $dept,
                    'div' => $div,
                    'revision_number' => $revisionNumber,
                    'issue_date' => $issueDate,
                    'revision_date' => $revisionDate,
                    'effective_date' => $revisionDate ?? $issueDate ?? now()->toDateString(),
                    'status' => $status,
                    'pic' => $pic,
                ]);

                $this->historyService->recordManualChange(
                    $createdDoc,
                    'Imported',
                    'MLOD Import',
                    $actor,
                    null,
                    'Ditambahkan melalui Import Excel/CSV.'
                );
                $created++;
            }
        });

        return compact('created', 'updated', 'skipped', 'issues', 'duplicates');
    }

    /**
     * Import MLOD External records from CSV/XLSX.
     * Rejects the entire import if duplicate records exist in the file or database.
     *
     * @return array{created: int, updated: int, skipped: int, issues: array<int, string>, duplicates: array<int, string>}
     */
    public function importExternal(UploadedFile $file, int $userId): array
    {
        $rows = $this->parseSpreadsheet($file);
        $created = 0;
        $updated = 0;
        $skipped = 0;
        $issues = [];
        $duplicates = [];

        if ($rows === []) {
            $issues[] = 'File Excel/CSV kosong atau tidak memiliki baris data setelah header.';
            return compact('created', 'updated', 'skipped', 'issues', 'duplicates');
        }

        $orgLookup = $this->buildOrganizationLookup();
        $seenKeys = [];
        $existingKeys = ImsExternalDocument::query()
            ->get(['year_of_issue', 'source', 'doc_title'])
            ->mapWithKeys(fn ($d) => [
                (int) $d->year_of_issue . '|' . strtolower(trim((string) $d->source)) . '|' . strtolower(trim((string) $d->doc_title)) => true,
            ])
            ->all();

        foreach ($rows as $idx => $row) {
            $rowNum = (int) ($row['_row_number'] ?? ($idx + 2));
            $yearRaw = $this->firstNonEmpty($row, ['yearofissue', 'year', 'tahun']);
            $docTitle = $this->firstNonEmpty($row, ['doctitle', 'docname', 'docnametitle', 'judul']);
            $rawSource = $this->firstNonEmpty($row, ['source', 'sumber', 'dept', 'departemen', 'div', 'divisi']);
            $source = $rawSource !== '' ? (string) $this->resolveMasterName($rawSource, $orgLookup) : '';

            if (!is_numeric($yearRaw) || (int) $yearRaw < 1900 || (int) $yearRaw > 2100 || $docTitle === '' || $source === '') {
                continue;
            }

            $key = (int) $yearRaw . '|' . strtolower($source) . '|' . strtolower($docTitle);
            if (isset($seenKeys[$key])) {
                $duplicates[] = "Baris {$rowNum} ({$docTitle}): duplikat data di dalam file (sama dengan baris {$seenKeys[$key]}).";
            } else {
                $seenKeys[$key] = $rowNum;
                if (isset($existingKeys[$key])) {
                    $duplicates[] = "Baris {$rowNum} ({$docTitle}): data sudah terdaftar di MLOD External.";
                }
            }
        }

        if ($duplicates !== []) {
            return compact('created', 'updated', 'skipped', 'issues', 'duplicates');
        }

        DB::transaction(function () use ($rows, $userId, $orgLookup, &$created, &$skipped, &$issues) {
            foreach ($rows as $idx => $row) {
                $rowNum = (int) ($row['_row_number'] ?? ($idx + 2));
                $yearRaw = $this->firstNonEmpty($row, ['yearofissue', 'year', 'tahun']);
                $docTitle = $this->firstNonEmpty($row, ['doctitle', 'docname', 'docnametitle', 'judul']);
                $rawSource = $this->firstNonEmpty($row, ['source', 'sumber', 'dept', 'departemen', 'div', 'divisi']);
                $source = $rawSource !== '' ? (string) $this->resolveMasterName($rawSource, $orgLookup) : '';

                $rowErrors = [];
                if (!is_numeric($yearRaw) || (int) $yearRaw < 1900 || (int) $yearRaw > 2100) {
                    $rowErrors[] = $yearRaw === ''
                        ? 'Year Of Issue wajib diisi'
                        : "Year Of Issue '{$yearRaw}' harus angka 1900-2100";
                }
                if ($docTitle === '') {
                    $rowErrors[] = 'Doc. Title wajib diisi';
                }
                if ($source === '') {
                    $rowErrors[] = 'Source wajib diisi';
                }

                if ($rowErrors !== []) {
                    $issues[] = "Baris {$rowNum}: " . implode(', ', $rowErrors) . ' (dilewati).';
                    $skipped++;
                    continue;
                }

                $year = (int) $yearRaw;
                $status = $this->normalizeAktifStatus($this->firstNonEmpty($row, ['status']));

                ImsExternalDocument::create([
                    'year_of_issue' => $year,
                    'doc_title' => $docTitle,
                    'source' => $source,
                    'status' => $status,
                    'created_by' => $userId,
                    'updated_by' => $userId,
                ]);
                $created++;
            }
        });

        return compact('created', 'updated', 'skipped', 'issues', 'duplicates');
    }

    /**
     * Import Archive records from CSV/XLSX.
     * Rejects the entire import if duplicate records exist in the file or database.
     *
     * @return array{created: int, updated: int, skipped: int, issues: array<int, string>, duplicates: array<int, string>}
     */
    public function importArchive(UploadedFile $file, int $userId): array
    {
        $rows = $this->parseSpreadsheet($file);
        $created = 0;
        $updated = 0;
        $skipped = 0;
        $issues = [];
        $duplicates = [];

        if ($rows === []) {
            $issues[] = 'File Excel/CSV kosong atau tidak memiliki baris data setelah header.';
            return compact('created', 'updated', 'skipped', 'issues', 'duplicates');
        }

        $orgLookup = $this->buildOrganizationLookup();
        $seenKeys = [];
        $existingKeys = ImsArchiveDocument::query()
            ->get(['year', 'source', 'doc_title'])
            ->mapWithKeys(fn ($d) => [
                (int) $d->year . '|' . strtolower(trim((string) $d->source)) . '|' . strtolower(trim((string) $d->doc_title)) => true,
            ])
            ->all();

        foreach ($rows as $idx => $row) {
            $rowNum = (int) ($row['_row_number'] ?? ($idx + 2));
            $yearRaw = $this->firstNonEmpty($row, ['year', 'yearofissue', 'tahun']);
            $docTitle = $this->firstNonEmpty($row, ['doctitle', 'docname', 'docnametitle', 'judul']);
            $rawSource = $this->firstNonEmpty($row, ['source', 'sumber', 'dept', 'departemen', 'div', 'divisi']);
            $source = $rawSource !== '' ? (string) $this->resolveMasterName($rawSource, $orgLookup) : '';

            if (!is_numeric($yearRaw) || (int) $yearRaw < 1900 || (int) $yearRaw > 2100 || $docTitle === '' || $source === '') {
                continue;
            }

            $key = (int) $yearRaw . '|' . strtolower($source) . '|' . strtolower($docTitle);
            if (isset($seenKeys[$key])) {
                $duplicates[] = "Baris {$rowNum} ({$docTitle}): duplikat data di dalam file (sama dengan baris {$seenKeys[$key]}).";
            } else {
                $seenKeys[$key] = $rowNum;
                if (isset($existingKeys[$key])) {
                    $duplicates[] = "Baris {$rowNum} ({$docTitle}): data sudah terdaftar di Archive.";
                }
            }
        }

        if ($duplicates !== []) {
            return compact('created', 'updated', 'skipped', 'issues', 'duplicates');
        }

        DB::transaction(function () use ($rows, $userId, $orgLookup, &$created, &$skipped, &$issues) {
            foreach ($rows as $idx => $row) {
                $rowNum = (int) ($row['_row_number'] ?? ($idx + 2));
                $yearRaw = $this->firstNonEmpty($row, ['year', 'yearofissue', 'tahun']);
                $docTitle = $this->firstNonEmpty($row, ['doctitle', 'docname', 'docnametitle', 'judul']);
                $rawSource = $this->firstNonEmpty($row, ['source', 'sumber', 'dept', 'departemen', 'div', 'divisi']);
                $source = $rawSource !== '' ? (string) $this->resolveMasterName($rawSource, $orgLookup) : '';

                $rowErrors = [];
                if (!is_numeric($yearRaw) || (int) $yearRaw < 1900 || (int) $yearRaw > 2100) {
                    $rowErrors[] = $yearRaw === ''
                        ? 'Year wajib diisi'
                        : "Year '{$yearRaw}' harus angka 1900-2100";
                }
                if ($docTitle === '') {
                    $rowErrors[] = 'Doc. Title wajib diisi';
                }
                if ($source === '') {
                    $rowErrors[] = 'Source wajib diisi';
                }

                if ($rowErrors !== []) {
                    $issues[] = "Baris {$rowNum}: " . implode(', ', $rowErrors) . ' (dilewati).';
                    $skipped++;
                    continue;
                }

                $year = (int) $yearRaw;
                $status = $this->normalizeArchiveStatus($this->firstNonEmpty($row, ['status']));

                ImsArchiveDocument::create([
                    'year' => $year,
                    'doc_title' => $docTitle,
                    'source' => $source,
                    'status' => $status,
                    'created_by' => $userId,
                    'updated_by' => $userId,
                ]);
                $created++;
            }
        });

        return compact('created', 'updated', 'skipped', 'issues', 'duplicates');
    }

    /**
     * Bulk upload PDF files to MLOD Internal, matching filenames to doc_number.
     *
     * @param  array<int, UploadedFile>  $files
     * @return array{matched: int, unmatched: array<int, string>}
     */
    public function bulkUploadInternalFiles(array $files, ?User $actor = null): array
    {
        $docs = ImsMasterDocument::all()
            ->map(function ($doc) {
                return [
                    'doc' => $doc,
                    'norm' => $this->normalizeIdentifier($doc->doc_number),
                ];
            })
            ->filter(fn ($item) => $item['norm'] !== '')
            ->sortByDesc(fn ($item) => strlen($item['norm']))
            ->values();

        $matched = 0;
        $unmatched = [];

        foreach ($files as $file) {
            $originalName = $file->getClientOriginalName();
            $baseName = pathinfo($originalName, PATHINFO_FILENAME);
            $fileNorm = $this->normalizeIdentifier($baseName);

            if ($fileNorm === '') {
                $unmatched[] = $originalName;
                continue;
            }

            $match = $docs->first(fn ($item) => $item['norm'] === $fileNorm)
                ?? $docs->first(fn ($item) => str_starts_with($fileNorm, $item['norm']));

            if (!$match) {
                $unmatched[] = $originalName;
                continue;
            }

            /** @var ImsMasterDocument $doc */
            $doc = $match['doc'];
            $previousSnapshot = $this->historyService->snapshot($doc);
            $oldPath = $doc->file_path;

            if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                $referencedInHistory = ImsDocumentHistory::where('file_path', $oldPath)->exists()
                    || ImsDocumentRequest::where('file_path', $oldPath)->exists();
                if (!$referencedInHistory) {
                    Storage::disk('public')->delete($oldPath);
                }
            }

            $ext = strtolower($file->getClientOriginalExtension() ?: pathinfo($originalName, PATHINFO_EXTENSION) ?: 'pdf');
            $storedName = $this->buildInternalStorageFilename(
                (string) $doc->doc_number,
                (int) ($doc->revision_number ?? 0),
                $ext,
                $oldPath
            );
            $path = $file->storeAs('ims/mlod/internal', $storedName, 'public');

            $doc->update([
                'file_path' => $path,
                'original_file_name' => $originalName,
            ]);

            $this->historyService->recordManualChange(
                $doc->fresh(),
                'File Uploaded',
                'MLOD Bulk Upload',
                $actor,
                $previousSnapshot,
                "File PDF diunggah massal: {$originalName}"
            );

            $matched++;
        }

        return compact('matched', 'unmatched');
    }

    /**
     * Bulk upload files to MLOD External (match by title or auto-create new rows).
     *
     * @param  array<int, UploadedFile>  $files
     * @param  array{year_of_issue: int, source: string, status: string, auto_create: bool}  $defaults
     * @return array{matched: int, created: int, skipped: array<int, string>}
     */
    public function bulkUploadExternalFiles(array $files, array $defaults, int $userId): array
    {
        $existingDocs = ImsExternalDocument::all()->keyBy(
            fn ($d) => $this->normalizeIdentifier($d->doc_title)
        );

        $matched = 0;
        $created = 0;
        $skipped = [];

        foreach ($files as $file) {
            $originalName = $file->getClientOriginalName();
            $baseTitle = trim((string) pathinfo($originalName, PATHINFO_FILENAME));
            $normTitle = $this->normalizeIdentifier($baseTitle);

            $existing = $normTitle !== '' ? ($existingDocs[$normTitle] ?? null) : null;

            if ($existing) {
                if ($existing->file_path && Storage::disk('public')->exists($existing->file_path)) {
                    Storage::disk('public')->delete($existing->file_path);
                }
                $ext = strtolower($file->getClientOriginalExtension() ?: pathinfo($originalName, PATHINFO_EXTENSION) ?: 'pdf');
                $storedName = $this->buildTitledStorageFilename(
                    'ims/mlod/external',
                    (int) $existing->year_of_issue,
                    (string) $existing->doc_title,
                    $ext,
                    $existing->file_path
                );
                $path = $file->storeAs('ims/mlod/external', $storedName, 'public');

                $existing->update([
                    'file_path' => $path,
                    'original_file_name' => $originalName,
                    'updated_by' => $userId,
                ]);
                $matched++;
            } elseif (!empty($defaults['auto_create']) && $baseTitle !== '') {
                $ext = strtolower($file->getClientOriginalExtension() ?: pathinfo($originalName, PATHINFO_EXTENSION) ?: 'pdf');
                $storedName = $this->buildTitledStorageFilename(
                    'ims/mlod/external',
                    (int) $defaults['year_of_issue'],
                    $baseTitle,
                    $ext
                );
                $path = $file->storeAs('ims/mlod/external', $storedName, 'public');

                $newDoc = ImsExternalDocument::create([
                    'year_of_issue' => (int) $defaults['year_of_issue'],
                    'doc_title' => $baseTitle,
                    'source' => $defaults['source'],
                    'status' => $defaults['status'],
                    'file_path' => $path,
                    'original_file_name' => $originalName,
                    'created_by' => $userId,
                    'updated_by' => $userId,
                ]);
                $existingDocs[$normTitle] = $newDoc;
                $created++;
            } else {
                $skipped[] = $originalName;
            }
        }

        return compact('matched', 'created', 'skipped');
    }

    /**
     * Bulk upload files to Archive (match by title or auto-create new rows).
     *
     * @param  array<int, UploadedFile>  $files
     * @param  array{year: int, source: string, status: string, auto_create: bool}  $defaults
     * @return array{matched: int, created: int, skipped: array<int, string>}
     */
    public function bulkUploadArchiveFiles(array $files, array $defaults, int $userId): array
    {
        $existingDocs = ImsArchiveDocument::all()->keyBy(
            fn ($d) => $this->normalizeIdentifier($d->doc_title)
        );

        $matched = 0;
        $created = 0;
        $skipped = [];

        foreach ($files as $file) {
            $originalName = $file->getClientOriginalName();
            $baseTitle = trim((string) pathinfo($originalName, PATHINFO_FILENAME));
            $normTitle = $this->normalizeIdentifier($baseTitle);

            $existing = $normTitle !== '' ? ($existingDocs[$normTitle] ?? null) : null;

            if ($existing) {
                if ($existing->file_path && Storage::disk('public')->exists($existing->file_path)) {
                    Storage::disk('public')->delete($existing->file_path);
                }
                $ext = strtolower($file->getClientOriginalExtension() ?: pathinfo($originalName, PATHINFO_EXTENSION) ?: 'pdf');
                $storedName = $this->buildTitledStorageFilename(
                    'ims/mlod/archive',
                    (int) $existing->year,
                    (string) $existing->doc_title,
                    $ext,
                    $existing->file_path
                );
                $path = $file->storeAs('ims/mlod/archive', $storedName, 'public');

                $existing->update([
                    'file_path' => $path,
                    'original_file_name' => $originalName,
                    'updated_by' => $userId,
                ]);
                $matched++;
            } elseif (!empty($defaults['auto_create']) && $baseTitle !== '') {
                $ext = strtolower($file->getClientOriginalExtension() ?: pathinfo($originalName, PATHINFO_EXTENSION) ?: 'pdf');
                $storedName = $this->buildTitledStorageFilename(
                    'ims/mlod/archive',
                    (int) $defaults['year'],
                    $baseTitle,
                    $ext
                );
                $path = $file->storeAs('ims/mlod/archive', $storedName, 'public');

                $newDoc = ImsArchiveDocument::create([
                    'year' => (int) $defaults['year'],
                    'doc_title' => $baseTitle,
                    'source' => $defaults['source'],
                    'status' => $defaults['status'],
                    'file_path' => $path,
                    'original_file_name' => $originalName,
                    'created_by' => $userId,
                    'updated_by' => $userId,
                ]);
                $existingDocs[$normTitle] = $newDoc;
                $created++;
            } else {
                $skipped[] = $originalName;
            }
        }

        return compact('matched', 'created', 'skipped');
    }

    /**
     * @return array<int, array<int, string>>
     */
    protected function readCsvRows(string $path): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return [];
        }

        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);
            return [];
        }

        $firstLineClean = ltrim($firstLine, "\xEF\xBB\xBF");
        $delimiter = substr_count($firstLineClean, ';') > substr_count($firstLineClean, ',') ? ';' : ',';

        rewind($handle);
        $rows = [];
        $lineNo = 0;

        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            if ($lineNo === 0 && isset($data[0])) {
                $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', $data[0]);
            }
            $rows[] = array_map(fn ($v) => trim((string) $v), $data);
            $lineNo++;
        }

        fclose($handle);

        return $rows;
    }

    /**
     * @return array<int, array<int, string>>
     */
    protected function readXlsxRows(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            return [];
        }

        $sharedStrings = [];
        $sharedXmlStr = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXmlStr !== false) {
            $sharedXml = @simplexml_load_string($sharedXmlStr);
            if ($sharedXml instanceof SimpleXMLElement) {
                foreach ($sharedXml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $text = '';
                        foreach ($si->r as $run) {
                            $text .= (string) ($run->t ?? '');
                        }
                        $sharedStrings[] = $text;
                    }
                }
            }
        }

        $sheetXmlStr = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheetXmlStr === false) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (preg_match('#^xl/worksheets/sheet\d+\.xml$#i', (string) $name)) {
                    $sheetXmlStr = $zip->getFromIndex($i);
                    break;
                }
            }
        }
        $zip->close();

        if ($sheetXmlStr === false) {
            return [];
        }

        $sheetXml = @simplexml_load_string($sheetXmlStr);
        if (!$sheetXml instanceof SimpleXMLElement || !isset($sheetXml->sheetData)) {
            return [];
        }

        $rows = [];
        foreach ($sheetXml->sheetData->row as $rowNode) {
            $rowArr = [];
            $maxIdx = -1;

            foreach ($rowNode->c as $cell) {
                $ref = (string) $cell['r'];
                $colIdx = $this->columnLettersToIndex($ref);
                if ($colIdx < 0) {
                    $colIdx = $maxIdx + 1;
                }
                $maxIdx = max($maxIdx, $colIdx);

                $type = (string) $cell['t'];
                $val = '';
                if ($type === 's') {
                    $idx = (int) ($cell->v ?? -1);
                    $val = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    if (isset($cell->is->t)) {
                        $val = (string) $cell->is->t;
                    } else {
                        foreach ($cell->is->r ?? [] as $r) {
                            $val .= (string) ($r->t ?? '');
                        }
                    }
                } else {
                    $val = (string) ($cell->v ?? '');
                }

                $rowArr[$colIdx] = trim($val);
            }

            if ($maxIdx >= 0) {
                for ($c = 0; $c <= $maxIdx; $c++) {
                    $rowArr[$c] = $rowArr[$c] ?? '';
                }
                ksort($rowArr);
                $rows[] = $rowArr;
            }
        }

        return $rows;
    }

    protected function columnLettersToIndex(string $cellRef): int
    {
        if (!preg_match('/^([A-Z]+)/i', $cellRef, $m)) {
            return -1;
        }
        $letters = strtoupper($m[1]);
        $index = 0;
        for ($i = 0, $len = strlen($letters); $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }

        return $index - 1;
    }

    protected function normalizeHeader(string $header): string
    {
        return (string) preg_replace('/[^a-z0-9]/', '', strtolower($header));
    }

    /**
     * Synchronize existing MLOD Internal dept & div values from Master codes to official names.
     *
     * @return array{updated_rows: int, updated_dept: int, updated_div: int, unmapped_depts: array<int, string>}
     */
    public function syncMasterDeptAndDiv(): array
    {
        $deptLookup = $this->buildDepartmentLookup();
        $divLookup = $this->buildDivisionLookup();
        $validDeptNames = Department::query()
            ->pluck('name')
            ->map(fn ($name) => strtolower(trim((string) $name)))
            ->filter(fn ($name) => $name !== '')
            ->flip()
            ->all();

        $updatedRows = 0;
        $updatedDept = 0;
        $updatedDiv = 0;
        $unmappedDepts = [];

        DB::transaction(function () use ($deptLookup, $divLookup, $validDeptNames, &$updatedRows, &$updatedDept, &$updatedDiv, &$unmappedDepts) {
            ImsMasterDocument::query()
                ->select(['id', 'dept', 'div'])
                ->chunkById(500, function ($docs) use ($deptLookup, $divLookup, $validDeptNames, &$updatedRows, &$updatedDept, &$updatedDiv, &$unmappedDepts) {
                    foreach ($docs as $doc) {
                        $newDept = $this->resolveMasterName($doc->dept, $deptLookup);
                        $newDiv = $this->resolveDivisionName($doc->div, $newDept, $divLookup);

                        $dirty = [];
                        if ($newDept !== $doc->dept) {
                            $dirty['dept'] = $newDept;
                            $updatedDept++;
                        }
                        if ($newDiv !== $doc->div) {
                            $dirty['div'] = $newDiv;
                            $updatedDiv++;
                        }

                        if ($dirty !== []) {
                            ImsMasterDocument::whereKey($doc->id)->update($dirty);
                            $updatedRows++;
                        }

                        $cleanDept = trim((string) $newDept);
                        if ($cleanDept !== '' && !isset($validDeptNames[strtolower($cleanDept)])) {
                            $unmappedDepts[strtolower($cleanDept)] = $cleanDept;
                        }
                    }
                });
        });

        $unmappedList = array_values($unmappedDepts);
        natcasesort($unmappedList);

        return [
            'updated_rows' => $updatedRows,
            'updated_dept' => $updatedDept,
            'updated_div' => $updatedDiv,
            'unmapped_depts' => array_values($unmappedList),
        ];
    }

    protected function normalizeLookupKey(string $value): string
    {
        return strtolower(trim((string) preg_replace('/\s+/', ' ', $value)));
    }

    /**
     * Register a candidate key into exact/norm maps, keeping norm keys only when unambiguous.
     *
     * @param  array<string, string>  $exactMap
     * @param  array<string, string>  $normMap
     * @param  array<string, bool>    $ambiguousNorms
     */
    protected function registerLookupEntry(
        string $rawKey,
        string $officialName,
        array &$exactMap,
        array &$normMap,
        array &$ambiguousNorms
    ): void {
        $exactKey = $this->normalizeLookupKey($rawKey);
        if ($exactKey !== '') {
            $exactMap[$exactKey] = $officialName;
        }

        $normKey = $this->normalizeIdentifier($rawKey);
        if ($normKey === '') {
            return;
        }

        if (isset($ambiguousNorms[$normKey])) {
            return;
        }

        if (isset($normMap[$normKey]) && $normMap[$normKey] !== $officialName) {
            unset($normMap[$normKey]);
            $ambiguousNorms[$normKey] = true;
            return;
        }

        $normMap[$normKey] = $officialName;
    }

    /**
     * @return array{exact: array<string, string>, norm: array<string, string>}
     */
    protected function buildDepartmentLookup(): array
    {
        $exact = [];
        $norm = [];
        $ambiguous = [];

        foreach (Department::query()->get(['code', 'name']) as $dept) {
            $name = trim((string) $dept->name);
            if ($name === '') {
                continue;
            }
            $code = trim((string) $dept->code);
            if ($code !== '') {
                $this->registerLookupEntry($code, $name, $exact, $norm, $ambiguous);
            }
            $this->registerLookupEntry($name, $name, $exact, $norm, $ambiguous);
        }

        return ['exact' => $exact, 'norm' => $norm];
    }

    /**
     * @return array{
     *     scoped_exact: array<string, string>,
     *     scoped_norm: array<string, string>,
     *     global_exact: array<string, string>,
     *     global_norm: array<string, string>
     * }
     */
    protected function buildDivisionLookup(): array
    {
        $scopedExact = [];
        $scopedNorm = [];
        $scopedAmbiguous = [];
        $globalExact = [];
        $globalNorm = [];
        $globalAmbiguous = [];

        foreach (Division::with('department:id,code,name')->get(['id', 'department_id', 'code', 'name']) as $div) {
            $name = trim((string) $div->name);
            if ($name === '') {
                continue;
            }

            $code = trim((string) $div->code);
            $deptName = trim((string) ($div->department->name ?? ''));
            $deptKey = $deptName !== '' ? $this->normalizeLookupKey($deptName) : '';

            if ($code !== '') {
                $this->registerLookupEntry($code, $name, $globalExact, $globalNorm, $globalAmbiguous);
                if ($deptKey !== '') {
                    $scopedExact[$deptKey . '|' . $this->normalizeLookupKey($code)] = $name;
                    $scopedNorm[$deptKey . '|' . $this->normalizeIdentifier($code)] = $name;
                }
            }

            $this->registerLookupEntry($name, $name, $globalExact, $globalNorm, $globalAmbiguous);
            if ($deptKey !== '') {
                $scopedExact[$deptKey . '|' . $this->normalizeLookupKey($name)] = $name;
                $scopedNorm[$deptKey . '|' . $this->normalizeIdentifier($name)] = $name;
            }
        }

        return [
            'scoped_exact' => $scopedExact,
            'scoped_norm' => $scopedNorm,
            'global_exact' => $globalExact,
            'global_norm' => $globalNorm,
        ];
    }

    /**
     * Build combined organization lookup (Department prioritized over Division) for External & Archive Source.
     *
     * @return array{exact: array<string, string>, norm: array<string, string>}
     */
    protected function buildOrganizationLookup(): array
    {
        $dept = $this->buildDepartmentLookup();
        $div = $this->buildDivisionLookup();

        return [
            'exact' => $dept['exact'] + $div['global_exact'],
            'norm' => $dept['norm'] + $div['global_norm'],
        ];
    }

    /**
     * @param  array{exact: array<string, string>, norm: array<string, string>}  $lookup
     */
    protected function resolveMasterName(?string $value, array $lookup): ?string
    {
        $clean = trim((string) $value);
        if ($clean === '') {
            return $value === null ? null : '';
        }

        $exactKey = $this->normalizeLookupKey($clean);
        if (isset($lookup['exact'][$exactKey])) {
            return $lookup['exact'][$exactKey];
        }

        $normKey = $this->normalizeIdentifier($clean);
        if ($normKey !== '' && isset($lookup['norm'][$normKey])) {
            return $lookup['norm'][$normKey];
        }

        return $clean;
    }

    /**
     * Resolve Division name, preferring a match scoped under the resolved Department.
     *
     * @param  array{
     *     scoped_exact: array<string, string>,
     *     scoped_norm: array<string, string>,
     *     global_exact: array<string, string>,
     *     global_norm: array<string, string>
     * }  $divLookup
     */
    protected function resolveDivisionName(?string $value, ?string $resolvedDept, array $divLookup): ?string
    {
        $clean = trim((string) $value);
        if ($clean === '') {
            return $value === null ? null : '';
        }

        $exactKey = $this->normalizeLookupKey($clean);
        $normKey = $this->normalizeIdentifier($clean);
        $deptKey = trim((string) $resolvedDept) !== '' ? $this->normalizeLookupKey((string) $resolvedDept) : '';

        if ($deptKey !== '') {
            if (isset($divLookup['scoped_exact']["{$deptKey}|{$exactKey}"])) {
                return $divLookup['scoped_exact']["{$deptKey}|{$exactKey}"];
            }
            if ($normKey !== '' && isset($divLookup['scoped_norm']["{$deptKey}|{$normKey}"])) {
                return $divLookup['scoped_norm']["{$deptKey}|{$normKey}"];
            }
        }

        if (isset($divLookup['global_exact'][$exactKey])) {
            return $divLookup['global_exact'][$exactKey];
        }

        if ($normKey !== '' && isset($divLookup['global_norm'][$normKey])) {
            return $divLookup['global_norm'][$normKey];
        }

        return $clean;
    }

    /**
     * Build a clean, readable storage filename for MLOD Internal documents:
     * e.g. SOP-EUT-02_Rev01.pdf or WIN.EPR.01.001_Rev00.pdf
     */
    public function buildInternalStorageFilename(
        string $docNumber,
        int $revisionNumber,
        string $extension = 'pdf',
        ?string $currentPath = null
    ): string {
        $cleanNumber = (string) preg_replace('/[^A-Za-z0-9.-]+/', '-', trim($docNumber));
        $cleanNumber = (string) preg_replace('/-{2,}/', '-', $cleanNumber);
        $cleanNumber = trim($cleanNumber, '-.');
        if ($cleanNumber === '') {
            $cleanNumber = 'DOC';
        }
        if (strlen($cleanNumber) > 120) {
            $cleanNumber = rtrim(substr($cleanNumber, 0, 120), '-.');
        }

        $revPart = sprintf('Rev%02d', max(0, $revisionNumber));
        $baseName = "{$cleanNumber}_{$revPart}";
        $ext = strtolower(trim($extension, '.')) ?: 'pdf';

        return $this->resolveUniqueStorageFilename('ims/mlod/internal', $baseName, $ext, $currentPath);
    }

    /**
     * Build a clean, readable storage filename for MLOD External / Archive documents:
     * e.g. 2026_Peraturan-BPOM-Keamanan-Pangan.pdf
     */
    public function buildTitledStorageFilename(
        string $directory,
        int $year,
        string $docTitle,
        string $extension = 'pdf',
        ?string $currentPath = null
    ): string {
        $cleanTitle = (string) preg_replace('/[^A-Za-z0-9-]+/', '-', trim($docTitle));
        $cleanTitle = (string) preg_replace('/-{2,}/', '-', $cleanTitle);
        $cleanTitle = trim($cleanTitle, '-');
        if ($cleanTitle === '') {
            $cleanTitle = 'Dokumen';
        }
        if (strlen($cleanTitle) > 100) {
            $cleanTitle = rtrim(substr($cleanTitle, 0, 100), '-');
        }

        $baseName = $year > 0 ? "{$year}_{$cleanTitle}" : $cleanTitle;
        $ext = strtolower(trim($extension, '.')) ?: 'pdf';

        return $this->resolveUniqueStorageFilename(trim($directory, '/'), $baseName, $ext, $currentPath);
    }

    /**
     * Ensure target filename does not overwrite an existing different file on disk.
     */
    protected function resolveUniqueStorageFilename(
        string $directory,
        string $baseName,
        string $extension,
        ?string $ignorePath = null
    ): string {
        $disk = Storage::disk('public');
        $candidate = "{$baseName}.{$extension}";
        $counter = 2;

        while (true) {
            $fullRelativePath = "{$directory}/{$candidate}";
            if ($ignorePath !== null && $fullRelativePath === $ignorePath) {
                return $candidate;
            }
            if (!$disk->exists($fullRelativePath)) {
                return $candidate;
            }
            $candidate = "{$baseName}_{$counter}.{$extension}";
            $counter++;
        }
    }

    protected function normalizeIdentifier(string $value): string
    {
        return (string) preg_replace('/[^a-z0-9]/', '', strtolower($value));
    }

    /**
     * @param  array<string, string>  $row
     * @param  array<int, string>  $keys
     */
    protected function firstNonEmpty(array $row, array $keys): string
    {
        foreach ($keys as $key) {
            if (isset($row[$key]) && $row[$key] !== '') {
                return $row[$key];
            }
        }

        return '';
    }

    protected function normalizeTypeOfDoc(string $value): string
    {
        $trimmed = trim($value);
        $upper = strtoupper($trimmed);

        $aliases = [
            'WIN' => 'WI',
            'WI' => 'WI',
            'FRM' => 'Form Manual',
            'FORM' => 'Form Manual',
            'MNL' => 'Manual',
            'MANUAL' => 'Manual',
            'SOP' => 'SOP',
            'LOGBOOK' => 'Logbook',
            'FORM DIGITAL' => 'Form Digital',
            'FORM MANUAL' => 'Form Manual',
            'HAZARD ANALYSIS' => 'Hazard Analysis',
            'RISK ANALYSIS' => 'Risk Analysis',
        ];

        if (isset($aliases[$upper])) {
            return $aliases[$upper];
        }

        foreach (config('ims.document_types', []) as $valid) {
            if (strcasecmp($valid, $trimmed) === 0) {
                return $valid;
            }
        }

        return $trimmed;
    }

    protected function normalizeAktifStatus(string $value): string
    {
        $lower = strtolower(trim($value));
        if (in_array($lower, ['tidak aktif', 'inactive', 'nonaktif', 'non-aktif', 'obsolete'], true)) {
            return 'Tidak Aktif';
        }

        return 'Aktif';
    }

    protected function normalizeArchiveStatus(string $value): string
    {
        $lower = strtolower(trim($value));
        if (str_contains($lower, 'musnah') || $lower === 'destroyed') {
            return 'Sudah dimusnahkan';
        }
        if (in_array($lower, ['tidak aktif', 'inactive', 'nonaktif'], true)) {
            return 'Tidak Aktif';
        }

        return 'Tersimpan';
    }

    protected function parseDate(string $value): ?string
    {
        $clean = trim($value);
        if ($clean === '' || $clean === '-') {
            return null;
        }

        if (is_numeric($clean)) {
            $num = (float) $clean;
            if ($num > 20000 && $num < 90000) {
                return Carbon::create(1899, 12, 30)->addDays((int) floor($num))->toDateString();
            }
        }

        $clean = str_ireplace(
            ['Januari', 'Februari', 'Maret', 'Mei', 'Juni', 'Juli', 'Agustus', 'Agu', 'Agt', 'Oktober', 'Okt', 'Nopember', 'Desember', 'Des'],
            ['January', 'February', 'March', 'May', 'June', 'July', 'August', 'Aug', 'Aug', 'October', 'Oct', 'November', 'December', 'Dec'],
            $clean
        );

        foreach (['Y-m-d', 'd-M-Y', 'j-M-Y', 'd M Y', 'j M Y', 'd/m/Y', 'j/n/Y', 'd-m-Y', 'Y/m/d', 'm/d/Y'] as $fmt) {
            try {
                return Carbon::createFromFormat($fmt, $clean)->toDateString();
            } catch (\Throwable $e) {
            }
        }

        try {
            return Carbon::parse($clean)->toDateString();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Generate a real OOXML .xlsx template file for the given MLOD tab and return its temp path.
     */
    public function generateXlsxTemplate(string $tab): string
    {
        if ($tab === 'internal') {
            $headers = ['Doc. Number', 'Doc. Title', 'Type of Doc', 'Dept', 'Div', 'Versi', 'Issue Date', 'Revision Date', 'Usage Status', 'PIC'];
            $sample = ['BAS/MNL/01', 'MANUAL HALAL', 'Manual', 'IMS', 'Corporate Support', '4', '2019-09-02', '2025-03-18', 'Aktif', 'Danti'];
            $sheetName = 'MLOD Internal';
        } elseif ($tab === 'external') {
            $headers = ['Year Of Issue', 'Doc. Title', 'Source', 'Status'];
            $sample = ['2018', 'ISO 22000:2018 Food safety management systems', 'ISO', 'Aktif'];
            $sheetName = 'MLOD External';
        } else {
            $headers = ['Year', 'Doc. Title', 'Source', 'Status'];
            $sample = ['2016', 'Nota Transfer internal WSP', 'WRH', 'Tersimpan'];
            $sheetName = 'Archive';
        }

        $tmpDir = storage_path('app/tmp');
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0775, true);
        }
        $xlsxPath = $tmpDir . '/template-mlod-' . $tab . '-' . uniqid() . '.xlsx';

        $zip = new ZipArchive();
        if ($zip->open($xlsxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Gagal membuat file template Excel.');
        }

        $xmlEsc = fn (string $val): string => htmlspecialchars($val, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $colLetter = function (int $index): string {
            $letter = '';
            $n = $index + 1;
            while ($n > 0) {
                $mod = ($n - 1) % 26;
                $letter = chr(65 + $mod) . $letter;
                $n = intdiv($n - 1, 26);
            }
            return $letter;
        };

        $buildRowXml = function (int $rowNum, array $cells, int $styleIdx) use ($colLetter, $xmlEsc): string {
            $xml = '<row r="' . $rowNum . '">';
            foreach ($cells as $idx => $val) {
                $ref = $colLetter($idx) . $rowNum;
                $xml .= '<c r="' . $ref . '" s="' . $styleIdx . '" t="inlineStr"><is><t>' . $xmlEsc((string) $val) . '</t></is></c>';
            }
            $xml .= '</row>';
            return $xml;
        };

        $colsXml = '<cols>';
        foreach ($headers as $idx => $h) {
            $width = max(14, min(42, strlen($h) + 8));
            $colNum = $idx + 1;
            $colsXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $width . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . $colsXml
            . '<sheetData>'
            . $buildRowXml(1, $headers, 1)
            . $buildRowXml(2, $sample, 0)
            . '</sheetData>'
            . '</worksheet>';

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';

        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';

        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . $xmlEsc($sheetName) . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';

        $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';

        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs>'
            . '</styleSheet>';

        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rels);
        $zip->addFromString('xl/workbook.xml', $workbook);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
        $zip->addFromString('xl/styles.xml', $styles);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        return $xlsxPath;
    }

    /**
     * Extract valid files from an uploaded ZIP archive into a temporary directory.
     *
     * @param  array<int, string>  $allowedExtensions
     * @return array{files: array<int, UploadedFile>, invalid_files: array<int, string>, temp_dir: string}
     */
    public function extractFilesFromZip(UploadedFile $zipFile, array $allowedExtensions): array
    {
        $tempDir = storage_path('app/tmp/mlod_zip_' . uniqid('', true));
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $zip = new ZipArchive();
        if ($zip->open($zipFile->getRealPath()) !== true) {
            $this->cleanupTempDir($tempDir);
            throw new \RuntimeException('File ZIP tidak valid atau rusak.');
        }

        $allowed = array_map('strtolower', $allowedExtensions);
        $files = [];
        $invalidFiles = [];

        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = str_replace('\\', '/', (string) $zip->getNameIndex($i));

                if ($entryName === '' || str_ends_with($entryName, '/') || str_starts_with($entryName, '__MACOSX/')) {
                    continue;
                }

                $cleanName = basename($entryName);
                if ($cleanName === '' || $cleanName === '.' || $cleanName === '..' || str_starts_with($cleanName, '._')) {
                    continue;
                }

                $ext = strtolower(pathinfo($cleanName, PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed, true)) {
                    $invalidFiles[] = $cleanName;
                    continue;
                }

                $contents = $zip->getFromIndex($i);
                if ($contents === false) {
                    $invalidFiles[] = $cleanName;
                    continue;
                }

                $destPath = $tempDir . DIRECTORY_SEPARATOR . count($files) . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $cleanName);
                file_put_contents($destPath, $contents);

                $files[] = new UploadedFile($destPath, $cleanName, null, null, true);
            }
        } finally {
            $zip->close();
        }

        return [
            'files' => $files,
            'invalid_files' => $invalidFiles,
            'temp_dir' => $tempDir,
        ];
    }

    /**
     * Recursively delete a temporary extraction directory.
     */
    public function cleanupTempDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $items = scandir($dir);
        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                $this->cleanupTempDir($path);
            } else {
                @unlink($path);
            }
        }

        @rmdir($dir);
    }
}
