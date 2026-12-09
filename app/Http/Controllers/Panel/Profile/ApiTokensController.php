<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel\Profile;

use App\Events\Panel\Profile\ApiTokenCreatedEvent;
use App\Events\Panel\Profile\ApiTokenRevokedEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Profile\CreateApiTokenRequest;
use App\Models\PersonalAccessToken;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Profil → API Anahtarları: REST API (/api/v1) ve MCP (/mcp) için kişisel
 * anahtarlar. Anahtar, sahibinin görevindeki izinlerle sınırlıdır; düz metni
 * yalnız oluşturulduğu anda bir kez gösterilir (veritabanında özeti durur).
 */
class ApiTokensController extends Controller
{
    /** Kullanıcı başına en çok anahtar. */
    public const LIMIT = 20;

    public function index(Request $request): Response
    {
        $user = $this->user($request);

        return Inertia::render('panel/profile/api-tokens', [
            'tokens' => $user->tokens()
                ->latest()
                ->get()
                ->map(fn (PersonalAccessToken $token): array => [
                    'id' => $token->id,
                    'name' => $token->name,
                    'write' => $token->can(PersonalAccessToken::WRITE),
                    'last_used_at' => $token->last_used_at?->toIso8601String(),
                    'expires_at' => $token->expires_at?->toIso8601String(),
                    'expired' => $token->expires_at !== null && $token->expires_at->isPast(),
                    'created_at' => $token->created_at?->toIso8601String(),
                ])
                ->values(),
            'apiUrl' => url('/api/v1'),
            'mcpUrl' => url('/mcp'),
            'enabled' => (bool) config('turaservis.api_enabled', true),
        ]);
    }

    public function store(CreateApiTokenRequest $request): RedirectResponse
    {
        $user = $this->user($request);

        if ($user->tokens()->count() >= self::LIMIT) {
            return back()->with('toast', ['type' => 'warning', 'message' => 'En çok '.self::LIMIT.' anahtar olabilir; kullanmadığınız bir anahtarı silin.']);
        }

        $abilities = $request->string('access')->toString() === 'write'
            ? [PersonalAccessToken::READ, PersonalAccessToken::WRITE]
            : [PersonalAccessToken::READ];
        $expires = $request->string('expires')->toString();

        $created = $user->createToken(
            $request->string('name')->toString(),
            $abilities,
            $expires === 'never' ? null : now()->addDays((int) $expires),
        );

        /** @var PersonalAccessToken $token */
        $token = $created->accessToken;

        ApiTokenCreatedEvent::dispatch($user, $token);

        // Düz metin yalnız bu yanıtta (bir kez) döner.
        Inertia::flash('apiToken', $created->plainTextToken);

        return back()->with('toast', ['type' => 'success', 'message' => 'API anahtarı oluşturuldu. Şimdi kopyalayın; bir daha gösterilmez.']);
    }

    public function destroy(Request $request, string $token): RedirectResponse
    {
        $user = $this->user($request);

        /** @var PersonalAccessToken $model */
        $model = $user->tokens()->whereKey($token)->firstOrFail();
        $name = $model->name;

        $model->delete();

        ApiTokenRevokedEvent::dispatch($user, $name);

        return back()->with('toast', ['type' => 'success', 'message' => 'API anahtarı silindi; bu anahtarla yapılan istekler artık reddedilir.']);
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
