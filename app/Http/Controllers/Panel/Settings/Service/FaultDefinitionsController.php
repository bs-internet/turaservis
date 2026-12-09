<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel\Settings\Service;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Settings\Service\SaveFaultDefinitionRequest;
use App\Models\FaultDefinition;
use App\Models\User;
use App\Services\Panel\Settings\Service\FaultDefinitionService;
use App\Support\Options\FormOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Servis Tanımları → Tanımlı Arızalar / Tanımlı Hasarlar / Teslim Öncesi
 * Kontrol: kayıt açılırken seçilen arızalar (müşterinin şikâyeti) ve hasarlar
 * (cihazın kabuldeki hâli), "Hazır"a geçerken işaretlenen kontrol maddeleri.
 * Tür rotanın `kind` varsayılanından gelir.
 */
class FaultDefinitionsController extends Controller
{
    public function index(Request $request): Response
    {
        $kind = $this->kind($request);

        return Inertia::render('panel/settings/service/faults', [
            'kind' => $kind,
            'faults' => FaultDefinition::query()
                ->where('kind', $kind)
                ->with('category:id,name')
                ->ordered()
                ->orderBy('name')
                ->get()
                ->map(fn (FaultDefinition $fault): array => [
                    'id' => $fault->id,
                    'name' => $fault->name,
                    'equipment_category_id' => $fault->equipment_category_id,
                    'category' => $fault->category?->name,
                    'status' => $fault->status->value,
                    'sort_order' => $fault->sort_order,
                ]),
            'categories' => FormOptions::categories(),
        ]);
    }

    public function store(SaveFaultDefinitionRequest $request, FaultDefinitionService $service): RedirectResponse
    {
        $service->create([...$request->validated(), 'kind' => $this->kind($request)], $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => $this->noun($request).' eklendi.']);
    }

    public function update(SaveFaultDefinitionRequest $request, FaultDefinition $definition, FaultDefinitionService $service): RedirectResponse
    {
        abort_unless($definition->kind === $this->kind($request), 404);

        $service->update($definition, $request->validated(), $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => $this->noun($request).' güncellendi.']);
    }

    public function destroy(Request $request, FaultDefinition $definition, FaultDefinitionService $service): RedirectResponse
    {
        abort_unless($definition->kind === $this->kind($request), 404);

        $service->delete($definition, $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => $this->noun($request).' silindi.']);
    }

    private function kind(Request $request): string
    {
        return FaultDefinition::kindFrom($request->route('kind'));
    }

    private function noun(Request $request): string
    {
        return match ($this->kind($request)) {
            FaultDefinition::DAMAGE => 'Hasar',
            FaultDefinition::CHECK => 'Kontrol maddesi',
            default => 'Arıza',
        };
    }

    private function causer(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
