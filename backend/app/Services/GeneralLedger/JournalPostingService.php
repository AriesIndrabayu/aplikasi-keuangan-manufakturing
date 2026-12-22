<?php

declare(strict_types=1);

namespace App\Services\GeneralLedger;

use App\Exceptions\Api\BusinessException;
use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\CostCenter;
use App\Models\Department;
use App\Models\JournalEntry;
use App\Repositories\GeneralLedger\Contracts\JournalPostingRepositoryInterface;
use App\Services\CashManagement\Contracts\DocumentSequenceServiceInterface;
use App\Services\GeneralLedger\Contracts\JournalPostingServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class JournalPostingService implements JournalPostingServiceInterface
{
    public function __construct(
        private readonly JournalPostingRepositoryInterface $repository,
        private readonly DocumentSequenceServiceInterface $documentSequenceService,
    ) {}

    /**
     * Menampilkan daftar Journal Entry dengan filter.
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $filters['per_page'] = max(
            1,
            min((int) ($filters['per_page'] ?? 15), 100)
        );

        return $this->repository->paginate($filters);
    }

    /**
     * Menampilkan detail Journal Entry.
     */
    public function findById(int $id): JournalEntry
    {
        $journal = $this->repository->findById($id);

        if ($journal === null) {
            throw new BusinessException(
                errorCode: 'JOURNAL_NOT_FOUND',
                status: 404,
            );
        }

        return $journal;
    }

    /**
     * Membuat Journal Entry baru dengan status draft.
     */
    public function createDraft(array $data): JournalEntry
    {
        return DB::transaction(function () use ($data) {
            $journalDate = trim((string) ($data['journal_date'] ?? ''));
            $sourceType = trim((string) ($data['source_type'] ?? ''));

            if ($journalDate === '' || $sourceType === '') {
                throw new InvalidArgumentException(
                    'Journal date dan source type wajib diisi.'
                );
            }

            $period = $this->resolveAccountingPeriod($journalDate);

            $journalNumber = $this->documentSequenceService
                ->nextDocumentNumber('JE', $journalDate);

            return $this->repository->createDraft([
                'journal_number' => $journalNumber,
                'journal_date' => $journalDate,
                'accounting_period_id' => $period->id,
                'source_type' => $sourceType,
                'source_id' => $data['source_id'] ?? null,
                'description' => $data['description'] ?? null,
                'reversal_of_id' => $data['reversal_of_id'] ?? null,
            ]);
        }, 5);
    }

    /**
     * PUT mengganti isi draf dalam satu transaksi. Baris yang dipertahankan
     * tetap memakai id lama. Baris yang tidak dikirim berarti dihapus.
     */
    public function updateDraft(int $id, array $data): JournalEntry
    {
        return DB::transaction(function () use ($id, $data) {
            $journal = $this->lockManualDraft($id, (int) $data['draft_version']);
            $period = $this->resolveAccountingPeriod($data['journal_date']);
            $remaining = $journal->lines->keyBy('id');

            if ($remaining->isNotEmpty() && $data['lines'] === []) {
                throw new BusinessException('JOURNAL_LINES_EMPTY', 422);
            }

            $newLines = [];
            foreach ($data['lines'] as $row) {
                $values = $this->validateLine($row);

                if (! isset($row['id'])) {
                    $newLines[] = $values;
                    continue;
                }

                // Hanya id milik jurnal ini yang boleh dipakai, masing-masing sekali.
                $line = $remaining->pull((int) $row['id']);

                if ($line === null) {
                    throw new BusinessException('JOURNAL_LINE_INVALID', 422);
                }

                $line->fill($values)->saveOrFail();
            }

            if ($remaining->isNotEmpty()) {
                $journal->lines()->whereKey($remaining->modelKeys())->delete();
            }

            if ($newLines !== []) {
                $this->repository->addLines($journal, $newLines);
            }

            $journal->journal_date = $data['journal_date'];
            $journal->accounting_period_id = $period->id;
            $journal->description = $data['description'];
            $journal->draft_version++;
            $journal->saveOrFail();

            return $this->findById($id);
        }, 5);
    }

    public function deleteDraft(int $id, int $version): void
    {
        DB::transaction(function () use ($id, $version) {
            $journal = $this->lockManualDraft($id, $version);

            // SoftDeletes mempertahankan header dan seluruh baris jurnal.
            $journal->deleteOrFail();
        }, 5);
    }

    private function lockManualDraft(int $id, int $version): JournalEntry
    {
        $journal = $this->repository->findForUpdate($id);

        if ($journal === null) {
            throw new BusinessException('JOURNAL_NOT_FOUND', 404);
        }

        $this->ensureDraft($journal);

        if (! $journal->isManualDraft() || $journal->reversal !== null) {
            throw new BusinessException('JOURNAL_DRAFT_PROTECTED', 422);
        }

        if ($journal->draft_version !== $version) {
            throw new BusinessException('JOURNAL_DRAFT_CHANGED', 409);
        }

        $this->assertPeriodOpen($journal);

        return $journal;
    }

    /**
     * Menambahkan Journal Lines ke Journal Entry draft.
     */
    public function addLines(
        int $journalEntryId,
        array $lines
    ): JournalEntry {
        return DB::transaction(function () use ($journalEntryId, $lines) {
            $journal = $this->repository->findForUpdate($journalEntryId);

            if ($journal === null) {
                throw new BusinessException(
                    errorCode: 'JOURNAL_NOT_FOUND',
                    status: 404,
                );
            }

            $this->ensureDraft($journal);

            if ($lines === []) {
                throw new BusinessException(
                    errorCode: 'JOURNAL_LINES_EMPTY',
                    status: 422,
                );
            }

            $normalizedLines = [];

            foreach ($lines as $line) {
                $normalizedLines[] = $this->validateLine($line);
            }

            $this->repository->addLines($journal, $normalizedLines);

            $updatedJournal = $this->repository->findForUpdate($journalEntryId);

            if ($updatedJournal === null) {
                throw new BusinessException(
                    errorCode: 'JOURNAL_NOT_FOUND',
                    status: 404,
                );
            }

            return $updatedJournal;

        }, 5);
    }

    /**
     * Memvalidasi keseimbangan debit dan kredit.
     */
    public function validateBalance(int $journalEntryId): bool
    {
        return DB::transaction(function () use ($journalEntryId) {
            $journal = $this->repository->findForUpdate($journalEntryId);

            if ($journal === null) {
                throw new BusinessException(
                    errorCode: 'JOURNAL_NOT_FOUND',
                    status: 404,
                );
            }

            $this->assertBalanced($journal);

            return true;
        }, 5);
    }

    /**
     * Memposting Journal Entry draft.
     */
    public function post(
        int $journalEntryId,
        int $postedBy
    ): JournalEntry {
        return DB::transaction(function () use ($journalEntryId, $postedBy) {
            $journal = $this->repository->findForUpdate($journalEntryId);

            if ($journal === null) {
                throw new BusinessException(
                    errorCode: 'JOURNAL_NOT_FOUND',
                    status: 404,
                );
            }

            $this->ensureDraft($journal);

            $this->assertPeriodOpen($journal);
            $this->assertBalanced(
                $journal,
                validateActiveAccounts: true
            );

            return $this->repository->markAsPosted(
                $journal,
                $postedBy
            );
        }, 5);
    }

    /**
     * Membuat jurnal reversal dan membalik status jurnal asal.
     */
    public function reverse(
        int $journalEntryId,
        int $postedBy,
        ?string $reversalSourceType = null,
        ?int $reversalSourceId = null
    ): JournalEntry {
        return DB::transaction(function () use (
            $journalEntryId,
            $postedBy,
            $reversalSourceType,
            $reversalSourceId
        ) {
            $original = $this->repository->findForUpdate($journalEntryId);

            if ($original === null) {
                throw new BusinessException(
                    errorCode: 'JOURNAL_NOT_FOUND',
                    status: 404,
                );
            }

            if ($original->status !== 'posted') {
                throw new BusinessException(
                    errorCode: 'JOURNAL_NOT_POSTED',
                    status: 422,
                );
            }

            if ($original->reversal !== null) {
                throw new BusinessException(
                    errorCode: 'JOURNAL_ALREADY_REVERSED',
                    status: 422,
                );
            }

            $this->assertBalanced($original);

            $reversalDate = now()->toDateString();
            $reversalPeriod = $this->resolveAccountingPeriod($reversalDate);

            if (
                ($reversalSourceType === null) !==
                ($reversalSourceId === null)
            ) {
                throw new InvalidArgumentException(
                    'Source type dan source ID reversal harus diberikan bersamaan.'
                );
            }

            $reversal = $this->repository->createDraft([
                'journal_number' => $this->documentSequenceService
                    ->nextDocumentNumber('JE', $reversalDate),
                'journal_date' => $reversalDate,
                'accounting_period_id' => $reversalPeriod->id,
                'source_type' => $reversalSourceType ?? 'journal_reversal',
                'source_id' => $reversalSourceId ?? $original->id,
                'description' => 'Reversal jurnal '.$original->journal_number,
                'reversal_of_id' => $original->id,
            ]);

            $reversalLines = [];

            foreach ($original->lines as $line) {
                $reversalLines[] = [
                    'account_id' => $line->account_id,
                    'cost_center_id' => $line->cost_center_id,
                    'department_id' => $line->department_id,
                    'description' => $line->description,
                    'debit' => $this->money((string) $line->credit),
                    'credit' => $this->money((string) $line->debit),
                ];
            }

            $this->repository->addLines($reversal, $reversalLines);

            $reversal = $this->repository->findForUpdate($reversal->id);

            if ($reversal === null) {
                throw new BusinessException(
                    errorCode: 'JOURNAL_NOT_FOUND',
                    status: 404,
                );
            }

            $this->assertBalanced($reversal);

            $this->assertExactReversal($original, $reversal);

            $postedReversal = $this->repository->markAsPosted(
                $reversal,
                $postedBy
            );

            $this->repository->markAsReversed($original);

            return $postedReversal;
        }, 5);
    }

    /**
     * Memastikan jurnal reversal merupakan kebalikan persis
     * dari seluruh Journal Lines jurnal asal.
     */
    private function assertExactReversal(
        JournalEntry $original,
        JournalEntry $reversal
    ): void {
        if ((int) $reversal->reversal_of_id !== (int) $original->id) {
            throw new BusinessException(
                errorCode: 'JOURNAL_REVERSAL_INVALID',
                status: 422,
            );
        }

        if ($original->lines->count() !== $reversal->lines->count()) {
            throw new BusinessException(
                errorCode: 'JOURNAL_REVERSAL_INVALID',
                status: 422,
            );
        }

        $originalLines = $original->lines
            ->sortBy('id')
            ->values();

        $reversalLines = $reversal->lines
            ->sortBy('id')
            ->values();

        foreach ($originalLines as $index => $originalLine) {
            $reversalLine = $reversalLines[$index];

            $sameAccount =
                (int) $originalLine->account_id ===
                (int) $reversalLine->account_id;

            $sameDimensions =
                (int) ($originalLine->cost_center_id ?? 0) ===
                (int) ($reversalLine->cost_center_id ?? 0)
                &&
                (int) ($originalLine->department_id ?? 0) ===
                (int) ($reversalLine->department_id ?? 0);

            $sameDebitCredit = (
                bccomp(
                    $this->money((string) $originalLine->debit),
                    $this->money((string) $reversalLine->credit),
                    2
                ) === 0
            ) && (
                bccomp(
                    $this->money((string) $originalLine->credit),
                    $this->money((string) $reversalLine->debit),
                    2
                ) === 0
            );

            if (
                ! $sameAccount ||
                ! $sameDimensions ||
                ! $sameDebitCredit
            ) {
                throw new BusinessException(
                    errorCode: 'JOURNAL_REVERSAL_INVALID',
                    status: 422,
                );
            }
        }
    }

    /**
     * Memastikan jurnal masih berstatus draft.
     */
    private function ensureDraft(JournalEntry $journal): void
    {
        if ($journal->status !== 'draft') {
            throw new BusinessException(
                errorCode: 'JOURNAL_NOT_DRAFT',
                status: 422,
            );
        }
    }

    /**
     * Memvalidasi satu baris jurnal.
     */
    private function validateLine(array $line): array
    {
        // 1. Validasi COA.
        $accountId = (int) ($line['account_id'] ?? 0);

        $account = Account::query()
            ->whereKey($accountId)
            ->where('is_active', true)
            ->first();

        if (
            $account === null ||
            Account::getAccountCodeLevel((string) $account->code) !== 4
        ) {
            throw new BusinessException(
                errorCode: 'JOURNAL_ACCOUNT_INVALID',
                status: 422,
            );
        }

        // 2. Validasi Cost Center.
        $costCenterId = $this->validateCostCenter(
            $line['cost_center_id'] ?? null
        );

        // 3. Validasi Department.
        $departmentId = $this->validateDepartment(
            $line['department_id'] ?? null
        );

        // 4. Validasi nominal.
        $debit = $this->money((string) ($line['debit'] ?? '0'));
        $credit = $this->money((string) ($line['credit'] ?? '0'));

        $debitPositive = bccomp($debit, '0.00', 2) > 0;
        $creditPositive = bccomp($credit, '0.00', 2) > 0;

        if ($debitPositive === $creditPositive) {
            throw new BusinessException(
                errorCode: 'JOURNAL_LINE_INVALID',
                status: 422,
            );
        }

        return [
            'account_id' => $account->id,
            'cost_center_id' => $costCenterId,
            'department_id' => $departmentId,
            'description' => $line['description'] ?? null,
            'debit' => $debit,
            'credit' => $credit,
        ];
    }

    /**
     * Memvalidasi Cost Center.
     */
    private function validateCostCenter(mixed $costCenterId): ?int
    {
        if ($costCenterId === null || $costCenterId === '') {
            return null;
        }

        if (
            ! filter_var(
                $costCenterId,
                FILTER_VALIDATE_INT
            ) ||
            (int) $costCenterId <= 0
        ) {
            throw new BusinessException(
                errorCode: 'JOURNAL_COST_CENTER_INVALID',
                status: 422,
            );
        }

        $costCenter = CostCenter::query()
            ->whereKey((int) $costCenterId)
            ->where('is_active', true)
            ->first();

        if ($costCenter === null) {
            throw new BusinessException(
                errorCode: 'JOURNAL_COST_CENTER_INVALID',
                status: 422,
            );
        }

        return (int) $costCenter->id;
    }

    /**
     * Memvalidasi Department.
     */
    private function validateDepartment(mixed $departmentId): ?int
    {
        if ($departmentId === null || $departmentId === '') {
            return null;
        }

        if (
            ! filter_var(
                $departmentId,
                FILTER_VALIDATE_INT
            ) ||
            (int) $departmentId <= 0
        ) {
            throw new BusinessException(
                errorCode: 'JOURNAL_DEPARTMENT_INVALID',
                status: 422,
            );
        }

        $department = Department::query()
            ->whereKey((int) $departmentId)
            ->where('is_active', true)
            ->first();

        if ($department === null) {
            throw new BusinessException(
                errorCode: 'JOURNAL_DEPARTMENT_INVALID',
                status: 422,
            );
        }

        return (int) $department->id;
    }

    /**
     * Memastikan seluruh baris jurnal valid dan total debit sama
     * dengan total kredit.
     *
     * $validateActiveAccounts:
     * - true  : COA harus aktif dan level 4.
     *           Cost Center dan Department yang diisi harus aktif.
     * - false : hanya validasi struktur nominal dan keseimbangan.
     */
    private function assertBalanced(
        JournalEntry $journal,
        bool $validateActiveAccounts = false
    ): void {
        if ($journal->lines->isEmpty()) {
            throw new BusinessException(
                errorCode: 'JOURNAL_LINES_EMPTY',
                status: 422,
            );
        }

        $totalDebit = '0.00';
        $totalCredit = '0.00';

        foreach ($journal->lines as $line) {
            $debit = $this->money((string) $line->debit);
            $credit = $this->money((string) $line->credit);

            $debitPositive = bccomp($debit, '0.00', 2) > 0;
            $creditPositive = bccomp($credit, '0.00', 2) > 0;

            // Setiap baris harus memiliki debit XOR kredit.
            if ($debitPositive === $creditPositive) {
                throw new BusinessException(
                    errorCode: 'JOURNAL_LINE_INVALID',
                    status: 422,
                );
            }

            if ($validateActiveAccounts) {
                // Validasi COA.
                $account = Account::query()
                    ->whereKey($line->account_id)
                    ->where('is_active', true)
                    ->first();

                if (
                    $account === null ||
                    Account::getAccountCodeLevel(
                        (string) $account->code
                    ) !== 4
                ) {
                    throw new BusinessException(
                        errorCode: 'JOURNAL_ACCOUNT_INVALID',
                        status: 422,
                    );
                }

                // Validasi Cost Center jika diisi.
                if ($line->cost_center_id !== null) {
                    $costCenter = CostCenter::query()
                        ->whereKey($line->cost_center_id)
                        ->where('is_active', true)
                        ->exists();

                    if (! $costCenter) {
                        throw new BusinessException(
                            errorCode: 'JOURNAL_COST_CENTER_INVALID',
                            status: 422,
                        );
                    }
                }

                // Validasi Department jika diisi.
                if ($line->department_id !== null) {
                    $department = Department::query()
                        ->whereKey($line->department_id)
                        ->where('is_active', true)
                        ->exists();

                    if (! $department) {
                        throw new BusinessException(
                            errorCode: 'JOURNAL_DEPARTMENT_INVALID',
                            status: 422,
                        );
                    }
                }
            }

            $totalDebit = bcadd($totalDebit, $debit, 2);
            $totalCredit = bcadd($totalCredit, $credit, 2);
        }

        if (bccomp($totalDebit, $totalCredit, 2) !== 0) {
            throw new BusinessException(
                errorCode: 'JOURNAL_NOT_BALANCED',
                status: 422,
            );
        }
    }

    /**
     * Memastikan periode jurnal masih terbuka.
     *
     * Row lock mencegah periode ditutup secara bersamaan
     * ketika proses posting jurnal berlangsung.
     */
    private function assertPeriodOpen(JournalEntry $journal): void
    {
        $period = AccountingPeriod::query()
            ->whereKey($journal->accounting_period_id)
            ->where('status', 'open')
            ->whereDate('start_date', '<=', $journal->journal_date)
            ->whereDate('end_date', '>=', $journal->journal_date)
            ->lockForUpdate()
            ->first();

        if ($period === null) {
            throw new BusinessException(
                errorCode: 'JOURNAL_PERIOD_NOT_OPEN',
                status: 422,
            );
        }
    }

    /**
     * Menentukan Accounting Period berdasarkan tanggal jurnal.
     *
     * Periode dikunci agar statusnya tidak berubah selama
     * proses pembuatan jurnal berlangsung.
     */
    private function resolveAccountingPeriod(
        string $journalDate
    ): AccountingPeriod {
        $periods = AccountingPeriod::query()
            ->whereDate('start_date', '<=', $journalDate)
            ->whereDate('end_date', '>=', $journalDate)
            ->lockForUpdate()
            ->get();

        if ($periods->count() > 1) {
            throw new BusinessException(
                errorCode: 'ACCOUNTING_PERIOD_OVERLAPPING',
                status: 422,
            );
        }

        $period = $periods->first();

        if ($period === null || $period->status !== 'open') {
            throw new BusinessException(
                errorCode: 'JOURNAL_PERIOD_NOT_OPEN',
                status: 422,
            );
        }

        return $period;
    }

    /**
     * Normalisasi nominal menjadi format decimal dua digit.
     */
    private function money(string $value): string
    {
        $value = trim($value);

        if (! preg_match('/^\d{1,16}(?:\.\d{1,2})?$/', $value)) {
            throw new BusinessException(
                errorCode: 'JOURNAL_LINE_INVALID',
                status: 422,
            );
        }

        return bcadd($value, '0', 2);
    }
}
