<?php

declare(strict_types=1);

use App\Http\Controllers\Panel\DashboardController;
use App\Http\Controllers\Panel\Equipment\AccessoriesController;
use App\Http\Controllers\Panel\Equipment\BrandsController;
use App\Http\Controllers\Panel\Equipment\CategoriesController;
use App\Http\Controllers\Panel\Equipment\EquipmentController;
use App\Http\Controllers\Panel\Equipment\QuickCatalogController;
use App\Http\Controllers\Panel\Members\CustomerContactsController;
use App\Http\Controllers\Panel\Members\CustomerStatementController;
use App\Http\Controllers\Panel\Members\MembersController;
use App\Http\Controllers\Panel\OverviewController;
use App\Http\Controllers\Panel\Profile\ApiTokensController;
use App\Http\Controllers\Panel\Profile\NotificationsController;
use App\Http\Controllers\Panel\Profile\PreferencesController;
use App\Http\Controllers\Panel\Profile\ProfileController;
use App\Http\Controllers\Panel\Profile\SecurityController;
use App\Http\Controllers\Panel\Profile\SessionsController;
use App\Http\Controllers\Panel\SearchController;
use App\Http\Controllers\Panel\Service\ServiceChargesController;
use App\Http\Controllers\Panel\Service\ServicePhotosController;
use App\Http\Controllers\Panel\Service\ServiceReceiptsController;
use App\Http\Controllers\Panel\Service\ServiceRecordsController;
use App\Http\Controllers\Panel\Settings\General\BackupSettingsController;
use App\Http\Controllers\Panel\Settings\General\BusinessSettingsController;
use App\Http\Controllers\Panel\Settings\General\IntegrationsController;
use App\Http\Controllers\Panel\Settings\General\NotificationSettingsController;
use App\Http\Controllers\Panel\Settings\General\SettingsController;
use App\Http\Controllers\Panel\Settings\Modules\ModulesController;
use App\Http\Controllers\Panel\Settings\Permissions\PermissionsController;
use App\Http\Controllers\Panel\Settings\Roles\RolesController;
use App\Http\Controllers\Panel\Settings\Service\CustomFieldsController;
use App\Http\Controllers\Panel\Settings\Service\FaultDefinitionsController;
use App\Http\Controllers\Panel\Settings\Service\ServiceSettingsController;
use App\Http\Controllers\Panel\Settings\Service\ServiceStatusController;
use App\Http\Controllers\Panel\Settings\User\UsersController;
use App\Http\Controllers\Panel\System\UpdateController;
use App\Http\Controllers\Panel\Tools\Activity\ActivityController;
use App\Http\Controllers\Panel\Tools\Cache\CacheController;
use App\Http\Controllers\Panel\Tools\Definitions\CityController;
use App\Http\Controllers\Panel\Tools\Definitions\CountryController;
use App\Http\Controllers\Panel\Tools\Definitions\CurrencyController;
use App\Http\Controllers\Panel\Tools\Definitions\DistrictController;
use App\Http\Controllers\Panel\Tools\Definitions\LanguageController;
use App\Http\Controllers\Panel\Tools\Definitions\TaxController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'user_type:admin', 'active_user', 'write_access', 'route_permission', 'record_scope'])->group(function () {

    // Panelden güncellemeyi tamamlama (terminal olmayan sunucu): turaservis:update ile aynı adımlar.
    Route::post('system/update', [UpdateController::class, 'store'])->name('system.update');

    Route::controller(DashboardController::class)->group(function () {
        Route::get('/', 'index')->name('dashboard');
    });

    // Genel arama (üst çubuk / Ctrl+K); sonuçlar kaynak yetkisine göre süzülür.
    Route::get('/search', SearchController::class)->middleware('throttle:60,1')->name('search');

    Route::controller(ServiceRecordsController::class)->prefix('service')->name('service.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        // Kayıt detayı sekmeleri: her sekme kendi sayfası (görünüm sekme şeridi).
        Route::get('/{record}', 'show')->name('show');
        Route::get('/{record}/charges', 'charges')->name('charges');
        Route::get('/{record}/payments', 'payments')->name('payments');
        Route::get('/{record}/notes', 'notes')->name('notes');
        Route::get('/{record}/history', 'history')->name('history');
        Route::patch('/{record}', 'update')->name('update');
        Route::patch('/{record}/status', 'status')->name('status');
        Route::post('/{record}/start', 'start')->name('start');
        Route::post('/{record}/deliver', 'deliver')->name('deliver');
        Route::post('/{record}/cancel', 'cancel')->name('cancel');
        Route::post('/{record}/notes', 'note')->name('notes.store');
        Route::post('/{record}/diagnosis', 'diagnose')->name('diagnosis.store');
    });

    // Yazdırılabilir kabul / teslim fişi.
    Route::controller(ServicePhotosController::class)->prefix('service/{record}/photos')->name('service.photos.')->group(function () {
        Route::post('/', 'store')->middleware('throttle:30,1')->name('store');
        Route::delete('/{photo}', 'destroy')->name('destroy');
    });

    Route::get('service/{record}/receipt/{type}', [ServiceReceiptsController::class, 'show'])
        ->whereIn('type', ['intake', 'delivery'])
        ->name('service.receipt');
    Route::post('service/{record}/email', [ServiceReceiptsController::class, 'email'])
        ->middleware('throttle:20,1')
        ->name('service.email');

    Route::scopeBindings()->controller(ServiceChargesController::class)->prefix('service/{record}')->name('service.')->group(function () {
        Route::post('/items', 'storeItem')->name('items.store');
        Route::put('/items/{item}', 'updateItem')->name('items.update');
        Route::delete('/items/{item}', 'destroyItem')->name('items.destroy');
        Route::post('/payments', 'storePayment')->name('payments.store');
        Route::delete('/payments/{payment}', 'destroyPayment')->name('payments.destroy');
    });

    // Cihazlar → Kategoriler / Markalar.
    Route::controller(CategoriesController::class)->prefix('equipment/categories')->name('equipment.categories.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{category}', 'update')->name('update');
        Route::delete('/{category}', 'destroy')->name('destroy');
    });

    Route::controller(BrandsController::class)->prefix('equipment/brands')->name('equipment.brands.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{brand}', 'update')->name('update');
        Route::delete('/{brand}', 'destroy')->name('destroy');
    });

    // Servis kayıt / cihaz formunda "listede yok, ekle" (JSON; aynı ad varsa o döner).
    Route::controller(QuickCatalogController::class)->prefix('equipment/quick')->name('equipment.quick.')->middleware('throttle:30,1')->group(function () {
        Route::post('/brand', 'brand')->name('brand');
        Route::post('/category', 'category')->name('category');
    });

    Route::controller(AccessoriesController::class)->prefix('equipment/accessories')->name('equipment.accessories.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{accessory}', 'update')->name('update');
        Route::delete('/{accessory}', 'destroy')->name('destroy');
    });

    Route::controller(EquipmentController::class)->prefix('equipment')->name('equipment.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{equipment}', 'show')->name('show');
        Route::get('/{equipment}/edit', 'edit')->name('edit');
        Route::put('/{equipment}', 'update')->name('update');
        Route::delete('/{equipment}', 'destroy')->name('destroy');
    });

    Route::controller(MembersController::class)->prefix('members')->name('members.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::post('/{user}/email/verify', 'verifyEmail')->name('email.verify');
        Route::post('/{user}/email/change', 'requestEmailChange')->name('email.change');
        Route::patch('/{user}/status', 'updateStatus')->name('status');
        Route::post('/{user}/access', 'grantAccess')->middleware('throttle:20,1')->name('access.grant');
        Route::delete('/{user}/access', 'revokeAccess')->name('access.revoke');
        Route::post('/{user}/anonymize', 'anonymize')->name('anonymize');
        Route::get('/{user}', 'show')->name('show');
        Route::get('/{user}/edit', 'edit')->name('edit');
        Route::put('/{user}', 'update')->name('update');
    });

    // Kurumsal müşterinin yetkilileri (müşteri kartındaki yan panel).
    Route::controller(CustomerContactsController::class)->prefix('members/{user}/contacts')->name('members.contacts.')->group(function () {
        Route::post('/', 'store')->name('store');
        Route::put('/{contact}', 'update')->name('update');
        Route::delete('/{contact}', 'destroy')->name('destroy');
    });

    // Müşterinin servis dökümü (PDF): indir ya da e-postayla gönder.
    Route::controller(CustomerStatementController::class)->prefix('members/{user}/statement')->name('members.statement.')->group(function () {
        Route::get('/', 'download')->middleware('throttle:30,1')->name('download');
        Route::post('/email', 'email')->middleware('throttle:20,1')->name('email');
    });

    Route::prefix('tools')->name('tools.')->group(function () {
        // Bölüm giriş sayfaları: alt sayfalar kart olarak (OverviewController).
        Route::get('/', [OverviewController::class, 'tools'])->name('overview');
        Route::get('definitions', [OverviewController::class, 'definitions'])->name('definitions.overview');

        Route::controller(ActivityController::class)->group(function () {
            Route::get('activity', 'index')->name('activity');
        });

        Route::controller(CacheController::class)->group(function () {
            Route::get('cache', 'index')->name('cache');
            Route::post('cache/clear/{type}', 'clear')->name('cache.clear');
        });

        Route::prefix('definitions')->name('definitions.')->group(function () {
            Route::controller(LanguageController::class)->prefix('languages')->name('languages.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/deleted', 'deleted')->name('deleted');
                Route::post('/', 'store')->name('store');
                Route::put('/{language}', 'update')->name('update');
                Route::patch('/{language}/status', 'status')->name('status');
                Route::delete('/{language}', 'destroy')->name('destroy');
                Route::patch('/deleted/{language}', 'restore')->name('restore');
                Route::delete('/deleted/{language}', 'forceDelete')->name('force-delete');
            });

            Route::controller(CurrencyController::class)->prefix('currencies')->name('currencies.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/deleted', 'deleted')->name('deleted');
                Route::post('/', 'store')->name('store');
                Route::put('/{currency}', 'update')->name('update');
                Route::patch('/{currency}/status', 'status')->name('status');
                Route::delete('/{currency}', 'destroy')->name('destroy');
                Route::patch('/deleted/{currency}', 'restore')->name('restore');
                Route::delete('/deleted/{currency}', 'forceDelete')->name('force-delete');
            });

            Route::controller(CountryController::class)->prefix('countries')->name('countries.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/deleted', 'deleted')->name('deleted');
                Route::post('/', 'store')->name('store');
                Route::put('/{country}', 'update')->name('update');
                Route::patch('/{country}/status', 'status')->name('status');
                Route::delete('/{country}', 'destroy')->name('destroy');
                Route::patch('/deleted/{country}', 'restore')->name('restore');
                Route::delete('/deleted/{country}', 'forceDelete')->name('force-delete');
            });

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

            Route::controller(TaxController::class)->prefix('taxes')->name('taxes.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/deleted', 'deleted')->name('deleted');
                Route::post('/', 'store')->name('store');
                Route::put('/{tax}', 'update')->name('update');
                Route::patch('/{tax}/status', 'status')->name('status');
                Route::delete('/{tax}', 'destroy')->name('destroy');
                Route::patch('/deleted/{tax}', 'restore')->name('restore');
                Route::delete('/deleted/{tax}', 'forceDelete')->name('force-delete');
            });
        });

    });

    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('general/overview', [OverviewController::class, 'general'])->name('general.overview');

        // Servis Tanımları: servis akışının ayarları ve tanımları (ileride garanti vb. modüller).
        Route::prefix('service')->name('service.')->group(function () {
            Route::get('/', [OverviewController::class, 'service'])->name('overview');

            Route::controller(ServiceSettingsController::class)->prefix('settings')->name('settings.')->group(function () {
                Route::get('/', 'edit')->name('edit');
                Route::put('/', 'update')->name('update');
            });

            Route::controller(CustomFieldsController::class)->prefix('fields')->name('fields.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::put('/{field}', 'update')->name('update');
                Route::delete('/{field}', 'destroy')->name('destroy');
            });

            // Tanımlı arızalar ve hasarlar aynı denetleyiciden; tür rotada.
            foreach (['faults' => 'fault', 'damages' => 'damage'] as $prefix => $kind) {
                Route::controller(FaultDefinitionsController::class)->prefix($prefix)->name("{$prefix}.")->group(function () use ($kind) {
                    Route::get('/', 'index')->defaults('kind', $kind)->name('index');
                    Route::post('/', 'store')->defaults('kind', $kind)->name('store');
                    Route::put('/{definition}', 'update')->defaults('kind', $kind)->name('update');
                    Route::delete('/{definition}', 'destroy')->defaults('kind', $kind)->name('destroy');
                });
            }

            Route::controller(ServiceStatusController::class)->prefix('statuses')->name('statuses.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::put('/{status}', 'update')->name('update');
                Route::delete('/{status}', 'destroy')->name('destroy');
            });
        });

        Route::controller(SettingsController::class)->prefix('general')->name('general.')->group(function () {
            Route::get('/', 'edit')->name('edit');
            Route::post('/', 'update')->name('update');
            Route::post('/asset', 'uploadAsset')->name('asset.upload');
            Route::delete('/asset', 'destroyAsset')->name('asset.destroy');
        });

        // Genel Ayarlar altındaki ayrı sayfalar.
        Route::controller(BusinessSettingsController::class)->prefix('general/business')->name('general.business.')->group(function () {
            Route::get('/', 'edit')->name('edit');
            Route::put('/', 'update')->name('update');
        });

        Route::controller(NotificationSettingsController::class)->prefix('general/notifications')->name('general.notifications.')->group(function () {
            Route::get('/', 'edit')->name('edit');
            Route::put('/', 'update')->name('update');
        });

        Route::controller(BackupSettingsController::class)->prefix('general/backup')->name('general.backup.')->group(function () {
            Route::get('/', 'edit')->name('edit');
            Route::put('/', 'update')->name('update');
        });

        Route::controller(IntegrationsController::class)->prefix('general/integrations')->name('general.integrations.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::put('/{integration}', 'update')->where('integration', '[a-z0-9_-]+')->name('update');
            Route::patch('/{integration}/status', 'status')->where('integration', '[a-z0-9_-]+')->name('status');
            Route::post('/{integration}/test', 'test')->where('integration', '[a-z0-9_-]+')->middleware('throttle:10,1')->name('test');
        });

        Route::controller(ModulesController::class)->prefix('extensions')->name('extensions.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::patch('/{module}', 'update')->where('module', '[a-z0-9_-]+')->name('update');
        });

        Route::controller(UsersController::class)->prefix('users')->name('users.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/{user}/email/verify', 'verifyEmail')->name('email.verify');
            Route::post('/{user}/email/change', 'requestEmailChange')->name('email.change');
            Route::patch('/{user}/status', 'updateStatus')->name('status');
            Route::patch('/{user}/role', 'updateRole')->name('role');
            Route::get('/{user}', 'show')->name('show');
        });

        Route::controller(PermissionsController::class)->prefix('permissions')->name('permissions.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/deleted', 'deleted')->name('deleted');
            Route::post('/', 'store')->name('store');
            Route::get('/discover', 'discover')->name('discover');
            Route::post('/discover', 'bulkStore')->name('bulk-store');
            Route::put('/{permission}', 'update')->name('update');
            Route::delete('/{permission}', 'destroy')->name('destroy');
            Route::patch('/deleted/{permission}', 'restore')->name('restore');
            Route::delete('/deleted/{permission}', 'forceDelete')->name('force-delete');
        });

        Route::controller(RolesController::class)->prefix('roles')->name('roles.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{role}', 'show')->name('show');
            Route::patch('/{role}', 'update')->name('update');
            Route::delete('/{role}', 'destroy')->name('destroy');
        });
    });

    Route::controller(ProfileController::class)->prefix('profile')->name('profile.')->group(function () {
        Route::get('/', 'edit')->name('edit');
        Route::patch('/', 'update')->name('update');
        Route::put('email', 'updateEmail')->middleware('throttle:6,1')->name('email.update');

        Route::controller(SecurityController::class)->group(function () {
            Route::get('security', 'edit')->name('security');
            Route::put('password', 'update')->middleware('throttle:6,1')->name('password.update');
        });

        Route::controller(NotificationsController::class)->group(function () {
            Route::get('notifications', 'index')->name('notifications');
            Route::patch('notifications/{notification}/read', 'markAsRead')->name('notifications.read');
        });

        Route::controller(SessionsController::class)->group(function () {
            Route::get('sessions', 'index')->name('sessions');
            Route::delete('sessions/{session}', 'destroy')->name('sessions.destroy');
        });

        // REST API ve MCP anahtarları.
        Route::controller(ApiTokensController::class)->prefix('api-tokens')->group(function () {
            Route::get('/', 'index')->name('api-tokens');
            Route::post('/', 'store')->middleware('throttle:10,1')->name('api-tokens.store');
            Route::delete('/{token}', 'destroy')->name('api-tokens.destroy');
        });

        Route::controller(PreferencesController::class)->prefix('appearance')->name('appearance.')->group(function () {
            Route::get('/', 'edit')->name('edit');
            Route::put('/', 'update')->name('update');
        });
    });

    // Modüller buraya panel rotalarını ekler; çekirdeğin tam middleware
    // yığınını ve `panel.` adlandırma önekini otomatik miras alırlar.
    hooks()->do('panel.routes.register');
});
