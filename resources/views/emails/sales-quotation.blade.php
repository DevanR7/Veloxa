<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Surat Penawaran Harga</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
            color: #333333;
        }
        .container {
            max-width: 600px;
            margin: 20px auto;
            background: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .header {
            background-color: #2563eb;
            color: #ffffff;
            padding: 20px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
        }
        .content {
            padding: 30px;
        }
        .content h2 {
            font-size: 18px;
            color: #1e40af;
        }
        .details-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        .details-table th, .details-table td {
            text-align: left;
            padding: 8px;
            border-bottom: 1px solid #e5e7eb;
        }
        .details-table th {
            color: #6b7280;
            font-weight: normal;
            width: 40%;
        }
        .footer {
            background-color: #f9fafb;
            padding: 15px;
            text-align: center;
            font-size: 12px;
            color: #9ca3af;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>{{ $settings['company_name'] ?? 'Perusahaan' }}</h1>
        </div>
        <div class="content">
            <h2>Halo, {{ $quotation->client->client_name }}</h2>
            <p>Terima kasih atas minat Anda terhadap layanan dan produk kami. Berikut adalah rincian Surat Penawaran Harga (Sales Quotation) untuk Anda:</p>
            
            <table class="details-table">
                <tr>
                    <th>No. Penawaran</th>
                    <td><strong>{{ $quotation->quotation_number }}</strong></td>
                </tr>
                <tr>
                    <th>Tanggal Dibuat</th>
                    <td>{{ \Carbon\Carbon::parse($quotation->quotation_date)->translatedFormat('d F Y') }}</td>
                </tr>
                <tr>
                    <th>Berlaku Sampai</th>
                    <td>{{ $quotation->valid_until ? \Carbon\Carbon::parse($quotation->valid_until)->translatedFormat('d F Y') : '-' }}</td>
                </tr>
                <tr>
                    <th>Total Penawaran</th>
                    <td><strong>Rp {{ number_format($quotation->total_amount, 0, ',', '.') }}</strong></td>
                </tr>
            </table>

            <p>Dokumen Surat Penawaran Harga (Quotation) lengkap dengan rincian item, syarat, dan ketentuan telah kami lampirkan dalam format PDF pada email ini.</p>
            <p>Apabila Anda memiliki pertanyaan lebih lanjut, jangan ragu untuk membalas pesan ini atau menghubungi tim Sales kami.</p>
            
            <p>Hormat kami,</p>
            <p><strong>Tim {{ $settings['company_name'] ?? 'Perusahaan' }}</strong></p>
        </div>
        <div class="footer">
            <p>&copy; {{ date('Y') }} {{ $settings['company_name'] ?? 'Perusahaan' }}. All rights reserved.</p>
            @if(isset($settings['company_phone']))
                <p>Telp: {{ $settings['company_phone'] }}</p>
            @endif
        </div>
    </div>
</body>
</html>
