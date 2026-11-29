"use client";

import React, { useState, useEffect, useCallback } from "react";
import {
  Activity,
  RefreshCw,
  Users,
  Clock,
  Layers,
  Target,
  Bot,
  Globe,
  Smartphone,
  Sparkles,
  CheckCircle2,
  ArrowRight,
} from "lucide-react";

interface FunnelStep {
  step: string;
  desc: string;
  sessions: number;
  pct: number;
}

interface ChapterStat {
  chapter_label: string;
  reached_sessions: number;
  dissolved_sessions: number;
}

interface PageStat {
  page_path: string;
  views: number;
  visitors: number;
  avg_seconds: number | null;
  avg_scroll_pct: number | null;
}

interface ProductStat {
  card_id: string;
  card_title: string;
  expansions: number;
  submissions: number;
}

interface SourceStat {
  source_label: string;
  sessions: number;
}

interface DeviceStat {
  device_type: string;
  sessions: number;
}

interface BotStat {
  bot_name: string;
  hits: number;
  distinct_pages: number;
  last_seen: string;
}

interface JourneyRow {
  session_id: string;
  started_at: string;
  device_type: string;
  country: string;
  origin_source: string;
  max_duration: number;
  max_scroll: number;
  visited_paths: string;
  visited_chapters: string | null;
  key_actions: string | null;
}

interface AnalyticsPayload {
  days: number;
  summary: {
    unique_sessions: number;
    page_views: number;
    avg_duration_sec: number;
    reached_offer_pct: number;
    viewed_pricing_pct: number;
    converted_sessions: number;
  };
  funnel: FunnelStep[];
  chapters_3d: ChapterStat[];
  top_pages: PageStat[];
  product_ranking: ProductStat[];
  traffic_sources: SourceStat[];
  devices: DeviceStat[];
  ai_seo_bots: BotStat[];
  recent_journeys: JourneyRow[];
}

export default function TelemetryAnalyticsPanel() {
  const [days, setDays] = useState<number>(30);
  const [loading, setLoading] = useState<boolean>(true);
  const [data, setData] = useState<AnalyticsPayload | null>(null);

  const loadAnalytics = useCallback(async (windowDays: number) => {
    setLoading(true);
    try {
      const res = await fetch(`/api/admin/analytics.php?days=${windowDays}`, {
        credentials: "include",
      });
      if (res.ok) {
        const json = await res.json();
        if (json.success) {
          setData(json as AnalyticsPayload);
        }
      }
    } catch {
      // ignore
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    loadAnalytics(days);
  }, [days, loadAnalytics]);

  const sum = data?.summary || {
    unique_sessions: 0,
    page_views: 0,
    avg_duration_sec: 0,
    reached_offer_pct: 0,
    viewed_pricing_pct: 0,
    converted_sessions: 0,
  };

  return (
    <div className="space-y-6">
      {/* CABECERA Y SELECTOR DE VENTANA TEMPORAL */}
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1
            style={{ fontFamily: "var(--font-jakarta), sans-serif" }}
            className="text-xl sm:text-2xl font-bold text-white flex items-center gap-2.5"
          >
            <Activity className="w-6 h-6 text-sky-400" />
            <span>Telemetría First-Party & Embudo Comercial v2</span>
          </h1>
          <p className="text-xs text-white/55 mt-0.5">
            Evalúa en tiempo real si las personas llegan a los capítulos 3D, abren las tarjetas de precios, leen las landings SEO o convierten por formulario y WhatsApp (IP anonimizada SHA-256 · Cero bloqueo AdBlock).
          </p>
        </div>

        <div className="flex items-center gap-2 shrink-0">
          {[
            { d: 1, label: "Hoy (24h)" },
            { d: 7, label: "7 días" },
            { d: 30, label: "30 días" },
            { d: 90, label: "90 días" },
          ].map((opt) => (
            <button
              key={opt.d}
              type="button"
              onClick={() => setDays(opt.d)}
              className={`px-3 py-1.5 rounded-xl text-xs font-semibold border transition-all ${
                days === opt.d
                  ? "bg-sky-400 text-[#080B11] border-sky-300 font-bold"
                  : "bg-white/[0.04] border-white/10 text-white/70 hover:text-white"
              }`}
            >
              {opt.label}
            </button>
          ))}
          <button
            type="button"
            onClick={() => loadAnalytics(days)}
            disabled={loading}
            className="p-2 rounded-xl bg-white/[0.05] hover:bg-white/[0.12] border border-white/10 text-white/80"
            title="Refrescar métricas"
          >
            <RefreshCw className={`w-4 h-4 ${loading ? "animate-spin" : ""}`} />
          </button>
        </div>
      </div>

      {/* 1. KPIS EJECUTIVOS DE ALCANCE Y DESCUBRIMIENTO DE CONTENIDO */}
      <div className="grid grid-cols-2 lg:grid-cols-5 gap-3.5">
        <div className="rounded-2xl bg-[#0E131F] border border-white/10 p-4">
          <div className="flex items-center justify-between text-[11px] text-white/50 font-semibold">
            <span>Visitantes Humanos</span>
            <Users className="w-4 h-4 text-sky-400" />
          </div>
          <div className="text-2xl sm:text-3xl font-extrabold text-white mt-1.5">
            {sum.unique_sessions}
          </div>
          <div className="text-[11px] text-white/45 mt-1">
            {sum.page_views} vistas de página totales
          </div>
        </div>

        <div className="rounded-2xl bg-[#0E131F] border border-white/10 p-4">
          <div className="flex items-center justify-between text-[11px] text-white/50 font-semibold">
            <span>Llegada a Oferta</span>
            <Layers className="w-4 h-4 text-cyan-300" />
          </div>
          <div className="text-2xl sm:text-3xl font-extrabold text-cyan-300 mt-1.5">
            {sum.reached_offer_pct}%
          </div>
          <div className="text-[11px] text-white/45 mt-1">
            Avanzan a un Pilar 3D o Landing SEO
          </div>
        </div>

        <div className="rounded-2xl bg-[#0E131F] border border-white/10 p-4">
          <div className="flex items-center justify-between text-[11px] text-white/50 font-semibold">
            <span>Vieron Precios</span>
            <Sparkles className="w-4 h-4 text-amber-300" />
          </div>
          <div className="text-2xl sm:text-3xl font-extrabold text-amber-300 mt-1.5">
            {sum.viewed_pricing_pct}%
          </div>
          <div className="text-[11px] text-white/45 mt-1">
            Disolvieron emblema 3D o scroll &ge;50%
          </div>
        </div>

        <div className="rounded-2xl bg-[#0E131F] border border-white/10 p-4">
          <div className="flex items-center justify-between text-[11px] text-white/50 font-semibold">
            <span>Tiempo Activo Medio</span>
            <Clock className="w-4 h-4 text-violet-300" />
          </div>
          <div className="text-2xl sm:text-3xl font-extrabold text-white mt-1.5">
            {sum.avg_duration_sec}s
          </div>
          <div className="text-[11px] text-white/45 mt-1">
            Lectura real en primer plano
          </div>
        </div>

        <div className="col-span-2 lg:col-span-1 rounded-2xl bg-emerald-500/10 border border-emerald-400/30 p-4">
          <div className="flex items-center justify-between text-[11px] text-emerald-300 font-bold">
            <span>Conversiones</span>
            <Target className="w-4 h-4 text-emerald-400" />
          </div>
          <div className="text-2xl sm:text-3xl font-extrabold text-emerald-300 mt-1.5">
            {sum.converted_sessions}
          </div>
          <div className="text-[11px] text-emerald-200/70 mt-1">
            Leads enviados + Clics WhatsApp
          </div>
        </div>
      </div>

      {/* 2. EMBUDO DE 5 ETAPAS + ALCANCE DE CAPÍTULOS 3D */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div className="lg:col-span-7 rounded-2xl bg-[#0E131F] border border-white/10 p-5 space-y-4">
          <div>
            <h2 className="text-sm font-bold text-white uppercase tracking-wider">
              Embudo de Descubrimiento de Contenido y Conversión
            </h2>
            <p className="text-xs text-white/50 mt-0.5">
              Detecta en qué paso exacto avanzan o abandonan los visitantes.
            </p>
          </div>

          <div className="space-y-3">
            {(data?.funnel || []).map((f, idx) => (
              <div key={idx} className="space-y-1">
                <div className="flex items-center justify-between text-xs">
                  <span className="font-semibold text-white">{f.step}</span>
                  <span className="font-mono text-sky-300 font-bold">
                    {f.sessions} ses. ({f.pct}%)
                  </span>
                </div>
                <div className="h-2.5 w-full rounded-full bg-white/[0.06] overflow-hidden">
                  <div
                    className="h-full rounded-full transition-all duration-500"
                    style={{
                      width: `${Math.max(f.pct, f.sessions > 0 ? 4 : 0)}%`,
                      background:
                        idx === 4
                          ? "linear-gradient(90deg, #10b981, #34d399)"
                          : "linear-gradient(90deg, #0ea5e9, #38bdf8)",
                    }}
                  />
                </div>
                <div className="text-[11px] text-white/45">{f.desc}</div>
              </div>
            ))}
          </div>
        </div>

        <div className="lg:col-span-5 rounded-2xl bg-[#0E131F] border border-white/10 p-5 space-y-4">
          <div>
            <h2 className="text-sm font-bold text-white uppercase tracking-wider">
              Interacción en el Túnel 3D (Home `/`)
            </h2>
            <p className="text-xs text-white/50 mt-0.5">
              Visitantes que llegan a cada capítulo vs. cuántos hacen clic para revelar las tarjetas.
            </p>
          </div>

          {(data?.chapters_3d || []).length === 0 ? (
            <div className="p-6 text-center text-xs text-white/45 border border-dashed border-white/10 rounded-xl">
              Navega por los capítulos del Home `/` para ver poblarse el mapa de alcance 3D en vivo.
            </div>
          ) : (
            <div className="space-y-2.5">
              {(data?.chapters_3d || []).map((ch, idx) => {
                const rate =
                  ch.reached_sessions > 0
                    ? Math.round(
                        (ch.dissolved_sessions / ch.reached_sessions) * 100
                      )
                    : 0;
                return (
                  <div
                    key={idx}
                    className="p-3 rounded-xl bg-white/[0.03] border border-white/10 flex items-center justify-between gap-3"
                  >
                    <div>
                      <div className="text-xs font-bold text-white">
                        {ch.chapter_label}
                      </div>
                      <div className="text-[11px] text-white/50">
                        Llegaron: {ch.reached_sessions} · Abrieron tarjetas:{" "}
                        {ch.dissolved_sessions}
                      </div>
                    </div>
                    <span className="px-2.5 py-1 rounded-lg bg-sky-500/15 border border-sky-400/30 text-xs font-mono font-bold text-sky-300">
                      {rate}% apertura
                    </span>
                  </div>
                );
              })}
            </div>
          )}
        </div>
      </div>

      {/* 3. TOP PÁGINAS / LANDINGS SEO + RANKING DE LAS 12 TARJETAS COMERCIALES */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div className="lg:col-span-7 rounded-2xl bg-[#0E131F] border border-white/10 p-5 space-y-3">
          <h2 className="text-sm font-bold text-white uppercase tracking-wider">
            Rendimiento por Página y Landings SEO (Lectura & Scroll)
          </h2>
          <div className="overflow-x-auto">
            <table className="w-full text-left text-xs">
              <thead>
                <tr className="border-b border-white/10 text-white/50">
                  <th className="py-2 pr-3">Ruta</th>
                  <th className="py-2 px-2 text-right">Únicos</th>
                  <th className="py-2 px-2 text-right">Vistas</th>
                  <th className="py-2 px-2 text-right">Tiempo Medio</th>
                  <th className="py-2 pl-2 text-right">Scroll Medio</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-white/[0.06]">
                {(data?.top_pages || []).length === 0 ? (
                  <tr>
                    <td colSpan={5} className="py-6 text-center text-white/40">
                      Sin vistas registradas aún en el rango seleccionado.
                    </td>
                  </tr>
                ) : (
                  (data?.top_pages || []).map((p, idx) => (
                    <tr key={idx}>
                      <td className="py-2.5 pr-3 font-mono font-semibold text-sky-300">
                        {p.page_path}
                      </td>
                      <td className="py-2.5 px-2 text-right font-bold text-white">
                        {p.visitors}
                      </td>
                      <td className="py-2.5 px-2 text-right text-white/70">
                        {p.views}
                      </td>
                      <td className="py-2.5 px-2 text-right text-white/80">
                        {p.avg_seconds ? `${p.avg_seconds}s` : "—"}
                      </td>
                      <td className="py-2.5 pl-2 text-right text-emerald-300 font-semibold">
                        {p.avg_scroll_pct ? `${p.avg_scroll_pct}%` : "3D"}
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        </div>

        <div className="lg:col-span-5 rounded-2xl bg-[#0E131F] border border-white/10 p-5 space-y-3">
          <h2 className="text-sm font-bold text-white uppercase tracking-wider">
            Interés por Servicio (Las 12 Tarjetas)
          </h2>
          {(data?.product_ranking || []).length === 0 ? (
            <div className="p-6 text-center text-xs text-white/45 border border-dashed border-white/10 rounded-xl">
              Aún no se han expandido tarjetas de cotización en este período.
            </div>
          ) : (
            <div className="space-y-2">
              {(data?.product_ranking || []).map((pr, idx) => (
                <div
                  key={idx}
                  className="p-3 rounded-xl bg-white/[0.03] border border-white/10 flex items-center justify-between gap-2 text-xs"
                >
                  <div>
                    <div className="font-bold text-white">
                      {pr.card_title || pr.card_id}
                    </div>
                    <div className="text-[11px] text-white/45 font-mono">
                      {pr.card_id}
                    </div>
                  </div>
                  <div className="text-right">
                    <div className="text-sky-300 font-bold">
                      {pr.expansions} clics
                    </div>
                    <div className="text-[11px] text-emerald-300 font-semibold">
                      {pr.submissions} leads
                    </div>
                  </div>
                </div>
              ))}
            </div>
          )}
        </div>
      </div>

      {/* 4. ORÍGENES DE TRÁFICO, DISPOSITIVOS Y RADAR DE BOTS SEO / IA */}
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div className="rounded-2xl bg-[#0E131F] border border-white/10 p-5 space-y-3">
          <div className="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-white">
            <Globe className="w-4 h-4 text-sky-400" />
            <span>Fuentes de Tráfico & UTMs</span>
          </div>
          <div className="space-y-2">
            {(data?.traffic_sources || []).length === 0 ? (
              <div className="text-xs text-white/40">Sin datos aún.</div>
            ) : (
              (data?.traffic_sources || []).map((s, idx) => (
                <div
                  key={idx}
                  className="flex items-center justify-between text-xs py-1.5 border-b border-white/[0.06]"
                >
                  <span className="text-white/85 truncate pr-2">
                    {s.source_label}
                  </span>
                  <span className="font-mono font-bold text-sky-300">
                    {s.sessions}
                  </span>
                </div>
              ))
            )}
          </div>
        </div>

        <div className="rounded-2xl bg-[#0E131F] border border-white/10 p-5 space-y-3">
          <div className="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-white">
            <Smartphone className="w-4 h-4 text-violet-300" />
            <span>Dispositivos Humanos</span>
          </div>
          <div className="space-y-2">
            {(data?.devices || []).length === 0 ? (
              <div className="text-xs text-white/40">Sin datos aún.</div>
            ) : (
              (data?.devices || []).map((d, idx) => (
                <div
                  key={idx}
                  className="flex items-center justify-between text-xs py-1.5 border-b border-white/[0.06]"
                >
                  <span className="text-white/85">{d.device_type}</span>
                  <span className="font-mono font-bold text-violet-300">
                    {d.sessions} ses.
                  </span>
                </div>
              ))
            )}
          </div>
        </div>

        <div className="rounded-2xl bg-[#0E131F] border border-white/10 p-5 space-y-3">
          <div className="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-emerald-300">
            <Bot className="w-4 h-4 text-emerald-400" />
            <span>Radar Indexación SEO & IA (GEO)</span>
          </div>
          <div className="space-y-2">
            {(data?.ai_seo_bots || []).length === 0 ? (
              <div className="text-xs text-white/45 leading-relaxed">
                Los rastreos de Googlebot, GPTBot, PerplexityBot y ClaudeBot se listarán aquí separados de tus visitas humanas.
              </div>
            ) : (
              (data?.ai_seo_bots || []).map((b, idx) => (
                <div
                  key={idx}
                  className="flex items-center justify-between text-xs py-1.5 border-b border-white/[0.06]"
                >
                  <span className="text-emerald-200 font-semibold">
                    {b.bot_name}
                  </span>
                  <span className="font-mono text-white/70">
                    {b.hits} hits ({b.distinct_pages} pág.)
                  </span>
                </div>
              ))
            )}
          </div>
        </div>
      </div>

      {/* 5. RECORRIDO REAL POR SESIÓN (VISITOR JOURNEYS ANÓNIMOS) */}
      <div className="rounded-2xl bg-[#0E131F] border border-white/10 p-5 space-y-3">
        <div>
          <h2 className="text-sm font-bold text-white uppercase tracking-wider">
            Recorrido en Vivo de Visitantes Recientes (Visitor Journeys)
          </h2>
          <p className="text-xs text-white/50 mt-0.5">
            Secuencia anónima por sesión para verificar qué rutas, capítulos y llamadas a la acción recorre cada prospecto.
          </p>
        </div>

        <div className="overflow-x-auto">
          <table className="w-full text-left text-xs">
            <thead>
              <tr className="border-b border-white/10 text-white/50">
                <th className="py-2 pr-3">Inicio (UTC)</th>
                <th className="py-2 px-2">Origen / Disp.</th>
                <th className="py-2 px-2">Rutas & Capítulos Visitados</th>
                <th className="py-2 px-2">Tiempo / Scroll</th>
                <th className="py-2 pl-2">Acciones de Valor</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-white/[0.06]">
              {(data?.recent_journeys || []).length === 0 ? (
                <tr>
                  <td colSpan={5} className="py-6 text-center text-white/40">
                    Sin recorridos registrados aún. Abre cualquier página pública para verificar el registro inmediato.
                  </td>
                </tr>
              ) : (
                (data?.recent_journeys || []).map((j, idx) => (
                  <tr key={idx}>
                    <td className="py-2.5 pr-3 font-mono text-[11px] text-white/65 whitespace-nowrap">
                      {j.started_at}
                    </td>
                    <td className="py-2.5 px-2 whitespace-nowrap">
                      <div className="font-semibold text-white">
                        {j.origin_source || "Directo"}
                      </div>
                      <div className="text-[10.5px] text-white/45">
                        {j.device_type} · {j.country}
                      </div>
                    </td>
                    <td className="py-2.5 px-2">
                      <div className="font-mono text-sky-300">
                        {(j.visited_paths || "/").split(",").join(" → ")}
                      </div>
                      {j.visited_chapters && (
                        <div className="text-[11px] text-cyan-200/75 mt-0.5 flex items-center gap-1 flex-wrap">
                          <ArrowRight className="w-3 h-3 shrink-0" />
                          <span>3D: {j.visited_chapters}</span>
                        </div>
                      )}
                    </td>
                    <td className="py-2.5 px-2 whitespace-nowrap text-white/80">
                      {j.max_duration > 0 ? `${j.max_duration}s` : "Activa"}{" "}
                      {j.max_scroll > 0 ? `· ${j.max_scroll}%` : ""}
                    </td>
                    <td className="py-2.5 pl-2">
                      {j.key_actions ? (
                        <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-emerald-500/15 border border-emerald-400/30 text-[11px] text-emerald-200 font-semibold">
                          <CheckCircle2 className="w-3 h-3 text-emerald-400 shrink-0" />
                          <span>{j.key_actions}</span>
                        </span>
                      ) : (
                        <span className="text-white/35">Exploración</span>
                      )}
                    </td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
