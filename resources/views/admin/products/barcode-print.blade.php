<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Label Barcode - {{ $product->product_code }}</title>
    <style>
        @page {
            size: 50mm 30mm;
            margin: 0;
        }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: Arial, sans-serif;
            background: #fff;
            color: #000;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 10px;
        }
        .barcode-card {
            width: 48mm;
            height: 28mm;
            padding: 2mm;
            border: 1px dashed #ccc;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            align-items: center;
            text-align: center;
            background: #fff;
        }
        .product-name {
            font-size: 8pt;
            font-weight: bold;
            line-height: 1.1;
            max-height: 16pt;
            overflow: hidden;
            text-transform: uppercase;
            width: 100%;
        }
        .barcode-wrap {
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            overflow: hidden;
            margin: 1mm 0;
        }
        .barcode-wrap svg {
            width: 100% !important;
            height: auto !important;
            max-height: 38px !important;
            display: block;
        }
        .barcode-code {
            font-size: 7.5pt;
            font-family: monospace;
            font-weight: bold;
            letter-spacing: 1px;
        }
        .price-tag {
            font-size: 8.5pt;
            font-weight: 900;
            font-family: Arial, sans-serif;
        }
        .no-print-bar {
            position: fixed;
            top: 10px;
            left: 50%;
            transform: translateX(-50%);
            background: #1e293b;
            color: #fff;
            padding: 8px 16px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            display: flex;
            gap: 10px;
            align-items: center;
            font-size: 12px;
            z-index: 9999;
        }
        .btn {
            background: #0284c7;
            color: #fff;
            border: none;
            padding: 5px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
        }
        .btn-close {
            background: #475569;
        }
        @media print {
            body {
                padding: 0;
                min-height: auto;
            }
            .barcode-card {
                border: none;
            }
            .no-print-bar {
                display: none !important;
            }
        }
    </style>
</head>
<body>

    <div class="no-print-bar">
        <span>Pratinjau Label Barcode (50mm x 30mm)</span>
        <button class="btn" onclick="window.print()">Cetak Label</button>
        <button class="btn btn-close" onclick="window.close()">Tutup</button>
    </div>

    <div class="barcode-card">
        <div class="product-name">{{ Str::limit($product->product_name, 35) }}</div>
        
        <div class="barcode-wrap">
            {!! $barcodeSVG !!}
        </div>

        <div class="barcode-code">{{ $product->product_code }}</div>
        
        <div class="price-tag">Rp {{ number_format($sellingPrice ?? 0, 0, ',', '.') }}</div>
    </div>

    <script>
        window.addEventListener('load', () => {
            // Uncomment jika ingin otomatis memicu print dialog saat halaman terbuka
            // window.print();
        });
    </script>
</body>
</html>
