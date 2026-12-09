<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Service;

use App\Events\Panel\Service\ServiceDocumentEmailRequestedEvent;
use App\Exceptions\ServiceGuardException;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Panel\Service\SendServiceDocumentRequest;
use App\Http\Requests\Panel\Service\StoreServicePhotosRequest;
use App\Models\Media;
use App\Models\ServiceRecord;
use App\Services\Panel\Service\ServicePhotoService;
use App\Support\Service\ServiceDocument;
use App\Support\Service\ServiceReceiptPdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;

/**
 * Servis kaydının fotoğrafları ve fişleri (kabul / teslim; PDF ya da e-posta).
 */
class ServiceDocumentsController extends ApiController
{
    /** Fotoğraf ekler (multipart, `photos[]`). */
    public function storePhotos(StoreServicePhotosRequest $request, ServiceRecord $record, ServicePhotoService $photos): JsonResponse
    {
        /** @var list<UploadedFile> $files */
        $files = array_values($request->file('photos', []));

        $count = $photos->add($record, $files, $this->causer($request));

        return $this->done("{$count} fotoğraf eklendi.", $photos->list($record), 201);
    }

    public function destroyPhoto(Request $request, ServiceRecord $record, Media $photo, ServicePhotoService $photos): JsonResponse
    {
        $photos->remove($record, $photo, $this->causer($request));

        return $this->done('Fotoğraf silindi.');
    }

    /** Kabul ya da teslim fişi (PDF). */
    public function receipt(ServiceRecord $record, string $type): Response
    {
        if ($type === ServiceDocument::DELIVERY && $record->delivered_at === null) {
            throw new ServiceGuardException('Teslim edilmemiş kaydın teslim fişi basılamaz.');
        }

        return response(ServiceReceiptPdf::output($record, $type), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.ServiceReceiptPdf::filename($record, $type).'"',
        ]);
    }

    /** Fişi (PDF ekli) e-postayla gönderir. */
    public function email(SendServiceDocumentRequest $request, ServiceRecord $record): JsonResponse
    {
        $type = $request->string('type')->toString();

        if ($type === ServiceDocument::DELIVERY && $record->delivered_at === null) {
            throw new ServiceGuardException('Teslim edilmemiş kaydın teslim fişi gönderilemez.');
        }

        $email = $request->string('email')->toString();

        ServiceDocumentEmailRequestedEvent::dispatch($record, $type, $email, $this->causer($request));

        return $this->done("Fiş {$email} adresine gönderildi.");
    }
}
