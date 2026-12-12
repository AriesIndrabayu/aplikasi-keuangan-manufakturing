<?php

declare(strict_types=1);

namespace App\Repositories\AccountPayable\Contracts;

use App\Models\AccountPayable\ApPayment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ApPaymentRepositoryInterface
{
    public function paginate(array $filters = []): LengthAwarePaginator;

    public function findById(int $id): ?ApPayment;

    public function findForUpdate(int $id): ?ApPayment;

    public function create(array $data): ApPayment;

    public function update(ApPayment $payment, array $data): ApPayment;

    public function delete(ApPayment $payment): bool;
}
