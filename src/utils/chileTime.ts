/**
 * Formatea marcas de tiempo UTC de SQLite/PHP ("YYYY-MM-DD HH:MM:SS") o ISO 8601
 * a la Zona Horaria Oficial de Chile Continental (`America/Santiago` — CLT/CLST).
 */
export function formatChileTime(raw?: string | null): string {
  if (!raw) return "—";
  const trimmed = String(raw).trim();
  if (!trimmed) return "—";

  // Si ya viene solo una fecha YYYY-MM-DD sin hora, devolverla tal cual
  if (/^\d{4}-\d{2}-\d{2}$/.test(trimmed)) {
    return trimmed;
  }

  let isoCandidate = trimmed;
  // Formato estándar SQLite CURRENT_TIMESTAMP (siempre UTC): "2026-11-30 02:24:58"
  if (/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}(:\d{2})?$/.test(trimmed)) {
    isoCandidate = trimmed.replace(" ", "T") + "Z";
  }

  const dt = new Date(isoCandidate);
  if (Number.isNaN(dt.getTime())) {
    return trimmed;
  }

  try {
    const parts = new Intl.DateTimeFormat("en-CA", {
      timeZone: "America/Santiago",
      year: "numeric",
      month: "2-digit",
      day: "2-digit",
      hour: "2-digit",
      minute: "2-digit",
      second: "2-digit",
      hour12: false,
    }).formatToParts(dt);

    const map: Record<string, string> = {};
    for (const p of parts) {
      map[p.type] = p.value;
    }
    const hh = map.hour === "24" ? "00" : map.hour;
    return `${map.year}-${map.month}-${map.day} ${hh}:${map.minute}:${map.second}`;
  } catch {
    return trimmed;
  }
}
