<?php

declare(strict_types=1);

namespace App\Support\Service;

use App\Enums\ServiceStatusCode;
use App\Models\ServiceRecord;
use App\Models\ServiceStatus;
use App\Models\Setting;

/**
 * Durum geçiş kuralları ve modüllerin geçiş koşulları (genişletme noktası).
 *
 * Çekirdek kuralı: kapanmış (teslim edilmiş / iptal) kayıt durum değiştirmez;
 * "Teslim edildi" yalnız teslim tutanağıyla, "İptal" yalnız iptal işlemiyle
 * girilir (ikisinin de kendi adımı ve kaydı var). Açık durumlar arasında geçiş
 * serbesttir; ancak "Kabul edildi"ye geri dönülmez ve "Hazır"a işleme
 * alınmamış kayıt geçmez. Teslim yalnız "Hazır" kayıtta yapılır. İşlem
 * kalemleri yalnız iş sürerken (İşlemde ya da modül durumları) girilir.
 * "Arıza tespiti zorunlu" ayarı açıksa tespitsiz kayıt "Hazır"a geçmez.
 * Teslim öncesi kontrol maddesi tanımlıysa (DeliveryChecks) "Hazır"a geçerken
 * maddelerin hepsi işaretlenir (ChangeServiceStatusRequest, service_checks).
 *
 *  - `service.item.blockers`        (array $blockers, ServiceRecord $record)
 *    Kalem ekleme / değiştirme engeli: "Teklif onay bekliyor".
 *
 * Modüller iki kancaya bağlanır; ikisi de engel mesajlarının listesini döner,
 * boş liste = geçilebilir. Ekran aynı listeyi sunucudan alır (düğme pasif +
 * neden), istek de aynı kontrolden geçer.
 *
 *  - `service.transition.blockers`  (array $blockers, ServiceRecord $record, string $to)
 *    Bir duruma geçmeden önce: "Atanmış teknisyen olmadan İşlemde'ye geçilmez".
 *  - `service.closing.blockers`     (array $blockers, ServiceRecord $record, string $action)
 *    Teslim (`deliver`) ya da iptal (`cancel`) öncesi açık uçlar: "Bekleyen parça talebi var".
 */
final class ServiceTransitions
{
    public const ACTION_DELIVER = 'deliver';

    public const ACTION_CANCEL = 'cancel';

    public function __construct(private readonly ServiceStatusRegistry $statuses) {}

    /**
     * Kaydın elle geçebileceği durumlar ve her biri için engel (yoksa null).
     *
     * @return list<array{code: string, name: string, color: string, blocked: ?string, fields: bool, checks: list<string>}>
     */
    public function options(ServiceRecord $record): array
    {
        if ($record->isClosed()) {
            return [];
        }

        $current = $record->statusCode();
        // Teslim öncesi kontrol: "Hazır"a geçerken işaretlenecek maddeler.
        $checks = DeliveryChecks::for($record);

        return ServiceStatus::query()
            ->ordered()
            // "Kabul edildi" yalnız başlangıçtır; geri seçilemez.
            ->whereNotIn('code', [ServiceStatusCode::Open->value, ServiceStatusCode::Delivered->value, ServiceStatusCode::Cancelled->value, $current])
            ->get()
            // Kapatılan modülün durumuna yeni kayıt geçmez (eski kayıtlar durur);
            // modülün kendi adımıyla girilen durumu (manual: false) elle sunulmaz.
            ->filter(fn (ServiceStatus $status): bool => $this->statuses->has($status->code) && $this->statuses->manual($status->code))
            ->map(fn (ServiceStatus $status): array => [
                'code' => $status->code,
                'name' => $status->name,
                'color' => $status->color,
                'blocked' => $this->blockers($record, $status->code)[0] ?? null,
                // Bu geçişte form açılır mı: teslim öncesi kontrol ya da modül alanları.
                'fields' => ($status->code === ServiceStatusCode::Ready->value && $checks !== [])
                    || (bool) hooks()->apply('service.transition.fields', false, $record, $status->code),
                'checks' => $status->code === ServiceStatusCode::Ready->value ? $checks : [],
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    public function blockers(ServiceRecord $record, string $to): array
    {
        if ($record->isClosed()) {
            return ['Kapanmış servis kaydının durumu değiştirilemez.'];
        }

        if (ServiceStatusCode::isClosed($to)) {
            return ['Teslim ve iptal kendi adımlarıyla yapılır.'];
        }

        if ($to === $record->statusCode()) {
            return ['Servis zaten bu durumda.'];
        }

        if (! $this->statuses->has($to)) {
            return ['Bu durum kullanılamıyor.'];
        }

        // "Kabul edildi" başlangıç durumudur: geri dönülmez. "Hazır"a ancak
        // işleme alınmış kayıt geçer (işlem yapılmadan hazır olmaz).
        if ($to === ServiceStatusCode::Open->value) {
            return ['Kayıt "Kabul edildi" durumuna geri alınamaz.'];
        }

        // Kabul edilmiş kayıt yalnız işleme alınır; modül durumları ve
        // "Hazır" işleme alınmış kayıt içindir.
        if ($record->statusCode() === ServiceStatusCode::Open->value && $to !== ServiceStatusCode::InProgress->value) {
            return ['Önce kaydı işleme alın.'];
        }

        // Ayar açıksa (Genel Ayarlar → Arıza tespiti)
        // tespiti girilmemiş kayıt "Hazır"a geçmez.
        if ($to === ServiceStatusCode::Ready->value && self::requiresDiagnosis() && ! $record->diagnoses()->exists()) {
            return ['"Hazır" için önce arıza tespitini girin.'];
        }

        return $this->filtered('service.transition.blockers', $record, $to);
    }

    /**
     * Arıza tespiti girilebilir mi; değilse nedeni. Tespit iş sürerken girilir:
     * işleme alınmamış, "Hazır" (iş bitti) ya da kapanmış kayıtta değişmez.
     */
    public function diagnosisBlocker(ServiceRecord $record): ?string
    {
        $core = match (true) {
            $record->isClosed() => 'Kapanmış servis kaydının tespiti değiştirilemez.',
            $record->statusCode() === ServiceStatusCode::Open->value => 'Tespit girmek için önce kaydı işleme alın.',
            $record->statusCode() === ServiceStatusCode::Ready->value => 'Kayıt hazır; tespiti değiştirmek için durumu "İşlemde"ye alın.',
            default => null,
        };

        // Modüller kendi durumlarında tespiti kilitleyebilir (ör. müşteri onayı beklenirken).
        return $core ?? ($this->filtered('service.diagnosis.blockers', $record, '')[0] ?? null);
    }

    /**
     * Kayıt bilgileri (şikâyet, arızalar, aksesuarlar, not, getiren) düzenlenebilir
     * mi; değilse nedeni. Yalnız "Kabul edildi" durumunda düzenlenir: kayıt işleme
     * alındıktan sonra kabuldeki bilgiler sabittir.
     */
    public function editBlocker(ServiceRecord $record): ?string
    {
        return match (true) {
            $record->isClosed() => 'Kapanmış servis kaydı değiştirilemez.',
            $record->statusCode() !== ServiceStatusCode::Open->value => 'Kayıt bilgileri yalnız "Kabul edildi" durumunda düzenlenir; kayıt işleme alındı.',
            default => null,
        };
    }

    /** "Tespit girilmeden Hazır'a geçilmez" ayarı (varsayılan kapalı). */
    public static function requiresDiagnosis(): bool
    {
        return Setting::get('require_diagnosis') === '1';
    }

    /**
     * İşlem kalemi eklenip değiştirilebilir mi; değilse nedeni. Kalemler
     * yalnız iş sürerken girilir: kabul edilmiş ama işleme alınmamış ya da
     * "Hazır" kayıtta (iş bitti, tutar müşteriye bildirildi) kalem değişmez.
     */
    public function itemBlocker(ServiceRecord $record): ?string
    {
        $core = match (true) {
            $record->isClosed() => 'Kapanmış servis kaydının işlemleri değiştirilemez.',
            $record->statusCode() === ServiceStatusCode::Open->value => 'İşlem eklemek için önce kaydı işleme alın.',
            $record->statusCode() === ServiceStatusCode::Ready->value => 'Kayıt hazır; işlem değiştirmek için durumu "İşlemde"ye alın.',
            default => null,
        };

        // Modüller kendi durumlarında kalemi kilitleyebilir (ör. "Onay bekliyor").
        return $core ?? ($this->filtered('service.item.blockers', $record, '')[0] ?? null);
    }

    /**
     * Teslim ya da iptal öncesi açık uçlar.
     *
     * @param  self::ACTION_*  $action
     * @return list<string>
     */
    public function closingBlockers(ServiceRecord $record, string $action): array
    {
        if ($record->isClosed()) {
            return ['Servis kaydı zaten kapanmış.'];
        }

        // Tahsilatı olan kayıt iptal edilmez: para alınmış, iz kaybolurdu. Önce
        // tahsilat silinir (iade edildiyse).
        if ($action === self::ACTION_CANCEL && $record->paid_total > 0) {
            return ['Tahsilatı olan kayıt iptal edilemez; önce Ödemeler sekmesinden tahsilatı silin.'];
        }

        // Teslim akışın sonudur: önce iş bitirilip "Hazır" durumuna alınır.
        if ($action === self::ACTION_DELIVER && $record->statusCode() !== ServiceStatusCode::Ready->value) {
            return ['Teslim için önce kaydı "Hazır" durumuna alın.'];
        }

        return $this->filtered('service.closing.blockers', $record, $action);
    }

    /**
     * @return list<string>
     */
    private function filtered(string $hook, ServiceRecord $record, string $argument): array
    {
        $blockers = hooks()->apply($hook, [], $record, $argument);

        return array_values(array_filter(
            is_array($blockers) ? $blockers : [],
            fn (mixed $message): bool => is_string($message) && $message !== '',
        ));
    }
}
