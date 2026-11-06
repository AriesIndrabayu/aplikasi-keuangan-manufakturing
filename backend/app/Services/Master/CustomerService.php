<?php

declare(strict_types=1);

namespace App\Services\Master;

use App\Models\Customer;
use App\Repositories\Master\CustomerRepository;
use App\Services\Master\Contracts\CustomerServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CustomerService implements CustomerServiceInterface
{
    public function __construct(
        private readonly CustomerRepository $repository,
    ) {}

    public function paginate(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        $perPage = max(1, min($perPage, 100));

        return $this->repository->paginate($perPage, $search);
    }

    public function findById(int $id): ?Customer
    {
        return $this->repository->findById($id);
    }

    public function create(array $data): Customer
    {
        return DB::transaction(function () use ($data) {
            return $this->repository->create(
                $this->normalizeData($data)
            );
        });
    }

    public function update(Customer $customer, array $data): Customer
    {
        return DB::transaction(function () use ($customer, $data) {
            $customer = Customer::query()
                ->lockForUpdate()
                ->findOrFail($customer->id);

            return $this->repository->update(
                $customer,
                $this->normalizeData($data)
            );
        });
    }

    /**
     * Normalize optional text fields to null when blank.
     */
    private function normalizeData(array $data): array
    {
        if (array_key_exists('code', $data)) {
            $data['code'] = strtoupper(trim($data['code']));
        }

        if (array_key_exists('name', $data)) {
            $data['name'] = trim($data['name']);
        }

        if (array_key_exists('email', $data)) {
            $email = trim((string) ($data['email'] ?? ''));
            $data['email'] = $email === '' ? null : strtolower($email);
        }

        foreach (['tax_number', 'address', 'phone'] as $field) {
            if (array_key_exists($field, $data)) {
                $value = trim((string) ($data[$field] ?? ''));
                $data[$field] = $value === '' ? null : $value;
            }
        }

        if (array_key_exists('tax_code_id', $data) && $data['tax_code_id'] !== null) {
            $data['tax_code_id'] = (int) $data['tax_code_id'];
        }

        return $data;
    }

    public function delete(Customer $customer): bool
    {
        return $this->repository->delete($customer);
    }

    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        $perPage = max(1, min($perPage, 100));

        return $this->repository->paginateTrashed($perPage, $search);
    }

    public function findTrashedById(int $id): ?Customer
    {
        return $this->repository->findTrashedById($id);
    }

    public function restore(Customer $customer): bool
    {
        return DB::transaction(function () use ($customer) {
            $customer = Customer::onlyTrashed()
                ->lockForUpdate()
                ->findOrFail($customer->id);

            return $this->repository->restore($customer);
        });
    }

    public function forceDelete(Customer $customer): bool
    {
        return $this->repository->forceDelete($customer);
    }
}
