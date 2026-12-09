<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel\Reports;

use App\Http\Controllers\Controller;
use App\Support\Options\FormOptions;
use App\Support\Reports\ReportPeriod;
use App\Support\Reports\Reports;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Raporlar: Özet (dönem özeti ve dağılımlar), Kasa (tahsilatlar) ve
 * Alacaklar (kalan borcu olan kayıtlar). Veri App\Support\Reports\Reports'tan;
 * API aynı sınıfı kullanır.
 */
class ReportsController extends Controller
{
    public function overview(Request $request, Reports $reports): Response
    {
        $period = ReportPeriod::fromRequest($request, 'month');

        return Inertia::render('panel/reports/overview', [
            'period' => $period->toArray(),
            ...$reports->overview($request, $period),
        ]);
    }

    public function cash(Request $request, Reports $reports): Response
    {
        $period = ReportPeriod::fromRequest($request, 'today');
        $method = $request->string('method')->toString();

        return Inertia::render('panel/reports/cash', [
            'period' => $period->toArray(),
            'filters' => ['method' => $method],
            'methods' => FormOptions::paymentMethods(),
            ...$reports->cash($request, $period, $method),
        ]);
    }

    public function receivables(Request $request, Reports $reports): Response
    {
        $state = $request->string('state')->toString();

        return Inertia::render('panel/reports/receivables', [
            'filters' => ['state' => $state],
            ...$reports->receivables($request, $state),
        ]);
    }
}
