<?php

declare(strict_types=1);

namespace App\Services\Master;

use App\Models\Department;
use App\Repositories\Master\DepartmentRepository;
use App\Services\Master\Contracts\DepartmentServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class DepartmentService implements DepartmentServiceInterface
{
    public function __construct(
        private readonly DepartmentRepository $repository,
    ) {}

    public function paginate(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        $perPage = max(1, min($perPage, 100));

        return $this->repository->paginate($perPage, $search);
    }

    public function findById(int $id): ?Department
    {
        return $this->repository->findById($id);
    }

    /**
     * Create a new department.
     */
    public function create(array $data): Department
    {
        return DB::transaction(function () use ($data) {
            $data['code'] = strtoupper(trim($data['code']));
            $data['name'] = trim($data['name']);

            return $this->repository->create($data);
        });
    }

    /**
     * Update an existing department.
     */
    public function update(
        Department $department,
        array $data
    ): Department {
        return DB::transaction(function () use ($department, $data) {
            $department = Department::query()
                ->lockForUpdate()
                ->findOrFail($department->id);

            $data['code'] = strtoupper(trim($data['code']));
            $data['name'] = trim($data['name']);

            return $this->repository->update(
                $department,
                $data
            );
        });
    }

    public function delete(Department $department): bool
    {
        return $this->repository->delete($department);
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

    public function findTrashedById(int $id): ?Department
    {
        return $this->repository->findTrashedById($id);
    }

    public function restore(Department $department): bool
    {
        return $this->repository->restore($department);
    }

    public function forceDelete(Department $department): bool
    {
        return $this->repository->forceDelete($department);
    }
}
