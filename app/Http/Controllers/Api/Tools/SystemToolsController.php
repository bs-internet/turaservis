<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Panel\Tools\Cache\ClearCacheRequest;
use App\Http\Resources\Panel\Tools\Activity\ActivityResource;
use App\Services\Panel\Tools\Activity\ActivityService;
use App\Services\Panel\Tools\Cache\CacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Sistem Araçları: işlem kayıtları ve önbellek temizleme.
 */
class SystemToolsController extends ApiController
{
    /**
     * İşlem kayıtları. Süzgeçler: `user_id`, `subject_type`, `causer_type`
     * (admin | member), `from`, `to` (YYYY-AA-GG).
     */
    public function activity(Request $request, ActivityService $service): JsonResponse
    {
        $filters = [
            'user_id' => $request->string('user_id')->toString(),
            'subject_type' => $request->string('subject_type')->toString(),
            'causer_type' => $request->string('causer_type')->toString(),
            'from' => $request->string('from')->toString(),
            'to' => $request->string('to')->toString(),
        ];

        return $this->paginated($service->paginate($filters), ActivityResource::class, $request, [
            'filters' => $filters,
            'causer_types' => $service->causerTypes(),
            'subject_types' => $service->subjectTypes(),
        ]);
    }

    /** Önbelleği temizler; tür adreste: application | config | route | view | event | compiled | all. */
    public function clearCache(ClearCacheRequest $request, CacheService $service): JsonResponse
    {
        $type = (string) $request->validated('type');

        if ($type === 'all') {
            $service->clearAll($this->causer($request));

            return $this->done('Tüm önbellek temizlendi.');
        }

        $service->clear($type, $this->causer($request));

        return $this->done(match ($type) {
            'application' => 'Uygulama önbelleği temizlendi.',
            'config' => 'Yapılandırma önbelleği temizlendi.',
            'route' => 'Rota önbelleği temizlendi.',
            'view' => 'Görünüm önbelleği temizlendi.',
            'event' => 'Olay önbelleği temizlendi.',
            default => 'Derlenmiş önbellek temizlendi.',
        });
    }
}
