<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $document['title'] }} {{ $document['meta']['reference'] }}</title>
    <style>
        @page { margin: 30px 34px 44px 34px; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10.5px; color: #1F1F1F; line-height: 1.35; }
        .header { margin-bottom: 8px; }
        .brand-name { color: {{ $document['brand']['accent'] }}; font-size: 12px; font-weight: bold; letter-spacing: 0.3px; }
        .logo { max-height: 42px; max-width: 130px; margin-bottom: 4px; }
        h1 { font-size: 26px; line-height: 1.1; margin: 6px 0 4px; color: #1F1F1F; }
        .meta { color: #555555; font-size: 9.5px; margin: 0 0 14px; }
        h2 { color: {{ $document['brand']['accent'] }}; font-size: 12px; margin: 16px 0 6px; padding-bottom: 3px; border-bottom: 1px solid {{ $document['brand']['accent'] }}; }
        table.details { width: 100%; border-collapse: collapse; }
        table.details td { border: 0.5px solid #D9D4C7; padding: 5px 6px; vertical-align: top; font-size: 10.5px; }
        table.details td.label { width: 30%; background: #F2F0EB; font-weight: bold; color: #1F1F1F; }
        .footer { position: fixed; bottom: 16px; left: 34px; right: 34px; border-top: 0.5px solid #D9D4C7; padding-top: 6px; color: #777777; font-size: 8px; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        @if ($document['brand']['logo_data_uri'])
            <img src="{{ $document['brand']['logo_data_uri'] }}" class="logo" alt="{{ $document['brand']['name'] }}">
        @endif
        <div class="brand-name">{{ $document['brand']['name'] }}</div>
        <h1>{{ $document['title'] }}</h1>
        <p class="meta">{{ $document['meta_line'] }}</p>
    </div>

    @foreach ($document['sections'] as $section)
        <h2>{{ $section['title'] }}</h2>
        <table class="details">
            @foreach ($section['rows'] as $row)
                <tr>
                    <td class="label">{{ $row['label'] }}</td>
                    <td>{{ $row['value'] !== '' ? $row['value'] : ' ' }}</td>
                </tr>
            @endforeach
        </table>
    @endforeach

    <div class="footer">{{ $document['footer'] }}</div>
</body>
</html>
