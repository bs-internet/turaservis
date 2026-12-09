<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel\Service;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Service\StoreServicePhotosRequest;
use App\Models\Media;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Services\Panel\Service\ServicePhotoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

/**
 * Servis kaydının fotoğrafları (Genel sekmesi).
 */
class ServicePhotosController extends Controller
{
    public function store(StoreServicePhotosRequest $request, ServiceRecord $record, ServicePhotoService $photos): RedirectResponse
    {
        /** @var list<UploadedFile> $files */
        $files = array_values($request->file('photos', []));

        $count = $photos->add($record, $files, $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => "{$count} fotoğraf eklendi."]);
    }

    public function destroy(Request $request, ServiceRecord $record, Media $photo, ServicePhotoService $photos): RedirectResponse
    {
        $photos->remove($record, $photo, $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => 'Fotoğraf silindi.']);
    }

    private function causer(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
