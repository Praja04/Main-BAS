<!doctype html>
<html lang="id">

    <head>
        <meta charset="utf-8">
        <title>{{ $documentRequest->doc_number }} - {{ $documentRequest->doc_title }}</title>
        <style>
            @page {
                size: a4 portrait;
                margin: 14mm 14mm 16mm 14mm;
            }

            body {
                font-family: DejaVu Sans, Arial, sans-serif;
                font-size: 9.5px;
                color: #111827;
                line-height: 1.35;
                margin: 0;
                padding: 0;
            }

            table {
                width: 100%;
                border-collapse: collapse;
            }

            .header-table td {
                border: 1px solid #222222;
                padding: 6px 8px;
                vertical-align: middle;
            }

            .meta-inner-table td {
                border: none;
                padding: 1px 2px;
                font-size: 8.5px;
                vertical-align: top;
            }

            .doc-title-cell {
                text-align: center;
                font-size: 12px;
                font-weight: bold;
                text-transform: uppercase;
                letter-spacing: 0.2px;
                line-height: 1.4;
            }

            .section-title {
                text-align: center;
                font-size: 10px;
                font-weight: bold;
                text-transform: uppercase;
                margin: 14px 0 4px 0;
                letter-spacing: 0.3px;
            }

            .pengesahan-table th,
            .pengesahan-table td {
                border: 1px solid #222222;
                vertical-align: middle;
            }

            .pengesahan-table th {
                text-align: center;
                font-size: 9.5px;
                font-weight: bold;
                padding: 4px 6px;
                background-color: #ffffff;
            }

            .stamp-cell {
                height: 76px;
                text-align: center;
                vertical-align: middle;
                padding: 4px;
            }

            .stamp-img {
                height: 66px;
                width: auto;
            }

            .stamp-pill {
                display: inline-block;
                padding: 4px 10px;
                border-radius: 4px;
                font-size: 9px;
                font-weight: bold;
                text-transform: uppercase;
            }

            .stamp-pill-revision {
                border: 1.5px solid #d97706;
                color: #b45309;
                background-color: #fef3c7;
            }

            .stamp-pill-pending {
                border: 1px dashed #9ca3af;
                color: #6b7280;
                background-color: #f9fafb;
            }

            .sign-info-cell {
                padding: 6px 8px;
                text-align: center;
                vertical-align: middle;
                line-height: 1.45;
            }

            .sign-name {
                font-weight: bold;
                font-size: 9px;
                color: #111827;
            }

            .sign-role {
                font-size: 8.5px;
                color: #374151;
            }

            .sign-date {
                font-size: 8px;
                color: #4b5563;
            }

            .distribusi-table th,
            .distribusi-table td {
                border: 1px solid #222222;
                padding: 3px 6px;
                font-size: 8.8px;
                vertical-align: middle;
            }

            .distribusi-table th {
                text-align: center;
                font-weight: bold;
                font-size: 8.8px;
                background-color: #ffffff;
            }

            .distribusi-no {
                width: 10%;
                text-align: center;
            }

            .distribusi-name {
                width: 40%;
                text-align: left;
            }

            .reject-extra-box {
                margin-top: 10px;
                border: 1px solid #dc2626;
                background-color: #fef2f2;
                padding: 6px 10px;
                font-size: 8.5px;
            }

            .controlled-footer {
                position: fixed;
                bottom: 4mm;
                left: 0;
                right: 0;
                text-align: center;
            }

            .controlled-box {
                display: inline-block;
                border: 2.5px solid #0000ff;
                border-radius: 8px;
                padding: 5px 24px;
                color: #0000ff;
                font-size: 16px;
                font-weight: bold;
                letter-spacing: 0.6px;
                text-transform: uppercase;
            }

            .rejected-box {
                display: inline-block;
                border: 2.5px solid #dc2626;
                border-radius: 8px;
                padding: 5px 24px;
                color: #dc2626;
                font-size: 16px;
                font-weight: bold;
                letter-spacing: 0.6px;
                text-transform: uppercase;
            }

            .footer-caption {
                margin-top: 5px;
                font-size: 8px;
                font-style: italic;
                font-weight: bold;
                color: #111827;
                line-height: 1.35;
            }

            .req-ref-note {
                margin-top: 4px;
                font-size: 7.5px;
                color: #6b7280;
            }
        </style>
    </head>

    <body>
        @php
            $logoPath = public_path('assets/images/logo/logo.png');
            $approvedPath = public_path('assets/images/icon/approved.png');
            $rejectedPath = public_path('assets/images/icon/rejected.png');

            $logoExists = file_exists($logoPath);
            $approvedExists = file_exists($approvedPath);
            $rejectedExists = file_exists($rejectedPath);

            $indoShortMonths = [
                '01' => 'Jan',
                '02' => 'Feb',
                '03' => 'Mar',
                '04' => 'Apr',
                '05' => 'Mei',
                '06' => 'Jun',
                '07' => 'Jul',
                '08' => 'Agu',
                '09' => 'Sep',
                '10' => 'Okt',
                '11' => 'Nov',
                '12' => 'Des',
            ];

            $formatIndoDateTime = function ($date) use ($indoShortMonths): string {
                if (!$date) {
                    return '-';
                }
                $m = $indoShortMonths[$date->format('m')] ?? $date->format('M');
                return $date->format('d') . ' ' . $m . ' ' . $date->format('Y, H:i');
            };

            $mapJabatan = function (?string $role) use ($documentRequest): string {
                return match ($role) {
                    'SPV' => 'Supervisor ' . $documentRequest->dept,
                    'DH' => 'Dept Head ' . $documentRequest->dept,
                    'MR' => 'MR',
                    'FM' => 'Factory Manager',
                    'DC Center' => 'DC Center',
                    default => $role ?: '-',
                };
            };

            $revValue = $documentRequest->revision_number ?? ($documentRequest->masterDocument?->revision_number ?? 0);
            $revisionDisplay = str_pad((string) $revValue, 2, '0', STR_PAD_LEFT);
            $editionDisplay = '0';
            $docDate =
                (
                    $documentRequest->issue_date ??
                    ($documentRequest->masterDocument?->issue_date ??
                        ($documentRequest->completed_at ?? $documentRequest->request_date))
                )?->format('d/m/Y') ?? '-';

            $orderedSteps = $documentRequest->approvalSteps->sortBy('step_order')->values();
            $slotTitles = ['DISUSUN OLEH', 'DIPERIKSA OLEH', 'DISAHKAN OLEH'];
            $slots = [];
            for ($i = 0; $i < 3; $i++) {
                $slots[] = [
                    'title' => $slotTitles[$i],
                    'step' => $orderedSteps->get($i),
                ];
            }

            $extraRejectedStep = $orderedSteps->slice(3)->first(fn($s) => $s->status === 'Rejected');
            $isDcCenterApproved =
                $documentRequest->status === 'Completed' &&
                $orderedSteps->contains(fn($s) => $s->approver_role === 'DC Center' && $s->status === 'Approved');

            $deptNames =
                isset($departments) && is_array($departments) && count($departments) > 0
                    ? $departments
                    : app(\App\Services\OrganizationMasterService::class)->getDepartmentNames();

            $recipients = ['Factory Manager'];
            foreach ($deptNames as $deptName) {
                if (strcasecmp(trim((string) $deptName), 'IMS') === 0) {
                    continue;
                }
                $recipients[] = 'Department ' . $deptName;
            }
            $recipients[] = 'Doc. Control (Master Document)';

            $totalRowsPerSide = max(9, (int) ceil(count($recipients) / 2));
            $leftRecipients = array_slice($recipients, 0, $totalRowsPerSide);
            $rightRecipients = array_slice($recipients, $totalRowsPerSide);
        @endphp

        <!-- 1. Header Dokumen Resmi (Logo BAS | Judul Dokumen | Metadata Dokumen) -->
        <table class="header-table">
            <tr>
                <td style="width: 28%; text-align: center;">
                    @if ($logoExists)
                        <img src="{{ $logoPath }}" alt="Logo BAS"
                            style="max-width: 145px; max-height: 48px; width: auto; height: auto;">
                    @else
                        <strong>BAS - PT. Bumi Alam Segar</strong>
                    @endif
                </td>
                <td style="width: 44%;" class="doc-title-cell">
                    {{ strtoupper($documentRequest->doc_title) }}
                </td>
                <td style="width: 28%;">
                    <table class="meta-inner-table">
                        <tr>
                            <td style="width: 44%;">No. Dokumen</td>
                            <td style="width: 6%;">:</td>
                            <td style="width: 50%;"><strong>{{ $documentRequest->doc_number }}</strong></td>
                        </tr>
                        <tr>
                            <td>No. Edisi</td>
                            <td>:</td>
                            <td>{{ $editionDisplay }}</td>
                        </tr>
                        <tr>
                            <td>No. Revisi</td>
                            <td>:</td>
                            <td>{{ $revisionDisplay }}</td>
                        </tr>
                        <tr>
                            <td>Tanggal</td>
                            <td>:</td>
                            <td>{{ $docDate }}</td>
                        </tr>
                        <tr>
                            <td>Halaman</td>
                            <td>:</td>
                            <td>1 dari 1</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <!-- 2. Pengesahan (3 Kolom + Sticker Approved / Rejected) -->
        <div class="section-title">PENGESAHAN</div>
        <table class="pengesahan-table">
            <thead>
                <tr>
                    @foreach ($slots as $slot)
                        <th style="width: 33.33%;">{{ $slot['title'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                <tr>
                    @foreach ($slots as $slot)
                        @php $step = $slot['step']; @endphp
                        <td class="stamp-cell">
                            @if ($step && $step->status === 'Approved')
                                @if ($approvedExists)
                                    <img src="{{ $approvedPath }}" alt="APPROVED" class="stamp-img">
                                @else
                                    <span class="stamp-pill"
                                        style="border: 1.5px solid #16a34a; color: #16a34a;">APPROVED</span>
                                @endif
                            @elseif ($step && $step->status === 'Rejected')
                                @if ($rejectedExists)
                                    <img src="{{ $rejectedPath }}" alt="REJECTED" class="stamp-img">
                                @else
                                    <span class="stamp-pill"
                                        style="border: 1.5px solid #dc2626; color: #dc2626;">REJECTED</span>
                                @endif
                            @elseif ($step && $step->status === 'Revision')
                                <span class="stamp-pill stamp-pill-revision">REVISION</span>
                            @elseif ($step)
                                <span class="stamp-pill stamp-pill-pending">PENDING ({{ $step->approver_role }})</span>
                            @else
                                <span class="stamp-pill stamp-pill-pending">-</span>
                            @endif
                        </td>
                    @endforeach
                </tr>
                <tr>
                    @foreach ($slots as $slot)
                        @php
                            $step = $slot['step'];
                            $approverName =
                                $step && $step->approver
                                    ? ($step->approver->nama_lengkap ?:
                                    $step->approver->username)
                                    : '-';
                            $jabatanLabel = $step ? $mapJabatan($step->approver_role) : '-';
                            $actedDate = $step && $step->acted_at ? $formatIndoDateTime($step->acted_at) : '-';
                        @endphp
                        <td class="sign-info-cell">
                            <div class="sign-name">{{ $approverName }}</div>
                            <div class="sign-role">{{ $jabatanLabel }}</div>
                            <div class="sign-date">{{ $actedDate }}</div>
                        </td>
                    @endforeach
                </tr>
            </tbody>
        </table>

        <!-- 3. Daftar Distribusi -->
        <div class="section-title">DAFTAR DISTRIBUSI</div>
        <table class="distribusi-table">
            <thead>
                <tr>
                    <th class="distribusi-no">SALINAN</th>
                    <th class="distribusi-name" style="text-align: center;">NAMA PENERIMA</th>
                    <th class="distribusi-no">SALINAN</th>
                    <th class="distribusi-name" style="text-align: center;">NAMA PENERIMA</th>
                </tr>
            </thead>
            <tbody>
                @for ($row = 0; $row < $totalRowsPerSide; $row++)
                    @php
                        $leftName = $leftRecipients[$row] ?? null;
                        $rightIdx = $totalRowsPerSide + $row;
                        $rightName = $rightRecipients[$row] ?? null;
                    @endphp
                    <tr>
                        <td class="distribusi-no">{{ $leftName ? $row + 1 : '' }}</td>
                        <td class="distribusi-name">{{ $leftName ?? '' }}</td>
                        <td class="distribusi-no">{{ $rightName ? $rightIdx + 1 : '' }}</td>
                        <td class="distribusi-name">{{ $rightName ?? '' }}</td>
                    </tr>
                @endfor
            </tbody>
        </table>

        @if ($extraRejectedStep)
            <div class="reject-extra-box">
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="width: 70px; text-align: center; vertical-align: middle;">
                            @if ($rejectedExists)
                                <img src="{{ $rejectedPath }}" alt="REJECTED" style="height: 44px; width: auto;">
                            @else
                                <strong style="color: #dc2626;">REJECTED</strong>
                            @endif
                        </td>
                        <td style="vertical-align: middle; padding-left: 8px;">
                            <strong style="color: #991b1b;">Ditolak pada Step {{ $extraRejectedStep->step_order }}
                                ({{ $extraRejectedStep->approver_role }})</strong><br>
                            Oleh:
                            {{ $extraRejectedStep->approver ? ($extraRejectedStep->approver->nama_lengkap ?: $extraRejectedStep->approver->username) : '-' }}
                            &bull;
                            {{ $extraRejectedStep->acted_at ? $formatIndoDateTime($extraRejectedStep->acted_at) : '-' }}<br>
                            Catatan: {{ $extraRejectedStep->remarks ?: '-' }}
                        </td>
                    </tr>
                </table>
            </div>
        @endif

        <!-- 4. Footer Cap Sistem (Controlled Document / Rejected) -->
        <div class="controlled-footer">
            @if ($isDcCenterApproved)
                {{-- <div class="controlled-box">CONTROLLED DOCUMENT</div> --}}
                <div class="footer-caption">
                    Dokumen ini tidak memerlukan tandatangan karena sudah di sahkan secara sistem.<br>
                    No signature is required for this document, as it has been approved by the system
                </div>
            @elseif ($documentRequest->status === 'Rejected')
                {{-- <div class="rejected-box">REJECTED DOCUMENT</div> --}}
                <div class="footer-caption" style="color: #991b1b;">
                    Pengajuan dokumen ini berstatus ditolak oleh sistem approval dan tidak berlaku untuk distribusi.<br>
                    This document request has been rejected and is not valid for controlled distribution.
                </div>
            @endif
            <div class="req-ref-note">
                Ref: {{ $documentRequest->req_number }} &bull; {{ $documentRequest->type_of_req }}
                ({{ $documentRequest->type_of_doc }}) &bull; Dicetak {{ now()->format('d/m/Y H:i') }}
            </div>
        </div>
    </body>

</html>
