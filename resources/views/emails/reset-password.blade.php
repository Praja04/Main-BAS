<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
</head>

<body style="margin:0; padding:0; background-color:#f3f4f6; font-family: Arial, Helvetica, sans-serif; color:#1f2937;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f3f4f6; padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px; background-color:#ffffff; border-radius:16px; overflow:hidden; border:1px solid #e5e7eb;">
                    <tr>
                        <td style="background-color:#b91c1c; padding:24px 32px; text-align:center;">
                            <h1 style="margin:0; color:#ffffff; font-size:20px; font-weight:700;">PT. Bumi Alam Segar</h1>
                            <p style="margin:6px 0 0 0; color:#fecaca; font-size:13px;">Main-BAS Corporate Portal</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <p style="margin:0 0 14px 0; font-size:15px;">
                                Halo <strong>{{ $user->nama_lengkap ?: $user->username }}</strong>,
                            </p>
                            <p style="margin:0 0 18px 0; font-size:14px; line-height:1.6; color:#4b5563;">
                                Kami menerima permintaan untuk mereset password akun Main-BAS Anda. Klik tombol di bawah ini untuk membuat password baru:
                            </p>

                            <table role="presentation" cellspacing="0" cellpadding="0" style="margin:24px auto;">
                                <tr>
                                    <td align="center" style="border-radius:10px; background-color:#b91c1c;">
                                        <a href="{{ $resetUrl }}"
                                            style="display:inline-block; padding:13px 28px; font-size:14px; font-weight:700; color:#ffffff; text-decoration:none; border-radius:10px;">
                                            Reset Password
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 12px 0; font-size:13px; line-height:1.6; color:#4b5563;">
                                Link reset password ini hanya berlaku selama <strong>{{ $expireMinutes }} menit</strong>. Jika Anda tidak merasa meminta reset password, Anda dapat mengabaikan email ini.
                            </p>

                            <hr style="border:none; border-top:1px solid #e5e7eb; margin:24px 0;">

                            <p style="margin:0 0 6px 0; font-size:12px; color:#6b7280;">
                                Jika tombol di atas tidak berfungsi, salin dan tempel tautan berikut ke browser Anda:
                            </p>
                            <p style="margin:0; font-size:12px; word-break:break-all; color:#b91c1c;">
                                <a href="{{ $resetUrl }}" style="color:#b91c1c;">{{ $resetUrl }}</a>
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
