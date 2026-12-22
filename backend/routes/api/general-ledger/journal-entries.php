<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\GeneralLedger\JournalEntryController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:api')
    ->prefix('journal-entries')
    ->name('journal_entries.')
    ->group(function () {
        // Menampilkan daftar jurnal
        Route::get('/', [JournalEntryController::class, 'index'])
            ->middleware('permission:journal_entries.view')
            ->name('index');

        // Menampilkan detail jurnal
        Route::get('/{journal_entry}', [JournalEntryController::class, 'show'])
            ->whereNumber('journal_entry')
            ->middleware('permission:journal_entries.view')
            ->name('show');

        // Membuat jurnal baru dengan status draft
        Route::post('/', [JournalEntryController::class, 'store'])
            ->middleware('permission:journal_entries.create')
            ->name('store');

        Route::put('/{journal_entry}', [JournalEntryController::class, 'update'])
            ->whereNumber('journal_entry')
            ->middleware('permission:journal_entries.update')
            ->name('update');

        Route::delete('/{journal_entry}', [JournalEntryController::class, 'destroy'])
            ->whereNumber('journal_entry')
            ->middleware('permission:journal_entries.delete')
            ->name('destroy');

        // Menambahkan detail/baris jurnal
        Route::post('/{journal_entry}/lines', [JournalEntryController::class, 'addLines'])
            ->middleware('permission:journal_entries.update')
            ->name('lines.store');

        // Memvalidasi keseimbangan debit dan kredit
        Route::post('/{journal_entry}/validate-balance', [JournalEntryController::class, 'validateBalance'])
            ->middleware('permission:journal_entries.validate')
            ->name('validate-balance');

        // Posting jurnal
        Route::post('/{journal_entry}/post', [JournalEntryController::class, 'post'])
            ->middleware('permission:journal_entries.post')
            ->name('post');

        // Membuat jurnal reversal
        Route::post('/{journal_entry}/reverse', [JournalEntryController::class, 'reverse'])
            ->middleware('permission:journal_entries.reverse')
            ->name('reverse');
    });
