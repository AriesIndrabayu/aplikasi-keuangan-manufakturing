import { registerSW } from "virtual:pwa-register";

export function registerPWA() {
  return registerSW({
    immediate: true,

    onRegistered(registration) {
      console.info("[PWA] Service Worker registered.", registration);
    },

    onRegisterError(error) {
      console.error("[PWA] Service Worker registration failed.", error);
    },
  });
}
