<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>{{ $sale->receipt_no }}</title></head>
<body>
    @include('receipts.body', ['sale' => $sale, 'logo' => $logo])
</body>
</html>
