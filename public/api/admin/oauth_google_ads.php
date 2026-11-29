<?php
/**
 * Keystone Command Console v4.5 — Conector OAuth 2.0 Unificado para Google Search Console API + Google Ads API (SOL-0411 / SOL-0415)
 * Reutiliza el Redirect URI autorizado /api/admin/oauth_google_ads.php solicitando scopes webmasters + adwords.
 */
require_once __DIR__ . '/_core.php';

AdminCore::startSecureSession();
$cfg = AdminCore::getNotificationSettings();
$host = AdminCore::safeHost();
$redirectUri = 'https://' . $host . '/api/admin/oauth_google_ads.php';

$clientId = trim((string)($cfg['google_ads_client_id'] ?? ($cfg['google_client_id'] ?? '')));
$clientSecret = trim((string)($cfg['google_ads_client_secret'] ?? ($cfg['google_client_secret'] ?? '')));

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
    $state = bin2hex(random_bytes(16));
    $_SESSION['ks_gads_oauth_state'] = $state;
    $_SESSION['ks_gads_oauth_from'] = $fromTab;

    $scopes = [
        'https://www.googleapis.com/auth/webmasters',
        'https://www.googleapis.com/auth/adwords',
        'openid',
        'email',
        'profile',
    ];

    $authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
        'client_id' => $clientId,
        'redirect_uri' => $redirectUri,
        'response_type' => 'code',
        'scope' => implode(' ', $scopes),
        'access_type' => 'offline',
        'include_granted_scopes' => 'true',
        'prompt' => 'consent',
        'state' => $state,
    ]);
    header('Location: ' . $authUrl);
    exit;
}

if (isset($_GET['code'])) {
    if (empty($_SESSION['ks_admin_user']) || !in_array($_SESSION['ks_admin_user']['role'] ?? '', ['superadmin', 'comercial'], true)) {
        header('Location: /admin/?gads_error=session_expired');
        exit;
    }
    $expectedState = (string)($_SESSION['ks_gads_oauth_state'] ?? '');
    $fromTab = (string)($_SESSION['ks_gads_oauth_from'] ?? 'growth');
    $incomingState = (string)($_GET['state'] ?? '');
    unset($_SESSION['ks_gads_oauth_state'], $_SESSION['ks_gads_oauth_from']);

    if ($expectedState === '' || !hash_equals($expectedState, $incomingState)) {
        header('Location: /admin/?gads_error=csrf_state_mismatch');
        exit;
    }

    $ch = curl_init('https://oauth2.googleapis.com/token');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'code' => trim((string)$_GET['code']),
        'client_id' => $clientId,
        'client_secret' => $clientSecret,
        'redirect_uri' => $redirectUri,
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

        AdminCore::saveSetting('notification_settings', $cfg, $_SESSION['ks_admin_user']['username']);
        AdminCore::logAudit($_SESSION['ks_admin_user']['username'], 'GOOGLE_GSC_ADS_OAUTH_OK', $cfg['google_ads_account_email'] ?? '', 'OAuth Search Console + Ads conectado');

        if ($fromTab === 'analytics') {
            header('Location: /admin/?gsc_connected=1');
        } else {
            header('Location: /admin/?gads_connected=1');
        }
        exit;
    }

    header('Location: /admin/?gads_error=token_exchange_failed');
    exit;
}

header('Location: /admin/');
exit;
