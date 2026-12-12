<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $document['title'] }} {{ $document['order_id'] }}</title>
    <style>
        @page { margin: 28px 30px 42px 30px; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 8.5px; color: #1f1f1f; line-height: 1.35; }
        .header { border-bottom: 1.5px solid {{ $document['brand']['accent'] }}; padding-bottom: 6px; margin-bottom: 8px; }
        .logo { max-height: 44px; max-width: 135px; }
        .brand { font-size: 12px; font-weight: bold; color: {{ $document['brand']['accent'] }}; text-transform: uppercase; letter-spacing: .4px; }
        .contact { color: #555; font-size: 8px; }
        h1 { font-size: 21px; text-align: center; letter-spacing: 1.2px; margin: 8px 0 4px; }
        .form-code { text-align: right; font-size: 8px; color: #666; }
        table { width: 100%; border-collapse: collapse; }
        td, th { border: .6px solid #bbb; padding: 3px 4px; vertical-align: top; }
        th { background: #f1f1f1; text-align: left; font-size: 7.5px; text-transform: uppercase; }
        .section { margin-top: 9px; }
        .section-title { background: {{ $document['brand']['accent'] }}; color: #fff; font-weight: bold; padding: 3px 5px; font-size: 9px; text-transform: uppercase; }
        .dept-title { background: #ececec; font-weight: bold; font-size: 8.5px; }
        .nowrap { white-space: nowrap; }
        .center { text-align: center; }
        .right { text-align: right; }
        .muted { color: #666; }
        ul { margin: 2px 0 2px 12px; padding: 0; }
        li { margin: 0 0 1px 0; }
        .signature { margin-top: 8px; font-size: 7.5px; }
        .signature-line { border-bottom: .7px solid #555; display: inline-block; width: 150px; height: 11px; }
        .distribution { margin-top: 8px; font-size: 8px; }
        .distribution span { display: inline-block; width: 31%; margin: 2px 0; }
        .checkbox { font-family: DejaVu Sans, sans-serif; }
        .footer { position: fixed; bottom: 12px; left: 30px; right: 30px; border-top: .6px solid #bbb; padding-top: 4px; font-size: 7.5px; text-align: center; color: #555; }
        .page-break { page-break-inside: avoid; }
    </style>
</head>
<body>
    <div class="header">
        @if ($document['brand']['logo_data_uri'])
            <img src="{{ $document['brand']['logo_data_uri'] }}" class="logo" alt="{{ $document['brand']['name'] }}">
        @endif
        <div class="brand">{{ $document['brand']['name'] }}{{ $document['brand']['branch'] ? ' · '.$document['brand']['branch'] : '' }}</div>
        <div class="contact">
            Primary Contact: {{ $document['brand']['primary_contact'] ?: '—' }}
            @if ($document['brand']['email']) · {{ $document['brand']['email'] }} @endif
        </div>
    </div>

    <div class="form-code">{{ $document['form_code'] }}</div>
    <h1>{{ $document['title'] }}</h1>

    <table>
        <tr>
            <th style="width:18%">Booker / Contact Name</th>
            <td style="width:32%">{{ $document['top']['booker_contact'] }}</td>
            <th style="width:12%">PAX</th>
            <td style="width:38%">{{ $document['top']['pax'] }}</td>
        </tr>
        <tr>
            <th>Company Name</th>
            <td>{{ $document['top']['company'] }}</td>
            <th>BEO Distribution Revise No.</th>
            <td>{{ $document['top']['revision_no'] }}</td>
        </tr>
        <tr>
            <th>Event Day / Date</th>
            <td>{{ $document['top']['event_day_date'] }}</td>
            <th>Venue Room(s)</th>
            <td>{{ $document['top']['venue_rooms'] ?: '—' }}</td>
        </tr>
        <tr>
            <th>Event Time</th>
            <td>{{ $document['top']['event_time'] ?: '—' }}</td>
            <th>Function Type / Table Arrangement</th>
            <td>{{ $document['top']['function_type'] }}{{ $document['top']['table_arrangement'] ? ' / '.$document['top']['table_arrangement'] : '' }}</td>
        </tr>
        <tr>
            <th>Order ID</th>
            <td>{{ $document['top']['order_id'] }}</td>
            <th>Event Status</th>
            <td>{{ $document['top']['status'] }}</td>
        </tr>
    </table>

    <div class="section page-break">
        <div class="section-title">Event Details</div>
        <table>
            <tr><td>
                @forelse ($document['agenda'] as $line)
                    <div>{{ $line }}</div>
                @empty
                    <div class="muted">No agenda lines.</div>
                @endforelse
            </td></tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">Request &amp; Note to Departments</div>
        @foreach ($document['departments'] as $department)
            <table class="page-break" style="margin-top:6px;">
                <tr><td colspan="2" class="dept-title">{{ $department['name'] }}</td></tr>
                <tr>
                    <td colspan="2">
                        <strong>PLEASE,</strong>
                        @if (count($department['instructions']))
                            <ul>
                                @foreach ($department['instructions'] as $instruction)
                                    <li>{{ $instruction }}</li>
                                @endforeach
                            </ul>
                        @else
                            <span class="muted">No instructions.</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td style="width:55%" class="signature">{{ $department['name_label'] }} <span class="signature-line"></span></td>
                    <td style="width:45%" class="signature">{{ $department['signature_label'] }} <span class="signature-line"></span></td>
                </tr>
            </table>
        @endforeach
    </div>

    <div class="section page-break">
        <div class="section-title">Finance</div>
        <table>
            <tr><th style="width:32%">Billing instructions</th><td>{{ $document['finance']['billing_instructions'] }}</td></tr>
            <tr><th>Guest account</th><td>{{ $document['finance']['guest_account'] }}</td></tr>
            <tr><th>Deposit status</th><td>{{ $document['finance']['deposit_status'] }} · Balance due ₦{{ number_format($document['finance']['balance_due'], 2) }}</td></tr>
            <tr><th>Guarantee letter attached</th><td>{{ $document['finance']['guarantee_letter_attached'] ? 'Yes' : 'No' }}</td></tr>
            <tr><th>TIN Number</th><td>{{ $document['finance']['tin_number'] ?: 'N/A' }}</td></tr>
            <tr><th>Price summary</th><td>
                Subtotal ₦{{ number_format($document['finance']['subtotal'], 2) }}
                @if ($document['finance']['discount'] > 0) · Discount ₦{{ number_format($document['finance']['discount'], 2) }} @endif
                @if ($document['finance']['service_charge'] > 0) · Service charge ₦{{ number_format($document['finance']['service_charge'], 2) }} @endif
                @if ($document['finance']['vat'] > 0) · VAT ₦{{ number_format($document['finance']['vat'], 2) }} @endif
                · <strong>Grand total ₦{{ number_format($document['finance']['grand_total'], 2) }}</strong>
            </td></tr>
        </table>
    </div>

    <div class="section page-break">
        <div class="section-title">Distribution To</div>
        <div class="distribution">
            @foreach ($document['distribution_departments'] as $department)
                <span><span class="checkbox">{{ in_array($department['code'], $document['distribution'], true) ? '☒' : '☐' }}</span> {{ $department['name'] }}</span>
            @endforeach
        </div>
    </div>

    <div class="footer">
        Operation Head: {{ $document['footer']['operation_head'] ?: '—' }}
        @if ($document['footer']['operation_head_phone']) (Tel: {{ $document['footer']['operation_head_phone'] }}) @endif
        @if ($document['footer']['note']) · {{ $document['footer']['note'] }} @endif
    </div>
</body>
</html>
