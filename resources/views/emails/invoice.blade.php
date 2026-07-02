<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Tagihan Invoice</title>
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
            <h2>Halo, {{ $invoice->client->client_name }}</h2>
            <p>Terima kasih atas kepercayaan Anda kepada kami. Berikut adalah rincian tagihan (invoice) untuk transaksi Anda:</p>
            
            <table class="details-table">
                <tr>
                    <th>Nomor Invoice</th>
                    <td><strong>{{ $invoice->invoice_number }}</strong></td>
                </tr>
                <tr>
                    <th>Tanggal Invoice</th>
                    <td>{{ \Carbon\Carbon::parse($invoice->order_date)->format('d F Y') }}</td>
                </tr>
                <tr>
                    <th>Jatuh Tempo</th>
                    <td>{{ $invoice->due_date ? \Carbon\Carbon::parse($invoice->due_date)->format('d F Y') : '-' }}</td>
                </tr>
                <tr>
                    <th>Total Tagihan</th>
                    <td><strong>Rp {{ number_format($invoice->total_amount, 0, ',', '.') }}</strong></td>
                </tr>
            </table>

            <p>Dokumen invoice lengkap dalam format PDF telah kami lampirkan pada email ini.</p>
            <p>Silakan lakukan pembayaran sebelum tanggal jatuh tempo ke rekening yang tertera pada lampiran dokumen.</p>
            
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
