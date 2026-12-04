<?php

declare(strict_types=1);

namespace App\Mcp\Servers;

use App\Mcp\ToolCatalog;
use App\Support\Branding;
use App\Support\Turaservis;
use Laravel\Mcp\Server;

/**
 * Tura Servis MCP sunucusu (`/mcp`). Yapay zekâ asistanları (Claude vb.)
 * işletmenin servis kayıtları, müşterileri, cihazları ve ayarlarıyla REST
 * API üzerinden çalışır: her araç bir API uç noktasıdır, anahtar ve izinler
 * aynıdır.
 */
class TuraServisServer extends Server
{
    protected string $name = 'Tura Servis';

    protected string $version = Turaservis::VERSION;

    /** Araçlar tek sayfada listelenir (sayfalamayı izlemeyen istemciler için). */
    public int $maxPaginationLength = 500;

    public int $defaultPaginationLength = 500;

    protected string $instructions = <<<'MARKDOWN'
        Tura Servis, teknik servis işletmelerinin servis yönetim yazılımıdır. Bu araçlarla işletmenin
        servis kayıtları, müşterileri, cihazları ve ayarlarıyla çalışırsınız.

        - Önce `whoami` ile kim olduğunuzu ve izinlerinizi öğrenin. Yalnız izinli araçlar listelenir;
          okuma anahtarıyla değiştiren araçlar görünmez.
        - Kayıt bulmak için `search` (servis no, müşteri, telefon, seri no) en hızlı yoldur.
        - Servis akışı: Kabul edildi → İşlemde (→ ara durumlar) → Hazır → Teslim edildi; ya da İptal.
          Geçilebilecek durumlar kaydın `transitions` alanındadır; engeller `blockers` içindedir.
          Kalem (parça / işçilik) yalnız işlemdeyken, tahsilat yalnız Hazır ya da teslimden sonra girilir.
        - Tutarlar yanıtlarda KURUŞTUR (12550 = 125,50 TL). Gönderirken TL yazılır ("125.50").
        - Müşteri araçları müşterinin `id`sini, servis kabulü ve cihaz ekleme müşteri kartının
          (`account_id`) kimliğini ister.
        - Arıza tespitindeki `finding` ve `work` müşteriye görünür, `internal_note` ve notlar görünmez.
        - Geri alınamaz işlemlerden (iptal, KVKK silme, kalıcı silme) önce kullanıcıya sorun.
        MARKDOWN;

    protected function boot(): void
    {
        $this->name = Branding::name();
        $this->tools = app(ToolCatalog::class)->tools();
    }
}
