<?php

declare(strict_types=1);

namespace App\Repositories\GeneralLedger;

use App\Models\JournalEntry;
use App\Repositories\GeneralLedger\Contracts\JournalPostingRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class JournalPostingRepository implements JournalPostingRepositoryInterface
{
    public function paginate(array $filters): LengthAwarePaginator
    {
        return JournalEntry::query()
            ->with([
                'accountingPeriod',
            ])
            ->when(
                $filters['search'] ?? null,
                function ($query, $search) {
                    $query->where(function ($subQuery) use ($search) {
                        $subQuery
                            ->where('journal_number', 'like', "%{$search}%")
                            ->orWhere('description', 'like', "%{$search}%")
                            ->orWhere('source_type', 'like', "%{$search}%");
                    });
                }
            )
            ->when(
                $filters['status'] ?? null,
                fn ($query, $status) => $query->where('status', $status)
            )
            ->when(
                $filters['accounting_period_id'] ?? null,
                fn ($query, $periodId) => $query->where(
                    'accounting_period_id',
                    $periodId
                )
            )
            ->when(
                $filters['date_from'] ?? null,
                fn ($query, $date) => $query->whereDate(
                    'journal_date',
                    '>=',
                    $date
                )
            )
            ->when(
                $filters['date_to'] ?? null,
                fn ($query, $date) => $query->whereDate(
                    'journal_date',
                    '<=',
                    $date
                )
            )
            ->orderByDesc('journal_date')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 15);
    }

    public function findById(int $id): ?JournalEntry
    {
        return JournalEntry::query()
            ->with([
                'accountingPeriod',
                'lines.account',
                'lines.costCenter',
                'lines.department',
                'reversal',
                'reversalOf',
                'postedBy',
            ])
            ->find($id);
    }

    public function createDraft(array $data): JournalEntry
    {
        $journalEntry = new JournalEntry;

        $journalEntry->forceFill([
            ...$data,
            'status' => 'draft',
            'posted_at' => null,
            'posted_by' => null,
        ]);

        $journalEntry->save();

        return $journalEntry->refresh()->load([
            'accountingPeriod',
            'lines.account',
            'lines.costCenter',
            'lines.department',
            'reversal',
        ]);
    }

    public function addLines(
        JournalEntry $journalEntry,
        array $lines
    ): void {
        if ($journalEntry->status !== 'draft') {
            throw new \LogicException(
                'Journal lines hanya dapat ditambahkan ke jurnal draft.'
            );
        }

        $journalEntry->lines()->createMany($lines);
    }

    public function findForUpdate(int $id): ?JournalEntry
    {
        return JournalEntry::query()
            ->with([
                'accountingPeriod',
                'lines.account',
                'lines.costCenter',
                'lines.department',
                'reversal',
            ])
            ->lockForUpdate()
            ->find($id);
    }

    public function markAsPosted(
        JournalEntry $journalEntry,
        int $postedBy
    ): JournalEntry {
        if ($journalEntry->status !== 'draft') {
            throw new \LogicException(
                'Hanya jurnal draft yang dapat diposting.'
            );
        }

        $journalEntry->forceFill([
            'status' => 'posted',
            'posted_at' => now(),
            'posted_by' => $postedBy,
        ]);

        $journalEntry->save();

        return $journalEntry->refresh()->load([
            'accountingPeriod',
            'lines.account',
            'lines.costCenter',
            'lines.department',
            'reversal',
            'postedBy',
        ]);
    }

    public function markAsReversed(
        JournalEntry $journalEntry
    ): JournalEntry {
        if ($journalEntry->status !== 'posted') {
            throw new \LogicException(
                'Hanya jurnal posted yang dapat diubah menjadi reversed.'
            );
        }

        $reversal = $journalEntry->reversal()
            ->where('status', 'posted')
            ->first();

        if ($reversal === null) {
            throw new \LogicException(
                'Jurnal reversal posted tidak ditemukan.'
            );
        }

        $journalEntry->forceFill([
            'status' => 'reversed',
        ]);

        $journalEntry->save();

        return $journalEntry->refresh()->load([
            'accountingPeriod',
            'lines.account',
            'lines.costCenter',
            'lines.department',
            'reversal',
            'postedBy',
        ]);
    }
}
