<?php

declare(strict_types=1);

namespace App\Support\Reports;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Raporların tarih aralığı: hazır dönemler (bugün, dün, bu hafta, bu ay,
 * geçen ay, bu yıl) ya da `from` / `to` ile özel aralık. Bitiş günü dahildir.
 */
final readonly class ReportPeriod
{
    public const PRESETS = [
        'today' => 'Bugün',
        'yesterday' => 'Dün',
        'week' => 'Bu hafta',
        'month' => 'Bu ay',
        'last_month' => 'Geçen ay',
        'year' => 'Bu yıl',
        'custom' => 'Tarih aralığı',
    ];

    public function __construct(
        public CarbonImmutable $from,
        public CarbonImmutable $to,
        public string $preset,
    ) {}

    public static function fromRequest(Request $request, string $default = 'month'): self
    {
        $preset = $request->string('period')->toString();
        $preset = array_key_exists($preset, self::PRESETS) ? $preset : $default;
        $today = CarbonImmutable::now()->startOfDay();

        if ($preset === 'custom') {
            $from = self::date($request->string('from')->toString()) ?? $today->startOfMonth();
            $to = self::date($request->string('to')->toString()) ?? $today;

            if ($to->lessThan($from)) {
                [$from, $to] = [$to, $from];
            }

            return new self($from->startOfDay(), $to->endOfDay(), 'custom');
        }

        [$from, $to] = match ($preset) {
            'today' => [$today, $today],
            'yesterday' => [$today->subDay(), $today->subDay()],
            'week' => [$today->startOfWeek(), $today],
            'last_month' => [$today->subMonthNoOverflow()->startOfMonth(), $today->subMonthNoOverflow()->endOfMonth()],
            'year' => [$today->startOfYear(), $today],
            default => [$today->startOfMonth(), $today],
        };

        return new self($from->startOfDay(), $to->endOfDay(), $preset);
    }

    /**
     * Ekrana / API'ye: dönem ve seçenekler.
     *
     * @return array{period: string, from: string, to: string, label: string, presets: list<array{value: string, label: string}>}
     */
    public function toArray(): array
    {
        $from = $this->from->format('d.m.Y');
        $to = $this->to->format('d.m.Y');

        return [
            'period' => $this->preset,
            'from' => $this->from->toDateString(),
            'to' => $this->to->toDateString(),
            'label' => $from === $to ? $from : "{$from} – {$to}",
            'presets' => array_map(fn (string $value, string $label): array => ['value' => $value, 'label' => $label], array_keys(self::PRESETS), self::PRESETS),
        ];
    }

    private static function date(string $value): ?CarbonImmutable
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        $date = CarbonImmutable::createFromFormat('Y-m-d', $value);

        return $date === null ? null : $date->startOfDay();
    }
}
