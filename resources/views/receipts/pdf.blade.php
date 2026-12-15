@php
    // Yazdırılan fişin (receipts/service) PDF karşılığı: PDF motoru flex/grid
    // bilmez, düzen tablolarla kurulur. DejaVu Sans Türkçe karakterleri basar.
    $title = $doc['kind'] === 'delivery' ? 'Teslim Fişi' : 'Servis Kayıt Fişi';
    $date = fn (?string $value, string $format = 'd.m.Y H:i') => $value ? \Carbon\CarbonImmutable::parse($value)->setTimezone(config('app.timezone'))->format($format) : '-';
@endphp
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>{{ $title }} · {{ $doc['number'] }}</title>
    <style>
        @page { margin: 10mm; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: "DejaVu Sans", sans-serif; font-size: 9.5px; line-height: 1.4; color: #111; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; text-align: left; }
        .header td { padding-bottom: 6px; border-bottom: 1.5px solid #111; }
        .logo { max-height: 34px; max-width: 55mm; }
        .business { font-size: 8.5px; color: #374151; margin-top: 3px; }
        .doc-title { text-align: right; }
        .doc-title h1 { margin: 0; font-size: 13px; }
        .number { font-size: 13px; font-weight: bold; }
        .label { font-size: 7.5px; color: #6b7280; }
        .value { font-weight: bold; }
        .info td { padding: 6px 8px 0 0; width: 50%; }
        .block { margin-top: 8px; border: 1px solid #e5e7eb; padding: 6px; }
        .section-image { display: block; max-width: 160px; max-height: 60px; margin-top: 3px; }
        .block h2 { margin: 0 0 3px; font-size: 8.5px; color: #374151; }
        .pre { white-space: pre-line; }
        .items th { font-size: 7.5px; color: #6b7280; font-weight: normal; border-bottom: 1px solid #e5e7eb; padding: 2px 3px; }
        .items td { border-bottom: 1px solid #e5e7eb; padding: 2px 3px; }
        .num { text-align: right; white-space: nowrap; }
        .totals td { padding: 1px 3px; }
        .totals .strong td { font-weight: bold; border-top: 1px solid #111; }
        .footer { margin-top: 10px; }
        .qr { width: 30mm; text-align: center; font-size: 7.5px; color: #4b5563; }
        .qr img { width: 26mm; height: 26mm; }
        .code { color: #111; font-size: 9px; margin-top: 2px; }
        .terms { font-size: 7.5px; color: #4b5563; white-space: pre-line; padding-left: 8px; }
        .signatures { margin-top: 16px; }
        .signatures td { width: 50%; padding: 0 8px; }
        .signature { border-top: 1px solid #111; padding-top: 2px; font-size: 8px; text-align: center; height: 12mm; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                @if ($logo)
                    <img class="logo" src="{{ $logo }}" alt="">
                @endif
                <div class="business">
                    <strong>{{ $doc['business']['title'] ?? $doc['business']['name'] }}</strong>
                    @if ($doc['business']['address'])<br>{!! nl2br(e($doc['business']['address'])) !!}@endif
                    @if ($doc['business']['phone'] || $doc['business']['email'] || $doc['business']['website'])<br>{{ collect([$doc['business']['phone'], $doc['business']['email'], $doc['business']['website']])->filter()->join(' · ') }}@endif
                    @if ($doc['business']['tax_line'])<br>{{ $doc['business']['tax_line'] }}@endif
                </div>
            </td>
            <td class="doc-title">
                <h1>{{ $title }}</h1>
                <div class="number">{{ $doc['number'] }}</div>
                <div>{{ $date($doc['kind'] === 'delivery' ? $doc['delivered_at'] : $doc['received_at']) }}</div>
            </td>
        </tr>
    </table>

    <table class="info">
        <tr>
            <td>
                <div class="label">MÜŞTERİ</div>
                <div class="value">{{ $doc['customer']['name'] }}</div>
                @if (! empty($doc['customer']['legal_name']))<div>{{ $doc['customer']['legal_name'] }}</div>@endif
                @if ($doc['customer']['phone'])<div>{{ $doc['customer']['phone'] }}</div>@endif
            </td>
            <td>
                <div class="label">CİHAZ</div>
                <div class="value">{{ $doc['equipment']['label'] ?? '-' }}</div>
                <div>{{ $doc['equipment']['serial_no'] ?? 'Seri no yok' }}</div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="label">KABUL TARİHİ</div>
                <div>{{ $date($doc['received_at']) }}</div>
            </td>
            <td>
                <div class="label">DURUM</div>
                <div>{{ $doc['status']['name'] }}</div>
            </td>
        </tr>
    </table>

    <div class="block">
        <h2>ARIZA / ŞİKÂYET</h2>
        @if ($doc['faults'] ?? null)
            <div><strong>{{ $doc['faults'] }}</strong></div>
        @endif
        @if ($doc['complaint'] !== '')
            <div class="pre">{{ $doc['complaint'] }}</div>
        @endif
    </div>

    @if ($doc['damages'] ?? null)
        <div class="block">
            <h2>KABULDEKİ HASAR</h2>
            <div>{{ $doc['damages'] }}</div>
        </div>
    @endif

    @if ($doc['arrival'] ?? null)
        <div class="block">
            <h2>GELİŞ</h2>
            <div>Cihaz kargoyla geldi{{ $doc['arrival']['carrier'] ? ': '.$doc['arrival']['carrier'] : '' }}@if ($doc['arrival']['tracking_number']) · takip no {{ $doc['arrival']['tracking_number'] }}@endif</div>
        </div>
    @endif

    @if ($doc['dropoff'] ?? null)
        <div class="block">
            <h2>CİHAZI GETİREN</h2>
            <div>{{ $doc['dropoff']['name'] }}@if ($doc['dropoff']['relation']) ({{ $doc['dropoff']['relation'] }})@endif @if ($doc['dropoff']['phone']) · {{ $doc['dropoff']['phone'] }}@endif</div>
        </div>
    @endif

    @if ($doc['accessories'] ?? null)
        <div class="block">
            <h2>AKSESUARLAR</h2>
            <div>{{ $doc['accessories'] }}</div>
        </div>
    @endif

    @if ($doc['intake_note'])
        <div class="block">
            <h2>KABUL NOTU</h2>
            <div class="pre">{{ $doc['intake_note'] }}</div>
        </div>
    @endif

    @if ($doc['diagnosis'] ?? null)
        <div class="block">
            <h2>ARIZA TESPİTİ</h2>
            <div class="pre">{{ $doc['diagnosis']['finding'] }}</div>
            @if ($doc['diagnosis']['work'])
                <div style="margin-top: 4px"><strong>Yapılacak iş:</strong></div>
                <div class="pre">{{ $doc['diagnosis']['work'] }}</div>
            @endif
        </div>
    @endif

    @if ($doc['items'] !== [] && $doc['totals'])
        <div class="block">
            <h2>YAPILAN İŞLEMLER</h2>
            <table class="items">
                <thead>
                    <tr><th>Tür</th><th>Açıklama</th><th class="num">Miktar</th><th class="num">KDV</th><th class="num">Tutar</th></tr>
                </thead>
                <tbody>
                    @foreach ($doc['items'] as $item)
                        <tr>
                            <td>{{ $item['type'] }}</td>
                            <td>{{ $item['description'] }}@if ($item['note'] ?? null)<br><small>{{ $item['note'] }}</small>@endif</td>
                            <td class="num">{{ $item['quantity'] }}</td>
                            <td class="num">%{{ $item['tax_rate'] }}</td>
                            <td class="num">{{ $item['line_total'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <table class="totals">
                <tr><td>Ara toplam (KDV hariç)</td><td class="num">{{ $doc['totals']['subtotal'] }}</td></tr>
                <tr><td>KDV</td><td class="num">{{ $doc['totals']['tax_total'] }}</td></tr>
                @if ($doc['totals']['deduction'] ?? null)
                    <tr><td>{{ $doc['totals']['deduction']['label'] }}</td><td class="num">{{ $doc['totals']['deduction']['amount'] }}</td></tr>
                @endif
                <tr class="strong"><td>Toplam</td><td class="num">{{ $doc['totals']['total'] }}</td></tr>
                <tr><td>Ödenen</td><td class="num">{{ $doc['totals']['paid'] }}</td></tr>
                @if ($doc['totals']['has_balance'])
                    <tr class="strong"><td>Kalan</td><td class="num">{{ $doc['totals']['balance'] }}</td></tr>
                @endif
            </table>
        </div>
    @endif

    @if ($doc['kind'] === 'delivery' && $doc['delivery'])
        <div class="block">
            <h2>TESLİM</h2>
            @if ($doc['delivery']['cargo'] ?? null)
            <div>Kargo ile gönderim: <strong>{{ $doc['delivery']['cargo']['carrier'] }}</strong> · takip no {{ $doc['delivery']['cargo']['tracking_number'] }}</div>
            <div>Alıcı: {{ $doc['delivery']['recipient_name'] }}</div>
            @else
            <div>Teslim alan: <strong>{{ $doc['delivery']['recipient_name'] }}</strong>@if ($doc['delivery']['recipient_relation']) ({{ $doc['delivery']['recipient_relation'] }})@endif</div>
            @endif
            <div>Tarih: {{ $date($doc['delivery']['delivered_at']) }}</div>
        </div>
    @endif

    @foreach ($doc['sections'] as $section)
        <div class="block">
            <h2>{{ mb_strtoupper(strtr($section['title'] ?? '', ['i' => 'İ', 'ı' => 'I']), 'UTF-8') }}</h2>
            @foreach ($section['rows'] ?? [] as $row)
                <div>{{ $row[0] ?? '' }}: <strong>{{ $row[1] ?? '' }}</strong></div>
            @endforeach
            @if (! empty($section['text']))
                <div class="pre">{{ $section['text'] }}</div>
            @endif
            @if (! empty($section['image']))
                <img class="section-image" src="{{ $section['image']['src'] }}" alt="{{ $section['image']['alt'] }}">
            @endif
        </div>
    @endforeach

    <table class="footer">
        <tr>
            <td class="qr">
                <img src="{{ $qr }}" alt="">
                <div>Servis durumunu takip edin</div>
                @if ($trackingCode)
                    <div class="code">Takip şifresi: <strong>{{ $trackingCode }}</strong></div>
                @endif
            </td>
            <td class="terms">{{ $doc['business']['terms'] }}</td>
        </tr>
    </table>

    <table class="signatures">
        <tr>
            @if ($doc['kind'] === 'delivery')
                <td><div class="signature">Teslim eden (servis)</div></td>
                <td><div class="signature">Teslim alan · imza</div></td>
            @else
                <td><div class="signature">Cihazı teslim eden (müşteri) · imza</div></td>
                <td><div class="signature">Teslim alan (servis)</div></td>
            @endif
        </tr>
    </table>
</body>
</html>
