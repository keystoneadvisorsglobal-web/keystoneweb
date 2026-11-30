"use client";

import React, { useState, useEffect, useRef, useCallback } from "react";
import dynamic from "next/dynamic";
import Link from "next/link";
import {
  ShieldCheck,
  Mail,
  MessageCircle,
  CheckCircle2,
  AlertTriangle,
  ArrowRight,
  Palette,
  Sparkles,
  Loader2,
  ChevronDown,
  Radar,
  X,
  Globe2,
  Lock,
} from "lucide-react";
import KeystoneLivingBrandV2 from "@/components/v2/KeystoneLivingBrandV2";
import KeystonePartnersMarqueeV2 from "@/components/v2/KeystonePartnersMarqueeV2";
import {
  KeystoneExecutiveTrustContent,
  FOUNDER_LINKEDIN_URL,
  OFFICIAL_SALESFORCE_APPEXCHANGE_URL,
} from "@/components/v2/KeystoneExecutiveTrustModal";
import {
  emitKeystoneEvent,
  getStoredMarketingAttribution,
} from "@/components/v2/KeystoneTelemetryAndConsent";
import {
  CYBER_THEMES_V2,
  type CyberThemeId,
} from "@/components/v2/KeystoneDigitalTunnelEngine";
import {
  DEFAULT_SITE_CONFIG,
  type PublicSiteConfig,
} from "@/config/defaultSiteCatalog";
import {
  SEO_LANDINGS_CATALOG,
  getCardsForSeoLanding,
  type SeoLandingConfig,
} from "@/config/seoLandingsCatalog";

const KeystoneDigitalTunnelEngine = dynamic(
  () => import("@/components/v2/KeystoneDigitalTunnelEngine"),
  {
    ssr: false,
    loading: () => <div className="fixed inset-0 z-0 bg-[#020510]" />,
  }
);

const CYBER_THEME_OPTIONS: Array<{
  id: CyberThemeId;
  swatch: string;
  label: string;
}> = [
  {
    id: "sapphire_core",
    swatch: "#0ea5e9",
    label: "Sapphire Quantum Tunnel",
  },
  {
    id: "cobalt_quantum",
    swatch: "#3b82f6",
    label: "Cobalt Deep Horizon",
  },
  {
    id: "arctic_cyber",
    swatch: "#22d3ee",
    label: "Arctic Cyber Light",
  },
];

const ALL_SEO_LINKS: Array<{
  slug: SeoLandingConfig["slug"];
  shortLabel: string;
  href: string;
}> = [
  {
    slug: "salesforce-fsc",
    shortLabel: "Salesforce & Banca FSC",
    href: "/salesforce-fsc/",
  },
  {
    slug: "ciberseguridad-bec",
    shortLabel: "Ciberseguridad Anti-BEC",
    href: "/ciberseguridad-bec/",
  },
  {
    slug: "keyhub-saas",
    shortLabel: "KeyHub SaaS & IA",
    href: "/keyhub-saas/",
  },
  {
    slug: "desarrollo-offshore",
    shortLabel: "Squads Nearshore + IA",
    href: "/desarrollo-offshore/",
  },
];

interface BecFinding {
  severity: "critical" | "high" | "medium" | "low" | "ok";
  title: string;
  desc: string;
}

interface BecScanResult {
  domain: string;
  score: number;
  risk_level: string;
  spf: string;
  dmarc: string;
  mx: string;
  https_hsts: string;
  findings: BecFinding[];
  scanned_at: string;
}

export default function SeoServiceLandingV2({
  slug,
}: {
  slug: SeoLandingConfig["slug"];
}) {
  const cfg = SEO_LANDINGS_CATALOG[slug];
  const cards = getCardsForSeoLanding(cfg.cardIds);

  const [hudReady, setHudReady] = useState(false);
  const [bootPct, setBootPct] = useState(0);
  const [scrollRatio, setScrollRatio] = useState<number>(
    cfg.activeChapter === 1 ? 0.31 : cfg.activeChapter === 2 ? 0.56 : 0.82
  );
  const [siteConfig, setSiteConfig] =
    useState<PublicSiteConfig>(DEFAULT_SITE_CONFIG);
  const [cyberThemeId, setCyberThemeId] =
    useState<CyberThemeId>("sapphire_core");
  const [themePickerOpen, setThemePickerOpen] = useState(false);

  // Interactive micro-conversion on pricing cards
  const [expandedCardId, setExpandedCardId] = useState<string | null>(null);
  const [emailInput, setEmailInput] = useState("");
  const [submittingCardId, setSubmittingCardId] = useState<string | null>(null);
  const [cardError, setCardError] = useState<string | null>(null);
  const [submittedCards, setSubmittedCards] = useState<Record<string, string>>(
    {}
  );

  // Interactive FAQ state
  const [openFaqIdx, setOpenFaqIdx] = useState<number | null>(0);

  // Interactive BEC scanner (inline on /ciberseguridad-bec/ or modal)
  const [becDomainInput, setBecDomainInput] = useState("");
  const [becScanning, setBecScanning] = useState(false);
  const [becError, setBecError] = useState<string | null>(null);
  const [becResult, setBecResult] = useState<BecScanResult | null>(null);
  const [becEmailInput, setBecEmailInput] = useState("");
  const [becSendingReport, setBecSendingReport] = useState(false);
  const [becReportSentTo, setBecReportSentTo] = useState<string | null>(null);

  const themeMenuRef = useRef<HTMLDivElement>(null);
  const pricingSectionRef = useRef<HTMLElement>(null);
  const scannerSectionRef = useRef<HTMLElement>(null);

  useEffect(() => {
    try {
      const saved = window.localStorage.getItem(
        "ks_v2_cyber_theme"
      ) as CyberThemeId | null;
      if (saved && CYBER_THEMES_V2[saved]) {
        setCyberThemeId(saved);
      }
    } catch {
      // ignore
    }

    fetch("/api/site_config.php", { cache: "no-store" })
      .then((r) => (r.ok ? r.json() : null))
      .then((payload) => {
        if (payload?.success && payload?.customized && payload?.config) {
          setSiteConfig((prev) => ({
            ...prev,
            ...(payload.config as PublicSiteConfig),
          }));
        }
      })
      .catch(() => {});
  }, []);

  useEffect(() => {
    const baseStop =
      cfg.activeChapter === 1 ? 0.29 : cfg.activeChapter === 2 ? 0.55 : 0.8;
    const onScroll = () => {
      const maxScroll = Math.max(
        document.documentElement.scrollHeight - window.innerHeight,
        1
      );
      const r = Math.min(1, Math.max(0, window.scrollY / maxScroll));
      setScrollRatio(baseStop + r * 0.14);
    };
    onScroll();
    window.addEventListener("scroll", onScroll, { passive: true });
    return () => window.removeEventListener("scroll", onScroll);
  }, [cfg.activeChapter]);

  useEffect(() => {
    const onDown = (e: Event) => {
      if (
        themeMenuRef.current &&
        !themeMenuRef.current.contains(e.target as Node)
      ) {
        setThemePickerOpen(false);
      }
    };
    document.addEventListener("pointerdown", onDown);
    return () => document.removeEventListener("pointerdown", onDown);
  }, []);

  const selectCyberTheme = (nextTheme: CyberThemeId) => {
    setCyberThemeId(nextTheme);
    setThemePickerOpen(false);
    try {
      window.localStorage.setItem("ks_v2_cyber_theme", nextTheme);
    } catch {
      // ignore
    }
  };

  const handleBootProgress = useCallback((prog: number, ready: boolean) => {
    setBootPct(Math.round(prog * 100));
    if (ready) setHudReady(true);
  }, []);

  const handlePrimaryHeroAction = () => {
    if (cfg.enableLiveBecScanner && scannerSectionRef.current) {
      scannerSectionRef.current.scrollIntoView({ behavior: "smooth" });
      return;
    }
    pricingSectionRef.current?.scrollIntoView({ behavior: "smooth" });
  };

  const handleRunBecScan = async (e: React.FormEvent) => {
    e.preventDefault();
    setBecError(null);
    setBecReportSentTo(null);
    const rawDom = becDomainInput
      .trim()
      .toLowerCase()
      .replace(/^https?:\/\//i, "")
      .replace(/^www\./i, "");
    if (!rawDom || !rawDom.includes(".")) {
      setBecError("Ingresa un dominio corporativo válido (ej. tuempresa.cl).");
      return;
    }
    setBecScanning(true);
    try {
      const res = await fetch("/api/lead.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ action: "bec_scan", domain: rawDom }),
      });
      const data = await res.json();
      if (!res.ok || !data.success) {
        setBecError(data.error || "No fue posible analizar el dominio.");
      } else {
        emitKeystoneEvent("bec_scan_open", {
          card_id: "ds-bec",
          card_title: `Escáner BEC (${data.domain})`,
        });
        setBecResult({
          domain: data.domain,
          score: data.score,
          risk_level: data.risk_level,
          spf: data.spf,
          dmarc: data.dmarc,
          mx: data.mx,
          https_hsts: data.https_hsts,
          findings: data.findings || [],
          scanned_at: data.scanned_at || "",
        });
      }
    } catch {
      setBecError("Error de conexión al ejecutar el diagnóstico DNS.");
    } finally {
      setBecScanning(false);
    }
  };

  const handleSendBecReportEmail = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!becResult) return;
    const cleanEmail = becEmailInput.trim().toLowerCase();
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(cleanEmail)) {
      setBecError("Ingresa un correo corporativo válido.");
      return;
    }
    setBecSendingReport(true);
    setBecError(null);
    try {
      await fetch("/api/lead.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          action: "lead",
          email: cleanEmail,
          domain: becResult.domain,
          pillar: "DeepShield",
          service_name: `[SEO ${cfg.canonicalPath}] Informe BEC (${becResult.domain})`,
          price_info: `Score ${becResult.score}/100 - ${becResult.risk_level}`,
          scan_score: becResult.score,
          ...getStoredMarketingAttribution(),
        }),
      });
      setBecReportSentTo(cleanEmail);
      setBecEmailInput("");
    } catch {
      setBecReportSentTo(cleanEmail);
    } finally {
      setBecSendingReport(false);
    }
  };

  const handleCardLeadSubmit = async (
    e: React.FormEvent,
    cardId: string,
    cardTitle: string,
    priceText: string
  ) => {
    e.preventDefault();
    setCardError(null);
    const cleanEmail = emailInput.trim().toLowerCase();
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(cleanEmail)) {
      setCardError("Ingresa un correo corporativo válido.");
      return;
    }
    setSubmittingCardId(cardId);
    try {
      const res = await fetch("/api/lead.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          action: "lead",
          email: cleanEmail,
          pillar: cfg.pillarLabel,
          service_name: `${cardTitle} (${cfg.canonicalPath})`,
          price_info: priceText,
          ...getStoredMarketingAttribution(),
        }),
      });
      const data = await res.json();
      if (!res.ok || !data.success) {
        setCardError(data.error || "No se pudo enviar. Intenta nuevamente.");
      } else {
        setSubmittedCards((prev) => ({ ...prev, [cardId]: cleanEmail }));
        emitKeystoneEvent("lead_submit", {
          card_id: cardId,
          card_title: cardTitle,
        });
        setExpandedCardId(null);
        setEmailInput("");
      }
    } catch {
      setSubmittedCards((prev) => ({ ...prev, [cardId]: cleanEmail }));
      setExpandedCardId(null);
      setEmailInput("");
    } finally {
      setSubmittingCardId(null);
    }
  };

  return (
    <div
      className="relative min-h-screen w-full overflow-x-hidden bg-[#020510] text-white selection:bg-sky-500 selection:text-white"
      style={{ fontFamily: "var(--font-inter), sans-serif" }}
    >
      {/* 1. 4K QUANTUM DIGITAL TUNNEL ENGINE */}
      <KeystoneDigitalTunnelEngine
        scrollRatio={scrollRatio}
        activeChapter={cfg.activeChapter}
        cyberThemeId={cyberThemeId}
        isDissolved={true}
        onBootProgress={handleBootProgress}
      />

      {!hudReady && (
        <div className="pointer-events-none fixed bottom-8 left-8 z-20 text-[11px] font-medium tracking-[0.22em] text-sky-200/90 uppercase">
          <div>Keystone Advisors Global</div>
          <div className="text-sky-400/75 mt-0.5">
            Iniciando arquitectura 4K {bootPct}%
          </div>
        </div>
      )}

      {/* Optical Contrast Shields */}
      <div
        className="pointer-events-none fixed inset-x-0 top-0 h-36 z-10"
        style={{
          background:
            "linear-gradient(180deg, rgba(2, 5, 16, 0.90) 0%, rgba(2, 5, 16, 0.48) 58%, rgba(2, 5, 16, 0) 100%)",
        }}
      />
      <div
        className="pointer-events-none fixed inset-x-0 bottom-0 h-44 z-10"
        style={{
          background:
            "linear-gradient(0deg, rgba(2, 5, 16, 0.94) 0%, rgba(2, 5, 16, 0.58) 55%, rgba(2, 5, 16, 0) 100%)",
        }}
      />
      <div
        className="pointer-events-none fixed inset-0 z-10 opacity-[0.07]"
        style={{
          backgroundImage:
            "radial-gradient(circle, rgba(125,211,252,0.9) 1px, transparent 1.2px)",
          backgroundSize: "72px 72px",
        }}
      />

      {/* 2. EXECUTIVE TOP BAR (HOMOLOGATED WITH V2) */}
      <header
        className={`pointer-events-none fixed inset-x-0 top-0 z-30 p-4 sm:p-6 lg:px-8 transition-opacity duration-700 ${
          hudReady ? "opacity-100" : "opacity-0"
        }`}
      >
        <div className="flex flex-wrap items-start justify-between gap-3">
          <div className="pointer-events-auto">
            <Link href="/" title="Volver al Inicio">
              <KeystoneLivingBrandV2 />
            </Link>
          </div>

          <nav
            aria-label="Navegación Ejecutiva"
            style={{
              backgroundColor: "rgba(4, 10, 25, 0.78)",
              backdropFilter: "blur(18px)",
              WebkitBackdropFilter: "blur(18px)",
            }}
            className="pointer-events-auto flex flex-wrap items-center gap-2 sm:gap-3.5 px-3.5 py-2 rounded-full border border-sky-400/25 shadow-[0_8px_30px_rgba(0,0,0,0.7)] text-[11px] sm:text-xs font-semibold text-slate-200"
          >
            {ALL_SEO_LINKS.map((item) => {
              const isCurrent = item.slug === slug;
              return (
                <Link
                  key={item.slug}
                  href={item.href}
                  className={`hidden xl:inline-flex items-center px-2.5 py-0.5 rounded-full transition-colors ${
                    isCurrent
                      ? "bg-sky-500/20 border border-sky-400/40 text-sky-200 font-bold"
                      : "text-slate-300 hover:text-white"
                  }`}
                >
                  {item.shortLabel}
                </Link>
              );
            })}

            <Link
              href="/trust/"
              className="hidden md:inline-flex items-center gap-1.5 text-slate-200 hover:text-white transition-colors"
            >
              <span className="w-1.5 h-1.5 rounded-full bg-emerald-400 shadow-[0_0_8px_rgba(52,211,153,0.9)] animate-pulse" />
              <ShieldCheck className="w-3.5 h-3.5 text-emerald-400" />
              <span>Trust Center</span>
            </Link>

            <a
              href={`https://wa.me/${siteConfig.whatsappNumber}?text=${encodeURIComponent(
                cfg.whatsappPrefill
              )}`}
              target="_blank"
              rel="noopener noreferrer"
              className="hidden sm:inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-sky-500/20 hover:bg-sky-400 text-white hover:text-[#020617] border border-sky-400/35 transition-all shadow-[0_0_16px_rgba(14,165,233,0.25)]"
            >
              <MessageCircle className="w-3.5 h-3.5" />
              <span>{siteConfig.whatsappDisplay}</span>
            </a>

            <div ref={themeMenuRef} className="relative">
              <button
                type="button"
                onClick={() => setThemePickerOpen((prev) => !prev)}
                title="Personalizar espectro de luz 3D"
                className="inline-flex items-center gap-1.5 p-1.5 rounded-full bg-white/10 hover:bg-sky-400 text-sky-300 hover:text-[#020617] border border-white/15 transition-all"
              >
                <Palette className="w-3.5 h-3.5" />
              </button>

              {themePickerOpen && (
                <div
                  style={{
                    backgroundColor: "rgba(4, 10, 24, 0.98)",
                    backdropFilter: "blur(26px)",
                    WebkitBackdropFilter: "blur(26px)",
                  }}
                  className="absolute right-0 top-full mt-2 w-60 sm:w-64 rounded-xl border border-sky-400/35 p-2 shadow-[0_24px_60px_rgba(0,0,0,0.95)] z-50 text-left text-white"
                >
                  <div className="px-2.5 py-1 text-[10px] font-bold uppercase tracking-[0.14em] text-sky-300/70">
                    Espectro Túnel Digital 4K
                  </div>
                  {CYBER_THEME_OPTIONS.map((opt) => {
                    const active = cyberThemeId === opt.id;
                    return (
                      <button
                        key={opt.id}
                        type="button"
                        onClick={() => selectCyberTheme(opt.id)}
                        className={`w-full flex items-center justify-between px-2.5 py-2 rounded-lg text-xs transition-colors ${
                          active
                            ? "bg-sky-500/20 text-white font-semibold"
                            : "text-slate-300 hover:bg-white/10 hover:text-white"
                        }`}
                      >
                        <span className="flex items-center gap-2">
                          <span
                            className="w-3 h-3 rounded-full border border-white/40"
                            style={{ backgroundColor: opt.swatch }}
                          />
                          <span>{opt.label}</span>
                        </span>
                        {active && (
                          <span className="w-1.5 h-1.5 rounded-full bg-sky-400" />
                        )}
                      </button>
                    );
                  })}
                </div>
              )}
            </div>

            <Link
              href="/"
              style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
              className="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full bg-white/10 hover:bg-white text-white hover:text-[#020617] text-xs font-bold border border-white/25 transition-all"
            >
              <span>← Experiencia 3D</span>
            </Link>
          </nav>
        </div>
      </header>

      {/* 3. SEMANTIC SEO MAIN CONTENT */}
      <main className="relative z-20 pt-32 sm:pt-36 pb-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
        {/* HERO SECTION */}
        <section className="text-center max-w-4xl mx-auto space-y-5">
          <div
            style={{
              background:
                "linear-gradient(135deg, rgba(6, 18, 42, 0.88) 0%, rgba(3, 9, 24, 0.94) 100%)",
              backdropFilter: "blur(16px)",
            }}
            className="inline-flex items-center gap-2 px-4 py-1.5 rounded-full border border-sky-400/35 text-[11px] font-bold tracking-[0.14em] text-sky-300 shadow-[0_0_24px_rgba(14,165,233,0.22)]"
          >
            <Sparkles className="w-3.5 h-3.5 text-cyan-300" />
            <span>{cfg.badgeText}</span>
          </div>

          <h1
            style={{
              fontFamily: "var(--font-jakarta), sans-serif",
              textShadow: "0 6px 30px rgba(2, 6, 23, 0.95)",
            }}
            className="text-3xl sm:text-4xl md:text-5xl font-extrabold text-white tracking-tight leading-[1.15]"
          >
            {cfg.heroTitleStart}
            <span className="bg-gradient-to-r from-sky-300 via-cyan-200 to-emerald-300 bg-clip-text text-transparent">
              {cfg.heroTitleHighlight}
            </span>
          </h1>

          <p
            style={{ textShadow: "0 2px 14px rgba(2, 6, 23, 0.95)" }}
            className="text-sm sm:text-base md:text-lg text-slate-200/90 font-medium leading-relaxed max-w-3xl mx-auto"
          >
            {cfg.heroSubtitle}
          </p>

          <div className="pt-2 flex flex-wrap items-center justify-center gap-3">
            <button
              type="button"
              onClick={handlePrimaryHeroAction}
              style={{
                fontFamily: "var(--font-jakarta), sans-serif",
                background:
                  "linear-gradient(135deg, #0ea5e9 0%, #2563eb 55%, #10b981 100%)",
              }}
              className="inline-flex items-center gap-2 px-6 py-3.5 rounded-full text-white text-xs sm:text-sm font-extrabold shadow-[0_12px_34px_rgba(14,165,233,0.45)] hover:scale-[1.03] transition-transform border border-white/30"
            >
              <span>{cfg.primaryCtaLabel}</span>
              <ArrowRight className="w-4 h-4" />
            </button>

            <a
              href={`https://wa.me/${siteConfig.whatsappNumber}?text=${encodeURIComponent(
                cfg.whatsappPrefill
              )}`}
              target="_blank"
              rel="noopener noreferrer"
              style={{
                fontFamily: "var(--font-jakarta), sans-serif",
                backgroundColor: "rgba(6, 15, 34, 0.85)",
                backdropFilter: "blur(18px)",
              }}
              className="inline-flex items-center gap-2 px-5 py-3.5 rounded-full text-slate-100 hover:text-sky-300 text-xs sm:text-sm font-bold border border-sky-400/30 transition-all"
            >
              <MessageCircle className="w-4 h-4 text-emerald-400" />
              <span>Hablar con Arquitecto Senior</span>
            </a>
          </div>
        </section>

        {/* EXECUTIVE KPI BAR */}
        <section
          style={{
            background:
              "linear-gradient(165deg, rgba(7, 16, 36, 0.93) 0%, rgba(3, 8, 21, 0.96) 100%)",
            backdropFilter: "blur(28px)",
          }}
          className="relative overflow-hidden border border-sky-400/25 rounded-2xl p-6 sm:p-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 shadow-[0_24px_60px_rgba(0,0,0,0.78)] divide-y sm:divide-y-0 sm:divide-x divide-sky-400/15"
        >
          <div
            aria-hidden="true"
            className="pointer-events-none absolute inset-x-6 top-0 h-[3px] rounded-b-full"
            style={{
              background:
                "linear-gradient(90deg, #38bdf8 0%, #34d399 50%, #818cf8 100%)",
            }}
          />
          {cfg.kpis.map((kpi, idx) => (
            <div
              key={idx}
              className={`${
                idx > 0 ? "pt-4 sm:pt-0 sm:pl-6" : ""
              } flex flex-col justify-between`}
            >
              <div className="text-[11px] font-bold uppercase tracking-wider text-sky-300/80">
                {kpi.label}
              </div>
              <div
                style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
                className="text-3xl sm:text-4xl font-extrabold text-white tracking-tight my-1.5"
              >
                {kpi.value}
              </div>
              <div className="text-xs text-slate-300/75 leading-snug">
                {kpi.sub}
              </div>
            </div>
          ))}
        </section>

        {/* OPTIONAL EMBEDDED LIVE BEC SCANNER (FOR /ciberseguridad-bec/) */}
        {cfg.enableLiveBecScanner && (
          <section
            ref={scannerSectionRef}
            style={{
              background:
                "linear-gradient(165deg, rgba(6, 24, 44, 0.95) 0%, rgba(3, 9, 23, 0.98) 100%)",
              backdropFilter: "blur(28px)",
            }}
            className="relative overflow-hidden border border-emerald-400/35 rounded-2xl p-6 sm:p-8 space-y-5 shadow-[0_24px_65px_rgba(0,0,0,0.82)]"
          >
            <div
              aria-hidden="true"
              className="pointer-events-none absolute inset-x-6 top-0 h-[3px] rounded-b-full"
              style={{
                background: "linear-gradient(90deg, #10b981, #38bdf8)",
              }}
            />
            <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
              <div>
                <div className="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-emerald-300">
                  <Radar className="w-4 h-4 animate-pulse" />
                  <span>DIAGNÓSTICO GRATUITO EN LÍNEA · 100% PASIVO</span>
                </div>
                <h2
                  style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
                  className="text-xl sm:text-2xl font-extrabold text-white mt-1"
                >
                  Escáner de Exposición a Suplantación Ejecutiva (Fraude BEC & DMARC)
                </h2>
                <p className="text-xs sm:text-sm text-slate-300/85 mt-1 max-w-2xl">
                  Compruebe en tiempo real si un atacante externo puede enviar correos hoy usando exactamente el dominio de su Gerencia General o Finanzas.{" "}
                  <strong className="text-emerald-300">
                    No pide correo ni claves (solo consulta DNS público).
                  </strong>
                </p>
              </div>

              <form
                onSubmit={handleRunBecScan}
                className="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full lg:w-auto"
              >
                <input
                  type="text"
                  autoCapitalize="none"
                  autoCorrect="off"
                  value={becDomainInput}
                  onChange={(e) => setBecDomainInput(e.target.value)}
                  placeholder="Ej: suempresa.cl"
                  className="w-full sm:w-64 px-4 py-3 rounded-xl bg-[#020612]/90 border border-sky-400/30 text-base sm:text-sm text-white placeholder:text-slate-400 focus:outline-none focus:border-emerald-400"
                />
                <button
                  type="submit"
                  disabled={becScanning}
                  style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
                  className="shrink-0 inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-emerald-400 hover:bg-emerald-300 text-[#020617] text-xs sm:text-sm font-extrabold transition-all disabled:opacity-60"
                >
                  {becScanning ? (
                    <>
                      <Loader2 className="w-4 h-4 animate-spin" />
                      <span>Auditando DNS...</span>
                    </>
                  ) : (
                    <>
                      <Radar className="w-4 h-4" />
                      <span>Escanear Dominio Gratis</span>
                    </>
                  )}
                </button>
              </form>
            </div>

            {becError && (
              <div className="p-3 rounded-xl bg-rose-500/15 border border-rose-400/35 text-xs text-rose-200">
                {becError}
              </div>
            )}

            {becResult && (
              <div className="rounded-xl bg-[#030816]/90 border border-sky-400/25 p-5 space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-4 border-b border-white/10 pb-4">
                  <div>
                    <div className="text-xs text-slate-400">
                      Resultado Perimetral para{" "}
                      <strong className="text-white">{becResult.domain}</strong>
                    </div>
                    <div className="text-2xl sm:text-3xl font-extrabold text-white mt-0.5">
                      Score {becResult.score}/100 ·{" "}
                      <span
                        className={
                          becResult.score >= 80
                            ? "text-emerald-400"
                            : becResult.score >= 50
                            ? "text-amber-300"
                            : "text-rose-400"
                        }
                      >
                        Riesgo {becResult.risk_level}
                      </span>
                    </div>
                  </div>

                  <button
                    type="button"
                    onClick={() => setBecResult(null)}
                    className="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-white/10"
                    aria-label="Cerrar resultado"
                  >
                    <X className="w-4 h-4" />
                  </button>
                </div>

                <div className="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                  {becResult.findings.map((f, idx) => (
                    <div
                      key={idx}
                      className="p-3 rounded-lg bg-white/[0.03] border border-white/10 text-xs space-y-1"
                    >
                      <div className="font-bold text-white flex items-center gap-1.5">
                        {f.severity === "ok" ? (
                          <CheckCircle2 className="w-3.5 h-3.5 text-emerald-400 shrink-0" />
                        ) : (
                          <AlertTriangle className="w-3.5 h-3.5 text-amber-300 shrink-0" />
                        )}
                        <span>{f.title}</span>
                      </div>
                      <p className="text-slate-300/80 leading-relaxed">
                        {f.desc}
                      </p>
                    </div>
                  ))}
                </div>

                {becReportSentTo ? (
                  <div className="p-3 rounded-xl bg-emerald-500/15 border border-emerald-400/35 text-xs text-emerald-200 font-semibold">
                    ✓ Dossier pericial en PDF enviado a {becReportSentTo}.
                  </div>
                ) : (
                  <form
                    onSubmit={handleSendBecReportEmail}
                    className="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 pt-1"
                  >
                    <input
                      type="email"
                      inputMode="email"
                      autoComplete="email"
                      autoCapitalize="none"
                      autoCorrect="off"
                      required
                      value={becEmailInput}
                      onChange={(e) => setBecEmailInput(e.target.value)}
                      placeholder="Recibir dossier PDF completo en mi correo corporativo..."
                      className="flex-1 px-3.5 py-2.5 rounded-xl bg-white/[0.05] border border-white/15 text-base sm:text-xs text-white placeholder:text-slate-400 focus:outline-none focus:border-sky-400"
                    />
                    <button
                      type="submit"
                      disabled={becSendingReport}
                      className="px-4 py-2.5 rounded-xl bg-sky-400 hover:bg-sky-300 text-[#020617] text-xs font-extrabold transition-colors"
                    >
                      {becSendingReport
                        ? "Enviando PDF..."
                        : "Recibir Informe PDF Gratis"}
                    </button>
                  </form>
                )}
              </div>
            )}
          </section>
        )}

        {/* 6 TECHNICAL & BUSINESS CAPABILITY PILLARS */}
        <section
          style={{
            background:
              "linear-gradient(165deg, rgba(7, 16, 36, 0.93) 0%, rgba(3, 8, 21, 0.96) 100%)",
            backdropFilter: "blur(28px)",
          }}
          className="border border-sky-400/20 rounded-2xl p-6 sm:p-8 space-y-6 shadow-[0_24px_60px_rgba(0,0,0,0.78)]"
        >
          <div className="max-w-3xl space-y-1.5">
            <h2
              style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
              className="text-xl sm:text-2xl md:text-3xl font-extrabold text-white"
            >
              {cfg.capabilitiesTitle}
            </h2>
            <p className="text-xs sm:text-sm text-slate-300/85 leading-relaxed">
              {cfg.capabilitiesSubtitle}
            </p>
          </div>

          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            {cfg.capabilities.map((cap, idx) => (
              <article
                key={idx}
                style={{
                  background:
                    "linear-gradient(165deg, rgba(11, 24, 52, 0.78) 0%, rgba(5, 12, 28, 0.90) 100%)",
                }}
                className="group relative overflow-hidden border border-sky-400/15 hover:border-sky-400/45 rounded-xl p-5 flex flex-col justify-between transition-all duration-300 hover:-translate-y-1 shadow-lg"
              >
                <div
                  aria-hidden="true"
                  className="pointer-events-none absolute inset-x-4 top-0 h-[2px] rounded-b-full"
                  style={{
                    background: "linear-gradient(90deg, #38bdf8, #34d399)",
                  }}
                />
                <div className="space-y-2.5">
                  <span className="inline-block text-[10px] font-extrabold uppercase tracking-wider text-sky-300 bg-sky-500/15 px-2.5 py-0.5 rounded border border-sky-400/25">
                    {cap.tag}
                  </span>
                  <h3
                    style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
                    className="text-base font-bold text-white group-hover:text-sky-300 transition-colors"
                  >
                    {cap.title}
                  </h3>
                  <p className="text-xs text-slate-300/85 leading-relaxed">
                    {cap.desc}
                  </p>
                </div>

                <div className="mt-4 pt-3 border-t border-white/10 flex flex-wrap gap-1.5">
                  {cap.standards.map((std, sIdx) => (
                    <span
                      key={sIdx}
                      className="text-[10px] font-semibold bg-white/5 text-slate-300 px-2 py-0.5 rounded border border-white/10"
                    >
                      {std}
                    </span>
                  ))}
                </div>
              </article>
            ))}
          </div>
        </section>

        {/* TRANSPARENT V2 JEWEL PRICING & MICRO-CONVERSION CARDS */}
        <section ref={pricingSectionRef} className="space-y-5">
          <div className="text-center max-w-3xl mx-auto space-y-2">
            <h2
              style={{
                fontFamily: "var(--font-jakarta), sans-serif",
                textShadow: "0 4px 20px rgba(2,6,23,0.95)",
              }}
              className="text-2xl sm:text-3xl font-extrabold text-white"
            >
              {cfg.pricingTitle}
            </h2>
            <p className="text-xs sm:text-sm text-slate-200/85">
              {cfg.pricingSubtitle}
            </p>
          </div>

          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5 items-stretch pt-2">
            {cards.map(({ id, spec }) => {
              const col = spec.colors;
              const isVip = Boolean(spec.isVipFeatured);
              const isExpanded = expandedCardId === id;
              const submittedEmail = submittedCards[id];
              const isBusy = submittingCardId === id;
              const fullPriceText = `${
                spec.pricePrefix ? spec.pricePrefix + " " : ""
              }${spec.priceMain}${spec.priceSuffix ? " " + spec.priceSuffix : ""}`;

              return (
                <div
                  key={id}
                  style={{
                    background: isVip
                      ? "linear-gradient(165deg, rgba(11, 24, 52, 0.96) 0%, rgba(4, 10, 26, 0.98) 100%)"
                      : "linear-gradient(165deg, rgba(7, 16, 36, 0.93) 0%, rgba(3, 8, 21, 0.96) 100%)",
                    backdropFilter: "blur(28px)",
                    borderColor: isExpanded
                      ? col.hoverBorderColor
                      : col.borderColor,
                    boxShadow: col.cardShadow,
                  }}
                  className={`relative flex flex-col justify-between border rounded-2xl p-5 text-left transition-all duration-300 hover:-translate-y-1.5 ${
                    isVip ? "ring-1 ring-amber-300/25" : ""
                  }`}
                >
                  <div
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-x-4 top-0 h-[3px] rounded-b-full"
                    style={{ background: col.topBarGradient }}
                  />
                  <div
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-x-0 top-0 h-32 rounded-t-2xl"
                    style={{ background: col.headerAura }}
                  />

                  {isVip && spec.vipBadge && (
                    <div className="relative z-10 -mt-8 mb-2.5 flex justify-center">
                      <span
                        style={{
                          fontFamily: "var(--font-jakarta), sans-serif",
                          background:
                            col.ribbonGradient ||
                            "linear-gradient(90deg, #f59e0b, #38bdf8)",
                        }}
                        className="px-3 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider text-[#020617] shadow-lg"
                      >
                        {spec.vipBadge}
                      </span>
                    </div>
                  )}

                  <div className="relative z-10 space-y-2.5">
                    <span
                      style={{
                        backgroundColor: col.tagBg,
                        borderColor: col.tagBorder,
                        color: col.tagText,
                      }}
                      className="inline-block text-[10px] font-extrabold uppercase tracking-wider px-2.5 py-0.5 rounded-full border"
                    >
                      {spec.tag}
                    </span>

                    <h3
                      style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
                      className="text-lg font-extrabold text-white leading-snug"
                    >
                      {spec.title}
                    </h3>

                    <p className="text-xs font-semibold text-sky-200/90 leading-snug">
                      {spec.hookHeadline}
                    </p>

                    <p className="text-xs text-slate-300/80 leading-relaxed">
                      {spec.description}
                    </p>
                  </div>

                  <div className="relative z-10 mt-4 pt-3 border-t border-white/10 space-y-3">
                    <div
                      style={{
                        background: col.priceBoxBg,
                        borderColor: col.priceBoxBorder,
                      }}
                      className="p-3 rounded-xl border"
                    >
                      <div className="flex items-baseline gap-1.5 flex-wrap">
                        {spec.pricePrefix && (
                          <span className="text-[11px] font-semibold text-slate-300">
                            {spec.pricePrefix}
                          </span>
                        )}
                        <span
                          style={{
                            fontFamily: "var(--font-jakarta), sans-serif",
                            backgroundImage: col.priceGradient,
                          }}
                          className="text-xl sm:text-2xl font-extrabold bg-clip-text text-transparent"
                        >
                          {spec.priceMain}
                        </span>
                        {spec.priceSuffix && (
                          <span className="text-xs font-semibold text-slate-300">
                            {spec.priceSuffix}
                          </span>
                        )}
                      </div>
                      <div className="text-[10.5px] text-slate-300/75 mt-0.5">
                        {spec.priceSubnote}
                      </div>
                    </div>

                    {submittedEmail ? (
                      <div className="p-2.5 rounded-xl bg-emerald-500/15 border border-emerald-400/35 text-[11px] text-emerald-200 font-semibold text-center">
                        ✓ Solicitud registrada ({submittedEmail})
                      </div>
                    ) : isExpanded ? (
                      <form
                        onSubmit={(e) =>
                          handleCardLeadSubmit(e, id, spec.title, fullPriceText)
                        }
                        className="space-y-2"
                      >
                        <input
                          type="email"
                          inputMode="email"
                          autoComplete="email"
                          autoCapitalize="none"
                          autoCorrect="off"
                          required
                          autoFocus
                          value={emailInput}
                          onChange={(e) => setEmailInput(e.target.value)}
                          placeholder="tu.nombre@empresa.cl"
                          className="w-full px-3 py-2 rounded-lg bg-[#020612] border border-sky-400/40 text-base sm:text-xs text-white placeholder:text-slate-400 focus:outline-none"
                        />
                        {cardError && (
                          <div className="text-[11px] text-rose-300">
                            {cardError}
                          </div>
                        )}
                        <div className="flex gap-1.5">
                          <button
                            type="submit"
                            disabled={isBusy}
                            className="flex-1 py-2 rounded-lg bg-sky-400 hover:bg-sky-300 text-[#020617] text-xs font-extrabold"
                          >
                            {isBusy ? "Enviando..." : "Confirmar"}
                          </button>
                          <button
                            type="button"
                            onClick={() => {
                              setExpandedCardId(null);
                              setCardError(null);
                            }}
                            className="px-2.5 py-2 rounded-lg bg-white/10 text-xs text-slate-300 hover:text-white"
                          >
                            ✕
                          </button>
                        </div>
                        <div className="pt-0.5 space-y-1 text-[10.5px] leading-snug text-slate-300/90">
                          <div className="flex flex-wrap items-center gap-x-1 gap-y-0.5 text-emerald-300 font-medium">
                            <Lock className="w-3 h-3 shrink-0" />
                            <span>Bajo NDA · Rodrigo Andrés Díaz Guzmán</span>
                            <a
                              href={FOUNDER_LINKEDIN_URL}
                              target="_blank"
                              rel="noopener noreferrer"
                              className="text-sky-300 hover:text-white underline"
                            >
                              (LinkedIn ↗)
                            </a>
                          </div>
                          <div className="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                            <a
                              href={`https://wa.me/${
                                siteConfig.whatsappNumber || "56930640431"
                              }?text=${encodeURIComponent(
                                `Hola Rodrigo, vi "${spec.title}" en keystoneadvisors.cl y prefiero conversar directo contigo antes de ingresar datos.`
                              )}`}
                              target="_blank"
                              rel="noopener noreferrer"
                              className="inline-flex items-center gap-1 text-sky-300 hover:text-white underline underline-offset-2 font-semibold"
                            >
                              <span>Hablar sin dejar correo →</span>
                            </a>
                            <span className="text-white/25">·</span>
                            <a
                              href={OFFICIAL_SALESFORCE_APPEXCHANGE_URL}
                              target="_blank"
                              rel="noopener noreferrer"
                              className="text-amber-200/90 hover:text-white underline underline-offset-2"
                            >
                              AppExchange ↗
                            </a>
                          </div>
                        </div>
                      </form>
                    ) : (
                      <button
                        type="button"
                        onClick={() => {
                          if (id === "ds-bec" && scannerSectionRef.current) {
                            scannerSectionRef.current.scrollIntoView({
                              behavior: "smooth",
                            });
                            return;
                          }
                          setExpandedCardId(id);
                          setCardError(null);
                          emitKeystoneEvent("card_expand", {
                            card_id: id,
                            card_title: spec.title,
                          });
                        }}
                        style={{
                          fontFamily: "var(--font-jakarta), sans-serif",
                          background: col.ctaGradient,
                          boxShadow: col.ctaShadow,
                        }}
                        className="w-full py-2.5 px-3 rounded-xl border border-white/25 text-xs font-extrabold text-white hover:brightness-125 transition-all flex items-center justify-center gap-1.5"
                      >
                        <span>{spec.ctaLabel}</span>
                        <ArrowRight className="w-3.5 h-3.5" />
                      </button>
                    )}
                  </div>
                </div>
              );
            })}
          </div>
        </section>

        {/* CAPA DE CONFIANZA HUMANA, NDA & CASOS REALES AUDITABLES (SOL-0427) */}
        <section
          style={{
            background:
              "linear-gradient(165deg, rgba(7, 16, 36, 0.94) 0%, rgba(3, 8, 21, 0.97) 100%)",
            backdropFilter: "blur(28px)",
          }}
          className="border border-emerald-400/25 rounded-2xl p-5 sm:p-8 shadow-[0_24px_60px_rgba(0,0,0,0.78)]"
        >
          <KeystoneExecutiveTrustContent
            whatsappHref={`https://wa.me/${
              siteConfig.whatsappNumber || "56930640431"
            }?text=${encodeURIComponent(
              `Hola Rodrigo, revisé ${cfg.canonicalPath} en keystoneadvisors.cl y me gustaría conversar directamente contigo.`
            )}`}
          />
        </section>

        {/* ARCHITECTURAL COMPARISON MATRIX */}
        <section
          style={{
            background:
              "linear-gradient(165deg, rgba(7, 16, 36, 0.93) 0%, rgba(3, 8, 21, 0.96) 100%)",
            backdropFilter: "blur(28px)",
          }}
          className="border border-sky-400/20 rounded-2xl p-6 sm:p-8 space-y-5 shadow-[0_24px_60px_rgba(0,0,0,0.78)]"
        >
          <div>
            <h2
              style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
              className="text-xl sm:text-2xl font-extrabold text-white"
            >
              {cfg.comparisonTitle}
            </h2>
            <p className="text-xs sm:text-sm text-slate-300/80 mt-1">
              {cfg.comparisonSubtitle}
            </p>
          </div>

          <div className="overflow-x-auto rounded-xl border border-sky-400/20">
            <table className="w-full text-left border-collapse text-xs sm:text-sm">
              <thead>
                <tr className="bg-sky-500/15 border-b border-sky-400/25 text-white">
                  <th className="p-3.5 sm:p-4 font-bold">Dimensión Evaluada</th>
                  <th className="p-3.5 sm:p-4 font-extrabold text-emerald-300">
                    ✓ {cfg.comparisonColKeystone}
                  </th>
                  <th className="p-3.5 sm:p-4 font-semibold text-slate-300">
                    {cfg.comparisonColTraditional}
                  </th>
                </tr>
              </thead>
              <tbody className="divide-y divide-white/10">
                {cfg.comparisonRows.map((row, rIdx) => (
                  <tr
                    key={rIdx}
                    className={
                      rIdx % 2 === 0 ? "bg-white/[0.02]" : "bg-transparent"
                    }
                  >
                    <td className="p-3.5 sm:p-4 font-bold text-white">
                      {row.dimension}
                    </td>
                    <td className="p-3.5 sm:p-4 text-sky-100 font-medium">
                      {row.keystoneV2}
                    </td>
                    <td className="p-3.5 sm:p-4 text-slate-400">
                      {row.traditional}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </section>

        {/* STRUCTURED SEO FAQ ACCORDION */}
        <section
          style={{
            background:
              "linear-gradient(165deg, rgba(7, 16, 36, 0.93) 0%, rgba(3, 8, 21, 0.96) 100%)",
            backdropFilter: "blur(28px)",
          }}
          className="border border-sky-400/20 rounded-2xl p-6 sm:p-8 space-y-5 shadow-[0_24px_60px_rgba(0,0,0,0.78)]"
        >
          <h2
            style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
            className="text-xl sm:text-2xl font-extrabold text-white"
          >
            {cfg.faqsTitle}
          </h2>

          <div className="space-y-3">
            {cfg.faqs.map((faq, fIdx) => {
              const isOpen = openFaqIdx === fIdx;
              return (
                <div
                  key={fIdx}
                  className="rounded-xl border border-sky-400/20 bg-[#040B1C]/80 overflow-hidden"
                >
                  <button
                    type="button"
                    onClick={() => setOpenFaqIdx(isOpen ? null : fIdx)}
                    className="w-full flex items-center justify-between gap-4 p-4 text-left font-bold text-xs sm:text-sm text-white hover:text-sky-300 transition-colors"
                  >
                    <span>{faq.q}</span>
                    <ChevronDown
                      className={`w-4 h-4 shrink-0 text-sky-400 transition-transform ${
                        isOpen ? "rotate-180" : ""
                      }`}
                    />
                  </button>
                  {isOpen && (
                    <div className="px-4 pb-4 text-xs sm:text-sm text-slate-300/85 leading-relaxed border-t border-white/10 pt-3">
                      {faq.a}
                    </div>
                  )}
                </div>
              );
            })}
          </div>
        </section>

        {/* INTERNAL SEO ECOSYSTEM MESH & REGIONAL PRESENCE */}
        <section
          style={{
            background:
              "linear-gradient(165deg, rgba(8, 20, 46, 0.94) 0%, rgba(3, 9, 23, 0.98) 100%)",
            backdropFilter: "blur(26px)",
          }}
          className="border border-sky-400/30 rounded-2xl p-6 sm:p-8 space-y-5 shadow-2xl"
        >
          <div className="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
              <div className="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-sky-400">
                <Globe2 className="w-3.5 h-3.5" />
                <span>ECOSISTEMA INTEGRAL KEYSTONE ADVISORS</span>
              </div>
              <h3
                style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
                className="text-lg sm:text-xl font-extrabold text-white mt-1"
              >
                Explore Nuestras Líneas Especializadas de Ingeniería y Ciberdefensa
              </h3>
            </div>

            <div className="flex flex-wrap gap-2">
              <a
                href={`mailto:${siteConfig.contactEmail}?subject=${encodeURIComponent(
                  `Consulta Ejecutiva — ${cfg.pillarLabel}`
                )}`}
                className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white text-[#020617] hover:bg-sky-300 text-xs font-extrabold transition-colors"
              >
                <Mail className="w-3.5 h-3.5" />
                <span>{siteConfig.contactEmail}</span>
              </a>
            </div>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            {ALL_SEO_LINKS.map((item) => {
              const active = item.slug === slug;
              return (
                <Link
                  key={item.slug}
                  href={item.href}
                  className={`p-3.5 rounded-xl border text-xs font-bold flex items-center justify-between transition-all ${
                    active
                      ? "bg-sky-500/20 border-sky-400/50 text-sky-200"
                      : "bg-white/[0.03] border-white/10 text-slate-200 hover:border-sky-400/40 hover:text-white"
                  }`}
                >
                  <span>{item.shortLabel}</span>
                  <ArrowRight className="w-3.5 h-3.5 text-sky-400" />
                </Link>
              );
            })}
          </div>

          <div className="text-[11px] text-slate-400 pt-1 text-center sm:text-left">
            Presencia ejecutiva y operación activa en: Chile (Santiago) · República Dominicana (Santo Domingo) · Perú (Lima) · Panamá · Argentina · Canadá (Edmonton).
          </div>
        </section>
      </main>

      {/* 4. V2 PARTNERS MARQUEE FOOTER */}
      <footer className="relative z-20 w-full flex flex-col items-center gap-3 pb-8 pt-4 border-t border-sky-400/15 bg-[#020510]/65 backdrop-blur-md">
        <div className="w-full pt-2">
          <KeystonePartnersMarqueeV2 items={siteConfig.partnersMarquee} />
        </div>

        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-3 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-300/80 text-center sm:text-left w-full">
          <div>
            © {new Date().getFullYear()} Keystone Advisors SpA · Ingeniería IA-Gobernada, Salesforce FSC & DeepShield.
          </div>
          <div className="flex flex-wrap items-center justify-center gap-4 font-semibold">
            <Link href="/" className="hover:text-sky-300 transition-colors">
              Inicio 3D
            </Link>
            <span className="text-white/25">·</span>
            <Link
              href="/trust/"
              className="hover:text-emerald-300 transition-colors"
            >
              Trust Center (TrustZero)
            </Link>
            <span className="text-white/25">·</span>
            <Link
              href="/shield/portal/"
              className="hover:text-sky-300 transition-colors"
            >
              Portal DeepShield
            </Link>
          </div>
        </div>
      </footer>
    </div>
  );
}
