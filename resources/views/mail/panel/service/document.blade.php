<x-mail::message>
# Merhaba {{ $doc['customer']['name'] }},

**{{ $doc['number'] }}** numaralı servis kaydınızın {{ $title }} ektedir (PDF).

<x-mail::panel>
**Servis no:** {{ $doc['number'] }}<br>
**Cihaz:** {{ $doc['equipment']['label'] ?? '-' }}@if ($doc['equipment']['serial_no']) ({{ $doc['equipment']['serial_no'] }})@endif<br>
**Durum:** {{ $doc['status']['name'] }}
</x-mail::panel>

<x-mail::button :url="$trackingUrl">
Servis durumunu görüntüle
</x-mail::button>

@unless ($member)
Sayfa, kayıt fişinizde yazan **takip şifresini** ister.
@endunless

@if ($doc['business']['phone'] || $doc['business']['email'] || $doc['business']['website'] || $doc['business']['address'])
{{ collect([$doc['business']['phone'], $doc['business']['email'], $doc['business']['website']])->filter()->join(' · ') }}<br>
{{ $doc['business']['address'] }}
@endif

Saygılar,<br>
{{ $doc['business']['name'] }}
</x-mail::message>
