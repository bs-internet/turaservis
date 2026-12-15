@php
    $title = $doc['kind'] === 'delivery' ? 'Teslim Fişi' : 'Servis Kayıt Fişi';
    $date = fn (?string $value, string $format = 'd.m.Y H:i') => $value ? \Carbon\CarbonImmutable::parse($value)->setTimezone(config('app.timezone'))->format($format) : '-';
@endphp
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ $doc['number'] }}</title>
    <style>
        @page { size: A5; margin: 10mm; }
        * { box-sizing: border-box; }
        body { margin: 0; font: 12px/1.45 system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; color: #111; background: #f3f4f6; }
        .sheet { max-width: 148mm; margin: 16px auto; background: #fff; padding: 10mm; box-shadow: 0 1px 4px rgba(0,0,0,.12); }
        .toolbar { max-width: 148mm; margin: 16px auto 0; display: flex; gap: 8px; justify-content: flex-end; }
        .toolbar button, .toolbar a { font: inherit; padding: 6px 12px; border: 1px solid #d1d5db; border-radius: 6px; background: #fff; color: #111; text-decoration: none; cursor: pointer; }
        .toolbar button { background: #111; color: #fff; border-color: #111; }
        header { display: flex; justify-content: space-between; gap: 12px; align-items: flex-start; border-bottom: 2px solid #111; padding-bottom: 8px; }
        header img { max-height: 40px; max-width: 60mm; }
        .business { font-size: 10.5px; color: #374151; margin-top: 4px; white-space: pre-line; }
        .doc-title { text-align: right; }
        .doc-title h1 { margin: 0; font-size: 15px; letter-spacing: .02em; }
        .doc-title .number { font: 600 16px/1.3 ui-monospace, Menlo, Consolas, monospace; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 16px; margin-top: 10px; }
        .label { font-size: 10px; text-transform: uppercase; letter-spacing: .04em; color: #6b7280; }
        .value { font-weight: 500; }
        .mono { font-family: ui-monospace, Menlo, Consolas, monospace; }
        .block { margin-top: 10px; border: 1px solid #e5e7eb; border-radius: 6px; padding: 8px; }
        .section-image { display: block; max-width: 220px; max-height: 90px; margin-top: 4px; }
        .block h2 { margin: 0 0 4px; font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: #374151; }
        .pre { white-space: pre-line; }
        table { width: 100%; border-collapse: collapse; margin-top: 4px; }
        th, td { padding: 3px 4px; border-bottom: 1px solid #e5e7eb; text-align: left; vertical-align: top; }
        th { font-size: 10px; color: #6b7280; font-weight: 500; }
        .num { text-align: right; white-space: nowrap; }
        .totals td { border: 0; padding: 1px 4px; }
        .totals .strong td { font-weight: 700; border-top: 1px solid #111; }
        .footer { display: flex; gap: 12px; align-items: flex-end; margin-top: 12px; }
        .qr { flex: none; text-align: center; font-size: 9.5px; color: #4b5563; }
        .qr svg { display: block; width: 28mm; height: 28mm; }
        .qr .code { margin-top: 2px; font-size: 10.5px; color: #111; }
        .terms { flex: 1; font-size: 9.5px; color: #4b5563; white-space: pre-line; }
        .signatures { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-top: 18px; }
        .signature { border-top: 1px solid #111; padding-top: 3px; font-size: 10px; text-align: center; min-height: 14mm; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .sheet { margin: 0; padding: 0; box-shadow: none; max-width: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('panel.service.show', request()->route('record')) }}">Kayda dön</a>
        <button type="button" id="print-receipt">Yazdır</button>
    </div>

    <main class="sheet">
        <header>
            <div>
                <img src="{{ $doc['business']['logo'] }}" alt="{{ $doc['business']['name'] }}">
                <div class="business"><strong>{{ $doc['business']['title'] ?? $doc['business']['name'] }}</strong>@if ($doc['business']['address'])
{{ $doc['business']['address'] }}@endif
@if ($doc['business']['phone'] || $doc['business']['email'] || $doc['business']['website']){{ collect([$doc['business']['phone'], $doc['business']['email'], $doc['business']['website']])->filter()->join(' · ') }}@endif
@if ($doc['business']['tax_line']){{ $doc['business']['tax_line'] }}@endif</div>
            </div>
            <div class="doc-title">
                <h1>{{ $title }}</h1>
                <div class="number">{{ $doc['number'] }}</div>
                <div>{{ $date($doc['kind'] === 'delivery' ? $doc['delivered_at'] : $doc['received_at']) }}</div>
            </div>
        </header>

        <div class="grid">
            <div>
                <div class="label">Müşteri</div>
                <div class="value">{{ $doc['customer']['name'] }}</div>
                @if (! empty($doc['customer']['legal_name']))
                    <div>{{ $doc['customer']['legal_name'] }}</div>
                @endif
                @if ($doc['customer']['phone'])
                    <div>{{ $doc['customer']['phone'] }}</div>
                @endif
            </div>
            <div>
                <div class="label">Cihaz</div>
                <div class="value">{{ $doc['equipment']['label'] ?? '-' }}</div>
                <div class="mono">{{ $doc['equipment']['serial_no'] ?? 'Seri no yok' }}</div>
            </div>
            <div>
                <div class="label">Kayıt tarihi</div>
                <div>{{ $date($doc['received_at']) }}</div>
            </div>
            <div>
                <div class="label">Durum</div>
                <div>{{ $doc['status']['name'] }}</div>
            </div>
        </div>

        <div class="block">
            <h2>Arıza / şikâyet</h2>
            @if ($doc['faults'] ?? null)
                <div><strong>{{ $doc['faults'] }}</strong></div>
            @endif
            @if ($doc['complaint'] !== '')
                <div class="pre">{{ $doc['complaint'] }}</div>
            @endif
        </div>

        @if ($doc['damages'] ?? null)
            <div class="block">
                <h2>Kabuldeki hasar</h2>
                <div class="pre">{{ $doc['damages'] }}</div>
            </div>
        @endif

        @if ($doc['arrival'] ?? null)
            <div class="block">
                <h2>Geliş</h2>
                <div>Cihaz kargoyla geldi{{ $doc['arrival']['carrier'] ? ': '.$doc['arrival']['carrier'] : '' }}@if ($doc['arrival']['tracking_number']) · takip no {{ $doc['arrival']['tracking_number'] }}@endif</div>
            </div>
        @endif

        @if ($doc['dropoff'] ?? null)
            <div class="block">
                <h2>Cihazı getiren</h2>
                <div>{{ $doc['dropoff']['name'] }}@if ($doc['dropoff']['relation']) ({{ $doc['dropoff']['relation'] }})@endif @if ($doc['dropoff']['phone']) · {{ $doc['dropoff']['phone'] }}@endif</div>
            </div>
        @endif

        @if ($doc['accessories'] ?? null)
            <div class="block">
                <h2>Aksesuarlar</h2>
                <div class="pre">{{ $doc['accessories'] }}</div>
            </div>
        @endif

        @if ($doc['intake_note'])
            <div class="block">
                <h2>Kayıt notu</h2>
                <div class="pre">{{ $doc['intake_note'] }}</div>
            </div>
        @endif

        @if ($doc['diagnosis'] ?? null)
            <div class="block">
                <h2>Arıza tespiti</h2>
                <div class="pre">{{ $doc['diagnosis']['finding'] }}</div>
                @if ($doc['diagnosis']['work'])
                    <div class="label" style="margin-top: 6px">Yapılacak iş</div>
                    <div class="pre">{{ $doc['diagnosis']['work'] }}</div>
                @endif
            </div>
        @endif

        @if ($doc['items'] !== [])
            <div class="block">
                <h2>Yapılan işlemler</h2>
                <table>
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
                <h2>Teslim</h2>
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
                <h2>{{ $section['title'] ?? '' }}</h2>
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

        <div class="footer">
            <div class="qr">
                {!! $qr !!}
                Servis durumunu takip edin
                @if ($trackingCode)
                    <div class="code">Takip şifresi: <strong class="mono">{{ $trackingCode }}</strong></div>
                @endif
            </div>
            <div class="terms">{{ $doc['business']['terms'] }}</div>
        </div>

        <div class="signatures">
            @if ($doc['kind'] === 'delivery')
                <div class="signature">Teslim eden (servis)</div>
                <div class="signature">Teslim alan · imza</div>
            @else
                <div class="signature">Cihazı teslim eden (müşteri) · imza</div>
                <div class="signature">Teslim alan (servis)</div>
            @endif
        </div>
    </main>

    {{-- Satır içi olay özniteliği (onclick=) CSP'de engellenir; dinleyici nonce'lu betikte. --}}
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        document.getElementById('print-receipt').addEventListener('click', () => window.print());
        @if (request()->boolean('print'))
        window.addEventListener('load', () => window.print());
        @endif
    </script>
</body>
</html>
