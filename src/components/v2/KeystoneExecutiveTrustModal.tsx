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
  FileCheck2,
  GraduationCap,
} from "lucide-react";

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
}

export const VERIFIED_KEYSTONE_CASES: VerifiedCaseStudy[] = [
  {
    id: "case-fsc-banking",
    sector: "Banca Múltiple Regulada",
    country: "República Dominicana",
    clientLabel: "Institución Bancaria Comercial & Hipotecaria",
    practice: "Salesforce Financial Services Cloud (FSC) & Gobierno GitFlow",
    challenge:
      "Transformación integral del flujo de originación crediticia (Hipotecario, PYME, Consumo y Vehículos), validaciones automáticas en listas restrictivas PLA y comités ejecutivos de excepciones.",
    outcome:
      "Despliegue en producción bajo cadena de custodia estricta DEV ➔ QA ➔ PROD, eliminando reprocesos manuales y asegurando trazabilidad regulatoria por etapa.",
    metricBadge: "+160 pruebas unitarias 100% aprobadas · >88% cobertura Apex",
  },
  {
    id: "case-legaltech-sinnotario",
    sector: "LegalTech & Firma Electrónica",
    country: "Chile",
    clientLabel: "SinNotario.cl · Trámites Legales & FEA",
    practice: "Arquitectura Cloud Segura & Blindaje Anti-BEC (DMARC p=reject)",
    challenge:
      "Operación digital de contratos, mandatos y escrituras de alta sensibilidad jurídica con exigencia de cero suplantación de correo y resguardo de identidad.",
    outcome:
      "Plataforma transaccional 24/7 con cierre criptográfico de correo (SPF -all y DMARC p=reject activo), cabeceras Zero-Trust y automatización documental.",
    metricBadge: "Postura 100% blindada verificable en vivo · Operación 24/7",
    liveUrl: "https://sinnotario.cl/",
  },
  {
    id: "case-edtech-surges",
    sector: "Capacitación Corporativa & SENCE",
    country: "Chile",
    clientLabel: "Surges Capacitaciones",
    practice: "Integración Gubernamental Crítica & Hardening OWASP",
    challenge:
      "Sincronización continua de asistencia, tokens y reportería oficial con servicios estatales SENCE sobre entorno productivo sin ventanas de caída.",
    outcome:
      "Conector propietario tolerante a fallos con respaldos atómicos, sanitización estricta y continuidad operativa ininterrumpida para empresas clientes.",
    metricBadge: "Cero interrupciones productivas · Integración SENCE activa",
    liveUrl: "https://cursos.surgescapacitaciones.cl/",
  },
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
      {/* 1. SELLO DE LIDERAZGO HUMANO & ENTIDAD LEGAL */}
      <div
        style={{
          background:
            "linear-gradient(145deg, rgba(12, 26, 54, 0.92) 0%, rgba(5, 12, 28, 0.96) 100%)",
        }}
        className="rounded-2xl border border-emerald-400/30 p-4 sm:p-6 shadow-xl"
      >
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
                Rodrigo Díaz · Socio Director & Principal Architect
              </h3>

              <p className="text-xs sm:text-[13px] text-slate-200/90 leading-relaxed max-w-2xl">
                Detrás de nuestra ingeniería acelerada con IA hay{" "}
                <strong className="text-white">
                  arquitectos senior reales en banca, ciberseguridad y sistemas
                  críticos
                </strong>
                . Toda consulta o diagnóstico se atiende personalmente bajo{" "}
                <strong className="text-emerald-300">
                  confidencialidad estricta (NDA)
                </strong>
                , sin bots comerciales intrusivos ni listas de correo masivo.
              </p>
            </div>
          </div>

          <div className="flex flex-wrap sm:flex-nowrap md:flex-col gap-2 shrink-0">
            <a
              href={whatsappHref}
              target="_blank"
              rel="noopener noreferrer"
              className="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-emerald-400 hover:bg-emerald-300 text-[#020617] text-xs font-extrabold transition-colors whitespace-nowrap"
            >
              <MessageCircle className="w-3.5 h-3.5" />
              <span>Hablar directo con Rodrigo</span>
            </a>

            <a
              href="https://www.linkedin.com/company/keystone-advisors/"
              target="_blank"
              rel="noopener noreferrer"
              className="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-white/[0.07] hover:bg-white/15 border border-white/15 text-xs font-semibold text-sky-200 hover:text-white transition-colors whitespace-nowrap"
            >
              <span>LinkedIn Oficial Keystone</span>
              <ExternalLink className="w-3 h-3" />
            </a>
          </div>
        </div>

        {/* Cinta de Garantías Institucionales */}
        <div className="mt-4 pt-3.5 border-t border-white/10 grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-[11px] text-slate-300">
          <div className="flex items-center gap-2">
            <Lock className="w-3.5 h-3.5 text-emerald-400 shrink-0" />
            <span>
              <strong className="text-white">Acuerdo NDA previo</strong> y Ley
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

      {/* 2. CASOS DE EXPERIENCIA REAL EN PRODUCCIÓN */}
      <div className="space-y-3">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <div>
            <div className="text-[10.5px] font-extrabold uppercase tracking-[0.14em] text-sky-300">
              Experiencia Comprobada en Terreno
            </div>
            <h4
              style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
              className="text-base sm:text-lg font-extrabold text-white"
            >
              Operaciones Críticas que Ya Confían en Nuestra Ingeniería
            </h4>
          </div>
          <Link
            href="/trust/"
            className="inline-flex items-center gap-1 text-xs font-bold text-emerald-300 hover:text-emerald-200 underline underline-offset-4"
          >
            <span>Auditar nuestra propia postura en Trust Center</span>
            <ExternalLink className="w-3 h-3" />
          </Link>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-3 gap-3.5">
          {VERIFIED_KEYSTONE_CASES.map((cs, idx) => {
            const CaseIcon =
              idx === 0 ? Landmark : idx === 1 ? FileCheck2 : GraduationCap;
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
                    className="text-sm font-extrabold text-white leading-snug"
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
                    <strong className="text-white">Resultado:</strong>{" "}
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
                      <span>Conocer plataforma en producción</span>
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
              <span>Transparencia Institucional · Keystone Advisors SpA</span>
            </div>
            <h2
              style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
              className="text-lg sm:text-2xl font-extrabold text-white mt-0.5"
            >
              Ingeniería Senior con Rostro Humano y Experiencia Real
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
