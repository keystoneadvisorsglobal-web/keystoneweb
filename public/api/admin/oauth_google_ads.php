<?php
/**
 * Keystone Command Console v4.5 — Conector OAuth 2.0 Unificado para Google Search Console API + Google Ads API (SOL-0411 / SOL-0415 / SOL-0417)
 * Utiliza exactamente el Redirect URI registrado en Google Cloud Console:
 *   https://www.keystoneadvisors.cl/admin/oauth_google.php
 * con firma criptográfica HMAC-SHA256 anti-CSRF sobre el parámetro state para soportar retorno limpio multi-host.
 */
require_once __DIR__ . '/_core.php';

AdminCore::startSecureSession();
$cfg = AdminCore::getNotificationSettings();

// Redirect URI exacto dado de alta en Google Cloud Console (36671885786-...)
$registeredRedirectUri = 'https://www.keystoneadvisors.cl/admin/oauth_google.php';

$clientId = trim((string)($cfg['google_ads_client_id'] ?? ($cfg['google_client_id'] ?? '')));
$clientSecret = trim((string)($cfg['google_ads_client_secret'] ?? ($cfg['google_client_secret'] ?? '')));

// Obtener llave HMAC interna del entorno para firmar el state OAuth sin depender de cookie cross-subdomain (www vs non-www)
$cronRow = AdminCore::getSetting('cron_secret_key');
$hmacKey = (is_array($cronRow) && !empty($cronRow['key'])) ? (string)$cronRow['key'] : '';
if ($hmacKey === '') {
    $hmacKey = 'ks_oauth_hmac_' . bin2hex(random_bytes(16));
    AdminCore::saveSetting('cron_secret_key', ['key' => $hmacKey], 'system');
}

if (($_GET['action'] ?? '') === 'connect') {
    if (empty($_SESSION['ks_admin_user']) || !in_array($_SESSION['ks_admin_user']['role'] ?? '', ['superadmin', 'comercial'], true)) {
        header('Location: /admin/?gads_error=unauthorized');
        exit;
    }
    if ($clientId === '' || $clientSecret === '') {
        header('Location: /admin/?gads_error=missing_client_credentials');
        exit;
    }

    $fromTab = ($_GET['from'] ?? '') === 'analytics' ? 'analytics' : 'growth';
    $originHost = AdminCore::safeHost();
    $statePayload = json_encode([
        'ts' => time(),
        'nonce' => bin2hex(random_bytes(8)),
        'from' => $fromTab,
        'host' => $originHost,
        'actor' => (string)($_SESSION['ks_admin_user']['username'] ?? 'keystone_admin'),
    ]);
    $b64 = rtrim(strtr(base64_encode((string)$statePayload), '+/', '-_'), '=');
    $sig = hash_hmac('sha256', $b64, $hmacKey);
    $signedState = $b64 . '.' . $sig;

    $scopes = [
        'https://www.googleapis.com/auth/webmasters',
        'https://www.googleapis.com/auth/adwords',
        'openid',
        'email',
        'profile',
    ];

    $authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
        'client_id' => $clientId,
        'redirect_uri' => $registeredRedirectUri,
        'response_type' => 'code',
        'scope' => implode(' ', $scopes),
        'access_type' => 'offline',
        'include_granted_scopes' => 'true',
        'prompt' => 'consent',
        'state' => $signedState,
    ]);
    header('Location: ' . $authUrl);
    exit;
}

if (isset($_GET['error'])) {
    header('Location: https://keystoneadvisors.cl/admin/?gads_error=' . rawurlencode((string)$_GET['error']));
    exit;
}

if (isset($_GET['code'])) {
    $incomingState = trim((string)($_GET['state'] ?? ''));
    $parts = explode('.', $incomingState, 2);
    if (count($parts) !== 2) {
        header('Location: https://keystoneadvisors.cl/admin/?gads_error=invalid_state');
        exit;
    }
    [$b64, $sig] = $parts;
    $expectedSig = hash_hmac('sha256', $b64, $hmacKey);
    if (!hash_equals($expectedSig, $sig)) {
        header('Location: https://keystoneadvisors.cl/admin/?gads_error=csrf_state_mismatch');
        exit;
    }

    $decodedState = json_decode((string)base64_decode(strtr($b64, '-_', '+/')), true);
    if (!is_array($decodedState) || abs(time() - (int)($decodedState['ts'] ?? 0)) > 900) {
        header('Location: https://keystoneadvisors.cl/admin/?gads_error=state_expired');
        exit;
    }

    $fromTab = ($decodedState['from'] ?? '') === 'analytics' ? 'analytics' : 'growth';
    $actor = (string)($decodedState['actor'] ?? 'keystone_admin');
    $targetHost = in_array($decodedState['host'] ?? '', ['dev.keystoneadvisors.cl', 'qa.keystoneadvisors.cl', 'keystoneadvisors.cl'], true)
        ? (string)$decodedState['host']
        : 'keystoneadvisors.cl';

    $ch = curl_init('https://oauth2.googleapis.com/token');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'code' => trim((string)$_GET['code']),
        'client_id' => $clientId,
        'client_secret' => $clientSecret,
        'redirect_uri' => $registeredRedirectUri,
        'grant_type' => 'authorization_code',
    ]));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    $resp = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $tok = $resp ? json_decode($resp, true) : [];
    if ($httpCode === 200 && !empty($tok['access_token'])) {
        $cfg['google_ads_access_token'] = (string)$tok['access_token'];
        if (!empty($tok['refresh_token'])) {
            $cfg['google_ads_refresh_token'] = (string)$tok['refresh_token'];
        }
        $cfg['google_ads_token_expires_at'] = time() + (int)($tok['expires_in'] ?? 3600);
        $cfg['google_oauth_scopes'] = (string)($tok['scope'] ?? '');

        $chU = curl_init('https://openidconnect.googleapis.com/v1/userinfo');
        curl_setopt($chU, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $tok['access_token']]);
        curl_setopt($chU, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($chU, CURLOPT_TIMEOUT, 6);
        $uRes = curl_exec($chU);
        curl_close($chU);
        $uJson = $uRes ? json_decode($uRes, true) : [];
        if (!empty($uJson['email'])) {
            $cfg['google_ads_account_email'] = (string)$uJson['email'];
        }

        AdminCore::saveSetting('notification_settings', $cfg, $actor);
        AdminCore::logAudit($actor, 'GOOGLE_GSC_ADS_OAUTH_OK', $cfg['google_ads_account_email'] ?? '', 'OAuth Search Console + Ads conectado');

        $flag = $fromTab === 'analytics' ? 'gsc_connected=1' : 'gads_connected=1';
        header("Location: https://{$targetHost}/admin/?{$flag}");
        exit;
    }

    header("Location: https://{$targetHost}/admin/?gads_error=token_exchange_failed");
    exit;
}

header('Location: https://keystoneadvisors.cl/admin/');
exit;
