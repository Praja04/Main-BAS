<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }}</title>
</head>

<body style="margin:0; padding:0; background-color:#f3f4f6; font-family: Arial, Helvetica, sans-serif; color:#1f2937;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f3f4f6; padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px; background-color:#ffffff; border-radius:16px; overflow:hidden; border:1px solid #e5e7eb;">
                    <tr>
                        <td style="background-color:#b91c1c; padding:24px 32px; text-align:center;">
                            <h1 style="margin:0; color:#ffffff; font-size:20px; font-weight:700;">PT. Bumi Alam Segar</h1>
                            <p style="margin:6px 0 0 0; color:#fecaca; font-size:13px;">IMS Document Control &mdash; Notification</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <p style="margin:0 0 12px 0; font-size:15px;">
                                Halo <strong>{{ $user->nama_lengkap ?: $user->username }}</strong>,
                            </p>

                            <p style="margin:0 0 14px 0;">
                                <span style="display:inline-block; padding:4px 10px; font-size:11px; font-weight:700; color:#b91c1c; background-color:#fef2f2; border:1px solid #fecaca; border-radius:9999px;">
                                    {{ $targetRole }}
                                </span>
                            </p>

                            <h2 style="margin:0 0 10px 0; font-size:16px; font-weight:700; color:#111827;">
                                {{ $title }}
                            </h2>

                            <p style="margin:0 0 20px 0; font-size:14px; line-height:1.6; color:#4b5563;">
                                {{ $notificationMessage }}
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border:1px solid #e5e7eb; border-radius:10px; overflow:hidden; margin-bottom:24px; font-size:13px;">
                                <tr>
                                    <td style="padding:10px 14px; background-color:#f9fafb; color:#6b7280; width:38%; border-bottom:1px solid #e5e7eb;">No. Request</td>
                                    <td style="padding:10px 14px; color:#111827; font-weight:700; border-bottom:1px solid #e5e7eb;">{{ $docRequest->req_number }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 14px; background-color:#f9fafb; color:#6b7280; border-bottom:1px solid #e5e7eb;">No. Dokumen</td>
                                    <td style="padding:10px 14px; color:#111827; font-weight:700; border-bottom:1px solid #e5e7eb;">{{ $docRequest->doc_number }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 14px; background-color:#f9fafb; color:#6b7280; border-bottom:1px solid #e5e7eb;">Judul Dokumen</td>
                                    <td style="padding:10px 14px; color:#111827; border-bottom:1px solid #e5e7eb;">{{ $docRequest->doc_title }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 14px; background-color:#f9fafb; color:#6b7280; border-bottom:1px solid #e5e7eb;">Jenis Pengajuan / Dok</td>
                                    <td style="padding:10px 14px; color:#111827; border-bottom:1px solid #e5e7eb;">{{ $docRequest->type_of_req }} &bull; {{ $docRequest->type_of_doc }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 14px; background-color:#f9fafb; color:#6b7280; border-bottom:1px solid #e5e7eb;">Dept / Divisi</td>
                                    <td style="padding:10px 14px; color:#111827; border-bottom:1px solid #e5e7eb;">{{ $docRequest->dept }} / {{ $docRequest->div }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 14px; background-color:#f9fafb; color:#6b7280; border-bottom:1px solid #e5e7eb;">Pemohon</td>
                                    <td style="padding:10px 14px; color:#111827; border-bottom:1px solid #e5e7eb;">{{ $docRequest->requester_name }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 14px; background-color:#f9fafb; color:#6b7280;">Status</td>
                                    <td style="padding:10px 14px; color:#b91c1c; font-weight:700;">{{ $docRequest->status }}</td>
                                </tr>
                            </table>

                            <table role="presentation" cellspacing="0" cellpadding="0" style="margin:24px auto;">
                                <tr>
                                    <td align="center" style="border-radius:10px; background-color:#b91c1c;">
                                        <a href="{{ $detailUrl }}"
                                            style="display:inline-block; padding:13px 28px; font-size:14px; font-weight:700; color:#ffffff; text-decoration:none; border-radius:10px;">
                                            Buka Detail Dokumen
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <hr style="border:none; border-top:1px solid #e5e7eb; margin:24px 0;">

                            <p style="margin:0 0 6px 0; font-size:12px; color:#6b7280;">
                                Jika tombol di atas tidak berfungsi, salin dan tempel tautan berikut ke browser Anda:
                            </p>
                            <p style="margin:0; font-size:12px; word-break:break-all; color:#b91c1c;">
                                <a href="{{ $detailUrl }}" style="color:#b91c1c;">{{ $detailUrl }}</a>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#f9fafb; padding:16px 32px; text-align:center; border-top:1px solid #e5e7eb;">
                            <p style="margin:0; font-size:11px; color:#9ca3af;">
                                &copy; {{ date('Y') }} PT. Bumi Alam Segar &mdash; Management &amp; Integrated System
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>
