<?php

declare(strict_types=1);

use App\Models\Account;
use App\Models\Equipment;
use App\Models\Media;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Services\Account\AccountProvisioner;
use App\Services\Panel\Service\ServicePhotoService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    Notification::fake();
    Storage::fake('private');
    $this->withoutVite();
    $this->admin = User::factory()->admin()->create();
});

function photoRecord(User $admin): ServiceRecord
{
    $member = User::factory()->member()->create();
    /** @var Account $account */
    $account = app(AccountProvisioner::class)->ensureForUser($member);
    $equipment = Equipment::factory()->create(['account_id' => $account->id]);

    test()->actingAs($admin)
        ->post(route('panel.service.store'), ['equipment_id' => $equipment->id, 'complaint' => 'Arıza'])
        ->assertSessionHasNoErrors();

    return ServiceRecord::query()->latest('received_at')->latest('number')->firstOrFail();
}

test('photos are stored privately in the customer folder and listed with signed links', function () {
    $record = photoRecord($this->admin);

    $this->post(route('panel.service.photos.store', $record), [
        'photos' => [UploadedFile::fake()->image('on.jpg'), UploadedFile::fake()->image('arka.png')],
    ])->assertSessionHas('toast.type', 'success');

    $photos = $record->media()->where('collection', ServiceRecord::PHOTOS)->get();
    expect($photos)->toHaveCount(2)
        ->and($photos->first()->disk)->toBe('private')
        ->and($photos->first()->path)->toStartWith($record->customer->code.'/');

    Storage::disk('private')->assertExists($photos->first()->path);

    $this->get(route('panel.service.show', $record))
        ->assertInertia(fn (Assert $page) => $page
            ->has('photos', 2)
            ->where('photos.0.name', 'on.jpg')
            ->where('photos.0.url', fn (?string $url) => $url !== null && $url !== '')
        );

    expect(Activity::query()->where('event', 'photos_added')->where('subject_id', $record->id)->exists())->toBeTrue();
});

test('only images are accepted', function () {
    $record = photoRecord($this->admin);

    $this->post(route('panel.service.photos.store', $record), [
        'photos' => [UploadedFile::fake()->create('belge.pdf', 10, 'application/pdf')],
    ])->assertSessionHasErrors('photos.0');
});

test('a photo is deleted with its file, and photos of another record cannot be deleted', function () {
    $record = photoRecord($this->admin);
    $other = photoRecord($this->admin);

    $this->post(route('panel.service.photos.store', $record), ['photos' => [UploadedFile::fake()->image('a.jpg')]]);
    $this->post(route('panel.service.photos.store', $other), ['photos' => [UploadedFile::fake()->image('b.jpg')]]);

    /** @var Media $photo */
    $photo = $record->media()->firstOrFail();
    /** @var Media $foreign */
    $foreign = $other->media()->firstOrFail();

    $this->delete(route('panel.service.photos.destroy', [$record, $foreign]))->assertSessionHas('toast.type', 'warning');
    expect(Media::query()->whereKey($foreign->id)->exists())->toBeTrue();

    $this->delete(route('panel.service.photos.destroy', [$record, $photo]))->assertSessionHas('toast.type', 'success');
    expect(Media::query()->whereKey($photo->id)->exists())->toBeFalse();
    Storage::disk('private')->assertMissing($photo->path);
});

test('a record holds at most the photo limit', function () {
    $record = photoRecord($this->admin);

    foreach (range(1, ServicePhotoService::LIMIT) as $i) {
        $record->media()->create(['disk' => 'private', 'path' => "x/{$i}.jpg", 'original_name' => "{$i}.jpg", 'collection' => ServiceRecord::PHOTOS, 'sort_order' => $i]);
    }

    $this->post(route('panel.service.photos.store', $record), ['photos' => [UploadedFile::fake()->image('fazla.jpg')]])
        ->assertSessionHas('toast.type', 'warning');
});
