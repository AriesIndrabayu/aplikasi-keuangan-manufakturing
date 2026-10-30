<template>
  <main class="offline-page">
    <div class="offline-glow offline-glow--one"></div>
    <div class="offline-glow offline-glow--two"></div>

    <section class="offline-card">
      <div class="offline-brand">
        <div class="brand-icon">
          <i class="bi bi-box-seam"></i>
        </div>
        <span>APLIKASI KEUANGAN <strong>AJP</strong></span>
      </div>

      <div class="offline-illustration">
        <div class="signal signal--one"></div>
        <div class="signal signal--two"></div>
        <div class="signal signal--three"></div>

        <div class="offline-icon">
          <i class="bi bi-wifi-off"></i>
        </div>

        <div class="floating-dot floating-dot--one"></div>
        <div class="floating-dot floating-dot--two"></div>
        <div class="floating-dot floating-dot--three"></div>
      </div>

      <div class="offline-status">
        <span class="status-dot"></span>
        {{ checking ? "Memeriksa koneksi..." : "Koneksi terputus" }}
      </div>

      <h1>
        Oops! Kamu<br />
        <span>sedang offline.</span>
      </h1>

      <p class="offline-description">
        Sepertinya koneksi internet kamu sedang bermasalah. Periksa jaringanmu,
        lalu coba hubungkan kembali untuk melanjutkan aktivitas keuangan.
      </p>

      <div v-if="message" class="offline-message" role="status">
        <i class="bi bi-info-circle"></i>
        {{ message }}
      </div>

      <div class="offline-actions">
        <button
          type="button"
          class="btn-retry"
          :disabled="checking"
          @click="retryConnection"
        >
          <i
            :class="
              checking ? 'bi bi-arrow-repeat spin' : 'bi bi-arrow-clockwise'
            "
          ></i>
          {{ checking ? "Memeriksa..." : "Coba Lagi" }}
        </button>

        <button type="button" class="btn-home" @click="goHome">
          <i class="bi bi-house-door"></i>
          Kembali ke Beranda
        </button>
      </div>

      <div class="offline-footer">
        <i class="bi bi-shield-check"></i>
        Aktivitas kamu dapat dilanjutkan setelah koneksi pulih.
      </div>
    </section>
  </main>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount } from "vue";
import { useRouter } from "vue-router";

const router = useRouter();
const checking = ref(false);
const message = ref("");

let retryTimer;

function handleOnline() {
  message.value = "";
  window.location.reload();
}

function handleOffline() {
  message.value = "Koneksi internet belum tersedia.";
}

async function retryConnection() {
  if (checking.value) return;

  checking.value = true;
  message.value = "";

  try {
    if (!navigator.onLine) {
      message.value =
        "Perangkat masih terdeteksi offline. Periksa Wi-Fi atau jaringan internet.";
      return;
    }

    // navigator.onLine hanya menunjukkan status jaringan perangkat.
    // Lakukan request ringan untuk menguji koneksi aktual.
    const controller = new AbortController();
    retryTimer = window.setTimeout(() => controller.abort(), 5000);

    await fetch(`${import.meta.env.BASE_URL}index.html`, {
      method: "HEAD",
      cache: "no-store",
      signal: controller.signal,
    });

    window.location.reload();
  } catch {
    message.value =
      "Jaringan terdeteksi, tetapi aplikasi belum dapat dijangkau. Coba lagi sebentar.";
  } finally {
    window.clearTimeout(retryTimer);
    checking.value = false;
  }
}

function goHome() {
  router.push({ name: "dashboard" });
}

onMounted(() => {
  window.addEventListener("online", handleOnline);
  window.addEventListener("offline", handleOffline);
});

onBeforeUnmount(() => {
  window.removeEventListener("online", handleOnline);
  window.removeEventListener("offline", handleOffline);
  window.clearTimeout(retryTimer);
});
</script>

<style scoped>
.offline-page {
  position: fixed;
  inset: 0;
  z-index: 9999;
  display: grid;
  place-items: center;
  overflow: auto;
  padding: 28px 16px;
  color: #eaf2ff;
  background:
    radial-gradient(ellipse at 50% 15%, #173a70 0, transparent 42%),
    linear-gradient(145deg, #071225 0%, #0a1830 50%, #101b35 100%);
  font-family: inherit;
}

.offline-glow {
  position: absolute;
  width: 260px;
  height: 260px;
  border-radius: 50%;
  filter: blur(90px);
  pointer-events: none;
  opacity: 0.25;
}

.offline-glow--one {
  top: 5%;
  left: 5%;
  background: #168bff;
}

.offline-glow--two {
  right: 5%;
  bottom: 5%;
  background: #635bff;
}

.offline-card {
  position: relative;
  width: min(100%, 560px);
  padding: 30px clamp(22px, 5vw, 48px);
  text-align: center;
  background: rgb(255 255 255 / 5%);
  border: 1px solid rgb(255 255 255 / 12%);
  border-radius: 28px;
  box-shadow: 0 30px 90px rgb(0 0 0 / 25%);
  backdrop-filter: blur(20px);
}

.offline-brand {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  color: #c7d6ef;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 1.5px;
}

.brand-icon {
  display: grid;
  width: 34px;
  height: 34px;
  place-items: center;
  color: white;
  background: linear-gradient(135deg, #147dff, #5e65ff);
  border-radius: 10px;
  font-size: 18px;
}

.offline-brand strong {
  color: #65b7ff;
}

.offline-illustration {
  position: relative;
  display: grid;
  width: 160px;
  height: 150px;
  margin: 30px auto 22px;
  place-items: center;
}

.offline-icon {
  z-index: 1;
  display: grid;
  width: 100px;
  height: 100px;
  place-items: center;
  color: #8fc9ff;
  background: linear-gradient(145deg, #173c6b, #112440);
  border: 1px solid rgb(106 183 255 / 35%);
  border-radius: 30px;
  box-shadow: 0 0 50px rgb(38 139 255 / 18%);
  font-size: 43px;
}

.signal {
  position: absolute;
  border: 1px solid rgb(89 170 255 / 25%);
  border-radius: 50%;
}

.signal--one {
  width: 125px;
  height: 125px;
}

.signal--two {
  width: 150px;
  height: 150px;
}

.signal--three {
  width: 180px;
  height: 180px;
  border-style: dashed;
  opacity: 0.5;
}

.floating-dot {
  position: absolute;
  width: 8px;
  height: 8px;
  background: #68baff;
  border-radius: 50%;
  box-shadow: 0 0 15px #68baff;
}

.floating-dot--one {
  top: 8px;
  right: 12px;
}

.floating-dot--two {
  bottom: 8px;
  left: 15px;
  background: #a29bff;
}

.floating-dot--three {
  top: 25px;
  left: 10px;
  width: 5px;
  height: 5px;
}

.offline-status {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 7px 13px;
  color: #ffc8c8;
  background: rgb(255 89 89 / 9%);
  border: 1px solid rgb(255 110 110 / 20%);
  border-radius: 30px;
  font-size: 12px;
  font-weight: 600;
}

.status-dot {
  width: 7px;
  height: 7px;
  background: #ff7777;
  border-radius: 50%;
  box-shadow: 0 0 10px rgb(255 100 100 / 60%);
}

h1 {
  margin: 20px 0 14px;
  color: #f5f8ff;
  font-size: clamp(30px, 6vw, 42px);
  font-weight: 800;
  line-height: 1.15;
  letter-spacing: -1.3px;
}

h1 span {
  color: #6bb8ff;
}

.offline-description {
  max-width: 410px;
  margin: 0 auto;
  color: #a8bad5;
  font-size: 14px;
  line-height: 1.8;
}

.offline-message {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  margin-top: 18px;
  padding: 12px 14px;
  color: #ffdf9d;
  text-align: left;
  background: rgb(255 183 77 / 8%);
  border: 1px solid rgb(255 183 77 / 18%);
  border-radius: 12px;
  font-size: 12px;
  line-height: 1.6;
}

.offline-message i {
  margin-top: 2px;
}

.offline-actions {
  display: grid;
  gap: 11px;
  margin-top: 28px;
}

.offline-actions button {
  display: inline-flex;
  min-height: 48px;
  align-items: center;
  justify-content: center;
  gap: 9px;
  padding: 12px 18px;
  border-radius: 12px;
  font: inherit;
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
  transition:
    transform 0.2s,
    background 0.2s,
    opacity 0.2s;
}

.offline-actions button:hover:not(:disabled) {
  transform: translateY(-2px);
}

.btn-retry {
  color: white;
  background: linear-gradient(100deg, #167bff, #5368ff);
  border: 0;
  box-shadow: 0 8px 24px rgb(34 113 255 / 25%);
}

.btn-retry:hover:not(:disabled) {
  background: linear-gradient(100deg, #328cff, #697bff);
}

.btn-retry:disabled {
  opacity: 0.65;
  cursor: wait;
}

.btn-home {
  color: #d7e5fb;
  background: rgb(255 255 255 / 4%);
  border: 1px solid rgb(255 255 255 / 15%);
}

.btn-home:hover {
  background: rgb(255 255 255 / 9%);
}

.offline-footer {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 7px;
  margin-top: 25px;
  padding-top: 18px;
  color: #8196b5;
  border-top: 1px solid rgb(255 255 255 / 9%);
  font-size: 11px;
  line-height: 1.6;
}

.offline-footer i {
  color: #69c6a5;
  font-size: 14px;
}

.spin {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@media (max-width: 480px) {
  .offline-card {
    padding: 24px 20px;
    border-radius: 22px;
  }

  .offline-illustration {
    margin-top: 25px;
  }

  .offline-footer {
    align-items: flex-start;
  }
}

@media (prefers-reduced-motion: reduce) {
  *,
  *::before,
  *::after {
    animation-duration: 0.01ms !important;
    transition-duration: 0.01ms !important;
  }
}
</style>
