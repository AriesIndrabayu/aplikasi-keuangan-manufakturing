<template>
  <div class="uc-container">
    <div class="uc-card">
      <!-- Ikon / Ilustrasi Sederhana -->
      <div class="uc-icon">🚧</div>

      <!-- Judul & Deskripsi -->
      <h1 class="uc-title">{{ title }}</h1>
      <p class="uc-subtitle">{{ subtitle }}</p>

      <!-- Countdown Timer (Opsional) -->
      <div v-if="showCountdown" class="uc-countdown">
        <div class="time-box">
          <span class="time-value">{{ timeLeft.days }}</span>
          <span class="time-label">Hari</span>
        </div>
        <div class="time-box">
          <span class="time-value">{{ timeLeft.hours }}</span>
          <span class="time-label">Jam</span>
        </div>
        <div class="time-box">
          <span class="time-value">{{ timeLeft.minutes }}</span>
          <span class="time-label">Menit</span>
        </div>
        <div class="time-box">
          <span class="time-value">{{ timeLeft.seconds }}</span>
          <span class="time-label">Detik</span>
        </div>
      </div>

      <!-- Tombol Aksi / Kontak -->
      <div class="uc-actions">
        <a :href="`mailto:${contactEmail}`" class="btn-primary">
          Hubungi Kami
        </a>
        <button v-if="showBackButton" @click="goBack" class="btn-secondary">
          Kembali
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from "vue";

// Konfigurasi konten (bisa diubah sesuai kebutuhan)
const title = ref("Situs Sedang Dalam Pengembangan");
const subtitle = ref(
  "Kami sedang menyiapkan sesuatu yang luar biasa untuk Anda. Silakan kembali lagi nanti.",
);
const contactEmail = ref("halo@domainanda.com");
const showCountdown = ref(true);
const showBackButton = ref(true);

// Target tanggal peluncuran (Format: YYYY-MM-DDTHH:mm:ss)
const targetDate = new Date("2026-12-31T23:59:59").getTime();

const timeLeft = ref({
  days: "00",
  hours: "00",
  minutes: "00",
  seconds: "00",
});

let timerInterval = null;

const updateCountdown = () => {
  const now = new Date().getTime();
  const distance = targetDate - now;

  if (distance <= 0) {
    clearInterval(timerInterval);
    return;
  }

  const days = Math.floor(distance / (1000 * 60 * 60 * 24));
  const hours = Math.floor(
    (distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60),
  );
  const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
  const seconds = Math.floor((distance % (1000 * 60)) / 1000);

  timeLeft.value = {
    days: String(days).padStart(2, "0"),
    hours: String(hours).padStart(2, "0"),
    minutes: String(minutes).padStart(2, "0"),
    seconds: String(seconds).padStart(2, "0"),
  };
};

const goBack = () => {
  if (window.history.length > 1) {
    window.history.back();
  } else {
    window.location.href = "/";
  }
};

onMounted(() => {
  if (showCountdown.value) {
    updateCountdown();
    timerInterval = setInterval(updateCountdown, 1000);
  }
});

onUnmounted(() => {
  if (timerInterval) clearInterval(timerInterval);
});
</script>

<style scoped>
.uc-container {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
  padding: 20px;
  font-family:
    system-ui,
    -apple-system,
    BlinkMacSystemFont,
    "Segoe UI",
    Roboto,
    sans-serif;
}

.uc-card {
  background: #ffffff;
  max-width: 520px;
  width: 100%;
  padding: 40px 30px;
  border-radius: 16px;
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
  text-align: center;
}

.uc-icon {
  font-size: 64px;
  margin-bottom: 16px;
  animation: bounce 2s infinite;
}

.uc-title {
  font-size: 26px;
  font-weight: 700;
  color: #1e293b;
  margin: 0 0 12px;
}

.uc-subtitle {
  font-size: 15px;
  color: #64748b;
  line-height: 1.6;
  margin: 0 0 28px;
}

.uc-countdown {
  display: flex;
  justify-content: center;
  gap: 12px;
  margin-bottom: 32px;
}

.time-box {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 12px 16px;
  min-width: 68px;
}

.time-value {
  display: block;
  font-size: 22px;
  font-weight: 700;
  color: #0f172a;
}

.time-label {
  font-size: 12px;
  color: #64748b;
  text-transform: uppercase;
}

.uc-actions {
  display: flex;
  gap: 12px;
  justify-content: center;
  flex-wrap: wrap;
}

.btn-primary,
.btn-secondary {
  padding: 12px 24px;
  border-radius: 8px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  text-decoration: none;
  transition: all 0.2s ease;
}

.btn-primary {
  background-color: #2563eb;
  color: #ffffff;
  border: none;
}

.btn-primary:hover {
  background-color: #1d4ed8;
}

.btn-secondary {
  background-color: #f1f5f9;
  color: #334155;
  border: 1px solid #cbd5e1;
}

.btn-secondary:hover {
  background-color: #e2e8f0;
}

@keyframes bounce {
  0%,
  100% {
    transform: translateY(0);
  }
  50% {
    transform: translateY(-8px);
  }
}
</style>
