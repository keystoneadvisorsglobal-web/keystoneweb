<?php
/**
 * Keystone Command Console v4.5 — Conector Directo Google Search Console API v3 + URL Inspection v1 + Auditoría SEO On-Page (SOL-0415)
 */
require_once __DIR__ . '/_core.php';

AdminCore::sendHeaders();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$me = AdminCore::requireAuth(['superadmin', 'comercial']);

const KS_CANONICAL_BASE = 'https://keystoneadvisors.cl';
const KS_CANONICAL_PATHS = [
    '/',
    '/salesforce-fsc/',
    '/ciberseguridad-bec/',
    '/keyhub-saas/',
    '/desarrollo-offshore/',
    '/trust/',
];

/**
 * Obtiene un Access Token vigente de Google OAuth verificando si incluye scope de Search Console (webmasters).
 */
function ksGetSearchConsoleToken(): array {
    $cfg = AdminCore::getNotificationSettings();
    $clientId = trim((string)($cfg['google_ads_client_id'] ?? ($cfg['google_client_id'] ?? '')));
    $clientSecret = trim((string)($cfg['google_ads_client_secret'] ?? ($cfg['google_client_secret'] ?? '')));
    $refreshToken = trim((string)($cfg['google_ads_refresh_token'] ?? ''));

    if ($clientId === '' || $clientSecret === '' || $refreshToken === '') {
        return [
            'ok' => false,
            'reason' => 'not_configured',
            'message' => 'Falta autorizar el conector OAuth de Google Search Console.',
            'account_email' => (string)($cfg['google_ads_account_email'] ?? ''),
        ];
    }

    $ch = curl_init('https://oauth2.googleapis.com/token');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'client_id' => $clientId,
        'client_secret' => $clientSecret,
        'refresh_token' => $refreshToken,
        'grant_type' => 'refresh_token',
    ]));
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $json = $raw ? json_decode($raw, true) : [];
    if ($code !== 200 || empty($json['access_token'])) {
        return [
            'ok' => false,
            'reason' => 'token_expired',
            'message' => 'El token OAuth anterior expiró o fue revocado. Pulse "Conectar Search Console (OAuth)" para renovarlo en 1 clic.',
            'account_email' => (string)($cfg['google_ads_account_email'] ?? ''),
        ];
    }

    $scopeStr = (string)($json['scope'] ?? ($cfg['google_oauth_scopes'] ?? ''));
    if ($scopeStr !== '' && stripos($scopeStr, 'webmasters') === false) {
        return [
            'ok' => false,
            'reason' => 'missing_scope',
            'message' => 'La sesión OAuth actual solo tiene permiso de Google Ads. Pulse "Conectar Search Console (OAuth)" para habilitar lectura y envío de Sitemaps.',
            'account_email' => (string)($cfg['google_ads_account_email'] ?? ''),
        ];
    }

    return [
        'ok' => true,
        'access_token' => (string)$json['access_token'],
        'account_email' => (string)($cfg['google_ads_account_email'] ?? ''),
    ];
}

function ksGscHttpRequest(string $url, string $token, string $httpMethod = 'GET', ?array $jsonBody = null): array {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $httpMethod);
    $headers = [
        'Authorization: Bearer ' . $token,
        'Accept: application/json',
    ];
    if ($jsonBody !== null) {
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($jsonBody));
    } elseif ($httpMethod === 'PUT' || $httpMethod === 'POST') {
        $headers[] = 'Content-Length: 0';
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    return [
        'code' => $code,
        'err' => $err,
        'body' => $raw ? json_decode($raw, true) : null,
        'raw' => $raw,
    ];
}

/**
 * Auditoría técnica local instantánea sobre los archivos exportados del sitio v2.
 */
function ksRunLocalSeoAudit(): array {
    $docRoot = dirname(__DIR__, 2);
    $pages = [];
    $passedChecks = 0;
    $totalChecks = 0;

    foreach (KS_CANONICAL_PATHS as $path) {
        $htmlFile = ($path === '/')
            ? $docRoot . '/index.html'
            : $docRoot . rtrim($path, '/') . '/index.html';

        $exists = is_readable($htmlFile);
        $html = $exists ? (string)file_get_contents($htmlFile) : '';

        $title = '';
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $m)) {
            $title = html_entity_decode(trim(strip_tags($m[1])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        $desc = '';
        if (preg_match('/<meta\s+name=["\']description["\']\s+content=["\'](.*?)["\']/is', $html, $m)
            || preg_match('/<meta\s+content=["\'](.*?)["\']\s+name=["\']description["\']/is', $html, $m)) {
            $desc = html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        $canonical = '';
        if (preg_match('/<link\s+rel=["\']canonical["\']\s+href=["\'](.*?)["\']/is', $html, $m)
            || preg_match('/<link\s+href=["\'](.*?)["\']\s+rel=["\']canonical["\']/is', $html, $m)) {
            $canonical = trim($m[1]);
        }
        $hasH1 = (bool)preg_match('/<h1[\s>]/i', $html);
        $hasJsonLd = (stripos($html, 'application/ld+json') !== false);

        $expectedCan = KS_CANONICAL_BASE . $path;
        $titleLen = mb_strlen($title);
        $descLen = mb_strlen($desc);
        $titleOk = ($title !== '' && $titleLen <= 68);
        $descOk = ($desc !== '' && $descLen <= 165);
        $canOk = ($canonical === $expectedCan);

        $issues = [];
        if (!$exists) $issues[] = 'Archivo HTML no encontrado';
        if ($title === '') $issues[] = 'Falta <title>';
        elseif ($titleLen > 68) $issues[] = "Title largo ({$titleLen}c > 68c máx.)";
        if ($desc === '') $issues[] = 'Falta meta description';
        elseif ($descLen > 165) $issues[] = "Meta description larga ({$descLen}c > 165c máx.)";
        if (!$canOk) $issues[] = 'Canonical distinta a ' . $expectedCan;
        if (!$hasH1) $issues[] = 'Falta encabezado H1';
        if (!$hasJsonLd) $issues[] = 'Falta Schema JSON-LD';

        $checks = [
            $exists,
            $titleOk,
            $descOk,
            $canOk,
            $hasH1,
            $hasJsonLd,
        ];
        foreach ($checks as $ok) {
            $totalChecks++;
            if ($ok) {
                $passedChecks++;
            }
        }

        $pages[] = [
            'path' => $path,
            'url' => $expectedCan,
            'exists' => $exists,
            'title' => $title,
            'title_len' => $titleLen,
            'title_ok' => $titleOk,
            'desc_len' => $descLen,
            'desc_ok' => $descOk,
            'canonical' => $canonical,
            'canonical_ok' => $canOk,
            'has_h1' => $hasH1,
            'has_jsonld' => $hasJsonLd,
            'issues' => $issues,
        ];
    }

    $hasSitemap = is_readable($docRoot . '/sitemap.xml');
    $hasRobots = is_readable($docRoot . '/robots.txt');
    $hasLlms = is_readable($docRoot . '/llms.txt');
    $totalChecks += 3;
    if ($hasSitemap) $passedChecks++;
    if ($hasRobots) $passedChecks++;
    if ($hasLlms) $passedChecks++;

    $score = $totalChecks > 0 ? (int)round(($passedChecks / $totalChecks) * 100) : 100;

    return [
        'score' => $score,
        'passed_checks' => $passedChecks,
        'total_checks' => $totalChecks,
        'has_sitemap' => $hasSitemap,
        'has_robots' => $hasRobots,
        'has_llms_txt' => $hasLlms,
        'pages' => $pages,
    ];
}

function ksResolveBestProperty(string $token): string {
    $res = ksGscHttpRequest('https://www.googleapis.com/webmasters/v3/sites', $token, 'GET');
    $entries = $res['body']['siteEntry'] ?? [];
    $available = [];
    if (is_array($entries)) {
        foreach ($entries as $e) {
            if (!empty($e['siteUrl'])) {
                $available[] = (string)$e['siteUrl'];
            }
        }
    }
    foreach (['https://keystoneadvisors.cl/', 'sc-domain:keystoneadvisors.cl', 'https://www.keystoneadvisors.cl/'] as $pref) {
        if (in_array($pref, $available, true)) {
            return $pref;
        }
    }
    return 'https://keystoneadvisors.cl/';
}

if ($method === 'GET') {
    $action = $_GET['action'] ?? 'overview';
    $days = max(7, min(90, (int)($_GET['days'] ?? 28)));

    if ($action === 'overview') {
        $audit = ksRunLocalSeoAudit();
        $tok = ksGetSearchConsoleToken();

        if (!$tok['ok']) {
            AdminCore::jsonOk([
                'connected' => false,
                'reason' => $tok['reason'],
                'message' => $tok['message'],
                'account_email' => $tok['account_email'],
                'connect_url' => '/api/admin/oauth_google_ads.php?action=connect&from=analytics',
                'local_audit' => $audit,
            ]);
        }

        $token = $tok['access_token'];
        $siteUrl = ksResolveBestProperty($token);
        $encSite = rawurlencode($siteUrl);

        // 1. Sitemaps
        $smRes = ksGscHttpRequest("https://www.googleapis.com/webmasters/v3/sites/{$encSite}/sitemaps", $token, 'GET');
        $sitemaps = $smRes['body']['sitemap'] ?? [];

        // 2. Search Analytics Summary
        $endDate = date('Y-m-d', strtotime('-2 days'));
        $startDate = date('Y-m-d', strtotime('-' . ($days + 2) . ' days'));

        $totRes = ksGscHttpRequest("https://www.googleapis.com/webmasters/v3/sites/{$encSite}/searchAnalytics/query", $token, 'POST', [
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);
        $totRow = $totRes['body']['rows'][0] ?? ['clicks' => 0, 'impressions' => 0, 'ctr' => 0, 'position' => 0];

        // 3. Top Queries
        $qRes = ksGscHttpRequest("https://www.googleapis.com/webmasters/v3/sites/{$encSite}/searchAnalytics/query", $token, 'POST', [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'dimensions' => ['query'],
            'rowLimit' => 12,
        ]);

        // 4. Top Pages
        $pRes = ksGscHttpRequest("https://www.googleapis.com/webmasters/v3/sites/{$encSite}/searchAnalytics/query", $token, 'POST', [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'dimensions' => ['page'],
            'rowLimit' => 12,
        ]);

        if ($totRes['code'] === 403) {
            $apiErrMsg = (string)($totRes['body']['error']['message'] ?? '');
            $isServiceDisabled = stripos($apiErrMsg, 'has not been used') !== false || stripos($apiErrMsg, 'disabled') !== false;
            AdminCore::jsonOk([
                'connected' => false,
                'oauth_authorized' => true,
                'reason' => $isServiceDisabled ? 'api_service_disabled' : 'insufficient_scope_or_property',
                'message' => $isServiceDisabled
                    ? 'OAuth autorizado (' . $tok['account_email'] . '), pero Google Search Console API aún está propagando su activación en Google Cloud. Recargue en 1 minuto.'
                    : 'OAuth autorizado (' . $tok['account_email'] . '), pero esta cuenta no figura como propietaria de ' . $siteUrl . ' en Google Search Console.',
                'account_email' => $tok['account_email'],
                'connect_url' => '/api/admin/oauth_google_ads.php?action=connect&from=analytics',
                'local_audit' => $audit,
            ]);
        }

        AdminCore::jsonOk([
            'connected' => true,
            'oauth_authorized' => true,
            'property' => $siteUrl,
            'account_email' => $tok['account_email'],
            'connect_url' => '/api/admin/oauth_google_ads.php?action=connect&from=analytics',
            'period' => ['start' => $startDate, 'end' => $endDate, 'days' => $days],
            'totals' => [
                'clicks' => (int)round((float)($totRow['clicks'] ?? 0)),
                'impressions' => (int)round((float)($totRow['impressions'] ?? 0)),
                'ctr_pct' => round(((float)($totRow['ctr'] ?? 0)) * 100, 2),
                'avg_position' => round((float)($totRow['position'] ?? 0), 1),
            ],
            'sitemaps' => is_array($sitemaps) ? $sitemaps : [],
            'top_queries' => $qRes['body']['rows'] ?? [],
            'top_pages' => $pRes['body']['rows'] ?? [],
            'local_audit' => $audit,
        ]);
    }

    AdminCore::jsonError('Acción GET no reconocida.', 400);
}

if ($method === 'POST') {
    AdminCore::enforceSameOrigin();
    $body = AdminCore::readJsonBody();
    $action = trim((string)($body['action'] ?? ''));

    $tok = ksGetSearchConsoleToken();
    if (!$tok['ok']) {
        AdminCore::jsonError($tok['message'], 400);
    }
    $token = $tok['access_token'];
    $siteUrl = ksResolveBestProperty($token);
    $encSite = rawurlencode($siteUrl);

    if ($action === 'submit_sitemap') {
        $sitemapUrl = KS_CANONICAL_BASE . '/sitemap.xml';
        $encSm = rawurlencode($sitemapUrl);
        $res = ksGscHttpRequest("https://www.googleapis.com/webmasters/v3/sites/{$encSite}/sitemaps/{$encSm}", $token, 'PUT');
        if ($res['code'] >= 200 && $res['code'] < 300) {
            AdminCore::logAudit($me['username'], 'GSC_SITEMAP_SUBMIT', $sitemapUrl, "Enviado a propiedad {$siteUrl}");
            AdminCore::jsonOk([
                'message' => "Sitemap {$sitemapUrl} enviado exitosamente a Google Search Console ({$siteUrl}).",
            ]);
        }
        $apiErr = $res['body']['error']['message'] ?? ("HTTP " . $res['code']);
        AdminCore::jsonError("Search Console rechazó el envío del sitemap: {$apiErr}", 422);
    }

    if ($action === 'inspect_urls') {
        $results = [];
        foreach (KS_CANONICAL_PATHS as $path) {
            $fullUrl = KS_CANONICAL_BASE . $path;
            $ins = ksGscHttpRequest('https://searchconsole.googleapis.com/v1/urlInspection/index:inspect', $token, 'POST', [
                'inspectionUrl' => $fullUrl,
                'siteUrl' => $siteUrl,
                'languageCode' => 'es-419',
            ]);
            $idxRes = $ins['body']['inspectionResult']['indexStatusResult'] ?? [];
            $results[] = [
                'url' => $fullUrl,
                'verdict' => (string)($idxRes['verdict'] ?? ($ins['code'] === 200 ? 'UNKNOWN' : 'ERROR_' . $ins['code'])),
                'coverage_state' => (string)($idxRes['coverageState'] ?? ($ins['body']['error']['message'] ?? 'Sin datos')),
                'last_crawl_time' => (string)($idxRes['lastCrawlTime'] ?? ''),
                'google_canonical' => (string)($idxRes['googleCanonical'] ?? ''),
                'indexing_state' => (string)($idxRes['indexingState'] ?? ''),
            ];
        }
        AdminCore::logAudit($me['username'], 'GSC_URL_INSPECT', $siteUrl, 'Inspección en vivo de 6 URLs canónicas');
        AdminCore::jsonOk(['inspections' => $results]);
    }

    AdminCore::jsonError('Acción POST no reconocida.', 400);
}

AdminCore::jsonError('Método HTTP no permitido.', 405);
