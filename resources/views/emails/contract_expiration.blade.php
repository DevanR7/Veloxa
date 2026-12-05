<!DOCTYPE html>
<html>
<head>
    <title>Peringatan Kontrak Karyawan Berakhir</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 5px;">
        <h2 style="color: #d9534f;">Peringatan: Kontrak Karyawan Akan Berakhir</h2>
        
        <p>Halo,</p>
        
        <p>Email ini adalah pemberitahuan otomatis bahwa kontrak kerja atas nama karyawan berikut akan berakhir dalam <strong>{{ $days }} hari</strong>.</p>
        
        <table style="width: 100%; border-collapse: collapse; margin: 20px 0;">
            <tr>
                <td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;">Nama Karyawan</td>
                <td style="padding: 8px; border: 1px solid #ddd;">{{ $contract->employee->first_name }} {{ $contract->employee->last_name }}</td>
            </tr>
            <tr>
                <td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;">No. Kontrak</td>
                <td style="padding: 8px; border: 1px solid #ddd;">{{ $contract->contract_number }}</td>
            </tr>
            <tr>
                <td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;">Tanggal Mulai</td>
                <td style="padding: 8px; border: 1px solid #ddd;">{{ \Carbon\Carbon::parse($contract->start_date)->format('d F Y') }}</td>
            </tr>
            <tr>
                <td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;">Tanggal Selesai</td>
                <td style="padding: 8px; border: 1px solid #ddd; color: #d9534f;"><strong>{{ \Carbon\Carbon::parse($contract->end_date)->format('d F Y') }}</strong></td>
            </tr>
        </table>
        
        <p>Silakan login ke sistem HRIS Trois Dinamika Sentosa untuk meninjau kontrak ini dan mengambil tindakan yang diperlukan (Perpanjangan atau Pemutusan).</p>
        
        <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee; font-size: 0.9em; color: #777;">
            <p>Pesan ini dikirim secara otomatis oleh Sistem HRIS Trois Dinamika Sentosa. Mohon tidak membalas email ini.</p>
        </div>
    </div>
</body>
</html>
