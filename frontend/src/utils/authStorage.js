const AUTH_STORAGE_KEY = "keuangan_ajp_auth";

const authStorage = {
  save(session) {
    const payload = {
      user: session.user ?? null,
      token: session.token ?? null,
      tokenType: session.tokenType ?? "Bearer",
      expiresAt: session.expiresAt ?? null,
      rememberMe: Boolean(session.rememberMe),
    };

    const storage = payload.rememberMe ? localStorage : sessionStorage;

    const otherStorage = payload.rememberMe ? sessionStorage : localStorage;

    otherStorage.removeItem(AUTH_STORAGE_KEY);

    storage.setItem(AUTH_STORAGE_KEY, JSON.stringify(payload));
  },

  get() {
    const localRaw = localStorage.getItem(AUTH_STORAGE_KEY);
    const sessionRaw = sessionStorage.getItem(AUTH_STORAGE_KEY);

    const raw = localRaw ?? sessionRaw;

    if (!raw) {
      return null;
    }

    try {
      return JSON.parse(raw);
    } catch (error) {
      console.warn("[AUTH STORAGE] Invalid session data.", error);

      localStorage.removeItem(AUTH_STORAGE_KEY);
      sessionStorage.removeItem(AUTH_STORAGE_KEY);

      return null;
    }
  },

  clear() {
    localStorage.removeItem(AUTH_STORAGE_KEY);
    sessionStorage.removeItem(AUTH_STORAGE_KEY);
  },
};

export default authStorage;
