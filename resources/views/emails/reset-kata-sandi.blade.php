<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Atur Ulang Kata Sandi</title>
</head>
<body style="margin:0;padding:0;background:#f3f4f6;color:#111827;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.6;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e5e7eb;">
                    <tr>
                        <td style="padding:24px 28px;background:#0F6B6B;color:#ffffff;">
                            <p style="margin:0;font-size:12px;letter-spacing:.08em;text-transform:uppercase;color:#E3DDD3;">{{ $schoolName }}</p>
                            <h1 style="margin:6px 0 0;font-size:22px;line-height:1.25;">Atur Ulang Kata Sandi</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px 28px;">
                            <p style="margin:0 0 12px;">Halo <strong>{{ $user->name ?: $user->email }}</strong>,</p>
                            <p style="margin:0 0 18px;">
                                Kami menerima permintaan untuk mengatur ulang kata sandi akun Anda di
                                <strong>{{ $schoolName }}</strong>. Tekan tombol di bawah untuk membuat kata sandi baru.
                            </p>

                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 8px;">
                                <tr>
                                    <td style="border-radius:8px;background:#0F6B6B;">
                                        <a href="{{ $url }}" style="display:inline-block;padding:12px 20px;color:#ffffff;text-decoration:none;font-weight:700;">
                                            Atur Ulang Kata Sandi
                                        </a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:0 0 22px;color:#4b5563;font-size:12px;">
                                Tautan ini berlaku {{ $berlakuMenit }} menit dan hanya dapat digunakan satu kali.
                            </p>

                            <p style="margin:0 0 8px;color:#4b5563;font-size:12px;">
                                Jika tombol tidak bisa diklik, buka tautan berikut:
                            </p>
                            <p style="margin:0 0 18px;word-break:break-all;font-size:12px;">
                                <a href="{{ $url }}" style="color:#0F6B6B;">{{ $url }}</a>
                            </p>

                            <p style="margin:0;color:#6b7280;font-size:12px;">
                                Jika Anda tidak meminta pengaturan ulang kata sandi, abaikan email ini.
                                Kata sandi Anda tidak akan berubah.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 28px;background:#f9fafb;color:#6b7280;font-size:12px;">
                            Email ini dikirim otomatis oleh sistem {{ $schoolName }}.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
