import type { Metadata } from "next";

export const metadata: Metadata = {
  title: "Trust Center & Postura Zero-Trust en Vivo | Keystone Advisors",
  description:
    "Verifica en tiempo real controles TLS 1.3, HSTS, SPF, DMARC p=reject y cumplimiento Ley Marco de Ciberseguridad N° 21.663 con KeyGuard TrustZero.",
  alternates: {
    canonical: "https://keystoneadvisors.cl/trust/",
  },
  openGraph: {
    title: "Trust Center & Postura Zero-Trust en Vivo | Keystone Advisors",
    description:
      "Telemetría pública de ciberseguridad en tiempo real y sello dinámico verificable para empresas B2B bajo ISO 27001 y Ley N° 21.663.",
    url: "https://keystoneadvisors.cl/trust/",
    siteName: "Keystone Advisors",
    locale: "es_CL",
    type: "website",
  },
};

export { default } from "./TrustPageClient";
