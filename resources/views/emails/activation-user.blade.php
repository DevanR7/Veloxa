<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aktivasi Akun Staf Baru</title>
</head>
<body style="font-family: 'Segoe UI', Arial, sans-serif; background-color: #f8fafc; padding: 40px 20px; margin: 0; color: #334155;">
    
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05); border: 1px solid #e2e8f0;">
        
        <div style="background-color: #0f172a; padding: 30px; text-align: center;">
            @php
                $emailLogo = \App\Models\Setting::getValue('company_logo_full');
                $emailLogoUrl = !empty($emailLogo) && \Illuminate\Support\Facades\Storage::disk('public')->exists($emailLogo)
                    ? asset('storage/' . $emailLogo)
                    : asset('images/TDS-side-text.png');
                $companyName = \App\Models\Setting::getValue('company_name', 'Trois Dinamika Sentosa');
            @endphp
            <img src="{{ $emailLogoUrl }}" alt="{{ $companyName }}" style="height: 38px; width: auto; display: inline-block;">
        </div>

        <div style="padding: 40px 35px;">
            <p style="font-size: 14px; color: #64748b; margin-top: 0; font-weight: 600; text-transform: uppercase;">
                Manajemen Akses Pengguna Utama
            </p>
            
            <h3 style="color: #0f172a; font-size: 18px; margin-top: 5px; margin-bottom: 20px; font-weight: 700;">
                Selamat Bergabung, {{ $user->full_name }}
            </h3>
            
            <p style="font-size: 15px; line-height: 1.6; color: #334155; margin-bottom: 15px; text-align: justify;">
                Akun personil Anda telah berhasil didaftarkan secara resmi oleh Administrator pada **Sistem ERP Utama Trois Dinamika Sentosa** dengan data identitas login sebagai berikut:
            </p>

            <div style="background-color: #f8fafc; padding: 15px; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 25px; font-size: 14px;">
                <span style="display:block; margin-bottom: 5px;"><strong>Username:</strong> {{ $user->username }}</span>
                <span><strong>Email:</strong> {{ $user->email }}</span>
            </div>
            
            <p style="font-size: 15px; line-height: 1.6; color: #334155; margin-bottom: 30px; text-align: justify;">
                Sebelum Anda dapat masuk dan menggunakan fitur portal, Anda diwajibkan untuk melakukan verifikasi email sekaligus membuat kata sandi privat baru secara mandiri melalui tautan otorisasi di bawah ini:
            </p>
            
            <div style="text-align: center; margin: 35px 0;">
                <a href="{{ $url }}" style="background-color: #2563eb; color: #ffffff; padding: 14px 32px; text-decoration: none; border-radius: 8px; font-weight: 600; display: inline-block; font-size: 14px;">
                    Aktivasi Akun & Buat Password
                </a>
            </div>
            
            <div style="background-color: #f1f5f9; padding: 15px 20px; border-radius: 10px; border-left: 4px solid #3b82f6; margin-bottom: 25px;">
                <p style="font-size: 13px; color: #1e3a8a; margin: 0; line-height: 1.5;">
                    <strong>Catatan Keamanan:</strong> Demi mematuhi standarisasi IT Security korporat, tautan aktivasi ini dilindungi enkripsi dinamis dan hanya berlaku selama <strong>10 menit</strong> sejak pesan ini diterbitkan.
                </p>
            </div>
        </div>
        
        <div style="background-color: #f8fafc; padding: 25px 35px; border-top: 1px solid #e2e8f0; text-align: center;">
            <p style="font-size: 13px; color: #475569; margin: 0; font-weight: 600;">IT Corporate Security Division</p>
            <p style="font-size: 12px; color: #94a3b8; margin-top: 4px; margin-bottom: 0;">Trois Dinamika Sentosa &copy; {{ date('Y') }}.</p>
        </div>
    </div>
    
</body>
</html>