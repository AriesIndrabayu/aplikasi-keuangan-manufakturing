<?php

declare(strict_types=1);

namespace App\Services\Master;

use App\Models\AccountingPeriod;
use App\Repositories\Master\AccountingPeriodRepository;
use App\Services\Master\Contracts\AccountingPeriodServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class AccountingPeriodService implements AccountingPeriodServiceInterface
{
    public function __construct(private readonly AccountingPeriodRepository $repository) {}
    public function paginate(int $perPage = 15, ?string $search = null): LengthAwarePaginator { return $this->repository->paginate(max(1, min($perPage, 100)), $search); }
    public function findById(int $id): ?AccountingPeriod { return $this->repository->findById($id); }
    public function create(array $data): AccountingPeriod
    {
        return DB::transaction(function () use ($data) {
            $data = $this->normalize($data);
            $data['closed_at'] = ($data['status'] ?? 'open') === 'closed' ? now() : null;
            return $this->repository->create($data);
        });
    }
    public function update(AccountingPeriod $item, array $data): AccountingPeriod
    {
        return DB::transaction(function () use ($item, $data) {
            $locked = AccountingPeriod::query()->lockForUpdate()->findOrFail($item->id);
            $data = $this->normalize($data);
            if (array_key_exists('status', $data)) $data['closed_at'] = $data['status'] === 'closed' ? ($locked->closed_at ?? now()) : null;
            return $this->repository->update($locked, $data);
        });
    }
    private function normalize(array $data): array
    {
        if (isset($data['name'])) $data['name'] = trim((string) $data['name']);
        if (isset($data['status'])) $data['status'] = strtolower((string) $data['status']);
        return $data;
    }
    public function delete(AccountingPeriod $item): bool { return $this->repository->delete($item); }
    public function paginateTrashed(int $perPage = 15, ?string $search = null): LengthAwarePaginator { return $this->repository->paginateTrashed(max(1, min($perPage, 100)), $search); }
    public function findTrashedById(int $id): ?AccountingPeriod { return $this->repository->findTrashedById($id); }
    public function restore(AccountingPeriod $item): bool { return DB::transaction(function () use ($item) { $locked = AccountingPeriod::onlyTrashed()->lockForUpdate()->findOrFail($item->id); return $this->repository->restore($locked); }); }
    public function forceDelete(AccountingPeriod $item): bool { return $this->repository->forceDelete($item); }
}
