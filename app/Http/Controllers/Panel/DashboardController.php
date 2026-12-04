<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Support\Dashboard\Dashboard;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Servis panosu: sayılar, teslim bekleyenler, işleme alınmayı bekleyenler, son kabuller ve
 * ilk kurulumda "Başlarken" adımları.
 *
 * Modüller bağlanır:
 * - `panel.dashboard.stats` filtresi: sayı kartı ekler
 *   (`['key', 'title', 'value', 'href' => ?string, 'hint' => ?string]`).
 * - `panel.onboarding.steps` filtresi: Başlarken adımı ekler
 *   (`['key', 'title', 'description', 'href', 'done' => bool]`).
 * - Ön yüzde `panel.dashboard.widgets` yuvası (Slot) kendi bileşenleri için.
 */
class DashboardController extends Controller
{
    public function index(Request $request, Dashboard $dashboard): Response
    {
        return Inertia::render('panel/dashboard', $dashboard->data($request));
    }
}
