import type { Metadata } from "next";
import SeoServiceLandingV2 from "@/components/v2/SeoServiceLandingV2";
import {
  SEO_LANDINGS_CATALOG,
  buildSeoLandingJsonLd,
} from "@/config/seoLandingsCatalog";

const cfg = SEO_LANDINGS_CATALOG["desarrollo-offshore"];

export const metadata: Metadata = {
  title: cfg.metaTitle,
  description: cfg.metaDescription,
  keywords: cfg.metaKeywords,
  alternates: {
    canonical: `https://keystoneadvisors.cl${cfg.canonicalPath}`,
  },
  openGraph: {
    title: cfg.metaTitle,
    description: cfg.metaDescription,
    url: `https://keystoneadvisors.cl${cfg.canonicalPath}`,
    siteName: "Keystone Advisors Global",
    locale: "es_CL",
    type: "website",
  },
};

export default function DesarrolloOffshoreLandingPage() {
  const jsonLd = buildSeoLandingJsonLd(cfg);
  return (
    <>
      <script
        type="application/ld+json"
        dangerouslySetInnerHTML={{ __html: JSON.stringify(jsonLd) }}
      />
      <SeoServiceLandingV2 slug="desarrollo-offshore" />
    </>
  );
}
