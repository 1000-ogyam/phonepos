@php
    $received = $sale->payment_method === 'cash' && $sale->tendered !== null
        ? $sale->tendered
        : $sale->amount_paid;
@endphp
<div style="font-family: DejaVu Sans, sans-serif; color: #111827; width: 100%; max-width: 280px; margin: 0 auto; font-size: 11px; line-height: 1.35;">
    @if (! empty($logo))
        <p style="text-align: center; margin: 0 0 6px;"><img src="{{ $logo }}" alt="" style="height: 36px;"></p>
    @endif
    <p style="text-align: center; font-size: 15px; font-weight: 700; margin: 0;">{{ setting('business_name', '1 Baron Phones') }}</p>
    @if (setting('business_address'))
        <p style="text-align: center; margin: 2px 0 0;">{{ setting('business_address') }}</p>
    @endif
    @if (setting('business_phone'))
        <p style="text-align: center; margin: 0 0 8px;">Tel: {{ setting('business_phone') }}</p>
    @endif
    <table style="width: 100%; border-collapse: collapse; margin-top: 6px;">
        <tr>
            <td style="padding: 1px 0; font-weight: 700;">RECEIPT #</td>
            <td style="padding: 1px 0; text-align: right;">{{ $sale->receipt_no }}</td>
        </tr>
        <tr>
            <td style="padding: 1px 0; font-weight: 700;">DATE:</td>
            <td style="padding: 1px 0; text-align: right;">{{ local_dt($sale->sold_at, 'd/m/Y, g:i:s A') }}</td>
        </tr>
        <tr>
            <td style="padding: 1px 0; font-weight: 700;">CASHIER:</td>
            <td style="padding: 1px 0; text-align: right;">{{ $sale->user?->name ?? '—' }}</td>
        </tr>
        <tr>
            <td style="padding: 1px 0; font-weight: 700;">BILL TO:</td>
            <td style="padding: 1px 0; text-align: right;">{{ $sale->customer?->name ?? 'Walk-in Customer' }}</td>
        </tr>
    </table>
    <table style="width: 100%; border-collapse: collapse; margin-top: 8px; border-top: 1px solid #111827;">
        <tr>
            <th style="padding: 4px 0 2px; text-align: left; font-size: 10px;">ITEM</th>
            <th style="padding: 4px 0 2px; text-align: center; font-size: 10px;">QTY</th>
            <th style="padding: 4px 0 2px; text-align: right; font-size: 10px;">PRICE</th>
            <th style="padding: 4px 0 2px; text-align: right; font-size: 10px;">TOTAL</th>
        </tr>
        @foreach ($sale->items as $item)
            <tr>
                <td style="padding: 2px 4px 2px 0; vertical-align: top;">
                    {{ $item->description }}
                    @if ($item->imei)
                        <br><span style="font-size: 9px;">IMEI {{ $item->imei }}</span>
                    @endif
                </td>
                <td style="padding: 2px 0; text-align: center; vertical-align: top;">{{ $item->quantity }}</td>
                <td style="padding: 2px 0; text-align: right; vertical-align: top; white-space: nowrap;">{{ money($item->unit_price) }}</td>
                <td style="padding: 2px 0; text-align: right; vertical-align: top; white-space: nowrap;">{{ money($item->total) }}</td>
            </tr>
        @endforeach
    </table>
    <table style="width: 100%; border-collapse: collapse; margin-top: 6px; border-top: 1px solid #e5e7eb;">
        <tr>
            <td style="padding: 2px 0;">Subtotal:</td>
            <td style="padding: 2px 0; text-align: right;">{{ money($sale->subtotal) }}</td>
        </tr>
        @if ((float) $sale->discount > 0)
            <tr>
                <td style="padding: 2px 0;">Discount:</td>
                <td style="padding: 2px 0; text-align: right;">{{ money($sale->discount) }}</td>
            </tr>
        @endif
        @if ((float) $sale->tax > 0)
            <tr>
                <td style="padding: 2px 0;">Tax ({{ rtrim(rtrim(number_format(tax_rate(), 2), '0'), '.') }}%):</td>
                <td style="padding: 2px 0; text-align: right;">{{ money($sale->tax) }}</td>
            </tr>
        @endif
        <tr>
            <td style="padding: 3px 0; font-size: 13px; font-weight: 700;">Total:</td>
            <td style="padding: 3px 0; text-align: right; font-size: 13px; font-weight: 700;">{{ money($sale->total) }}</td>
        </tr>
    </table>
    <p style="margin: 8px 0 0;">Payment Method: {{ strtoupper($sale->payment_method) }}</p>
    <p style="margin: 1px 0 0;">Status: {{ strtoupper($sale->status) }}</p>
    <p style="margin: 1px 0 0;">Amount Received: {{ money($received) }}</p>
    <p style="margin: 1px 0 0;">Change: {{ money($sale->change_due) }}</p>
    <p style="text-align: center; margin: 12px 0 0;">{{ setting('receipt_footer', 'Thanks for shopping with us!') }}</p>
    <p style="text-align: center; margin: 6px 0 0; font-size: 9px; color: #6b7280;">Powered by prodesk24 · prodesk24.com</p>
</div>
