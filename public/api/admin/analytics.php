<?php
/**
 * Keystone Command Console v4.4 — Motor Analítico de Telemetría & Embudo Comercial Espacial v2 (SOL-0410)
 * Responde si los visitantes llegan efectivamente a los capítulos 3D, landings SEO, precios y CTAs.
 */
require_once __DIR__ . '/_core.php';

AdminCore::sendHeaders();
$currentUser = AdminCore::requireAuth(['superadmin', 'comercial', 'secops']);
$db = AdminCore::db();

$days = max(1, min(365, (int)($_GET['days'] ?? 30)));
$cutoffExpr = "-{$days} days";

// 1. KPIs Globales Humanos (excluyendo bots SEO/IA para no distorsionar tasas de conversión)
$kpiStmt = $db->prepare("
    SELECT
        COUNT(DISTINCT session_id) AS unique_sessions,
        SUM(CASE WHEN event_name = 'page_view' THEN 1 ELSE 0 END) AS page_views,
        COUNT(DISTINCT CASE WHEN (page_path != '/' OR (event_name = 'chapter_view' AND chapter_label != '' AND chapter_label != 'INICIO')) THEN session_id END) AS reached_offer_sessions,
        COUNT(DISTINCT CASE WHEN (event_name IN ('pillar_dissolve', 'bec_scan_open') OR (page_path IN ('/salesforce-fsc/', '/ciberseguridad-bec/', '/keyhub-saas/', '/desarrollo-offshore/') AND scroll_pct >= 50)) THEN session_id END) AS viewed_pricing_sessions,
        COUNT(DISTINCT CASE WHEN event_name IN ('card_expand', 'cta_click', 'bec_scan_open', 'lead_submit') THEN session_id END) AS intent_sessions,
        COUNT(DISTINCT CASE WHEN event_name = 'lead_submit' OR (event_name = 'cta_click' AND cta_label LIKE '%WhatsApp%') THEN session_id END) AS converted_sessions
    FROM site_events
    WHERE device_type != 'Bot SEO/IA'
      AND created_at >= datetime('now', ?)
");
$kpiStmt->execute([$cutoffExpr]);
$k = $kpiStmt->fetch() ?: [];

$durStmt = $db->prepare("
    SELECT AVG(max_dur) FROM (
        SELECT MAX(duration_seconds) AS max_dur
        FROM site_events
        WHERE device_type != 'Bot SEO/IA'
          AND duration_seconds > 0
          AND created_at >= datetime('now', ?)
        GROUP BY session_id
    )
");
$durStmt->execute([$cutoffExpr]);
$avgDurationSec = (int)round((float)$durStmt->fetchColumn());

$uniqueSessions = (int)($k['unique_sessions'] ?? 0);
$pageViews = (int)($k['page_views'] ?? 0);
$reachedOffer = (int)($k['reached_offer_sessions'] ?? 0);
$viewedPricing = max((int)($k['viewed_pricing_sessions'] ?? 0), 0);
$intentSessions = (int)($k['intent_sessions'] ?? 0);
$convertedSessions = (int)($k['converted_sessions'] ?? 0);

// 2. Embudo Comercial de 5 Etapas
$baseDenom = max($uniqueSessions, 1);
$funnel = [
    [
        'step' => '1. Sesiones Humanas Únicas',
        'desc' => 'Visitantes reales (excluidos bots y crawlers)',
        'sessions' => $uniqueSessions,
        'pct' => $uniqueSessions > 0 ? 100 : 0,
    ],
    [
        'step' => '2. Llegaron a un Pilar 3D o Landing de Servicio',
        'desc' => 'Avanzaron más allá de la portada hacia Digital Core, DeepShield, KeyHub o Landings SEO',
        'sessions' => $reachedOffer,
        'pct' => (int)round(($reachedOffer / $baseDenom) * 100),
    ],
    [
        'step' => '3. Visualizaron Precios / Escáner BEC',
        'desc' => 'Disolvieron un emblema 3D para abrir las tarjetas o bajaron >=50% en una Landing SEO',
        'sessions' => $viewedPricing,
        'pct' => (int)round(($viewedPricing / $baseDenom) * 100),
    ],
    [
        'step' => '4. Intención Comercial Activa',
        'desc' => 'Abrieron una tarjeta de servicio, ejecutaron Escáner BEC o pincharon contacto',
        'sessions' => $intentSessions,
        'pct' => (int)round(($intentSessions / $baseDenom) * 100),
    ],
    [
        'step' => '5. Conversión Directa (Formulario o WhatsApp)',
        'desc' => 'Dejaron su correo corporativo o iniciaron conversación en WhatsApp Ejecutivo',
        'sessions' => $convertedSessions,
        'pct' => (int)round(($convertedSessions / $baseDenom) * 100),
    ],
];

// 3. Desempeño de Capítulos del Home Espacial 3D (¿Disuelven los emblemas?)
$chapStmt = $db->prepare("
    SELECT
        chapter_label,
        COUNT(DISTINCT CASE WHEN event_name = 'chapter_view' THEN session_id END) AS reached_sessions,
        COUNT(DISTINCT CASE WHEN event_name = 'pillar_dissolve' THEN session_id END) AS dissolved_sessions
    FROM site_events
    WHERE device_type != 'Bot SEO/IA'
      AND chapter_label != ''
      AND created_at >= datetime('now', ?)
    GROUP BY chapter_label
    ORDER BY reached_sessions DESC
");
$chapStmt->execute([$cutoffExpr]);
$chapters3d = $chapStmt->fetchAll();

// 4. Rendimiento por Ruta / Landing SEO (Vistas, Visitantes, Tiempo Medio y Scroll Máximo Medio)
$pagesStmt = $db->prepare("
    SELECT
        page_path,
        SUM(CASE WHEN event_name = 'page_view' THEN 1 ELSE 0 END) AS views,
        COUNT(DISTINCT session_id) AS visitors,
        ROUND(AVG(CASE WHEN duration_seconds > 0 THEN duration_seconds END), 0) AS avg_seconds,
        ROUND(AVG(CASE WHEN scroll_pct > 0 THEN scroll_pct END), 0) AS avg_scroll_pct
    FROM site_events
    WHERE device_type != 'Bot SEO/IA'
      AND created_at >= datetime('now', ?)
    GROUP BY page_path
    ORDER BY visitors DESC, views DESC
    LIMIT 12
");
$pagesStmt->execute([$cutoffExpr]);
$topPages = $pagesStmt->fetchAll();

// 5. Ranking de Interés por Tarjeta de Servicio (las 12 ofertas comerciales)
$cardsStmt = $db->prepare("
    SELECT
        card_id,
        MAX(card_title) AS card_title,
        COUNT(DISTINCT CASE WHEN event_name = 'card_expand' THEN session_id END) AS expansions,
        COUNT(DISTINCT CASE WHEN event_name = 'lead_submit' THEN session_id END) AS submissions
    FROM site_events
    WHERE device_type != 'Bot SEO/IA'
      AND card_id != ''
      AND created_at >= datetime('now', ?)
    GROUP BY card_id
    ORDER BY submissions DESC, expansions DESC
    LIMIT 12
");
$cardsStmt->execute([$cutoffExpr]);
$productRanking = $cardsStmt->fetchAll();

// 6. Fuentes de Adquisición (Referrers + UTM) y Dispositivos
$srcStmt = $db->prepare("
    SELECT
        CASE
            WHEN utm_source != '' THEN 'UTM: ' || utm_source || (CASE WHEN utm_campaign != '' THEN ' (' || utm_campaign || ')' ELSE '' END)
            WHEN referrer_host != '' THEN referrer_host
            ELSE 'Tráfico Directo / Bookmark'
        END AS source_label,
        COUNT(DISTINCT session_id) AS sessions
    FROM site_events
    WHERE device_type != 'Bot SEO/IA'
      AND event_name = 'page_view'
      AND created_at >= datetime('now', ?)
    GROUP BY source_label
    ORDER BY sessions DESC
    LIMIT 8
");
$srcStmt->execute([$cutoffExpr]);
$trafficSources = $srcStmt->fetchAll();

$devStmt = $db->prepare("
    SELECT device_type, COUNT(DISTINCT session_id) AS sessions
    FROM site_events
    WHERE device_type != 'Bot SEO/IA'
      AND created_at >= datetime('now', ?)
    GROUP BY device_type
    ORDER BY sessions DESC
");
$devStmt->execute([$cutoffExpr]);
$devices = $devStmt->fetchAll();

// 7. Radar de Indexación Bots SEO & Motores IA (GEO)
$botStmt = $db->prepare("
    SELECT
        bot_name,
        COUNT(*) AS hits,
        COUNT(DISTINCT page_path) AS distinct_pages,
        MAX(created_at) AS last_seen
    FROM site_events
    WHERE device_type = 'Bot SEO/IA'
      AND bot_name != ''
      AND created_at >= datetime('now', ?)
    GROUP BY bot_name
    ORDER BY hits DESC
    LIMIT 10
");
$botStmt->execute([$cutoffExpr]);
$aiSeoBots = $botStmt->fetchAll();

// 8. Recorrido Real de las Últimas 20 Sesiones Humanas (Visitor Journeys)
$sessStmt = $db->prepare("
    SELECT
        session_id,
        MIN(created_at) AS started_at,
        MAX(device_type) AS device_type,
        MAX(country) AS country,
        MAX(CASE WHEN referrer_host != '' THEN referrer_host WHEN utm_source != '' THEN 'utm:' || utm_source ELSE '' END) AS origin_source,
        MAX(duration_seconds) AS max_duration,
        MAX(scroll_pct) AS max_scroll,
        GROUP_CONCAT(DISTINCT page_path) AS visited_paths,
        GROUP_CONCAT(DISTINCT CASE WHEN chapter_label != '' THEN chapter_label END) AS visited_chapters,
        GROUP_CONCAT(DISTINCT CASE
            WHEN event_name = 'lead_submit' THEN 'Lead: ' || COALESCE(NULLIF(card_title, ''), 'Formulario')
            WHEN event_name = 'card_expand' THEN 'Vio oferta: ' || card_title
            WHEN event_name = 'pillar_dissolve' THEN 'Abrió Pilar: ' || chapter_label
            WHEN event_name = 'bec_scan_open' THEN 'Ejecutó Escáner BEC'
            WHEN event_name = 'cta_click' THEN 'CTA: ' || cta_label
        END) AS key_actions
    FROM site_events
    WHERE device_type != 'Bot SEO/IA'
      AND created_at >= datetime('now', ?)
    GROUP BY session_id
    ORDER BY MAX(id) DESC
    LIMIT 20
");
$sessStmt->execute([$cutoffExpr]);
$recentJourneys = $sessStmt->fetchAll();

foreach ($recentJourneys as &$rj) {
    $rj['started_at_utc'] = $rj['started_at'];
    $rj['started_at'] = AdminCore::toChileTime($rj['started_at'] ?? null);
}
unset($rj);

foreach ($aiSeoBots as &$botRow) {
    $botRow['last_seen'] = AdminCore::toChileTime($botRow['last_seen'] ?? null);
}
unset($botRow);

AdminCore::jsonOk([
    'timezone' => 'America/Santiago',
    'days' => $days,
    'summary' => [
        'unique_sessions' => $uniqueSessions,
        'page_views' => $pageViews,
        'avg_duration_sec' => $avgDurationSec,
        'reached_offer_pct' => (int)round(($reachedOffer / $baseDenom) * 100),
        'viewed_pricing_pct' => (int)round(($viewedPricing / $baseDenom) * 100),
        'converted_sessions' => $convertedSessions,
    ],
    'funnel' => $funnel,
    'chapters_3d' => $chapters3d,
    'top_pages' => $topPages,
    'product_ranking' => $productRanking,
    'traffic_sources' => $trafficSources,
    'devices' => $devices,
    'ai_seo_bots' => $aiSeoBots,
    'recent_journeys' => $recentJourneys,
]);
