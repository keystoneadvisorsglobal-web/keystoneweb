"use client";

import React, { useState, useEffect, useCallback } from "react";
import {
  Mail,
  Code2,
  Eye,
  Send,
  Play,
  Pause,
  RefreshCw,
  Save,
  RotateCcw,
  CheckCircle2,
  Users,
  Sparkles,
  ExternalLink,
  ShieldCheck,
  Plus,
  Trash2,
} from "lucide-react";
import { formatChileTime } from "@/utils/chileTime";

interface TouchTemplate {
  label: string;
  landing_slug?: string;
  subject: string;
  body: string;
  cta_text: string;
}

interface ClientDomainRule {
  domain: string;
  client_name: string;
  excluded_pillars: string[];
  mode: "CROSS_SELL_CLIENT" | "BLOCK_ALL";
  note?: string;
}

interface CadenceConfig {
  autopilot_enabled: boolean;
  sender_email: string;
  sender_name: string;
  daily_limit: number;
  min_jitter_minutes?: number;
  max_jitter_minutes?: number;
  domain_cooldown_hours?: number;
  delay_touch2_days: number;
  delay_touch3_days: number;
  include_pixel: boolean;
  active_style: "executive_letter" | "sapphire_briefing";
  html_wrappers: {
    executive_letter: string;
    sapphire_briefing: string;
  };
  touches: Record<string, TouchTemplate>;
  cross_sell_touches?: Record<string, TouchTemplate>;
  client_domain_rules?: ClientDomainRule[];
}

interface CadenceRuntimeState {
  last_sent_at?: string | null;
  last_recipient?: string | null;
  next_global_send_at?: number;
  next_global_send_clt?: string | null;
  last_cron_run?: {
    executed_at?: string;
    actor?: string;
    cadence_sent?: number;
  } | null;
}

interface CadenceStats {
  total_b2b: number;
  valid_email_count: number;
  missing_email_count: number;
  pending_enroll_count?: number;
  active_queue: number;
  touch1_sent: number;
  touch2_sent: number;
  touch3_sent: number;
  opened_or_clicked: number;
  stopped_replies: number;
  sent_today: number;
}

interface CadenceProspect {
  id: number;
  order_ref: string;
  contact_name: string;
  email: string;
  domain: string;
  company: string;
  role_title: string;
  country: string;
  pillar: string;
  service_name: string;
  status: string;
  cadence_status: string;
  cadence_step: number;
  last_touch_at?: string | null;
  next_touch_at?: string | null;
  latest_bec_score?: number | null;
  latest_dmarc?: string | null;
}

interface RecentDispatch {
  id: number;
  lead_id: number;
  recipient_email: string;
  recipient_name: string;
  subject: string;
  status: string;
  touch_step: number;
  sender_email: string;
  opened_at?: string | null;
  clicked_at?: string | null;
  replied_at?: string | null;
  created_at: string;
  rendered_html?: string;
}

interface PreviewResult {
  touch_step: number;
  style: string;
  sender_email: string;
  sender_name: string;
  subject: string;
  body_text: string;
  cta_url: string;
  landing_slug: string;
  is_existing_client?: boolean;
  client_rule_mode?: string | null;
  client_rule_note?: string | null;
  html: string;
}

interface Props {
  csrfToken: string;
  notify: (msg: string) => void;
  onRefreshGlobalData?: () => void;
}

export default function EmailCadenceStudio({
  csrfToken,
  notify,
  onRefreshGlobalData,
}: Props) {
  const [loading, setLoading] = useState<boolean>(true);
  const [busy, setBusy] = useState<boolean>(false);
  const [config, setConfig] = useState<CadenceConfig | null>(null);
  const [stats, setStats] = useState<CadenceStats | null>(null);
  const [runtimeState, setRuntimeState] = useState<CadenceRuntimeState | null>(
    null
  );
  const [prospects, setProspects] = useState<CadenceProspect[]>([]);
  const [dispatches, setDispatches] = useState<RecentDispatch[]>([]);

  const [selectedLeadId, setSelectedLeadId] = useState<number>(0);
  const [selectedTouch, setSelectedTouch] = useState<number>(1);
  const [viewMode, setViewMode] = useState<"visual" | "html" | "template">(
    "visual"
  );
  const [preview, setPreview] = useState<PreviewResult | null>(null);
  const [testEmailTo, setTestEmailTo] = useState<string>(
    "contacto@keystoneadvisors.cl"
  );
  const [inspectDispatchHtml, setInspectDispatchHtml] = useState<
    RecentDispatch | null
  >(null);
  const [enrichEmailMap, setEnrichEmailMap] = useState<Record<number, string>>(
    {}
  );
  const [newRuleDomain, setNewRuleDomain] = useState<string>("");
  const [newRuleName, setNewRuleName] = useState<string>("");
  const [newRuleExcluded, setNewRuleExcluded] =
    useState<string>("Salesforce FSC");
  const [newRuleMode, setNewRuleMode] = useState<
    "CROSS_SELL_CLIENT" | "BLOCK_ALL"
  >("CROSS_SELL_CLIENT");

  const apiPost = useCallback(
    async (payload: Record<string, unknown>) => {
      const res = await fetch("/api/admin/cadence_engine.php", {
        method: "POST",
        credentials: "include",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-Token": csrfToken,
        },
        body: JSON.stringify({ ...payload, csrf_token: csrfToken }),
      });
      const json = await res.json();
      if (!res.ok || !json.success) {
        throw new Error(json.error || "Error procesando operación");
      }
      return json;
    },
    [csrfToken]
  );

  const loadDashboard = useCallback(async () => {
    setLoading(true);
    try {
      const res = await fetch(
        "/api/admin/cadence_engine.php?action=dashboard",
        { credentials: "include" }
      );
      if (res.ok) {
        const json = await res.json();
        if (json.success) {
          setConfig(json.config as CadenceConfig);
          setStats(json.stats as CadenceStats);
          if (json.runtime_state) {
            setRuntimeState(json.runtime_state as CadenceRuntimeState);
          }
          const list = (json.prospects || []) as CadenceProspect[];
          setProspects(list);
          setDispatches((json.recent_dispatches || []) as RecentDispatch[]);
          if (list.length > 0 && selectedLeadId === 0) {
            const firstValid =
              list.find((p) => !p.email.startsWith("pendiente-correo-")) ||
              list[0];
            setSelectedLeadId(firstValid.id);
          }
        }
      }
    } catch {
      // ignore
    } finally {
      setLoading(false);
    }
  }, [selectedLeadId]);

  useEffect(() => {
    loadDashboard();
  }, [loadDashboard]);

  const refreshPreview = useCallback(
    async (leadId: number, step: number, cfgOverride?: CadenceConfig | null) => {
      try {
        const json = await apiPost({
          action: "preview_touch",
          lead_id: leadId,
          touch_step: step,
          config: cfgOverride || config,
        });
        if (json.preview) {
          setPreview(json.preview as PreviewResult);
        }
      } catch {
        // ignore
      }
    },
    [apiPost, config]
  );

  useEffect(() => {
    if (config) {
      refreshPreview(selectedLeadId, selectedTouch, config);
    }
  }, [selectedLeadId, selectedTouch, config, refreshPreview]);

  const handleSaveConfig = async (nextCfg?: CadenceConfig) => {
    const targetCfg = nextCfg || config;
    if (!targetCfg) return;
    setBusy(true);
    try {
      const json = await apiPost({
        action: "save_config",
        config: targetCfg,
      });
      setConfig(json.config as CadenceConfig);
      notify(json.message || "Configuración guardada.");
      await refreshPreview(selectedLeadId, selectedTouch, json.config);
    } catch (e) {
      notify(e instanceof Error ? e.message : "Error guardando configuración");
    } finally {
      setBusy(false);
    }
  };

  const handleResetTemplates = async () => {
    if (
      !window.confirm(
        "¿Restaurar las plantillas HTML y textos de los 3 toques a la versión recomendada v4.6?"
      )
    )
      return;
    setBusy(true);
    try {
      const json = await apiPost({ action: "reset_templates" });
      setConfig(json.config as CadenceConfig);
      notify(json.message);
    } catch (e) {
      notify(e instanceof Error ? e.message : "Error restaurando plantillas");
    } finally {
      setBusy(false);
    }
  };

  const handleSendTest = async () => {
    setBusy(true);
    try {
      const json = await apiPost({
        action: "send_test_email",
        test_to: testEmailTo,
        lead_id: selectedLeadId,
        touch_step: selectedTouch,
        config,
      });
      notify(json.message);
    } catch (e) {
      notify(e instanceof Error ? e.message : "Error enviando prueba");
    } finally {
      setBusy(false);
    }
  };

  const handleSendSingleNow = async () => {
    const p = prospects.find((x) => x.id === selectedLeadId);
    if (!p) return;
    if (p.email.startsWith("pendiente-correo-")) {
      notify(
        "Este ejecutivo aún no tiene correo corporativo cargado.Asígnelo abajo o contáctelo por LinkedIn."
      );
      return;
    }
    if (
      !window.confirm(
        `¿Enviar ahora el Toque ${selectedTouch}/3 desde contacto@keystoneadvisors.cl hacia ${p.contact_name || p.company} (${p.email})?`
      )
    )
      return;
    setBusy(true);
    try {
      const json = await apiPost({
        action: "send_single_touch",
        lead_id: selectedLeadId,
        touch_step: selectedTouch,
      });
      notify(json.message);
      await loadDashboard();
      onRefreshGlobalData?.();
    } catch (e) {
      notify(e instanceof Error ? e.message : "Error enviando toque");
    } finally {
      setBusy(false);
    }
  };

  const handleEnrollAll = async () => {
    setBusy(true);
    try {
      const json = await apiPost({ action: "enroll_all_valid" });
      notify(json.message);
      await loadDashboard();
      onRefreshGlobalData?.();
    } catch (e) {
      notify(e instanceof Error ? e.message : "Error enrolando cartera");
    } finally {
      setBusy(false);
    }
  };

  const handleRunBatchNow = async () => {
    setBusy(true);
    try {
      const json = await apiPost({ action: "run_batch_now", batch_size: 5 });
      notify(json.message);
      await loadDashboard();
      onRefreshGlobalData?.();
    } catch (e) {
      notify(e instanceof Error ? e.message : "Error despachando lote");
    } finally {
      setBusy(false);
    }
  };

  const handleEnrichEmail = async (leadId: number) => {
    const val = (enrichEmailMap[leadId] || "").trim();
    if (!val) return;
    setBusy(true);
    try {
      const json = await apiPost({
        action: "set_prospect_email",
        lead_id: leadId,
        email: val,
      });
      notify(json.message);
      await loadDashboard();
      onRefreshGlobalData?.();
    } catch (e) {
      notify(e instanceof Error ? e.message : "Correo inválido");
    } finally {
      setBusy(false);
    }
  };

  if (loading || !config) {
    return (
      <div className="p-8 rounded-2xl bg-white/[0.02] border border-white/10 text-center text-xs text-white/60">
        Cargando Motor de Secuencias de 3 Toques & Estudio HTML...
      </div>
    );
  }

  const activeTouchKey = String(selectedTouch);
  const selectedProspectObj = prospects.find((p) => p.id === selectedLeadId);
  const clientRules = config.client_domain_rules || [];
  const matchedClientRule = selectedProspectObj
    ? clientRules.find((r) => {
        const d = r.domain.toLowerCase().trim();
        const pd = (selectedProspectObj.domain || "").toLowerCase().trim();
        const ed = (selectedProspectObj.email.split("@")[1] || "")
          .toLowerCase()
          .trim();
        return d !== "" && (pd === d || ed === d || pd.endsWith("." + d));
      })
    : undefined;
  const editingCrossSell = Boolean(
    matchedClientRule && matchedClientRule.mode === "CROSS_SELL_CLIENT"
  );
  const activeTouchesDict =
    editingCrossSell && config.cross_sell_touches
      ? config.cross_sell_touches
      : config.touches;
  const currentTouchTpl =
    activeTouchesDict[activeTouchKey] || activeTouchesDict["1"];
  const activeStyleKey = config.active_style || "executive_letter";
  const missingEmailProspects = prospects.filter((p) =>
    p.email.startsWith("pendiente-correo-")
  );
  const validProspects = prospects.filter(
    (p) => !p.email.startsWith("pendiente-correo-")
  );

  return (
    <div className="space-y-6">
      {/* 1. CABECERA DE GOBIERNO Y AUTOPILOTO DE GOTEO SEGURO */}
      <div className="p-5 rounded-2xl bg-gradient-to-br from-[#0B1528] to-[#080C15] border border-sky-400/25 space-y-4">
        <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
          <div>
            <div className="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full bg-emerald-500/15 border border-emerald-400/30 text-[11px] font-bold text-emerald-300 mb-1.5">
              <Sparkles className="w-3.5 h-3.5" />
              <span>
                Smart Cadence B2B · Casilla Oficial: {config.sender_email}
              </span>
            </div>
            <h3 className="text-base sm:text-lg font-bold text-white">
              Motor de Secuencia de 3 Toques (Días Hábiles Lun–Vie) + Visor & Editor HTML
            </h3>
            <p className="text-xs text-white/60 mt-0.5">
              Modo Humano 1-a-1: máx. 1 correo cada {config.min_jitter_minutes || 18}–{config.max_jitter_minutes || 32} min (Lun–Vie 09:00–17:59 CLT, tope {config.daily_limit}/día), cooldown {config.domain_cooldown_hours || 48}h por empresa y Auto-Stop al responder en{" "}
              <span className="text-sky-300 font-mono">{config.sender_email}</span>.
            </p>
            <div className="flex flex-wrap items-center gap-2 mt-2 text-[11px]">
              <span className="px-2.5 py-0.5 rounded-full bg-white/[0.05] border border-white/10 text-white/75">
                Reloj Cron:{" "}
                <strong className="text-emerald-300">
                  {runtimeState?.last_cron_run?.executed_at
                    ? `Activo (${formatChileTime(runtimeState.last_cron_run.executed_at)} CLT)`
                    : "Esperando primer pulso"}
                </strong>
              </span>
              <span className="px-2.5 py-0.5 rounded-full bg-white/[0.05] border border-white/10 text-white/75">
                Cooldown Corporativo:{" "}
                <strong className="text-sky-300">
                  {config.domain_cooldown_hours || 48}h por @dominio
                </strong>
              </span>
              {runtimeState?.next_global_send_clt && (
                <span className="px-2.5 py-0.5 rounded-full bg-white/[0.05] border border-white/10 text-white/75">
                  Próxima ventana 1-a-1:{" "}
                  <strong className="text-amber-300">
                    {runtimeState.next_global_send_clt} CLT
                  </strong>
                </span>
              )}
            </div>
          </div>

          <div className="flex flex-wrap items-center gap-2">
            <button
              type="button"
              disabled={busy}
              onClick={() =>
                handleSaveConfig({
                  ...config,
                  autopilot_enabled: !config.autopilot_enabled,
                })
              }
              className={`px-3.5 py-2 rounded-xl text-xs font-bold flex items-center gap-2 border transition-all ${
                config.autopilot_enabled
                  ? "bg-emerald-500/20 border-emerald-400/50 text-emerald-200"
                  : "bg-amber-500/15 border-amber-400/35 text-amber-200"
              }`}
            >
              {config.autopilot_enabled ? (
                <>
                  <Pause className="w-3.5 h-3.5" />
                  <span>Autopiloto ACTIVO (Pausar)</span>
                </>
              ) : (
                <>
                  <Play className="w-3.5 h-3.5" />
                  <span>Autopiloto PAUSADO (Activar)</span>
                </>
              )}
            </button>

            {(stats?.pending_enroll_count ?? 0) > 0 ? (
              <button
                type="button"
                disabled={busy}
                onClick={handleEnrollAll}
                className="px-3.5 py-2 rounded-xl bg-sky-500 hover:bg-sky-400 text-[#020617] text-xs font-bold flex items-center gap-1.5 transition-colors disabled:opacity-50"
              >
                <Users className="w-3.5 h-3.5" />
                <span>Enrolar {stats?.pending_enroll_count} Nuevos</span>
              </button>
            ) : (
              <span className="px-3.5 py-2 rounded-xl bg-emerald-500/10 border border-emerald-400/25 text-emerald-300 text-xs font-bold flex items-center gap-1.5">
                <Users className="w-3.5 h-3.5" />
                <span>✓ Cartera Enrolada</span>
              </span>
            )}

            <button
              type="button"
              disabled={busy}
              onClick={handleRunBatchNow}
              className="px-3.5 py-2 rounded-xl bg-white/[0.07] hover:bg-white/15 border border-white/15 text-white text-xs font-semibold flex items-center gap-1.5 transition-colors disabled:opacity-50"
            >
              <Send className="w-3.5 h-3.5 text-sky-300" />
              <span>Despachar Micro-Lote (5)</span>
            </button>
          </div>
        </div>

        {/* KPIs del Embudo de Secuencia */}
        {stats && (
          <div className="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2.5 pt-2 border-t border-white/10">
            <div className="p-2.5 rounded-xl bg-white/[0.03] border border-white/10">
              <div className="text-[10px] text-white/50">Con Email Válido</div>
              <div className="text-base font-extrabold text-emerald-300">
                {stats.valid_email_count}
              </div>
            </div>
            <div className="p-2.5 rounded-xl bg-white/[0.03] border border-white/10">
              <div className="text-[10px] text-white/50">Sin Email (LinkedIn)</div>
              <div className="text-base font-extrabold text-amber-300">
                {stats.missing_email_count}
              </div>
            </div>
            <div className="p-2.5 rounded-xl bg-white/[0.03] border border-white/10">
              <div className="text-[10px] text-white/50">En Cola Activa</div>
              <div className="text-base font-extrabold text-sky-300">
                {stats.active_queue}
              </div>
            </div>
            <div className="p-2.5 rounded-xl bg-white/[0.03] border border-white/10">
              <div className="text-[10px] text-white/50">Toque 1 (Día 1)</div>
              <div className="text-base font-extrabold text-white">
                {stats.touch1_sent}
              </div>
            </div>
            <div className="p-2.5 rounded-xl bg-white/[0.03] border border-white/10">
              <div className="text-[10px] text-white/50">Toque 2 (Día 4)</div>
              <div className="text-base font-extrabold text-white">
                {stats.touch2_sent}
              </div>
            </div>
            <div className="p-2.5 rounded-xl bg-white/[0.03] border border-white/10">
              <div className="text-[10px] text-white/50">Toque 3 (Día 9)</div>
              <div className="text-base font-extrabold text-white">
                {stats.touch3_sent}
              </div>
            </div>
            <div className="p-2.5 rounded-xl bg-white/[0.03] border border-white/10">
              <div className="text-[10px] text-white/50">Clics / Aperturas</div>
              <div className="text-base font-extrabold text-cyan-300">
                {stats.opened_or_clicked}
              </div>
            </div>
            <div className="p-2.5 rounded-xl bg-white/[0.03] border border-white/10">
              <div className="text-[10px] text-white/50">Enviados Hoy</div>
              <div className="text-base font-extrabold text-violet-300">
                {stats.sent_today}/{config.daily_limit}
              </div>
            </div>
          </div>
        )}
      </div>

      {/* 2. ESTUDIO INTERACTIVO: PROSPECTO + TOQUE + VISTA PREVIA VISUAL + CÓDIGO HTML */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-5">
        {/* Columna Izquierda (5 cols): Configuración de Toques y Plantilla */}
        <div className="lg:col-span-5 rounded-2xl bg-[#0D121C] border border-white/10 p-5 space-y-4">
          <div className="flex items-center justify-between">
            <span className="text-xs font-bold uppercase tracking-wider text-sky-300">
              1. Configurar Toque & Parámetros
            </span>
            <button
              type="button"
              onClick={handleResetTemplates}
              className="inline-flex items-center gap-1 text-[11px] text-white/50 hover:text-white"
            >
              <RotateCcw className="w-3 h-3" />
              <span>Restaurar Base</span>
            </button>
          </div>

          {/* Selector de Prospecto Real para Previsualizar */}
          <div>
            <label className="block text-[11px] font-semibold text-white/65 mb-1">
              Simular / Previsualizar con Prospecto Real ({validProspects.length} disponibles):
            </label>
            <select
              value={selectedLeadId}
              onChange={(e) => setSelectedLeadId(Number(e.target.value))}
              className="w-full px-3 py-2 rounded-xl bg-[#080B11] border border-white/15 text-xs text-white"
            >
              {validProspects.map((p) => (
                <option key={p.id} value={p.id}>
                  {p.company || p.domain} — {p.contact_name || p.email} ({p.service_name}) [Toque {p.cadence_step}/3]
                </option>
              ))}
            </select>
          </div>

          {/* Selector de Paso (Toque 1, 2, 3) */}
          <div className="grid grid-cols-3 gap-2">
            {[
              { step: 1, title: "Toque 1", sub: "Día 1 · Valor" },
              {
                step: 2,
                title: "Toque 2",
                sub: `+${config.delay_touch2_days}d · Re: Hilo`,
              },
              {
                step: 3,
                title: "Toque 3",
                sub: `+${config.delay_touch3_days}d · Cierre`,
              },
            ].map((t) => (
              <button
                key={t.step}
                type="button"
                onClick={() => setSelectedTouch(t.step)}
                className={`p-2.5 rounded-xl border text-left transition-all ${
                  selectedTouch === t.step
                    ? "bg-sky-500/20 border-sky-400 text-white"
                    : "bg-white/[0.03] border-white/10 text-white/65 hover:text-white"
                }`}
              >
                <div className="text-xs font-bold">{t.title}</div>
                <div className="text-[10px] text-white/50">{t.sub}</div>
              </button>
            ))}
          </div>

          {/* Selector de Estilo HTML + Tope Diario + Píxel */}
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label className="block text-[11px] text-white/60 mb-1">
                Diseño HTML del Correo:
              </label>
              <select
                value={activeStyleKey}
                onChange={(e) =>
                  setConfig({
                    ...config,
                    active_style: e.target.value as
                      | "executive_letter"
                      | "sapphire_briefing",
                  })
                }
                className="w-full px-3 py-2 rounded-xl bg-[#080B11] border border-white/15 text-xs text-white"
              >
                <option value="executive_letter">
                  Carta Ejecutiva Limpia (Recomendado Banca)
                </option>
                <option value="sapphire_briefing">
                  Briefing Oscuro Sapphire (#0A1120)
                </option>
              </select>
            </div>

            <div>
              <label className="block text-[11px] text-white/60 mb-1">
                Tope Diario de Envíos (Warm-up):
              </label>
              <input
                type="number"
                min={1}
                max={60}
                value={config.daily_limit}
                onChange={(e) =>
                  setConfig({
                    ...config,
                    daily_limit: Number(e.target.value) || 15,
                  })
                }
                className="w-full px-3 py-2 rounded-xl bg-[#080B11] border border-white/15 text-xs text-white font-mono"
              />
            </div>
          </div>

          <label className="flex items-center gap-2 text-xs text-white/75 cursor-pointer">
            <input
              type="checkbox"
              checked={config.include_pixel}
              onChange={(e) =>
                setConfig({ ...config, include_pixel: e.target.checked })
              }
              className="rounded border-white/20"
            />
            <span>
              Incluir píxel 1x1 de apertura (desmarcado = modo máxima entregabilidad bancaria por clic limpio)
            </span>
          </label>

          {/* Edición de Asunto, Cuerpo y Botón del Toque Seleccionado */}
          <div className="space-y-2.5 pt-2 border-t border-white/10">
            {editingCrossSell && matchedClientRule && (
              <div className="p-2.5 rounded-xl bg-emerald-500/15 border border-emerald-400/35 text-[11px] text-emerald-200 flex items-start gap-2">
                <ShieldCheck className="w-4 h-4 text-emerald-300 shrink-0 mt-0.5" />
                <div>
                  <strong>
                    Modo Socio Activo (@{matchedClientRule.domain}):
                  </strong>{" "}
                  Excluye {matchedClientRule.excluded_pillars.join(", ")} y aplica el{" "}
                  <strong>Track Cross-Sell de Otros Productos</strong>.
                </div>
              </div>
            )}
            <div className="text-[11px] text-white/50">
              Variables disponibles:{" "}
              <code className="text-sky-300">
                {"{{NOMBRE_CORTO}} {{EMPRESA}} {{SERVICIO}} {{PAIS}} {{DOMINIO}} {{BLOQUE_PERSONALIZADO}}"}
              </code>
            </div>
            <div>
              <label className="block text-[11px] text-white/65 mb-1">
                Asunto ({currentTouchTpl.label}):
              </label>
              <input
                type="text"
                value={currentTouchTpl.subject}
                onChange={(e) => {
                  if (editingCrossSell && config.cross_sell_touches) {
                    setConfig({
                      ...config,
                      cross_sell_touches: {
                        ...config.cross_sell_touches,
                        [activeTouchKey]: {
                          ...currentTouchTpl,
                          subject: e.target.value,
                        },
                      },
                    });
                  } else {
                    setConfig({
                      ...config,
                      touches: {
                        ...config.touches,
                        [activeTouchKey]: {
                          ...currentTouchTpl,
                          subject: e.target.value,
                        },
                      },
                    });
                  }
                }}
                className="w-full px-3 py-2 rounded-xl bg-[#080B11] border border-white/15 text-xs text-white"
              />
            </div>

            <div>
              <label className="block text-[11px] text-white/65 mb-1">
                Cuerpo del Mensaje:
              </label>
              <textarea
                rows={6}
                value={currentTouchTpl.body}
                onChange={(e) => {
                  if (editingCrossSell && config.cross_sell_touches) {
                    setConfig({
                      ...config,
                      cross_sell_touches: {
                        ...config.cross_sell_touches,
                        [activeTouchKey]: {
                          ...currentTouchTpl,
                          body: e.target.value,
                        },
                      },
                    });
                  } else {
                    setConfig({
                      ...config,
                      touches: {
                        ...config.touches,
                        [activeTouchKey]: {
                          ...currentTouchTpl,
                          body: e.target.value,
                        },
                      },
                    });
                  }
                }}
                className="w-full px-3 py-2 rounded-xl bg-[#080B11] border border-white/15 text-xs text-white leading-relaxed"
              />
            </div>

            <div>
              <label className="block text-[11px] text-white/65 mb-1">
                Texto del Botón CTA:
              </label>
              <input
                type="text"
                value={currentTouchTpl.cta_text}
                onChange={(e) => {
                  if (editingCrossSell && config.cross_sell_touches) {
                    setConfig({
                      ...config,
                      cross_sell_touches: {
                        ...config.cross_sell_touches,
                        [activeTouchKey]: {
                          ...currentTouchTpl,
                          cta_text: e.target.value,
                        },
                      },
                    });
                  } else {
                    setConfig({
                      ...config,
                      touches: {
                        ...config.touches,
                        [activeTouchKey]: {
                          ...currentTouchTpl,
                          cta_text: e.target.value,
                        },
                      },
                    });
                  }
                }}
                className="w-full px-3 py-2 rounded-xl bg-[#080B11] border border-white/15 text-xs text-white"
              />
            </div>

            <button
              type="button"
              disabled={busy}
              onClick={() => handleSaveConfig()}
              className="w-full py-2.5 rounded-xl bg-emerald-400 hover:bg-emerald-300 text-[#020617] text-xs font-bold flex items-center justify-center gap-2 transition-colors disabled:opacity-50"
            >
              <Save className="w-3.5 h-3.5" />
              <span>Guardar Cambios de Plantilla & Reglas</span>
            </button>
          </div>
        </div>

        {/* Columna Derecha (7 cols): VISOR RENDERIZADO + VISOR/EDITOR HTML CRUDO + ENVÍO PRUEBA */}
        <div className="lg:col-span-7 rounded-2xl bg-[#0D121C] border border-white/10 p-5 flex flex-col justify-between space-y-4">
          <div className="space-y-3">
            <div className="flex flex-wrap items-center justify-between gap-2 border-b border-white/10 pb-3">
              <div className="flex items-center gap-1.5">
                <button
                  type="button"
                  onClick={() => setViewMode("visual")}
                  className={`px-3 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 ${
                    viewMode === "visual"
                      ? "bg-sky-500 text-[#020617]"
                      : "bg-white/[0.05] text-white/70 hover:text-white"
                  }`}
                >
                  <Eye className="w-3.5 h-3.5" />
                  <span>Vista Visual del Correo</span>
                </button>
                <button
                  type="button"
                  onClick={() => setViewMode("html")}
                  className={`px-3 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 ${
                    viewMode === "html"
                      ? "bg-violet-400 text-[#020617]"
                      : "bg-white/[0.05] text-white/70 hover:text-white"
                  }`}
                >
                  <Code2 className="w-3.5 h-3.5" />
                  <span>HTML Final Compilado</span>
                </button>
                <button
                  type="button"
                  onClick={() => setViewMode("template")}
                  className={`px-3 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 ${
                    viewMode === "template"
                      ? "bg-amber-300 text-[#020617]"
                      : "bg-white/[0.05] text-white/70 hover:text-white"
                  }`}
                >
                  <Code2 className="w-3.5 h-3.5" />
                  <span>Editar Plantilla HTML Base</span>
                </button>
              </div>

              <button
                type="button"
                onClick={() => refreshPreview(selectedLeadId, selectedTouch, config)}
                className="p-1.5 rounded-lg bg-white/[0.05] hover:bg-white/10 text-white/70"
                title="Refrescar vista previa"
              >
                <RefreshCw className="w-3.5 h-3.5" />
              </button>
            </div>

            {/* Metadatos del sobre SMTP */}
            {preview && (
              <div className="p-3 rounded-xl bg-[#080B11] border border-white/10 text-xs space-y-1.5">
                {preview.client_rule_note && (
                  <div className="px-2.5 py-1 rounded-lg bg-emerald-500/15 border border-emerald-400/35 text-[11px] font-bold text-emerald-300 flex items-center gap-1.5">
                    <ShieldCheck className="w-3.5 h-3.5 shrink-0" />
                    <span>{preview.client_rule_note}</span>
                  </div>
                )}
                <div className="flex flex-wrap justify-between gap-2">
                  <span className="text-white/50">
                    De:{" "}
                    <strong className="text-white">
                      {preview.sender_name} &lt;{preview.sender_email}&gt;
                    </strong>
                  </span>
                  <span className="text-sky-300 font-mono text-[11px]">
                    Destino CTA: /{preview.landing_slug}/
                  </span>
                </div>
                <div className="text-white/50">
                  Asunto Renderizado:{" "}
                  <strong className="text-emerald-300">{preview.subject}</strong>
                </div>
              </div>
            )}

            {/* MODO 1: VISTA VISUAL AISLADA EN IFRAME SANDBOX */}
            {viewMode === "visual" && (
              <div className="rounded-xl overflow-hidden border border-white/15 bg-white">
                <iframe
                  title="Vista Previa Correo Secuencia B2B"
                  sandbox=""
                  srcDoc={preview?.html || "<p>Generando vista previa...</p>"}
                  className="w-full h-[410px] border-0"
                />
              </div>
            )}

            {/* MODO 2: CÓDIGO HTML FINAL RENDERIZADO (SOLO LECTURA / INSPECCIÓN PARA PROPONER MEJORAS) */}
            {viewMode === "html" && (
              <div className="space-y-2">
                <div className="flex items-center justify-between text-[11px] text-white/55">
                  <span>
                    Código HTML exacto que recibirá este prospecto (puedes revisarlo o copiarlo para pedir mejoras):
                  </span>
                  <button
                    type="button"
                    onClick={() => {
                      navigator.clipboard?.writeText(preview?.html || "");
                      notify("Código HTML copiado al portapapeles.");
                    }}
                    className="px-2.5 py-1 rounded bg-white/10 text-white hover:bg-white/20"
                  >
                    Copiar HTML
                  </button>
                </div>
                <textarea
                  readOnly
                  value={preview?.html || ""}
                  className="w-full h-[380px] p-3 rounded-xl bg-[#05070C] border border-violet-400/30 font-mono text-[11.5px] text-emerald-200 leading-relaxed"
                />
              </div>
            )}

            {/* MODO 3: EDITOR DIRECTO DEL WRAPPER HTML MAESTRO */}
            {viewMode === "template" && (
              <div className="space-y-2">
                <div className="text-[11px] text-amber-200/85">
                  Edita directamente el envoltorio HTML del estilo{" "}
                  <strong>{activeStyleKey}</strong> (conserva{" "}
                  <code>{"{{CUERPO_HTML}}"}</code>, <code>{"{{CTA_URL}}"}</code>,{" "}
                  <code>{"{{CTA_TEXTO}}"}</code> y <code>{"{{OPTOUT_URL}}"}</code>) y pulsa{" "}
                  <strong>Guardar Cambios de Plantilla</strong>:
                </div>
                <textarea
                  value={config.html_wrappers[activeStyleKey]}
                  onChange={(e) =>
                    setConfig({
                      ...config,
                      html_wrappers: {
                        ...config.html_wrappers,
                        [activeStyleKey]: e.target.value,
                      },
                    })
                  }
                  className="w-full h-[380px] p-3 rounded-xl bg-[#05070C] border border-amber-400/35 font-mono text-[11.5px] text-sky-200 leading-relaxed"
                />
              </div>
            )}
          </div>

          {/* Barra Inferior: Enviarme Prueba a Mi Correo vs Enviar Puntual al Prospecto */}
          <div className="pt-3 border-t border-white/10 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-2.5">
            <div className="flex items-center gap-2 flex-1">
              <input
                type="email"
                value={testEmailTo}
                onChange={(e) => setTestEmailTo(e.target.value)}
                placeholder="Correo para recibir prueba..."
                className="flex-1 px-3 py-2 rounded-xl bg-[#080B11] border border-white/15 text-xs text-white font-mono"
              />
              <button
                type="button"
                disabled={busy}
                onClick={handleSendTest}
                className="px-3.5 py-2 rounded-xl bg-white/[0.08] hover:bg-white/15 border border-white/20 text-xs font-bold text-white whitespace-nowrap disabled:opacity-50"
              >
                Enviarme Prueba
              </button>
            </div>

            <button
              type="button"
              disabled={busy}
              onClick={handleSendSingleNow}
              className="px-4 py-2 rounded-xl bg-sky-400 hover:bg-white text-[#020617] text-xs font-extrabold flex items-center justify-center gap-1.5 whitespace-nowrap transition-colors disabled:opacity-50"
            >
              <Mail className="w-3.5 h-3.5" />
              <span>Enviar Toque {selectedTouch}/3 a Prospecto</span>
            </button>
          </div>
        </div>
      </div>

      {/* 2B. REGLAS ANTI-COLISIÓN DE CLIENTES ACTIVOS POR DOMINIO (EXCLUSIÓN DE PRODUCTOS YA IMPLEMENTADOS — SOL-0419) */}
      <div className="rounded-2xl bg-[#0D121C] border border-emerald-400/25 p-5 space-y-3.5">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <div>
            <h4 className="text-sm font-bold text-emerald-300 flex items-center gap-2">
              <ShieldCheck className="w-4 h-4" />
              <span>
                Reglas de Clientes Activos & Exclusión de Productos Contratados ({clientRules.length})
              </span>
            </h4>
            <p className="text-xs text-white/55 mt-0.5">
              Impide enviar ofertas de servicios que ya implementamos en un cliente (ej.{" "}
              <code className="text-sky-300">@bv.com.do</code> excluye{" "}
              <strong>Salesforce FSC</strong> y redirige sus 3 toques a{" "}
              <strong>DeepShield, KeyHub SaaS y Squads otros sistemas</strong> con tono de socio actual).
            </p>
          </div>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-2 gap-2.5">
          {clientRules.map((rule, idx) => (
            <div
              key={rule.domain + idx}
              className="p-3 rounded-xl bg-[#080B11] border border-white/10 flex items-center justify-between gap-3"
            >
              <div className="min-w-0">
                <div className="text-xs font-bold text-white flex items-center gap-2 flex-wrap">
                  <span className="font-mono text-emerald-300">
                    @{rule.domain}
                  </span>
                  <span>· {rule.client_name}</span>
                  <span
                    className={`px-2 py-0.5 rounded text-[10px] font-bold ${
                      rule.mode === "CROSS_SELL_CLIENT"
                        ? "bg-sky-500/20 text-sky-300"
                        : "bg-rose-500/20 text-rose-300"
                    }`}
                  >
                    {rule.mode === "CROSS_SELL_CLIENT"
                      ? "CROSS-SELL OTROS PILARES"
                      : "BLOQUEAR ENVÍOS"}
                  </span>
                </div>
                <div className="text-[11px] text-white/55 mt-0.5">
                  Excluye: <strong>{rule.excluded_pillars.join(", ")}</strong>
                </div>
              </div>

              <button
                type="button"
                onClick={() => {
                  const next = clientRules.filter((_, i) => i !== idx);
                  handleSaveConfig({ ...config, client_domain_rules: next });
                }}
                className="p-1.5 rounded-lg bg-white/[0.05] hover:bg-rose-500/20 text-white/45 hover:text-rose-300 shrink-0"
                title="Eliminar regla"
              >
                <Trash2 className="w-3.5 h-3.5" />
              </button>
            </div>
          ))}
        </div>

        <div className="pt-2 border-t border-white/10 flex flex-wrap items-center gap-2">
          <input
            type="text"
            placeholder="dominiocliente.com"
            value={newRuleDomain}
            onChange={(e) => setNewRuleDomain(e.target.value)}
            className="px-3 py-1.5 rounded-xl bg-[#080B11] border border-white/15 text-xs text-white font-mono w-44"
          />
          <input
            type="text"
            placeholder="Nombre Cliente"
            value={newRuleName}
            onChange={(e) => setNewRuleName(e.target.value)}
            className="px-3 py-1.5 rounded-xl bg-[#080B11] border border-white/15 text-xs text-white w-44"
          />
          <input
            type="text"
            placeholder="Servicio ya contratado (ej. Salesforce FSC)"
            value={newRuleExcluded}
            onChange={(e) => setNewRuleExcluded(e.target.value)}
            className="px-3 py-1.5 rounded-xl bg-[#080B11] border border-white/15 text-xs text-white flex-1 min-w-[180px]"
          />
          <select
            value={newRuleMode}
            onChange={(e) =>
              setNewRuleMode(
                e.target.value as "CROSS_SELL_CLIENT" | "BLOCK_ALL"
              )
            }
            className="px-3 py-1.5 rounded-xl bg-[#080B11] border border-white/15 text-xs text-white"
          >
            <option value="CROSS_SELL_CLIENT">
              Track Cross-Sell Otros Productos
            </option>
            <option value="BLOCK_ALL">Pausar / Bloquear Dominio</option>
          </select>
          <button
            type="button"
            disabled={busy}
            onClick={() => {
              const cleanDom = newRuleDomain
                .toLowerCase()
                .replace(/^@/, "")
                .trim();
              if (!cleanDom) return;
              const nextRules: ClientDomainRule[] = [
                ...clientRules.filter((r) => r.domain !== cleanDom),
                {
                  domain: cleanDom,
                  client_name: newRuleName.trim() || cleanDom,
                  excluded_pillars: [newRuleExcluded.trim() || "Salesforce FSC"],
                  mode: newRuleMode,
                },
              ];
              setNewRuleDomain("");
              setNewRuleName("");
              handleSaveConfig({ ...config, client_domain_rules: nextRules });
            }}
            className="px-3.5 py-1.5 rounded-xl bg-emerald-400 hover:bg-emerald-300 text-[#020617] text-xs font-bold flex items-center gap-1"
          >
            <Plus className="w-3.5 h-3.5" />
            <span>Agregar Regla</span>
          </button>
        </div>
      </div>

      {/* 3. BANDEJA RÁPIDA PARA LOS 21 EJECUTIVOS SIN CORREO (SOLO LINKEDIN) */}
      {missingEmailProspects.length > 0 && (
        <div className="rounded-2xl bg-[#0D121C] border border-amber-400/25 p-5 space-y-3">
          <div className="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h4 className="text-sm font-bold text-amber-200">
                Ejecutivos Protegidos sin Correo ({missingEmailProspects.length}) — Abordaje LinkedIn o Enriquecimiento
              </h4>
              <p className="text-xs text-white/55">
                El motor bloquea automáticamente envíos SMTP a estos registros para evitar rebotes. Puedes buscarlos en 1 clic en LinkedIn o pegar su correo real para sumarlos a la secuencia:
              </p>
            </div>
          </div>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-2.5 max-h-60 overflow-y-auto pr-1">
            {missingEmailProspects.map((mp) => {
              const liQuery = encodeURIComponent(
                `${mp.contact_name} ${mp.company}`.trim()
              );
              return (
                <div
                  key={mp.id}
                  className="p-3 rounded-xl bg-[#080B11] border border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-2"
                >
                  <div className="min-w-0">
                    <div className="text-xs font-bold text-white truncate">
                      {mp.contact_name} ·{" "}
                      <span className="text-amber-300">{mp.company}</span>
                    </div>
                    <div className="text-[10.5px] text-white/45 truncate">
                      {mp.country} · {mp.service_name}
                    </div>
                  </div>
                  <div className="flex items-center gap-1.5 shrink-0">
                    <input
                      type="email"
                      placeholder="nombre@empresa.cl"
                      value={enrichEmailMap[mp.id] || ""}
                      onChange={(e) =>
                        setEnrichEmailMap({
                          ...enrichEmailMap,
                          [mp.id]: e.target.value,
                        })
                      }
                      className="px-2.5 py-1 rounded-lg bg-white/[0.05] border border-white/15 text-[11px] text-white w-36 font-mono"
                    />
                    <button
                      type="button"
                      onClick={() => handleEnrichEmail(mp.id)}
                      className="px-2.5 py-1 rounded-lg bg-emerald-400/20 hover:bg-emerald-400/35 text-emerald-200 text-[11px] font-bold"
                    >
                      Guardar
                    </button>
                    <a
                      href={`https://www.linkedin.com/search/results/people/?keywords=${liQuery}`}
                      target="_blank"
                      rel="noopener noreferrer"
                      className="p-1.5 rounded-lg bg-sky-500/15 hover:bg-sky-500/30 text-sky-300"
                      title="Buscar en LinkedIn"
                    >
                      <ExternalLink className="w-3.5 h-3.5" />
                    </a>
                  </div>
                </div>
              );
            })}
          </div>
        </div>
      )}

      {/* 4. TRAZABILIDAD FORENSE DE ENVÍOS REALIZADOS (CON INSPECTOR DEL HTML ENVIADO) */}
      <div className="rounded-2xl bg-[#0D121C] border border-white/10 p-5 space-y-3">
        <h4 className="text-sm font-bold text-white">
          Bitácora de Envíos & Seguimiento por Toque ({dispatches.length})
        </h4>
        <div className="overflow-x-auto">
          <table className="w-full text-left text-xs">
            <thead>
              <tr className="border-b border-white/10 text-white/45">
                <th className="py-2 pr-3">Fecha (Hora Chile)</th>
                <th className="py-2 px-2">Toque</th>
                <th className="py-2 px-2">Destinatario</th>
                <th className="py-2 px-2">Asunto</th>
                <th className="py-2 px-2">Estado / Seguimiento</th>
                <th className="py-2 pl-2 text-right">HTML Enviado</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-white/[0.06]">
              {dispatches.length === 0 ? (
                <tr>
                  <td colSpan={6} className="py-6 text-center text-white/40">
                    Aún no se ha despachado ningún correo. Previsualiza arriba el HTML y envíate una prueba primero.
                  </td>
                </tr>
              ) : (
                dispatches.map((d) => (
                  <tr key={d.id}>
                    <td className="py-2.5 pr-3 font-mono text-[11px] text-white/60 whitespace-nowrap">
                      {formatChileTime(d.created_at)}
                    </td>
                    <td className="py-2.5 px-2 whitespace-nowrap">
                      <span className="px-2 py-0.5 rounded bg-sky-500/15 border border-sky-400/30 text-[10.5px] font-bold text-sky-300">
                        Toque {d.touch_step}/3
                      </span>
                    </td>
                    <td className="py-2.5 px-2">
                      <div className="font-semibold text-white">
                        {d.recipient_name || "Ejecutivo"}
                      </div>
                      <div className="text-[11px] font-mono text-white/50">
                        {d.recipient_email}
                      </div>
                    </td>
                    <td className="py-2.5 px-2 text-white/80 max-w-[260px] truncate">
                      {d.subject}
                    </td>
                    <td className="py-2.5 px-2 whitespace-nowrap">
                      <span
                        className={`inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10.5px] font-bold ${
                          d.replied_at || d.status === "REPLIED"
                            ? "bg-emerald-500/20 text-emerald-300"
                            : d.clicked_at || d.status === "CLICKED"
                            ? "bg-cyan-500/20 text-cyan-200"
                            : d.opened_at || d.status === "OPENED"
                            ? "bg-violet-500/20 text-violet-200"
                            : "bg-white/10 text-white/75"
                        }`}
                      >
                        <CheckCircle2 className="w-3 h-3" />
                        <span>{d.status}</span>
                      </span>
                    </td>
                    <td className="py-2.5 pl-2 text-right whitespace-nowrap">
                      {d.rendered_html ? (
                        <button
                          type="button"
                          onClick={() => setInspectDispatchHtml(d)}
                          className="px-2.5 py-1 rounded-lg bg-white/[0.06] hover:bg-white/15 text-[11px] text-sky-300 font-semibold"
                        >
                          Ver HTML
                        </button>
                      ) : (
                        <span className="text-white/30">—</span>
                      )}
                    </td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>
      </div>

      {/* Modal Inspector de HTML Histórico Enviado */}
      {inspectDispatchHtml && (
        <div
          className="fixed inset-0 z-50 bg-black/75 backdrop-blur-sm flex items-center justify-center p-4"
          onClick={() => setInspectDispatchHtml(null)}
        >
          <div
            className="w-full max-w-3xl rounded-2xl bg-[#0B101B] border border-sky-400/30 p-5 space-y-3"
            onClick={(e) => e.stopPropagation()}
          >
            <div className="flex items-center justify-between border-b border-white/10 pb-3">
              <div>
                <div className="text-xs font-bold text-sky-300">
                  Toque {inspectDispatchHtml.touch_step}/3 enviado a{" "}
                  {inspectDispatchHtml.recipient_email}
                </div>
                <div className="text-sm font-bold text-white">
                  {inspectDispatchHtml.subject}
                </div>
              </div>
              <button
                type="button"
                onClick={() => setInspectDispatchHtml(null)}
                className="px-3 py-1 rounded-lg bg-white/10 text-xs text-white"
              >
                Cerrar
              </button>
            </div>
            <div className="rounded-xl overflow-hidden bg-white border border-white/15">
              <iframe
                title="HTML Histórico Enviado"
                sandbox=""
                srcDoc={inspectDispatchHtml.rendered_html || ""}
                className="w-full h-[420px] border-0"
              />
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
