export function setupOfflineDetection() {
  const updateOnlineState = () => {
    document.documentElement.dataset.online = String(navigator.onLine);
  };

  window.addEventListener("online", updateOnlineState);
  window.addEventListener("offline", updateOnlineState);

  updateOnlineState();
}
