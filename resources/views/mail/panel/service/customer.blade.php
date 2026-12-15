<x-mail::message>
# Merhaba {{ $doc['customer']['name'] }},

{{ $summary }}

<x-mail::panel>
**Servis no:** {{ $doc['number'] }}<br>
**Cihaz:** {{ $doc['equipment']['label'] ?? '-' }}@if ($doc['equipment']['serial_no']) ({{ $doc['equipment']['serial_no'] }})@endif<br>
**Durum:** {{ $doc['status']['name'] }}
</x-mail::panel>

@if ($kind === 'delivered' && ($doc['delivery']['cargo'] ?? null))
<x-mail::panel>
**Kargo firması:** {{ $doc['delivery']['cargo']['carrier'] }}<br>
**Takip numarası:** {{ $doc['delivery']['cargo']['tracking_number'] }}
</x-mail::panel>

@if ($doc['delivery']['cargo']['tracking_url'])
<x-mail::button :url="$doc['delivery']['cargo']['tracking_url']" color="success">
Kargoyu takip et
</x-mail::button>
@endif

@endif
@if ($kind !== 'received' && ($doc['diagnosis'] ?? null))
**Arıza tespiti:** {{ $doc['diagnosis']['finding'] }}
@if ($doc['diagnosis']['work'])

**Yapılacak iş:** {{ $doc['diagnosis']['work'] }}
@endif

@endif
@if ($kind !== 'received' && $doc['totals'])
<x-mail::table>
| İşlem | Tutar |
|:------|------:|
@foreach ($doc['items'] as $item)
| {{ $item['description'] }}@if ($item['note'] ?? null) ({{ $item['note'] }})@endif | {{ $item['line_total'] }} |
@endforeach
@if ($doc['totals']['deduction'] ?? null)
| {{ $doc['totals']['deduction']['label'] }} | {{ $doc['totals']['deduction']['amount'] }} |
@endif
| **Toplam (KDV dahil)** | **{{ $doc['totals']['total'] }}** |
| Ödenen | {{ $doc['totals']['paid'] }} |
@if ($doc['totals']['has_balance'])
| **Kalan** | **{{ $doc['totals']['balance'] }}** |
@endif
</x-mail::table>
@endif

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

<x-slot:subcopy>
Düğmeye tıklayamıyorsanız bu bağlantıyı tarayıcınıza yapıştırın:
[{{ $trackingUrl }}]({{ $trackingUrl }})
</x-slot:subcopy>
</x-mail::message>
