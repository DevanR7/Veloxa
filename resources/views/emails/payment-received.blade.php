<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Kuitansi Pembayaran</title>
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
            background-color: #10b981; /* Emerald green for success */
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
            color: #047857;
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
    @php
        $isSingle = $type === 'single';
        $clientName = $isSingle ? ($payment->invoice->client->client_name ?? '-') : ($payment->client->client_name ?? '-');
        $paymentAmount = $isSingle ? ($payment->amount ?? 0) : ($payment->total_amount ?? 0);
        $reference = $isSingle ? ($payment->invoice->invoice_number ?? '-') : ($payment->payment_number ?? '-');
        $date = $payment->payment_date ?? date('Y-m-d');
        $method = $isSingle ? ($payment->paymentMethod->name ?? '-') : ($payment->payment_method->name ?? '-');
    @endphp
    
    <div class="container">
        <div class="header">
            <h1>{{ $companyName }}</h1>
        </div>
        <div class="content">
            <h2>Halo, {{ $clientName }}</h2>
            <p>Terima kasih, kami telah menerima pembayaran Anda dengan rincian sebagai berikut:</p>
            
            <table class="details-table">
                <tr>
                    <th>Nomor Referensi</th>
                    <td><strong>{{ $reference }}</strong></td>
                </tr>
                <tr>
                    <th>Tanggal Bayar</th>
                    <td>{{ \Carbon\Carbon::parse($date)->format('d F Y') }}</td>
                </tr>
                <tr>
                    <th>Metode Pembayaran</th>
                    <td>{{ $method }}</td>
                </tr>
                <tr>
                    <th>Total Dibayar</th>
                    <td><strong style="color: #10b981;">Rp {{ number_format($paymentAmount, 0, ',', '.') }}</strong></td>
                </tr>
            </table>

            <p>Dokumen Kuitansi lengkap dalam format PDF telah kami lampirkan pada email ini (jika tersedia).</p>
            <p>Simpan email dan lampiran ini sebagai bukti pembayaran yang sah.</p>
            
            <p>Hormat kami,</p>
            <p><strong>Tim {{ $companyName }}</strong></p>
        </div>
        <div class="footer">
            <p>&copy; {{ date('Y') }} {{ $companyName }}. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
