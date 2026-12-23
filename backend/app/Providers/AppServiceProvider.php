<?php

namespace App\Providers;

use App\Models\Menu;
use App\Models\Permission;
use App\Observers\MenuObserver;
use App\Observers\PermissionObserver;
use App\Repositories\AccountReceivable\ArInvoiceRepository;
use App\Repositories\AccountReceivable\Contracts\ArInvoiceRepositoryInterface;
use App\Repositories\CashManagement\CashBankBalanceRepository;
use App\Repositories\CashManagement\CashBankTransactionRepository;
use App\Repositories\CashManagement\CashBankTransferRepository;
use App\Repositories\CashManagement\Contracts\CashBankBalanceRepositoryInterface;
use App\Repositories\CashManagement\Contracts\CashBankTransactionRepositoryInterface;
use App\Repositories\CashManagement\Contracts\CashBankTransferRepositoryInterface;
use App\Repositories\CashManagement\Contracts\DocumentSequenceRepositoryInterface;
use App\Repositories\CashManagement\DocumentSequenceRepository;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\GeneralLedger\Contracts\GeneralLedgerRepositoryInterface;
use App\Repositories\GeneralLedger\Contracts\JournalPostingRepositoryInterface;
use App\Repositories\GeneralLedger\GeneralLedgerRepository;
use App\Repositories\GeneralLedger\Contracts\TrialBalanceRepositoryInterface;
use App\Repositories\GeneralLedger\TrialBalanceRepository;
use App\Repositories\GeneralLedger\JournalPostingRepository;
use App\Repositories\Permission\Contracts\PermissionRepositoryInterface;
use App\Repositories\Permission\PermissionRepository;
use App\Repositories\RolePermission\Contracts\RolePermissionRepositoryInterface;
use App\Repositories\RolePermission\RolePermissionRepository;
use App\Repositories\UserRepository;
use App\Services\AccountReceivable\ArInvoiceService;
use App\Services\AccountReceivable\Contracts\ArInvoiceServiceInterface;
use App\Services\Authentication\AuthenticationService;
use App\Services\Authentication\Contracts\AuthenticationServiceInterface;
use App\Services\Authentication\Contracts\PasswordResetServiceInterface;
use App\Services\Authentication\PasswordResetService;
use App\Services\Authorization\AuthorizationService;
use App\Services\Authorization\Contracts\AuthorizationServiceInterface;
use App\Services\Budget\BudgetLineService;
use App\Services\Budget\BudgetService;
use App\Services\Budget\Contracts\BudgetLineServiceInterface;
use App\Services\Budget\Contracts\BudgetServiceInterface;
use App\Services\CashManagement\CashBankBalanceService;
use App\Services\CashManagement\CashBankTransactionService;
use App\Services\CashManagement\CashBankTransferService;
use App\Services\CashManagement\Contracts\CashBankBalanceServiceInterface;
use App\Services\CashManagement\Contracts\CashBankTransactionServiceInterface;
use App\Services\CashManagement\Contracts\CashBankTransferServiceInterface;
use App\Services\CashManagement\Contracts\DocumentSequenceServiceInterface;
use App\Services\CashManagement\DocumentSequenceService;
use App\Services\GeneralLedger\Contracts\GeneralLedgerServiceInterface;
use App\Services\GeneralLedger\Contracts\JournalPostingServiceInterface;
use App\Services\GeneralLedger\GeneralLedgerService;
use App\Services\GeneralLedger\Contracts\TrialBalanceServiceInterface;
use App\Services\GeneralLedger\TrialBalanceService;
use App\Services\GeneralLedger\JournalPostingService;
use App\Services\Master\AccountingPeriodService;
use App\Services\Master\AccountService;
use App\Services\Master\CashBankAccountService;
use App\Services\Master\Contracts\AccountingPeriodServiceInterface;
use App\Services\Master\Contracts\AccountServiceInterface;
use App\Services\Master\Contracts\CashBankAccountServiceInterface;
use App\Services\Master\Contracts\CostCenterServiceInterface;
use App\Services\Master\Contracts\CustomerServiceInterface;
use App\Services\Master\Contracts\DepartmentServiceInterface;
use App\Services\Master\Contracts\FiscalYearServiceInterface;
use App\Services\Master\Contracts\TaxCodeServiceInterface;
use App\Services\Master\Contracts\VendorServiceInterface;
use App\Services\Master\CostCenterService;
use App\Services\Master\CustomerService;
use App\Services\Master\DepartmentService;
use App\Services\Master\FiscalYearService;
use App\Services\Master\TaxCodeService;
use App\Services\Master\VendorService;
use App\Services\Menu\Contracts\CurrentUserMenuServiceInterface;
use App\Services\Menu\Contracts\MenuRoleServiceInterface;
use App\Services\Menu\Contracts\MenuServiceInterface;
use App\Services\Menu\CurrentUserMenuService;
use App\Services\Menu\MenuRoleService;
use App\Services\Menu\MenuService;
use App\Services\Permission\Contracts\PermissionServiceInterface;
use App\Services\Permission\PermissionService;
use App\Services\Role\Contracts\RoleServiceInterface;
use App\Services\Role\RoleService;
use App\Services\RolePermission\Contracts\RolePermissionServiceInterface;
use App\Services\RolePermission\RolePermissionService;
use App\Services\User\Contracts\UserManagementServiceInterface;
use App\Services\User\UserManagementService;
use Illuminate\Support\ServiceProvider;
use App\Repositories\AccountReceivable\ArReceiptRepository;
use App\Repositories\AccountReceivable\Contracts\ArReceiptRepositoryInterface;
use App\Services\AccountReceivable\ArReceiptService;
use App\Services\AccountReceivable\Contracts\ArReceiptServiceInterface;
use App\Repositories\AccountReceivable\ArOutstandingRepository;
use App\Repositories\AccountReceivable\Contracts\ArOutstandingRepositoryInterface;
use App\Services\AccountReceivable\ArOutstandingService;
use App\Services\AccountReceivable\Contracts\ArOutstandingServiceInterface;

use App\Repositories\AccountReceivable\ArAgingRepository;
use App\Repositories\AccountReceivable\Contracts\ArAgingRepositoryInterface;

use App\Services\AccountReceivable\ArAgingService;
use App\Services\AccountReceivable\Contracts\ArAgingServiceInterface;

use App\Repositories\AccountReceivable\ArMonitoringRepository;
use App\Repositories\AccountReceivable\Contracts\ArMonitoringRepositoryInterface;

use App\Services\AccountReceivable\ArMonitoringService;
use App\Services\AccountReceivable\Contracts\ArMonitoringServiceInterface;


use App\Repositories\AccountPayable\ApBillRepository;
use App\Repositories\AccountPayable\Contracts\ApBillRepositoryInterface;
use App\Services\AccountPayable\ApBillService;
use App\Services\AccountPayable\Contracts\ApBillServiceInterface;

// Accounts Payable - Payment
use App\Repositories\AccountPayable\ApPaymentRepository;
use App\Repositories\AccountPayable\Contracts\ApPaymentRepositoryInterface;
use App\Services\AccountPayable\ApPaymentService;
use App\Services\AccountPayable\Contracts\ApPaymentServiceInterface;

use App\Repositories\AccountPayable\ApAgingRepository;
use App\Repositories\AccountPayable\Contracts\ApAgingRepositoryInterface;
use App\Services\AccountPayable\ApAgingService;
use App\Services\AccountPayable\Contracts\ApAgingServiceInterface;

use App\Repositories\AccountPayable\ApOutstandingRepository;
use App\Repositories\AccountPayable\Contracts\ApOutstandingRepositoryInterface;

use App\Services\AccountPayable\ApOutstandingService;
use App\Services\AccountPayable\Contracts\ApOutstandingServiceInterface;

use App\Repositories\AccountPayable\ApMonitoringRepository;
use App\Repositories\AccountPayable\Contracts\ApMonitoringRepositoryInterface;
use App\Services\AccountPayable\ApMonitoringService;
use App\Services\AccountPayable\Contracts\ApMonitoringServiceInterface;

use App\Repositories\FinancialReports\Contracts\FinancialReportsRepositoryInterface;
use App\Repositories\FinancialReports\FinancialReportsRepository;
use App\Services\FinancialReports\Contracts\FinancialReportsServiceInterface;
use App\Services\FinancialReports\FinancialReportsService;

use App\Services\Dashboard\Contracts\DashboardServiceInterface;
use App\Services\Dashboard\DashboardService;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Repositories Binding
        $this->app->bind(
            UserRepositoryInterface::class,
            UserRepository::class
        );

        // Services Binding
        $this->app->bind(
            AuthenticationServiceInterface::class,
            AuthenticationService::class,
        );

        $this->app->bind(
            PasswordResetServiceInterface::class,
            PasswordResetService::class,
        );

        $this->app->bind(
            UserManagementServiceInterface::class,
            UserManagementService::class
        );

        $this->app->bind(
            RoleServiceInterface::class,
            RoleService::class
        );

        $this->app->bind(
            MenuServiceInterface::class,
            MenuService::class
        );

        $this->app->bind(
            MenuRoleServiceInterface::class,
            MenuRoleService::class
        );

        $this->app->bind(
            CurrentUserMenuServiceInterface::class,
            CurrentUserMenuService::class
        );

        $this->app->bind(
            PermissionRepositoryInterface::class,
            PermissionRepository::class
        );

        $this->app->bind(
            PermissionServiceInterface::class,
            PermissionService::class
        );

        $this->app->bind(
            RolePermissionRepositoryInterface::class,
            RolePermissionRepository::class
        );

        $this->app->bind(
            RolePermissionServiceInterface::class,
            RolePermissionService::class
        );

        $this->app->bind(
            AuthorizationServiceInterface::class,
            AuthorizationService::class
        );

        // Master Services Binding
        $this->app->bind(
            AccountServiceInterface::class,
            AccountService::class
        );

        $this->app->bind(
            CostCenterServiceInterface::class,
            CostCenterService::class
        );

        $this->app->bind(
            DepartmentServiceInterface::class,
            DepartmentService::class
        );

        $this->app->bind(
            CashBankAccountServiceInterface::class,
            CashBankAccountService::class
        );
        $this->app->bind(
            TaxCodeServiceInterface::class,
            TaxCodeService::class
        );
        $this->app->bind(
            VendorServiceInterface::class,
            VendorService::class
        );
        $this->app->bind(
            CustomerServiceInterface::class,
            CustomerService::class
        );
        $this->app->bind(
            FiscalYearServiceInterface::class,
            FiscalYearService::class
        );

        $this->app->bind(
            BudgetServiceInterface::class,
            BudgetService::class
        );
        $this->app->bind(
            BudgetLineServiceInterface::class,
            BudgetLineService::class
        );

        $this->app->bind(
            AccountingPeriodServiceInterface::class,
            AccountingPeriodService::class
        );

        // Cash Management (FR-CM)
        $this->app->bind(
            DocumentSequenceRepositoryInterface::class,
            DocumentSequenceRepository::class
        );

        $this->app->bind(
            DocumentSequenceServiceInterface::class,
            DocumentSequenceService::class
        );

        $this->app->bind(
            CashBankTransactionRepositoryInterface::class,
            CashBankTransactionRepository::class
        );

        $this->app->bind(
            CashBankTransactionServiceInterface::class,
            CashBankTransactionService::class
        );

        $this->app->bind(
            CashBankTransferRepositoryInterface::class,
            CashBankTransferRepository::class
        );

        $this->app->bind(
            CashBankTransferServiceInterface::class,
            CashBankTransferService::class
        );

        // General Ledger Repositories Binding
        $this->app->bind(
            JournalPostingRepositoryInterface::class,
            JournalPostingRepository::class
        );

        // General Ledger Services Binding
        $this->app->bind(
            JournalPostingServiceInterface::class,
            JournalPostingService::class
        );

        $this->app->bind(
            GeneralLedgerRepositoryInterface::class,
            GeneralLedgerRepository::class
        );

        $this->app->bind(
            GeneralLedgerServiceInterface::class,
            GeneralLedgerService::class
        );

        // Trial Balance
        $this->app->bind(
            TrialBalanceRepositoryInterface::class,
            TrialBalanceRepository::class
        );

        $this->app->bind(
            TrialBalanceServiceInterface::class,
            TrialBalanceService::class
        );

        // Cash & Bank Balance
        $this->app->bind(
            CashBankBalanceRepositoryInterface::class,
            CashBankBalanceRepository::class
        );

        $this->app->bind(
            CashBankBalanceServiceInterface::class,
            CashBankBalanceService::class
        );

        // Accounts Receivable - Receipt
        $this->app->bind(
            ArInvoiceRepositoryInterface::class,
            ArInvoiceRepository::class
        );

        $this->app->bind(
            ArInvoiceServiceInterface::class,
            ArInvoiceService::class
        );

        $this->app->bind(
            ArReceiptRepositoryInterface::class,
            ArReceiptRepository::class
        );

        $this->app->bind(
            ArReceiptServiceInterface::class,
            ArReceiptService::class
        );

        $this->app->bind(
            ArOutstandingRepositoryInterface::class,
            ArOutstandingRepository::class
        );

        $this->app->bind(
            ArOutstandingServiceInterface::class,
            ArOutstandingService::class
        );

        // Binding repository AR Aging
        $this->app->bind(
            ArAgingRepositoryInterface::class,
            ArAgingRepository::class
        );

        $this->app->bind(
            ArAgingServiceInterface::class,
            ArAgingService::class
        );

        $this->app->bind(
            ArMonitoringRepositoryInterface::class,
            ArMonitoringRepository::class
        );

        $this->app->bind(
            ArMonitoringServiceInterface::class,
            ArMonitoringService::class
        );

        // Accounts Payable - Bill
        $this->app->bind(
            ApBillRepositoryInterface::class,
            ApBillRepository::class
        );

        $this->app->bind(
            ApBillServiceInterface::class,
            ApBillService::class
        );

        // Accounts Payable - Payment
        $this->app->bind(
            ApPaymentRepositoryInterface::class,
            ApPaymentRepository::class
        );

        $this->app->bind(
            ApPaymentServiceInterface::class,
            ApPaymentService::class
        );

        // Accounts Payable - Aging
        $this->app->bind(
            ApAgingRepositoryInterface::class,
            ApAgingRepository::class
        );

        $this->app->bind(
            ApAgingServiceInterface::class,
            ApAgingService::class
        );

        // Accounts Payable - Outstanding
        $this->app->bind(
            ApOutstandingRepositoryInterface::class,
            ApOutstandingRepository::class
        );

        $this->app->bind(
            ApOutstandingServiceInterface::class,
            ApOutstandingService::class
        );

        $this->app->bind(
            ApMonitoringRepositoryInterface::class,
            ApMonitoringRepository::class
        );

        $this->app->bind(
            ApMonitoringServiceInterface::class,
            ApMonitoringService::class
        );

        // Financial Reports
        $this->app->bind(
            FinancialReportsRepositoryInterface::class,
            FinancialReportsRepository::class
        );

        $this->app->bind(
            FinancialReportsServiceInterface::class,
            FinancialReportsService::class
        );

        $this->app->bind(
            DashboardServiceInterface::class,
            DashboardService::class
        );

    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Permission::observe(PermissionObserver::class);
        Menu::observe(MenuObserver::class);
    }
}
