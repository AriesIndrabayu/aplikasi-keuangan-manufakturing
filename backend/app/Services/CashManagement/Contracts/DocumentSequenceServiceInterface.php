<?php

declare(strict_types=1);

namespace App\Services\CashManagement\Contracts;

use App\Models\DocumentSequence;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface DocumentSequenceServiceInterface
{
    public function paginate(
        int $perPage = 15,
        ?string $search = null,
        ?int $year = null
    ): LengthAwarePaginator;

    public function findById(int $id): ?DocumentSequence;

    /**
     * Generate and persist the next document number using the document date year.
     */
    public function nextDocumentNumber(string $documentType, string $documentDate): string;

    /**
     * Administratively advance a sequence. Decreasing the counter is prohibited.
     */
    public function advanceLastNumber(
        DocumentSequence $sequence,
        int $lastNumber
    ): DocumentSequence;
}
