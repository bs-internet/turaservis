<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Members;

use App\Enums\UserType;
use App\Events\Panel\Members\CustomerStatementEmailRequestedEvent;
use App\Exceptions\ServiceGuardException;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Panel\Members\CustomerStatementRequest;
use App\Http\Requests\Panel\Members\SaveCustomerContactRequest;
use App\Models\Account;
use App\Models\AccountContact;
use App\Models\User;
use App\Services\Panel\Members\CustomerContactService;
use App\Support\Customer\CustomerStatement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Kurumsal müşterinin yetkilileri ve müşterinin servis dökümü (PDF / e-posta).
 */
class CustomerRecordsController extends ApiController
{
    public function storeContact(SaveCustomerContactRequest $request, User $user, CustomerContactService $contacts): JsonResponse
    {
        $this->ensureMember($user);

        $contact = $contacts->add($user, $request->validated(), $this->causer($request));

        return $this->done('Yetkili eklendi.', $contact, 201);
    }

    public function updateContact(SaveCustomerContactRequest $request, User $user, AccountContact $contact, CustomerContactService $contacts): JsonResponse
    {
        $this->ensureMember($user);

        $contact = $contacts->update($user, $contact, $request->validated(), $this->causer($request));

        return $this->done('Yetkili güncellendi.', $contact);
    }

    public function destroyContact(Request $request, User $user, AccountContact $contact, CustomerContactService $contacts): JsonResponse
    {
        $this->ensureMember($user);

        $contacts->remove($user, $contact, $this->causer($request));

        return $this->done('Yetkili silindi.');
    }

    /**
     * Servis dökümü (PDF). `scope`: all | paid | unpaid | range | selected;
     * `from` / `to` (range), `records[]` (selected).
     */
    public function statement(CustomerStatementRequest $request, User $user): Response
    {
        $account = $this->account($user);
        $filters = $request->filters();
        $ids = $this->recordIds($account, $filters);

        return response(CustomerStatement::pdf($account, $ids, CustomerStatement::label($filters)), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.CustomerStatement::filename($account).'"',
        ]);
    }

    /** Servis dökümünü e-postayla gönderir (`email` + döküm süzgeçleri). */
    public function emailStatement(CustomerStatementRequest $request, User $user): JsonResponse
    {
        $account = $this->account($user);
        $filters = $request->filters();
        $ids = $this->recordIds($account, $filters);
        $email = $request->string('email')->toString();

        CustomerStatementEmailRequestedEvent::dispatch($account, $user, $ids, CustomerStatement::label($filters), $email, $this->causer($request));

        return $this->done('Servis dökümü ('.count($ids)." servis) {$email} adresine gönderildi.");
    }

    private function ensureMember(User $user): void
    {
        abort_unless($user->user_type === UserType::Member, 404);
    }

    private function account(User $user): Account
    {
        $this->ensureMember($user);

        return $user->account ?? throw new ServiceGuardException('Müşteri kartı bulunamadı.');
    }

    /**
     * @param  array{scope: string, records?: list<string>, from?: ?string, to?: ?string}  $filters
     * @return list<string>
     */
    private function recordIds(Account $account, array $filters): array
    {
        $ids = CustomerStatement::recordIds($account, $filters);

        if ($ids === []) {
            throw new ServiceGuardException('Bu süzgece uyan servis kaydı yok; döküm gönderilmedi.');
        }

        return $ids;
    }
}
