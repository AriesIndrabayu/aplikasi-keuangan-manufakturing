<?php

namespace App\Services\AccountReceivable;

use App\Exceptions\Api\BusinessException;
use App\Models\AccountReceivable\ArReceipt;
use App\Repositories\AccountReceivable\Contracts\ArReceiptRepositoryInterface;
use App\Services\AccountReceivable\Contracts\ArReceiptServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ArReceiptService implements ArReceiptServiceInterface
{
    public function __construct(
        private readonly ArReceiptRepositoryInterface $repository,
        private readonly ArPostingService $postingService,
    ) {}

    public function paginate(int $perPage, array $filters = []): LengthAwarePaginator
    {
        return $this->repository->paginate(
            min(max($perPage, 1), 100),
            $filters
        );
    }

    public function findById(int $id): ?ArReceipt
    {
        return $this->repository->findById($id);
    }

    public function create(array $data): ArReceipt
    {
        return DB::transaction(function () use ($data) {
            $data['status'] = 'draft';
            $data['created_by'] = Auth::id();

            return $this->repository->create($data);
        });
    }

    public function update(ArReceipt $receipt, array $data): ArReceipt
    {
        return DB::transaction(function () use ($receipt, $data) {
            $lockedReceipt = ArReceipt::query()
                ->lockForUpdate()
                ->findOrFail($receipt->id);

            $this->ensureDraft($lockedReceipt);

            return $this->repository->update($lockedReceipt, $data);
        });
    }

    public function delete(ArReceipt $receipt): void
    {
        DB::transaction(function () use ($receipt) {
            $lockedReceipt = ArReceipt::query()
                ->lockForUpdate()
                ->with('allocations')
                ->findOrFail($receipt->id);

            $this->ensureDraft($lockedReceipt);

            if ($lockedReceipt->allocations->isNotEmpty()) {
                throw new BusinessException(
                    errorCode: 'AR_RECEIPT_HAS_ALLOCATIONS',
                    status: 422,
                );
            }

            $this->repository->delete($lockedReceipt);
        });
    }

    public function post(int $receiptId, int $userId): ArReceipt
    {
        return $this->postingService->postReceipt($receiptId, $userId);
    }

    private function ensureDraft(ArReceipt $receipt): void
    {
        if ($receipt->status !== 'draft') {
            throw new BusinessException(
                errorCode: 'AR_RECEIPT_NOT_DRAFT',
                status: 422,
            );
        }
    }
}
