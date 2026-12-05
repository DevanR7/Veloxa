<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Sales Order - {{ $order->order_number }}</title>
    <style>
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 8.5pt; color: #1e293b; margin: 0; padding: 0; }
        
        .company-name { font-size: 14pt; font-weight: bold; color: #0f172a; }
        .document-title { font-size: 16pt; font-weight: bold; color: #dc2626; }
        
        .items-table { border-collapse: collapse; width: 100%; }
        .items-table th { background-color: #f1f5f9; color: #334155; font-weight: bold; text-transform: uppercase; border-top: 1px solid #cbd5e1; border-bottom: 2px solid #cbd5e1; }
        .items-table td { border-bottom: 1px solid #e2e8f0; color: #1e293b; }
    </style>
</head>
<body>

    <!-- Header Section -->
    <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom: 15px;">
        <tr>
            <td width="55%" valign="top">
                @php
                    $soLogo = \App\Models\Setting::getValue('company_logo_full');
                    $soLogoUrl = !empty($soLogo) && \Illuminate\Support\Facades\Storage::disk('public')->exists($soLogo)
                        ? asset('storage/' . $soLogo)
                        : asset('images/TDS-side-text.png');
                @endphp
                <img src="{{ $soLogoUrl }}" alt="Logo" style="height: 32px; max-width: 180px; object-fit: contain; margin-bottom: 4px;" onerror="this.style.display='none'"><br>
                <span class="company-name">{{ \App\Models\Setting::getValue('company_name', 'Trois Dinamika Sentosa') }}</span><br>
                <span style="font-size: 8.5pt; color: #475569;">
                    {{ \App\Models\Setting::getValue('company_address', 'Permata Batursari Blok K3 No. 15, Plamongan Indah') }}<br>
                    Telp: {{ \App\Models\Setting::getValue('company_phone', '081-809-550-671') }}
                </span>
            </td>
            <td width="45%" valign="top" align="right">
                <span class="document-title">SALES ORDER</span><br><br>
                <table width="100%" cellpadding="1" cellspacing="0">
                    <tr>
                        <td align="right" width="40%" style="font-size: 8.5pt; color: #0f172a;"><strong>No:</strong></td>
                        <td align="right" width="60%" style="font-size: 8.5pt; color: #334155;">{{ $order->order_number }}</td>
                    </tr>
                    <tr>
                        <td align="right" style="font-size: 8.5pt; color: #0f172a;"><strong>Tanggal:</strong></td>
                        <td align="right" style="font-size: 8.5pt; color: #334155;">{{ \Carbon\Carbon::parse($order->order_date)->translatedFormat('d F Y') }}</td>
                    </tr>
                    @if($order->due_date)
                    <tr>
                        <td align="right" style="font-size: 8.5pt; color: #0f172a;"><strong>Jatuh Tempo:</strong></td>
                        <td align="right" style="font-size: 8.5pt; color: #334155;">{{ \Carbon\Carbon::parse($order->due_date)->translatedFormat('d F Y') }}</td>
                    </tr>
                    @endif
                    <tr>
                        <td align="right" style="font-size: 8.5pt; color: #0f172a;"><strong>Sales:</strong></td>
                        <td align="right" style="font-size: 8.5pt; color: #334155;">{{ $order->salesperson ? $order->salesperson->full_name : 'Sales Executive HQ' }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- Client Info -->
    <table width="100%" cellpadding="6" cellspacing="0" style="background-color: #f8fafc; border: 1px solid #e2e8f0; margin-bottom: 15px;">
        <tr>
            <td width="12%" valign="top" style="color: #64748b; font-weight: bold; font-size: 8.5pt;">Pelanggan:</td>
            <td width="88%" valign="top" style="font-size: 8.5pt;">
                <strong style="color: #0f172a; font-size: 9.5pt;">{{ $order->client->client_name }}</strong>
                @if($order->client->person_in_charge)
                    <span style="color: #64748b;">(PIC: {{ $order->client->person_in_charge }})</span>
                @endif
                <br>
                <span style="color: #475569;">{{ $order->client->address ?? '-' }}</span>
                @if($order->client->phone_number || $order->client->phone)
                    &nbsp;|&nbsp; <span style="color: #475569;">Telp: {{ $order->client->phone_number ?? $order->client->phone }}</span>
                @endif
            </td>
        </tr>
    </table>

    <!-- Products Table -->
    <table class="items-table" width="100%" cellpadding="5" cellspacing="0" style="margin-bottom: 15px;">
        <thead>
            <tr>
                <th width="5%" align="center">No</th>
                <th width="37%" align="left">Deskripsi Produk</th>
                <th width="10%" align="right">Qty</th>
                <th width="10%" align="center">Satuan</th>
                <th width="13%" align="right">Harga Satuan</th>
                <th width="10%" align="right">Diskon</th>
                <th width="15%" align="right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $index => $item)
            <tr>
                <td align="center" valign="top">{{ $index + 1 }}</td>
                <td align="left" valign="top">
                    <strong>{{ $item->product->product_name }}</strong><br>
                    @if($item->product->product_code)
                        <span style="font-size: 7.5pt; color: #64748b;">{{ $item->product->product_code }}</span>
                    @endif
                </td>
                <td align="right" valign="top">{{ number_format($item->quantity, 2, ',', '.') }}</td>
                <td align="center" valign="top">{{ $item->product->unit->name ?? 'Pcs' }}</td>
                <td align="right" valign="top">{{ number_format($item->price_per_unit, 2, ',', '.') }}</td>
                <td align="right" valign="top">
                    @php
                        $discTotal = 0;
                        $discBadgeText = '-';
                        if($item->discounts && is_array($item->discounts) && count($item->discounts) > 0) {
                            $runningBase = $item->price_per_unit * $item->quantity;
                            $currentPrice = $runningBase;
                            $parts = [];
                            foreach($item->discounts as $d) {
                                if(is_array($d) && isset($d['type'])) {
                                    $val = floatval($d['value'] ?? 0);
                                    if($val > 0) {
                                        if($d['type'] === 'percentage') {
                                            $discAmt = $currentPrice * ($val / 100);
                                            $currentPrice -= $discAmt;
                                            $parts[] = rtrim(rtrim(number_format($val, 2, ',', '.'), '0'), ',') . '%';
                                        } else {
                                            $currentPrice -= $val;
                                            $parts[] = 'Rp ' . number_format($val, 0, ',', '.');
                                        }
                                    }
                                } else if(is_numeric($d)) {
                                    $val = floatval($d);
                                    if($val > 0) {
                                        $discAmt = $currentPrice * ($val / 100);
                                        $currentPrice -= $discAmt;
                                        $parts[] = rtrim(rtrim(number_format($val, 2, ',', '.'), '0'), ',') . '%';
                                    }
                                }
                            }
                            $discTotal = $runningBase - $currentPrice;
                            if(count($parts) > 0) {
                                $discBadgeText = implode(' + ', $parts);
                            }
                        }
                    @endphp
                    @if($discBadgeText !== '-')
                        <span style="font-weight: bold; color: #b45309;">{{ $discBadgeText }}</span>
                        @if($discTotal > 0)
                            <div style="font-size: 7.5pt; color: #64748b;">(-{{ number_format($discTotal, 2, ',', '.') }})</div>
                        @endif
                    @else
                        -
                    @endif
                </td>
                <td align="right" valign="top" style="font-weight: bold;">{{ number_format($item->subtotal, 2, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Footer Summary Section -->
    <table width="100%" cellpadding="0" cellspacing="0" style="margin-top: 5px;">
        <tr>
            <td width="60%" valign="top" style="padding-right: 20px;">
                @php
                    $cleanNotes = preg_replace('/\[Sistem:.*?\]/s', '', $order->notes ?? '');
                    $cleanNotes = trim(preg_replace("/\n{3,}/", "\n\n", $cleanNotes));
                @endphp
                @if($cleanNotes)
                <table width="100%" cellpadding="6" cellspacing="0" style="background-color: #f8fafc; border: 1px solid #e2e8f0;">
                    <tr>
                        <td style="font-size: 8pt; color: #475569;">
                            <strong style="color: #0f172a;">Catatan Tambahan:</strong><br>
                            {!! nl2br(e($cleanNotes)) !!}
                        </td>
                    </tr>
                </table>
                @endif
            </td>

            <td width="40%" valign="top">
                <table width="100%" cellpadding="3" cellspacing="0">
                    <tr>
                        <td align="right" width="60%" style="color: #475569; font-weight: bold;">Subtotal:</td>
                        <td align="right" width="40%" style="font-weight: bold; color: #0f172a;">{{ number_format($order->subtotal, 2, ',', '.') }}</td>
                    </tr>
                    @if($order->discount_amount > 0)
                    <tr>
                        <td align="right" style="color: #475569; font-weight: bold;">Diskon ({{ rtrim(rtrim(number_format($order->discount_percentage, 2, ',', '.'), '0'), ',') }}%):</td>
                        <td align="right" style="font-weight: bold; color: #dc2626;">-{{ number_format($order->discount_amount, 2, ',', '.') }}</td>
                    </tr>
                    @endif
                    @if($order->apply_disc_fee && $order->disc_fee_amount > 0)
                    <tr>
                        <td align="right" style="color: #475569; font-weight: bold;">Pot. Khusus:</td>
                        <td align="right" style="font-weight: bold; color: #dc2626;">-{{ number_format($order->disc_fee_amount, 2, ',', '.') }}</td>
                    </tr>
                    @endif
                    @if($order->apply_rounding_discount && $order->rounding_discount_amount > 0)
                    <tr>
                        <td align="right" style="color: #475569; font-weight: bold;">Pembulatan:</td>
                        <td align="right" style="font-weight: bold; color: #dc2626;">-{{ number_format($order->rounding_discount_amount, 2, ',', '.') }}</td>
                    </tr>
                    @endif
                    @if($order->taxable_amount > 0 && $order->dpp > 0)
                    <tr>
                        <td align="right" style="color: #475569; font-weight: bold;">DPP:</td>
                        <td align="right" style="font-weight: bold; color: #0f172a;">{{ number_format($order->dpp, 2, ',', '.') }}</td>
                    </tr>
                    @endif
                    @if($order->ppn > 0)
                    <tr>
                        <td align="right" style="color: #475569; font-weight: bold;">PPN:</td>
                        <td align="right" style="font-weight: bold; color: #0f172a;">{{ number_format($order->ppn, 2, ',', '.') }}</td>
                    </tr>
                    @endif
                    <tr>
                        <td align="right" style="padding-top: 5px; font-size: 10.5pt; font-weight: bold; color: #0f172a;">GRAND TOTAL:</td>
                        <td align="right" style="padding-top: 5px; border-top: 1.5px solid #0f172a; font-size: 11pt; font-weight: 900; color: #000000;">Rp {{ number_format($order->total_amount, 2, ',', '.') }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- Signature Section -->
    <table width="100%" cellpadding="0" cellspacing="0" style="margin-top: 30px; text-align: center; font-size: 8.5pt;">
        <tr>
            <td width="33.33%" align="center">
                Dibuat Oleh,<br><br><br><br>
                <strong>( {{ $order->salesperson ? $order->salesperson->full_name : 'Sales Executive HQ' }} )</strong>
            </td>
            <td width="33.33%" align="center">
                Disetujui Oleh,<br><br><br><br>
                <strong>( ........................ )</strong>
            </td>
            <td width="33.33%" align="center">
                Pelanggan,<br><br><br><br>
                <strong>( {{ $order->client->client_name }} )</strong>
            </td>
        </tr>
    </table>

</body>
</html>