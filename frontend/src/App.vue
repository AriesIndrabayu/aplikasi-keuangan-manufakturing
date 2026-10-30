<template>
  <OfflineView v-if="!isOnline" />
  <RouterView v-else />
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount } from "vue";
import OfflineView from "./components/common/OfflineView.vue";

const isOnline = ref(navigator.onLine);

function updateOnlineState() {
  isOnline.value = navigator.onLine;
}

onMounted(() => {
  window.addEventListener("online", updateOnlineState);
  window.addEventListener("offline", updateOnlineState);
});

onBeforeUnmount(() => {
  window.removeEventListener("online", updateOnlineState);
  window.removeEventListener("offline", updateOnlineState);
});
</script>
