<?php

declare(strict_types=1);

namespace App\Services\Master;

use App\Models\FiscalYear;
use App\Repositories\Master\FiscalYearRepository;
use App\Services\Master\Contracts\FiscalYearServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class FiscalYearService implements FiscalYearServiceInterface
{
    public function __construct(private readonly FiscalYearRepository $repository) {}
    public function paginate(int $perPage = 15, ?string $search = null): LengthAwarePaginator { return $this->repository->paginate(max(1, min($perPage, 100)), $search); }
    public function findById(int $id): ?FiscalYear { return $this->repository->findById($id); }
    public function create(array $data): FiscalYear { return DB::transaction(fn () => $this->repository->create($this->normalize($data))); }
    public function update(FiscalYear $item, array $data): FiscalYear
    {
        return DB::transaction(function () use ($item, $data) {
            $locked = FiscalYear::query()->lockForUpdate()->findOrFail($item->id);
            return $this->repository->update($locked, $this->normalize($data));
        });
    }
    private function normalize(array $data): array
    {
        foreach (['code', 'name'] as $field) if (isset($data[$field])) $data[$field] = trim((string) $data[$field]);
        if (isset($data['code'])) $data['code'] = strtoupper($data['code']);
        return $data;
    }
    public function delete(FiscalYear $item): bool { return $this->repository->delete($item); }
    public function paginateTrashed(int $perPage = 15, ?string $search = null): LengthAwarePaginator { return $this->repository->paginateTrashed(max(1, min($perPage, 100)), $search); }
    public function findTrashedById(int $id): ?FiscalYear { return $this->repository->findTrashedById($id); }
    public function restore(FiscalYear $item): bool { return DB::transaction(function () use ($item) { $locked = FiscalYear::onlyTrashed()->lockForUpdate()->findOrFail($item->id); return $this->repository->restore($locked); }); }
    public function forceDelete(FiscalYear $item): bool { return $this->repository->forceDelete($item); }
}
