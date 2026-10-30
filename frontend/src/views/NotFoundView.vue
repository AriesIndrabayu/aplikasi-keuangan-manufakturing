<script setup>
import { useRouter } from "vue-router";
import AppButton from "../components/common/AppButton.vue";

const router = useRouter();

function goToDashboard() {
  router.push("/dashboard");
}
</script>

<template>
  <div class="not-found">
    <div class="not-found__code">404</div>

    <h1 class="not-found__title">Halaman tidak ditemukan</h1>

    <p class="not-found__message">
      Halaman yang Anda cari tidak tersedia atau alamat yang dimasukkan tidak
      benar.
    </p>

    <AppButton variant="primary" icon="house" @click="goToDashboard">
      Kembali ke Dashboard
    </AppButton>
  </div>
</template>

<style scoped>
.not-found {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  min-height: 420px;
  padding: var(--space-8) var(--space-6);
  text-align: center;
}

.not-found__code {
  margin-bottom: var(--space-2);
  color: var(--color-primary);
  font-size: 64px;
  font-weight: var(--font-weight-extrabold);
  line-height: 1;
}

.not-found__title {
  margin: 0 0 var(--space-2);
  color: var(--color-text);
  font-size: var(--font-size-xl);
  font-weight: var(--font-weight-semibold);
  line-height: var(--line-height-tight);
}

.not-found__message {
  max-width: 420px;
  margin: 0 0 var(--space-5);
  color: var(--color-text-muted);
  font-size: var(--font-size-base);
  line-height: var(--line-height-normal);
}

@media (max-width: 768px) {
  .not-found {
    min-height: 360px;
    padding: var(--space-6) var(--space-4);
  }

  .not-found__code {
    font-size: 52px;
  }

  .not-found__title {
    font-size: var(--font-size-lg);
  }

  .not-found__message {
    max-width: 100%;
  }
}
</style>
