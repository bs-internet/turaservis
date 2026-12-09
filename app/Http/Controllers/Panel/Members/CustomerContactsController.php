<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel\Members;

use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Members\SaveCustomerContactRequest;
use App\Models\AccountContact;
use App\Models\User;
use App\Services\Panel\Members\CustomerContactService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Kurumsal müşterinin yetkili kişileri: müşteri kartından, düzenleme
 * sayfasını açmadan eklenir / düzenlenir / silinir.
 */
class CustomerContactsController extends Controller
{
    public function store(SaveCustomerContactRequest $request, User $user, CustomerContactService $contacts): RedirectResponse
    {
        $this->ensureMember($user);

        /** @var User $causer */
        $causer = $request->user();

        $contacts->add($user, $request->validated(), $causer);

        return back()->with('toast', ['type' => 'success', 'message' => 'Yetkili eklendi.']);
    }

    public function update(SaveCustomerContactRequest $request, User $user, AccountContact $contact, CustomerContactService $contacts): RedirectResponse
    {
        $this->ensureMember($user);

        /** @var User $causer */
        $causer = $request->user();

        $contacts->update($user, $contact, $request->validated(), $causer);

        return back()->with('toast', ['type' => 'success', 'message' => 'Yetkili güncellendi.']);
    }

    public function destroy(Request $request, User $user, AccountContact $contact, CustomerContactService $contacts): RedirectResponse
    {
        $this->ensureMember($user);

        /** @var User $causer */
        $causer = $request->user();

        $contacts->remove($user, $contact, $causer);

        return back()->with('toast', ['type' => 'success', 'message' => 'Yetkili silindi.']);
    }

    private function ensureMember(User $user): void
    {
        abort_unless($user->user_type === UserType::Member, 404);
    }
}
