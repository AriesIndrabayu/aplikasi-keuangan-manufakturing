<?php

declare(strict_types=1);

namespace App\Services\CashManagement;

use App\Models\DocumentSequence;
use App\Repositories\CashManagement\Contracts\DocumentSequenceRepositoryInterface;
use App\Services\CashManagement\Contracts\DocumentSequenceServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class DocumentSequenceService implements DocumentSequenceServiceInterface
{
    /**
     * Document type => document number prefix.
     */
    private const DOCUMENT_TYPES = [
        'CI' => 'CI',
        'CO' => 'CO',
        'BI' => 'BI',
        'BO' => 'BO',
        'TR' => 'TR',
        'JE' => 'JE',
    ];

    public function __construct(
        private readonly DocumentSequenceRepositoryInterface $repository,
    ) {}

    public function paginate(
        int $perPage = 15,
        ?string $search = null,
        ?int $year = null
    ): LengthAwarePaginator {
        $perPage = max(1, min($perPage, 100));

        return $this->repository->paginate($perPage, $search, $year);
    }

    public function findById(int $id): ?DocumentSequence
    {
        return $this->repository->findById($id);
    }

    public function nextDocumentNumber(string $documentType, string $documentDate): string
    {
        $documentType = strtoupper(trim($documentType));

        if (! array_key_exists($documentType, self::DOCUMENT_TYPES)) {
            throw new InvalidArgumentException(
                "Unsupported document type: {$documentType}"
            );
        }

        $date = \Illuminate\Support\Carbon::parse($documentDate);
        $year = (int) $date->format('Y');

        return DB::transaction(function () use ($documentType, $year) {
            // Ensure the row exists before acquiring the row lock.
            $this->repository->createSequence($documentType, $year);

            $sequence = $this->repository->findForUpdate($documentType, $year);

            if ($sequence === null) {
                throw new \RuntimeException('Document sequence could not be initialized.');
            }

            $sequence->last_number = (int) $sequence->last_number + 1;

            $sequence = $this->repository->save($sequence);

            return sprintf(
                '%s-%04d-%06d',
                self::DOCUMENT_TYPES[$documentType],
                $year,
                (int) $sequence->last_number
            );
        }, 5);
    }

    public function advanceLastNumber(
        DocumentSequence $sequence,
        int $lastNumber
    ): DocumentSequence {
        return DB::transaction(function () use ($sequence, $lastNumber) {
            $locked = $this->repository->findForUpdate(
                $sequence->document_type,
                (int) $sequence->document_year
            );

            if ($locked === null) {
                throw new \RuntimeException('Document sequence was not found.');
            }

            if ($lastNumber < (int) $locked->last_number) {
                throw ValidationException::withMessages([
                    'last_number' => [
                        'Nomor terakhir hanya boleh dinaikkan, tidak boleh diturunkan untuk mencegah nomor dokumen terpakai ulang.',
                    ],
                ]);
            }

            $locked->last_number = $lastNumber;

            return $this->repository->save($locked);
        }, 5);
    }
}
