/**
 * Validasi nominal uang.
 *
 * Format:
 * - Maksimal 16 digit sebelum desimal.
 * - Maksimal 2 digit setelah desimal.
 * - Harus lebih besar dari nol.
 * - Tidak menerima pemisah ribuan atau notasi ilmiah.
 */
export function isValidMoney(value) {
  const amount = String(value ?? "").trim();

  if (!/^\d{1,16}(?:\.\d{1,2})?$/.test(amount)) {
    return false;
  }

  // Perbandingan string desimal tanpa Number/parseFloat.
  const [integerPart, decimalPart = ""] = amount.split(".");
  const normalizedInteger = integerPart.replace(/^0+/, "") || "0";
  const normalizedDecimal = decimalPart.padEnd(2, "0");

  return normalizedInteger !== "0" || normalizedDecimal !== "00";
}
