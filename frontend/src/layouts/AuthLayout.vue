<script setup>
import { RouterView } from "vue-router";
</script>

<template>
  <div class="auth-layout">
    <main class="auth-layout__content">
      <RouterView />
    </main>
  </div>
</template>

<style scoped>
.auth-layout {
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 100vh;
  min-height: 100dvh;
  padding: 24px;
  background: var(--color-background);
}

.auth-layout__content {
  width: 100%;
  max-width: 440px;
}

@media (max-width: 480px) {
  .auth-layout {
    padding: 20px 16px;
  }
}
</style>
