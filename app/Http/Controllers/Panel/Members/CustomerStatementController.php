<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel\Members;

use App\Enums\UserType;
use App\Events\Panel\Members\CustomerStatementEmailRequestedEvent;
use App\Exceptions\ServiceGuardException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Members\CustomerStatementRequest;
use App\Models\Account;
use App\Models\User;
use App\Support\Customer\CustomerStatement;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Müşterinin servis dökümü (PDF): müşteri kartından indirilir ya da
 * e-postayla gönderilir. Seçili servisler, tümü, tarih aralığı, ödenmiş ya
 * da ödenmemiş servisler.
 */
class CustomerStatementController extends Controller
{
    public function download(CustomerStatementRequest $request, User $user): Response
    {
        $account = $this->account($user);
        $filters = $request->filters();
        $ids = $this->recordIds($account, $filters);

        return response(CustomerStatement::pdf($account, $ids, CustomerStatement::label($filters)), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.CustomerStatement::filename($account).'"',
        ]);
    }

    public function email(CustomerStatementRequest $request, User $user): RedirectResponse
    {
        $account = $this->account($user);
        $filters = $request->filters();
        $ids = $this->recordIds($account, $filters);

        /** @var User $causer */
        $causer = $request->user();
        $email = $request->string('email')->toString();

        CustomerStatementEmailRequestedEvent::dispatch($account, $user, $ids, CustomerStatement::label($filters), $email, $causer);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Servis dökümü ('.count($ids)." servis) {$email} adresine gönderildi.",
        ]);
    }

    private function account(User $user): Account
    {
        abort_unless($user->user_type === UserType::Member, 404);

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
