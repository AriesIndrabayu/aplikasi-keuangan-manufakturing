export function setupPWAUpdate() {
  window.addEventListener("vite:preloadError", (event) => {
    event.preventDefault();

    console.warn("[PWA] Preload error detected. Reloading application.");

    window.location.reload();
  });
}
