import type { Metadata, Viewport } from "next";
import localFont from "next/font/local";
import KeystoneTelemetryAndConsent from "@/components/v2/KeystoneTelemetryAndConsent";
import "./globals.css";

export const viewport: Viewport = {
  width: "device-width",
  initialScale: 1,
  maximumScale: 1,
  userScalable: false,
  themeColor: "#020510",
};

const jakarta = localFont({
  src: "./fonts/PlusJakartaSans-Latin.woff2",
  weight: "500 800",
  variable: "--font-jakarta",
  display: "swap",
});

const inter = localFont({
  src: "./fonts/Inter-Latin.woff2",
  weight: "400 700",
  variable: "--font-inter",
  display: "swap",
});

export const metadata: Metadata = {
  metadataBase: new URL("https://keystoneadvisors.cl"),
  title: "Keystone Advisors | Salesforce FSC, Ciberseguridad BEC & IA",
  description:
    "Consultoría senior en Salesforce Financial Services Cloud, ciberseguridad anti-fraude BEC (DeepShield), squads IA y KeyHub SaaS. Cotiza hoy en línea.",
  alternates: {
    canonical: "https://keystoneadvisors.cl/",
  },
  robots: {
    index: true,
    follow: true,
    googleBot: {
      index: true,
      follow: true,
      "max-snippet": -1,
      "max-image-preview": "large",
      "max-video-preview": -1,
    },
  },
  openGraph: {
    title: "Keystone Advisors | Salesforce FSC, Ciberseguridad BEC & IA",
    description:
      "Ingeniería senior gobernada con IA para banca y corporativos: Salesforce FSC, blindaje anti-fraude BEC (DeepShield) y gobierno de software KeyHub.",
    url: "https://keystoneadvisors.cl/",
    siteName: "Keystone Advisors",
    locale: "es_CL",
    type: "website",
    images: [
      {
        url: "/favicon.png?v=ks44",
        width: 512,
        height: 512,
        alt: "Keystone Advisors Global",
      },
    ],
  },
  twitter: {
    card: "summary_large_image",
    title: "Keystone Advisors | Salesforce FSC, Ciberseguridad BEC & IA",
    description:
      "Consultoría senior en Salesforce FSC, ciberseguridad anti-fraude BEC y plataforma KeyHub con 14 agentes IA.",
  },
  icons: {
    icon: [
      { url: "/favicon.png?v=ks44", type: "image/png", sizes: "64x64" },
      { url: "/favicon.ico?v=ks44", sizes: "any" },
    ],
    shortcut: "/favicon.png?v=ks44",
    apple: "/favicon.png?v=ks44",
  },
};

const GLOBAL_ORG_JSON_LD = {
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "Organization",
      "@id": "https://keystoneadvisors.cl/#organization",
      name: "Keystone Advisors",
      legalName: "Keystone Advisors SpA",
      url: "https://keystoneadvisors.cl/",
      logo: "https://keystoneadvisors.cl/favicon.png?v=ks44",
      email: "contacto@keystoneadvisors.cl",
      telephone: "+56930640431",
      areaServed: ["CL", "DO", "PE", "PA", "CA", "US"],
      knowsAbout: [
        "Salesforce Financial Services Cloud",
        "Salesforce Agentforce",
        "Business Email Compromise (BEC) Prevention",
        "DMARC p=reject Enforcement",
        "AI-Governed Software Engineering",
        "Nearshore Software Squads",
      ],
      sameAs: [
        "https://www.linkedin.com/company/105863140",
        "https://www.linkedin.com/company/keystone-advisors/",
        "https://appexchange.salesforce.com/appxListingDetail?listingId=1b561817-ca52-47f5-8a5f-777b8464038b&tab=e",
      ],
      founder: {
        "@type": "Person",
        name: "Rodrigo Andrés Díaz Guzmán",
        jobTitle: "Socio Director",
        sameAs: ["https://www.linkedin.com/in/rodrigoandresdiazguzman/"],
      },
    },
    {
      "@type": "WebSite",
      "@id": "https://keystoneadvisors.cl/#website",
      url: "https://keystoneadvisors.cl/",
      name: "Keystone Advisors",
      inLanguage: "es-CL",
      publisher: {
        "@id": "https://keystoneadvisors.cl/#organization",
      },
    },
  ],
};

export default function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {
  return (
    <html lang="es" className={`${jakarta.variable} ${inter.variable}`}>
      <body className="antialiased selection:bg-slate-900 selection:text-white">
        <script
          type="application/ld+json"
          dangerouslySetInnerHTML={{
            __html: JSON.stringify(GLOBAL_ORG_JSON_LD),
          }}
        />
        {children}
        <KeystoneTelemetryAndConsent />
      </body>
    </html>
  );
}
