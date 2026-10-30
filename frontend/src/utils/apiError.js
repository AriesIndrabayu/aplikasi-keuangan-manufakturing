/**
 * Mengambil pesan error dari respons API.
 * Mendukung format standar backend dan fallback untuk error jaringan.
 */
export function getApiErrorMessage(
  error,
  fallback = "Terjadi kesalahan. Silakan coba kembali.",
) {
  return (
    error?.response?.data?.error?.message ||
    error?.response?.data?.message ||
    error?.message ||
    fallback
  );
}

/**
 * Mengambil detail error validasi per field.
 * Format standar backend:
 * error.details = { email: ["Email sudah digunakan."] }
 */
export function getApiFieldErrors(error) {
  const details =
    error?.response?.data?.error?.details ??
    error?.response?.data?.details ??
    {};

  if (!details || typeof details !== "object" || Array.isArray(details)) {
    return {};
  }

  return Object.fromEntries(
    Object.entries(details).map(([field, messages]) => [
      field,
      Array.isArray(messages)
        ? (messages[0] ?? "")
        : typeof messages === "string"
          ? messages
          : "",
    ]),
  );
}
