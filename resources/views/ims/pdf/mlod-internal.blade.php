<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>MLOD Internal - PT. Bumi Alam Segar</title>
    <style>
        @page {
            margin: 12mm 10mm;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 9px;
            color: #1f2937;
            line-height: 1.35;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            vertical-align: middle;
        }
        .brand-title {
            font-size: 12px;
            font-weight: bold;
            color: #af101a;
            margin: 0;
        }
        .doc-heading {
            font-size: 11px;
            font-weight: bold;
            color: #111827;
            margin: 2px 0 0 0;
        }
        .data-table {
            margin-top: 10px;
        }
        .data-table th,
        .data-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
            text-align: left;
            vertical-align: top;
        }
        .data-table th {
            background-color: #af101a;
            color: #ffffff;
            font-size: 8.5px;
            text-transform: uppercase;
        }
        .c {
            text-align: center;
        }
        .b {
            font-weight: bold;
        }
        .status-aktif {
            color: #166534;
            font-weight: bold;
        }
        .status-nonaktif {
            color: #6b7280;
            font-weight: bold;
        }
        .footer-note {
            margin-top: 10px;
            font-size: 8px;
            color: #6b7280;
            text-align: right;
        }
    </style>
</head>

<body>
    @php
        $logoPath = public_path('assets/images/logo/kecap.png');
        $logoBase64 = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : null;
    @endphp

    <table class="header-table">
        <tr>
            <td style="width: 8%; text-align: center;">
                @if ($logoBase64)
                    <img src="{{ $logoBase64 }}" alt="Logo BAS" style="width: 38px; height: 38px;">
                @endif
            </td>
            <td style="width: 67%;">
                <p class="brand-title">PT. BUMI ALAM SEGAR</p>
                <p class="doc-heading">MASTER LIST OF DOCUMENTS (MLOD) &mdash; INTERNAL</p>
            </td>
            <td style="width: 25%; font-size: 8.5px; color: #4b5563;">
                <div><strong>Total Dokumen:</strong> {{ $rows->count() }}</div>
                <div><strong>Tanggal Cetak:</strong> {{ now()->format('d M Y H:i') }}</div>
                @if (!empty($status))
                    <div><strong>Filter Status:</strong> {{ $status }}</div>
                @endif
                @if (!empty($dept))
                    <div><strong>Filter Dept:</strong> {{ $dept }}</div>
                @endif
                @if (!empty($div))
                    <div><strong>Filter Divisi:</strong> {{ $div }}</div>
                @endif
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 3%; text-align: center;">No</th>
                <th style="width: 12%;">Doc. Number</th>
                <th style="width: 22%;">Doc. Title</th>
                <th style="width: 10%;">Type of Doc</th>
                <th style="width: 9%;">Dept</th>
                <th style="width: 10%;">Div</th>
                <th style="width: 5%; text-align: center;">Versi</th>
                <th style="width: 8%;">Issue Date</th>
                <th style="width: 8%;">Revision Date</th>
                <th style="width: 7%;">Usage Status</th>
                <th style="width: 6%;">PIC</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $idx => $row)
                @php $isAktif = in_array($row->status, ['Aktif', 'Active']); @endphp
                <tr>
                    <td class="c">{{ $idx + 1 }}</td>
                    <td class="b">{{ $row->doc_number }}</td>
                    <td>{{ $row->doc_title }}</td>
                    <td>{{ $row->type_of_doc }}</td>
                    <td>{{ $row->dept ?: '-' }}</td>
                    <td>{{ $row->div ?: '-' }}</td>
                    <td class="c">{{ $row->revision_number }}</td>
                    <td>{{ $row->issue_date?->format('d M Y') ?: '-' }}</td>
                    <td>{{ $row->revision_date?->format('d M Y') ?: '-' }}</td>
                    <td class="{{ $isAktif ? 'status-aktif' : 'status-nonaktif' }}">{{ $isAktif ? 'Aktif' : 'Tidak Aktif' }}</td>
                    <td>{{ $row->pic ?: '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" style="text-align: center; padding: 14px; color: #6b7280;">Tidak ada data MLOD Internal.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer-note">
        Integrated Management System (IMS) &mdash; Document Control PT. Bumi Alam Segar
    </div>
</body>

</html>
