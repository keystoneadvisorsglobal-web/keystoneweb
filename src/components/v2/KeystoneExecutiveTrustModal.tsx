"use client";

import React from "react";
import Link from "next/link";
import {
  ShieldCheck,
  Building2,
  Lock,
  CheckCircle2,
  MessageCircle,
  ExternalLink,
  X,
  Award,
  Landmark,
  HeartPulse,
  Car,
  Cloud,
} from "lucide-react";

export const OFFICIAL_SALESFORCE_APPEXCHANGE_URL =
  "https://appexchange.salesforce.com/appxListingDetail?listingId=1b561817-ca52-47f5-8a5f-777b8464038b&tab=e";

export const FOUNDER_LINKEDIN_URL =
  "https://www.linkedin.com/in/rodrigoandresdiazguzman/";

export const COMPANY_LINKEDIN_URL =
  "https://www.linkedin.com/company/keystone-advisors-global/";

export interface VerifiedCaseStudy {
  id: string;
  sector: string;
  country: string;
  clientLabel: string;
  practice: string;
  challenge: string;
  outcome: string;
  metricBadge: string;
  liveUrl?: string;
  liveUrlLabel?: string;
}

export const VERIFIED_KEYSTONE_CASES: VerifiedCaseStudy[] = [
  {
    id: "case-vimenca-fsc",
    sector: "Banca Múltiple Regulada",
    country: "República Dominicana",
    clientLabel: "Banco Vimenca",
    practice: "Salesforce Financial Services Cloud (FSC) & Gobierno GitFlow",
    challenge:
      "Transformación integral del flujo de originación crediticia (Hipotecario, PYME, Consumo y Vehículos), validaciones automáticas en listas restrictivas PLA y comités ejecutivos de excepciones.",
    outcome:
      "Operación en producción bajo cadena de custodia estricta DEV ➔ QA ➔ PROD, acelerando aprobaciones y asegurando trazabilidad regulatoria bancaria de extremo a extremo.",
    metricBadge: "+160 pruebas unitarias 100% aprobadas · >88% cobertura Apex",
    liveUrl: OFFICIAL_SALESFORCE_APPEXCHANGE_URL,
    liveUrlLabel: "Verificar credencial Salesforce Partner en AppExchange",
  },
  {
    id: "case-salud-convenios-chile",
    sector: "Salud & Convenios Corporativos",
    country: "Chile",
    clientLabel: "Institución Líder de Salud & Convenios",
    practice: "Salesforce Cloud · Nube de Convenios & Portales de Autoatención",
    challenge:
      "Modernización integral en Salesforce de su ecosistema de convenios empresariales y atención a afiliados bajo estrictas exigencias de continuidad operativa y confidencialidad de datos sensibles.",
    outcome:
      "Actualización evolutiva de la nube de convenios y despliegue de portales digitales de autoatención en producción, agilizando la gestión autónoma de empresas y beneficiarios.",
    metricBadge: "Nube de Convenios & Portales Autoatención en Producción",
  },
  {
    id: "case-autoplanet-chile",
    sector: "Retail Automotriz Regional",
    country: "Chile",
    clientLabel: "AutoPlanet",
    practice: "Microservicios, Integraciones SAP & FinOps Multi-Cloud (GCP / Azure)",
    challenge:
      "Orquestación de servicios de alto volumen transaccional conectados al ERP corporativo SAP y control eficiente del gasto de infraestructura en nubes públicas.",
    outcome:
      "Desarrollo de arquitectura de microservicios, integraciones críticas con SAP y configuración junto a optimización de costos de facturación cloud (FinOps) sobre Google Cloud (GCP) y Microsoft Azure.",
    metricBadge: "Microservicios + SAP · Optimización FinOps en GCP & Azure",
  },
];

export const ADDITIONAL_VERIFIED_ECOSYSTEM = [
  { name: "Banco Vimenca", detail: "Banca FSC · Rep. Dominicana" },
  { name: "AutoPlanet", detail: "Microservicios, SAP & FinOps GCP/Azure · Chile" },
  { name: "Sector Salud Chile", detail: "Nube de Convenios & Portales Salesforce" },
  { name: "SinNotario.cl", detail: "LegalTech & FEA · Chile" },
  { name: "Surges Capacitaciones", detail: "Integración SENCE · Chile" },
];

interface TrustContentProps {
  whatsappHref: string;
  compact?: boolean;
}

export function KeystoneExecutiveTrustContent({
  whatsappHref,
  compact = false,
}: TrustContentProps) {
  return (
    <div className={compact ? "space-y-5" : "space-y-6"}>
      {/* 1. SELLO DE LIDERAZGO HUMANO + PARTNER OFICIAL SALESFORCE APPEXCHANGE */}
      <div
        style={{
          background:
            "linear-gradient(145deg, rgba(12, 26, 54, 0.94) 0%, rgba(5, 12, 28, 0.98) 100%)",
        }}
        className="rounded-2xl border border-emerald-400/35 p-4 sm:p-6 shadow-xl space-y-4"
      >
        {/* Cinta Superior Verificable: Salesforce Official Partner en AppExchange */}
        <div className="flex flex-wrap items-center justify-between gap-2.5 pb-3.5 border-b border-white/10">
          <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-sky-500/15 border border-sky-400/40 text-[11px] font-extrabold text-sky-200">
            <Cloud className="w-3.5 h-3.5 text-sky-300 shrink-0" />
            <span>SOCIO CONSULTOR OFICIAL CERTIFICADO POR SALESFORCE</span>
          </div>

          <div className="flex flex-wrap items-center gap-2">
            <a
              href={OFFICIAL_SALESFORCE_APPEXCHANGE_URL}
              target="_blank"
              rel="noopener noreferrer"
              className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-400/15 hover:bg-amber-300 text-amber-200 hover:text-[#020617] border border-amber-300/40 text-[11px] font-bold transition-colors"
            >
              <Award className="w-3.5 h-3.5 shrink-0" />
              <span>Ficha en Salesforce AppExchange</span>
              <ExternalLink className="w-3 h-3 shrink-0" />
            </a>

            <a
              href={COMPANY_LINKEDIN_URL}
              target="_blank"
              rel="noopener noreferrer"
              className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/[0.07] hover:bg-white text-slate-200 hover:text-[#020617] border border-white/15 text-[11px] font-bold transition-colors"
            >
              <span>LinkedIn Keystone Global</span>
              <ExternalLink className="w-3 h-3 shrink-0" />
            </a>
          </div>
        </div>

        <div className="flex flex-col md:flex-row md:items-center justify-between gap-4">
          <div className="flex items-start gap-3.5 sm:gap-4">
            <div
              style={{
                background:
                  "linear-gradient(135deg, #064e3b 0%, #0f172a 60%, #1e3a8a 100%)",
              }}
              className="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl border border-emerald-300/45 flex flex-col items-center justify-center shrink-0 shadow-[0_0_24px_rgba(16,185,129,0.25)]"
            >
              <span
                style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
                className="text-sm sm:text-base font-extrabold tracking-tight text-white leading-none"
              >
                RD
              </span>
              <span className="text-[8px] font-bold uppercase tracking-widest text-emerald-300 mt-0.5">
                SOCIO
              </span>
            </div>

            <div className="space-y-1">
              <div className="flex flex-wrap items-center gap-2">
                <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-500/15 border border-emerald-400/35 text-[10px] font-bold uppercase tracking-wider text-emerald-300">
                  <ShieldCheck className="w-3 h-3" />
                  Dirección Humana Verificable
                </span>
                <span className="text-[11px] text-slate-400 font-medium">
                  Keystone Advisors SpA · Santiago de Chile
                </span>
              </div>

              <h3
                style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
                className="text-base sm:text-lg font-extrabold text-white"
              >
                Rodrigo Andrés Díaz Guzmán · Socio Director
              </h3>

              <p className="text-xs sm:text-[13px] text-slate-200/90 leading-relaxed max-w-2xl">
                Detrás de nuestra ingeniería acelerada con IA hay{" "}
                <strong className="text-white">
                  consultores senior certificados con trayectoria real en banca,
                  salud y retail corporativo
                </strong>
                . Cada evaluación se atiende personalmente bajo{" "}
                <strong className="text-emerald-300">
                  acuerdo de confidencialidad (NDA)
                </strong>
                , sin bots comerciales ni listas de spam.
              </p>
            </div>
          </div>

          <div className="flex flex-wrap sm:flex-nowrap md:flex-col gap-2 shrink-0">
            <a
              href={FOUNDER_LINKEDIN_URL}
              target="_blank"
              rel="noopener noreferrer"
              className="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-sky-400 hover:bg-white text-[#020617] text-xs font-extrabold transition-colors whitespace-nowrap"
            >
              <span>LinkedIn · Rodrigo Andrés Díaz</span>
              <ExternalLink className="w-3.5 h-3.5" />
            </a>

            <a
              href={whatsappHref}
              target="_blank"
              rel="noopener noreferrer"
              className="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-500/20 hover:bg-emerald-400 text-emerald-200 hover:text-[#020617] border border-emerald-400/40 text-xs font-bold transition-colors whitespace-nowrap"
            >
              <MessageCircle className="w-3.5 h-3.5" />
              <span>WhatsApp Directo Socio</span>
            </a>
          </div>
        </div>

        {/* Cinta de Garantías Institucionales */}
        <div className="pt-3 border-t border-white/10 grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-[11px] text-slate-300">
          <div className="flex items-center gap-2">
            <Lock className="w-3.5 h-3.5 text-emerald-400 shrink-0" />
            <span>
              <strong className="text-white">Confidencialidad NDA</strong> y Ley
              Protección de Datos N° 21.719
            </span>
          </div>
          <div className="flex items-center gap-2">
            <Award className="w-3.5 h-3.5 text-sky-400 shrink-0" />
            <span>
              <strong className="text-white">Presencia Activa:</strong> Chile ·
              Rep. Dominicana · Perú · Panamá · Canadá
            </span>
          </div>
          <div className="flex items-center gap-2">
            <CheckCircle2 className="w-3.5 h-3.5 text-amber-300 shrink-0" />
            <span>
              <strong className="text-white">Escáner 100% Pasivo:</strong> Solo
              consulta registros DNS públicos
            </span>
          </div>
        </div>
      </div>

      {/* 2. CLIENTES REFERENTES & CASOS REALES EN PRODUCCIÓN */}
      <div className="space-y-3.5">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <div>
            <div className="text-[10.5px] font-extrabold uppercase tracking-[0.14em] text-sky-300">
              Respaldo & Trayectoria Comprobada
            </div>
            <h4
              style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
              className="text-base sm:text-lg font-extrabold text-white"
            >
              Instituciones Líderes donde Operan Nuestros Equipos
            </h4>
          </div>
          <Link
            href="/trust/"
            className="inline-flex items-center gap-1 text-xs font-bold text-emerald-300 hover:text-emerald-200 underline underline-offset-4"
          >
            <span>Auditar nuestra postura en Trust Center</span>
            <ExternalLink className="w-3 h-3" />
          </Link>
        </div>

        {/* Cinta rápida de marcas clientes autorizadas */}
        <div className="flex flex-wrap items-center gap-2">
          {ADDITIONAL_VERIFIED_ECOSYSTEM.map((cl) => (
            <div
              key={cl.name}
              className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/[0.05] border border-white/15 text-xs"
            >
              <span className="font-extrabold text-white">{cl.name}</span>
              <span className="text-white/30">·</span>
              <span className="text-[11px] text-slate-300">{cl.detail}</span>
            </div>
          ))}
        </div>

        <div className="grid grid-cols-1 md:grid-cols-3 gap-3.5">
          {VERIFIED_KEYSTONE_CASES.map((cs, idx) => {
            const CaseIcon =
              idx === 0 ? Landmark : idx === 1 ? HeartPulse : Car;
            return (
              <article
                key={cs.id}
                style={{
                  background:
                    "linear-gradient(165deg, rgba(9, 20, 44, 0.90) 0%, rgba(4, 10, 24, 0.96) 100%)",
                }}
                className="rounded-xl border border-sky-400/20 p-4 flex flex-col justify-between gap-3 shadow-lg"
              >
                <div className="space-y-2">
                  <div className="flex items-center justify-between gap-2">
                    <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-sky-500/15 border border-sky-400/25 text-[10px] font-bold text-sky-200">
                      <CaseIcon className="w-3 h-3 text-sky-300" />
                      {cs.sector}
                    </span>
                    <span className="text-[10px] font-semibold text-slate-400">
                      {cs.country}
                    </span>
                  </div>

                  <div
                    style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
                    className="text-base font-extrabold text-white leading-snug"
                  >
                    {cs.clientLabel}
                  </div>

                  <div className="text-[11px] font-semibold text-emerald-300">
                    {cs.practice}
                  </div>

                  <p className="text-[11.5px] text-slate-300/90 leading-relaxed">
                    {cs.challenge}
                  </p>

                  <p className="text-[11.5px] text-slate-200 leading-relaxed">
                    <strong className="text-white">Impacto:</strong>{" "}
                    {cs.outcome}
                  </p>
                </div>

                <div className="pt-2.5 border-t border-white/10 space-y-2">
                  <div className="inline-flex items-center gap-1.5 text-[10.5px] font-bold text-amber-200 bg-amber-400/10 border border-amber-300/25 px-2.5 py-1 rounded-lg w-full">
                    <Building2 className="w-3 h-3 text-amber-300 shrink-0" />
                    <span className="truncate">{cs.metricBadge}</span>
                  </div>

                  {cs.liveUrl && (
                    <a
                      href={cs.liveUrl}
                      target="_blank"
                      rel="noopener noreferrer"
                      className="inline-flex items-center gap-1 text-[11px] font-semibold text-sky-300 hover:text-white"
                    >
                      <span>
                        {cs.liveUrlLabel || "Ver referencia verificable"}
                      </span>
                      <ExternalLink className="w-3 h-3" />
                    </a>
                  )}
                </div>
              </article>
            );
          })}
        </div>
      </div>
    </div>
  );
}

interface ModalProps {
  open: boolean;
  onClose: () => void;
  whatsappHref: string;
}

export default function KeystoneExecutiveTrustModal({
  open,
  onClose,
  whatsappHref,
}: ModalProps) {
  if (!open) return null;

  return (
    <div
      className="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-5 bg-black/80 backdrop-blur-md"
      onClick={onClose}
    >
      <div
        style={{
          backgroundColor: "rgba(3, 9, 22, 0.98)",
          backdropFilter: "blur(28px)",
        }}
        className="w-full max-w-4xl border border-emerald-400/35 rounded-2xl p-4 sm:p-7 text-white shadow-[0_24px_70px_rgba(0,0,0,0.88)] max-h-[90vh] overflow-y-auto"
        onClick={(e) => e.stopPropagation()}
      >
        <div className="flex items-start justify-between gap-3 border-b border-white/15 pb-4 mb-5">
          <div>
            <div
              style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
              className="inline-flex items-center gap-1.5 text-[10.5px] font-extrabold uppercase tracking-[0.15em] text-emerald-300"
            >
              <ShieldCheck className="w-3.5 h-3.5" />
              <span>
                Partner Oficial Salesforce · Clientes en Banca, Salud & Retail
              </span>
            </div>
            <h2
              style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
              className="text-lg sm:text-2xl font-extrabold text-white mt-0.5"
            >
              Respaldo Directivo y Clientes Reales Verificables
            </h2>
          </div>

          <button
            type="button"
            onClick={onClose}
            aria-label="Cerrar ventana de respaldo"
            className="p-1.5 rounded-xl bg-white/[0.06] text-white/70 hover:text-white hover:bg-white/15 transition-colors shrink-0"
          >
            <X className="w-4 h-4" />
          </button>
        </div>

        <KeystoneExecutiveTrustContent whatsappHref={whatsappHref} compact />
      </div>
    </div>
  );
}
