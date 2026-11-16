<?php

declare(strict_types=1);

namespace App\Repositories\GeneralLedger;

use App\Models\JournalEntry;
use App\Repositories\GeneralLedger\Contracts\JournalPostingRepositoryInterface;

class JournalPostingRepository implements JournalPostingRepositoryInterface
{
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
            'lines',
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
                'lines',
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
            'lines',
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
            'lines',
            'reversal',
            'postedBy',
        ]);
    }
}
