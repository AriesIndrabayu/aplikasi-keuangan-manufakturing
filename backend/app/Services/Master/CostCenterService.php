<?php

declare(strict_types=1);

namespace App\Services\Master;

use App\Models\CostCenter;
use App\Repositories\Master\CostCenterRepository;
use App\Services\Master\Contracts\CostCenterServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CostCenterService implements CostCenterServiceInterface
{
    public function __construct(
        private readonly CostCenterRepository $repository,
    ) {}

    public function paginate(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        $perPage = max(1, min($perPage, 100));

        return $this->repository->paginate($perPage, $search);
    }

    public function findById(int $id): ?CostCenter
    {
        return $this->repository->findById($id);
    }

    /**
     * Create a new cost center.
     */
    public function create(array $data): CostCenter
    {
        return DB::transaction(function () use ($data) {
            $data['code'] = strtoupper(trim($data['code']));
            $data['name'] = trim($data['name']);

            return $this->repository->create($data);
        });
    }

    /**
     * Update an existing cost center.
     */
    public function update(
        CostCenter $costCenter,
        array $data
    ): CostCenter {
        return DB::transaction(function () use ($costCenter, $data) {
            $costCenter = CostCenter::query()
                ->lockForUpdate()
                ->findOrFail($costCenter->id);

            $data['code'] = strtoupper(trim($data['code']));
            $data['name'] = trim($data['name']);

            return $this->repository->update(
                $costCenter,
                $data
            );
        });
    }

    public function delete(CostCenter $costCenter): bool
    {
        return $this->repository->delete($costCenter);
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

    public function findTrashedById(int $id): ?CostCenter
    {
        return $this->repository->findTrashedById($id);
    }

    public function restore(CostCenter $costCenter): bool
    {
        return $this->repository->restore($costCenter);
    }

    public function forceDelete(CostCenter $costCenter): bool
    {
        return $this->repository->forceDelete($costCenter);
    }
}
