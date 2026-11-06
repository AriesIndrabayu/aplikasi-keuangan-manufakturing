<?php

declare(strict_types=1);

namespace App\Repositories\Master;

use App\Models\Department;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class DepartmentRepository
{
    /**
     * Menampilkan daftar Department dengan pagination dan pencarian.
     */
    public function paginate(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        return Department::query()
            ->when($search, function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->orderBy('code')
            ->paginate($perPage);
    }

    /**
     * Mengambil Department berdasarkan ID.
     */
    public function findById(int $id): ?Department
    {
        return Department::query()->find($id);
    }

    /**
     * Membuat Department baru.
     */
    public function create(array $data): Department
    {
        $department = Department::query()->create($data);

        return $department->refresh();
    }

    /**
     * Memperbarui Department.
     */
    public function update(
        Department $department,
        array $data
    ): Department {
        $department->update($data);

        return $department->refresh();
    }

    /**
     * Soft delete Department.
     */
    public function delete(Department $department): bool
    {
        return (bool) $department->delete();
    }

    /**
     * Menampilkan Department yang sudah dihapus.
     */
    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        return Department::onlyTrashed()
            ->when($search, function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('deleted_at')
            ->paginate($perPage);
    }

    /**
     * Mengambil Department yang sudah dihapus berdasarkan ID.
     */
    public function findTrashedById(int $id): ?Department
    {
        return Department::onlyTrashed()->find($id);
    }

    /**
     * Restore Department.
     */
    public function restore(Department $department): bool
    {
        return (bool) $department->restore();
    }

    /**
     * Menghapus Department secara permanen.
     */
    public function forceDelete(Department $department): bool
    {
        return (bool) $department->forceDelete();
    }
}
