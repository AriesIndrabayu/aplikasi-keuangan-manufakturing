import { defineStore } from "pinia";

import { useAuthMenuStore } from "./authMenu.store";

const MENU_CONFIG = {
  DASHBOARD: {
    icon: "speedometer2",
    to: "/dashboard",
  },

  ADMINISTRASI: {
    icon: "shield-lock",
  },
  USERS: {
    icon: "people",
    to: "/administration/users",
  },
  ROLES: {
    icon: "shield",
    to: "/administration/roles",
  },
  MENUS: {
    icon: "list-ul",
    to: "/administration/menus",
  },

  MASTER_KEUANGAN: {
    icon: "cash-stack",
  },
  CHART_OF_ACCOUNTS: {
    icon: "diagram-3",
    to: "/financial-masters/accounts",
  },
  COST_CENTERS: {
    icon: "bullseye",
    to: "/financial-masters/cost-centers",
  },
  DEPARTMENTS: {
    icon: "diagram-2",
    to: "/financial-masters/departments",
  },
  CASH_BANK_ACCOUNTS: {
    icon: "bank",
    to: "/financial-masters/cash-bank-accounts",
  },
  TAX_CODES: {
    icon: "receipt",
    to: "/financial-masters/tax-codes",
  },
  VENDORS: {
    icon: "truck",
    to: "/financial-masters/vendors",
  },
  CUSTOMERS: {
    icon: "people",
    to: "/financial-masters/customers",
  },
  FISCAL_YEARS: {
    icon: "calendar-range",
    to: "/financial-masters/fiscal-years",
  },
  ACCOUNTING_PERIODS: {
    icon: "calendar-day",
    to: "/financial-masters/accounting-periods",
  },
  BUDGETS: {
    icon: "calculator",
    to: "/financial-masters/budgets",
  },
  CASH_MANAGEMENT: {
    icon: "arrow-left-right",
  },
  DOCUMENT_SEQUENCES: {
    icon: "123",
    to: "/cash-management/document-sequences",
  },
  CASH_BANK_TRANSACTIONS: {
    icon: "cash-coin",
    to: "/cash-management/cash-bank-transactions",
  },
  CASH_BANK_TRANSFERS: {
    icon: "arrow-left-right",
    to: "/cash-management/cash-bank-transfers",
  },
  CASH_BANK_BALANCES: {
    icon: "wallet2",
    to: "/cash-management/cash-bank-balances",
  },
  GENERAL_LEDGER: {
    icon: "journal-bookmark",
  },
  GENERAL_LEDGER_REPORT: {
    icon: "journal-text",
    to: "/general-ledger",
  },
  JOURNAL_ENTRIES: {
    icon: "journal-text",
    to: "/general-ledger/journal-entries",
  },
  TRIAL_BALANCE: {
    icon: "calculator",
    to: "/general-ledger/trial-balance",
  },

  ACCOUNTS_RECEIVABLE: {
    icon: "wallet",
  },

  AR_INVOICES: {
    icon: "file-earmark-text",
    to: "/account-receivable/invoices",
  },

  AR_RECEIPTS: {
    icon: "receipt",
    to: "/account-receivable/receipts",
  },

  AR_OUTSTANDING: {
    icon: "calculator",
    to: "/account-receivable/outstanding",
  },

  AR_AGING: {
    icon: "bar-chart",
    to: "/account-receivable/aging",
  },

  AR_MONITORING: {
    icon: "graph-up",
    to: "/account-receivable/monitoring",
  },

  ACCOUNTS_PAYABLE: {
    icon: "wallet",
  },

  AP_MONITORING: {
    icon: "graph-up",
    to: "/account-payable/monitoring",
  },

  AP_OUTSTANDING: {
    icon: "calculator",
    to: "/account-payable/outstanding",
  },

  AP_AGING: {
    icon: "bar-chart",
    to: "/account-payable/aging",
  },

  AP_BILLS: {
    icon: "file-earmark-text",
    to: "/account-payable/bills",
  },
  AP_PAYMENTS: {
    icon: "cash-stack",
    to: "/account-payable/payments",
  },

  FINANCIAL_REPORTS: {
    icon: "file-earmark-bar-graph",
  },

  INCOME_STATEMENT: {
    icon: "graph-up",
    to: "/financial-reports/income-statement",
  },
  POSTED_TRANSACTIONS: {
    icon: "journal-text",
    to: "/financial-reports/posted-transactions",
  },
  BALANCE_SHEET: {
    icon: "journal",
    to: "/financial-reports/balance-sheet",
  },
  CASH_SUMMARY: {
    icon: "cash-stack",
    to: "/financial-reports/cash-summary",
  },
  CHANGES_IN_EQUITY: {
    icon: "graph-up-arrow",
    to: "/financial-reports/changes-in-equity",
  },

};

const SECTION_CONFIG = {
  DASHBOARD: "MENU UTAMA",
  ADMINISTRASI: "MODUL SISTEM",
  USERS: "MODUL SISTEM",
  ROLES: "MODUL SISTEM",
  MENUS: "MODUL SISTEM",
  MASTER_KEUANGAN: "MODUL SISTEM",
  CHART_OF_ACCOUNTS: "MODUL SISTEM",
  COST_CENTERS: "MODUL SISTEM",
  DEPARTMENTS: "MODUL SISTEM",
  CASH_BANK_ACCOUNTS: "MODUL SISTEM",
  TAX_CODES: "MODUL SISTEM",
  VENDORS: "MODUL SISTEM",
  CUSTOMERS: "MODUL SISTEM",
  FISCAL_YEARS: "MODUL SISTEM",
  ACCOUNTING_PERIODS: "MODUL SISTEM",
  BUDGETS: "MODUL SISTEM",
  CASH_MANAGEMENT: "MODUL SISTEM",
  DOCUMENT_SEQUENCES: "MODUL SISTEM",
  CASH_BANK_TRANSACTIONS: "MODUL SISTEM",
  CASH_BANK_TRANSFERS: "MODUL SISTEM",
  CASH_BANK_BALANCES: "MODUL SISTEM",
  GENERAL_LEDGER: "MODUL SISTEM",
  GENERAL_LEDGER_REPORT: "MODUL SISTEM",
  JOURNAL_ENTRIES: "MODUL SISTEM",
  TRIAL_BALANCE: "MODUL SISTEM",

  ACCOUNTS_RECEIVABLE: "MODUL SISTEM",
  AR_INVOICES: "MODUL SISTEM",
  AR_RECEIPTS: "MODUL SISTEM",
  AR_OUTSTANDING: "MODUL SISTEM",
  AR_AGING: "MODUL SISTEM",
  AR_MONITORING: "MODUL SISTEM",

  ACCOUNTS_PAYABLE: "MODUL SISTEM",
  AP_MONITORING: "MODUL SISTEM",
  AP_OUTSTANDING: "MODUL SISTEM",
  AP_AGING: "MODUL SISTEM",
  AP_BILLS: "MODUL SISTEM",
  AP_PAYMENTS: "MODUL SISTEM",

  FINANCIAL_REPORTS: "MODUL SISTEM",
  INCOME_STATEMENT: "MODUL SISTEM",
  POSTED_TRANSACTIONS: "MODUL SISTEM",
  BALANCE_SHEET: "MODUL SISTEM",
  CASH_SUMMARY: "MODUL SISTEM",
  CHANGES_IN_EQUITY: "MODUL SISTEM",
};

const createMenuItem = (menu, children = []) => {
  const config = MENU_CONFIG[menu.code];

  if (!config) {
    return null;
  }

  const item = {
    label: menu.name,
    icon: config.icon,
    to: config.to ?? null,
    code: menu.code,
  };

  if (children.length > 0) {
    item.children = children;
  }

  return item;
};

const createMenuTree = (menus) => {
  return menus
    .map((menu) => {
      const children = Array.isArray(menu.children)
        ? createMenuTree(menu.children)
        : [];

      const item = createMenuItem(menu, children);

      if (!item) {
        return null;
      }

      if (!item.to && children.length === 0) {
        return null;
      }

      return item;
    })
    .filter(Boolean);
};

const createSections = (menus) => {
  const sections = new Map();

  const menuTree = createMenuTree(menus);

  const addItemToSection = (sectionTitle, item) => {
    if (!sections.has(sectionTitle)) {
      sections.set(sectionTitle, {
        title: sectionTitle,
        items: [],
      });
    }

    sections.get(sectionTitle).items.push(item);
  };

  menuTree.forEach((item) => {
    const sectionTitle = SECTION_CONFIG[item.code] ?? "MODUL SISTEM";

    addItemToSection(sectionTitle, item);
  });

  return Array.from(sections.values());
};

export const useMenuStore = defineStore("menu", {
  state: () => ({
    sections: [],
  }),

  getters: {
    currentSections: (state) => state.sections,

    hasMenus: (state) =>
      state.sections.some((section) => section.items.length > 0),
  },

  actions: {
    buildFromAuthorizationMenus() {
      const authMenuStore = useAuthMenuStore();

      this.sections = createSections(authMenuStore.currentMenus);

      return this.sections;
    },

    async ensureLoaded() {
      const authMenuStore = useAuthMenuStore();

      await authMenuStore.ensureLoaded();

      return this.buildFromAuthorizationMenus();
    },

    clearMenus() {
      this.sections = [];
    },
  },
});
