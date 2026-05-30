<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ ___('Print Barcodes') }} - {{ $product->name }}</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            background-color: #f8f9fa;
            font-family: Arial, sans-serif;
        }
        .print-container {
            width: 210mm;
            min-height: 297mm;
            margin: 20px auto;
            background: white;
            padding: 10mm;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .barcode-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15mm 5mm;
            align-content: start;
        }
        .barcode-item {
            text-align: center;
            padding: 10px;
            border: 1px dashed #ccc;
            page-break-inside: avoid;
        }
        .product-name {
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 5px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .product-price {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .barcode-img {
            margin-bottom: 5px;
        }
        .barcode-code {
            font-size: 11px;
            letter-spacing: 2px;
        }
        .no-print {
            text-align: center;
            margin: 20px;
        }
        .btn {
            background-color: #4a6ee0;
            color: white;
            border: none;
            padding: 10px 20px;
            font-size: 16px;
            border-radius: 5px;
            cursor: pointer;
        }
        @media print {
            body { background-color: white; }
            .print-container {
                margin: 0;
                padding: 0;
                box-shadow: none;
                width: 100%;
            }
            .no-print { display: none; }
            .barcode-item { border-color: transparent; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="btn" onclick="window.print()">{{ ___('Print Now') }}</button>
        <button class="btn" style="background-color: #6c757d;" onclick="window.close()">{{ ___('Close') }}</button>
    </div>

    <div class="print-container">
        <div class="barcode-grid">
            @for($i = 0; $i < $quantity; $i++)
            <div class="barcode-item">
                <div class="product-name" title="{{ $product->name }}">{{ Str::limit($product->name, 20) }}</div>
                <div class="product-price">{{ number_format($product->price, 2) }} {{ tenant('currency_symbol', '$') }}</div>
                <div class="barcode-img">
                    {!! $barcode !!}
                </div>
                <div class="barcode-code">{{ $code }}</div>
            </div>
            @endfor
        </div>
    </div>
    <script>
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 500);
        }
    </script>
</body>
</html>
