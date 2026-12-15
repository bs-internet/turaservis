<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel\Members;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Members\ChangeMemberEmailRequest;
use App\Http\Requests\Panel\Members\SaveMemberRequest;
use App\Http\Requests\Panel\Members\UpdateMemberStatusRequest;
use App\Http\Resources\PaginatedResource;
use App\Http\Resources\Panel\Equipment\EquipmentResource;
use App\Http\Resources\Panel\Members\MemberResource;
use App\Http\Resources\Panel\Members\MemberSessionResource;
use App\Http\Resources\Panel\Service\ServiceRecordResource;
use App\Http\Resources\Panel\Tools\Activity\ActivityResource;
use App\Models\User;
use App\Services\Panel\Members\CustomerAnonymizer;
use App\Services\Panel\Members\MemberService;
use App\Support\CustomFields\CustomFieldRegistry;
use App\Support\CustomFields\CustomFields;
use App\Support\Options\FormOptions;
use App\Support\Registry\ExtensionRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MembersController extends Controller
{
    /**
     * Müşteriler. Üyeler altyapısı (member kullanıcı + hesap) müşteri kartı
     * olarak kullanılır; üye alanına giriş (üyelik) müşteri başına açılır.
     */
    public function index(Request $request, MemberService $service, ExtensionRegistry $extensions): Response
    {
        $filters = [
            'q' => $request->string('q')->toString(),
            'type' => $request->string('type')->toString(),
            'access' => $request->string('access')->toString(),
        ];

        // Müşteri (Account) üzerinden daraltılır; modül daraltması yoksa hesapsız üyeler de listelenir.
        $extend = $extensions->altersList('customer', $request)
            ? fn ($query) => $extensions->applyList('customer', $query, $request)
            : null;
        $users = $service->paginate($filters, $extend);
        $rowExtensions = $extensions->rowsFor('customer', $users->items(), $request->user(), fn (User $user) => $user->account);

        return Inertia::render('panel/members/index', [
            'users' => PaginatedResource::make($users, MemberResource::class, $request),
            'filters' => $filters,
            'extensions' => $extensions->listMeta('customer', $request),
            'rowExtensions' => $rowExtensions,
            'types' => FormOptions::customerTypes(),
            // Servisler'deki durum sekmeleri gibi: Tümü / türler / Üyeliği açık.
            'tabCounts' => $service->tabCounts($extend),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('panel/members/form', [
            // Modül alanlarının başlangıç değerleri (customer.form.values).
            'formExtensions' => (object) hooks()->apply('customer.form.values', [], null),
            'customFields' => CustomFields::formFields(CustomFieldRegistry::CUSTOMER),
            'customFieldValues' => (object) [],
            'user' => null,
            ...$this->formOptions($request->string('city_id')->toString() ?: null),
        ]);
    }

    public function store(SaveMemberRequest $request, MemberService $service): RedirectResponse
    {
        /** @var User $causer */
        $causer = $request->user();

        $user = $service->create($request->validated(), $causer);

        return to_route('panel.members.show', $user)
            ->with('toast', [
                'type' => 'success',
                'message' => $user->hasAppAccess()
                    ? 'Müşteri kaydedildi; üyelik daveti e-postayla gönderildi.'
                    : 'Müşteri kaydedildi.',
            ]);
    }

    public function show(Request $request, User $user, MemberService $service, ExtensionRegistry $extensions): Response
    {
        $this->ensureMember($user);

        $user->load(['account.address.city:id,name', 'account.address.district:id,name', 'account.contacts']);
        $account = $user->account;

        return Inertia::render('panel/members/show', [
            'user' => MemberResource::make($user),
            'equipment' => EquipmentResource::collection($account === null ? collect() :
                $account->equipment()->with(['category.parent:id,name', 'brand:id,name'])->withCount('serviceRecords')->latest()->get(),
            ),
            'serviceRecords' => ServiceRecordResource::collection($account === null ? collect() :
                $account->serviceRecords()->with(['status', 'cargoDelivery:id,service_record_id', 'equipment.brand:id,name', 'equipment.category:id,name'])->latest('received_at')->limit(50)->get(),
            ),
            'activities' => ActivityResource::collection($service->activities($user)),
            'customFields' => $account === null ? [] : CustomFields::display(CustomFieldRegistry::CUSTOMER, $account->id),
            'sessions' => MemberSessionResource::collection($service->authentications($user)),
            // Modüllerin müşteri kartı sekmelerine verdiği veri.
            'extensions' => $account === null ? [] : $extensions->detailFor('customer', $account, $request),
        ]);
    }

    public function edit(Request $request, User $user): Response|RedirectResponse
    {
        $this->ensureMember($user);

        $user->load(['account.address.city:id,name', 'account.address.district:id,name', 'account.contacts']);

        if ($user->account?->isAnonymized()) {
            return to_route('panel.members.show', $user)
                ->with('toast', ['type' => 'warning', 'message' => 'Bu müşterinin kişisel verileri silinmiş (KVKK); kart değiştirilemez.']);
        }

        return Inertia::render('panel/members/form', [
            'formExtensions' => (object) hooks()->apply('customer.form.values', [], $user),
            'customFields' => CustomFields::formFields(CustomFieldRegistry::CUSTOMER),
            'customFieldValues' => (object) ($user->account === null ? [] : CustomFields::values(CustomFieldRegistry::CUSTOMER, $user->account->id)),
            'user' => MemberResource::make($user),
            ...$this->formOptions($request->string('city_id')->toString() ?: $user->account?->address?->city_id),
        ]);
    }

    public function update(SaveMemberRequest $request, User $user, MemberService $service): RedirectResponse
    {
        $this->ensureMember($user);

        /** @var User $causer */
        $causer = $request->user();

        $service->update($user, $request->validated(), $causer);

        return to_route('panel.members.show', $user)
            ->with('toast', ['type' => 'success', 'message' => 'Müşteri güncellendi.']);
    }

    public function grantAccess(Request $request, User $user, MemberService $service): RedirectResponse
    {
        $this->ensureMember($user);

        /** @var User $causer */
        $causer = $request->user();

        $service->grantAccess($user, $causer);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Üyelik açıldı; müşteriye parolasını belirlemesi için davet e-postası gönderildi.',
        ]);
    }

    /**
     * KVKK silme talebi: kişisel veriler silinir, servis kayıtları anonim kalır.
     */
    public function anonymize(Request $request, User $user, CustomerAnonymizer $anonymizer): RedirectResponse
    {
        $this->ensureMember($user);

        /** @var User $causer */
        $causer = $request->user();

        $anonymizer->anonymize($user, $causer);

        return back()->with('toast', ['type' => 'success', 'message' => 'Müşterinin kişisel verileri silindi; servis kayıtları anonim olarak kaldı.']);
    }

    public function revokeAccess(Request $request, User $user, MemberService $service): RedirectResponse
    {
        $this->ensureMember($user);

        /** @var User $causer */
        $causer = $request->user();

        $service->revokeAccess($user, $causer);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Üyelik kapatıldı. Müşteri kaydı ve servis geçmişi duruyor.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(?string $cityId): array
    {
        return [
            'types' => FormOptions::customerTypes(),
            'cities' => FormOptions::cities(),
            // İl değişince yalnız bu prop yeniden istenir (partial reload).
            'districts' => FormOptions::districts($cityId),
        ];
    }

    public function verifyEmail(Request $request, User $user, MemberService $service): RedirectResponse
    {
        $this->ensureMember($user);

        /** @var User $causer */
        $causer = $request->user();

        $service->verifyEmail($user, $causer);

        return back()->with('toast', [
            'type' => 'success',
            'message' => __('E-posta adresi onaylandı.'),
        ]);
    }

    public function requestEmailChange(ChangeMemberEmailRequest $request, User $user, MemberService $service): RedirectResponse
    {
        $this->ensureMember($user);

        /** @var User $causer */
        $causer = $request->user();

        $service->requestEmailChange($user, $causer, (string) $request->validated('email'));

        return back()->with('toast', [
            'type' => 'success',
            'message' => __('E-posta değişikliği onay bağlantısı gönderildi.'),
        ]);
    }

    public function confirmEmailChange(Request $request, User $user, MemberService $service): RedirectResponse
    {
        $this->ensureMember($user);

        $email = $request->string('email')->toString();

        if ($email === '' || User::query()->where('email', $email)->where('id', '!=', $user->id)->exists()) {
            return redirect()->route('login')->with('toast', [
                'type' => 'error',
                'message' => __('E-posta değişikliği bağlantısı artık geçerli değil.'),
            ]);
        }

        $service->confirmEmailChange($user, $email);

        return redirect()->route('login')->with('toast', [
            'type' => 'success',
            'message' => __('E-posta adresiniz değiştirildi. Yeni adresinizle giriş yapabilirsiniz.'),
        ]);
    }

    public function acceptWelcome(Request $request, User $user, MemberService $service): RedirectResponse
    {
        $this->ensureMember($user);

        $email = $request->string('email')->toString();
        $token = $request->string('token')->toString();

        if ($email === '' || $token === '' || $email !== $user->email) {
            return redirect()->route('login')->with('toast', [
                'type' => 'error',
                'message' => __('Hoş geldin bağlantısı artık geçerli değil.'),
            ]);
        }

        $service->acceptWelcome($user);

        return redirect()->route('password.reset', [
            'token' => $token,
            'email' => $email,
        ]);
    }

    public function updateStatus(UpdateMemberStatusRequest $request, User $user, MemberService $service): RedirectResponse
    {
        $this->ensureMember($user);

        /** @var User $causer */
        $causer = $request->user();

        $service->updateStatus(
            $user,
            $causer,
            UserStatus::from((string) $request->validated('status')),
        );

        return back()->with('toast', [
            'type' => 'success',
            'message' => __('Üye durumu güncellendi.'),
        ]);
    }

    private function ensureMember(User $user): void
    {
        abort_unless($user->user_type === UserType::Member, 404);
    }
}
