<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PO - {{ $purchaseOrder->po_number }}</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js" integrity="sha512-GsLlZN/3F2ErC5ifS5QtgpiJtWd43JWSuIgh7mbzZ8zBps+dvLusV+eNQATqgA/HdeKFVgA5v3S/cIrLF7QnIg==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

    <style>
        body {
            background-color: #f3f4f6;
            font-family: 'Arial', 'Helvetica Neue', Helvetica, sans-serif;
            color: #333333;
        }
        
        #document-content {
            width: 210mm;
            min-height: 297mm;
            padding: 12mm 15mm;
            margin: 0 auto;
            background: white;
            box-sizing: border-box;
        }

        .preview-mode #document-content {
            margin-top: 80px;
            margin-bottom: 40px;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }

        /* Styling Tabel Standar Dokumen */
        table.po-table th {
            border-top: 2px solid #333;
            border-bottom: 2px solid #333;
            padding: 8px 6px;
            font-size: 11px;
            font-weight: bold;
            color: #111;
        }
        table.po-table td {
            border-bottom: 1px dotted #ccc;
            padding: 8px 6px;
            font-size: 12px;
            vertical-align: top;
        }
    </style>
</head>
<body class="preview-mode">

    <div id="loading-overlay" class="fixed inset-0 bg-gray-900 bg-opacity-80 flex flex-col items-center justify-center z-[100] text-white">
        <div class="animate-spin rounded-full h-12 w-12 border-t-4 border-b-4 border-blue-500 mb-4"></div>
        <h2 class="text-lg font-bold">Menyiapkan Dokumen PDF...</h2>
        <p class="text-xs text-gray-300 mt-2">Mohon tunggu sebentar.</p>
    </div>

    <div id="action-buttons" class="hidden text-center p-4 bg-gray-800 text-white fixed top-0 w-full shadow-lg z-50 flex justify-center gap-4">
        <button onclick="downloadPDF()" class="bg-blue-600 hover:bg-blue-700 px-6 py-2 rounded-lg font-semibold text-sm shadow transition-colors">⬇️ Download Ulang PDF</button>
        <button onclick="window.close()" class="bg-gray-600 hover:bg-gray-700 px-6 py-2 rounded-lg font-semibold text-sm shadow transition-colors">Tutup Tab</button>
    </div>

    <div id="document-content">
        
        <div class="flex justify-between items-start border-b-2 border-gray-800 pb-5 mb-5">
            <div class="flex flex-col">
                @php
                    $companyLogoUrl = !empty($settings['company_logo_full']) && \Illuminate\Support\Facades\Storage::disk('public')->exists($settings['company_logo_full'])
                        ? asset('storage/' . $settings['company_logo_full'])
                        : asset('images/TDS-side-text.png');
                @endphp
                <img src="{{ $companyLogoUrl }}" alt="Logo" class="h-10 mb-3 object-contain object-left" onerror="this.style.display='none'">
                <h1 class="text-sm font-bold text-gray-900 uppercase tracking-wide">{{ $settings['company_name'] ?? 'PT. Trois Dinamika Sentosa' }}</h1>
                <p class="text-[10px] text-gray-600 mt-1 max-w-[250px] leading-relaxed">
                    {{ $settings['company_address'] ?? 'Alamat Perusahaan Belum Diatur' }}<br>
                    T: {{ $settings['company_phone'] ?? '-' }} | E: {{ $settings['company_email'] ?? '-' }}
                </p>
            </div>
            <div class="text-right">
                <h2 class="text-2xl font-bold text-gray-900 uppercase tracking-widest mb-3">Purchase Order</h2>
                <table class="text-[11px] ml-auto">
                    <tr>
                        <td class="text-gray-500 text-right pr-3 py-0.5">Nomor PO:</td>
                        <td class="font-bold text-gray-900 text-right">{{ $purchaseOrder->po_number }}</td>
                    </tr>
                    <tr>
                        <td class="text-gray-500 text-right pr-3 py-0.5">Tanggal Pesanan:</td>
                        <td class="font-semibold text-gray-900 text-right">{{ \Carbon\Carbon::parse($purchaseOrder->order_date)->translatedFormat('d F Y') }}</td>
                    </tr>
                    <tr>
                        <td class="text-gray-500 text-right pr-3 py-0.5">Jatuh Tempo:</td>
                        <td class="font-semibold text-gray-900 text-right">{{ $purchaseOrder->due_date ? \Carbon\Carbon::parse($purchaseOrder->due_date)->translatedFormat('d F Y') : 'Cash / COD' }}</td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="mb-5 flex gap-10">
            <div class="w-1/2">
                <h3 class="text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-1 border-b border-gray-300 pb-1">Kepada Yth. Supplier:</h3>
                <p class="text-[13px] font-bold text-gray-900 mt-2">{{ $purchaseOrder->supplier->supplier_name }}</p>
                <p class="text-[11px] text-gray-700 mt-0.5 leading-relaxed">{{ $purchaseOrder->supplier->address ?: 'Alamat belum diatur' }}</p>
                <p class="text-[11px] text-gray-700 mt-1">
                    <strong>UP:</strong> {{ $purchaseOrder->supplier->person_in_charge ?: '-' }} <br> 
                    <strong>Telp:</strong> {{ $purchaseOrder->supplier->phone_number ?: '-' }}
                </p>
            </div>
            <div class="w-1/2">
                <h3 class="text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-1 border-b border-gray-300 pb-1">Informasi Tambahan:</h3>
                <table class="text-[11px] w-full mt-2">
                    <tr>
                        <td class="text-gray-600 py-0.5 w-32">Diminta Oleh</td>
                        <td class="font-semibold">: {{ $purchaseOrder->requester->full_name ?? 'Admin Sistem' }}</td>
                    </tr>
                    <tr>
                        <td class="text-gray-600 py-0.5">No. Referensi / Faktur</td>
                        <td class="font-semibold">: {{ $purchaseOrder->supplier_invoice_number ?: '-' }}</td>
                    </tr>
                </table>
            </div>
        </div>

        <table class="w-full po-table mb-6">
            <thead>
                <tr>
                    <th class="text-center w-8">No</th>
                    <th class="text-left">Keterangan Barang</th>
                    <th class="text-center w-20">Kuantitas</th>
                    <th class="text-right w-28">Harga Satuan</th>
                    <th class="text-right w-20">Diskon</th>
                    <th class="text-right w-32">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($purchaseOrder->items as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>
                        <span class="font-bold text-gray-900">{{ $item->product->product_name ?? 'Item Dihapus' }}</span>
                        <div class="text-[10px] text-gray-500 font-mono mt-0.5">{{ $item->product->product_code ?? '' }}</div>
                    </td>
                    <td class="text-center">{{ (float)$item->quantity }} <span class="text-[10px] text-gray-500">{{ $item->product->unit->name ?? 'pcs' }}</span></td>
                    <td class="text-right">Rp {{ number_format($item->price_per_unit, 0, ',', '.') }}</td>
                    <td class="text-right">
                        @if($item->discounts->isNotEmpty())
                            {{ implode(' + ', $item->discounts->pluck('percentage')->map(fn($d) => (float)$d.'%')->toArray()) }}
                        @else
                            -
                        @endif
                    </td>
                    <td class="text-right font-bold text-gray-900">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="flex justify-between items-start mb-10 text-[11px]">
            <div class="w-1/2 pr-8">
                <h3 class="text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-1 border-b border-gray-300 pb-1">Catatan Pesanan</h3>
                <p class="text-gray-800 whitespace-pre-wrap leading-relaxed mt-2">{{ $purchaseOrder->notes ?: 'Sesuai dengan penawaran dan kesepakatan yang berlaku.' }}</p>
            </div>

            <div class="w-1/2 pl-4">
                <table class="w-full">
                    <tr>
                        <td class="py-1 text-gray-700">Subtotal Barang (Gross)</td>
                        <td class="py-1 text-right font-semibold text-gray-900">Rp {{ number_format($purchaseOrder->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="py-1 text-gray-700">Diskon Global {{ $purchaseOrder->disc_fee_percent > 0 ? '('.(float)$purchaseOrder->disc_fee_percent.'%)' : '' }}</td>
                        <td class="py-1 text-right font-semibold text-gray-900">- Rp {{ number_format($purchaseOrder->disc_fee_amount ?? 0, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="py-1 text-gray-700">Penyesuaian Pembulatan</td>
                        <td class="py-1 text-right font-semibold text-gray-900">- Rp {{ number_format($purchaseOrder->rounding_discount_amount ?? 0, 0, ',', '.') }}</td>
                    </tr>
                    
                    <tr><td colspan="2"><hr class="my-1.5 border-gray-300"></td></tr>
                    
                    <tr>
                        <td class="py-1 text-gray-700">Dasar Pengenaan Pajak (DPP)</td>
                        <td class="py-1 text-right font-semibold text-gray-900">Rp {{ number_format($purchaseOrder->dpp ?? 0, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="py-1 text-gray-700">PPN ({{ $purchaseOrder->tax ? (float)$purchaseOrder->tax->rate : 0 }}%)</td>
                        <td class="py-1 text-right font-semibold text-gray-900">+ Rp {{ number_format($purchaseOrder->ppn ?? 0, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="py-1 text-gray-700">Biaya Tambahan (Ongkir, dll)</td>
                        <td class="py-1 text-right font-semibold text-gray-900">+ Rp {{ number_format($purchaseOrder->additionalCosts->sum('amount') ?? 0, 0, ',', '.') }}</td>
                    </tr>

                    <tr><td colspan="2"><hr class="my-1.5 border-gray-800 border-b-2"></td></tr>
                    
                    <tr class="text-[13px]">
                        <td class="py-2 font-bold text-gray-900 uppercase">Grand Total</td>
                        <td class="py-2 text-right font-bold text-gray-900">Rp {{ number_format($purchaseOrder->grand_total, 0, ',', '.') }}</td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="grid grid-cols-2 mt-20 text-center text-[11px] text-gray-800">
            <div>
                <p class="mb-16">Disetujui Oleh (Supplier),</p>
                <div class="border-b border-gray-400 w-48 mx-auto"></div>
                <p class="mt-2 font-bold">{{ $purchaseOrder->supplier->person_in_charge ?: 'Nama Terang & Stempel' }}</p>
            </div>
            <div>
                <p class="mb-16">Dikeluarkan Oleh,</p>
                <div class="border-b border-gray-400 w-48 mx-auto"></div>
                <p class="mt-2 font-bold uppercase">PT. Trois Dinamika Sentosa</p>
            </div>
        </div>

    </div>

    <script>
        function downloadPDF() {
            document.getElementById('loading-overlay').style.display = 'flex';
            document.getElementById('action-buttons').style.display = 'none';
            document.body.classList.remove('preview-mode');

            var element = document.getElementById('document-content');
            
            // Konfigurasi konversi PDF presisi
            var opt = {
                margin:       [5, 0, 5, 0], // Margin atas/bawah yang lebih ketat
                filename:     'PO-{{ str_replace('/', '-', $purchaseOrder->po_number) }}.pdf',
                image:        { type: 'jpeg', quality: 1 },
                html2canvas:  { scale: 2, useCORS: true, logging: false },
                jsPDF:        { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };
            
            html2pdf().set(opt).from(element).save().then(function() {
                document.getElementById('loading-overlay').style.display = 'none';
                document.getElementById('action-buttons').style.display = 'flex';
                document.body.classList.add('preview-mode');
            });
        }

        window.onload = function() {
            setTimeout(downloadPDF, 1000);
        };
    </script>
</body>
</html>