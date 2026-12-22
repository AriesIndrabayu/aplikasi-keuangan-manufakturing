<?php

return [

    /*
    |------------------------------------------------------------------
    | API Error Message Catalog
    |------------------------------------------------------------------
    |
    | Error code merupakan stable identifier yang digunakan oleh client,
    | logging, integration, dan application layer.
    |
    | Message merupakan human-readable representation dan dapat berubah
    | atau diterjemahkan tanpa mengubah error code.
    |
    */

    'BAD_REQUEST' => [
        'message' => 'Permintaan tidak dapat diproses.',
    ],

    'UNAUTHENTICATED' => [
        'message' => 'Autentikasi diperlukan.',
    ],

    'FORBIDDEN' => [
        'message' => 'Anda tidak memiliki izin untuk melakukan tindakan ini.',
    ],

    'RESOURCE_NOT_FOUND' => [
        'message' => 'Data yang diminta tidak ditemukan.',
    ],

    'METHOD_NOT_ALLOWED' => [
        'message' => 'Metode HTTP yang digunakan tidak diizinkan untuk endpoint ini.',
    ],

    'VALIDATION_ERROR' => [
        'message' => 'Data yang dikirim tidak valid.',
    ],

    'RATE_LIMIT_EXCEEDED' => [
        'message' => 'Terlalu banyak permintaan. Silakan coba lagi nanti.',
    ],

    'INTERNAL_SERVER_ERROR' => [
        'message' => 'Terjadi kesalahan pada server.',
    ],

    'BAD_GATEWAY' => [
        'message' => 'Layanan upstream memberikan respons yang tidak valid.',
    ],

    'SERVICE_UNAVAILABLE' => [
        'message' => 'Layanan sedang tidak tersedia.',
    ],

    'GATEWAY_TIMEOUT' => [
        'message' => 'Layanan upstream tidak memberikan respons tepat waktu.',
    ],

    /*
    |------------------------------------------------------------------
    | Business Errors
    |------------------------------------------------------------------
    */

    'PRODUCT_CODE_ALREADY_EXISTS' => [
        'message' => 'Kode produk ":code" sudah ada.',
    ],

    'PRODUCT_NOT_FOUND' => [
        'message' => 'Produk tidak ditemukan.',
    ],

    'MACHINE_CODE_ALREADY_EXISTS' => [
        'message' => 'Kode mesin ":code" sudah ada.',
    ],

    'MACHINE_NOT_FOUND' => [
        'message' => 'Mesin tidak ditemukan.',
    ],

    'WORK_ORDER_ALREADY_COMPLETED' => [
        'message' => 'Work order sudah selesai.',
    ],

    'WORK_ORDER_INVALID_STATE' => [
        'message' => 'Status work order tidak memungkinkan tindakan ini.',
    ],

    'PRODUCTION_ALREADY_FINALIZED' => [
        'message' => 'Data produksi sudah difinalisasi.',
    ],

    'LICENSE_RENEWAL_INVALID' => [
        'message' => 'License cannot be renewed to the same or earlier expiration date.',
    ],

    'LICENSE_REQUIRED' => [
        'message' => 'License key is required.',
    ],

    'LICENSE_NOT_FOUND' => [
        'message' => 'License key was not found.',
    ],
    'LICENSE_INACTIVE' => [
        'message' => 'License is inactive.',
    ],

    'AUTH_INVALID_CREDENTIALS' => [
        'message' => 'Email/NIP atau password tidak valid.',
    ],

    'AUTH_ACCOUNT_BLOCKED' => [
        'message' => 'Akun tidak dapat digunakan untuk autentikasi.',
    ],

    'AUTH_INTEGRITY_INVALID' => [
        'message' => 'Akun tidak dapat digunakan untuk autentikasi.',
    ],

    'DEVELOPER_ACCOUNT_PROTECTED' => [
        'message' => 'Akun developer dilindungi dan tidak dapat dikelola melalui User Management.',
    ],

    'SUPER_ADMIN_ROLE_PROTECTED' => [
        'message' => 'Role Super Admin dilindungi dan hanya dapat dikelola melalui mekanisme Super Admin Bootstrap.',
    ],

    'DEVELOPER_ACCESS_REQUIRED' => [
        'message' => 'Akses ini hanya tersedia untuk akun developer.',
    ],

    'MENU_HAS_CHILDREN' => [
        'message' => 'Menu tidak dapat dihapus karena masih memiliki menu turunan.',
    ],

    'PERMISSION_NOT_FOUND' => [
        'message' => 'Permission tidak ditemukan.',
    ],

    'PASSWORD_CURRENT_INVALID' => [
        'message' => 'Password lama tidak valid.',
    ],

    'PASSWORD_SAME_AS_CURRENT' => [
        'message' => 'Password baru harus berbeda dengan password lama.',
    ],

    'RESET_TOKEN_INVALID' => [
        'message' => 'Reset password token tidak valid atau telah kedaluwarsa.',
    ],

    'RESET_TOKEN_EXPIRED' => [
        'message' => 'Reset password token telah kedaluwarsa.',
    ],

    'RESET_OTP_INVALID' => [
        'message' => 'OTP tidak valid.',
    ],

    'RESET_OTP_EXPIRED' => [
        'message' => 'OTP telah kedaluwarsa.',
    ],

    'RESET_OTP_ATTEMPTS_EXCEEDED' => [
        'message' => 'Batas percobaan OTP telah tercapai.',
    ],

    'INVALID_FRONTEND_ORIGIN' => [
        'status' => 403,
        'message' => 'Frontend origin tidak diizinkan.',
    ],

    /*
    |------------------------------------------------------------------
    | COA
    |------------------------------------------------------------------
    */
    'ACCOUNT_NOT_FOUND' => [
        'message' => 'Akun tidak ditemukan.',
    ],

    'ACCOUNT_PARENT_INVALID' => [
        'message' => 'Akun induk tidak ditemukan, tidak aktif, atau sudah dihapus.',
    ],

    'ACCOUNT_HIERARCHY_CYCLE' => [
        'message' => 'Perubahan akun induk akan membentuk siklus hierarki COA.',
    ],

    'ACCOUNT_HAS_ACTIVE_CHILDREN' => [
        'message' => 'Akun tidak dapat dihapus karena masih memiliki akun anak aktif.',
    ],

    'ACCOUNT_HAS_CHILDREN' => [
        'message' => 'Akun tidak dapat dihapus permanen karena masih memiliki akun anak.',
    ],

    'ACCOUNT_IN_USE' => [
        'message' => 'Akun tidak dapat dihapus karena masih digunakan oleh master atau transaksi lain.',
    ],

    'ACCOUNT_NORMAL_BALANCE_INVALID' => [
        'message' => 'Normal balance tidak sesuai dengan jenis akun.',
    ],

    'ACCOUNT_REPORT_MAPPING_INVALID' => [
        'message' => 'Report mapping tidak sesuai dengan jenis akun.',
    ],

    'ACCOUNT_PARENT_CLASSIFICATION_INVALID' => [
        'message' => 'Klasifikasi akun tidak sesuai dengan akun induknya.',
    ],

    'ACCOUNT_CODE_FORMAT_INVALID' => [
        'message' => 'Format kode akun harus terdiri dari empat digit dan mengikuti struktur COA.',
    ],

    'ACCOUNT_CODE_PREFIX_INVALID' => [
        'message' => 'Digit pertama kode akun tidak sesuai dengan jenis akun.',
    ],

    'ACCOUNT_CODE_HIERARCHY_INVALID' => [
        'message' => 'Kode akun tidak sesuai dengan tingkat hierarki akun induknya.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Cash & Bank Account
    |--------------------------------------------------------------------------
    */

    'CASH_BANK_ACCOUNT_COA_INVALID' => [
        'message' => 'COA harus berupa akun Asset aktif level 4 (posting account).',
    ],

    'CASH_BANK_ACCOUNT_COA_ALREADY_USED' => [
        'message' => 'COA sudah digunakan oleh Cash & Bank Account lain.',
    ],

    'CASH_BANK_ACCOUNT_BANK_DETAILS_REQUIRED' => [
        'message' => 'Nama bank dan nomor rekening wajib diisi untuk kategori Bank.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Cash & Bank Transaction
    |--------------------------------------------------------------------------
    */
    'CASH_BANK_TRANSACTION_AMOUNT_INVALID' => [
        'message' => 'Nominal transaksi harus lebih besar dari nol.',
    ],

    'CASH_BANK_TRANSACTION_TYPE_INVALID' => [
        'message' => 'Jenis transaksi tidak valid.',
    ],

    'CASH_BANK_TRANSACTION_ACCOUNT_INVALID' => [
        'message' => 'Akun kas/bank tidak aktif atau kategorinya tidak sesuai.',
    ],

    'CASH_BANK_TRANSACTION_CONTRA_ACCOUNT_INVALID' => [
        'message' => 'Akun lawan harus berupa COA aktif level 4.',
    ],

    'CASH_BANK_TRANSACTION_NOT_DRAFT' => [
        'message' => 'Hanya transaksi draft yang dapat diubah atau dihapus.',
    ],

    'ACCOUNTING_PERIOD_NOT_OPEN' => [
        'message' => 'Tidak ditemukan periode akuntansi terbuka untuk tanggal transaksi.',
    ],

    'ACCOUNTING_PERIOD_OVERLAPPING' => [
        'message' => 'Terdapat lebih dari satu periode akuntansi yang mencakup tanggal transaksi.',
    ],

    'CASH_BANK_TRANSACTION_NOT_TRASHED' => [
        'message' => 'Transaksi tidak ditemukan dalam daftar transaksi terhapus.',
    ],

    'CASH_BANK_TRANSACTION_HAS_JOURNAL' => [
        'message' => 'Transaksi memiliki referensi jurnal sehingga tidak boleh dihapus permanen atau dipulihkan melalui mekanisme ini.',
    ],

    'CASH_BANK_TRANSACTION_NOT_POSTED' => [
        'message' => 'Transaksi belum berstatus posted.',
    ],

    'CASH_BANK_TRANSACTION_ALREADY_REVERSED' => [
        'message' => 'Transaksi sudah pernah direversal.',
    ],

    'CASH_BANK_TRANSACTION_JOURNAL_INVALID' => [
        'message' => 'Jurnal asal tidak valid atau tidak ditemukan.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Cash & Bank Transfer
    |--------------------------------------------------------------------------
    */

    'CASH_BANK_TRANSFER_AMOUNT_INVALID' => [
        'message' => 'Nominal transfer harus lebih besar dari nol.',
    ],
    'CASH_BANK_TRANSFER_SAME_ACCOUNT' => [
        'message' => 'Akun sumber dan tujuan tidak boleh sama.',
    ],
    'CASH_BANK_TRANSFER_ACCOUNT_INVALID' => [
        'message' => 'Akun Kas/Bank atau COA tidak aktif/tidak valid.',
    ],
    'CASH_BANK_TRANSFER_NOT_DRAFT' => [
        'message' => 'Hanya transfer draft yang dapat diubah atau dihapus.',
    ],
    'CASH_BANK_TRANSFER_HAS_JOURNAL' => [
        'message' => 'Transfer sudah memiliki jurnal.',
    ],
    'CASH_BANK_TRANSFER_NOT_POSTED' => [
        'message' => 'Hanya transfer posted yang dapat dibalik.',
    ],
    'CASH_BANK_TRANSFER_JOURNAL_INVALID' => [
        'message' => 'Jurnal transfer tidak valid.',
    ],
    'CASH_BANK_TRANSFER_ALREADY_REVERSED' => [
        'message' => 'Transfer sudah pernah dibalik.',
    ],
    'CASH_BANK_TRANSFER_NOT_TRASHED' => [
        'message' => 'Transfer tidak ditemukan dalam daftar terhapus.',
    ],

    /*
    |--------------------------------------------------------------------------
    | General Ledger - Journal Posting
    |--------------------------------------------------------------------------
    */

    'JOURNAL_NOT_FOUND' => [
        'message' => 'Journal Entry tidak ditemukan.',
    ],

    'JOURNAL_NOT_DRAFT' => [
        'message' => 'Hanya Journal Entry berstatus draft yang dapat diposting atau diubah.',
    ],

    'JOURNAL_DRAFT_PROTECTED' => [
        'message' => 'Hanya draf jurnal manual tanpa kaitan transaksi lain yang dapat diedit atau dihapus.',
    ],

    'JOURNAL_DRAFT_CHANGED' => [
        'message' => 'Jurnal telah berubah. Muat ulang dan periksa jurnal sebelum melanjutkan.',
    ],

    'JOURNAL_NOT_POSTED' => [
        'message' => 'Journal Entry belum berstatus posted.',
    ],

    'JOURNAL_LINES_EMPTY' => [
        'message' => 'Journal Entry harus memiliki minimal satu Journal Line.',
    ],

    'JOURNAL_LINE_INVALID' => [
        'message' => 'Detail jurnal tidak valid. Setiap baris harus memiliki nominal debit atau kredit yang valid.',
    ],

    'JOURNAL_NOT_BALANCED' => [
        'message' => 'Total debit dan kredit jurnal tidak seimbang.',
    ],

    'JOURNAL_ACCOUNT_INVALID' => [
        'message' => 'Akun jurnal harus berupa COA aktif level 4.',
    ],

    'JOURNAL_PERIOD_NOT_OPEN' => [
        'message' => 'Periode akuntansi jurnal tidak ditemukan atau sudah ditutup.',
    ],

    'JOURNAL_ALREADY_REVERSED' => [
        'message' => 'Journal Entry sudah memiliki jurnal reversal.',
    ],

    'JOURNAL_REVERSAL_INVALID' => [
        'message' => 'Jurnal reversal tidak sesuai dengan jurnal asal.',
    ],
    'JOURNAL_COST_CENTER_INVALID' => [
        'message' => 'Cost Center tidak ditemukan atau tidak aktif.',
    ],
    'JOURNAL_DEPARTMENT_INVALID' => [
        'message' => 'Department tidak ditemukan atau tidak aktif.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Cash & Bank Balance
    |--------------------------------------------------------------------------
    */
    'CASH_BANK_BALANCE_DATE_INVALID' => [
        'message' => 'Format tanggal tidak valid. Gunakan format YYYY-MM-DD.',
    ],

    'CASH_BANK_BALANCE_DATE_RANGE_INVALID' => [
        'message' => 'Tanggal awal tidak boleh lebih besar dari tanggal akhir.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Budget Management
    |--------------------------------------------------------------------------
    */
    'BUDGET_NOT_EDITABLE' => [
        'message' => 'Budget berstatus :status tidak dapat diubah.',
    ],
    'BUDGET_HAS_LINES' => [
        'message' => 'Budget tidak dapat dihapus permanen karena masih memiliki detail anggaran.',
    ],
    'BUDGET_PERIOD_FISCAL_YEAR_MISMATCH' => [
        'message' => 'Periode akuntansi harus berasal dari tahun fiskal budget.',
    ],
    'BUDGET_LINE_DUPLICATE' => [
        'message' => 'Detail anggaran dengan periode, akun, dan dimensi tersebut sudah ada.',
    ],

    /*
     |--------------------------------------------------------------------------
     | Accounts Receivable
     |--------------------------------------------------------------------------
     */
    'CUSTOMER_NOT_FOUND' => [
        'message' => 'Pelanggan dengan ID :customer_id tidak ditemukan.',
    ],

    'AR_DOCUMENT_NOT_DRAFT' => [
        'message' => 'Hanya dokumen AR berstatus draft yang dapat diposting atau diubah.',
    ],

    'AR_INVOICE_DETAILS_EMPTY' => [
        'message' => 'Invoice harus memiliki minimal satu detail.',
    ],
    'AR_INVOICE_TOTAL_INVALID' => [
        'message' => 'Total invoice tidak valid. Total harus sama dengan subtotal dikurangi diskon ditambah pajak.',
    ],

    'AR_DOCUMENT_NOT_POSTED' => [
        'message' => 'Dokumen harus berstatus posted.',
    ],

    'AR_INVOICE_NOT_POSTED' => [
        'message' => 'Invoice harus berstatus posted.',
    ],

    'AR_RECEIPT_CUSTOMER_MISMATCH' => [
        'message' => 'Pelanggan receipt dan invoice harus sama.',
    ],

    'AR_RECEIPT_ALLOCATION_AMOUNT_INVALID' => [
        'message' => 'Nilai alokasi harus lebih besar dari nol.',
    ],

    'AR_RECEIPT_ALLOCATION_EXCEEDS_AVAILABLE' => [
        'message' => 'Total alokasi melebihi sisa receipt yang tersedia.',
    ],

    'AR_INVOICE_ALLOCATION_EXCEEDS_OUTSTANDING' => [
        'message' => 'Nilai alokasi melebihi outstanding invoice.',
    ],

    'AR_RECEIPT_HAS_ALLOCATIONS' => [
        'message' => 'Penerimaan tidak dapat diubah karena sudah memiliki alokasi.',
    ],

    'AR_RECEIPT_NOT_DRAFT' => [
        'message' => 'Penerimaan hanya dapat diproses jika berstatus draft.',
    ],

    'AR_RECEIPT_ALLOCATION_INVALID' => [
        'message' => 'Alokasi penerimaan tidak valid. Pastikan penerimaan dan invoice berstatus posted, berasal dari pelanggan yang sama, serta jumlah alokasi tidak melebihi saldo penerimaan atau outstanding invoice.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Accounts Payable
    |--------------------------------------------------------------------------
    */

    'VENDOR_NOT_FOUND' => [
        'message' => 'Vendor dengan ID :vendor_id tidak ditemukan.',
    ],

    'AP_DOCUMENT_NOT_DRAFT' => [
        'message' => 'Hanya dokumen AP berstatus draft yang dapat diubah atau dihapus.',
    ],

    'AP_BILL_DETAILS_EMPTY' => [
        'message' => 'Tagihan supplier harus memiliki minimal satu detail.',
    ],

    'AP_BILL_ACCOUNT_INVALID' => [
        'message' => 'Akun detail tagihan harus berupa COA Asset atau Expense aktif level 4.',
    ],

    'AP_BILL_VENDOR_TYPE_INVALID' => [
        'message' => 'Klasifikasi vendor tidak valid.',
    ],

    'AP_BILL_TOTAL_INVALID' => [
        'message' => 'Total tagihan tidak valid. Total harus sama dengan subtotal dikurangi diskon ditambah pajak.',
    ],

    'AP_PAYMENT_AMOUNT_INVALID' => [
        'message' => 'Nominal pembayaran tidak valid.',
    ],

    'AP_PAYMENT_NOT_FOUND' => [
        'message' => 'Pembayaran supplier dengan ID :payment_id tidak ditemukan.',
    ],

    'AP_PAYMENT_ALLOCATION_INVALID' => [
        'message' => 'Nominal alokasi pembayaran tidak valid.',
    ],

    'AP_PAYMENT_ALLOCATION_NOT_FOUND' => [
        'message' => 'Alokasi pembayaran dengan ID :allocation_id tidak ditemukan.',
    ],

    'AP_PAYMENT_VENDOR_MISMATCH' => [
        'message' => 'Vendor pembayaran harus sama dengan vendor tagihan.',
    ],

    'AP_PAYMENT_BILL_NOT_POSTED' => [
        'message' => 'Alokasi hanya dapat dilakukan pada tagihan yang sudah diposting.',
    ],

    'AP_PAYMENT_ALLOCATION_EXCEEDS_OUTSTANDING' => [
        'message' => 'Nominal alokasi melebihi outstanding tagihan.',
    ],

    'AP_PAYMENT_ALLOCATION_EXCEEDS_AMOUNT' => [
        'message' => 'Total alokasi melebihi nominal pembayaran.',
    ],

    'AP_PAYMENT_ALLOCATION_TOTAL_INVALID' => [
        'message' => 'Total alokasi harus sama dengan nominal pembayaran sebelum pembayaran diposting.',
    ],

    'AP_PAYMENT_CASH_BANK_TRANSACTION_INVALID' => [
        'message' => 'Transaksi Cash/Bank yang terhubung dengan pembayaran tidak valid.',
    ],

];
