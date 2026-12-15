<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Members;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Panel\Members\ChangeMemberEmailRequest;
use App\Http\Requests\Panel\Members\SaveMemberRequest;
use App\Http\Requests\Panel\Members\UpdateMemberStatusRequest;
use App\Http\Resources\Panel\Equipment\EquipmentResource;
use App\Http\Resources\Panel\Members\MemberResource;
use App\Http\Resources\Panel\Service\ServiceRecordResource;
use App\Http\Resources\Panel\Tools\Activity\ActivityResource;
use App\Models\User;
use App\Services\Panel\Members\CustomerAnonymizer;
use App\Services\Panel\Members\MemberService;
use App\Support\CustomFields\CustomFieldRegistry;
use App\Support\CustomFields\CustomFields;
use App\Support\Options\FormOptions;
use App\Support\Registry\ExtensionRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Müşteriler. Müşteri = müşteri kullanıcısı (`member`, adresteki `{user}`) ve
 * ona bağlı müşteri kartı (`account`: tür, unvan, adres, cihazlar, servisler).
 */
class CustomersController extends ApiController
{
    public function __construct(private readonly MemberService $service) {}

    /** Liste. Süzgeçler: `q`, `type` (individual | corporate), `access` (üyeliği açık olanlar: "1"). */
    public function index(Request $request, ExtensionRegistry $extensions): JsonResponse
    {
        $filters = [
            'q' => $request->string('q')->toString(),
            'type' => $request->string('type')->toString(),
            'access' => $request->string('access')->toString(),
        ];

        $extend = $extensions->altersList('customer', $request)
            ? fn ($query) => $extensions->applyList('customer', $query, $request)
            : null;
        $users = $this->service->paginate($filters, $extend);

        return $this->paginated($users, MemberResource::class, $request, [
            'filters' => $filters,
            'counts' => $this->service->tabCounts($extend),
            'extensions' => $extensions->rowsFor('customer', $users->items(), $request->user(), fn (User $user) => $user->account),
        ]);
    }

    /** Müşteri formunun seçenekleri. `city_id` verilirse o ilin ilçeleri de gelir. */
    public function options(Request $request): JsonResponse
    {
        return $this->data([
            'types' => FormOptions::customerTypes(),
            'cities' => FormOptions::cities(),
            'districts' => FormOptions::districts($request->string('city_id')->toString() ?: null),
            'custom_fields' => CustomFields::formFields(CustomFieldRegistry::CUSTOMER),
            'extensions' => (object) hooks()->apply('customer.form.values', [], null),
        ]);
    }

    public function store(SaveMemberRequest $request): JsonResponse
    {
        $user = $this->service->create($request->validated(), $this->causer($request));

        return $this->done(
            $user->hasAppAccess() ? 'Müşteri kaydedildi; üyelik daveti e-postayla gönderildi.' : 'Müşteri kaydedildi.',
            $this->detail($user, $request),
            201,
        );
    }

    /** Müşteri kartı: bilgiler, yetkililer, cihazlar, son 50 servis, özel alanlar, işlem geçmişi. */
    public function show(Request $request, User $user): JsonResponse
    {
        $this->ensureMember($user);

        return $this->data($this->detail($user, $request));
    }

    public function update(SaveMemberRequest $request, User $user): JsonResponse
    {
        $this->ensureMember($user);

        $this->service->update($user, $request->validated(), $this->causer($request));

        return $this->done('Müşteri güncellendi.', $this->detail($user->refresh(), $request));
    }

    public function updateStatus(UpdateMemberStatusRequest $request, User $user): JsonResponse
    {
        $this->ensureMember($user);

        $this->service->updateStatus($user, $this->causer($request), UserStatus::from((string) $request->validated('status')));

        return $this->done(__('Üye durumu güncellendi.'), MemberResource::make($user->refresh())->resolve($request));
    }

    /** Üyeliği açar: müşteriye parola belirleme daveti gider. */
    public function grantAccess(Request $request, User $user): JsonResponse
    {
        $this->ensureMember($user);

        $this->service->grantAccess($user, $this->causer($request));

        return $this->done('Üyelik açıldı; müşteriye parolasını belirlemesi için davet e-postası gönderildi.');
    }

    public function revokeAccess(Request $request, User $user): JsonResponse
    {
        $this->ensureMember($user);

        $this->service->revokeAccess($user, $this->causer($request));

        return $this->done('Üyelik kapatıldı. Müşteri kaydı ve servis geçmişi duruyor.');
    }

    /** KVKK silme talebi: kişisel veriler silinir, servis kayıtları anonim kalır. Geri alınamaz. */
    public function anonymize(Request $request, User $user, CustomerAnonymizer $anonymizer): JsonResponse
    {
        $this->ensureMember($user);

        $anonymizer->anonymize($user, $this->causer($request));

        return $this->done('Müşterinin kişisel verileri silindi; servis kayıtları anonim olarak kaldı.');
    }

    public function verifyEmail(Request $request, User $user): JsonResponse
    {
        $this->ensureMember($user);

        $this->service->verifyEmail($user, $this->causer($request));

        return $this->done(__('E-posta adresi onaylandı.'));
    }

    /** E-posta değişikliği: yeni adrese onay bağlantısı gider; onaylanınca değişir. */
    public function requestEmailChange(ChangeMemberEmailRequest $request, User $user): JsonResponse
    {
        $this->ensureMember($user);

        $this->service->requestEmailChange($user, $this->causer($request), (string) $request->validated('email'));

        return $this->done(__('E-posta değişikliği onay bağlantısı gönderildi.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function detail(User $user, Request $request): array
    {
        $user->load(['account.address.city:id,name', 'account.address.district:id,name', 'account.contacts']);
        $account = $user->account;

        return [
            ...MemberResource::make($user)->resolve($request),
            'equipment' => $account === null ? [] : $this->collection(EquipmentResource::class,
                $account->equipment()->with(['category.parent:id,name', 'brand:id,name'])->withCount('serviceRecords')->latest()->get(), $request),
            'service_records' => $account === null ? [] : $this->collection(ServiceRecordResource::class,
                $account->serviceRecords()->with(['status', 'cargoDelivery:id,service_record_id', 'equipment.brand:id,name', 'equipment.category:id,name'])->latest('received_at')->limit(50)->get(), $request),
            'custom_fields' => (object) ($account === null ? [] : CustomFields::values(CustomFieldRegistry::CUSTOMER, $account->id)),
            'custom_fields_display' => $account === null ? [] : CustomFields::display(CustomFieldRegistry::CUSTOMER, $account->id),
            'activities' => $this->collection(ActivityResource::class, $this->service->activities($user), $request),
            'extensions' => $account === null ? [] : app(ExtensionRegistry::class)->detailFor('customer', $account, $request),
        ];
    }

    private function ensureMember(User $user): void
    {
        abort_unless($user->user_type === UserType::Member, 404);
    }
}
