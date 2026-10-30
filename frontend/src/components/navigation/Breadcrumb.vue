<script setup>
import { computed } from "vue";
import { RouterLink, useRoute } from "vue-router";

const route = useRoute();

const breadcrumbs = computed(() => {
  const segments = route.path.split("/").filter(Boolean);
  const items = [];
  let currentPath = "";

  for (const segment of segments) {
    currentPath += `/${segment}`;

    const matchedRoute = route.matched.find(
      (item) => item.path === currentPath,
    );

    const title =
      matchedRoute?.meta?.title ??
      segment
        .replaceAll("-", " ")
        .replace(/\b\w/g, (char) => char.toUpperCase());

    items.push({
      title,
      path: currentPath,
    });
  }

  return items;
});
</script>

<template>
  <nav class="breadcrumb" aria-label="Breadcrumb">
    <RouterLink to="/dashboard">Home</RouterLink>

    <template v-for="(item, index) in breadcrumbs" :key="item.path">
      <span class="breadcrumb__separator" aria-hidden="true">/</span>

      <RouterLink v-if="index < breadcrumbs.length - 1" :to="item.path">
        {{ item.title }}
      </RouterLink>

      <span v-else class="breadcrumb__current" aria-current="page">
        {{ item.title }}
      </span>
    </template>
  </nav>
</template>

<style scoped>
.breadcrumb {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 9px;
  color: var(--color-text-muted);
  font-size: 12px;
  overflow-wrap: anywhere;
}

.breadcrumb a {
  color: var(--color-text-muted);
  text-decoration: none;
}

.breadcrumb a:hover {
  color: var(--color-primary);
}

.breadcrumb__separator {
  color: #cbd5e1;
}

.breadcrumb__current {
  color: var(--color-text);
  font-weight: 600;
}
</style>
