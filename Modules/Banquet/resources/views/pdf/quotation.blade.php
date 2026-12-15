<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Quotation #{{ $order->order_id }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #333; font-size: 12px; line-height: 1.45; }
        .header { border-bottom: 2px solid #C8A165; padding-bottom: 14px; margin-bottom: 22px; }
        .logo { font-size: 22px; font-weight: bold; color: #C8A165; text-transform: uppercase; }
        .title { float: right; font-size: 20px; font-weight: bold; }
        .box { margin-bottom: 22px; }
        .left { float: left; width: 50%; }
        .right { float: right; width: 45%; text-align: right; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        th { background: #f5f3ef; text-align: left; padding: 7px; border-bottom: 2px solid #ddd; }
        td { padding: 7px; border-bottom: 1px solid #eee; }
        .end { text-align: right; }
        .totals { width: 42%; float: right; margin-top: 10px; }
        .row { padding: 4px 0; border-bottom: 1px solid #ddd; }
        .grand { font-weight: bold; font-size: 14px; border-bottom: 2px solid #C8A165; }
        .totals-table { width: 55%; float: right; margin-top: 10px; border-collapse: collapse; }
        .totals-table td { padding: 5px 0; border: 0; border-bottom: 1px solid #ddd; }
        .totals-table td.label { text-align: left; }
        .totals-table td.value { text-align: right; white-space: nowrap; }
        .totals-table tr.grand td { font-weight: bold; font-size: 14px; border-bottom: 2px solid #C8A165; }
        .footer { position: fixed; bottom: 0; width: 100%; text-align: center; font-size: 10px; color: #777; border-top: 1px solid #eee; padding-top: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <span class="logo">{{ strtoupper(setting('hotel_name', 'Hotel')) }}</span>
        <span class="title">QUOTATION</span>
    </div>

    <div class="box">
        <div class="left">
            <strong>Prepared for:</strong><br>
            {{ $order->contact_person_name }}<br>
            {{ $order->customer->organization ?? '' }}<br>
            {{ $order->contact_person_email }}<br>
            {{ $order->contact_person_phone }}
        </div>
        <div class="right">
            <strong>Quotation #:</strong> {{ $order->order_id }}<br>
            <strong>Date:</strong> {{ now()->format('d M Y') }}<br>
            <strong>Valid until:</strong> {{ now()->addDays(14)->format('d M Y') }}<br>
            <strong>Status:</strong> {{ $order->status }}
        </div>
        <div style="clear:both;"></div>
    </div>

    <table>
        <thead>
            <tr><th>Description</th><th class="end">Amount</th></tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Hall rental</strong><br><small>{{ $order->eventDays->pluck('room')->filter()->unique()->implode(', ') ?: 'Venue booking' }}</small></td>
                <td class="end">NGN{{ number_format($order->hall_rental_fees, 2) }}</td>
            </tr>
            @foreach ($order->eventDays as $day)
                @foreach ($day->menuItems as $item)
                    <tr>
                        <td>
                            <strong>{{ ucfirst($item->meal_type) }}</strong> ({{ $day->event_date->format('d M Y') }})<br>
                            <small>{{ implode(', ', $item->menu_items ?? []) }} × {{ $item->quantity }} guests @ NGN{{ number_format($item->unit_price, 2) }}@if(! $item->vat_applicable) · VAT exempt @endif</small>
                        </td>
                        <td class="end">NGN{{ number_format($item->total_price, 2) }}</td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>

    <table class="totals-table">
        <tr>
            <td class="label">Subtotal</td>
            <td class="value">NGN{{ number_format($order->subtotal ?? $order->total_revenue, 2) }}</td>
        </tr>
        @if (($order->discount_amount ?? 0) > 0)
            <tr>
                <td class="label">Discount</td>
                <td class="value">(NGN{{ number_format($order->discount_amount, 2) }})</td>
            </tr>
        @endif
        @if (($order->service_charge_amount ?? 0) > 0)
            <tr>
                <td class="label">Service charge ({{ number_format($order->service_charge_rate ?? 0, 2) }}%)</td>
                <td class="value">NGN{{ number_format($order->service_charge_amount, 2) }}</td>
            </tr>
        @endif
        @if (($order->vat_amount ?? 0) > 0)
            <tr>
                <td class="label">VAT ({{ number_format($order->vat_rate ?? 0, 2) }}%)</td>
                <td class="value">NGN{{ number_format($order->vat_amount, 2) }}</td>
            </tr>
        @endif
        <tr class="grand">
            <td class="label">Grand total</td>
            <td class="value">NGN{{ number_format($order->grand_total ?? $order->total_revenue, 2) }}</td>
        </tr>
    </table>

    <div style="clear:both;"></div>
    <p style="font-size:10px;color:#666;margin-top:40px;">
        Prices are {{ $order->prices_include_tax ? 'VAT-inclusive' : 'VAT-exclusive' }}. This quotation is subject to availability and final confirmation.
    </p>

    <div class="footer">{{ setting('hotel_name', 'Hotel') }} · {{ setting('address', '') }} · {{ setting('phone', '') }} · {{ setting('email', '') }}</div>
</body>
</html>
