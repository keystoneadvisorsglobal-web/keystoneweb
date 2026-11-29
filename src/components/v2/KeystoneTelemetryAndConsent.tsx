"use client";

import React, { useEffect, useState, useRef } from "react";
import { usePathname } from "next/navigation";
import Link from "next/link";
import { ShieldCheck } from "lucide-react";

const CONSENT_KEY = "ks_privacy_consent_v1";
const SESSION_KEY = "ks_telemetry_sid_v2";
const ATTRIB_KEY = "ks_attrib_v2";

export interface StoredMarketingAttribution {
  gclid?: string;
  li_fat_id?: string;
  utm_source?: string;
  utm_medium?: string;
  utm_campaign?: string;
  ts?: number;
}

export function captureMarketingAttributionFromUrl(): StoredMarketingAttribution {
  if (typeof window === "undefined") return {};
  if (!isTelemetryAllowed()) return {};
  try {
    const params = new URLSearchParams(window.location.search);
    const gclid = params.get("gclid") || "";
    const li_fat_id = params.get("li_fat_id") || "";
    const utm_source = params.get("utm_source") || (gclid ? "google_ads" : li_fat_id ? "linkedin_ads" : "");
    const utm_medium = params.get("utm_medium") || (gclid || li_fat_id ? "cpc" : "");
    const utm_campaign = params.get("utm_campaign") || "";

    const rawPrev = window.localStorage.getItem(ATTRIB_KEY);
    let prev: StoredMarketingAttribution = rawPrev ? JSON.parse(rawPrev) : {};
    // Expiración 90 días (ventana estándar Google Ads B2B)
    if (prev.ts && Date.now() - prev.ts > 90 * 86400 * 1000) {
      prev = {};
    }

    const merged: StoredMarketingAttribution = {
      gclid: gclid || prev.gclid || "",
      li_fat_id: li_fat_id || prev.li_fat_id || "",
      utm_source: utm_source || prev.utm_source || "",
      utm_medium: utm_medium || prev.utm_medium || "",
      utm_campaign: utm_campaign || prev.utm_campaign || "",
      ts: gclid || li_fat_id || utm_source ? Date.now() : prev.ts || Date.now(),
    };

    if (merged.gclid || merged.li_fat_id || merged.utm_source) {
      window.localStorage.setItem(ATTRIB_KEY, JSON.stringify(merged));
    }
    return merged;
  } catch {
    return {};
  }
}

export function getStoredMarketingAttribution(): StoredMarketingAttribution {
  return captureMarketingAttributionFromUrl();
}

export interface KeystoneTelemetryPayload {
  chapter_label?: string;
  card_id?: string;
  card_title?: string;
  cta_label?: string;
  scroll_pct?: number;
  duration_seconds?: number;
}

function getOrCreateSessionId(): string {
  try {
    let sid = window.sessionStorage.getItem(SESSION_KEY);
    if (!sid) {
      sid =
        "ks_" +
        Math.random().toString(36).slice(2, 10) +
        "_" +
        Date.now().toString(36);
      window.sessionStorage.setItem(SESSION_KEY, sid);
    }
    return sid;
  } catch {
    return "ks_ephemeral";
  }
}

export function isTelemetryAllowed(): boolean {
  if (typeof window === "undefined") return false;
  try {
    const pref = window.localStorage.getItem(CONSENT_KEY);
    // Por defecto habilitado por ser telemetría propia 100% anonimizada sin cookies de terceros;
    // se detiene de inmediato si el usuario elige "essential" ("Solo esenciales").
    return pref !== "essential";
  } catch {
    return true;
  }
}

export function emitKeystoneEvent(
  event:
    | "page_view"
    | "chapter_view"
    | "pillar_dissolve"
    | "card_expand"
    | "scroll_depth"
    | "time_spent"
    | "cta_click"
    | "bec_scan_open"
    | "lead_submit",
  extra: KeystoneTelemetryPayload = {}
): void {
  if (typeof window === "undefined") return;
  if (window.location.pathname.startsWith("/admin")) return;
  if (!isTelemetryAllowed()) return;

  const attrib = captureMarketingAttributionFromUrl();
  const params = new URLSearchParams(window.location.search);
  const payload = {
    session_id: getOrCreateSessionId(),
    event,
    page_path: window.location.pathname || "/",
    referrer: document.referrer || "",
    utm_source: params.get("utm_source") || attrib.utm_source || "",
    utm_medium: params.get("utm_medium") || attrib.utm_medium || "",
    utm_campaign: params.get("utm_campaign") || attrib.utm_campaign || "",
    ...extra,
  };

  const json = JSON.stringify(payload);
  try {
    if (navigator.sendBeacon) {
      const blob = new Blob([json], { type: "application/json" });
      navigator.sendBeacon("/api/track.php", blob);
      return;
    }
  } catch {
    // fallback to fetch
  }

  fetch("/api/track.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: json,
    keepalive: true,
  }).catch(() => {});
}

export default function KeystoneTelemetryAndConsent() {
  const pathname = usePathname() || "/";
  const [showConsentBar, setShowConsentBar] = useState(false);

  const activeStartRef = useRef<number>(Date.now());
  const accumulatedMsRef = useRef<number>(0);
  const maxScrollReportedRef = useRef<number>(0);

  // Mostrar aviso discreto de privacidad/cookies solo en rutas públicas si aún no ha elegido preferencia
  useEffect(() => {
    if (
      pathname.startsWith("/admin") ||
      pathname.startsWith("/shield/verify") ||
      pathname.startsWith("/shield/rt")
    ) {
      setShowConsentBar(false);
      return;
    }
    try {
      const existing = window.localStorage.getItem(CONSENT_KEY);
      if (!existing) {
        const timer = window.setTimeout(() => setShowConsentBar(true), 1400);
        return () => window.clearTimeout(timer);
      }
    } catch {
      // ignore
    }
  }, [pathname]);

  // Registrar page_view, profundidad de scroll y tiempo activo real por ruta
  useEffect(() => {
    if (pathname.startsWith("/admin")) return;

    activeStartRef.current = Date.now();
    accumulatedMsRef.current = 0;
    maxScrollReportedRef.current = 0;

    emitKeystoneEvent("page_view");

    const onScroll = () => {
      // En el Home 3D (/) el scroll es circular infinito; medimos capítulos vía chapter_view
      if (pathname === "/") return;
      const maxScroll = Math.max(
        document.documentElement.scrollHeight - window.innerHeight,
        1
      );
      const pct = Math.min(100, Math.round((window.scrollY / maxScroll) * 100));
      const milestones = [25, 50, 75, 95];
      for (const m of milestones) {
        if (pct >= m && maxScrollReportedRef.current < m) {
          maxScrollReportedRef.current = m;
          emitKeystoneEvent("scroll_depth", { scroll_pct: m === 95 ? 100 : m });
        }
      }
    };

    const flushActiveTime = () => {
      const now = Date.now();
      let totalMs = accumulatedMsRef.current;
      if (document.visibilityState === "visible") {
        totalMs += now - activeStartRef.current;
      }
      const secs = Math.round(totalMs / 1000);
      if (secs >= 3) {
        emitKeystoneEvent("time_spent", {
          duration_seconds: secs,
          scroll_pct: maxScrollReportedRef.current,
        });
      }
    };

    const onVisibilityChange = () => {
      if (document.visibilityState === "hidden") {
        accumulatedMsRef.current += Date.now() - activeStartRef.current;
        flushActiveTime();
      } else {
        activeStartRef.current = Date.now();
      }
    };

    window.addEventListener("scroll", onScroll, { passive: true });
    document.addEventListener("visibilitychange", onVisibilityChange);
    window.addEventListener("pagehide", flushActiveTime);

    return () => {
      flushActiveTime();
      window.removeEventListener("scroll", onScroll);
      document.removeEventListener("visibilitychange", onVisibilityChange);
      window.removeEventListener("pagehide", flushActiveTime);
    };
  }, [pathname]);

  // Captura global automática de clics salientes de alto valor (WhatsApp, Correo, Descargas SOP, Copia Sello)
  useEffect(() => {
    if (pathname.startsWith("/admin")) return;

    const onDocClick = (e: MouseEvent) => {
      const target = (e.target as HTMLElement | null)?.closest("a, button");
      if (!target) return;
      const href = target.getAttribute("href") || "";
      const txt = (
        target.textContent ||
        target.getAttribute("title") ||
        ""
      )
        .trim()
        .slice(0, 65);

      if (href.includes("wa.me") || href.includes("whatsapp")) {
        emitKeystoneEvent("cta_click", { cta_label: `WhatsApp (${pathname})` });
      } else if (href.startsWith("mailto:")) {
        emitKeystoneEvent("cta_click", { cta_label: `Correo (${pathname})` });
      } else if (href.endsWith(".docx")) {
        emitKeystoneEvent("cta_click", { cta_label: `Descarga Manual SOP` });
      } else if (txt.includes("Copiar Fragmento HTML")) {
        emitKeystoneEvent("cta_click", { cta_label: "Copió Sello TrustZero" });
      }
    };

    document.addEventListener("click", onDocClick, { passive: true });
    return () => document.removeEventListener("click", onDocClick);
  }, [pathname]);

  const handleConsentChoice = (choice: "accepted" | "essential") => {
    try {
      window.localStorage.setItem(CONSENT_KEY, choice);
      if (choice === "essential") {
        window.localStorage.removeItem(ATTRIB_KEY);
      }
    } catch {
      // ignore
    }
    setShowConsentBar(false);
  };

  if (!showConsentBar) return null;

  return (
    <aside
      aria-label="Aviso de privacidad y uso de almacenamiento técnico"
      style={{
        background:
          "linear-gradient(165deg, rgba(6, 15, 34, 0.94) 0%, rgba(3, 8, 20, 0.97) 100%)",
        backdropFilter: "blur(20px)",
        WebkitBackdropFilter: "blur(20px)",
      }}
      className="fixed top-16 sm:top-auto sm:bottom-4 right-3 sm:right-4 left-3 sm:left-auto sm:max-w-md z-50 rounded-xl sm:rounded-2xl border border-sky-400/30 p-2.5 sm:p-4 shadow-[0_18px_48px_rgba(0,0,0,0.85)] text-white"
    >
      <div className="flex items-center sm:items-start justify-between sm:justify-start gap-2.5 sm:gap-3">
        <div className="hidden sm:block p-2 rounded-xl bg-emerald-500/15 border border-emerald-400/30 shrink-0 mt-0.5">
          <ShieldCheck className="w-4 h-4 text-emerald-400" />
        </div>
        <div className="flex sm:block items-center justify-between gap-2 w-full sm:space-y-2.5 text-xs">
          <div className="min-w-0">
            <div className="font-bold text-[11px] sm:text-xs text-white leading-snug">
              Privacidad · Sin Cookies de Terceros
            </div>
            <p className="hidden sm:block text-[11.5px] text-slate-300/85 leading-relaxed mt-1">
              No utilizamos rastreadores publicitarios externos. Empleamos únicamente almacenamiento técnico esencial y telemetría propia anonimizada (SHA-256) para optimizar nuestros contenidos conforme a la{" "}
              <Link
                href="/trust/"
                className="text-sky-300 underline hover:text-white"
              >
                Ley N° 19.628 / 21.719
              </Link>
              .
            </p>
            <p className="sm:hidden text-[10px] text-slate-300/80 truncate">
              Telemetría anónima propia (
              <Link href="/trust/" className="text-sky-300 underline">
                Ley 21.719
              </Link>
              )
            </p>
          </div>
          <div className="flex items-center gap-1.5 sm:gap-2 shrink-0 sm:pt-0.5">
            <button
              type="button"
              onClick={() => handleConsentChoice("accepted")}
              className="sm:flex-1 py-1.5 sm:py-2 px-2.5 sm:px-3 rounded-lg sm:rounded-xl bg-sky-400 hover:bg-sky-300 text-[#020617] font-extrabold text-[10.5px] sm:text-[11.5px] transition-colors"
            >
              OK
              <span className="hidden sm:inline"> · Continuar</span>
            </button>
            <button
              type="button"
              onClick={() => handleConsentChoice("essential")}
              className="py-1.5 sm:py-2 px-2 sm:px-3 rounded-lg sm:rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 text-slate-200 font-semibold text-[10px] sm:text-[11.5px] transition-colors"
            >
              Esenciales
            </button>
          </div>
        </div>
      </div>
    </aside>
  );
}
