<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Master;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Master\Department\StoreDepartmentRequest;
use App\Http\Requests\Api\V1\Master\Department\UpdateDepartmentRequest;
use App\Http\Resources\Api\V1\Master\DepartmentResource;
use App\Models\Department;
use App\Services\Master\Contracts\DepartmentServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

class DepartmentController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        private readonly DepartmentServiceInterface $service
    ) {
        parent::__construct($apiResponse);
    }

    /**
     * Menampilkan daftar Department.
     */
    public function index(Request $request)
    {
        $departments = $this->service->paginate(
            (int) $request->input('per_page', 15),
            $request->input('search')
        );

        return $this->collection(
            DepartmentResource::collection($departments)
        );
    }

    /**
     * Menyimpan Department baru.
     */
    public function store(StoreDepartmentRequest $request)
    {
        $department = $this->service->create(
            $request->validated()
        );

        return $this->created(
            new DepartmentResource($department)
        );
    }

    /**
     * Menampilkan detail Department.
     */
    public function show(int $department)
    {
        $department = $this->service->findById($department);

        abort_if(! $department, 404);

        return $this->success(
            new DepartmentResource($department)
        );
    }

    /**
     * Memperbarui Department.
     */
    public function update(
        UpdateDepartmentRequest $request,
        int $department
    ) {
        $department = $this->service->findById($department);

        abort_if(! $department, 404);

        $department = $this->service->update(
            $department,
            $request->validated()
        );

        return $this->success(
            new DepartmentResource($department)
        );
    }

    /**
     * Soft delete Department.
     */
    public function destroy(int $department)
    {
        $department = $this->service->findById($department);

        abort_if(! $department, 404);

        $this->service->delete($department);

        return $this->noContent();
    }

    /**
     * Menampilkan Department yang sudah dihapus.
     */
    public function trashed(Request $request)
    {
        $departments = $this->service->paginateTrashed(
            (int) $request->input('per_page', 15),
            $request->input('search')
        );

        return $this->collection(
            DepartmentResource::collection($departments)
        );
    }

    /**
     * Mengembalikan Department yang sudah dihapus.
     */
    public function restore(int $department)
    {
        $department = $this->service->findTrashedById($department);

        abort_if(! $department, 404);

        $this->service->restore($department);

        $department->refresh();

        return $this->success(
            new DepartmentResource($department)
        );
    }

    /**
     * Menghapus Department secara permanen.
     */
    public function forceDestroy(int $department)
    {
        $department = $this->service->findTrashedById($department);

        abort_if(! $department, 404);

        $this->service->forceDelete($department);

        return $this->noContent();
    }
}
