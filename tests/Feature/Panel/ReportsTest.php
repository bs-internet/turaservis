<?php

declare(strict_types=1);

use App\Models\Equipment;
use App\Models\EquipmentBrand;
use App\Models\EquipmentCategory;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Services\Account\AccountProvisioner;
use App\Support\Reports\ReportPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Raporlar: Özet (dönem), Kasa (tahsilatlar) ve Alacaklar. Tutarlar kuruş;
 * panel ve API aynı veriyi döner.
 */

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);

    $this->category = EquipmentCategory::query()->create(['name' => 'Kombi', 'status' => 'active']);
    $this->brand = EquipmentBrand::query()->create(['name' => 'Vaillant', 'status' => 'active']);
});

/** İşlemdeki kayıt: tek işçilik kalemi ($price TL, KDV %0). */
function reportRecord(string $price, array $faults = ['Su akıtıyor']): ServiceRecord
{
    $member = User::factory()->member()->create();
    $account = app(AccountProvisioner::class)->ensureForUser($member);
    $equipment = Equipment::factory()->create([
        'account_id' => $account->id,
        'equipment_category_id' => test()->category->id,
        'equipment_brand_id' => test()->brand->id,
    ]);

    test()->post(route('panel.service.store'), ['equipment_id' => $equipment->id, 'faults' => $faults])->assertSessionHasNoErrors();
    $record = ServiceRecord::query()->where('equipment_id', $equipment->id)->sole();
    test()->post(route('panel.service.start', $record))->assertSessionHasNoErrors();
    test()->post(route('panel.service.items.store', $record), ['type' => 'labor', 'description' => 'İşçilik', 'quantity' => '1', 'unit_price' => $price, 'tax_rate' => '0'])
        ->assertSessionHasNoErrors();

    return $record->refresh();
}

test('the overview sums the period, cash lists payments and receivables list balances', function () {
    // 1) Teslim edildi, tamamı kartla ödendi.
    $paid = reportRecord('1000', ['Su akıtıyor', 'Ses yapıyor']);
    $this->patch(route('panel.service.status', $paid), ['status' => 'ready'])->assertSessionHasNoErrors();
    $this->post(route('panel.service.deliver', $paid), ['recipient_name' => 'Ayşe', 'payment_amount' => '1000', 'payment_method' => 'card'])
        ->assertSessionHasNoErrors();

    // 2) Teslim edildi, 200 nakit alındı, 300 borçlu.
    $partial = reportRecord('500');
    $this->patch(route('panel.service.status', $partial), ['status' => 'ready'])->assertSessionHasNoErrors();
    $this->post(route('panel.service.deliver', $partial), ['recipient_name' => 'Mehmet', 'payment_amount' => '200', 'payment_method' => 'cash', 'unpaid' => true])
        ->assertSessionHasNoErrors();

    // 3) Serviste, 250 borç.
    $open = reportRecord('250');

    $this->get(route('panel.reports.overview'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('panel/reports/overview')
            ->where('period.period', 'month')
            ->where('stats.received', 3)
            ->where('stats.delivered', 2)
            ->where('stats.revenue', 150000)
            ->where('stats.collected', 120000)
            ->where('stats.open', 1)
            ->where('stats.receivable', 55000)
            ->where('faults.0', ['label' => 'Su akıtıyor', 'count' => 3])
            ->where('categories.0', ['label' => 'Kombi', 'count' => 3])
            ->where('brands.0', ['label' => 'Vaillant', 'count' => 3])
            ->where('methods.0.method', 'cash')
            ->where('methods.0.amount', 20000));

    $this->get(route('panel.reports.cash'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('panel/reports/cash')
            ->where('period.period', 'today')
            ->where('total', 120000)
            ->has('payments.data', 2));

    $this->get(route('panel.reports.cash', ['method' => 'cash']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('total', 20000)
            ->has('payments.data', 1)
            ->where('payments.data.0.record.number', $partial->number));

    $this->get(route('panel.reports.receivables'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('panel/reports/receivables')
            ->where('total', 55000)
            ->where('count', 2)
            ->where('records.data.0.number', $partial->number)
            ->where('records.data.0.balance', 30000));

    $this->get(route('panel.reports.receivables', ['state' => 'open']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('total', 25000)
            ->where('records.data.0.number', $open->number));

    // Geçen ayda hiçbir şey yok.
    $this->get(route('panel.reports.overview', ['period' => 'last_month']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('stats.received', 0)
            ->where('stats.revenue', 0)
            ->where('stats.open', 1));
});

test('the api returns the same reports', function () {
    $record = reportRecord('400');
    $this->patch(route('panel.service.status', $record), ['status' => 'ready'])->assertSessionHasNoErrors();
    $this->post(route('panel.service.deliver', $record), ['recipient_name' => 'Ayşe', 'payment_amount' => '400', 'payment_method' => 'transfer'])
        ->assertSessionHasNoErrors();

    $token = $this->admin->createToken('test', ['read'])->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/reports?period=today')
        ->assertOk()
        ->assertJsonPath('data.stats.revenue', 40000)
        ->assertJsonPath('data.period.period', 'today');

    $this->withToken($token)->getJson('/api/v1/reports/cash?period=week')
        ->assertOk()
        ->assertJsonPath('meta.amount', 40000)
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.method', 'transfer');

    $this->withToken($token)->getJson('/api/v1/reports/receivables')
        ->assertOk()
        ->assertJsonPath('meta.amount', 0)
        ->assertJsonCount(0, 'data');
});

test('a custom period is ordered and includes the last day', function () {
    $request = Request::create('/', 'GET', ['period' => 'custom', 'from' => '2026-12-10', 'to' => '2026-12-01']);
    $period = ReportPeriod::fromRequest($request);

    expect($period->from->toDateString())->toBe('2026-12-01')
        ->and($period->to->toDateTimeString())->toBe('2026-12-10 23:59:59')
        ->and($period->toArray()['label'])->toBe('01.12.2026 – 10.12.2026');

    CarbonImmutable::setTestNow('2026-03-15 10:00:00');
    $lastMonth = ReportPeriod::fromRequest(Request::create('/', 'GET', ['period' => 'last_month']));
    CarbonImmutable::setTestNow();

    expect($lastMonth->from->toDateString())->toBe('2026-02-01')
        ->and($lastMonth->to->toDateString())->toBe('2026-02-28');
});
