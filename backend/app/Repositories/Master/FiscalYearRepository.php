<?php

declare(strict_types=1);

namespace App\Repositories\Master;

use App\Models\FiscalYear;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class FiscalYearRepository
{
    public function paginate(int $perPage = 15, ?string $search = null): LengthAwarePaginator
    {
        return FiscalYear::query()
            ->when($search, fn ($q) => $q->where(fn ($s) => $s->where('code', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%")))
            ->orderByDesc('start_date')->orderBy('code')->paginate($perPage);
    }

    public function findById(int $id): ?FiscalYear { return FiscalYear::query()->find($id); }
    public function create(array $data): FiscalYear { return FiscalYear::query()->create($data)->refresh(); }
    public function update(FiscalYear $item, array $data): FiscalYear { $item->update($data); return $item->refresh(); }
    public function delete(FiscalYear $item): bool { return (bool) $item->delete(); }

    public function paginateTrashed(int $perPage = 15, ?string $search = null): LengthAwarePaginator
    {
        return FiscalYear::onlyTrashed()
            ->when($search, fn ($q) => $q->where(fn ($s) => $s->where('code', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%")))
            ->orderByDesc('deleted_at')->paginate($perPage);
    }
    public function findTrashedById(int $id): ?FiscalYear { return FiscalYear::onlyTrashed()->find($id); }
    public function restore(FiscalYear $item): bool { return (bool) $item->restore(); }
    public function forceDelete(FiscalYear $item): bool { return (bool) $item->forceDelete(); }
}
