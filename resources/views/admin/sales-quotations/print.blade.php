<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Sales Quotation - {{ $quotation->quotation_number }}</title>
    <style>
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 8pt; color: #1e293b; margin: 0; padding: 0; }
        
        .company-name { font-size: 13pt; font-weight: bold; color: #0f172a; }
        .document-title { font-size: 15pt; font-weight: bold; color: #2563eb; }
        
        .items-table { border-collapse: collapse; width: 100%; }
        .items-table th { background-color: #f1f5f9; color: #334155; font-weight: bold; font-size: 7.5pt; text-transform: uppercase; border-top: 1px solid #cbd5e1; border-bottom: 1.5px solid #cbd5e1; }
        .items-table td { border-bottom: 1px solid #e2e8f0; color: #1e293b; font-size: 8pt; }
    </style>
</head>
<body>

    <!-- Header Section -->
    <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom: 8px;">
        <tr>
            <td width="55%" valign="top">
                @php
                    $sqLogo = \App\Models\Setting::getValue('company_logo_full');
                    $sqLogoUrl = !empty($sqLogo) && \Illuminate\Support\Facades\Storage::disk('public')->exists($sqLogo)
                        ? asset('storage/' . $sqLogo)
                        : asset('images/TDS-side-text.png');
                @endphp
                <img src="{{ $sqLogoUrl }}" alt="Logo" style="height: 32px; max-width: 180px; object-fit: contain; margin-bottom: 4px;" onerror="this.style.display='none'"><br>
                <span class="company-name">{{ \App\Models\Setting::getValue('company_name', 'Trois Dinamika Sentosa') }}</span><br>
                <span style="font-size: 8pt; color: #475569;">
                    {{ \App\Models\Setting::getValue('company_address', 'Permata Batursari Blok K3 No. 15, Plamongan Indah') }}<br>
                    Telp: {{ \App\Models\Setting::getValue('company_phone', '081-809-550-671') }}
                </span>
            </td>
            <td width="45%" valign="top" align="right">
                <span class="document-title">SALES QUOTATION</span><br>
                <table width="100%" cellpadding="1" cellspacing="0">
                    <tr>
                        <td align="right" width="40%" style="font-size: 8pt; color: #0f172a;"><strong>No:</strong></td>
                        <td align="right" width="60%" style="font-size: 8pt; color: #334155;">{{ $quotation->quotation_number }}</td>
                    </tr>
                    <tr>
                        <td align="right" style="font-size: 8pt; color: #0f172a;"><strong>Tanggal:</strong></td>
                        <td align="right" style="font-size: 8pt; color: #334155;">{{ \Carbon\Carbon::parse($quotation->quotation_date)->translatedFormat('d F Y') }}</td>
                    </tr>
                    @if($quotation->valid_until)
                    <tr>
                        <td align="right" style="font-size: 8pt; color: #0f172a;"><strong>Berlaku S/D:</strong></td>
                        <td align="right" style="font-size: 8pt; color: #334155;">{{ \Carbon\Carbon::parse($quotation->valid_until)->translatedFormat('d F Y') }}</td>
                    </tr>
                    @endif
                    <tr>
                        <td align="right" style="font-size: 8pt; color: #0f172a;"><strong>Dibuat Oleh:</strong></td>
                        <td align="right" style="font-size: 8pt; color: #334155;">{{ $quotation->creator ? $quotation->creator->name : 'Tim Sales' }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- Client Info -->
    <table width="100%" cellpadding="4" cellspacing="0" style="background-color: #f8fafc; border: 1px solid #e2e8f0; margin-bottom: 8px;">
        <tr>
            <td width="14%" valign="top" style="color: #64748b; font-weight: bold; font-size: 8pt;">Penawaran Ke:</td>
            <td width="86%" valign="top" style="font-size: 8pt;">
                <strong style="color: #0f172a; font-size: 9pt;">{{ $quotation->client->client_name }}</strong>
                @if($quotation->client->person_in_charge)
                    <span style="color: #64748b;">(PIC: {{ $quotation->client->person_in_charge }})</span>
                @endif
                <br>
                <span style="color: #475569;">{{ $quotation->client->address ?? '-' }}</span>
                @if($quotation->client->phone_number || $quotation->client->phone)
                    &nbsp;|&nbsp; <span style="color: #475569;">Telp: {{ $quotation->client->phone_number ?? $quotation->client->phone }}</span>
                @endif
            </td>
        </tr>
    </table>

    <!-- Products Table -->
    <table class="items-table" width="100%" cellpadding="3" cellspacing="0" style="margin-bottom: 8px;">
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
            @foreach($quotation->items as $index => $item)
            <tr>
                <td align="center" valign="top">{{ $index + 1 }}</td>
                <td align="left" valign="top">
                    <strong>{{ $item->product ? $item->product->product_name : $item->description }}</strong>
                    @if($item->product && $item->product->product_code)
                        <br><span style="font-size: 7pt; color: #64748b;">{{ $item->product->product_code }}</span>
                    @endif
                    @if($item->description && $item->product && $item->description !== $item->product->product_name)
                        <br><span style="font-size: 7.5pt; color: #475569; font-style: italic;">{{ $item->description }}</span>
                    @endif
                </td>
                <td align="right" valign="top">{{ number_format($item->quantity, 2, ',', '.') }}</td>
                <td align="center" valign="top">{{ $item->product && $item->product->unit ? $item->product->unit->name : 'Pcs' }}</td>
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
                            <div style="font-size: 7pt; color: #64748b;">(-{{ number_format($discTotal, 2, ',', '.') }})</div>
                        @endif
                    @else
                        -
                    @endif
                </td>
                <td align="right" valign="top">{{ number_format($item->subtotal, 2, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Totals Section -->
    <table width="100%" cellpadding="2" cellspacing="0" style="margin-bottom: 8px;">
        <tr>
            <!-- Notes -->
            <td width="58%" valign="top">
                @if($quotation->notes || $quotation->terms_conditions)
                    <div style="font-size: 7pt; color: #475569; padding: 4px; border: 1px solid #e2e8f0; background-color: #f8fafc; border-radius: 4px;">
                        @if($quotation->notes)
                            <strong>Catatan:</strong><br>
                            {!! nl2br(e($quotation->notes)) !!}<br>
                        @endif
                        @if($quotation->terms_conditions)
                            <strong>Syarat & Ketentuan:</strong><br>
                            {!! nl2br(e($quotation->terms_conditions)) !!}
                        @endif
                    </div>
                @endif
            </td>
            
            <!-- Amount Calculations -->
            <td width="42%" valign="top">
                <table width="100%" cellpadding="2" cellspacing="0">
                    <tr>
                        <td align="right" width="60%" style="font-size: 8pt; color: #334155;"><strong>Subtotal:</strong></td>
                        <td align="right" width="40%" style="font-size: 8pt; color: #0f172a;">{{ number_format($quotation->subtotal, 2, ',', '.') }}</td>
                    </tr>
                    @if($quotation->discount_amount > 0)
                    <tr>
                        <td align="right" style="font-size: 8pt; color: #334155;"><strong>Diskon:</strong></td>
                        <td align="right" style="font-size: 8pt; color: #dc2626;">- {{ number_format($quotation->discount_amount, 2, ',', '.') }}</td>
                    </tr>
                    @endif
                    @if($quotation->ppn > 0)
                    <tr>
                        <td align="right" style="font-size: 8pt; color: #334155;"><strong>PPN:</strong></td>
                        <td align="right" style="font-size: 8pt; color: #0f172a;">{{ number_format($quotation->ppn, 2, ',', '.') }}</td>
                    </tr>
                    @endif
                    <tr>
                        <td align="right" style="font-size: 9pt; color: #0f172a; border-top: 1px solid #cbd5e1; padding-top: 3px;"><strong>TOTAL:</strong></td>
                        <td align="right" style="font-size: 9pt; color: #0f172a; font-weight: bold; border-top: 1px solid #cbd5e1; padding-top: 3px;">Rp {{ number_format($quotation->total_amount, 2, ',', '.') }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- Footer Signature -->
    <table width="100%" cellpadding="0" cellspacing="0" style="margin-top: 8px;">
        <tr>
            <td width="33%" align="center">
                <br><br><br>
                <span style="font-size: 8pt; color: #0f172a; border-top: 1px solid #94a3b8; padding-top: 3px;">( Pelanggan )</span>
            </td>
            <td width="34%"></td>
            <td width="33%" align="center">
                Hormat Kami,<br><br><br>
                <span style="font-size: 8pt; color: #0f172a; border-top: 1px solid #94a3b8; padding-top: 3px;">( {{ $quotation->creator ? $quotation->creator->name : 'Tim Sales' }} )</span>
            </td>
        </tr>
    </table>

</body>
</html>
