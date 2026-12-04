<?php

declare(strict_types=1);

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\Equipment\CatalogController;
use App\Http\Controllers\Api\Equipment\EquipmentController;
use App\Http\Controllers\Api\Members\CustomerRecordsController;
use App\Http\Controllers\Api\Members\CustomersController;
use App\Http\Controllers\Api\Service\ServiceChargesController;
use App\Http\Controllers\Api\Service\ServiceDocumentsController;
use App\Http\Controllers\Api\Service\ServiceRecordsController;
use App\Http\Controllers\Api\Settings\GeneralSettingsController;
use App\Http\Controllers\Api\Settings\ServiceDefinitionsController;
use App\Http\Controllers\Api\Settings\TeamController;
use App\Http\Controllers\Api\Tools\Definitions\CityController;
use App\Http\Controllers\Api\Tools\Definitions\CountryController;
use App\Http\Controllers\Api\Tools\Definitions\CurrencyController;
use App\Http\Controllers\Api\Tools\Definitions\DistrictController;
use App\Http\Controllers\Api\Tools\Definitions\LanguageController;
use App\Http\Controllers\Api\Tools\Definitions\TaxController;
use App\Http\Controllers\Api\Tools\SystemToolsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API (/api/v1)
|--------------------------------------------------------------------------
|
| Önek `/api/v1`, ad öneki `api.`; ara katmanlar bootstrap/app.php'de
| (anahtar, istek sınırı, izin, kapsam). Kural: rota adı `api.{x}` ise
| panelin `panel.{x}` izni gerekir; bu yüzden adlar panel rotalarıyla
| birebir aynıdır. Panelde form sayfası olan yerlerde (`create`) API'de
| formun seçenekleri döner (`/options`).
|
| Bilerek API'de olmayanlar: sistem güncellemesi, modül açma / kapama,
| yedekleme ayarları, e-posta / parola / oturum / iki adımlı doğrulama
| (yalnız panelden). Ayrıntı: docs/api.md.
|
*/

Route::controller(AccountController::class)->group(function () {
    Route::get('me', 'me')->name('me');
    Route::get('dashboard', 'dashboard')->name('dashboard');
    Route::get('search', 'search')->middleware('throttle:60,1')->name('search');

    Route::get('profile', 'profile')->name('profile.edit');
    Route::patch('profile', 'updateProfile')->name('profile.update');
    Route::get('profile/notifications', 'notifications')->name('profile.notifications');
    Route::patch('profile/notifications/{notification}/read', 'readNotification')->name('profile.notifications.read');
});

// Servis kayıtları.
Route::controller(ServiceRecordsController::class)->prefix('service')->name('service.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/options', 'options')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('/{record}', 'show')->name('show');
    Route::get('/{record}/history', 'history')->name('history');
    Route::patch('/{record}', 'update')->name('update');
    Route::patch('/{record}/status', 'status')->name('status');
    Route::post('/{record}/start', 'start')->name('start');
    Route::post('/{record}/deliver', 'deliver')->name('deliver');
    Route::post('/{record}/cancel', 'cancel')->name('cancel');
    Route::post('/{record}/notes', 'note')->name('notes.store');
    Route::post('/{record}/diagnosis', 'diagnose')->name('diagnosis.store');
});

Route::controller(ServiceDocumentsController::class)->prefix('service/{record}')->name('service.')->group(function () {
    Route::post('/photos', 'storePhotos')->middleware('throttle:30,1')->name('photos.store');
    Route::delete('/photos/{photo}', 'destroyPhoto')->name('photos.destroy');
    Route::get('/receipt/{type}', 'receipt')->whereIn('type', ['intake', 'delivery'])->name('receipt');
    Route::post('/email', 'email')->middleware('throttle:20,1')->name('email');
});

Route::scopeBindings()->controller(ServiceChargesController::class)->prefix('service/{record}')->name('service.')->group(function () {
    Route::post('/items', 'storeItem')->name('items.store');
    Route::put('/items/{item}', 'updateItem')->name('items.update');
    Route::delete('/items/{item}', 'destroyItem')->name('items.destroy');
    Route::post('/payments', 'storePayment')->name('payments.store');
    Route::delete('/payments/{payment}', 'destroyPayment')->name('payments.destroy');
});

// Cihazlar ve katalog (kategoriler, markalar, aksesuarlar).
Route::controller(CatalogController::class)->prefix('equipment')->name('equipment.')->group(function () {
    Route::get('/categories', 'categories')->name('categories.index');
    Route::post('/categories', 'storeCategory')->name('categories.store');
    Route::put('/categories/{category}', 'updateCategory')->name('categories.update');
    Route::delete('/categories/{category}', 'destroyCategory')->name('categories.destroy');

    Route::get('/brands', 'brands')->name('brands.index');
    Route::post('/brands', 'storeBrand')->name('brands.store');
    Route::put('/brands/{brand}', 'updateBrand')->name('brands.update');
    Route::delete('/brands/{brand}', 'destroyBrand')->name('brands.destroy');

    Route::get('/accessories', 'accessories')->name('accessories.index');
    Route::post('/accessories', 'storeAccessory')->name('accessories.store');
    Route::put('/accessories/{accessory}', 'updateAccessory')->name('accessories.update');
    Route::delete('/accessories/{accessory}', 'destroyAccessory')->name('accessories.destroy');
});

Route::controller(EquipmentController::class)->prefix('equipment')->name('equipment.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/options', 'options')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('/{equipment}', 'show')->name('show');
    Route::put('/{equipment}', 'update')->name('update');
    Route::delete('/{equipment}', 'destroy')->name('destroy');
});

// Müşteriler.
Route::controller(CustomersController::class)->prefix('members')->name('members.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/options', 'options')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('/{user}', 'show')->name('show');
    Route::put('/{user}', 'update')->name('update');
    Route::patch('/{user}/status', 'updateStatus')->name('status');
    Route::post('/{user}/access', 'grantAccess')->middleware('throttle:20,1')->name('access.grant');
    Route::delete('/{user}/access', 'revokeAccess')->name('access.revoke');
    Route::post('/{user}/anonymize', 'anonymize')->name('anonymize');
    Route::post('/{user}/email/verify', 'verifyEmail')->name('email.verify');
    Route::post('/{user}/email/change', 'requestEmailChange')->name('email.change');
});

Route::controller(CustomerRecordsController::class)->prefix('members/{user}')->name('members.')->group(function () {
    Route::post('/contacts', 'storeContact')->name('contacts.store');
    Route::put('/contacts/{contact}', 'updateContact')->name('contacts.update');
    Route::delete('/contacts/{contact}', 'destroyContact')->name('contacts.destroy');
    Route::get('/statement', 'statement')->middleware('throttle:30,1')->name('statement.download');
    Route::post('/statement/email', 'emailStatement')->middleware('throttle:20,1')->name('statement.email');
});

// Sistem Araçları ve Tanımlamalar.
Route::prefix('tools')->name('tools.')->group(function () {
    Route::controller(SystemToolsController::class)->group(function () {
        Route::get('activity', 'activity')->name('activity');
        Route::post('cache/clear/{type}', 'clearCache')->name('cache.clear');
    });

    Route::prefix('definitions')->name('definitions.')->group(function () {
        $definition = function (string $prefix, string $controller, string $parameter): void {
            Route::controller($controller)->prefix($prefix)->group(function () use ($parameter) {
                Route::get('/', 'index')->name('index');
                Route::get('/deleted', 'deleted')->name('deleted');
                Route::post('/', 'store')->name('store');
                Route::put("/{{$parameter}}", 'update')->name('update');
                Route::patch("/{{$parameter}}/status", 'status')->name('status');
                Route::delete("/{{$parameter}}", 'destroy')->name('destroy');
                Route::patch("/deleted/{{$parameter}}", 'restore')->name('restore');
                Route::delete("/deleted/{{$parameter}}", 'forceDelete')->name('force-delete');
            });
        };

        Route::name('languages.')->group(fn () => $definition('languages', LanguageController::class, 'language'));
        Route::name('currencies.')->group(fn () => $definition('currencies', CurrencyController::class, 'currency'));
        Route::name('countries.')->group(fn () => $definition('countries', CountryController::class, 'country'));
        Route::name('taxes.')->group(fn () => $definition('taxes', TaxController::class, 'tax'));

        Route::scopeBindings()->controller(CityController::class)->prefix('countries/{country:slug}/cities')->name('countries.cities.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/deleted', 'deleted')->name('deleted');
            Route::post('/', 'store')->name('store');
            Route::put('/{city:code}', 'update')->name('update');
            Route::patch('/{city:code}/status', 'status')->name('status');
            Route::delete('/{city:code}', 'destroy')->name('destroy');
            Route::patch('/deleted/{city}', 'restore')->name('restore');
            Route::delete('/deleted/{city}', 'forceDelete')->name('force-delete');
        });

        Route::scopeBindings()->controller(DistrictController::class)->prefix('countries/{country:slug}/cities/{city:code}/districts')->name('countries.cities.districts.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/deleted', 'deleted')->name('deleted');
            Route::post('/', 'store')->name('store');
            Route::put('/{district}', 'update')->name('update');
            Route::patch('/{district}/status', 'status')->name('status');
            Route::delete('/{district}', 'destroy')->name('destroy');
            Route::patch('/deleted/{district}', 'restore')->name('restore');
            Route::delete('/deleted/{district}', 'forceDelete')->name('force-delete');
        });
    });
});

Route::prefix('settings')->name('settings.')->group(function () {
    // Servis Tanımları.
    Route::controller(ServiceDefinitionsController::class)->prefix('service')->name('service.')->group(function () {
        Route::get('/settings', 'settings')->name('settings.edit');
        Route::put('/settings', 'updateSettings')->name('settings.update');

        Route::get('/fields', 'fields')->name('fields.index');
        Route::post('/fields', 'storeField')->name('fields.store');
        Route::put('/fields/{field}', 'updateField')->name('fields.update');
        Route::delete('/fields/{field}', 'destroyField')->name('fields.destroy');

        foreach (['faults' => 'fault', 'damages' => 'damage'] as $prefix => $kind) {
            Route::get("/{$prefix}", 'faults')->defaults('kind', $kind)->name("{$prefix}.index");
            Route::post("/{$prefix}", 'storeFault')->defaults('kind', $kind)->name("{$prefix}.store");
            Route::put("/{$prefix}/{definition}", 'updateFault')->defaults('kind', $kind)->name("{$prefix}.update");
            Route::delete("/{$prefix}/{definition}", 'destroyFault')->defaults('kind', $kind)->name("{$prefix}.destroy");
        }

        Route::get('/statuses', 'statuses')->name('statuses.index');
        Route::post('/statuses', 'storeStatus')->name('statuses.store');
        Route::put('/statuses/{status}', 'updateStatus')->name('statuses.update');
        Route::delete('/statuses/{status}', 'destroyStatus')->name('statuses.destroy');
    });

    // Genel Ayarlar (yedekleme ayarları yalnız panelden).
    Route::controller(GeneralSettingsController::class)->prefix('general')->name('general.')->group(function () {
        Route::get('/', 'general')->name('edit');
        Route::post('/', 'updateGeneral')->name('update');
        Route::post('/asset', 'uploadAsset')->name('asset.upload');
        Route::delete('/asset', 'destroyAsset')->name('asset.destroy');

        Route::get('/business', 'business')->name('business.edit');
        Route::put('/business', 'updateBusiness')->name('business.update');

        Route::get('/notifications', 'notifications')->name('notifications.edit');
        Route::put('/notifications', 'updateNotifications')->name('notifications.update');

        Route::get('/integrations', 'integrations')->name('integrations.index');
        Route::put('/integrations/{integration}', 'updateIntegration')->where('integration', '[a-z0-9_-]+')->name('integrations.update');
        Route::patch('/integrations/{integration}/status', 'integrationStatus')->where('integration', '[a-z0-9_-]+')->name('integrations.status');
        Route::post('/integrations/{integration}/test', 'testIntegration')->where('integration', '[a-z0-9_-]+')->middleware('throttle:10,1')->name('integrations.test');
    });

    // Kullanıcılar, görevler, izinler.
    Route::controller(TeamController::class)->group(function () {
        Route::prefix('users')->name('users.')->group(function () {
            Route::get('/', 'users')->name('index');
            Route::get('/options', 'userOptions')->name('create');
            Route::post('/', 'storeUser')->name('store');
            Route::get('/{user}', 'showUser')->name('show');
            Route::post('/{user}/email/verify', 'verifyUserEmail')->name('email.verify');
            Route::post('/{user}/email/change', 'changeUserEmail')->name('email.change');
            Route::patch('/{user}/status', 'updateUserStatus')->name('status');
            Route::patch('/{user}/role', 'updateUserRole')->name('role');
        });

        Route::prefix('roles')->name('roles.')->group(function () {
            Route::get('/', 'roles')->name('index');
            Route::get('/options', 'roleOptions')->name('create');
            Route::post('/', 'storeRole')->name('store');
            Route::get('/{role}', 'showRole')->name('show');
            Route::patch('/{role}', 'updateRole')->name('update');
            Route::delete('/{role}', 'destroyRole')->name('destroy');
        });

        Route::prefix('permissions')->name('permissions.')->group(function () {
            Route::get('/', 'permissions')->name('index');
            Route::get('/deleted', 'deletedPermissions')->name('deleted');
            Route::post('/', 'storePermission')->name('store');
            Route::get('/discover', 'discoverPermissions')->name('discover');
            Route::post('/discover', 'bulkStorePermissions')->name('bulk-store');
            Route::put('/{permission}', 'updatePermission')->name('update');
            Route::delete('/{permission}', 'destroyPermission')->name('destroy');
            Route::patch('/deleted/{permission}', 'restorePermission')->name('restore');
            Route::delete('/deleted/{permission}', 'forceDeletePermission')->name('force-delete');
        });
    });
});

// Modüller API rotalarını buraya ekler; ara katmanları ve `api.` ad önekini
// miras alırlar. Rota adı `api.{x}` → panel izni `panel.{x}`.
hooks()->do('api.routes.register');
