<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Registry\SearchRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Panelin genel araması (üst çubuktaki büyüteç / Ctrl+K): her kaynak
 * kullanıcının yetkisine göre aranır, gruplu JSON döner.
 */
class SearchController extends Controller
{
    public function __invoke(Request $request, SearchRegistry $search): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'groups' => $search->search(mb_substr($request->string('q')->toString(), 0, 100), $user),
        ]);
    }
}
