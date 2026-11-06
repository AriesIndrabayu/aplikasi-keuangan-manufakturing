<?php

declare(strict_types=1);

namespace App\Services\Master;

use App\Exceptions\Api\BusinessException;
use App\Models\Account;
use App\Models\CashBankAccount;
use App\Repositories\Master\CashBankAccountRepository;
use App\Services\Master\Contracts\CashBankAccountServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CashBankAccountService implements CashBankAccountServiceInterface
{
    public function __construct(
        private readonly CashBankAccountRepository $repository,
    ) {}

    public function paginate(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        $perPage = max(1, min($perPage, 100));

        return $this->repository->paginate($perPage, $search);
    }

    public function findById(int $id): ?CashBankAccount
    {
        return $this->repository->findById($id);
    }

    public function create(array $data): CashBankAccount
    {
        return DB::transaction(function () use ($data) {
            $data = $this->normalizeData($data);

            $this->validateCategoryData($data);

            $this->validateAccount($data['account_id']);

            return $this->repository->create($data);
        });
    }

    public function update(
        CashBankAccount $cashBankAccount,
        array $data
    ): CashBankAccount {
        return DB::transaction(function () use ($cashBankAccount, $data) {
            $cashBankAccount = CashBankAccount::query()
                ->lockForUpdate()
                ->findOrFail($cashBankAccount->id);

            $data = $this->normalizeData($data);

            $this->validateCategoryData($data);

            $this->validateAccount(
                $data['account_id'],
                $cashBankAccount->id
            );

            return $this->repository->update(
                $cashBankAccount,
                $data
            );
        });
    }

    /**
     * Normalize input data.
     */
    private function normalizeData(array $data): array
    {
        $data['code'] = strtoupper(trim($data['code']));
        $data['name'] = trim($data['name']);
        $data['account_id'] = (int) $data['account_id'];

        foreach ([
            'bank_name',
            'account_number',
            'account_holder',
            'description',
        ] as $field) {
            if (isset($data[$field])) {
                $data[$field] = trim((string) $data[$field]);
            }
        }

        if ($data['account_category'] === 'cash') {
            $data['bank_name'] = null;
            $data['account_number'] = null;
            $data['account_holder'] = null;
        }

        return $data;
    }

    /**
     * Validate fields according to account category.
     */
    private function validateCategoryData(array $data): void
    {
        if ($data['account_category'] === 'bank') {
            if (
                empty($data['bank_name']) ||
                empty($data['account_number'])
            ) {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_ACCOUNT_BANK_DETAILS_REQUIRED',
                    status: 422,
                );
            }
        }
    }

    /**
     * Validate COA eligibility.
     */
    private function validateAccount(
        int $accountId,
        ?int $currentCashBankAccountId = null
    ): void {
        $account = Account::query()
            ->lockForUpdate()
            ->find($accountId);

        if (
            $account === null ||
            ! $account->is_active ||
            $account->account_type !== 'asset' ||
            Account::getAccountCodeLevel($account->code) !== 4
        ) {
            throw new BusinessException(
                errorCode: 'CASH_BANK_ACCOUNT_COA_INVALID',
                status: 422,
            );
        }

        $alreadyUsed = CashBankAccount::withTrashed()
            ->where('account_id', $accountId)
            ->when(
                $currentCashBankAccountId !== null,
                fn ($query) => $query->where(
                    'id',
                    '!=',
                    $currentCashBankAccountId
                )
            )
            ->exists();

        if ($alreadyUsed) {
            throw new BusinessException(
                errorCode: 'CASH_BANK_ACCOUNT_COA_ALREADY_USED',
                status: 422,
            );
        }
    }

    public function delete(CashBankAccount $cashBankAccount): bool
    {
        return $this->repository->delete($cashBankAccount);
    }

    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        $perPage = max(1, min($perPage, 100));

        return $this->repository->paginateTrashed(
            $perPage,
            $search
        );
    }

    public function findTrashedById(int $id): ?CashBankAccount
    {
        return $this->repository->findTrashedById($id);
    }

    public function restore(CashBankAccount $cashBankAccount): bool
    {
        return DB::transaction(function () use ($cashBankAccount) {
            $cashBankAccount = CashBankAccount::onlyTrashed()
                ->lockForUpdate()
                ->findOrFail($cashBankAccount->id);

            $this->validateAccount(
                (int) $cashBankAccount->account_id,
                (int) $cashBankAccount->id
            );

            return $this->repository->restore($cashBankAccount);
        });
    }

    public function forceDelete(CashBankAccount $cashBankAccount): bool
    {
        return $this->repository->forceDelete($cashBankAccount);
    }
}
