<?php

declare(strict_types=1);

namespace App\Services\AccountPayable\Contracts;

use App\Models\AccountPayable\ApPayment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ApPaymentServiceInterface
{
    public function paginate(
        int $perPage = 15,
        array $filters = []
    ): LengthAwarePaginator;

    public function create(array $data): ApPayment;

    public function findById(int $id): ?ApPayment;

    public function update(
        ApPayment $payment,
        array $data
    ): ApPayment;

    public function delete(ApPayment $payment): void;

    public function post(
        int $id,
        int $userId
    ): ApPayment;
}
