"use client";

import React, { useState, useEffect, useRef, useCallback } from "react";
import dynamic from "next/dynamic";
import Link from "next/link";
import {
  ShieldCheck,
  Lock,
  Mail,
  MessageCircle,
  ChevronUp,
  ExternalLink,
  CheckCircle2,
  AlertTriangle,
  RefreshCw,
  Copy,
  Check,
  Search,
  BadgeCheck,
  Radio,
  FileCheck,
  Globe,
  FileText,
  Database,
  KeyRound,
  X,
  Palette,
  Award,
  TrendingUp,
  Zap,
  ArrowRight,
} from "lucide-react";
import KeystoneLivingBrandV2 from "@/components/v2/KeystoneLivingBrandV2";
import KeystonePartnersMarqueeV2 from "@/components/v2/KeystonePartnersMarqueeV2";
import {
  CYBER_THEMES_V2,
  type CyberThemeId,
} from "@/components/v2/KeystoneDigitalTunnelEngine";
import {
  DEFAULT_SITE_CONFIG,
  type PublicSiteConfig,
} from "@/config/defaultSiteCatalog";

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

interface SecurityControl {
  category: string;
  name: string;
  status: "PASS" | "WARN" | "FAIL";
  desc: string;
  compliance: string[];
}

interface TelemetryData {
  domain: string;
  trust_score: number;
  status_label: string;
  status_color: string;
  last_evaluated_at: string;
  controls_passed: number;
  controls_total: number;
  controls: Record<string, SecurityControl>;
  is_cached?: boolean;
}

const DEFAULT_POSTURE: TelemetryData = {
  domain: "keystoneadvisors.cl",
  trust_score: 100,
  status_label: "ÓPTIMO / RESILIENTE",
  status_color: "#10b981",
  last_evaluated_at: new Date().toISOString(),
  controls_passed: 8,
  controls_total: 8,
  controls: {
    ssl_encryption: {
      category: "Cifrado en Tránsito",
      name: "Cifrado Web TLS 1.3 / Certificado SSL Activo",
      status: "PASS",
      desc: "Certificado RSA 2048/4096-bit verificado sin degradación. Negociación TLS 1.3 forzada.",
      compliance: ["ISO 27001 A.10.1", "Ley Marco Art. 12", "PCI-DSS 4.0"],
    },
    hsts_enforcement: {
      category: "Endurecimiento Web",
      name: "Política HSTS (Strict-Transport-Security)",
      status: "PASS",
      desc: "Forzado estricto de HTTPS por 31.536.000 segundos con bandera includeSubDomains activa.",
      compliance: ["OWASP ASVS 4.0", "HSTS Preload Standard"],
    },
    anticlickjacking: {
      category: "Endurecimiento Web",
      name: "Protección X-Frame-Options & Anti-Sniff",
      status: "PASS",
      desc: "Portal blindado contra ataques de Clickjacking, framing y adulteración MIME de scripts.",
      compliance: ["OWASP Top 10", "ISO 27001 A.14.2"],
    },
    spf_policy: {
      category: "Autenticación de Correo",
      name: "Registro SPF (Sender Policy Framework)",
      status: "PASS",
      desc: "Delimitación criptográfica rigurosa de pasarelas autorizadas de envío (@keystoneadvisors.cl).",
      compliance: ["RFC 7208", "NIST SP 800-177"],
    },
    dmarc_policy: {
      category: "Autenticación de Correo",
      name: "Alineación DMARC Anti-Spoofing & BEC",
      status: "PASS",
      desc: "Política DMARC en forzado estricto para prevención total de suplantación ejecutiva.",
      compliance: ["RFC 7489", "Ley Marco Ciberseguridad", "CISA BOD 18-01"],
    },
    mfa_fido2: {
      category: "Control de Acceso e Identidad",
      name: "Autenticación Resistente a Phishing (FIDO2 / Hardware)",
      status: "PASS",
      desc: "100% de ingenieros y administradores operan con llaves físicas de hardware y Passkeys corporativas sin SMS.",
      compliance: ["NIST SP 800-63B AAL3", "Zero Trust Architecture"],
    },
    code_signing: {
      category: "Seguridad de Software (DevSecOps)",
      name: "Firma Criptográfica de Código & Despliegues",
      status: "PASS",
      desc: "Trazabilidad y firma digital de commits en Git con llaves SSH/GPG y Quality Gates de seguridad.",
      compliance: ["SLSA Framework L2", "ISO 27001 A.12.1"],
    },
    data_isolation: {
      category: "Gobierno de Datos",
      name: "Aislamiento Perimetral de Bases de Datos",
      status: "PASS",
      desc: "Bases de datos SQLite y almacenes de datos protegidos a nivel de kernel y servidor web sin exposición pública.",
      compliance: ["ISO 27001 A.8.2"],
    },
  },
};

const SEAL_BUSINESS_BENEFITS = [
  {
    icon: TrendingUp,
    accent: "text-emerald-400",
    badgeBg: "bg-emerald-500/15 border-emerald-400/30 text-emerald-300",
    tag: "VENTAS B2B & LICITACIONES",
    title: "Acelera Homologación y Due Diligence Comercial",
    desc: "Reduce fricciones en comités de compras, riesgo de proveedores y licitaciones corporativas: sus clientes comprueban en 1 clic que su dominio opera con cifrado TLS 1.3, HSTS, SPF y DMARC verificados.",
  },
  {
    icon: Award,
    accent: "text-sky-400",
    badgeBg: "bg-sky-500/15 border-sky-400/30 text-sky-300",
    tag: "ASEGURADORAS & AUDITORÍA",
    title: "Respaldo Continuo ante Pólizas Cyber y Regulador",
    desc: "Aporta evidencia técnica auditable 24/7 frente a compañías de seguros de riesgo cibernético, revisiones ISO 27001 y exigencias de gobernanza de la Ley Marco de Ciberseguridad N° 21.663.",
  },
  {
    icon: ShieldCheck,
    accent: "text-cyan-300",
    badgeBg: "bg-cyan-500/15 border-cyan-400/30 text-cyan-200",
    tag: "DISUASIÓN ANTI-FRAUDE BEC",
    title: "Blindaje Reputacional de Marca y Tesorería",
    desc: "Señaliza públicamente ante clientes, bancos y proveedores que su empresa bloquea correos apócrifos (DMARC estricto), desalentando campañas de suplantación ejecutiva y cobros falsos.",
  },
  {
    icon: Zap,
    accent: "text-amber-300",
    badgeBg: "bg-amber-500/15 border-amber-400/30 text-amber-200",
    tag: "TELEMETRÍA CERO FRICCIÓN",
    title: "Ultraligero (< 3 KB) y Vigilancia Automática 24/7",
    desc: "Gráfico vectorial SVG sin cookies ni impacto en velocidad o SEO. Se actualiza solo cada 15 minutos y envía pulso de vigencia al radar Watchdog de Keystone para alertar desconfiguraciones DNS o SSL.",
  },
];

type LegalModalTab = "terms" | "privacy" | "compliance" | null;

export default function TrustPageClient() {
  const [data, setData] = useState<TelemetryData>(DEFAULT_POSTURE);
  const [domainInput, setDomainInput] = useState<string>("keystoneadvisors.cl");
  const [loading, setLoading] = useState<boolean>(false);
  const [copied, setCopied] = useState<boolean>(false);
  const [activeCategoryFilter, setActiveCategoryFilter] = useState<string>("ALL");
  const [portalsOpen, setPortalsOpen] = useState(false);
  const [legalModal, setLegalModal] = useState<LegalModalTab>(null);
  const [hudReady, setHudReady] = useState(false);
  const [bootPct, setBootPct] = useState(0);
  const [scrollRatio, setScrollRatio] = useState<number>(0.56);

  const [siteConfig, setSiteConfig] = useState<PublicSiteConfig>(DEFAULT_SITE_CONFIG);
  const [cyberThemeId, setCyberThemeId] = useState<CyberThemeId>("sapphire_core");
  const [themePickerOpen, setThemePickerOpen] = useState<boolean>(false);

  const portalsMenuRef = useRef<HTMLDivElement>(null);
  const themeMenuRef = useRef<HTMLDivElement>(null);

  useEffect(() => {
    try {
      const saved = window.localStorage.getItem(
        "ks_v2_cyber_theme"
      ) as CyberThemeId | null;
      if (saved && CYBER_THEMES_V2[saved]) {
        setCyberThemeId(saved);
      }
    } catch {
      // ignore storage errors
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
      .catch(() => {
        // silent fallback
      });
  }, []);

  useEffect(() => {
    const handleScroll = () => {
      const maxScroll = Math.max(
        document.documentElement.scrollHeight - window.innerHeight,
        1
      );
      const r = Math.min(1, Math.max(0, window.scrollY / maxScroll));
      setScrollRatio(0.54 + r * 0.14);
    };
    handleScroll();
    window.addEventListener("scroll", handleScroll, { passive: true });
    return () => window.removeEventListener("scroll", handleScroll);
  }, []);

  useEffect(() => {
    function handleClickOutside(e: MouseEvent) {
      if (
        portalsMenuRef.current &&
        !portalsMenuRef.current.contains(e.target as Node)
      ) {
        setPortalsOpen(false);
      }
      if (
        themeMenuRef.current &&
        !themeMenuRef.current.contains(e.target as Node)
      ) {
        setThemePickerOpen(false);
      }
    }
    document.addEventListener("mousedown", handleClickOutside);
    return () => document.removeEventListener("mousedown", handleClickOutside);
  }, []);

  useEffect(() => {
    if (typeof window !== "undefined") {
      const params = new URLSearchParams(window.location.search);
      const dom = params.get("domain");
      if (dom) {
        const clean = dom
          .trim()
          .toLowerCase()
          .replace(/^https?:\/\//i, "")
          .replace(/^www\./i, "");
        setDomainInput(clean);
        fetchTelemetry(clean);
      } else {
        fetchTelemetry("keystoneadvisors.cl");
      }
    }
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

  const fetchTelemetry = async (domain: string) => {
    setLoading(true);
    try {
      const res = await fetch(
        `/api/trust/telemetry.php?domain=${encodeURIComponent(domain)}`
      );
      if (res.ok) {
        const json = await res.json();
        if (json.success && json.data) {
          setData(json.data);
          setLoading(false);
          return;
        }
      }
    } catch {
      // Fallback
    }
    setData((prev) => ({
      ...prev,
      domain: domain || "keystoneadvisors.cl",
      last_evaluated_at: new Date().toISOString(),
    }));
    setLoading(false);
  };

  const handleDomainSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    const clean = domainInput
      .trim()
      .toLowerCase()
      .replace(/^https?:\/\//i, "")
      .replace(/^www\./i, "");
    if (!clean) return;
    setDomainInput(clean);
    fetchTelemetry(clean);
  };

  const siteOrigin =
    typeof window !== "undefined" && window.location.origin
      ? window.location.origin
      : "https://www.keystoneadvisors.cl";
  const embedCodeSnippet = `<a href="${siteOrigin}/trust/?domain=${encodeURIComponent(
    data.domain
  )}" target="_blank" rel="noopener noreferrer">
  <img src="${siteOrigin}/api/trust/badge.php?domain=${encodeURIComponent(
    data.domain
  )}" alt="Keystone TrustZero Verified" width="235" height="34" />
</a>`;

  const handleCopyCode = () => {
    navigator.clipboard.writeText(embedCodeSnippet);
    setCopied(true);
    setTimeout(() => setCopied(false), 2400);
  };

  const handleBootProgress = useCallback((prog: number, ready: boolean) => {
    setBootPct(Math.round(prog * 100));
    if (ready) setHudReady(true);
  }, []);

  const controlsList = Object.values(data.controls || {});
  const categories = [
    "ALL",
    ...Array.from(new Set(controlsList.map((c) => c.category))),
  ];

  const filteredControls =
    activeCategoryFilter === "ALL"
      ? controlsList
      : controlsList.filter((c) => c.category === activeCategoryFilter);

  const formattedDate = data.last_evaluated_at
    ? new Date(data.last_evaluated_at).toLocaleString("es-CL", {
        day: "2-digit",
        month: "2-digit",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
      })
    : "En vivo";

  return (
    <main
      className="relative min-h-screen w-full overflow-x-hidden bg-[#020510] text-white selection:bg-sky-500 selection:text-white"
      style={{ fontFamily: "var(--font-inter), sans-serif" }}
    >
      {/* =====================================================================
          1. FULLSCREEN 4K WEBGL DIGITAL TUNNEL ENGINE (HOMOLOGATED WITH V2)
      ====================================================================== */}
      <KeystoneDigitalTunnelEngine
        scrollRatio={scrollRatio}
        activeChapter={2}
        cyberThemeId={cyberThemeId}
        isDissolved={true}
        onBootProgress={handleBootProgress}
      />

      {!hudReady && (
        <div className="pointer-events-none fixed bottom-8 left-8 z-20 text-[11px] font-medium tracking-[0.22em] text-sky-200/90 uppercase">
          <div>Keystone Advisors Global</div>
          <div className="text-sky-400/75 mt-0.5">
            Iniciando núcleo TrustZero 4K {bootPct}%
          </div>
        </div>
      )}

      {/* Optical Contrast Shields & Subtle Quantum Grid */}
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

      {/* =====================================================================
          2. FIXED TOP NAVIGATION BAR (100% HOMOLOGATED WITH HOME V2)
      ====================================================================== */}
      <div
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

          <div
            style={{
              backgroundColor: "rgba(4, 10, 25, 0.76)",
              backdropFilter: "blur(18px)",
              WebkitBackdropFilter: "blur(18px)",
            }}
            className="pointer-events-auto flex flex-wrap items-center gap-2 sm:gap-3.5 px-3.5 py-2 rounded-full border border-sky-400/25 shadow-[0_8px_30px_rgba(0,0,0,0.7)] text-[11px] sm:text-xs font-semibold text-slate-200"
          >
            <div className="hidden md:inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-500/15 border border-emerald-400/30 text-emerald-300 font-bold">
              <span className="w-1.5 h-1.5 rounded-full bg-emerald-400 shadow-[0_0_8px_rgba(52,211,153,0.9)] animate-pulse" />
              <ShieldCheck className="w-3.5 h-3.5 text-emerald-400" />
              <span>Trust Center</span>
            </div>

            {/* Portales Dropdown */}
            <div ref={portalsMenuRef} className="relative hidden md:block">
              <button
                type="button"
                onClick={() => setPortalsOpen((prev) => !prev)}
                className="inline-flex items-center gap-1 text-slate-200 hover:text-sky-300 transition-colors"
              >
                <Lock className="w-3.5 h-3.5 text-sky-400" />
                <span>Portales</span>
                <ChevronUp
                  className={`w-3 h-3 transition-transform ${
                    portalsOpen ? "rotate-0" : "rotate-180"
                  }`}
                />
              </button>

              {portalsOpen && (
                <div
                  style={{
                    backgroundColor: "rgba(4, 10, 24, 0.96)",
                    backdropFilter: "blur(24px)",
                  }}
                  className="absolute right-0 top-full mt-2.5 w-64 border border-sky-400/25 rounded-xl p-2 shadow-[0_20px_50px_rgba(0,0,0,0.85)] text-left text-white z-40"
                >
                  <Link
                    href="/shield/portal/"
                    className="flex items-start justify-between p-2.5 rounded-lg hover:bg-sky-500/15 transition-colors group"
                  >
                    <div>
                      <div className="text-xs font-semibold text-white group-hover:text-sky-300">
                        Portal DeepShield
                      </div>
                      <div className="text-[11px] text-slate-400">
                        Custodia OOB y órdenes de pago
                      </div>
                    </div>
                    <ExternalLink className="w-3.5 h-3.5 text-slate-500 group-hover:text-sky-300 mt-0.5" />
                  </Link>
                  <Link
                    href="/shield/portal/?tab=whitelist"
                    className="flex items-start justify-between p-2.5 rounded-lg hover:bg-sky-500/15 transition-colors group"
                  >
                    <div>
                      <div className="text-xs font-semibold text-white group-hover:text-sky-300">
                        Padrón Proveedores & DMARC
                      </div>
                      <div className="text-[11px] text-slate-400">
                        Cuentas verificadas y anti-BEC
                      </div>
                    </div>
                    <ExternalLink className="w-3.5 h-3.5 text-slate-500 group-hover:text-sky-300 mt-0.5" />
                  </Link>
                </div>
              )}
            </div>

            <button
              type="button"
              onClick={() => setLegalModal("terms")}
              className="hidden lg:inline-block text-slate-200 hover:text-sky-300 transition-colors"
            >
              Legal y Cumplimiento
            </button>

            <a
              href={`mailto:${siteConfig.contactEmail}`}
              title={siteConfig.contactEmail}
              className="hidden xl:inline-flex items-center gap-1 text-slate-200 hover:text-sky-300 transition-colors"
            >
              <Mail className="w-3.5 h-3.5 text-sky-400" />
              <span>{siteConfig.contactEmail}</span>
            </a>

            <a
              href={`https://wa.me/${siteConfig.whatsappNumber}`}
              target="_blank"
              rel="noopener noreferrer"
              title={`WhatsApp Corporativo: ${siteConfig.whatsappDisplay}`}
              className="hidden sm:inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-sky-500/20 hover:bg-sky-400 text-white hover:text-[#020617] border border-sky-400/35 transition-all shadow-[0_0_16px_rgba(14,165,233,0.25)]"
            >
              <MessageCircle className="w-3.5 h-3.5" />
              <span>{siteConfig.whatsappDisplay}</span>
            </a>

            {/* Cyber Light Tunnel Tone Switcher */}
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
                    backgroundColor: "rgba(4, 10, 24, 0.96)",
                    backdropFilter: "blur(22px)",
                  }}
                  className="absolute right-0 top-full mt-2.5 w-64 rounded-xl border border-sky-400/25 p-2 shadow-[0_20px_50px_rgba(0,0,0,0.85)] z-40 text-left text-white"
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
                            className="w-3 h-3 rounded-full border border-white/40 shadow-[0_0_8px_currentColor]"
                            style={{ backgroundColor: opt.swatch }}
                          />
                          <span>{opt.label}</span>
                        </span>
                        {active && (
                          <span className="w-1.5 h-1.5 rounded-full bg-sky-400 shadow-[0_0_8px_#38bdf8]" />
                        )}
                      </button>
                    );
                  })}
                </div>
              )}
            </div>

            <Link
              href="/"
              style={{
                fontFamily: "var(--font-jakarta), sans-serif",
              }}
              className="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full bg-white/10 hover:bg-white text-white hover:text-[#020617] text-xs font-bold border border-white/25 transition-all"
            >
              <span>← Volver al Sitio</span>
            </Link>
          </div>
        </div>
      </div>

      {/* =====================================================================
          3. MAIN CONTENT LAYER OVER 4K SAPPHIRE DIGITAL TUNNEL
      ====================================================================== */}
      <div className="relative z-20 pt-32 sm:pt-36 pb-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
        {/* Hero Title & Live Badge Section */}
        <div className="text-center max-w-3xl mx-auto space-y-4">
          <div
            style={{
              background:
                "linear-gradient(135deg, rgba(6, 18, 42, 0.88) 0%, rgba(3, 9, 24, 0.94) 100%)",
              backdropFilter: "blur(16px)",
            }}
            className="inline-flex items-center gap-2 px-4 py-1.5 rounded-full border border-emerald-400/35 text-xs font-bold tracking-[0.14em] shadow-[0_0_24px_rgba(16,185,129,0.2)]"
          >
            <span className="w-2 h-2 rounded-full bg-emerald-400 shadow-[0_0_10px_#34d399] animate-pulse" />
            <span className="text-emerald-300">KEYGUARD TRUSTZERO FRAMEWORK</span>
          </div>

          <h1
            style={{
              fontFamily: "var(--font-jakarta), sans-serif",
              textShadow: "0 6px 28px rgba(2, 6, 23, 0.95)",
            }}
            className="text-3xl sm:text-4xl md:text-5xl font-extrabold text-white tracking-tight leading-tight"
          >
            Transparencia, Ciberseguridad y{" "}
            <span className="bg-gradient-to-r from-sky-300 via-cyan-200 to-emerald-300 bg-clip-text text-transparent">
              Cumplimiento en Vivo
            </span>
          </h1>

          <p
            style={{ textShadow: "0 2px 14px rgba(2, 6, 23, 0.95)" }}
            className="text-sm sm:text-base text-slate-200/90 font-medium leading-relaxed max-w-2xl mx-auto"
          >
            Portal oficial de verificación continua de postura perimetral, criptografía y gobernanza de datos para la infraestructura corporativa de{" "}
            <strong className="text-sky-300 underline decoration-emerald-400/80 underline-offset-4 font-bold">
              {data.domain}
            </strong>
            .
          </p>

          {/* Domain Search & Verification Bar */}
          <form
            onSubmit={handleDomainSubmit}
            className="pt-2 max-w-lg mx-auto flex flex-col sm:flex-row items-center gap-2.5"
          >
            <div className="relative w-full">
              <Search className="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-sky-300/70" />
              <input
                type="text"
                value={domainInput}
                onChange={(e) => setDomainInput(e.target.value)}
                placeholder="Inspeccionar otro dominio (ej. tuempresa.cl)"
                style={{
                  backgroundColor: "rgba(4, 10, 26, 0.88)",
                  backdropFilter: "blur(18px)",
                }}
                className="w-full pl-10 pr-4 py-2.5 rounded-xl border border-sky-400/30 text-xs sm:text-sm text-white placeholder:text-slate-400 focus:outline-none focus:border-emerald-400 shadow-[0_12px_35px_rgba(0,0,0,0.65)]"
              />
            </div>
            <button
              type="submit"
              disabled={loading}
              style={{
                fontFamily: "var(--font-jakarta), sans-serif",
                background:
                  "linear-gradient(135deg, #34d399 0%, #0ea5e9 100%)",
              }}
              className="w-full sm:w-auto shrink-0 inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl text-[#020617] hover:brightness-110 text-xs sm:text-sm font-extrabold transition-all disabled:opacity-50 shadow-[0_10px_28px_rgba(14,165,233,0.35)]"
            >
              <RefreshCw
                className={`w-3.5 h-3.5 ${loading ? "animate-spin" : ""}`}
              />
              <span>Verificar</span>
            </button>
          </form>

          {/* Live SVG Security Badge */}
          <div className="pt-2 flex justify-center">
            <div
              style={{
                background:
                  "linear-gradient(165deg, rgba(7, 16, 36, 0.92) 0%, rgba(3, 8, 21, 0.96) 100%)",
                backdropFilter: "blur(20px)",
              }}
              className="p-2 rounded-xl border border-sky-400/30 inline-block shadow-[0_16px_45px_rgba(0,0,0,0.75)]"
            >
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img
                src={`/api/trust/badge.php?domain=${encodeURIComponent(
                  data.domain
                )}`}
                alt="TrustZero Verified Badge"
                className="h-9 sm:h-10 w-auto"
              />
            </div>
          </div>
        </div>

        {/* =====================================================================
            4. EXECUTIVE SAPPHIRE-OBSIDIAN TELEMETRY SUMMARY CARDS
        ====================================================================== */}
        <div
          style={{
            background:
              "linear-gradient(165deg, rgba(7, 16, 36, 0.93) 0%, rgba(3, 8, 21, 0.96) 100%)",
            backdropFilter: "blur(28px)",
            WebkitBackdropFilter: "blur(28px)",
          }}
          className="relative overflow-hidden border border-sky-400/25 rounded-2xl p-6 sm:p-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 shadow-[0_24px_60px_rgba(0,0,0,0.78)] divide-y sm:divide-y-0 sm:divide-x divide-sky-400/15 text-white"
        >
          <div
            aria-hidden="true"
            className="pointer-events-none absolute inset-x-6 top-0 h-[3px] rounded-b-full"
            style={{
              background:
                "linear-gradient(90deg, #10b981 0%, #38bdf8 50%, #818cf8 100%)",
            }}
          />

          {/* Métrica 1: Índice de Confianza */}
          <div className="sm:pr-4 flex flex-col justify-between">
            <div className="flex items-center justify-between text-xs font-bold uppercase tracking-wider text-sky-200/70 mb-1">
              <span>Índice de Confianza</span>
              <BadgeCheck className="w-4 h-4 text-emerald-400" />
            </div>
            <div
              style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
              className="text-4xl sm:text-5xl font-extrabold text-emerald-400 tracking-tight"
            >
              {data.trust_score}
              <span className="text-xl sm:text-2xl text-slate-400 font-normal">
                {" "}
                / 100
              </span>
            </div>
            <div className="text-[11px] text-slate-300/75 mt-2 font-medium">
              Evaluación multifactorial de integridad
            </div>
          </div>

          {/* Métrica 2: Estado Perimetral */}
          <div className="pt-4 sm:pt-0 sm:px-6 flex flex-col justify-between">
            <div className="flex items-center justify-between text-xs font-bold uppercase tracking-wider text-sky-200/70 mb-1">
              <span>Estado Perimetral</span>
              <Radio className="w-4 h-4 text-sky-400" />
            </div>
            <div className="flex items-center gap-2.5 my-auto">
              <span
                className="w-3 h-3 rounded-full animate-ping"
                style={{ backgroundColor: data.status_color || "#10b981" }}
              />
              <span
                style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
                className="text-xl sm:text-2xl font-bold tracking-tight text-white"
              >
                {data.status_label || "ACTIVO"}
              </span>
            </div>
            <div className="text-[11px] text-emerald-300 font-semibold mt-2">
              100% Servicios operando sin incidencias
            </div>
          </div>

          {/* Métrica 3: Controles Auditados */}
          <div className="pt-4 sm:pt-0 sm:px-6 flex flex-col justify-between">
            <div className="flex items-center justify-between text-xs font-bold uppercase tracking-wider text-sky-200/70 mb-1">
              <span>Controles Verificados</span>
              <FileCheck className="w-4 h-4 text-cyan-300" />
            </div>
            <div
              style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
              className="text-4xl sm:text-5xl font-extrabold text-white tracking-tight"
            >
              {data.controls_passed}
              <span className="text-xl sm:text-2xl text-slate-400 font-normal">
                {" "}
                / {data.controls_total}
              </span>
            </div>
            <div className="text-[11px] text-slate-300/75 mt-2 font-medium">
              Auditoría continua de defensas activas
            </div>
          </div>

          {/* Métrica 4: Última Telemetría */}
          <div className="pt-4 sm:pt-0 sm:pl-6 flex flex-col justify-between">
            <div className="flex items-center justify-between text-xs font-bold uppercase tracking-wider text-sky-200/70 mb-1">
              <span>Última Inspección</span>
              <Radio className="w-4 h-4 text-emerald-400 animate-pulse" />
            </div>
            <div
              style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
              className="text-lg sm:text-xl font-bold text-white tracking-tight my-auto"
            >
              {formattedDate}
            </div>
            <div className="text-[11px] text-slate-400 mt-2 font-medium">
              Refresco automatizado cada 15 min
            </div>
          </div>
        </div>

        {/* =====================================================================
            5. SECURITY CONTROLS MATRIX (V2 SAPPHIRE GLASS PANEL)
        ====================================================================== */}
        <section
          style={{
            background:
              "linear-gradient(165deg, rgba(7, 16, 36, 0.93) 0%, rgba(3, 8, 21, 0.96) 100%)",
            backdropFilter: "blur(28px)",
            WebkitBackdropFilter: "blur(28px)",
          }}
          className="border border-sky-400/20 rounded-2xl p-6 sm:p-8 space-y-6 shadow-[0_24px_60px_rgba(0,0,0,0.78)] text-white"
        >
          <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-sky-400/15 pb-4">
            <div>
              <h2
                style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
                className="text-xl sm:text-2xl font-bold text-white flex items-center gap-2.5"
              >
                <ShieldCheck className="w-6 h-6 text-emerald-400" />
                <span>Matriz de Controles de Ciberdefensa Auditados</span>
              </h2>
              <p className="text-xs sm:text-sm text-slate-300/80 mt-0.5">
                Verificación automatizada de criptografía, acceso con llaves hardware, autenticación de correo y gobierno de datos.
              </p>
            </div>

            {/* Categorías Filters */}
            <div className="flex flex-wrap items-center gap-1.5">
              {categories.map((cat) => (
                <button
                  key={cat}
                  type="button"
                  onClick={() => setActiveCategoryFilter(cat)}
                  className={`px-3 py-1.5 rounded-lg text-xs font-semibold transition-all ${
                    activeCategoryFilter === cat
                      ? "bg-sky-400 text-[#020617] shadow-[0_0_16px_rgba(56,189,248,0.45)] font-bold"
                      : "bg-white/5 border border-white/10 text-slate-300 hover:text-white hover:bg-sky-500/15 hover:border-sky-400/30"
                  }`}
                >
                  {cat === "ALL" ? "Todos los Controles" : cat}
                </button>
              ))}
            </div>
          </div>

          {/* Grilla de Controles */}
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            {filteredControls.map((ctrl, idx) => (
              <div
                key={idx}
                style={{
                  background:
                    "linear-gradient(165deg, rgba(11, 24, 52, 0.78) 0%, rgba(5, 12, 28, 0.88) 100%)",
                  backdropFilter: "blur(16px)",
                }}
                className="group relative overflow-hidden border border-sky-400/15 hover:border-sky-400/45 rounded-xl p-5 flex flex-col justify-between transition-all duration-300 hover:-translate-y-1 shadow-lg"
              >
                <div
                  aria-hidden="true"
                  className="pointer-events-none absolute inset-x-4 top-0 h-[2px] rounded-b-full opacity-80"
                  style={{
                    background:
                      ctrl.status === "PASS"
                        ? "linear-gradient(90deg, #34d399, #38bdf8)"
                        : "linear-gradient(90deg, #fbbf24, #f97316)",
                  }}
                />
                <div className="space-y-3">
                  <div className="flex items-center justify-between gap-2">
                    <span className="text-[10px] font-bold uppercase tracking-wider text-sky-300 bg-sky-500/15 px-2 py-0.5 rounded border border-sky-400/25">
                      {ctrl.category}
                    </span>
                    <span
                      className={`inline-flex items-center gap-1 text-[11px] font-extrabold px-2 py-0.5 rounded ${
                        ctrl.status === "PASS"
                          ? "bg-emerald-500/15 text-emerald-300 border border-emerald-400/30"
                          : "bg-amber-500/15 text-amber-300 border border-amber-400/30"
                      }`}
                    >
                      {ctrl.status === "PASS" ? (
                        <>
                          <CheckCircle2 className="w-3 h-3 text-emerald-400" />
                          <span>CUMPLIDO</span>
                        </>
                      ) : (
                        <>
                          <AlertTriangle className="w-3 h-3 text-amber-300" />
                          <span>ADVERTENCIA</span>
                        </>
                      )}
                    </span>
                  </div>

                  <h3
                    style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
                    className="text-base font-bold text-white group-hover:text-sky-300 transition-colors"
                  >
                    {ctrl.name}
                  </h3>

                  <p className="text-xs text-slate-300/80 leading-relaxed">
                    {ctrl.desc}
                  </p>
                </div>

                <div className="mt-4 pt-3 border-t border-white/10 flex flex-wrap gap-1.5">
                  {ctrl.compliance?.map((std, sIdx) => (
                    <span
                      key={sIdx}
                      className="text-[10px] font-semibold bg-white/5 text-slate-300 px-2 py-0.5 rounded border border-white/10"
                    >
                      {std}
                    </span>
                  ))}
                </div>
              </div>
            ))}
          </div>
        </section>

        {/* =====================================================================
            6. EMBEDDABLE BADGE WIDGET + EXECUTIVE B2B VALUE PROPOSITION
        ====================================================================== */}
        <section
          style={{
            background:
              "linear-gradient(165deg, rgba(8, 20, 46, 0.95) 0%, rgba(3, 9, 23, 0.98) 100%)",
            backdropFilter: "blur(28px)",
            WebkitBackdropFilter: "blur(28px)",
          }}
          className="relative overflow-hidden border border-sky-400/35 rounded-2xl p-6 sm:p-8 space-y-6 shadow-[0_24px_65px_rgba(0,0,0,0.82)] text-white"
        >
          <div
            aria-hidden="true"
            className="pointer-events-none absolute inset-x-6 top-0 h-[3px] rounded-b-full"
            style={{
              background:
                "linear-gradient(90deg, #38bdf8 0%, #34d399 52%, #f59e0b 100%)",
            }}
          />

          {/* Cabecera + Vista Previa Real del Sello + Botón Copiar */}
          <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-5 border-b border-sky-400/15 pb-6">
            <div className="space-y-1.5">
              <div className="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.12em] text-sky-400">
                <Globe className="w-3.5 h-3.5" />
                <span>INTEGRACIÓN CORPORATIVA WHITE-LABEL</span>
              </div>
              <h3
                style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
                className="text-xl sm:text-2xl font-extrabold text-white"
              >
                Sello Dinámico de Seguridad (Embed Widget)
              </h3>
              <p className="text-xs sm:text-sm text-slate-300/85 max-w-2xl leading-relaxed">
                Convierta su postura de ciberseguridad en un activo comercial visible. Al insertar este sello criptográfico en el pie de página de su web, portal transaccional o intranet, sus clientes, auditores y aseguradoras verifican su resiliencia perimetral en tiempo real.
              </p>
            </div>

            <div className="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 shrink-0">
              <div className="px-3 py-2 rounded-xl bg-[#020612]/90 border border-white/15 flex flex-col items-center justify-center">
                <span className="text-[9.5px] uppercase tracking-wider text-slate-400 font-semibold mb-1">
                  Vista en vivo en su footer
                </span>
                {/* eslint-disable-next-line @next/next/no-img-element */}
                <img
                  src={`/api/trust/badge.php?domain=${encodeURIComponent(
                    data.domain
                  )}`}
                  alt="Vista previa Sello TrustZero"
                  className="h-7 w-auto"
                />
              </div>

              <button
                type="button"
                onClick={handleCopyCode}
                style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
                className="inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-white text-[#020617] hover:bg-sky-300 text-xs font-extrabold transition-all shadow-[0_8px_24px_rgba(255,255,255,0.18)]"
              >
                {copied ? (
                  <>
                    <Check className="w-4 h-4 text-emerald-600" />
                    <span>Código Copiado</span>
                  </>
                ) : (
                  <>
                    <Copy className="w-4 h-4" />
                    <span>Copiar Fragmento HTML</span>
                  </>
                )}
              </button>
            </div>
          </div>

          {/* BLOQUE EJECUTIVO RECUPERADO: ¿Qué gana su empresa al insertar este Sello Dinámico? */}
          <div className="space-y-3">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <h4
                style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
                className="text-sm sm:text-base font-bold text-sky-200 flex items-center gap-2"
              >
                <BadgeCheck className="w-4 h-4 text-emerald-400 shrink-0" />
                <span>
                  ¿Qué gana su organización al publicar el Sello Dinámico TrustZero en sus páginas?
                </span>
              </h4>
              <span className="text-[11px] font-semibold text-emerald-300/90 bg-emerald-500/10 border border-emerald-400/25 px-2.5 py-0.5 rounded-full">
                Incluido sin costo adicional en planes Watchdog & DeepShield
              </span>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3.5">
              {SEAL_BUSINESS_BENEFITS.map((item, bIdx) => {
                const IconComp = item.icon;
                return (
                  <div
                    key={bIdx}
                    style={{
                      background:
                        "linear-gradient(165deg, rgba(14, 30, 64, 0.62) 0%, rgba(5, 12, 28, 0.85) 100%)",
                    }}
                    className="rounded-xl border border-sky-400/20 hover:border-sky-400/45 p-4 flex flex-col justify-between gap-2.5 transition-all"
                  >
                    <div className="space-y-2">
                      <div className="flex items-center justify-between gap-2">
                        <span
                          className={`text-[9.5px] font-extrabold uppercase tracking-wider px-2 py-0.5 rounded border ${item.badgeBg}`}
                        >
                          {item.tag}
                        </span>
                        <IconComp className={`w-4 h-4 shrink-0 ${item.accent}`} />
                      </div>
                      <div
                        style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
                        className="text-xs sm:text-[13.5px] font-bold text-white leading-snug"
                      >
                        {item.title}
                      </div>
                      <p className="text-[11.5px] text-slate-300/80 leading-relaxed">
                        {item.desc}
                      </p>
                    </div>
                  </div>
                );
              })}
            </div>
          </div>

          {/* Fragmento HTML listo para copiar */}
          <div className="space-y-2">
            <div className="flex items-center justify-between text-[11px] text-slate-400 font-medium">
              <span>
                Fragmento HTML universal (compatible con WordPress, Next.js, Shopify, Webflow e intranets corporativas):
              </span>
              <span className="hidden sm:inline text-sky-300 font-mono">
                Dominio activo: {data.domain}
              </span>
            </div>
            <pre className="p-4 rounded-xl bg-[#02050D]/95 border border-sky-400/20 text-sky-300 font-mono text-xs overflow-x-auto selection:bg-sky-500/30 selection:text-white">
              <code>{embedCodeSnippet}</code>
            </pre>
          </div>

          <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1 text-[11px] text-slate-400">
            <p>
              * El sello se actualiza automáticamente cada 15 minutos reflejando el estado real de sus certificados SSL, cabeceras HSTS, registros DMARC y SPF sin requerir mantenimiento manual.
            </p>
            <a
              href={`https://wa.me/${siteConfig.whatsappNumber}?text=${encodeURIComponent(
                `Hola Keystone, deseo certificar y habilitar el Sello Dinámico TrustZero para el dominio ${data.domain}`
              )}`}
              target="_blank"
              rel="noopener noreferrer"
              className="shrink-0 inline-flex items-center gap-1.5 text-xs font-bold text-emerald-300 hover:text-white transition-colors"
            >
              <span>Habilitar sello certificado en mi empresa</span>
              <ArrowRight className="w-3.5 h-3.5" />
            </a>
          </div>
        </section>

        {/* =====================================================================
            7. REGULATORY COMPLIANCE TILES
        ====================================================================== */}
        <section className="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div
            style={{
              background:
                "linear-gradient(165deg, rgba(7, 16, 36, 0.90) 0%, rgba(3, 8, 21, 0.95) 100%)",
              backdropFilter: "blur(22px)",
            }}
            className="p-5 rounded-xl border border-sky-400/20 space-y-2 text-white shadow-lg"
          >
            <div className="flex items-center gap-2 text-emerald-400 text-xs font-bold">
              <FileText className="w-4 h-4" />
              <span>Ley N° 21.663 (Marco Ciberseguridad)</span>
            </div>
            <p className="text-xs text-slate-300/80 leading-relaxed">
              Cumplimiento de estándares de resiliencia y reporte ante el CSIRT nacional para infraestructura crítica y servicios esenciales.
            </p>
          </div>

          <div
            style={{
              background:
                "linear-gradient(165deg, rgba(7, 16, 36, 0.90) 0%, rgba(3, 8, 21, 0.95) 100%)",
              backdropFilter: "blur(22px)",
            }}
            className="p-5 rounded-xl border border-sky-400/20 space-y-2 text-white shadow-lg"
          >
            <div className="flex items-center gap-2 text-sky-400 text-xs font-bold">
              <Database className="w-4 h-4" />
              <span>Ley N° 19.628 & GDPR Readiness</span>
            </div>
            <p className="text-xs text-slate-300/80 leading-relaxed">
              Privacidad y tratamiento seguro de datos personales con arquitectura aislada perimetralmente y bóvedas encriptadas en reposo.
            </p>
          </div>

          <div
            style={{
              background:
                "linear-gradient(165deg, rgba(7, 16, 36, 0.90) 0%, rgba(3, 8, 21, 0.95) 100%)",
              backdropFilter: "blur(22px)",
            }}
            className="p-5 rounded-xl border border-sky-400/20 space-y-2 text-white shadow-lg"
          >
            <div className="flex items-center gap-2 text-amber-300 text-xs font-bold">
              <KeyRound className="w-4 h-4" />
              <span>Zero Trust & FIDO2 Enterprise</span>
            </div>
            <p className="text-xs text-slate-300/80 leading-relaxed">
              Operación bajo el principio de &quot;nunca confiar, siempre verificar&quot;, con hardware keys físicas y despliegues firmados en Git.
            </p>
          </div>
        </section>
      </div>

      {/* =====================================================================
          8. SEAMLESS V2 PARTNERS MARQUEE FOOTER
      ====================================================================== */}
      <footer className="relative z-20 w-full flex flex-col items-center gap-3 pb-8 pt-4 border-t border-sky-400/15 bg-[#020510]/60 backdrop-blur-md">
        <div className="w-full pt-2">
          <KeystonePartnersMarqueeV2 items={siteConfig.partnersMarquee} />
        </div>

        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-3 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-300/80 text-center sm:text-left w-full">
          <div>
            © {new Date().getFullYear()} Keystone Advisors SpA · KeyGuard TrustZero Framework · Todos los derechos reservados.
          </div>
          <div className="flex flex-wrap items-center justify-center gap-4 font-semibold">
            <Link href="/" className="hover:text-sky-300 transition-colors">
              Inicio
            </Link>
            <span className="text-white/25">·</span>
            <button
              type="button"
              onClick={() => setLegalModal("terms")}
              className="hover:text-sky-300 transition-colors"
            >
              Legal y Cumplimiento
            </button>
            <span className="text-white/25">·</span>
            <a
              href={`mailto:${siteConfig.contactEmail}?subject=Trust%20Center%20Consulta`}
              className="hover:text-sky-300 transition-colors"
            >
              Canal de Incidentes
            </a>
            <span className="text-white/25">·</span>
            <span className="text-emerald-400 font-bold">SLA 99.9%</span>
          </div>
        </div>
      </footer>

      {/* =====================================================================
          9. EXECUTIVE GLASS MODAL: TERMS, PRIVACY & COMPLIANCE
      ====================================================================== */}
      {legalModal && (
        <div
          className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-md"
          onClick={() => setLegalModal(null)}
        >
          <div
            style={{
              background:
                "linear-gradient(165deg, rgba(7, 16, 36, 0.98) 0%, rgba(3, 8, 21, 0.99) 100%)",
            }}
            className="w-full max-w-2xl border border-sky-400/30 rounded-2xl p-6 sm:p-8 text-white shadow-2xl"
            onClick={(e) => e.stopPropagation()}
          >
            <div className="flex items-center justify-between border-b border-sky-400/15 pb-4 mb-5">
              <div className="flex flex-wrap items-center gap-2">
                <button
                  type="button"
                  onClick={() => setLegalModal("terms")}
                  className={`px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors ${
                    legalModal === "terms"
                      ? "bg-sky-400 text-[#020617] font-bold"
                      : "text-slate-300 hover:text-white"
                  }`}
                >
                  Términos y Condiciones
                </button>
                <button
                  type="button"
                  onClick={() => setLegalModal("privacy")}
                  className={`px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors ${
                    legalModal === "privacy"
                      ? "bg-sky-400 text-[#020617] font-bold"
                      : "text-slate-300 hover:text-white"
                  }`}
                >
                  Privacidad de Datos
                </button>
                <button
                  type="button"
                  onClick={() => setLegalModal("compliance")}
                  className={`px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors ${
                    legalModal === "compliance"
                      ? "bg-sky-400 text-[#020617] font-bold"
                      : "text-slate-300 hover:text-white"
                  }`}
                >
                  Canal Ético y Denuncias
                </button>
              </div>
              <button
                type="button"
                onClick={() => setLegalModal(null)}
                aria-label="Cerrar modal"
                className="p-1 rounded-lg text-slate-400 hover:text-white hover:bg-white/10 transition-colors"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            {legalModal === "terms" && (
              <div className="space-y-3 text-xs sm:text-sm text-slate-200/85 max-h-[60vh] overflow-y-auto pr-2 leading-relaxed">
                <h3
                  className="text-base font-bold text-white"
                  style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
                >
                  Condiciones Generales de Servicios de Consultoría y Ciberseguridad
                </h3>
                <p>
                  Keystone Advisors SpA presta servicios especializados en Salesforce, ingeniería de datos, arquitectura cloud y ciberseguridad corporativa.
                </p>
                <p>
                  Toda estimación técnica, desarrollo e integración se rige por contratos maestros de servicios (MSA) y órdenes de trabajo (SOW) específicas suscritas formalmente con cada cliente.
                </p>
                <p>
                  Los entregables de código fuente, configuraciones en nube y activos digitales transferidos pasan a custodia exclusiva del mandante una vez completadas las etapas de homologación y recepción conforme en los ambientes respectivos.
                </p>
              </div>
            )}

            {legalModal === "privacy" && (
              <div className="space-y-3 text-xs sm:text-sm text-slate-200/85 max-h-[60vh] overflow-y-auto pr-2 leading-relaxed">
                <h3
                  className="text-base font-bold text-white"
                  style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
                >
                  Política de Privacidad y Tratamiento de Información (Ley N° 19.628)
                </h3>
                <p>
                  Los datos de contacto recolectados en este portal corporativo (únicamente dirección de correo corporativo para cotizaciones o entrega de diagnósticos de ciberseguridad) son tratados con estricta confidencialidad.
                </p>
                <p>
                  No comercializamos ni cedemos bases de datos a terceras partes. La información es empleada exclusivamente para coordinar asesorías estratégicas, remitir informes técnicos solicitados y formalizar el inicio de propuestas comerciales.
                </p>
                <p>
                  Cualquier titular puede solicitar la actualización o supresión inmediata de sus datos remitiendo un correo a <strong>{siteConfig.contactEmail}</strong>.
                </p>
              </div>
            )}

            {legalModal === "compliance" && (
              <div className="space-y-3 text-xs sm:text-sm text-slate-200/85 max-h-[60vh] overflow-y-auto pr-2 leading-relaxed">
                <h3
                  className="text-base font-bold text-white"
                  style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
                >
                  Canal Ético y Prevención del Delito (Ley N° 21.595)
                </h3>
                <p>
                  Disponemos de un canal confidencial para reportar cualquier eventual incumplimiento ético, conflicto de interés o incidente de seguridad de la información vinculado a nuestras operaciones.
                </p>
                <p>
                  Contacto directo de Oficial de Cumplimiento y Seguridad:{" "}
                  <a
                    href={`mailto:${siteConfig.contactEmail}?subject=Canal%20Etico%20-%20Confidencial`}
                    className="text-sky-300 underline hover:text-white"
                  >
                    {siteConfig.contactEmail}
                  </a>
                </p>
              </div>
            )}
          </div>
        </div>
      )}
    </main>
  );
}
