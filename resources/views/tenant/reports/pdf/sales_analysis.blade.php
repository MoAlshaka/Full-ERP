<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 20px;
            font-size: 12px;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 20px;
        }
        .header h1 {
            margin: 0;
            color: #333;
        }
        .header p {
            margin: 5px 0;
            color: #666;
        }
        .report-info {
            margin-bottom: 20px;
            padding: 10px;
            background: #f5f5f5;
            border-radius: 5px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: {{ app()->getLocale() == 'ar' ? 'right' : 'left' }};
        }
        th {
            background-color: #4CAF50;
            color: white;
            font-weight: bold;
        }
        tr:nth-child(even) {
            background-color: #f2f2f2;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            color: #666;
            font-size: 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $title }}</h1>
        <p>{{ ___('Generated on') }}: {{ date('Y-m-d H:i:s') }}</p>
    </div>

    <div class="report-info">
        <p><strong>{{ ___('From Date') }}:</strong> {{ $fromDate }}</p>
        <p><strong>{{ ___('To Date') }}:</strong> {{ $toDate }}</p>
        <p><strong>{{ ___('Group By') }}:</strong> {{ $groupBy }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>{{ ___('Date') }}</th>
                <th>{{ ___('Invoice Number') }}</th>
                <th>{{ ___('Customer') }}</th>
                <th>{{ ___('Product') }}</th>
                <th>{{ ___('Quantity') }}</th>
                <th>{{ ___('Unit Price') }}</th>
                <th>{{ ___('Total') }}</th>
                <th>{{ ___('Group By') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($data as $row)
                <tr>
                    <td>{{ $row['date'] ?? '-' }}</td>
                    <td>{{ $row['invoice_no'] ?? '-' }}</td>
                    <td>{{ $row['customer_name'] ?? '-' }}</td>
                    <td>{{ $row['product_name'] ?? '-' }}</td>
                    <td>{{ $row['quantity'] ?? '-' }}</td>
                    <td>{{ number_format($row['unit_price'] ?? 0, 2) }}</td>
                    <td>{{ number_format($row['subtotal'] ?? 0, 2) }}</td>
                    <td>{{ $row['group_name'] ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        <p>{{ ___('All Rights Reserved') }} © {{ date('Y') }} Full-ERP</p>
    </div>
</body>
</html>
