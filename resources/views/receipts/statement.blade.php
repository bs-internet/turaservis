@php
    // Müşterinin servis dökümü (PDF). PDF motoru flex/grid bilmez; düzen
    // tablolarla kurulur. DejaVu Sans Türkçe karakterleri basar.
@endphp
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>Servis dökümü · {{ $customer['name'] }}</title>
    <style>
        @page { margin: 14mm 12mm; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: "DejaVu Sans", sans-serif; font-size: 9px; line-height: 1.4; color: #111; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; text-align: left; }
        .header td { padding-bottom: 8px; border-bottom: 1.5px solid #111; }
        .business-name { font-size: 13px; font-weight: bold; }
        .muted { color: #4b5563; font-size: 8px; }
        .title { text-align: right; }
        .title h1 { margin: 0; font-size: 14px; }
        .info td { padding: 10px 8px 6px 0; width: 50%; }
        .label { font-size: 7.5px; color: #6b7280; }
        .value { font-weight: bold; font-size: 10px; }
        .rows { margin-top: 8px; }
        .rows th { font-size: 7.5px; color: #6b7280; font-weight: normal; border-bottom: 1px solid #111; padding: 3px 4px; }
        .rows td { border-bottom: 1px solid #e5e7eb; padding: 4px; }
        .rows tr.cancelled td { color: #9ca3af; }
        .num { text-align: right; white-space: nowrap; }
        .mono { font-family: "DejaVu Sans Mono", monospace; font-size: 8px; color: #4b5563; }
        .totals td { padding: 4px; font-weight: bold; border-top: 1.5px solid #111; }
        .empty { padding: 16px 4px; color: #6b7280; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                <div class="business-name">{{ $business['name'] }}</div>
                <div class="muted">
                    {{ collect([$business['phone'] ?? null, $business['email'] ?? null, $business['website'] ?? null])->filter()->join(' · ') }}
                </div>
                @if (! empty($business['address']))
                    <div class="muted">{{ $business['address'] }}</div>
                @endif
            </td>
            <td class="title">
                <h1>Servis Dökümü</h1>
                <div class="muted">{{ $label }}</div>
                <div class="muted">{{ $date }}</div>
            </td>
        </tr>
    </table>

    <table class="info">
        <tr>
            <td>
                <div class="label">MÜŞTERİ</div>
                <div class="value">{{ $customer['name'] }}</div>
                @if (! empty($customer['legal_name']))
                    <div>{{ $customer['legal_name'] }}</div>
                @endif
            </td>
            <td>
                @if (! empty($customer['tax_number']))
                    <div class="label">VERGİ / TC NO</div>
                    <div>{{ $customer['tax_office'] ? $customer['tax_office'].' · ' : '' }}{{ $customer['tax_number'] }}</div>
                @endif
            </td>
        </tr>
    </table>

    <table class="rows">
        <thead>
            <tr>
                <th>Servis no</th>
                <th>Tarih</th>
                <th>Cihaz</th>
                <th>Durum</th>
                <th class="num">Tutar</th>
                <th class="num">Ödenen</th>
                <th class="num">Kalan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr class="{{ $row['cancelled'] ? 'cancelled' : '' }}">
                    <td>{{ $row['number'] }}</td>
                    <td>{{ $row['date'] }}</td>
                    <td>
                        {{ $row['equipment'] ?? '-' }}
                        @if ($row['serial_no'])
                            <div class="mono">{{ $row['serial_no'] }}</div>
                        @endif
                    </td>
                    <td>{{ $row['status'] }}</td>
                    <td class="num">{{ $row['total'] }}</td>
                    <td class="num">{{ $row['paid'] }}</td>
                    <td class="num">{{ $row['balance'] }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">Bu süzgece uyan servis kaydı yok.</td></tr>
            @endforelse
        </tbody>
        @if (count($rows) > 0)
            <tfoot>
                <tr class="totals">
                    <td colspan="4">Toplam ({{ count($rows) }} servis; iptal edilenler hariç)</td>
                    <td class="num">{{ $totals['total'] }}</td>
                    <td class="num">{{ $totals['paid'] }}</td>
                    <td class="num">{{ $totals['balance'] }}</td>
                </tr>
            </tfoot>
        @endif
    </table>
</body>
</html>
