<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\GeneralLedger;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\GeneralLedger\IndexJournalEntryRequest;
use App\Http\Requests\Api\V1\GeneralLedger\StoreJournalEntryRequest;
use App\Http\Requests\Api\V1\GeneralLedger\StoreJournalLinesRequest;
use App\Http\Requests\Api\V1\GeneralLedger\UpdateJournalEntryRequest;
use App\Http\Resources\Api\V1\GeneralLedger\JournalEntryResource;
use App\Services\GeneralLedger\Contracts\JournalPostingServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class JournalEntryController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        private readonly JournalPostingServiceInterface $service
    ) {
        parent::__construct($apiResponse);
    }

    /**
     * Menampilkan daftar jurnal.
     */
    public function index(IndexJournalEntryRequest $request)
    {
        $journals = $this->service->paginate(
            $request->validated()
        );

        return $this->collection(
            JournalEntryResource::collection($journals)
        );
    }

    /**
     * Menampilkan detail jurnal.
     */
    public function show(int $journal_entry)
    {
        $journal = $this->service->findById($journal_entry);

        return $this->success(
            new JournalEntryResource($journal)
        );
    }

    /**
     * Membuat Journal Entry baru dengan status draft.
     */
    public function store(StoreJournalEntryRequest $request)
    {
        $journal = $this->service->createDraft(
            $request->validated()
        );

        return $this->created(
            new JournalEntryResource($journal)
        );
    }

    public function update(UpdateJournalEntryRequest $request, int $journal_entry)
    {
        $journal = $this->service->updateDraft($journal_entry, $request->validated());

        return $this->success(new JournalEntryResource($journal));
    }

    public function destroy(Request $request, int $journal_entry)
    {
        $data = $request->validate([
            'draft_version' => ['required', 'integer', 'min:1'],
        ]);

        $this->service->deleteDraft($journal_entry, (int) $data['draft_version']);

        return $this->noContent();
    }

    /**
     * Menambahkan Journal Lines ke Journal Entry draft.
     */
    public function addLines(
        StoreJournalLinesRequest $request,
        int $journal_entry
    ) {
        $journal = $this->service->addLines(
            $journal_entry,
            $request->validated()['lines']
        );

        return $this->success(
            new JournalEntryResource($journal)
        );
    }

    /**
     * Memvalidasi keseimbangan Journal Entry.
     */
    public function validateBalance(int $journal_entry)
    {
        $isBalanced = $this->service->validateBalance(
            $journal_entry
        );

        return $this->success([
            'journal_entry_id' => $journal_entry,
            'balanced' => $isBalanced,
        ]);
    }

    /**
     * Memposting Journal Entry draft.
     */
    public function post(int $journal_entry)
    {
        $postedBy = (int) Auth::id();

        $journal = $this->service->post(
            $journal_entry,
            $postedBy
        );

        return $this->success(
            new JournalEntryResource($journal)
        );
    }

    /**
     * Membuat jurnal reversal dari jurnal posted.
     */
    public function reverse(int $journal_entry)
    {
        $postedBy = (int) Auth::id();

        $reversal = $this->service->reverse(
            $journal_entry,
            $postedBy
        );

        return $this->created(
            new JournalEntryResource($reversal)
        );
    }
}
