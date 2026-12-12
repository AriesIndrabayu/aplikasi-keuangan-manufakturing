<?php

declare(strict_types=1);

namespace App\Services\Master;

use App\Exceptions\Api\BusinessException;
use App\Models\Account;
use App\Repositories\Master\AccountRepository;
use App\Services\Master\Contracts\AccountServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class AccountService implements AccountServiceInterface
{
    public function __construct(
        private readonly AccountRepository $repository,
    ) {}

    public function paginate(
        int $perPage = 15,
        ?string $search = null,
        ?bool $isActive = null,
        ?array $accountTypes = null,
        ?int $level = null,
    ): LengthAwarePaginator {
        $perPage = max(1, min($perPage, 100));

        return $this->repository->paginate(
            $perPage,
            $search,
            $isActive,
            $accountTypes,
            $level
        );
    }

    public function findById(int $id): ?Account
    {
        return $this->repository->findById($id);
    }

    /**
     * Create a new account.
     */
    public function create(array $data): Account
    {
        return DB::transaction(function () use ($data) {
            $data['code'] = strtoupper(trim($data['code']));
            $data['name'] = trim($data['name']);

            $data = $this->prepareAccountingData($data);

            // Validasi format, level, dan prefix kode akun.
            $this->validateAccountCode(
                $data['code'],
                $data['account_type']
            );

            $parent = null;

            if (! empty($data['parent_id'])) {
                // Ambil objek akun induk terlebih dahulu.
                $parent = Account::query()
                    ->lockForUpdate()
                    ->find((int) $data['parent_id']);

                if ($parent === null || ! $parent->is_active) {
                    throw new BusinessException(
                        errorCode: 'ACCOUNT_PARENT_INVALID',
                        status: 422,
                    );
                }

                // Validasi kode akun terhadap hierarki parent.
                $this->validateAccountCodeHierarchy(
                    $data['code'],
                    $parent
                );

                // Validasi klasifikasi parent-child.
                $this->validateParentClassification(
                    $parent,
                    $data
                );
            }

            return $this->repository->create($data);
        });
    }

    /**
     * Update an existing account.
     */
    public function update(Account $account, array $data): Account
    {
        return DB::transaction(function () use ($account, $data) {
            $account = Account::query()
                ->lockForUpdate()
                ->findOrFail($account->id);

            $data['code'] = strtoupper(trim($data['code']));
            $data['name'] = trim($data['name']);

            $data = $this->prepareAccountingData($data);

            // Validasi format, level, dan prefix kode akun.
            $this->validateAccountCode(
                $data['code'],
                $data['account_type']
            );

            $parentId = isset($data['parent_id'])
                ? (int) $data['parent_id']
                : null;

            $parent = null;

            if ($parentId !== null) {
                $parent = Account::query()
                    ->lockForUpdate()
                    ->find($parentId);

                if ($parent === null || ! $parent->is_active) {
                    throw new BusinessException(
                        errorCode: 'ACCOUNT_PARENT_INVALID',
                        status: 422,
                    );
                }

                // Cegah circular hierarchy.
                if ($this->wouldCreateCycle($account, $parentId)) {
                    throw new BusinessException(
                        errorCode: 'ACCOUNT_HIERARCHY_CYCLE',
                        status: 422,
                    );
                }

                // Validasi kode terhadap hierarki parent.
                $this->validateAccountCodeHierarchy(
                    $data['code'],
                    $parent
                );

                // Validasi klasifikasi parent-child.
                $this->validateParentClassification(
                    $parent,
                    $data
                );
            }

            // Ensure existing children remain consistent.
            $this->validateChildrenClassification(
                $account,
                $data
            );

            return $this->repository->update($account, $data);
        });
    }

    /**
     * Prepare server-controlled accounting attributes.
     */
    private function prepareAccountingData(array $data): array
    {
        $accountType = $data['account_type'];

        // 1. Resolve normal balance.
        $expectedBalance = Account::NORMAL_BALANCE_MAP[$accountType];

        if (
            array_key_exists('normal_balance', $data)
            && $data['normal_balance'] !== null
            && $data['normal_balance'] !== $expectedBalance
        ) {
            throw new BusinessException(
                errorCode: 'ACCOUNT_NORMAL_BALANCE_INVALID',
                status: 422,
            );
        }

        $data['normal_balance'] = $expectedBalance;

        // 2. Resolve report mapping.
        $mapping = Account::REPORT_MAPPING_MAP[$accountType];

        $subSection = $data['report_mapping']['sub_section'] ?? null;

        if (
            $subSection !== null
            && ! in_array($subSection, $mapping['sub_sections'], true)
        ) {
            throw new BusinessException(
                errorCode: 'ACCOUNT_REPORT_MAPPING_INVALID',
                status: 422,
            );
        }

        $data['report_mapping'] = [
            'financial_statement' => $mapping['financial_statement'],
            'section' => $mapping['section'],
            'sub_section' => $subSection,
        ];

        return $data;
    }

    private function validateAccountCode(string $code, string $accountType): int
    {
        if (! preg_match('/^[1-5][0-9]{3}$/', $code)) {
            throw new BusinessException(
                'ACCOUNT_CODE_FORMAT_INVALID',
                422
            );
        }

        $level = Account::getAccountCodeLevel($code);

        if ($level === null) {
            throw new BusinessException(
                'ACCOUNT_CODE_FORMAT_INVALID',
                422
            );
        }

        $expectedPrefix = Account::getExpectedCodePrefix($accountType);

        if ($expectedPrefix === null || substr($code, 0, 1) !== $expectedPrefix) {
            throw new BusinessException(
                'ACCOUNT_CODE_PREFIX_INVALID',
                422
            );
        }

        return $level;
    }

    private function validateAccountCodeHierarchy(
        string $code,
        Account $parent
    ): void {
        $childLevel = Account::getAccountCodeLevel($code);
        $parentLevel = Account::getAccountCodeLevel($parent->code);

        if (
            $childLevel === null ||
            $parentLevel === null ||
            $childLevel !== $parentLevel + 1
        ) {
            throw new BusinessException(
                'ACCOUNT_CODE_HIERARCHY_INVALID',
                422
            );
        }

        $parentPrefix = substr($parent->code, 0, $parentLevel);
        $childPrefix = substr($code, 0, $parentLevel);

        if ($parentPrefix !== $childPrefix) {
            throw new BusinessException(
                'ACCOUNT_CODE_HIERARCHY_INVALID',
                422
            );
        }
    }

    /**
     * Validate parent and child accounting classification.
     */
    private function validateParentClassification(
        Account $parent,
        array $childData
    ): void {
        $parentMapping = $parent->report_mapping ?? [];
        $childMapping = $childData['report_mapping'];

        if (
            $parent->account_type !== $childData['account_type']
            || ($parentMapping['financial_statement'] ?? null)
                !== $childMapping['financial_statement']
            || ($parentMapping['section'] ?? null)
                !== $childMapping['section']
        ) {
            throw new BusinessException(
                errorCode: 'ACCOUNT_PARENT_CLASSIFICATION_INVALID',
                status: 422,
            );
        }
    }

    /**
     * Ensure changing parent classification does not invalidate children.
     */
    private function validateChildrenClassification(
        Account $account,
        array $data
    ): void {
        $children = Account::query()
            ->where('parent_id', $account->id)
            ->get();

        foreach ($children as $child) {
            $childMapping = $child->report_mapping ?? [];
            $newMapping = $data['report_mapping'];

            if (
                $child->account_type !== $data['account_type']
                || ($childMapping['financial_statement'] ?? null)
                    !== $newMapping['financial_statement']
                || ($childMapping['section'] ?? null)
                    !== $newMapping['section']
            ) {
                throw new BusinessException(
                    errorCode: 'ACCOUNT_PARENT_CLASSIFICATION_INVALID',
                    status: 422,
                );
            }
        }
    }

    public function delete(Account $account): bool
    {
        if ($account->children()->exists()) {
            throw new BusinessException(
                errorCode: 'ACCOUNT_HAS_ACTIVE_CHILDREN',
                status: 422,
            );
        }

        if ($account->cashBankAccount()->exists()) {
            throw new BusinessException(
                errorCode: 'ACCOUNT_IN_USE',
                status: 422,
            );
        }

        return $this->repository->delete($account);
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

    public function findTrashedById(int $id): ?Account
    {
        return $this->repository->findTrashedById($id);
    }

    public function restore(Account $account): bool
    {
        if ($account->parent_id !== null) {
            $parent = Account::query()->find($account->parent_id);

            if ($parent === null || ! $parent->is_active) {
                throw new BusinessException(
                    errorCode: 'ACCOUNT_PARENT_INVALID',
                    status: 422,
                );
            }

            $this->validateParentClassification(
                $parent,
                [
                    'account_type' => $account->account_type,
                    'report_mapping' => $account->report_mapping,
                ]
            );
        }

        return $this->repository->restore($account);
    }

    public function forceDelete(Account $account): bool
    {
        if ($account->children()->withTrashed()->exists()) {
            throw new BusinessException(
                errorCode: 'ACCOUNT_HAS_CHILDREN',
                status: 422,
            );
        }

        if ($account->cashBankAccount()->withTrashed()->exists()) {
            throw new BusinessException(
                errorCode: 'ACCOUNT_IN_USE',
                status: 422,
            );
        }

        return $this->repository->forceDelete($account);
    }

    /**
     * Detect circular parent-child hierarchy.
     */
    private function wouldCreateCycle(
        Account $account,
        int $candidateParentId
    ): bool {
        $visited = [];
        $currentId = $candidateParentId;

        while ($currentId !== null) {
            if ($currentId === (int) $account->id) {
                return true;
            }

            if (isset($visited[$currentId])) {
                return true;
            }

            $visited[$currentId] = true;

            $current = Account::withTrashed()->find($currentId);

            if ($current === null) {
                return false;
            }

            $currentId = $current->parent_id !== null
                ? (int) $current->parent_id
                : null;
        }

        return false;
    }
}
