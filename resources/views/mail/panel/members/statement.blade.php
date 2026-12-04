<x-mail::message>
# Merhaba {{ $doc['customer']['name'] }},

Servis kayıtlarınızın dökümü ektedir (PDF).

<x-mail::panel>
**Döküm:** {{ $doc['label'] }}<br>
**Servis sayısı:** {{ count($doc['rows']) }}<br>
**Toplam:** {{ $doc['totals']['total'] }} · **Ödenen:** {{ $doc['totals']['paid'] }}<br>
**Kalan:** {{ $doc['totals']['balance'] }}
</x-mail::panel>

@if ($doc['business']['phone'] || $doc['business']['email'] || $doc['business']['website'] || $doc['business']['address'])
{{ collect([$doc['business']['phone'], $doc['business']['email'], $doc['business']['website']])->filter()->join(' · ') }}<br>
{{ $doc['business']['address'] }}
@endif

Saygılar,<br>
{{ $doc['business']['name'] }}
</x-mail::message>
