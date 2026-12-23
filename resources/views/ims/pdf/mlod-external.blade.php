<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>MLOD External - PT. Bumi Alam Segar</title>
    <style>
        @page {
            margin: 14mm 12mm;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 9.5px;
            color: #1f2937;
            line-height: 1.4;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            border: 1px solid #cbd5e1;
            padding: 7px 9px;
            vertical-align: middle;
        }
        .brand-title {
            font-size: 12.5px;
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
            margin-top: 12px;
        }
        .data-table th,
        .data-table td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            text-align: left;
            vertical-align: top;
        }
        .data-table th {
            background-color: #af101a;
            color: #ffffff;
            font-size: 9px;
            text-transform: uppercase;
        }
        .footer-note {
            margin-top: 10px;
            font-size: 8.5px;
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
            <td style="width: 11%; text-align: center;">
                @if ($logoBase64)
                    <img src="{{ $logoBase64 }}" alt="Logo BAS" style="width: 40px; height: 40px;">
                @endif
            </td>
            <td style="width: 61%;">
                <p class="brand-title">PT. BUMI ALAM SEGAR</p>
                <p class="doc-heading">MASTER LIST OF DOCUMENTS (MLOD) &mdash; EXTERNAL</p>
            </td>
            <td style="width: 28%; font-size: 8.5px; color: #4b5563;">
                <div><strong>Total Dokumen:</strong> {{ $rows->count() }}</div>
                <div><strong>Tanggal Cetak:</strong> {{ now()->format('d M Y H:i') }}</div>
                @if (!empty($status))
                    <div><strong>Filter Status:</strong> {{ $status }}</div>
                @endif
                @if (!empty($source))
                    <div><strong>Filter Source:</strong> {{ $source }}</div>
                @endif
                @if (!empty($year))
                    <div><strong>Filter Year:</strong> {{ $year }}</div>
                @endif
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 6%; text-align: center;">No</th>
                <th style="width: 14%; text-align: center;">Year Of Issue</th>
                <th style="width: 48%;">Doc. Title</th>
                <th style="width: 18%;">Source</th>
                <th style="width: 14%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $idx => $row)
                <tr>
                    <td style="text-align: center;">{{ $idx + 1 }}</td>
                    <td style="text-align: center;"><strong>{{ $row->year_of_issue }}</strong></td>
                    <td>{{ $row->doc_title }}</td>
                    <td>{{ $row->source }}</td>
                    <td><strong>{{ $row->status }}</strong></td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center; padding: 14px; color: #6b7280;">Tidak ada data MLOD External.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer-note">
        Integrated Management System (IMS) &mdash; Document Control PT. Bumi Alam Segar
    </div>
</body>

</html>
