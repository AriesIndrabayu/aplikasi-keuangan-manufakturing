<template>
  <div class="report-placeholder">
    <div class="report-placeholder__card">
      <div class="report-placeholder__icon">
        <i class="bi bi-cone-striped" />
      </div>

      <span class="report-placeholder__status">
        Under Construction
      </span>

      <h1>Dashboard</h1>
      <p class="report-placeholder__subtitle">
        Aplikasi Keuangan AJP
      </p>

      <p class="report-placeholder__description">
        Dashboard keuangan masih menunggu konfirmasi laporan keuangan dari Accounting.
      </p>

      <p class="report-placeholder__note">
        Halaman ini akan tersedia setelah proses identifikasi
        dan konfirmasi kebutuhan laporan selesai.
      </p>
    </div>
  </div>
</template>

<style scoped>
.report-placeholder {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 420px;
  padding: 24px;
}

.report-placeholder__card {
  width: 100%;
  max-width: 620px;
  padding: 40px 32px;
  text-align: center;
  background: var(--surface-card, #fff);
  border: 1px solid var(--border-color, #e5e7eb);
  border-radius: 12px;
}

.report-placeholder__icon {
  margin-bottom: 20px;
  color: #64748b;
  font-size: 48px;
}

.report-placeholder__status {
  display: inline-block;
  padding: 6px 12px;
  color: #854d0e;
  background: #fef3c7;
  border: 1px solid #fde68a;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 700;
}

.report-placeholder h1 {
  margin: 20px 0 4px;
  color: var(--text-primary, #1e293b);
  font-size: 24px;
}

.report-placeholder__subtitle {
  margin-bottom: 20px;
  color: var(--text-secondary, #64748b);
  font-size: 14px;
}

.report-placeholder__description {
  margin-bottom: 16px;
  color: var(--text-primary, #334155);
  line-height: 1.7;
}

.report-placeholder__note {
  margin: 0;
  color: var(--text-secondary, #64748b);
  font-size: 13px;
  line-height: 1.6;
}
</style>
