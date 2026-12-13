<!DOCTYPE html>
<html><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:12px}</style></head>
<body>
    <h1>{{ setting('business_name', '1 Baron Phones') }} weekly report</h1>
    <p>{{ !empty($day) ? $rangeStart->format('l, d M Y') : $start->format('d M Y').' – '.$end->format('d M Y') }}</p>
    <p>Sales {{ money($summary['revenue']) }} · Gross {{ money($summary['gross_profit']) }} · Expenses {{ money($summary['expenses']) }} · Net {{ money($summary['net_profit']) }}</p>
    <h2>Top products</h2>
    <ul>@foreach ($products as $product)<li>{{ $product['name'] }} — {{ $product['qty'] }} — {{ money($product['revenue']) }}</li>@endforeach</ul>
    <h2>Top staff</h2>
    <ul>@foreach ($staff as $person)<li>{{ $person['name'] }} — {{ $person['sales'] }} — {{ money($person['revenue']) }}</li>@endforeach</ul>
</body></html>
