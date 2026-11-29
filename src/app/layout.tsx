import type { Metadata } from "next";
import localFont from "next/font/local";
import KeystoneTelemetryAndConsent from "@/components/v2/KeystoneTelemetryAndConsent";
import "./globals.css";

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
  title: "Keystone Advisors Global | Consultoría Estratégica Salesforce, Cloud & Ciberseguridad",
  description: "Aceleramos el futuro digital de las empresas más exigentes con ingeniería de software de élite, Salesforce FSC, KeyHub SaaS y Blindaje perimetral BEC.",
  icons: {
    icon: [
      { url: "/favicon.png?v=ks44", type: "image/png", sizes: "64x64" },
      { url: "/favicon.ico?v=ks44", sizes: "any" },
    ],
    shortcut: "/favicon.png?v=ks44",
    apple: "/favicon.png?v=ks44",
  },
};

export default function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {
  return (
    <html lang="es" className={`${jakarta.variable} ${inter.variable}`}>
      <body className="antialiased selection:bg-slate-900 selection:text-white">
        {children}
        <KeystoneTelemetryAndConsent />
      </body>
    </html>
  );
}
