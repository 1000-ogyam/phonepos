<!DOCTYPE html>
<html><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,sans-serif;font-size:11px;color:#0f172a}
table{width:100%;border-collapse:collapse;margin-top:8px}
th,td{border-bottom:1px solid #e2e8f0;padding:4px 6px;text-align:left}
.num{text-align:right}
h1{font-size:16px;margin:0}
</style></head>
<body>
    <h1>{{ setting('business_name', '1 Baron Phones') }} weekly report</h1>
    <p>{{ $start->format('d M Y') }} – {{ $end->format('d M Y') }}{{ $categoryId ? ' · '.$categories->firstWhere('id', $categoryId)?->name : '' }}</p>
    <p>Sales {{ money($summary['total']) }} · Cash {{ money($summary['cash']) }} · Momo {{ money($summary['momo']) }} · Expenses {{ money($summary['expenses']) }} · Profit {{ money($summary['profit']) }}</p>
    <table>
        <thead><tr><th>Day</th><th class="num">Sales</th><th class="num">Total</th><th class="num">Cash</th><th class="num">Momo</th><th class="num">Card</th><th class="num">Expenses</th><th class="num">Profit</th></tr></thead>
        <tbody>
            @foreach ($days as $day)
                <tr>
                    <td>{{ $day['label'] }}</td>
                    <td class="num">{{ $day['count'] }}</td>
                    <td class="num">{{ money($day['total']) }}</td>
                    <td class="num">{{ money($day['cash']) }}</td>
                    <td class="num">{{ money($day['momo']) }}</td>
                    <td class="num">{{ money($day['card']) }}</td>
                    <td class="num">{{ money($day['expenses']) }}</td>
                    <td class="num">{{ money($day['profit']) }}</td>
                </tr>
                @foreach ($day['sales'] as $sale)
                    <tr>
                        <td colspan="8">{{ $sale['when'] }} {{ $sale['receipt'] }} · {{ $sale['customer'] }} · {{ $sale['items'] }} · {{ strtoupper($sale['method']) }} · {{ money($sale['total']) }}</td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>
</body></html>
