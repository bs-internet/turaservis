<?php

declare(strict_types=1);

namespace App\Events\Panel\Service;

use App\Models\ServiceRecord;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ServiceItemRemovedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly ServiceRecord $record,
        public readonly string $description,
        public readonly User $causer,
        /**
         * Silinen kalemin silinmeden önceki alanları (`id`, `type`, `quantity`,
         * `unit_price`, `tax_rate`, `line_total` …). Model yerine dizi: kalem artık
         * yok, kuyruktaki bir dinleyici onu veritabanından geri yükleyemez.
         * Modüller kendi kalem bağlarını `$item['id']` ile bulur.
         *
         * @var array<string, mixed>
         */
        public readonly array $item = [],
    ) {}
}
