<?php

use App\Http\Controllers\Api\V1\CashManagement\DocumentSequenceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Document Sequence Routes
|--------------------------------------------------------------------------
|
| Sequence rows are initialized automatically when a document number is
| generated. This API only provides monitoring and safe counter advancement.
|
*/

Route::middleware('auth:api')
    ->prefix('document-sequences')
    ->name('document_sequences.')
    ->group(function () {
        Route::get('/', [DocumentSequenceController::class, 'index'])
            ->middleware('permission:document_sequences.view')
            ->name('index');

        Route::get('/{document_sequence}', [DocumentSequenceController::class, 'show'])
            ->whereNumber('document_sequence')
            ->middleware('permission:document_sequences.view')
            ->name('show');

        Route::patch('/{document_sequence}', [DocumentSequenceController::class, 'update'])
            ->whereNumber('document_sequence')
            ->middleware('permission:document_sequences.update')
            ->name('update');
    });
