<?php

declare(strict_types=1);

namespace App\Repositories\CashManagement;

use App\Models\DocumentSequence;
use App\Repositories\CashManagement\Contracts\DocumentSequenceRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class DocumentSequenceRepository implements DocumentSequenceRepositoryInterface
{
    public function paginate(
        int $perPage = 15,
        ?string $search = null,
        ?int $year = null
    ): LengthAwarePaginator {
        return DocumentSequence::query()
            ->when($search, function ($query) use ($search) {
                $query->where('document_type', 'like', "%{$search}%");
            })
            ->when($year, fn ($query) => $query->where('document_year', $year))
            ->orderByDesc('document_year')
            ->orderBy('document_type')
            ->paginate($perPage);
    }

    public function findById(int $id): ?DocumentSequence
    {
        return DocumentSequence::query()->find($id);
    }

    public function findForUpdate(string $documentType, int $year): ?DocumentSequence
    {
        return DocumentSequence::query()
            ->where('document_type', $documentType)
            ->where('document_year', $year)
            ->lockForUpdate()
            ->first();
    }

    public function createSequence(string $documentType, int $year): void
    {
        $now = now();

        // INSERT IGNORE makes first-time concurrent sequence initialization safe
        // against the unique (document_type, document_year) constraint.
        DocumentSequence::query()->insertOrIgnore([
            'document_type' => $documentType,
            'document_year' => $year,
            'last_number' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function save(DocumentSequence $sequence): DocumentSequence
    {
        $sequence->save();

        return $sequence->refresh();
    }
}
