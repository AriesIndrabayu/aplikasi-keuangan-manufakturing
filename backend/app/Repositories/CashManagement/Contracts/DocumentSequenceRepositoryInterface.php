<?php

declare(strict_types=1);

namespace App\Repositories\CashManagement\Contracts;

use App\Models\DocumentSequence;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface DocumentSequenceRepositoryInterface
{
    public function paginate(
        int $perPage = 15,
        ?string $search = null,
        ?int $year = null
    ): LengthAwarePaginator;

    public function findById(int $id): ?DocumentSequence;

    public function findForUpdate(string $documentType, int $year): ?DocumentSequence;

    public function createSequence(string $documentType, int $year): void;

    public function save(DocumentSequence $sequence): DocumentSequence;
}
