<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:12px} table{width:100%;border-collapse:collapse} td,th{border-bottom:1px solid #ddd;padding:4px;text-align:left}</style></head>
<body>
    <h1>{{ $title }}</h1>
    <p>{{ setting('business_name', '1 Baron Phones') }} · {{ $from->toDateString() }} to {{ $to->toDateString() }}</p>
    <table>
        <thead><tr>@foreach ($headers as $header)<th>{{ $header }}</th>@endforeach</tr></thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
