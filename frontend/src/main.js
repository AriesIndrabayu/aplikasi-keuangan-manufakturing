import { createApp } from "vue";
import { createPinia } from "pinia";
import App from "./App.vue";
import router from "./router";
import { useAuthStore } from "./stores/auth.store";
import bootstrapAuth from "./services/auth/bootstrapAuth";
import tokenRefresh from "./services/auth/tokenRefresh";

import { registerPWA } from "./pwa/register";
import { setupPWAUpdate } from "./pwa/update";
import { setupOfflineDetection } from "./pwa/offline";

import "bootstrap/dist/css/bootstrap.min.css";
import "./style.css";
import "bootstrap-icons/font/bootstrap-icons.css";

const app = createApp(App);
const pinia = createPinia();

app.use(pinia);

useAuthStore(pinia);

const authRestored = await bootstrapAuth();

if (authRestored) {
  tokenRefresh.start();
}

app.use(router);

registerPWA();
setupPWAUpdate();
setupOfflineDetection();

app.mount("#app");
