<script setup>
import { computed } from "vue";
import { useAuthStore } from "../../stores/auth.store";

const authStore = useAuthStore();

const user = computed(() => authStore.currentUser ?? {});

const userName = computed(() => user.value.name || "Pengguna");
const userInitials = computed(() => {
  return userName.value
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map((part) => part.charAt(0))
    .join("")
    .toUpperCase();
});

const userRoles = computed(() => {
  const roles = (user.value.roles ?? [])
    .map((role) => role?.name)
    .filter(Boolean);

  if (roles.length > 0) return roles.join(", ");
  if (user.value.is_developer) return "Developer";
  if (user.value.is_super_admin) return "Super Admin";

  return "Tanpa Role";
});

const accountStatus = computed(() =>
  user.value.is_blocked ? "Diblokir" : "Aktif",
);
</script>

<template>
  <section class="profile-page">
    <header class="page-header">
      <div>
        <h1>Profil Pengguna</h1>
        <p>Informasi akun yang sedang Anda gunakan.</p>
      </div>
    </header>

    <div class="profile-card">
      <div class="profile-identity">
        <div class="profile-avatar">
          {{ userInitials || "?" }}
        </div>

        <div class="profile-identity__details">
          <h2>{{ userName }}</h2>
          <p>{{ userRoles }}</p>
          <span
            class="status-badge"
            :class="{ 'status-badge--blocked': user.is_blocked }"
          >
            {{ accountStatus }}
          </span>
        </div>
      </div>

      <div class="profile-divider"></div>

      <div class="profile-information">
        <div class="information-item">
          <span class="information-label">Nama Lengkap</span>
          <span class="information-value">{{ user.name || "-" }}</span>
        </div>

        <div class="information-item">
          <span class="information-label">NIP</span>
          <span class="information-value">{{ user.nip || "-" }}</span>
        </div>

        <div class="information-item">
          <span class="information-label">Email</span>
          <span class="information-value">{{ user.email || "-" }}</span>
        </div>

        <div class="information-item">
          <span class="information-label">Role</span>
          <span class="information-value">{{ userRoles }}</span>
        </div>

        <div class="information-item">
          <span class="information-label">Tipe Akun</span>
          <span class="information-value">
            {{
              user.is_developer
                ? "Developer"
                : user.is_super_admin
                  ? "Super Admin"
                  : "Pengguna Biasa"
            }}
          </span>
        </div>
      </div>
    </div>
  </section>
</template>

<style scoped>
.profile-page {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

.page-header h1 {
  margin: 0;
  color: var(--color-text);
  font-size: 1.5rem;
  font-weight: 700;
}

.page-header p {
  margin: 8px 0 0;
  color: var(--color-text-muted);
  font-size: 0.9rem;
}

.profile-card {
  padding: 28px;
  background: var(--color-surface);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
}

.profile-identity {
  display: flex;
  align-items: center;
  gap: 20px;
}

.profile-avatar {
  display: flex;
  flex-shrink: 0;
  align-items: center;
  justify-content: center;
  width: 76px;
  height: 76px;
  color: white;
  background: var(--color-primary);
  border-radius: 50%;
  font-size: 1.5rem;
  font-weight: 700;
}

.profile-identity__details h2 {
  margin: 0;
  color: var(--color-text);
  font-size: 1.2rem;
}

.profile-identity__details p {
  margin: 6px 0 10px;
  color: var(--color-text-muted);
  font-size: 0.9rem;
}

.status-badge {
  display: inline-block;
  padding: 4px 10px;
  color: #166534;
  background: #dcfce7;
  border-radius: 999px;
  font-size: 0.75rem;
  font-weight: 600;
}

.status-badge--blocked {
  color: #991b1b;
  background: #fee2e2;
}

.profile-divider {
  height: 1px;
  margin: 28px 0;
  background: var(--color-border);
}

.profile-information {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 24px;
}

.information-item {
  display: flex;
  flex-direction: column;
  gap: 8px;
  min-width: 0;
}

.information-label {
  color: var(--color-text-muted);
  font-size: 0.85rem;
}

.information-value {
  overflow-wrap: anywhere;
  color: var(--color-text);
  font-size: 0.95rem;
  font-weight: 500;
}

@media (max-width: 640px) {
  .profile-card {
    padding: 20px;
  }

  .profile-identity {
    align-items: flex-start;
    gap: 14px;
  }

  .profile-avatar {
    width: 60px;
    height: 60px;
    font-size: 1.2rem;
  }

  .profile-information {
    grid-template-columns: 1fr;
    gap: 20px;
  }
}
</style>
