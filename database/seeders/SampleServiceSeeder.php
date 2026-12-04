<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\CustomerType;
use App\Enums\ServiceStatusCode;
use App\Enums\Status;
use App\Enums\UserType;
use App\Models\EquipmentBrand;
use App\Models\EquipmentCategory;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Services\Panel\Service\ServiceChargeService;
use App\Services\Panel\Service\ServiceRecordService;
use App\Support\Permissions\OwnerRole;
use Illuminate\Database\Seeder;

/**
 * Geliştirme için örnek servis verisi: kategoriler, markalar, birkaç müşteri
 * ve farklı aşamalarda servis kayıtları. Kayıtlar gerçek servis sınıflarından
 * geçer (numara, durum geçmişi, toplamlar, etkinlik kaydı tutarlı olsun diye).
 */
class SampleServiceSeeder extends Seeder
{
    public function run(): void
    {
        // Kayıtları açan: işletme sahibi (kurulumda oluşur) ya da ilk yönetici.
        $causer = User::query()->role(OwnerRole::NAME)->first()
            ?? User::query()->where('user_type', UserType::Admin->value)->orderBy('created_at')->firstOrFail();

        $categories = [];
        foreach ([
            'Beyaz eşya' => ['Çamaşır makinesi', 'Bulaşık makinesi', 'Buzdolabı'],
            'Klima' => ['Split klima', 'Salon tipi klima'],
            'Kombi' => [],
            'Elektronik' => ['Televizyon', 'Dizüstü bilgisayar', 'Cep telefonu'],
        ] as $parent => $children) {
            $parentModel = EquipmentCategory::query()->firstOrCreate(['name' => $parent, 'parent_id' => null], ['status' => Status::Active]);
            $categories[$parent] = $parentModel;

            foreach ($children as $child) {
                $categories[$child] = EquipmentCategory::query()->firstOrCreate(['name' => $child, 'parent_id' => $parentModel->id], ['status' => Status::Active]);
            }
        }

        $brands = [];
        foreach (['Arçelik', 'Bosch', 'Vestel', 'Daikin', 'Vaillant', 'Samsung', 'Lenovo'] as $name) {
            $brands[$name] = EquipmentBrand::query()->firstOrCreate(['name' => $name], ['status' => Status::Active]);
        }

        if (ServiceRecord::query()->exists()) {
            return;
        }

        $records = app(ServiceRecordService::class);
        $charges = app(ServiceChargeService::class);

        $samples = [
            ['Ayşe Yılmaz', CustomerType::Individual, '0532 111 22 33', 'Çamaşır makinesi', 'Arçelik', '9 kg 1400 devir', 'AR9K-4471', 'Sıkma yaparken çok ses çıkarıyor, kapağı açılmıyor.', ServiceStatusCode::InProgress],
            ['Mehmet Demir', CustomerType::Individual, '0505 222 33 44', 'Split klima', 'Daikin', 'Sensira 12000 BTU', null, 'Soğutmuyor, dış ünite çalışıyor.', ServiceStatusCode::Open],
            ['Kaya İnşaat Ltd. Şti.', CustomerType::Corporate, '0216 333 44 55', 'Kombi', 'Vaillant', 'ecoTEC pro 24', 'VL24-99812', 'F28 arızası veriyor, sıcak su gelmiyor.', ServiceStatusCode::Ready],
            ['Zeynep Kara', CustomerType::Individual, '0544 444 55 66', 'Dizüstü bilgisayar', 'Lenovo', 'IdeaPad 5', 'PF3ABC12', 'Ekran açılmıyor, şarj ışığı yanıyor.', ServiceStatusCode::Delivered],
        ];

        foreach ($samples as [$name, $type, $phone, $category, $brand, $model, $serial, $complaint, $target]) {
            $record = $records->intake([
                'customer' => ['type' => $type->value, 'name' => $name, 'phone' => $phone],
                'equipment' => [
                    'equipment_category_id' => $categories[$category]->id,
                    'equipment_brand_id' => $brands[$brand]->id,
                    'model' => $model,
                    'serial_no' => $serial,
                ],
                'complaint' => $complaint,
                'intake_note' => 'Kasada çizik var.',
            ], $causer);

            if ($target === ServiceStatusCode::Open) {
                continue;
            }

            $records->changeStatus($record, ServiceStatusCode::InProgress->value, null, $causer);
            $charges->addItem($record, ['type' => 'labor', 'description' => 'Arıza tespiti ve onarım işçiliği', 'quantity' => '1', 'unit_price' => '750', 'tax_rate' => '20'], $causer);

            if ($target === ServiceStatusCode::InProgress) {
                continue;
            }

            $charges->addItem($record->refresh(), ['type' => 'part', 'description' => 'Yedek parça', 'quantity' => '1', 'unit_price' => '1250,50', 'tax_rate' => '20'], $causer);
            $records->changeStatus($record->refresh(), ServiceStatusCode::Ready->value, null, $causer);

            if ($target === ServiceStatusCode::Ready) {
                continue;
            }

            $record->refresh();
            $charges->recordPayment($record, ['amount' => (string) ($record->payable() / 100), 'method' => 'card'], $causer);
            $records->deliver($record->refresh(), ['recipient_name' => $name], $causer);
        }
    }
}
