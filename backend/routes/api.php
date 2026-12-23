<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1 Routes
|--------------------------------------------------------------------------
*/

Route::prefix('v1')
    ->name('api.v1.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Developer & B2B
        |--------------------------------------------------------------------------
        */

        require __DIR__.'/api/developer.php';
        require __DIR__.'/api/bootstrap.php';
        require __DIR__.'/api/licenses.php';
        require __DIR__.'/api/tenant.php';

        /*
        |--------------------------------------------------------------------------
        | Authentication & Foundation
        |--------------------------------------------------------------------------
        */

        require __DIR__.'/api/auth.php';
        require __DIR__.'/api/foundation.php';
        require __DIR__.'/api/dashboard.php';

        /*
        |--------------------------------------------------------------------------
        | Application Management & RBAC
        |--------------------------------------------------------------------------
        */

        require __DIR__.'/api/users.php';
        require __DIR__.'/api/roles.php';
        require __DIR__.'/api/menus.php';
        require __DIR__.'/api/permissions.php';
        require __DIR__.'/api/role-permissions.php';

        /*
        |--------------------------------------------------------------------------
        | Master Keuangan (FR-MST)
        |--------------------------------------------------------------------------
        */

        require __DIR__.'/api/master/accounts.php';
        require __DIR__.'/api/master/cost-centers.php';
        require __DIR__.'/api/master/departments.php';
        require __DIR__.'/api/master/cash-bank-accounts.php';
        require __DIR__.'/api/master/tax-codes.php';
        require __DIR__.'/api/master/vendors.php';
        require __DIR__.'/api/master/customers.php';
        require __DIR__.'/api/master/fiscal-years.php';
        require __DIR__.'/api/master/accounting-periods.php';

        /*
        |--------------------------------------------------------------------------
        | Cash Management (FR-CM)
        |--------------------------------------------------------------------------
        */
        require __DIR__.'/api/cash-management/document-sequences.php';
        require __DIR__.'/api/cash-management/cash-bank-transactions.php';
        require __DIR__.'/api/cash-management/cash-bank-transfer.php';
        require __DIR__.'/api/cash-management/cash-bank-balances.php';

        /*
        |--------------------------------------------------------------------------
        | General Ledger (FR-GL)
        |--------------------------------------------------------------------------
        */
        require __DIR__.'/api/general-ledger/journal-entries.php';
        require __DIR__.'/api/general-ledger/general-ledger.php';

        /*
        |--------------------------------------------------------------------------
        | Financial Reports (FR-REPORTS)
        |--------------------------------------------------------------------------
        */
        require __DIR__.'/api/financial-reports/financial-reports.php';

        /*
        |--------------------------------------------------------------------------
        | Budget Management (FR-BUD)
        |--------------------------------------------------------------------------
        */
        require __DIR__.'/api/budget-management/budgets.php';
        /*
        |--------------------------------------------------------------------------
        | Accounts Receivable (FR-AR)
        |--------------------------------------------------------------------------
        */
        require __DIR__.'/api/account-receivable/invoices.php';
        require __DIR__.'/api/account-receivable/receipts.php';
        require __DIR__.'/api/account-receivable/outstanding.php';
        require __DIR__.'/api/account-receivable/aging.php';
        require __DIR__.'/api/account-receivable/monitoring.php';

        /*
        |--------------------------------------------------------------------------
        | Accounts Payable (FR-AP)
        |--------------------------------------------------------------------------
        */
        require __DIR__.'/api/account-payable/bills.php';
        require __DIR__.'/api/account-payable/payments.php';
        require __DIR__.'/api/account-payable/aging.php';
        require __DIR__.'/api/account-payable/outstanding.php';
        require __DIR__.'/api/account-payable/monitoring.php';
    });

/*
|--------------------------------------------------------------------------
| Testing Routes
|--------------------------------------------------------------------------
|
| Testing routes must never be registered outside the testing environment.
|
*/

if (app()->environment('testing')) {
    require __DIR__.'/api/testing.php';
}
