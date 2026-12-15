<?php

declare(strict_types=1);

use App\Models\Equipment;
use App\Models\ServiceItem;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Services\Account\AccountProvisioner;
use App\Support\Service\ItemAnnotations;
use App\Support\Service\ServiceDocument;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Kalem notları (`service.items.annotations`): modül kaleme not düşer ve onu
 * müşteriye ücretsiz sayar; ödenecek tutarı `service.totals.calculated` ile
 * yazar. Panel, belge (fiş / takip / üye alanı / e-posta) notu ve düşülen
 * satırı gösterir.
 */

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create();
    $account = app(AccountProvisioner::class)->ensureForUser(User::factory()->member()->create());

    // Örnek modül: "Pil" kalemi ücretsiz, diğerleri "Ücretli" notlu.
    hooks()->filter(ItemAnnotations::HOOK, fn (array $annotations, ServiceRecord $record): array => $record->items()->get()
        ->mapWithKeys(fn (ServiceItem $item): array => [$item->id => $item->description === 'Pil'
            ? ['label' => 'Garanti kapsamında', 'free' => true]
            : ['label' => 'Ücretli', 'free' => false]])
        ->all());
    hooks()->action('service.totals.calculated', function (ServiceRecord $record): void {
        $free = (int) $record->items()->where('description', 'Pil')->sum('line_total');
        $record->payable_amount = $free > 0 ? $record->total - $free : null;
    });

    $this->actingAs($this->admin)->post(route('panel.service.store'), [
        'equipment_id' => Equipment::factory()->create(['account_id' => $account->id])->id,
        'complaint' => 'Açılmıyor',
    ]);
    $this->record = ServiceRecord::query()->sole();
    $this->post(route('panel.service.start', $this->record));

    foreach ([['Pil', '300'], ['Kılıf', '100']] as [$description, $price]) {
        $this->post(route('panel.service.items.store', $this->record), [
            'type' => 'part', 'description' => $description, 'quantity' => '1', 'unit_price' => $price, 'tax_rate' => '0',
        ])->assertSessionHasNoErrors();
    }
});

test('a free item is noted and deducted from what the customer pays', function () {
    $record = $this->record->refresh();

    expect($record->total)->toBe(40000)
        ->and($record->payable())->toBe(10000)
        ->and($record->balance())->toBe(10000);

    $this->get(route('panel.service.charges', $record))
        ->assertInertia(fn (Assert $page) => $page
            ->where('record.data.items.0.note', 'Garanti kapsamında')
            ->where('record.data.items.0.free', true)
            ->where('record.data.items.1.note', 'Ücretli')
            ->where('record.data.items.1.free', false)
            ->where('record.data.deduction', ['label' => ItemAnnotations::FREE_LABEL, 'amount' => 30000])
            ->where('record.data.payable', 10000));
});

test('the customer document writes the free item as zero and shows the deduction', function () {
    $doc = ServiceDocument::make($this->record->refresh(), ServiceDocument::TRACKING);

    expect($doc['items'][0])->toMatchArray(['description' => 'Pil', 'note' => 'Garanti kapsamında', 'free' => true, 'line_total' => '0,00 ₺'])
        ->and($doc['items'][1])->toMatchArray(['note' => 'Ücretli', 'line_total' => '100,00 ₺'])
        ->and($doc['totals']['deduction'])->toBe(['label' => ItemAnnotations::FREE_LABEL, 'amount' => '-300,00 ₺'])
        ->and($doc['totals']['total'])->toBe('100,00 ₺')
        ->and($doc['totals']['balance'])->toBe('100,00 ₺');

    // Teslim fişi notu ve düşülen satırı yazar.
    $this->patch(route('panel.service.status', $this->record), ['status' => 'ready'])->assertSessionHasNoErrors();
    $this->post(route('panel.service.deliver', $this->record), [
        'recipient_name' => 'Ayşe', 'payment_amount' => '100', 'payment_method' => 'cash',
    ])->assertSessionHasNoErrors();

    $this->get(route('panel.service.receipt', [$this->record, 'delivery']))
        ->assertOk()
        ->assertSee('Garanti kapsamında')
        ->assertSee(ItemAnnotations::FREE_LABEL);
});

test('revenue counts what the customer pays, without the free items', function () {
    $this->patch(route('panel.service.status', $this->record), ['status' => 'ready'])->assertSessionHasNoErrors();
    $this->post(route('panel.service.deliver', $this->record), [
        'recipient_name' => 'Ayşe', 'payment_amount' => '100', 'payment_method' => 'cash',
    ])->assertSessionHasNoErrors();

    $this->get(route('panel.reports.overview'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('stats.delivered', 1)
            ->where('stats.revenue', 10000)
            ->where('stats.revenue_net', 10000)
            ->where('stats.collected', 10000)
            ->where('stats.receivable', 0));
});

test('without annotations nothing changes', function () {
    hooks()->filter(ItemAnnotations::HOOK, fn (): array => []);

    expect(ItemAnnotations::for($this->record))->toBe([]);
});
