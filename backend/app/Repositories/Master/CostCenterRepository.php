<?php

declare(strict_types=1);

namespace App\Repositories\Master;

use App\Models\CostCenter;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CostCenterRepository
{
    public function paginate(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        return CostCenter::query()
            ->when(
                $search !== null && $search !== '',
                function ($query) use ($search) {
                    $query->where(function ($query) use ($search) {
                        $query->where('code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->orWhere('description', 'like', "%{$search}%");
                    });
                }
            )
            ->orderBy('code')
            ->paginate($perPage);
    }

    public function findById(int $id): ?CostCenter
    {
        return CostCenter::query()->find($id);
    }

    public function create(array $data): CostCenter
    {
        $costCenter = CostCenter::query()->create($data);

        return $costCenter->refresh();
    }

    public function update(
        CostCenter $costCenter,
        array $data
    ): CostCenter {
        $costCenter->update($data);

        return $costCenter->refresh();
    }

    public function delete(CostCenter $costCenter): bool
    {
        return (bool) $costCenter->delete();
    }

    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        return CostCenter::onlyTrashed()
            ->when(
                $search !== null && $search !== '',
                function ($query) use ($search) {
                    $query->where(function ($query) use ($search) {
                        $query->where('code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->orWhere('description', 'like', "%{$search}%");
                    });
                }
            )
            ->orderByDesc('deleted_at')
            ->paginate($perPage);
    }

    public function findTrashedById(int $id): ?CostCenter
    {
        return CostCenter::onlyTrashed()->find($id);
    }

    public function restore(CostCenter $costCenter): bool
    {
        return (bool) $costCenter->restore();
    }

    public function forceDelete(CostCenter $costCenter): bool
    {
        return (bool) $costCenter->forceDelete();
    }
}
