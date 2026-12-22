import { createRouter, createWebHistory } from "vue-router";

import AuthLayout from "../layouts/AuthLayout.vue";
import AppLayout from "../layouts/AppLayout.vue";

import LoginView from "../views/auth/LoginView.vue";
import DashboardView from "../views/dashboard/DashboardView.vue";
import NotFoundView from "../views/NotFoundView.vue";
import ForbiddenView from "../views/ForbiddenView.vue";

import ForgotPasswordView from "../views/auth/ForgotPasswordView.vue";
import ResetPasswordView from "../views/auth/ResetPasswordView.vue";

import ChangePasswordView from "../views/auth/ChangePasswordView.vue";
import ProfileView from "../views/auth/ProfileView.vue";

import UsersView from "../views/administration/UsersView.vue";
import RolesView from "../views/administration/RolesView.vue";
import MenusView from "../views/administration/MenusView.vue";
import AccountsView from "../views/financial-masters/AccountsView.vue";
import CostCentersView from "../views/financial-masters/CostCentersView.vue";
import DepartmentsView from "../views/financial-masters/DepartmentsView.vue";
import CashBankAccountsView from "../views/financial-masters/CashBankAccountsView.vue";
import TaxCodesView from "../views/financial-masters/TaxCodesView.vue";
import VendorsView from "../views/financial-masters/VendorsView.vue";
import CustomersView from "../views/financial-masters/CustomersView.vue";
import FiscalYearsView from "../views/financial-masters/FiscalYearsView.vue";
import AccountingPeriodsView from "../views/financial-masters/AccountingPeriodsView.vue";
import DocumentSequencesView from "../views/cash-management/DocumentSequencesView.vue";
import CashBankTransactionsView from "../views/cash-management/CashBankTransactionsView.vue";
import CashBankTransfersView from "../views/cash-management/CashBankTransfersView.vue";
import CashBankBalancesView from "../views/cash-management/CashBankBalancesView.vue";
import GeneralLedgerView from "../views/general-ledger/GeneralLedgerView.vue";
import JournalEntriesView from "../views/journal-entries/JournalEntriesView.vue";
import JournalEntryDetailView from "../views/journal-entries/JournalEntryDetailView.vue";
import BudgetsView from "../views/budgets/BudgetsView.vue";

import ArInvoicesView from "../views/account-receivable/ArInvoicesView.vue";
import ArReceiptsView from "../views/account-receivable/ArReceiptsView.vue";
import ArOutstandingView from "../views/account-receivable/ArOutstandingView.vue";
import ArAgingView from "../views/account-receivable/ArAgingView.vue";
import ArMonitoringView from "../views/account-receivable/ArMonitoringView.vue";

import ApMonitoringView from "../views/account-payable/ApMonitoringView.vue";
import ApOutstandingView from "../views/account-payable/ApOutstandingView.vue";
import ApBillsView from "../views/account-payable/ApBillsView.vue";
import ApPaymentsView from "../views/account-payable/ApPaymentsView.vue";
import ApAgingView from "../views/account-payable/ApAgingView.vue";
import TrialBalanceView from "../views/general-ledger/TrialBalanceView.vue";

import IncomeStatementView from "../views/financial-reports/IncomeStatementView.vue";
import PostedTransactionsView from "../views/financial-reports/PostedTransactionsView.vue";
import BalanceSheetView from "../views/financial-reports/BalanceSheetView.vue";
import CashSummaryView from "../views/financial-reports/CashSummaryView.vue";
import ChangesInEquityView from "../views/financial-reports/ChangesInEquityView.vue";

import setupRouterGuards from "./guards";

const routes = [
  {
    path: "/login",
    component: AuthLayout,
    children: [
      {
        path: "",
        name: "login",
        component: LoginView,
        meta: {
          title: "Login",
          requiresAuth: false,
        },
      },
    ],
  },

  {
    path: "/forgot-password",
    component: AuthLayout,
    children: [
      {
        path: "",
        name: "forgot-password",
        component: ForgotPasswordView,
        meta: {
          title: "Lupa Password",
          requiresAuth: false,
        },
      },
    ],
  },

  {
    path: "/reset-password",
    component: AuthLayout,
    children: [
      {
        path: "",
        name: "reset-password",
        component: ResetPasswordView,
        meta: {
          title: "Reset Password",
          requiresAuth: false,
        },
      },
    ],
  },

  {
    path: "/",
    component: AppLayout,
    children: [
      {
        path: "",
        redirect: "/dashboard",
      },
      {
        path: "dashboard",
        name: "dashboard",
        component: DashboardView,
        meta: {
          title: "Dashboard",
          requiresAuth: true,
          permission: null,
          menuRouteName: "dashboard",
        },
      },
      {
        path: "profile",
        name: "profile",
        component: ProfileView,
        meta: {
          title: "Profil Pengguna",
          requiresAuth: true,
        },
      },
      {
        path: "change-password",
        name: "change-password",
        component: ChangePasswordView,
        meta: {
          title: "Ubah Password",
          requiresAuth: true,
        },
      },
      {
        path: "administration/users",
        name: "users",
        component: UsersView,
        meta: {
          title: "Manajemen Pengguna",
          requiresAuth: true,
          permission: "users.view",
          menuRouteName: "api.v1.users.index",
        },
      },
      {
        path: "administration/roles",
        name: "roles",
        component: RolesView,
        meta: {
          title: "Manajemen Roles",
          requiresAuth: true,
          permission: "roles.view",
          menuRouteName: "api.v1.roles.index",
        },
      },
      {
        path: "administration/menus",
        name: "menus",
        component: MenusView,
        meta: {
          title: "Manajemen Menu",
          requiresAuth: true,
          permission: "menus.view",
          menuRouteName: "api.v1.menus.index",
        },
      },
      // Master Keuangan (FR-MST)
      {
        path: "financial-masters/accounts",
        name: "accounts",
        component: AccountsView,
        meta: {
          title: "Chart of Accounts",
          requiresAuth: true,
          permission: "accounts.view",
          menuRouteName: "api.v1.accounts.index",
        },
      },
      {
        path: "financial-masters/cost-centers",
        name: "cost-centers",
        component: CostCentersView,
        meta: {
          title: "Cost Center",
          requiresAuth: true,
          permission: "cost_centers.view",
          menuRouteName: "api.v1.cost_centers.index",
        },
      },
      {
        path: "financial-masters/departments",
        name: "departments",
        component: DepartmentsView,
        meta: {
          title: "Department",
          requiresAuth: true,
          permission: "departments.view",
          menuRouteName: "api.v1.departments.index",
        },
      },
      {
        path: "financial-masters/cash-bank-accounts",
        name: "cash-bank-accounts",
        component: CashBankAccountsView,
        meta: {
          title: "Cash & Bank Account",
          requiresAuth: true,
          permission: "cash_bank_accounts.view",
          menuRouteName: "api.v1.cash_bank_accounts.index",
        },
      },
      {
        path: "financial-masters/tax-codes",
        name: "tax-codes",
        component: TaxCodesView,
        meta: {
          title: "Tax Code",
          requiresAuth: true,
          permission: "tax_codes.view",
          menuRouteName: "api.v1.tax_codes.index",
        },
      },
      {
        path: "financial-masters/vendors",
        name: "vendors",
        component: VendorsView,
        meta: {
          title: "Vendor",
          requiresAuth: true,
          permission: "vendors.view",
          menuRouteName: "api.v1.vendors.index",
        },
      },
      {
        path: "financial-masters/customers",
        name: "customers",
        component: CustomersView,
        meta: {
          title: "Customer",
          requiresAuth: true,
          permission: "customers.view",
          menuRouteName: "api.v1.customers.index",
        },
      },
      {
        path: "financial-masters/fiscal-years",
        name: "fiscal-years",
        component: FiscalYearsView,
        meta: {
          title: "Fiscal Year",
          requiresAuth: true,
          permission: "fiscal_years.view",
          menuRouteName: "api.v1.fiscal-years.index",
        },
      },
      {
        path: "financial-masters/accounting-periods",
        name: "accounting-periods",
        component: AccountingPeriodsView,
        meta: {
          title: "Accounting Period",
          requiresAuth: true,
          permission: "accounting_periods.view",
          menuRouteName: "api.v1.accounting-periods.index",
        },
      },
      {
        path: "financial-masters/budgets",
        name: "budgets",
        component: BudgetsView,
        meta: {
          title: "Budget",
          requiresAuth: true,
          permission: "budget.view",
          menuRouteName: "api.v1.budgets.index",
        },
      },
      // Cash Management (FR-CM)
      {
        path: "cash-management/document-sequences",
        name: "document-sequences",
        component: DocumentSequencesView,
        meta: {
          title: "Document Sequences",
          requiresAuth: true,
          permission: "document_sequences.view",
          menuRouteName: "api.v1.document_sequences.index",
        },
      },
      {
        path: "cash-management/cash-bank-transactions",
        name: "cash-bank-transactions",
        component: CashBankTransactionsView,
        meta: {
          title: "Cash Bank Transactions",
          requiresAuth: true,
          permission: "cash_bank_transactions.view",
          menuRouteName: "api.v1.cash_bank_transactions.index",
        },
      },
      {
        path: "cash-management/cash-bank-transfers",
        name: "cash-bank-transfers",
        component: CashBankTransfersView,
        meta: {
          title: "Cash Bank Transfers",
          requiresAuth: true,
          permission: "cash_bank_transfers.view",
          menuRouteName: "api.v1.cash_bank_transfers.index",
        },
      },
      {
        path: "cash-management/cash-bank-balances",
        name: "cash-bank-balances",
        component: CashBankBalancesView,
        meta: {
          title: "Cash Bank Balances",
          requiresAuth: true,
          permission: "cash_bank_balances.view",
          menuRouteName: "api.v1.cash_bank_balances.index",
        },
      },
      // General Ledger
      {
        path: "general-ledger",
        name: "general-ledger",
        component: GeneralLedgerView,
        meta: {
          title: "General Ledger",
          requiresAuth: true,
          permission: "general_ledger.view",
          menuRouteName: "api.v1.general-ledger.accounts.index",
        },
      },
      {
        path: "general-ledger/trial-balance",
        name: "trial-balance",
        component: TrialBalanceView,
        meta: {
          title: "Neraca Saldo (Trial Balance)",
          requiresAuth: true,
          permission: "general_ledger.view",
          menuRouteName: "api.v1.general_ledger.trial_balance.index",
        },
      },
      {
        path: "general-ledger/journal-entries",
        name: "journal-entries",
        component: JournalEntriesView,
        meta: {
          title: "Journal Entry",
          requiresAuth: true,
          permission: "journal_entries.view",
          menuRouteName: "api.v1.journal_entries.index",
        },
      },
      {
        path: "general-ledger/journal-entries/create",
        name: "journal-entry-create",
        component: JournalEntryDetailView,
        meta: {
          title: "Buat Journal Entry",
          requiresAuth: true,
          permission: "journal_entries.create",
        },
      },
      {
        path: "general-ledger/journal-entries/:id/edit",
        name: "journal-entry-edit",
        component: JournalEntryDetailView,
        meta: {
          title: "Edit Journal Entry",
          requiresAuth: true,
          permission: "journal_entries.update",
        },
      },
      {
        path: "general-ledger/journal-entries/:id",
        name: "journal-entry-detail",
        component: JournalEntryDetailView,
        meta: {
          title: "Detail Journal Entry",
          requiresAuth: true,
          permission: "journal_entries.view",
        },
      },

      // Accounts Receivable (AR)
      {
        path: "account-receivable/invoices",
        name: "ar-invoices",
        component: ArInvoicesView,
        meta: {
          title: "Invoice Customer",
          requiresAuth: true,
          permission: "ar_invoices.view",
          menuRouteName: "api.v1.ar_invoices.index",
        },
      },
      {
        path: "account-receivable/receipts",
        name: "ar-receipts",
        component: ArReceiptsView,
        meta: {
          title: "Penerimaan Customer",
          requiresAuth: true,
          permission: "ar_receipts.view",
          menuRouteName: "api.v1.ar_receipts.index",
        },
      },
      {
        path: "account-receivable/outstanding",
        name: "ar-outstanding",
        component: ArOutstandingView,
        meta: {
          title: "Outstanding Piutang",
          requiresAuth: true,
          permission: "ar_invoices.view",
          menuRouteName: "api.v1.ar_outstanding.index",
        },
      },
      {
        path: "account-receivable/aging",
        name: "ar-aging",
        component: ArAgingView,
        meta: {
          title: "Aging Piutang",
          requiresAuth: true,
          permission: "ar_invoices.view",
          menuRouteName: "api.v1.ar_aging.index",
        },
      },
      {
        path: "account-receivable/monitoring",
        name: "ar-monitoring",
        component: ArMonitoringView,
        meta: {
          title: "Monitoring Piutang",
          requiresAuth: true,
          permission: "ar_invoices.view",
          menuRouteName: "api.v1.ar_monitoring.index",
        },
      },
      {
        path: "account-payable/monitoring",
        name: "ap-monitoring",
        component: ApMonitoringView,
        meta: {
          title: "Monitoring Hutang",
          requiresAuth: true,
          permission: "ap_monitoring.view",
          menuRouteName: "api.v1.ap_monitoring.index",
        },
      },
      {
        path: "account-payable/outstanding",
        name: "ap-outstanding",
        component: ApOutstandingView,
        meta: {
          title: "Outstanding Hutang",
          requiresAuth: true,
          permission: "ap_outstanding.view",
          menuRouteName: "api.v1.ap_outstanding.index",
        },
      },
      {
        path: "account-payable/bills",
        name: "ap-bills",
        component: ApBillsView,
        meta: {
          title: "Tagihan Supplier",
          requiresAuth: true,
          permission: "ap_bills.view",
          menuRouteName: "api.v1.ap_bills.index",
        },
      },
      {
        path: "account-payable/payments",
        name: "ap-payments",
        component: ApPaymentsView,
        meta: {
          title: "Pembayaran Supplier",
          requiresAuth: true,
          permission: "ap_payments.view",
          menuRouteName: "api.v1.ap_payments.index",
        },
      },
      {
        path: "account-payable/aging",
        name: "ap-aging",
        component: ApAgingView,
        meta: {
          title: "Aging Hutang",
          requiresAuth: true,
          permission: "ap_aging.view",
          menuRouteName: "api.v1.ap_aging.index",
        },
      },

      // Financial Reports
      {
        path: "financial-reports/income-statement",
        name: "income-statement",
        component: IncomeStatementView,
        meta: {
          title: "Laporan Laba Rugi (Income Statement)",
          requiresAuth: true,
          permission: "financial_reports.view",
          menuRouteName: "api.v1.financial_reports.income_statement",
        },
      },
      {
        path: "financial-reports/posted-transactions",
        name: "posted-transactions",
        component: PostedTransactionsView,
        meta: {
          title: "Posted Transactions",
          requiresAuth: true,
          permission: "financial_reports.view",
          menuRouteName: "api.v1.financial_reports.posted_transactions",
        },
      },
      {
        path: "financial-reports/balance-sheet",
        name: "balance-sheet",
        component: BalanceSheetView,
        meta: {
          title: "Neraca (Balance Sheet)",
          requiresAuth: true,
          permission: "financial_reports.view",
          menuRouteName: "api.v1.financial_reports.balance_sheet",
        },
      },
      {
        path: "financial-reports/cash-summary",
        name: "cash-summary",
        component: CashSummaryView,
        meta: {
          title: "Ringkasan Kas (Cash Summary)",
          requiresAuth: true,
          permission: "financial_reports.view",
          menuRouteName: "api.v1.financial_reports.cash_summary",
        },
      },
      {
        path: "financial-reports/changes-in-equity",
        name: "changes-in-equity",
        component: ChangesInEquityView,
        meta: {
          title: "Perubahan Ekuitas (Changes in Equity)",
          requiresAuth: true,
          permission: "financial_reports.view",
          menuRouteName: "api.v1.financial_reports.changes_in_equity",
        },
      },

    ],
  },

  {
    path: "/403",
    name: "forbidden",
    component: ForbiddenView,
    meta: {
      title: "403 - Forbidden",
      requiresAuth: true,
    },
  },

  {
    path: "/:pathMatch(.*)*",
    name: "not-found",
    component: NotFoundView,
    meta: {
      title: "404",
      requiresAuth: false,
    },
  },
];

const router = createRouter({
  history: createWebHistory(),
  routes,
});

setupRouterGuards(router);

export default router;
