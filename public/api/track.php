<?php
/**
 * Keystone Telemetry & Growth Engine — Endpoint Unificado First-Party (SOL-0342 / SOL-0410)
 * 1) GET (?o= / ?c=): Píxel y redirección segura de campañas outbound B2B.
 * 2) POST (JSON Beacon): Telemetría de navegación espacial 3D, landings SEO, scroll, tiempo activo y embudo comercial
 *    bajo Privacidad por Diseño (IP anonimizada SHA-256, sin cookies de terceros, Ley N° 19.628 / 21.719).
 */
require_once __DIR__ . '/admin/_core.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$db = AdminCore::db();

// =============================================================================
// MODO POST: INGESTA DE TELEMETRÍA WEB Y EMBUDO ESPACIAL V2 (navigator.sendBeacon)
// =============================================================================
if ($method === 'POST') {
    AdminCore::sendHeaders();
    AdminCore::enforceSameOrigin();
    AdminCore::checkRateLimit('web_telemetry_beacon', 240, 900);

    $data = AdminCore::readJsonBody();
    if (empty($data) || empty($data['event'])) {
        AdminCore::jsonError('Payload de telemetría vacío.', 400);
    }

    $pagePath = trim((string)($data['page_path'] ?? '/'));
    $pagePath = '/' . ltrim(parse_url($pagePath, PHP_URL_PATH) ?: '/', '/');
    $pagePath = substr(preg_replace('/[^a-zA-Z0-9\/_\-\.]/', '', $pagePath), 0, 120) ?: '/';

    // No registrar actividad interna de la consola administrativa
    if (strpos($pagePath, '/admin') === 0) {
        AdminCore::jsonOk(['ignored' => true]);
    }

    $allowedEvents = [
        'page_view',
        'chapter_view',
        'pillar_dissolve',
        'card_expand',
        'scroll_depth',
        'time_spent',
        'cta_click',
        'bec_scan_open',
        'lead_submit',
    ];
    $event = preg_replace('/[^a-z0-9_]/', '', strtolower(trim((string)$data['event'])));
    if (!in_array($event, $allowedEvents, true)) {
        AdminCore::jsonError('Evento no reconocido.', 422);
    }

    $sessionId = preg_replace('/[^a-zA-Z0-9_\-]/', '', substr(trim((string)($data['session_id'] ?? '')), 0, 64));
    if ($sessionId === '') {
        $sessionId = 'anon_' . substr(AdminCore::anonymizeIp(), 3, 12);
    }

    $chapterLabel = mb_substr(trim((string)($data['chapter_label'] ?? '')), 0, 80);
    $cardId = preg_replace('/[^a-zA-Z0-9_\-]/', '', substr(trim((string)($data['card_id'] ?? '')), 0, 40));
    $cardTitle = mb_substr(trim((string)($data['card_title'] ?? '')), 0, 100);
    $ctaLabel = mb_substr(trim((string)($data['cta_label'] ?? '')), 0, 100);
    $scrollPct = max(0, min(100, (int)($data['scroll_pct'] ?? 0)));
    $durationSec = max(0, min(7200, (int)($data['duration_seconds'] ?? 0)));

    $rawRef = trim((string)($data['referrer'] ?? ''));
    $refHost = '';
    if ($rawRef !== '') {
        $parsedHost = strtolower((string)(parse_url($rawRef, PHP_URL_HOST) ?? ''));
        $ownHost = AdminCore::safeHost();
        if ($parsedHost !== '' && $parsedHost !== $ownHost && strpos($parsedHost, 'keystoneadvisors.cl') === false) {
            $refHost = substr(preg_replace('/^www\./', '', $parsedHost), 0, 100);
        }
    }

    $utmSource = preg_replace('/[^a-zA-Z0-9_\-\.]/', '', substr(strtolower(trim((string)($data['utm_source'] ?? ''))), 0, 50));
    $utmMedium = preg_replace('/[^a-zA-Z0-9_\-\.]/', '', substr(strtolower(trim((string)($data['utm_medium'] ?? ''))), 0, 50));
    $utmCampaign = preg_replace('/[^a-zA-Z0-9_\-\.]/', '', substr(strtolower(trim((string)($data['utm_campaign'] ?? ''))), 0, 80));

    // Clasificación Dispositivo vs. Rastreadores SEO & Motores IA (GEO)
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    $uaLower = strtolower($ua);
    $botName = '';
    $botSignatures = [
        'googlebot' => 'Googlebot',
        'bingbot' => 'Bingbot',
        'gptbot' => 'GPTBot (OpenAI)',
        'oai-searchbot' => 'SearchGPT (OpenAI)',
        'chatgpt-user' => 'ChatGPT',
        'claudebot' => 'ClaudeBot (Anthropic)',
        'anthropic-ai' => 'Anthropic AI',
        'perplexitybot' => 'PerplexityBot',
        'applebot' => 'Applebot',
        'linkedinbot' => 'LinkedInBot',
        'facebookexternalhit' => 'Meta Crawler',
        'twitterbot' => 'X/TwitterBot',
    ];
    foreach ($botSignatures as $sig => $label) {
        if (strpos($uaLower, $sig) !== false) {
            $botName = $label;
            break;
        }
    }
    if ($botName === '' && preg_match('/(bot|crawler|spider|slurp|headless)/i', $ua)) {
        $botName = 'Otro Bot/Crawler';
    }

    if ($botName !== '') {
        $deviceType = 'Bot SEO/IA';
    } elseif (preg_match('/(ipad|tablet)/i', $ua)) {
        $deviceType = 'Tablet';
    } elseif (preg_match('/(mobi|android|iphone)/i', $ua)) {
        $deviceType = 'Móvil';
    } else {
        $deviceType = 'Escritorio';
    }

    $country = strtoupper(preg_replace('/[^a-zA-Z]/', '', substr((string)($_SERVER['HTTP_CF_IPCOUNTRY'] ?? ($_SERVER['GEOIP_COUNTRY_CODE'] ?? 'CL')), 0, 3))) ?: 'CL';
    $ipHash = AdminCore::anonymizeIp();

    $ins = $db->prepare("
        INSERT INTO site_events (
            session_id, event_name, page_path, chapter_label, card_id, card_title,
            cta_label, scroll_pct, duration_seconds, referrer_host, utm_source,
            utm_medium, utm_campaign, device_type, bot_name, country, ip_hash
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $ins->execute([
        $sessionId,
        $event,
        $pagePath,
        $chapterLabel,
        $cardId,
        $cardTitle,
        $ctaLabel,
        $scrollPct,
        $durationSec,
        $refHost,
        $utmSource,
        $utmMedium,
        $utmCampaign,
        $deviceType,
        $botName,
        $country,
        $ipHash,
    ]);

    AdminCore::jsonOk(['recorded' => true]);
}

// =============================================================================
// MODO GET: PÍXEL DE APERTURA Y REDIRECCIÓN SEGURA OUTBOUND B2B
// =============================================================================
if (!empty($_GET['o'])) {
    $tok = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$_GET['o']);
    if ($tok !== '') {
        $stmt = $db->prepare("
            UPDATE outbound_dispatches
            SET status = CASE WHEN status = 'SENT' THEN 'OPENED' ELSE status END,
                opened_at = COALESCE(opened_at, CURRENT_TIMESTAMP)
            WHERE track_token = ?
        ");
        $stmt->execute([$tok]);
    }
    header('Content-Type: image/gif');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    echo base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
    exit;
}

if (!empty($_GET['c'])) {
    $tok = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$_GET['c']);
    if ($tok !== '') {
        $stmt = $db->prepare("
            UPDATE outbound_dispatches
            SET status = 'CLICKED',
                opened_at = COALESCE(opened_at, CURRENT_TIMESTAMP),
                clicked_at = COALESCE(clicked_at, CURRENT_TIMESTAMP)
            WHERE track_token = ?
        ");
        $stmt->execute([$tok]);
    }
    $proto = 'https';
    $host = AdminCore::safeHost();
    $dest = "{$proto}://{$host}/";
    $allowedDest = ['trust', 'shield/portal', 'salesforce-fsc', 'ciberseguridad-bec', 'keyhub-saas', 'desarrollo-offshore'];
    if (!empty($_GET['p']) && in_array($_GET['p'], $allowedDest, true)) {
        $dest .= $_GET['p'] . '/';
        if ($_GET['p'] === 'trust' && !empty($_GET['d'])) {
            $cleanDom = preg_replace('/[^a-zA-Z0-9\.\-]/', '', substr((string)$_GET['d'], 0, 120));
            if ($cleanDom !== '') {
                $dest .= '?domain=' . rawurlencode($cleanDom);
            }
        }
    }
    header('Location: ' . $dest, true, 302);
    exit;
}

if (!empty($_GET['optout']) || !empty($_POST['optout_confirm'])) {
    $rawTok = !empty($_POST['optout_confirm']) ? (string)$_POST['optout_confirm'] : (string)$_GET['optout'];
    $tok = preg_replace('/[^a-zA-Z0-9_-]/', '', $rawTok);
    header('Content-Type: text/html; charset=utf-8');

    // Solo ejecutar la baja real cuando el usuario humano confirma vía POST (bloquea robots SafeLinks/Mimecast en GET)
    if ($method === 'POST' && $tok !== '') {
        $st = $db->prepare("SELECT lead_id FROM outbound_dispatches WHERE track_token = ? LIMIT 1");
        $st->execute([$tok]);
        $lid = (int)($st->fetchColumn() ?: 0);
        if ($lid > 0) {
            $db->prepare("UPDATE micro_leads SET cadence_status = 'PAUSED', notes = COALESCE(notes, '') || ' · [Opt-out confirmado por usuario]', updated_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$lid]);
        }
        echo "<!doctype html><html lang='es'><body style='font-family:Arial,sans-serif;background:#080B11;color:#F8FAFC;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;'><div style='max-width:440px;padding:28px;border:1px solid #1E293B;border-radius:14px;text-align:center;'><h2 style='font-size:17px;margin:0 0 8px;'>Preferencia registrada</h2><p style='font-size:13px;color:#94A3B8;margin:0;'>Hemos detenido los recordatorios automáticos para su correo corporativo.</p></div></body></html>";
        exit;
    }

    $safeTok = htmlspecialchars($tok, ENT_QUOTES, 'UTF-8');
    echo "<!doctype html><html lang='es'><body style='font-family:Arial,sans-serif;background:#080B11;color:#F8FAFC;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;'><div style='max-width:440px;padding:28px;border:1px solid #1E293B;border-radius:14px;text-align:center;'><h2 style='font-size:17px;margin:0 0 10px;'>Confirmar baja de recordatorios</h2><p style='font-size:13px;color:#94A3B8;margin:0 0 18px;'>Para evitar desuscripciones accidentales por filtros automáticos de seguridad, confirme haciendo clic en el botón inferior.</p><form method='POST'><input type='hidden' name='optout_confirm' value='{$safeTok}'/><button type='submit' style='background:#38BDF8;color:#020617;border:0;padding:10px 20px;border-radius:8px;font-weight:bold;font-size:13px;cursor:pointer;'>Confirmar baja</button></form></div></body></html>";
    exit;
}

http_response_code(204);
exit;
