<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Alamat Email - Trois Dinamika Sentosa</title>
</head>
<body style="font-family: 'Segoe UI', Arial, sans-serif; background-color: #f8fafc; padding: 40px 20px; margin: 0; color: #334155; -webkit-font-smoothing: antialiased;">
    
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
                Otentikasi Pendaftaran Pengguna Baru
            </p>
            
            <h3 style="color: #0f172a; font-size: 18px; margin-top: 5px; margin-bottom: 20px; font-weight: 700;">
                Yth. {{ $name }},
            </h3>
            
            <p style="font-size: 15px; line-height: 1.6; color: #334155; margin-bottom: 15px; text-align: justify;">
                Terima kasih telah melakukan pengajuan pendaftaran akun staf pada **Portal Utama ERP Admin Trois Dinamika Sentosa**. 
            </p>
            
            <p style="font-size: 15px; line-height: 1.6; color: #334155; margin-bottom: 25px; text-align: justify;">
                Sesuai dengan protokol kebijakan keamanan siber internal perusahaan, kami memerlukan verifikasi bahwa alamat email ini adalah valid dan benar milik Anda. Silakan gunakan Kode Otentikasi (OTP) di bawah ini untuk menyelesaikan proses verifikasi:
            </p>
            
            <div style="text-align: center; margin: 35px 0;">
                <div style="display: inline-block; background-color: #f1f5f9; border: 1px solid #cbd5e1; padding: 18px 40px; border-radius: 12px;">
                    <h1 style="font-family: 'Courier New', Courier, monospace; font-size: 36px; font-weight: 800; color: #2563eb; letter-spacing: 8px; margin: 0; padding-left: 8px;">
                        {{ $otp }}
                    </h1>
                </div>
            </div>
            
            <div style="background-color: #f1f5f9; padding: 15px 20px; border-radius: 10px; border-left: 4px solid #3b82f6; margin-bottom: 25px;">
                <p style="font-size: 13px; color: #1e3a8a; margin: 0; line-height: 1.5;">
                    <strong>Informasi Penting:</strong> Kode OTP ini bersifat rahasia, hanya dapat digunakan satu kali, dan akan kedaluwarsa secara otomatis dalam waktu <strong>10 menit</strong>. Jika Anda meminta kode OTP baru, maka kode di atas otomatis tidak berlaku lagi.
                </p>
            </div>
            
            <p style="font-size: 13px; color: #64748b; line-height: 1.6; margin-bottom: 0; text-align: justify;">
                *Apabila Anda tidak merasa melakukan tindakan pendaftaran ini, mohon abaikan pesan ini dengan aman atau segera hubungi Tim **IT Support Trois Dinamika Sentosa** untuk mencegah indikasi penyalahgunaan hak akses.*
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