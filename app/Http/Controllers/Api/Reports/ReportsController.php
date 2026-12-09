<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Reports;

use App\Http\Controllers\Api\ApiController;
use App\Support\Reports\ReportPeriod;
use App\Support\Reports\Reports;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Raporlar (panelle aynı veri, App\Support\Reports\Reports). Dönem:
 * `period` = today | yesterday | week | month | last_month | year | custom
 * (custom: `from`, `to` YYYY-AA-GG). Tutarlar kuruş.
 */
class ReportsController extends ApiController
{
    public function overview(Request $request, Reports $reports): JsonResponse
    {
        $period = ReportPeriod::fromRequest($request, 'month');

        return $this->data(['period' => $period->toArray(), ...$reports->overview($request, $period)]);
    }

    /** Kasa: dönemdeki tahsilatlar; `method` = cash | card | transfer süzer. `meta`: dönem, yönteme göre toplamlar, `amount` (toplam). */
    public function cash(Request $request, Reports $reports): JsonResponse
    {
        $period = ReportPeriod::fromRequest($request, 'today');
        $cash = $reports->cash($request, $period, $request->string('method')->toString());

        return $this->paginated($cash['payments'], null, $request, [
            'period' => $period->toArray(),
            'totals' => $cash['totals'],
            'amount' => $cash['total'],
        ]);
    }

    /** Alacaklar: kalan borcu olan kayıtlar; `state` = delivered | open süzer. `meta.amount`: toplam alacak. */
    public function receivables(Request $request, Reports $reports): JsonResponse
    {
        $receivables = $reports->receivables($request, $request->string('state')->toString());

        return $this->paginated($receivables['records'], null, $request, [
            'amount' => $receivables['total'],
        ]);
    }
}
