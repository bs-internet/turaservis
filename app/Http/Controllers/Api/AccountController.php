<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Requests\Panel\Profile\ProfileUpdateRequest;
use App\Http\Resources\Panel\Profile\NotificationResource;
use App\Models\PersonalAccessToken;
use App\Models\User;
use App\Services\Panel\Profile\ProfileService;
use App\Support\Dashboard\Dashboard;
use App\Support\Permissions\UserHierarchy;
use App\Support\Registry\SearchRegistry;
use App\Support\Turaservis;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Anahtarın sahibi (kim, hangi izinler), pano, genel arama, kendi profili ve
 * bildirimleri. Bu uç noktalar izin istemez; her panel kullanıcısı kendi
 * bilgisine erişir.
 */
class AccountController extends ApiController
{
    /**
     * Anahtarın sahibi, görevleri ve izinleri; anahtarın yetenekleri.
     * `permissions`: Super Admin için `["*"]` (her şey).
     */
    public function me(Request $request): JsonResponse
    {
        $user = $this->causer($request);
        $token = $user->currentAccessToken();
        $superAdmin = $user->hasRole(UserHierarchy::SUPER_ADMIN);

        return $this->data([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $user->getRoleNames()->values()->all(),
            'permissions' => $superAdmin ? ['*'] : $user->getAllPermissions()->pluck('name')->sort()->values()->all(),
            'token' => $token instanceof PersonalAccessToken ? [
                'id' => $token->id,
                'name' => $token->name,
                'abilities' => $token->abilities,
                'expires_at' => $token->expires_at,
                'last_used_at' => $token->last_used_at,
            ] : null,
            'app' => ['name' => config('app.name'), 'version' => Turaservis::VERSION],
        ]);
    }

    /** Pano: sayılar, teslim bekleyenler, işleme alınmayı bekleyenler, son kabuller, Başlarken adımları. */
    public function dashboard(Request $request, Dashboard $dashboard): JsonResponse
    {
        return $this->data($dashboard->data($request));
    }

    /** Genel arama (servis no, müşteri, telefon, seri no …); sonuçlar kaynak iznine göre süzülür. */
    public function search(Request $request, SearchRegistry $search): JsonResponse
    {
        return $this->data($search->search(mb_substr($request->string('q')->toString(), 0, 100), $this->causer($request)));
    }

    public function profile(Request $request): JsonResponse
    {
        return $this->data($this->profileData($this->causer($request)));
    }

    /** Adı değiştirir. E-posta ve parola güvenlik gereği yalnız panelden değişir. */
    public function updateProfile(ProfileUpdateRequest $request, ProfileService $service): JsonResponse
    {
        $user = $service->update($this->causer($request), $request->validated());

        return $this->done(__('Profil güncellendi.'), $this->profileData($user));
    }

    /** Uygulama içi bildirimler (en yenisi önce, sayfa başı 20). `unread=1`: yalnız okunmamışlar. */
    public function notifications(Request $request): JsonResponse
    {
        $user = $this->causer($request);

        $notifications = ($request->boolean('unread') ? $user->unreadNotifications() : $user->notifications())
            ->latest()
            ->paginate(20);

        return $this->paginated($notifications, NotificationResource::class, $request, [
            'unread_count' => $user->unreadNotifications()->count(),
        ]);
    }

    public function readNotification(Request $request, string $notification): JsonResponse
    {
        $this->causer($request)->notifications()->whereKey($notification)->firstOrFail()->markAsRead();

        return $this->done(__('Bildirim okundu olarak işaretlendi.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function profileData(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'email_verified_at' => $user->email_verified_at,
            'locale' => $user->locale,
            'timezone' => $user->timezone,
        ];
    }
}
