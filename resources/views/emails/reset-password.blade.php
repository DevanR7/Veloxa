<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Permintaan Reset Password - Trois Dinamika Sentosa</title>
</head>
<body style="font-family: 'Segoe UI', Arial, sans-serif; background-color: #f8fafc; padding: 40px 20px; margin: 0; color: #334155;-webkit-font-smoothing: antialiased;">
    
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03); border: 1px solid #e2e8f0;">
        
        <div style="background-color: #0f172a; padding: 30px; text-align: center;">
            @php
                $emailLogo = \App\Models\Setting::getValue('company_logo_full');
                $emailLogoUrl = !empty($emailLogo) && \Illuminate\Support\Facades\Storage::disk('public')->exists($emailLogo)
                    ? asset('storage/' . $emailLogo)
                    : asset('images/TDS-side-text.png');
                $companyName = \App\Models\Setting::getValue('company_name', 'Trois Dinamika Sentosa');
            @endphp
            <img src="{{ $emailLogoUrl }}" alt="{{ $companyName }}" style="height: 38px; width: auto; display: inline-block; vertical-align: middle;">
        </div>

        <div style="padding: 40px 35px;">
            <p style="font-size: 14px; color: #64748b; margin-top: 0; font-weight: 600; tracking-spacing: 0.05em; text-transform: uppercase;">
                Sistem Keamanan Informasi Global
            </p>
            
            <h3 style="color: #0f172a; font-size: 18px; margin-top: 5px; margin-bottom: 20px; font-weight: 700;">
                Yth. {{ $user->full_name }},
            </h3>
            
            <p style="font-size: 15px; line-height: 1.6; color: #334155; margin-bottom: 15px; text-align: justify;">
                Kami mengonfirmasi adanya permintaan pengaturan ulang kata sandi (*reset password*) untuk akun Anda yang terdaftar pada **Portal Utama ERP Admin Trois Dinamika Sentosa** dengan identitas pengguna (*username*): <strong style="color: #0f172a;">{{ $user->username }}</strong>.
            </p>
            
            <p style="font-size: 15px; line-height: 1.6; color: #334155; margin-bottom: 30px; text-align: justify;">
                Demi menjaga integritas, kerahasiaan, dan keamanan data internal perusahaan, silakan klik tombol otoritas di bawah ini untuk melanjutkan proses pembaruan kredensial Anda:
            </p>
            
            <div style="text-align: center; margin: 35px 0;">
                <a href="{{ $url }}" style="background-color: #2563eb; color: #ffffff; padding: 14px 32px; text-decoration: none; border-radius: 8px; font-weight: 600; display: inline-block; font-size: 14px; shadow-sm: 0 4px 6px -1px rgba(37, 99, 235, 0.2);">
                    Atur Ulang Kata Sandi
                </a>
            </div>
            
            <div style="background-color: #f1f5f9; padding: 15px 20px; border-radius: 10px; border-left: 4px solid #3b82f6; margin-bottom: 25px;">
                <p style="font-size: 13px; color: #1e3a8a; margin: 0; line-height: 1.5;">
                    <strong>Pemberitahuan Keamanan:</strong> Tautan ini dilindungi oleh kunci enkripsi token dinamis dan akan kedaluwarsa secara otomatis dalam waktu <strong>10 menit</strong> demi mematuhi protokol kebijakan keamanan IT korporat.
                </p>
            </div>
            
            <p style="font-size: 13px; color: #64748b; line-height: 1.6; margin-bottom: 0; text-align: justify;">
                *Apabila Anda tidak merasa melakukan tindakan atau pengajuan permintaan ini, mohon abaikan pesan ini dengan aman atau segera laporkan kepada departemen **IT Security Trois Dinamika Sentosa** untuk memastikan proteksi akun Anda tetap terjaga.*
            </p>
        </div>
        
        <div style="background-color: #f8fafc; padding: 25px 35px; border-top: 1px solid #e2e8f0; text-align: center;">
            <p style="font-size: 13px; color: #475569; margin: 0; font-weight: 600;">
                IT Corporate Security Division
            </p>
            <p style="font-size: 12px; color: #94a3b8; margin-top: 4px; margin-bottom: 0;">
                Trois Dinamika Sentosa &copy; {{ date('Y') }}. Hak Cipta Dilindungi Undang-Undang.
            </p>
        </div>
    </div>
    
</body>
</html>