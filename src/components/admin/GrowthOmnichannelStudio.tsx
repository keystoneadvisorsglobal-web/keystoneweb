"use client";

import React, { useEffect, useState, useCallback, useMemo } from "react";
import {
  Sparkles,
  Search,
  Send,
  RefreshCw,
  Download,
  Copy,
  Mail,
  Radar,
  Image as ImageIcon,
  Share2,
  ExternalLink,
  Trash2,
  Upload,
  Video,
  UserCheck,
  TrendingUp,
  MessageCircle,
  FileDown,
} from "lucide-react";
import EmailCadenceStudio from "@/components/admin/EmailCadenceStudio";
import { formatChileTime } from "@/utils/chileTime";

interface GoogleAdsStatus {
  customer_id: string;
  account_name: string;
  account_email: string;
  oauth_connected: boolean;
  developer_token_ready: boolean;
  groq_ready: boolean;
  flux_ready: boolean;
}

interface GrowthCampaignItem {
  id: number;
  campaign_name: string;
  channel: string;
  pillar_focus: string;
  target_audience: string;
  ai_copy_headline: string;
  ai_copy_body: string;
  budget_usd: number;
  status: string;
  published_url?: string;
  landing_url?: string;
  utm_url?: string;
  google_headlines_json?: string;
  google_descriptions_json?: string;
  google_keywords_json?: string;
  google_negatives_json?: string;
  google_sitelinks_json?: string;
  founder_linkedin_copy?: string;
  video_script_json?: string;
  banner_filename?: string;
  external_campaign_id?: string;
  created_at: string;
}

interface B2BProspectRow {
  id: number;
  order_ref: string;
  contact_name: string;
  email: string;
  domain: string;
  company: string;
  role_title: string;
  phone?: string;
  lead_origin?: string;
  suggested_corp_domain?: string;
  country: string;
  pillar: string;
  service_name: string;
  status: string;
  notes: string;
  scan_summary?: string;
  bec_score?: number | null;
  dmarc_label?: string | null;
  created_at: string;
}

interface OutboundDispatchRow {
  id: number;
  campaign_id: number;
  lead_id: number;
  recipient_email: string;
  recipient_name: string;
  subject: string;
  track_token: string;
  status: string;
  opened_at?: string | null;
  clicked_at?: string | null;
  created_at: string;
}

interface EmailReplyRow {
  id: number;
  sender_name: string;
  sender_email: string;
  subject: string;
  snippet: string;
  linked_lead_ref: string;
  received_at: string;
}

interface AttributedLeadRow {
  id: number;
  order_ref: string;
  email: string;
  company: string;
  domain: string;
  service_name: string;
  status: string;
  gclid: string;
  li_fat_id: string;
  utm_source: string;
  utm_campaign: string;
  created_at: string;
}

interface LiveGadsCampaign {
  id: string;
  name: string;
  status: string;
  channel: string;
  impressions: number;
  clicks: number;
  ctr_pct: number;
  cost_amount: number;
  conversions: number;
}

interface Props {
  csrfToken: string;
  notify: (msg: string) => void;
  onRefreshGlobalData?: () => void;
}

function safeJsonArray(raw?: string): string[] {
  if (!raw) return [];
  try {
    const parsed = JSON.parse(raw);
    return Array.isArray(parsed) ? parsed.map(String) : [];
  } catch {
    return [];
  }
}

const LANDING_OPTIONS = [
  {
    label: "Salesforce FSC & Banca (/salesforce-fsc/)",
    url: "https://keystoneadvisors.cl/salesforce-fsc/",
    pillar: "Salesforce FSC",
  },
  {
    label: "Ciberseguridad Anti-BEC & DMARC (/ciberseguridad-bec/)",
    url: "https://keystoneadvisors.cl/ciberseguridad-bec/",
    pillar: "DeepShield BEC & DMARC",
  },
  {
    label: "KeyHub SaaS · Gobierno IA (/keyhub-saas/)",
    url: "https://keystoneadvisors.cl/keyhub-saas/",
    pillar: "KeyHub SaaS",
  },
  {
    label: "Células Híbridas Senior + IA (/desarrollo-offshore/)",
    url: "https://keystoneadvisors.cl/desarrollo-offshore/",
    pillar: "Células Híbridas Offshore + IA",
  },
  {
    label: "Trust Center & Sello Dinámico (/trust/)",
    url: "https://keystoneadvisors.cl/trust/",
    pillar: "DeepShield TrustZero",
  },
  {
    label: "Portal Principal 3D (/)",
    url: "https://keystoneadvisors.cl/",
    pillar: "Digital Core",
  },
  {
    label: "SinNotario.cl · Trámites & Firma FEA",
    url: "https://sinnotario.cl/",
    pillar: "SinNotario LegalTech",
  },
];

export default function GrowthOmnichannelStudio({
  csrfToken,
  notify,
  onRefreshGlobalData,
}: Props) {
  const [subTab, setSubTab] = useState<
    "cadence" | "studio" | "outbound" | "imap" | "attribution"
  >("cadence");
  const [loading, setLoading] = useState(true);

  const [imapMailbox, setImapMailbox] = useState("contacto@keystoneadvisors.cl");
  const [imapHost, setImapHost] = useState("imap.titan.email:993/SSL");
  const [linkedinConfigured, setLinkedinConfigured] = useState(false);
  const [linkedinOrgUrn, setLinkedinOrgUrn] = useState("");
  const [gadsStatus, setGadsStatus] = useState<GoogleAdsStatus>({
    customer_id: "396-771-8344",
    account_name: "Keystone Advisors",
    account_email: "",
    oauth_connected: false,
    developer_token_ready: false,
    groq_ready: false,
    flux_ready: false,
  });

  const [campaigns, setCampaigns] = useState<GrowthCampaignItem[]>([]);
  const [prospects, setProspects] = useState<B2BProspectRow[]>([]);
  const [knownDomains, setKnownDomains] = useState<
    Array<{ domain: string; company: string }>
  >([]);
  const [outboundLogs, setOutboundLogs] = useState<OutboundDispatchRow[]>([]);
  const [replies, setReplies] = useState<EmailReplyRow[]>([]);
  const [attributedLeads, setAttributedLeads] = useState<AttributedLeadRow[]>([]);
  const [liveGadsCampaigns, setLiveGadsCampaigns] = useState<LiveGadsCampaign[]>([]);

  // Studio Form States
  const [campName, setCampName] = useState("");
  const [campChannel, setCampChannel] = useState("OMNICHANNEL");
  const [campPillar, setCampPillar] = useState("Salesforce FSC");
  const [campAudience, setCampAudience] = useState(
    "CIOs, CTOs, CISOs y Gerentes de Finanzas en Banca y Corporativos"
  );
  const [campLanding, setCampLanding] = useState(
    "https://keystoneadvisors.cl/salesforce-fsc/"
  );
  const [campBudget, setCampBudget] = useState("450");
  const [genBanner, setGenBanner] = useState(true);
  const [creatingCamp, setCreatingCamp] = useState(false);
  const [expandedCampId, setExpandedCampId] = useState<number | null>(null);
  const [syncingGads, setSyncingGads] = useState(false);
  const [busyActionId, setBusyActionId] = useState<string | null>(null);
  const [bannerStyleHint, setBannerStyleHint] = useState("");
  const [bannerLogoMode, setBannerLogoMode] = useState<"keystone" | "custom" | "none">("keystone");
  const [customLogoData, setCustomLogoData] = useState("");

  // Outbound & Trojan DNS + BEC PDF Sender States (SOL-0426)
  const [prospectFilterStatus, setProspectFilterStatus] = useState<
    "ALL" | "INBOUND" | "NUEVO" | "CONTACTED"
  >("NUEVO");
  const [prospectCountry, setProspectCountry] = useState("ALL");
  const [prospectSearch, setProspectSearch] = useState("");
  const [selectedProspect, setSelectedProspect] =
    useState<B2BProspectRow | null>(null);
  const [outEmail, setOutEmail] = useState("");
  const [outName, setOutName] = useState("");
  const [outPhone, setOutPhone] = useState("");
  const [outSubject, setOutSubject] = useState("");
  const [outBody, setOutBody] = useState("");
  const [outAttachBecPdf, setOutAttachBecPdf] = useState(false);
  const [outBecDomain, setOutBecDomain] = useState("");
  const [scanningDomainId, setScanningDomainId] = useState<number | null>(null);
  const [sendingOutbound, setSendingOutbound] = useState(false);
  const [sendingWaBec, setSendingWaBec] = useState(false);

  // Bulk Import Modal State
  const [showBulkModal, setShowBulkModal] = useState(false);
  const [bulkLines, setBulkLines] = useState("");
  const [bulkService, setBulkService] = useState(
    "Salesforce Financial Services Cloud (FSC)"
  );
  const [bulkCountry, setBulkCountry] = useState("Chile");
  const [importingBulk, setImportingBulk] = useState(false);

  // IMAP Sync State
  const [imapSyncing, setImapSyncing] = useState(false);

  const fetchGrowthState = useCallback(async () => {
    setLoading(true);
    try {
      const res = await fetch("/api/admin/growth_inbox.php", {
        credentials: "include",
      });
      const data = await res.json();
      if (res.ok && data.success) {
        setImapMailbox(data.imap_mailbox || "contacto@keystoneadvisors.cl");
        setImapHost(data.imap_host || "imap.titan.email:993/SSL");
        setLinkedinConfigured(Boolean(data.linkedin_configured));
        setLinkedinOrgUrn(data.linkedin_org_urn || "");
        if (data.google_ads) setGadsStatus(data.google_ads);
        setCampaigns(data.growth_campaigns || []);
        setProspects(data.b2b_prospects || []);
        if (Array.isArray(data.known_domains)) {
          setKnownDomains(data.known_domains);
        }
        setOutboundLogs(data.outbound_dispatches || []);
        setReplies(data.replies || []);
        setAttributedLeads(data.attributed_leads || []);
        if (data.growth_campaigns?.length > 0) {
          setExpandedCampId((prev) => prev ?? data.growth_campaigns[0].id);
        }
      }
    } catch {
      // ignore transient error
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    fetchGrowthState();
  }, [fetchGrowthState]);

  const uncontactedCount = useMemo(
    () =>
      prospects.filter(
        (p) =>
          (p.lead_origin || "OUTBOUND_PROSPECT") === "OUTBOUND_PROSPECT" &&
          (p.status || "NUEVO") === "NUEVO"
      ).length,
    [prospects]
  );

  const inboundCount = useMemo(
    () =>
      prospects.filter(
        (p) => (p.lead_origin || "INBOUND_WEB") === "INBOUND_WEB"
      ).length,
    [prospects]
  );

  const filteredProspects = useMemo(() => {
    return prospects.filter((p) => {
      const st = (p.status || "NUEVO").toUpperCase();
      const orig = (p.lead_origin || "OUTBOUND_PROSPECT").toUpperCase();
      if (prospectFilterStatus === "INBOUND" && orig !== "INBOUND_WEB")
        return false;
      if (
        prospectFilterStatus === "NUEVO" &&
        (orig !== "OUTBOUND_PROSPECT" || st !== "NUEVO")
      )
        return false;
      if (prospectFilterStatus === "CONTACTED" && st === "NUEVO") return false;
      if (prospectCountry !== "ALL" && p.country !== prospectCountry)
        return false;
      if (prospectSearch.trim() !== "") {
        const q = prospectSearch.toLowerCase();
        const hay = `${p.contact_name} ${p.company} ${p.email} ${p.domain} ${p.suggested_corp_domain || ""} ${p.role_title} ${p.service_name}`.toLowerCase();
        if (!hay.includes(q)) return false;
      }
      return true;
    });
  }, [prospects, prospectFilterStatus, prospectCountry, prospectSearch]);

  const copyText = (txt: string, label: string) => {
    navigator.clipboard.writeText(txt);
    notify(`${label} copiado al portapapeles.`);
  };

  const handleCreateOmnichannel = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!campName.trim()) return;
    setCreatingCamp(true);
    try {
      const res = await fetch("/api/admin/growth_inbox.php", {
        method: "POST",
        credentials: "include",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-Token": csrfToken,
        },
        body: JSON.stringify({
          action: "create_growth_campaign",
          campaign_name: campName.trim(),
          channel: campChannel,
          pillar_focus: campPillar,
          target_audience: campAudience,
          landing_url: campLanding,
          budget_usd: Number(campBudget) || 300,
          generate_banner: genBanner,
        }),
      });
      const data = await res.json();
      if (!res.ok || !data.success) {
        throw new Error(data.error || "No fue posible generar la campaña");
      }
      notify(data.message);
      setCampName("");
      await fetchGrowthState();
      if (data.campaign_id) setExpandedCampId(data.campaign_id);
      onRefreshGlobalData?.();
    } catch (err) {
      notify(err instanceof Error ? err.message : "Error generando campaña");
    } finally {
      setCreatingCamp(false);
    }
  };

  const handleSyncGoogleAdsLive = async () => {
    setSyncingGads(true);
    try {
      const res = await fetch("/api/admin/growth_inbox.php", {
        method: "POST",
        credentials: "include",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-Token": csrfToken,
        },
        body: JSON.stringify({ action: "sync_google_ads_live" }),
      });
      const data = await res.json();
      if (!res.ok || !data.success) {
        throw new Error(data.error || "Fallo sincronizando Google Ads");
      }
      setLiveGadsCampaigns(data.live_campaigns || []);
      notify(data.message);
    } catch (err) {
      notify(err instanceof Error ? err.message : "Error Google Ads API");
    } finally {
      setSyncingGads(false);
    }
  };

  const handlePushGoogleAdsDraft = async (id: number) => {
    setBusyActionId(`gads_${id}`);
    try {
      const res = await fetch("/api/admin/growth_inbox.php", {
        method: "POST",
        credentials: "include",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-Token": csrfToken,
        },
        body: JSON.stringify({ action: "push_google_ads_draft", id }),
      });
      const data = await res.json();
      if (!res.ok || !data.success) {
        throw new Error(data.error || "No se pudo crear borrador API");
      }
      notify(data.message);
      fetchGrowthState();
    } catch (err) {
      notify(err instanceof Error ? err.message : "Error API Google Ads");
    } finally {
      setBusyActionId(null);
    }
  };

  const handlePublishLinkedIn = async (
    id: number,
    targetMode: "org" | "founder"
  ) => {
    setBusyActionId(`li_${targetMode}_${id}`);
    try {
      const res = await fetch("/api/admin/growth_inbox.php", {
        method: "POST",
        credentials: "include",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-Token": csrfToken,
        },
        body: JSON.stringify({
          action: "publish_linkedin",
          id,
          target_mode: targetMode,
        }),
      });
      const data = await res.json();
      if (!res.ok || !data.success) {
        throw new Error(data.error || "Error publicando en LinkedIn");
      }
      notify(data.message);
      fetchGrowthState();
    } catch (err) {
      notify(err instanceof Error ? err.message : "Error LinkedIn API");
    } finally {
      setBusyActionId(null);
    }
  };

  const handleRegenBanner = async (id: number) => {
    setBusyActionId(`banner_${id}`);
    try {
      const res = await fetch("/api/admin/growth_inbox.php", {
        method: "POST",
        credentials: "include",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-Token": csrfToken,
        },
        body: JSON.stringify({
          action: "generate_campaign_banner",
          id,
          style_hint: bannerStyleHint,
          logo_mode: bannerLogoMode,
          custom_logo_data: bannerLogoMode === "custom" ? customLogoData : "",
        }),
      });
      const data = await res.json();
      if (!res.ok || !data.success) {
        throw new Error(data.error || "Error generando banner");
      }
      notify(data.message);
      setBannerStyleHint("");
      fetchGrowthState();
    } catch (err) {
      notify(err instanceof Error ? err.message : "Error en motor de imagen");
    } finally {
      setBusyActionId(null);
    }
  };

  const handleDeleteCampaign = async (id: number) => {
    try {
      const res = await fetch("/api/admin/growth_inbox.php", {
        method: "POST",
        credentials: "include",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-Token": csrfToken,
        },
        body: JSON.stringify({ action: "delete_growth_campaign", id }),
      });
      const data = await res.json();
      if (res.ok && data.success) {
        notify("Campaña eliminada.");
        fetchGrowthState();
      }
    } catch {
      notify("No fue posible eliminar la campaña.");
    }
  };

  const resolveProspectCorpDomain = (p: B2BProspectRow): string => {
    const raw = (p.suggested_corp_domain || p.domain || "").toLowerCase().trim();
    if (
      !raw ||
      [
        "gmail.com",
        "googlemail.com",
        "hotmail.com",
        "outlook.com",
        "yahoo.com",
        "icloud.com",
        "prospeccion-linkedin.b2b",
      ].includes(raw)
    ) {
      return "";
    }
    return raw;
  };

  const handleSelectAndPrepareProspect = (p: B2BProspectRow) => {
    setSelectedProspect(p);
    setOutEmail(p.email.startsWith("pendiente-correo-") ? "" : p.email);
    setOutName(p.contact_name || "Ejecutivo");
    setOutPhone(p.phone || "");
    const corpDom = resolveProspectCorpDomain(p);
    setOutBecDomain(corpDom);
    const firstName = p.contact_name
      ? p.contact_name.split(" ")[0]
      : "Estimado(a)";
    const comp = p.company || corpDom || p.domain;
    setOutSubject(`${comp} | Arquitectura ${p.service_name} · Keystone Advisors`);
    setOutBody(
      `Hola ${firstName},\n\nTe escribo directamente porque en Keystone Advisors estamos acompañando a instituciones financieras y corporativos en ${p.country || "la región"} en iniciativas de ${p.service_name}, combinando arquitectos senior con escuadrones de IA gobernados (reduciendo tiempos de ciclo en más de 60% con calidad auditada).\n\n¿Tienes 15 minutos esta semana para compartirte dos casos concretos aplicables a ${comp}?`
    );
  };

  const handleTrojanScanProspect = async (p: B2BProspectRow) => {
    setSelectedProspect(p);
    setOutEmail(p.email.startsWith("pendiente-correo-") ? "" : p.email);
    setOutName(p.contact_name || "Ejecutivo");
    setOutPhone(p.phone || "");
    const targetDom = resolveProspectCorpDomain(p) || p.domain;
    setOutBecDomain(targetDom);
    setOutAttachBecPdf(true);
    setScanningDomainId(p.id);
    try {
      const res = await fetch("/api/admin/growth_inbox.php", {
        method: "POST",
        credentials: "include",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-Token": csrfToken,
        },
        body: JSON.stringify({
          action: "scan_prospect_domain",
          lead_id: p.id,
          domain: targetDom,
        }),
      });
      const data = await res.json();
      if (!res.ok || !data.success) {
        throw new Error(data.error || "Fallo escaneando dominio");
      }
      setOutSubject(data.suggested_subject || "");
      setOutBody(data.suggested_body || "");
      notify(data.message);
      fetchGrowthState();
    } catch (err) {
      notify(err instanceof Error ? err.message : "Error auditando dominio");
    } finally {
      setScanningDomainId(null);
    }
  };

  const handleSendOutbound = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!outEmail.trim()) return;
    setSendingOutbound(true);
    try {
      const res = await fetch("/api/admin/growth_inbox.php", {
        method: "POST",
        credentials: "include",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-Token": csrfToken,
        },
        body: JSON.stringify({
          action: "send_outbound_b2b",
          lead_id: selectedProspect?.id || 0,
          recipient_email: outEmail.trim(),
          recipient_name: outName.trim(),
          custom_subject: outSubject.trim(),
          custom_body: outBody.trim(),
          attach_bec_pdf: outAttachBecPdf,
          bec_domain: outBecDomain.trim(),
        }),
      });
      const data = await res.json();
      if (!res.ok || !data.success) {
        throw new Error(data.error || "Error despachando correo");
      }
      notify(data.message);
      await fetchGrowthState();
      onRefreshGlobalData?.();
    } catch (err) {
      notify(err instanceof Error ? err.message : "Fallo despacho SMTP");
    } finally {
      setSendingOutbound(false);
    }
  };

  const handleSendWhatsAppBecPdf = async () => {
    if (!outBecDomain.trim()) {
      notify("Indique el dominio corporativo a auditar para generar el PDF.");
      return;
    }
    if (!outPhone.trim()) {
      notify("Indique el número de WhatsApp destino (ej: +569... o +52...).");
      return;
    }
    setSendingWaBec(true);
    try {
      const res = await fetch("/api/admin/leads.php", {
        method: "POST",
        credentials: "include",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-Token": csrfToken,
        },
        body: JSON.stringify({
          action: "send_bec_dossier",
          lead_id: selectedProspect?.id || 0,
          domain: outBecDomain.trim(),
          to_email: outEmail.trim(),
          to_whatsapp: outPhone.trim(),
          recipient_name: outName.trim(),
          company_name: selectedProspect?.company || "",
          channels: ["whatsapp"],
        }),
      });
      const data = await res.json();
      if (!res.ok || !data.success) {
        throw new Error(data.error || "Error enviando PDF por WhatsApp");
      }
      notify(data.message);
      await fetchGrowthState();
      onRefreshGlobalData?.();
    } catch (err) {
      notify(err instanceof Error ? err.message : "Fallo WhatsApp PDF");
    } finally {
      setSendingWaBec(false);
    }
  };

  const handleBulkImport = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!bulkLines.trim()) return;
    setImportingBulk(true);
    try {
      const res = await fetch("/api/admin/leads.php", {
        method: "POST",
        credentials: "include",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-Token": csrfToken,
        },
        body: JSON.stringify({
          action: "bulk_import_prospects",
          raw_lines: bulkLines,
          service_name: bulkService,
          country: bulkCountry,
        }),
      });
      const data = await res.json();
      if (!res.ok || !data.success) {
        throw new Error(data.error || "Error importando prospectos");
      }
      notify(data.message);
      setBulkLines("");
      setShowBulkModal(false);
      await fetchGrowthState();
      onRefreshGlobalData?.();
    } catch (err) {
      notify(err instanceof Error ? err.message : "Fallo carga masiva");
    } finally {
      setImportingBulk(false);
    }
  };

  const handleSyncImap = async () => {
    setImapSyncing(true);
    try {
      const res = await fetch("/api/admin/growth_inbox.php", {
        method: "POST",
        credentials: "include",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-Token": csrfToken,
        },
        body: JSON.stringify({ action: "sync_imap" }),
      });
      const data = await res.json();
      if (!res.ok || !data.success) {
        throw new Error(data.error || "Fallo sincronización IMAP");
      }
      notify(data.message);
      fetchGrowthState();
      onRefreshGlobalData?.();
    } catch (err) {
      notify(err instanceof Error ? err.message : "Error IMAP");
    } finally {
      setImapSyncing(false);
    }
  };

  const handleClearImap = async () => {
    try {
      const res = await fetch("/api/admin/growth_inbox.php", {
        method: "POST",
        credentials: "include",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-Token": csrfToken,
        },
        body: JSON.stringify({ action: "clear_imap_replies" }),
      });
      const data = await res.json();
      if (res.ok && data.success) {
        notify(data.message);
        fetchGrowthState();
      }
    } catch {
      notify("Error limpiando bandeja local.");
    }
  };

  return (
    <div className="space-y-5">
      {/* Cinta Superior de Conectividad Omnicanal */}
      <div className="grid grid-cols-1 md:grid-cols-4 gap-3">
        <div className="p-4 rounded-2xl bg-white/[0.03] border border-white/10 flex flex-col justify-between gap-2">
          <div className="flex items-center justify-between">
            <span className="text-[11px] font-bold uppercase tracking-wider text-sky-300">
              Google Ads Search
            </span>
            <span
              className={`px-2 py-0.5 rounded-full text-[10px] font-bold ${
                gadsStatus.oauth_connected
                  ? "bg-emerald-500/20 text-emerald-300 border border-emerald-400/30"
                  : "bg-amber-500/20 text-amber-300"
              }`}
            >
              {gadsStatus.oauth_connected ? "OAUTH ACTIVO" : "PENDIENTE OAUTH"}
            </span>
          </div>
          <div className="text-xs text-white/85 font-mono">
            ID: {gadsStatus.customer_id}
          </div>
          <div className="flex items-center gap-2 pt-1">
            <button
              type="button"
              onClick={handleSyncGoogleAdsLive}
              disabled={syncingGads}
              className="px-2.5 py-1 rounded-lg bg-sky-500/15 hover:bg-sky-500/25 border border-sky-400/30 text-[10.5px] font-semibold text-sky-200 flex items-center gap-1"
            >
              <RefreshCw
                className={`w-3 h-3 ${syncingGads ? "animate-spin" : ""}`}
              />
              Sincronizar API
            </button>
            <a
              href="/api/admin/oauth_google_ads.php?action=connect"
              className="px-2.5 py-1 rounded-lg bg-white/[0.05] hover:bg-white/10 border border-white/10 text-[10.5px] text-white/75"
            >
              {gadsStatus.oauth_connected ? "Renovar OAuth" : "Conectar OAuth"}
            </a>
          </div>
        </div>

        <div className="p-4 rounded-2xl bg-white/[0.03] border border-white/10 flex flex-col justify-between gap-2">
          <div className="flex items-center justify-between">
            <span className="text-[11px] font-bold uppercase tracking-wider text-violet-300">
              LinkedIn REST v202610
            </span>
            <span
              className={`px-2 py-0.5 rounded-full text-[10px] font-bold ${
                linkedinConfigured
                  ? "bg-emerald-500/20 text-emerald-300 border border-emerald-400/30"
                  : "bg-amber-500/20 text-amber-300"
              }`}
            >
              {linkedinConfigured ? "CONECTADO" : "TOKEN PENDIENTE"}
            </span>
          </div>
          <div className="text-xs text-white/75 truncate">
            {linkedinOrgUrn || "Página Empresa + Perfil Fundador"}
          </div>
          <div className="text-[10.5px] text-white/45">
            Publicación dual en 1 clic con UTM
          </div>
        </div>

        <div className="p-4 rounded-2xl bg-white/[0.03] border border-white/10 flex flex-col justify-between gap-2">
          <div className="flex items-center justify-between">
            <span className="text-[11px] font-bold uppercase tracking-wider text-emerald-300">
              Cartera Outbound B2B
            </span>
            <span className="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-300">
              {prospects.length} EJECUTIVOS
            </span>
          </div>
          <div className="text-xs text-white/85">
            <strong>{uncontactedCount}</strong> pendientes por contactar
          </div>
          <div className="text-[10.5px] text-white/45">
            Caballo de Troya DNS ($0 pauta) + Pixel
          </div>
        </div>

        <div className="p-4 rounded-2xl bg-white/[0.03] border border-white/10 flex flex-col justify-between gap-2">
          <div className="flex items-center justify-between">
            <span className="text-[11px] font-bold uppercase tracking-wider text-amber-300">
              Motores Creativos IA
            </span>
            <span className="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white/10 text-white/80">
              {gadsStatus.groq_ready ? "GROQ LPU" : "ACTIVO"} ·{" "}
              {gadsStatus.flux_ready ? "FLUX.1" : "IA"}
            </span>
          </div>
          <div className="text-xs text-white/75">
            RSA Validado (≤30 / ≤90) + Banners 1024px
          </div>
          <div className="text-[10.5px] text-white/45">
            Casilla IMAP: {imapMailbox}
          </div>
        </div>
      </div>

      {/* Selector de Sub-Módulos */}
      <div className="flex flex-wrap items-center gap-2 border-b border-white/10 pb-3">
        {[
          {
            id: "cadence",
            label: "Secuencia 3 Toques & HTML",
            icon: Send,
            badge: uncontactedCount,
          },
          {
            id: "studio",
            label: "Google Ads Search & Estudio IA",
            icon: Sparkles,
            badge: campaigns.length,
          },
          {
            id: "outbound",
            label: "Prospección B2B & Caballo de Troya DNS",
            icon: Radar,
            badge: prospects.length,
          },
          {
            id: "imap",
            label: "Bandeja Espejo IMAP",
            icon: Mail,
            badge: replies.length,
          },
          {
            id: "attribution",
            label: "Conversiones GCLID / Offline",
            icon: TrendingUp,
            badge: attributedLeads.length,
          },
        ].map((t) => {
          const Icon = t.icon;
          const active = subTab === t.id;
          return (
            <button
              key={t.id}
              type="button"
              onClick={() =>
                setSubTab(
                  t.id as
                    | "cadence"
                    | "studio"
                    | "outbound"
                    | "imap"
                    | "attribution"
                )
              }
              className={`px-3.5 py-2 rounded-xl text-xs font-bold flex items-center gap-2 transition-all ${
                active
                  ? "bg-white text-[#0A0E15] shadow-lg"
                  : "bg-white/[0.04] text-white/70 hover:bg-white/[0.08] border border-white/10"
              }`}
            >
              <Icon className="w-3.5 h-3.5" />
              <span>{t.label}</span>
              <span
                className={`px-1.5 py-0.5 rounded-md text-[10px] ${
                  active
                    ? "bg-[#0A0E15]/15 text-[#0A0E15]"
                    : "bg-white/10 text-white/70"
                }`}
              >
                {t.badge}
              </span>
            </button>
          );
        })}
      </div>

      {/* SUB-TAB 0: MOTOR DE SECUENCIA DE 3 TOQUES + VISOR/EDITOR HTML (SOL-0418) */}
      {subTab === "cadence" && (
        <EmailCadenceStudio
          csrfToken={csrfToken}
          notify={notify}
          onRefreshGlobalData={() => {
            fetchGrowthState();
            onRefreshGlobalData?.();
          }}
        />
      )}

      {/* SUB-TAB 1: GOOGLE ADS SEARCH & ESTUDIO MULTICANAL IA */}
      {subTab === "studio" && (
        <div className="space-y-5">
          {/* Generador IA */}
          <form
            onSubmit={handleCreateOmnichannel}
            className="p-5 rounded-2xl bg-white/[0.03] border border-white/10 space-y-4"
          >
            <div className="flex flex-wrap items-center justify-between gap-2">
              <div>
                <h3 className="text-sm font-bold text-white flex items-center gap-2">
                  <Sparkles className="w-4 h-4 text-sky-400" />
                  Generador de Campañas Google Ads Search (RSA) + LinkedIn Dual +
                  Banner IA
                </h3>
                <p className="text-xs text-white/55 mt-0.5">
                  Construye titulares ≤30 caract., descripciones ≤90 caract.,
                  keywords exactas/frase, negativas B2B anti-desperdicio, post
                  empresa, post fundador y guion YouTube.
                </p>
              </div>
              <span className="text-[11px] text-sky-300/90 bg-sky-500/10 border border-sky-400/25 px-3 py-1 rounded-full font-semibold">
                Modo Dual: API Directa v18 + CSV Google Ads Editor
              </span>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-3 gap-3">
              <div>
                <label className="block text-[10px] uppercase text-white/45 mb-1">
                  Nombre / Tesis Comercial de la Campaña *
                </label>
                <input
                  type="text"
                  required
                  value={campName}
                  onChange={(e) => setCampName(e.target.value)}
                  placeholder="Ej: Consultoría Salesforce FSC Banca Q4"
                  className="w-full px-3 py-2 rounded-xl bg-white/[0.04] border border-white/12 text-xs text-white"
                />
              </div>

              <div>
                <label className="block text-[10px] uppercase text-white/45 mb-1">
                  Landing SEO v2 de Destino *
                </label>
                <select
                  value={campLanding}
                  onChange={(e) => {
                    const url = e.target.value;
                    setCampLanding(url);
                    const found = LANDING_OPTIONS.find((l) => l.url === url);
                    if (found) setCampPillar(found.pillar);
                  }}
                  className="w-full px-3 py-2 rounded-xl bg-[#0E1422] border border-white/12 text-xs text-white"
                >
                  {LANDING_OPTIONS.map((opt) => (
                    <option key={opt.url} value={opt.url}>
                      {opt.label}
                    </option>
                  ))}
                </select>
              </div>

              <div>
                <label className="block text-[10px] uppercase text-white/45 mb-1">
                  Canal Principal / Presupuesto Mensual USD
                </label>
                <div className="grid grid-cols-2 gap-2">
                  <select
                    value={campChannel}
                    onChange={(e) => setCampChannel(e.target.value)}
                    className="px-3 py-2 rounded-xl bg-[#0E1422] border border-white/12 text-xs text-white"
                  >
                    <option value="OMNICHANNEL">Omnicanal 360°</option>
                    <option value="GOOGLE_ADS">Google Ads Search</option>
                    <option value="LINKEDIN">LinkedIn Orgánico</option>
                  </select>
                  <input
                    type="number"
                    min="0"
                    step="50"
                    value={campBudget}
                    onChange={(e) => setCampBudget(e.target.value)}
                    placeholder="USD/mes"
                    className="px-3 py-2 rounded-xl bg-white/[0.04] border border-white/12 text-xs text-white"
                  />
                </div>
              </div>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
              <div className="md:col-span-2">
                <label className="block text-[10px] uppercase text-white/45 mb-1">
                  Buyer Persona / Público Objetivo
                </label>
                <input
                  type="text"
                  value={campAudience}
                  onChange={(e) => setCampAudience(e.target.value)}
                  className="w-full px-3 py-2 rounded-xl bg-white/[0.04] border border-white/12 text-xs text-white"
                />
              </div>
              <div className="flex items-center justify-between gap-3">
                <label className="flex items-center gap-2 text-xs text-white/80 cursor-pointer">
                  <input
                    type="checkbox"
                    checked={genBanner}
                    onChange={(e) => setGenBanner(e.target.checked)}
                    className="rounded"
                  />
                  <span>Banner IA 1024px</span>
                </label>
                <button
                  type="submit"
                  disabled={creatingCamp}
                  className="px-4 py-2.5 rounded-xl bg-white hover:bg-sky-300 text-[#0A0E15] text-xs font-bold uppercase tracking-wider transition-colors disabled:opacity-50"
                >
                  {creatingCamp
                    ? "Generando Pack IA..."
                    : "Generar Campaña IA"}
                </button>
              </div>
            </div>
          </form>

          {/* Tabla en Vivo Google Ads API v18 si hay campañas sincronizadas */}
          {liveGadsCampaigns.length > 0 && (
            <div className="p-4 rounded-2xl bg-sky-500/[0.05] border border-sky-400/25 space-y-2.5">
              <div className="text-xs font-bold text-sky-200">
                Campañas en Vivo leídas desde Google Ads API ({gadsStatus.customer_id})
              </div>
              <div className="overflow-x-auto">
                <table className="w-full text-xs text-left">
                  <thead className="text-[10px] uppercase text-white/45 border-b border-white/10">
                    <tr>
                      <th className="py-2">Campaña</th>
                      <th>Estado</th>
                      <th className="text-right">Impresiones</th>
                      <th className="text-right">Clics</th>
                      <th className="text-right">CTR</th>
                      <th className="text-right">Inversión</th>
                      <th className="text-right">Conversiones</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-white/5">
                    {liveGadsCampaigns.map((lc) => (
                      <tr key={lc.id}>
                        <td className="py-2 font-semibold text-white">
                          {lc.name}
                        </td>
                        <td className="text-white/70">{lc.status}</td>
                        <td className="text-right">{lc.impressions}</td>
                        <td className="text-right font-bold text-sky-300">
                          {lc.clicks}
                        </td>
                        <td className="text-right">{lc.ctr_pct}%</td>
                        <td className="text-right">${lc.cost_amount}</td>
                        <td className="text-right text-emerald-300 font-bold">
                          {lc.conversions}
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </div>
          )}

          {/* Listado de Campañas Creadas */}
          <div className="space-y-3">
            {loading && campaigns.length === 0 ? (
              <div className="p-8 text-center text-xs text-white/45">
                Cargando campañas omnicanal...
              </div>
            ) : campaigns.length === 0 ? (
              <div className="p-8 rounded-2xl bg-white/[0.02] border border-white/10 text-center text-xs text-white/50">
                Aún no hay campañas en esta consola. Usa el generador superior
                para armar tu primer pack Google Ads Search + LinkedIn Dual.
              </div>
            ) : (
              campaigns.map((c) => {
                const isOpen = expandedCampId === c.id;
                const headlines = safeJsonArray(c.google_headlines_json);
                const descriptions = safeJsonArray(c.google_descriptions_json);
                const keywords = safeJsonArray(c.google_keywords_json);
                const negatives = safeJsonArray(c.google_negatives_json);
                const sitelinks = safeJsonArray(c.google_sitelinks_json);
                const bannerUrl = c.banner_filename
                  ? `/api/admin/growth_inbox.php?public_banner=${encodeURIComponent(
                      c.banner_filename
                    )}`
                  : "";

                return (
                  <div
                    key={c.id}
                    className="rounded-2xl bg-white/[0.03] border border-white/10 overflow-hidden"
                  >
                    <div
                      onClick={() =>
                        setExpandedCampId(isOpen ? null : c.id)
                      }
                      className="p-4 flex flex-wrap items-center justify-between gap-3 cursor-pointer hover:bg-white/[0.02]"
                    >
                      <div className="space-y-0.5">
                        <div className="flex items-center gap-2">
                          <span className="px-2 py-0.5 rounded-md text-[10px] font-bold bg-sky-500/20 text-sky-300">
                            {c.channel}
                          </span>
                          <span className="px-2 py-0.5 rounded-md text-[10px] font-bold bg-white/10 text-white/75">
                            {c.pillar_focus}
                          </span>
                          <span className="text-sm font-bold text-white">
                            {c.campaign_name}
                          </span>
                        </div>
                        <div className="text-[11px] text-white/50">
                          Landing: {c.landing_url || "https://keystoneadvisors.cl/"}{" "}
                          · Presupuesto ref: USD ${c.budget_usd}/mes · Estado:{" "}
                          <strong className="text-emerald-300">{c.status}</strong>
                        </div>
                      </div>

                      <div
                        className="flex flex-wrap items-center gap-2"
                        onClick={(e) => e.stopPropagation()}
                      >
                        <a
                          href={`/api/admin/growth_inbox.php?export_gads_csv=${c.id}`}
                          className="px-3 py-1.5 rounded-xl bg-emerald-500/20 hover:bg-emerald-500/30 border border-emerald-400/30 text-[11px] font-bold text-emerald-200 flex items-center gap-1.5"
                        >
                          <Download className="w-3.5 h-3.5" />
                          CSV Google Ads Editor
                        </a>
                        <button
                          type="button"
                          onClick={() => handlePushGoogleAdsDraft(c.id)}
                          disabled={busyActionId === `gads_${c.id}`}
                          className="px-3 py-1.5 rounded-xl bg-sky-500/20 hover:bg-sky-500/30 border border-sky-400/30 text-[11px] font-bold text-sky-200"
                        >
                          {busyActionId === `gads_${c.id}`
                            ? "Enviando..."
                            : "API Borrador PAUSED"}
                        </button>
                        <button
                          type="button"
                          onClick={() => handlePublishLinkedIn(c.id, "org")}
                          disabled={busyActionId === `li_org_${c.id}`}
                          className="px-3 py-1.5 rounded-xl bg-violet-500/20 hover:bg-violet-500/30 border border-violet-400/30 text-[11px] font-bold text-violet-200 flex items-center gap-1"
                        >
                          <Share2 className="w-3.5 h-3.5" />
                          Publicar Empresa
                        </button>
                        <button
                          type="button"
                          onClick={() => handleDeleteCampaign(c.id)}
                          className="p-1.5 rounded-lg text-white/40 hover:text-rose-400"
                          title="Eliminar campaña"
                        >
                          <Trash2 className="w-3.5 h-3.5" />
                        </button>
                      </div>
                    </div>

                    {isOpen && (
                      <div className="p-4 border-t border-white/10 bg-black/25 space-y-4">
                        {/* Bloque Google Ads RSA + Keywords */}
                        {headlines.length > 0 && (
                          <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
                            <div className="p-3.5 rounded-xl bg-white/[0.03] border border-white/10 space-y-2.5">
                              <div className="flex items-center justify-between">
                                <span className="text-[11px] font-bold uppercase tracking-wider text-sky-300">
                                  Titulares RSA Validados ({headlines.length})
                                </span>
                                <button
                                  type="button"
                                  onClick={() =>
                                    copyText(
                                      headlines.join("\n"),
                                      "Titulares Google Ads"
                                    )
                                  }
                                  className="text-[10.5px] text-sky-300 hover:underline flex items-center gap-1"
                                >
                                  <Copy className="w-3 h-3" /> Copiar todos
                                </button>
                              </div>
                              <div className="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                                {headlines.map((h, idx) => (
                                  <div
                                    key={idx}
                                    className="px-2.5 py-1.5 rounded-lg bg-black/40 border border-white/10 flex items-center justify-between text-xs text-white/90"
                                  >
                                    <span className="truncate">{h}</span>
                                    <span className="text-[10px] text-emerald-400/80 ml-2 shrink-0">
                                      {h.length}/30
                                    </span>
                                  </div>
                                ))}
                              </div>

                              <div className="pt-2 space-y-1.5">
                                <div className="flex items-center justify-between">
                                  <span className="text-[11px] font-bold uppercase tracking-wider text-sky-300">
                                    Descripciones RSA (≤90 caract.)
                                  </span>
                                  <button
                                    type="button"
                                    onClick={() =>
                                      copyText(
                                        descriptions.join("\n"),
                                        "Descripciones Google Ads"
                                      )
                                    }
                                    className="text-[10.5px] text-sky-300 hover:underline flex items-center gap-1"
                                  >
                                    <Copy className="w-3 h-3" /> Copiar
                                  </button>
                                </div>
                                {descriptions.map((d, idx) => (
                                  <div
                                    key={idx}
                                    className="px-2.5 py-1.5 rounded-lg bg-black/40 border border-white/10 flex items-center justify-between text-xs text-white/80"
                                  >
                                    <span>{d}</span>
                                    <span className="text-[10px] text-emerald-400/80 ml-2 shrink-0">
                                      {d.length}/90
                                    </span>
                                  </div>
                                ))}
                              </div>
                            </div>

                            <div className="p-3.5 rounded-xl bg-white/[0.03] border border-white/10 space-y-3">
                              <div>
                                <div className="flex items-center justify-between mb-1.5">
                                  <span className="text-[11px] font-bold uppercase tracking-wider text-emerald-300">
                                    Keywords Alta Intención B2B
                                  </span>
                                  <button
                                    type="button"
                                    onClick={() =>
                                      copyText(
                                        keywords.join("\n"),
                                        "Keywords B2B"
                                      )
                                    }
                                    className="text-[10.5px] text-emerald-300 hover:underline"
                                  >
                                    Copiar Keywords
                                  </button>
                                </div>
                                <div className="flex flex-wrap gap-1.5">
                                  {keywords.map((kw, i) => (
                                    <span
                                      key={i}
                                      className="px-2 py-1 rounded-md bg-emerald-500/10 border border-emerald-400/25 text-[11px] font-mono text-emerald-200"
                                    >
                                      {kw}
                                    </span>
                                  ))}
                                </div>
                              </div>

                              <div>
                                <div className="flex items-center justify-between mb-1.5">
                                  <span className="text-[11px] font-bold uppercase tracking-wider text-rose-300">
                                    Palabras Negativas Anti-Desperdicio
                                  </span>
                                  <button
                                    type="button"
                                    onClick={() =>
                                      copyText(
                                        negatives.join("\n"),
                                        "Negativas B2B"
                                      )
                                    }
                                    className="text-[10.5px] text-rose-300 hover:underline"
                                  >
                                    Copiar Negativas
                                  </button>
                                </div>
                                <div className="flex flex-wrap gap-1">
                                  {negatives.map((ng, i) => (
                                    <span
                                      key={i}
                                      className="px-2 py-0.5 rounded bg-rose-500/10 border border-rose-400/20 text-[10.5px] font-mono text-rose-200"
                                    >
                                      -{ng}
                                    </span>
                                  ))}
                                </div>
                              </div>

                              {sitelinks.length > 0 && (
                                <div>
                                  <span className="block text-[10.5px] font-bold uppercase text-white/45 mb-1">
                                    Extensiones Sitelinks Sugeridas
                                  </span>
                                  <div className="flex flex-wrap gap-1.5">
                                    {sitelinks.map((sl, i) => (
                                      <span
                                        key={i}
                                        className="px-2 py-0.5 rounded bg-white/10 text-[11px] text-white/80"
                                      >
                                        {sl}
                                      </span>
                                    ))}
                                  </div>
                                </div>
                              )}

                              {c.utm_url && (
                                <div className="pt-1">
                                  <span className="block text-[10px] uppercase text-white/45 mb-1">
                                    URL con Tracking UTM Automático
                                  </span>
                                  <div className="flex items-center gap-2">
                                    <input
                                      type="text"
                                      readOnly
                                      value={c.utm_url}
                                      className="w-full px-2.5 py-1.5 rounded-lg bg-black/50 border border-white/10 text-[11px] font-mono text-sky-300"
                                    />
                                    <button
                                      type="button"
                                      onClick={() =>
                                        copyText(c.utm_url || "", "URL UTM")
                                      }
                                      className="px-2.5 py-1.5 rounded-lg bg-white/10 text-[11px] text-white"
                                    >
                                      Copiar
                                    </button>
                                  </div>
                                </div>
                              )}
                            </div>
                          </div>
                        )}

                        {/* Bloque LinkedIn Dual + YouTube + Banner FLUX.1 */}
                        <div className="grid grid-cols-1 lg:grid-cols-3 gap-4">
                          <div className="p-3.5 rounded-xl bg-white/[0.03] border border-white/10 space-y-2">
                            <div className="flex items-center justify-between">
                              <span className="text-[11px] font-bold uppercase text-violet-300">
                                LinkedIn Página Empresa
                              </span>
                              <button
                                type="button"
                                onClick={() =>
                                  copyText(
                                    `${c.ai_copy_headline}\n\n${c.ai_copy_body}`,
                                    "Post LinkedIn Empresa"
                                  )
                                }
                                className="text-[10.5px] text-violet-300 hover:underline"
                              >
                                Copiar
                              </button>
                            </div>
                            <div className="text-xs font-bold text-white">
                              {c.ai_copy_headline}
                            </div>
                            <p className="text-xs text-white/75 whitespace-pre-line leading-relaxed max-h-44 overflow-y-auto">
                              {c.ai_copy_body}
                            </p>
                            {c.published_url && (
                              <a
                                href={c.published_url}
                                target="_blank"
                                rel="noreferrer"
                                className="inline-flex items-center gap-1 text-[11px] text-emerald-300 underline"
                              >
                                Ver publicación en vivo{" "}
                                <ExternalLink className="w-3 h-3" />
                              </a>
                            )}
                          </div>

                          <div className="p-3.5 rounded-xl bg-white/[0.03] border border-white/10 space-y-2">
                            <div className="flex items-center justify-between">
                              <span className="text-[11px] font-bold uppercase text-amber-300 flex items-center gap-1">
                                <UserCheck className="w-3.5 h-3.5" />
                                Perfil Personal Fundador (5x Alcance)
                              </span>
                              <div className="flex items-center gap-2">
                                <button
                                  type="button"
                                  onClick={() =>
                                    copyText(
                                      c.founder_linkedin_copy || c.ai_copy_body,
                                      "Post Perfil Fundador"
                                    )
                                  }
                                  className="text-[10.5px] text-amber-300 hover:underline"
                                >
                                  Copiar
                                </button>
                                <button
                                  type="button"
                                  onClick={() =>
                                    handlePublishLinkedIn(c.id, "founder")
                                  }
                                  disabled={busyActionId === `li_founder_${c.id}`}
                                  className="px-2 py-0.5 rounded bg-amber-500/20 text-[10px] font-bold text-amber-200"
                                >
                                  Publicar Perfil
                                </button>
                              </div>
                            </div>
                            <p className="text-xs text-white/75 whitespace-pre-line leading-relaxed max-h-36 overflow-y-auto">
                              {c.founder_linkedin_copy ||
                                "Versión ejecutiva en primera persona lista para perfil de socio."}
                            </p>

                            {c.video_script_json && (
                              <div className="pt-2 border-t border-white/10">
                                <div className="text-[10.5px] font-bold uppercase text-sky-300 flex items-center gap-1 mb-1">
                                  <Video className="w-3 h-3" /> Guion Micro-Demo
                                  YouTube (3 min)
                                </div>
                                <p className="text-[11px] text-white/65 whitespace-pre-line max-h-24 overflow-y-auto">
                                  {c.video_script_json}
                                </p>
                              </div>
                            )}
                          </div>

                          <div className="p-3.5 rounded-xl bg-white/[0.03] border border-white/10 space-y-2.5 flex flex-col justify-between">
                            <div>
                              <span className="text-[11px] font-bold uppercase text-emerald-300 flex items-center gap-1 mb-2">
                                <ImageIcon className="w-3.5 h-3.5" /> Banner
                                Creativo 1024x1024 (PMax / LinkedIn)
                              </span>
                              {bannerUrl ? (
                                <div className="space-y-2">
                                  {/* eslint-disable-next-line @next/next/no-img-element */}
                                  <img
                                    src={bannerUrl}
                                    alt={c.campaign_name}
                                    className="w-full h-56 object-contain bg-[#06090F] rounded-xl border border-white/15"
                                  />
                                  <a
                                    href={bannerUrl}
                                    download={c.banner_filename}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="inline-flex items-center gap-1 text-[11px] text-sky-300 hover:underline"
                                  >
                                    <Download className="w-3 h-3" /> Descargar
                                    alta resolución
                                  </a>
                                </div>
                              ) : (
                                <div className="h-32 rounded-xl bg-black/40 border border-dashed border-white/15 flex items-center justify-center text-xs text-white/40">
                                  Sin banner generado aún
                                </div>
                              )}
                            </div>

                            <div className="space-y-1.5">
                              <input
                                type="text"
                                value={bannerStyleHint}
                                onChange={(e) =>
                                  setBannerStyleHint(e.target.value)
                                }
                                placeholder="Indicación visual opcional..."
                                className="w-full px-2.5 py-1.5 rounded-lg bg-black/40 border border-white/10 text-[11px] text-white"
                              />
                              <select
                                value={bannerLogoMode}
                                onChange={(e) =>
                                  setBannerLogoMode(
                                    e.target.value as "keystone" | "custom" | "none"
                                  )
                                }
                                className="w-full px-2.5 py-1.5 rounded-lg bg-black/40 border border-white/10 text-[11px] text-white"
                              >
                                <option value="keystone">Logo Keystone (Oficial)</option>
                                <option value="custom">Subir Logo Personalizado</option>
                                <option value="none">Sin Logo</option>
                              </select>
                              {bannerLogoMode === "custom" && (
                                <input
                                  type="file"
                                  accept="image/png,image/jpeg,image/webp"
                                  onChange={(e) => {
                                    const file = e.target.files?.[0];
                                    if (!file) return;
                                    const reader = new FileReader();
                                    reader.onload = () => {
                                      if (typeof reader.result === "string") {
                                        setCustomLogoData(reader.result);
                                      }
                                    };
                                    reader.readAsDataURL(file);
                                  }}
                                  className="w-full text-[10px] text-slate-300 file:mr-2 file:py-1 file:px-2 file:rounded file:border-0 file:bg-white/10 file:text-white"
                                />
                              )}
                              <button
                                type="button"
                                onClick={() => handleRegenBanner(c.id)}
                                disabled={busyActionId === `banner_${c.id}`}
                                className="w-full py-1.5 rounded-lg bg-white/10 hover:bg-white/15 text-[11px] font-semibold text-white"
                              >
                                {busyActionId === `banner_${c.id}`
                                  ? "Renderizando FLUX.1..."
                                  : bannerUrl
                                  ? "Regenerar Banner IA"
                                  : "Generar Banner FLUX.1"}
                              </button>
                            </div>
                          </div>
                        </div>
                      </div>
                    )}
                  </div>
                );
              })
            )}
          </div>
        </div>
      )}

      {/* SUB-TAB 2: PROSPECCIÓN B2B & CABALLO DE TROYA DNS (CARTERA 213) */}
      {subTab === "outbound" && (
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-5">
          {/* Columna Izquierda: Cartera de 213 Ejecutivos */}
          <div className="lg:col-span-7 space-y-3">
            <div className="p-4 rounded-2xl bg-white/[0.03] border border-white/10 space-y-3">
              <div className="flex flex-wrap items-center justify-between gap-2">
                <div>
                  <h3 className="text-sm font-bold text-white">
                    Directorio de Prospección Ejecutiva B2B ({prospects.length})
                  </h3>
                  <p className="text-[11px] text-white/50">
                    Selecciona un ejecutivo o pulsa{" "}
                    <strong className="text-sky-300">Auditar DNS</strong> para
                    armar un correo personalizado con el riesgo real de su
                    dominio.
                  </p>
                </div>
                <button
                  type="button"
                  onClick={() => setShowBulkModal(!showBulkModal)}
                  className="px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/15 text-xs font-semibold text-white flex items-center gap-1.5"
                >
                  <Upload className="w-3.5 h-3.5" />
                  Cargar Lote CSV
                </button>
              </div>

              {showBulkModal && (
                <form
                  onSubmit={handleBulkImport}
                  className="p-3.5 rounded-xl bg-black/40 border border-sky-400/30 space-y-2.5"
                >
                  <div className="text-xs font-bold text-sky-300">
                    Importación Rápida de Prospectos (Nombre, Correo, Empresa,
                    Cargo)
                  </div>
                  <div className="grid grid-cols-2 gap-2">
                    <input
                      type="text"
                      value={bulkService}
                      onChange={(e) => setBulkService(e.target.value)}
                      placeholder="Servicio objetivo"
                      className="px-2.5 py-1.5 rounded-lg bg-white/[0.05] border border-white/10 text-xs text-white"
                    />
                    <input
                      type="text"
                      value={bulkCountry}
                      onChange={(e) => setBulkCountry(e.target.value)}
                      placeholder="País"
                      className="px-2.5 py-1.5 rounded-lg bg-white/[0.05] border border-white/10 text-xs text-white"
                    />
                  </div>
                  <textarea
                    rows={4}
                    value={bulkLines}
                    onChange={(e) => setBulkLines(e.target.value)}
                    placeholder="Juan Pérez, jperez@empresa.cl, Banco Ejemplo, Gerente TI"
                    className="w-full px-2.5 py-2 rounded-lg bg-white/[0.05] border border-white/10 text-xs text-white font-mono"
                  />
                  <div className="flex justify-end gap-2">
                    <button
                      type="button"
                      onClick={() => setShowBulkModal(false)}
                      className="px-3 py-1 rounded-lg text-xs text-white/60"
                    >
                      Cancelar
                    </button>
                    <button
                      type="submit"
                      disabled={importingBulk}
                      className="px-3 py-1.5 rounded-lg bg-sky-400 text-[#0A0E15] text-xs font-bold"
                    >
                      {importingBulk ? "Importando..." : "Importar sin Duplicar"}
                    </button>
                  </div>
                </form>
              )}

              {/* Filtros */}
              <div className="grid grid-cols-1 sm:grid-cols-3 gap-2">
                <div className="flex flex-wrap items-center gap-1 bg-black/30 p-1 rounded-xl border border-white/10">
                  {[
                    { id: "INBOUND", label: `Inbound Web (${inboundCount})` },
                    { id: "NUEVO", label: `Por Contactar (${uncontactedCount})` },
                    { id: "CONTACTED", label: "En Seguimiento" },
                    { id: "ALL", label: "Todos" },
                  ].map((f) => (
                    <button
                      key={f.id}
                      type="button"
                      onClick={() =>
                        setProspectFilterStatus(
                          f.id as "ALL" | "INBOUND" | "NUEVO" | "CONTACTED"
                        )
                      }
                      className={`flex-1 py-1 px-1.5 rounded-lg text-[10px] font-bold whitespace-nowrap ${
                        prospectFilterStatus === f.id
                          ? "bg-white text-[#0A0E15]"
                          : "text-white/60"
                      }`}
                    >
                      {f.label}
                    </button>
                  ))}
                </div>

                <select
                  value={prospectCountry}
                  onChange={(e) => setProspectCountry(e.target.value)}
                  className="px-2.5 py-1.5 rounded-xl bg-[#0E1422] border border-white/10 text-xs text-white"
                >
                  <option value="ALL">Todos los países</option>
                  <option value="Chile">Chile</option>
                  <option value="República Dominicana">
                    República Dominicana
                  </option>
                </select>

                <div className="relative">
                  <Search className="w-3.5 h-3.5 text-white/40 absolute left-2.5 top-2.5" />
                  <input
                    type="text"
                    value={prospectSearch}
                    onChange={(e) => setProspectSearch(e.target.value)}
                    placeholder="Buscar empresa, ejecutivo o servicio..."
                    className="w-full pl-8 pr-2.5 py-1.5 rounded-xl bg-white/[0.04] border border-white/10 text-xs text-white"
                  />
                </div>
              </div>

              {/* Lista de Prospectos */}
              <div className="max-h-[460px] overflow-y-auto divide-y divide-white/10">
                {filteredProspects.length === 0 ? (
                  <div className="py-10 text-center text-xs text-white/45">
                    No hay prospectos con este filtro. Si aún no sincronizas la
                    base histórica en este ambiente, usa el botón de migración
                    en Gobierno & Accesos.
                  </div>
                ) : (
                  filteredProspects.map((p) => {
                    const isSel = selectedProspect?.id === p.id;
                    return (
                      <div
                        key={p.id}
                        className={`py-2.5 px-2 flex flex-wrap items-center justify-between gap-2 rounded-xl transition-colors ${
                          isSel ? "bg-sky-500/10" : "hover:bg-white/[0.02]"
                        }`}
                      >
                        <div className="min-w-0 flex-1">
                          <div className="flex items-center gap-2">
                            <span className="text-xs font-bold text-white truncate">
                              {p.contact_name || p.email}
                            </span>
                            {p.company && (
                              <span className="px-2 py-0.5 rounded bg-white/10 text-[10px] font-semibold text-sky-200">
                                {p.company}
                              </span>
                            )}
                            <span
                              className={`px-1.5 py-0.5 rounded text-[9.5px] font-bold ${
                                p.status === "NUEVO"
                                  ? "bg-amber-500/20 text-amber-300"
                                  : "bg-emerald-500/20 text-emerald-300"
                              }`}
                            >
                              {p.status === "NUEVO"
                                ? "POR CONTACTAR"
                                : p.status}
                            </span>
                          </div>
                          <div className="text-[11px] text-white/55 truncate">
                            {p.role_title ? `${p.role_title} · ` : ""}
                            {p.email} · {p.service_name} ({p.country})
                          </div>
                          {(p.scan_summary || p.bec_score != null) && (
                            <div className="text-[10.5px] text-amber-300 mt-0.5">
                               DNS:{" "}
                              {p.scan_summary ||
                                `Score ${p.bec_score}/100 (${p.dmarc_label})`}
                            </div>
                          )}
                        </div>

                        <div className="flex items-center gap-1.5 shrink-0">
                          <button
                            type="button"
                            onClick={() => handleTrojanScanProspect(p)}
                            disabled={scanningDomainId === p.id}
                            className="px-2.5 py-1.5 rounded-lg bg-sky-500/15 hover:bg-sky-500/25 border border-sky-400/30 text-[10.5px] font-bold text-sky-200 flex items-center gap-1"
                            title="Escanea pasivamente DMARC/SPF de su empresa y redacta hallazgo personalizado"
                          >
                            <Radar
                              className={`w-3 h-3 ${
                                scanningDomainId === p.id ? "animate-spin" : ""
                              }`}
                            />
                            Auditar DNS
                          </button>
                          <button
                            type="button"
                            onClick={() => handleSelectAndPrepareProspect(p)}
                            className="px-2.5 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-[10.5px] font-semibold text-white"
                          >
                            Redactar
                          </button>
                        </div>
                      </div>
                    );
                  })
                )}
              </div>
            </div>
          </div>

          {/* Columna Derecha: Compositor Outbound con Tracking + Bitácora */}
          <div className="lg:col-span-5 space-y-4">
            <form
              onSubmit={handleSendOutbound}
              className="p-4 rounded-2xl bg-white/[0.03] border border-white/10 space-y-3"
            >
              <div className="text-xs font-bold uppercase tracking-wider text-emerald-300 flex items-center justify-between">
                <span>Despachador Ejecutivo con Pixel & CTA Trackeado</span>
                {selectedProspect && (
                  <span className="text-[10px] font-mono text-white/60">
                    {selectedProspect.order_ref}
                  </span>
                )}
              </div>

              <div className="grid grid-cols-2 gap-2">
                <input
                  type="text"
                  value={outName}
                  onChange={(e) => setOutName(e.target.value)}
                  placeholder="Nombre destinatario"
                  className="px-3 py-2 rounded-xl bg-white/[0.04] border border-white/12 text-xs text-white"
                />
                <input
                  type="email"
                  required
                  value={outEmail}
                  onChange={(e) => setOutEmail(e.target.value)}
                  placeholder="correo@empresa.cl"
                  className="px-3 py-2 rounded-xl bg-white/[0.04] border border-white/12 text-xs text-white"
                />
              </div>

              <input
                type="text"
                required
                value={outSubject}
                onChange={(e) => setOutSubject(e.target.value)}
                placeholder="Asunto ejecutivo personalizado"
                className="w-full px-3 py-2 rounded-xl bg-white/[0.04] border border-white/12 text-xs text-white"
              />

              <textarea
                rows={7}
                required
                value={outBody}
                onChange={(e) => setOutBody(e.target.value)}
                placeholder="Selecciona un prospecto a la izquierda o pulsa 'Auditar DNS' para pre-cargar el hallazgo..."
                className="w-full px-3 py-2 rounded-xl bg-white/[0.04] border border-white/12 text-xs text-white leading-relaxed"
              />

              {/* Bloque Adjunto Dosier PDF BEC + Envío WhatsApp PDF 1-Clic (SOL-0426) */}
              <div className="p-3 rounded-xl bg-emerald-500/[0.07] border border-emerald-400/30 space-y-2.5">
                <label className="flex items-center gap-2 cursor-pointer text-xs font-semibold text-emerald-200">
                  <input
                    type="checkbox"
                    checked={outAttachBecPdf}
                    onChange={(e) => setOutAttachBecPdf(e.target.checked)}
                    className="rounded border-emerald-400/50 bg-black/50 text-emerald-400"
                  />
                  <span>
                    Adjuntar Dosier Pericial BEC en PDF (
                    <code>Dosier_BEC_{outBecDomain || "dominio"}.pdf</code>)
                  </span>
                </label>

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-2">
                  <div>
                    <span className="block text-[10px] uppercase text-white/50 mb-1">
                      Dominio Corporativo a Auditar
                    </span>
                    <input
                      type="text"
                      list="ks-growth-known-domains"
                      value={outBecDomain}
                      onChange={(e) => setOutBecDomain(e.target.value)}
                      placeholder="Ej: inmotion.com.do, falp.org..."
                      className="w-full px-2.5 py-1.5 rounded-lg bg-[#080B11] border border-emerald-400/30 text-xs font-mono text-white"
                    />
                  </div>
                  <div>
                    <span className="block text-[10px] uppercase text-white/50 mb-1">
                      WhatsApp Destino (opcional PDF)
                    </span>
                    <input
                      type="text"
                      value={outPhone}
                      onChange={(e) => setOutPhone(e.target.value)}
                      placeholder="+52555... / +569..."
                      className="w-full px-2.5 py-1.5 rounded-lg bg-[#080B11] border border-white/15 text-xs font-mono text-white"
                    />
                  </div>
                </div>
              </div>

              <datalist id="ks-growth-known-domains">
                {knownDomains.map((kd) => (
                  <option key={kd.domain} value={kd.domain}>
                    {kd.company ? `${kd.company} (${kd.domain})` : kd.domain}
                  </option>
                ))}
              </datalist>

              <div className="space-y-2">
                <button
                  type="submit"
                  disabled={sendingOutbound}
                  className="w-full py-2.5 rounded-xl bg-emerald-400 hover:bg-emerald-300 text-[#0A0E15] text-xs font-bold uppercase tracking-wider flex items-center justify-center gap-2 disabled:opacity-50"
                >
                  <Send className="w-3.5 h-3.5" />
                  {sendingOutbound
                    ? "Despachando vía Titan SMTP..."
                    : outAttachBecPdf
                    ? "Enviar Correo + Dosier PDF BEC Adjunto"
                    : "Enviar Correo con Telemetría y Marcar Contactado"}
                </button>

                <button
                  type="button"
                  disabled={sendingWaBec}
                  onClick={handleSendWhatsAppBecPdf}
                  className="w-full py-2 rounded-xl bg-sky-400/20 hover:bg-sky-300 text-sky-200 hover:text-[#0A0E15] border border-sky-400/35 text-xs font-bold flex items-center justify-center gap-1.5 transition-colors disabled:opacity-50"
                >
                  <MessageCircle className="w-3.5 h-3.5" />
                  {sendingWaBec
                    ? "Generando y enviando PDF por WhatsApp..."
                    : "Enviar Dosier BEC en PDF por WhatsApp (1-Clic)"}
                </button>
              </div>
            </form>

            {/* Bitácora de Aperturas y Clics */}
            <div className="p-4 rounded-2xl bg-white/[0.03] border border-white/10 space-y-2.5">
              <div className="text-xs font-bold text-white">
                 Telemetría en Tiempo Real de Envíos Outbound ({outboundLogs.length})
              </div>
              <div className="max-h-56 overflow-y-auto divide-y divide-white/10 text-xs">
                {outboundLogs.length === 0 ? (
                  <div className="py-4 text-white/40 text-center">
                    Sin despachos outbound registrados aún.
                  </div>
                ) : (
                  outboundLogs.map((o) => (
                    <div
                      key={o.id}
                      className="py-2 flex items-center justify-between gap-2"
                    >
                      <div className="min-w-0">
                        <div className="font-semibold text-white truncate">
                          {o.recipient_name} ({o.recipient_email})
                        </div>
                        <div className="text-[11px] text-white/50 truncate">
                          {o.subject}
                        </div>
                      </div>
                      <div className="flex items-center gap-1.5 shrink-0">
                        <span
                          className={`px-2 py-0.5 rounded text-[10px] font-bold ${
                            o.opened_at
                              ? "bg-emerald-500/20 text-emerald-300"
                              : "bg-white/10 text-white/50"
                          }`}
                        >
                          {o.opened_at ? "ABIERTO" : "ENVIADO"}
                        </span>
                        {o.clicked_at && (
                          <span className="px-2 py-0.5 rounded text-[10px] font-bold bg-sky-500/25 text-sky-200">
                            CLIC CTA
                          </span>
                        )}
                      </div>
                    </div>
                  ))
                )}
              </div>
            </div>
          </div>
        </div>
      )}

      {/* SUB-TAB 3: BANDEJA ESPEJO IMAP */}
      {subTab === "imap" && (
        <div className="p-5 rounded-2xl bg-white/[0.03] border border-white/10 space-y-4">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <div>
              <h3 className="text-sm font-bold text-white">
                Bandeja Espejo IMAP ({imapMailbox} · {imapHost})
              </h3>
              <p className="text-xs text-white/55">
                Cruza automáticamente las respuestas entrantes con los 213
                prospectos y oportunidades del Pipeline, promoviéndolos a
                Reunión Ejecutiva.
              </p>
            </div>
            <div className="flex items-center gap-2">
              <button
                type="button"
                onClick={handleSyncImap}
                disabled={imapSyncing}
                className="px-4 py-2 rounded-xl bg-white text-[#0A0E15] text-xs font-bold flex items-center gap-1.5"
              >
                <RefreshCw
                  className={`w-3.5 h-3.5 ${imapSyncing ? "animate-spin" : ""}`}
                />
                {imapSyncing ? "Sincronizando..." : "Sincronizar Casilla Ahora"}
              </button>
              {replies.length > 0 && (
                <button
                  type="button"
                  onClick={handleClearImap}
                  className="px-3 py-2 rounded-xl bg-white/10 text-xs text-white/75"
                >
                  Limpiar Vista
                </button>
              )}
            </div>
          </div>

          <div className="divide-y divide-white/10">
            {replies.length === 0 ? (
              <div className="py-10 text-center text-xs text-white/45">
                Sin respuestas sincronizadas en bandeja local. Pulsa
                &ldquo;Sincronizar Casilla Ahora&rdquo; para consultar Titan
                Mail.
              </div>
            ) : (
              replies.map((r) => (
                <div key={r.id} className="py-3 space-y-1">
                  <div className="flex items-center justify-between gap-2">
                    <div className="text-xs font-bold text-white">
                      {r.sender_name}{" "}
                      <span className="text-white/50 font-normal">
                        &lt;{r.sender_email}&gt;
                      </span>
                      {r.linked_lead_ref && (
                        <span className="ml-2 px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 text-[10px]">
                          Lead Vinculado: {r.linked_lead_ref}
                        </span>
                      )}
                    </div>
                    <div className="flex items-center gap-2">
                      <button
                        type="button"
                        onClick={() => {
                          const domPart = r.sender_email.includes("@")
                            ? r.sender_email.split("@")[1].toLowerCase()
                            : "";
                          const isGen = [
                            "gmail.com",
                            "hotmail.com",
                            "outlook.com",
                            "yahoo.com",
                            "icloud.com",
                          ].includes(domPart);
                          const matched = prospects.find(
                            (p) =>
                              p.email.toLowerCase() ===
                              r.sender_email.toLowerCase()
                          );
                          setSelectedProspect(matched || null);
                          setOutEmail(r.sender_email);
                          setOutName(r.sender_name || "Ejecutivo");
                          setOutPhone(matched?.phone || "");
                          setOutBecDomain(
                            matched?.suggested_corp_domain ||
                              (!isGen ? domPart : "")
                          );
                          setOutAttachBecPdf(true);
                          setOutSubject(
                            `Dosier Ejecutivo Anti-BEC & Autenticación DNS · ${
                              matched?.company || (!isGen ? domPart : "Keystone Advisors")
                            }`
                          );
                          setOutBody(
                            `Hola ${
                              (r.sender_name || "").split(" ")[0] || "Estimado(a)"
                            },\n\nGracias por tu mensaje. Te comparto adjunto en PDF el Dosier Ejecutivo de Exposición Anti-BEC y Autenticación DNS de tu dominio corporativo, evaluado de forma 100% pasiva y confidencial.\n\nQuedo atento por si revisamos los hallazgos 15 minutos esta semana.`
                          );
                          setSubTab("outbound");
                        }}
                        className="px-2.5 py-1 rounded-lg bg-emerald-500/20 hover:bg-emerald-300 text-emerald-200 hover:text-[#0A0E15] border border-emerald-400/30 text-[10.5px] font-bold transition-colors flex items-center gap-1"
                      >
                        <FileDown className="w-3 h-3" />
                        <span>Enviar Informe BEC</span>
                      </button>
                      <span className="text-[11px] text-white/45">
                        {formatChileTime(r.received_at)}
                      </span>
                    </div>
                  </div>
                  <div className="text-xs font-semibold text-sky-200">
                    {r.subject}
                  </div>
                  <p className="text-xs text-white/65">{r.snippet}</p>
                </div>
              ))
            )}
          </div>
        </div>
      )}

      {/* SUB-TAB 4: CONVERSIONES GCLID & OFFLINE GOOGLE ADS */}
      {subTab === "attribution" && (
        <div className="p-5 rounded-2xl bg-white/[0.03] border border-white/10 space-y-4">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <div>
              <h3 className="text-sm font-bold text-white">
                Atribución Pagada (GCLID / LinkedIn / UTM) & Conversiones
                Offline
              </h3>
              <p className="text-xs text-white/55">
                Retiene durante 90 días el identificador de clic publicitario y
                exporta la planilla oficial de Google Ads para entrenar la puja
                con negocios reales.
              </p>
            </div>
            <a
              href="/api/admin/growth_inbox.php?export_offline_conversions=1"
              className="px-4 py-2 rounded-xl bg-emerald-400 text-[#0A0E15] text-xs font-bold flex items-center gap-1.5"
            >
              <Download className="w-3.5 h-3.5" />
              Exportar CSV Conversiones Offline Google Ads
            </a>
          </div>

          <div className="overflow-x-auto">
            <table className="w-full text-xs text-left">
              <thead className="text-[10px] uppercase text-white/45 border-b border-white/10">
                <tr>
                  <th className="py-2">Ref / Fecha</th>
                  <th>Contacto / Empresa</th>
                  <th>Servicio</th>
                  <th>Atribución / Click ID</th>
                  <th>Estado Pipeline</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-white/10">
                {attributedLeads.length === 0 ? (
                  <tr>
                    <td
                      colSpan={5}
                      className="py-8 text-center text-white/45"
                    >
                      Aún no se han recibido conversiones con parámetros{" "}
                      <code>gclid</code> o <code>utm_campaign</code>. El sensor
                      de 90 días ya está activo en todas las landings v2.
                    </td>
                  </tr>
                ) : (
                  attributedLeads.map((al) => (
                    <tr key={al.id}>
                      <td className="py-2.5 font-mono text-white/80">
                        {al.order_ref}
                        <div className="text-[10px] text-white/45">
                          {formatChileTime(al.created_at)}
                        </div>
                      </td>
                      <td>
                        <div className="font-semibold text-white">
                          {al.email}
                        </div>
                        <div className="text-[11px] text-white/50">
                          {al.company || al.domain}
                        </div>
                      </td>
                      <td className="text-white/80">{al.service_name}</td>
                      <td>
                        {al.gclid && (
                          <span className="px-2 py-0.5 rounded bg-sky-500/20 text-sky-300 font-mono text-[10.5px] mr-1">
                            gclid:{al.gclid.slice(0, 12)}...
                          </span>
                        )}
                        {al.utm_source && (
                          <span className="px-2 py-0.5 rounded bg-white/10 text-white/75 text-[10.5px]">
                            {al.utm_source} / {al.utm_campaign || "direct"}
                          </span>
                        )}
                      </td>
                      <td>
                        <span className="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 text-[10.5px] font-bold">
                          {al.status}
                        </span>
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        </div>
      )}
    </div>
  );
}
