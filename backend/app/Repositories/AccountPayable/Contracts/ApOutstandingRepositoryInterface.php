<?php

declare(strict_types=1);

namespace App\Repositories\AccountPayable\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ApOutstandingRepositoryInterface
{
    public function paginate(
        int $perPage,
        array $filters = []
    ): LengthAwarePaginator;

    public function getSummary(array $filters = []): object;
}
