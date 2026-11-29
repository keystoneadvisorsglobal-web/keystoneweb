<?php
/**
 * Keystone Command Console v4.5 — Configuración y Pruebas en Vivo de SMTP Titan, DMARC RUA IMAP, WhatsApp Evolution API, Google SSO, Google Ads API, LinkedIn API & Motores IA (SOL-0342 / SOL-0411)
 */
require_once __DIR__ . '/_core.php';

AdminCore::sendHeaders();
$currentUser = AdminCore::requireAuth(['superadmin']);
$db = AdminCore::db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $cfg = AdminCore::getNotificationSettings();
    $maskedCfg = $cfg;

    $maskedCfg['has_smtp_pass'] = !empty($cfg['smtp_pass']);
    $maskedCfg['smtp_pass'] = '';

    $maskedCfg['dmarc_rua_host'] = trim((string)($cfg['dmarc_rua_host'] ?? str_replace('smtp.', 'imap.', (string)($cfg['smtp_host'] ?? 'imap.titan.email'))));
    $maskedCfg['has_rua_pass'] = !empty($cfg['dmarc_rua_pass']);
    $maskedCfg['dmarc_rua_pass'] = '';

    $maskedCfg['has_wa_key'] = !empty($cfg['whatsapp_api_key']);
    $maskedCfg['whatsapp_api_key'] = '';

    $maskedCfg['has_google_secret'] = !empty($cfg['google_client_secret']);
    $maskedCfg['google_client_secret'] = '';

    $maskedCfg['has_linkedin_token'] = !empty($cfg['linkedin_access_token']);
    $maskedCfg['linkedin_access_token'] = '';

    $maskedCfg['google_ads_customer_id'] = trim((string)($cfg['google_ads_customer_id'] ?? '396-771-8344'));
    $maskedCfg['google_ads_login_customer_id'] = trim((string)($cfg['google_ads_login_customer_id'] ?? ''));
    $maskedCfg['google_ads_account_name'] = trim((string)($cfg['google_ads_account_name'] ?? 'Keystone Advisors'));
    $maskedCfg['google_ads_account_email'] = trim((string)($cfg['google_ads_account_email'] ?? ''));
    $maskedCfg['google_ads_client_id'] = trim((string)($cfg['google_ads_client_id'] ?? ($cfg['google_client_id'] ?? '')));
    $maskedCfg['has_gads_secret'] = !empty($cfg['google_ads_client_secret']) || !empty($cfg['google_client_secret']);
    $maskedCfg['google_ads_client_secret'] = '';
    $maskedCfg['has_gads_refresh_token'] = !empty($cfg['google_ads_refresh_token']);
    $maskedCfg['google_ads_refresh_token'] = '';
    $maskedCfg['has_gads_dev_token'] = !empty($cfg['google_ads_developer_token']);
    $maskedCfg['google_ads_developer_token'] = '';

    $maskedCfg['has_groq_key'] = !empty($cfg['groq_api_key']);
    $maskedCfg['groq_api_key'] = '';
    $maskedCfg['has_google_ai_key'] = !empty($cfg['google_ai_api_key']);
    $maskedCfg['google_ai_api_key'] = '';
    $maskedCfg['cf_account_id'] = trim((string)($cfg['cf_account_id'] ?? ''));
    $maskedCfg['has_cf_token'] = !empty($cfg['cf_ai_token']);
    $maskedCfg['cf_ai_token'] = '';

    unset($maskedCfg['google_ads_access_token'], $maskedCfg['google_ads_token_expires_at']);

    $logs = $db->query("SELECT id, channel, recipient, subject_or_ref, status, detail, created_at FROM dispatch_logs ORDER BY id DESC LIMIT 30")->fetchAll();

    AdminCore::jsonOk([
        'settings' => $maskedCfg,
        'dispatch_logs' => $logs,
    ]);
}

if ($method === 'POST') {
    $body = AdminCore::readJsonBody();
    $action = trim((string)($body['action'] ?? 'save'));
    $currentCfg = AdminCore::getNotificationSettings();

    if ($action === 'save') {
        $in = is_array($body['settings'] ?? null) ? $body['settings'] : [];
        $updated = array_merge($currentCfg, [
            'smtp_enabled' => (bool)($in['smtp_enabled'] ?? true),
            'smtp_host' => trim((string)($in['smtp_host'] ?? ($currentCfg['smtp_host'] ?? 'smtp.titan.email'))),
            'smtp_port' => (int)($in['smtp_port'] ?? ($currentCfg['smtp_port'] ?? 465)),
            'smtp_user' => trim((string)($in['smtp_user'] ?? ($currentCfg['smtp_user'] ?? ''))),
            'smtp_pass' => !empty($in['smtp_pass']) ? (string)$in['smtp_pass'] : ($currentCfg['smtp_pass'] ?? ''),
            'smtp_from' => trim((string)($in['smtp_from'] ?? ($currentCfg['smtp_from'] ?? ''))),
            'smtp_name' => trim((string)($in['smtp_name'] ?? ($currentCfg['smtp_name'] ?? 'Keystone Advisors Global'))),
            'sales_alert_email' => trim((string)($in['sales_alert_email'] ?? ($currentCfg['sales_alert_email'] ?? 'contacto@keystoneadvisors.cl'))),
            'send_prospect_autoresponder' => (bool)($in['send_prospect_autoresponder'] ?? true),
            'dmarc_rua_host' => trim((string)($in['dmarc_rua_host'] ?? ($currentCfg['dmarc_rua_host'] ?? 'imap.titan.email'))),
            'dmarc_rua_user' => trim((string)($in['dmarc_rua_user'] ?? ($currentCfg['dmarc_rua_user'] ?? 'dmarc-rua@keystoneadvisors.cl'))),
            'dmarc_rua_pass' => !empty($in['dmarc_rua_pass']) ? (string)$in['dmarc_rua_pass'] : ($currentCfg['dmarc_rua_pass'] ?? ''),
            'whatsapp_enabled' => (bool)($in['whatsapp_enabled'] ?? true),
            'whatsapp_gateway_url' => trim((string)($in['whatsapp_gateway_url'] ?? ($currentCfg['whatsapp_gateway_url'] ?? ''))),
            'whatsapp_api_key' => !empty($in['whatsapp_api_key']) ? trim((string)$in['whatsapp_api_key']) : ($currentCfg['whatsapp_api_key'] ?? ''),
            'whatsapp_instance' => trim((string)($in['whatsapp_instance'] ?? ($currentCfg['whatsapp_instance'] ?? 'keystone-general'))),
            'whatsapp_alert_phone' => preg_replace('/[^0-9]/', '', (string)($in['whatsapp_alert_phone'] ?? ($currentCfg['whatsapp_alert_phone'] ?? '56930640431'))),
            'google_sso_enabled' => (bool)($in['google_sso_enabled'] ?? true),
            'google_allowed_domain' => trim((string)($in['google_allowed_domain'] ?? 'keystoneadvisors.cl')),
            'google_client_id' => trim((string)($in['google_client_id'] ?? ($currentCfg['google_client_id'] ?? ''))),
            'google_client_secret' => !empty($in['google_client_secret']) ? trim((string)$in['google_client_secret']) : ($currentCfg['google_client_secret'] ?? ''),
            'linkedin_access_token' => !empty($in['linkedin_access_token']) ? trim((string)$in['linkedin_access_token']) : ($currentCfg['linkedin_access_token'] ?? ''),
            'linkedin_org_urn' => trim((string)($in['linkedin_org_urn'] ?? ($currentCfg['linkedin_org_urn'] ?? ''))),
            'google_ads_customer_id' => trim((string)($in['google_ads_customer_id'] ?? ($currentCfg['google_ads_customer_id'] ?? '396-771-8344'))),
            'google_ads_login_customer_id' => trim((string)($in['google_ads_login_customer_id'] ?? ($currentCfg['google_ads_login_customer_id'] ?? ''))),
            'google_ads_developer_token' => !empty($in['google_ads_developer_token']) ? trim((string)$in['google_ads_developer_token']) : ($currentCfg['google_ads_developer_token'] ?? ''),
            'google_ads_client_id' => trim((string)($in['google_ads_client_id'] ?? ($currentCfg['google_ads_client_id'] ?? ''))),
            'google_ads_client_secret' => !empty($in['google_ads_client_secret']) ? trim((string)$in['google_ads_client_secret']) : ($currentCfg['google_ads_client_secret'] ?? ''),
            'groq_api_key' => !empty($in['groq_api_key']) ? trim((string)$in['groq_api_key']) : ($currentCfg['groq_api_key'] ?? ''),
            'google_ai_api_key' => !empty($in['google_ai_api_key']) ? trim((string)$in['google_ai_api_key']) : ($currentCfg['google_ai_api_key'] ?? ''),
            'cf_account_id' => trim((string)($in['cf_account_id'] ?? ($currentCfg['cf_account_id'] ?? ''))),
            'cf_ai_token' => !empty($in['cf_ai_token']) ? trim((string)$in['cf_ai_token']) : ($currentCfg['cf_ai_token'] ?? ''),
            '_mkt_hydrated_v45' => true,
        ]);

        AdminCore::saveSetting('notification_settings', $updated, $currentUser['username']);
        AdminCore::logAudit($currentUser['username'], 'NOTIF_CONFIG_SAVE', 'channels_oauth', 'Parámetros SMTP, WhatsApp, RUA, Google Ads, LinkedIn e IA actualizados');
        AdminCore::jsonOk(['message' => 'Configuración integral de canales, casilla RUA, Google Ads e IA guardada.']);
    }

    if ($action === 'test_smtp') {
        $to = trim((string)($body['to_email'] ?? ($currentCfg['sales_alert_email'] ?? '')));
        $html = "<div style='font-family:Arial,sans-serif;background:#0A0E15;color:#fff;padding:24px;border-radius:12px;'>"
            . "<h3 style='margin-top:0;color:#a78bfa;'>Prueba Operativa SMTP · Keystone Command Console v4.5</h3>"
            . "<p style='color:#cbd5e1;font-size:13px;'>Este mensaje certifica que el despacho autenticado desde <strong>{$currentCfg['smtp_host']}:{$currentCfg['smtp_port']}</strong> está 100% operativo.</p>"
            . "</div>";
        $res = AdminCore::sendSmtpEmail($to, 'Keystone Console v4.5 | Prueba Operativa SMTP', $html, $currentCfg);
        if (!$res['success']) {
            AdminCore::jsonError($res['error'] ?? 'Fallo prueba SMTP', 500);
        }
        AdminCore::logAudit($currentUser['username'], 'SMTP_TEST', $to, 'Despacho de prueba exitoso');
        AdminCore::jsonOk(['message' => "Correo de prueba entregado a {$to}."]);
    }

    if ($action === 'test_whatsapp') {
        $phone = trim((string)($body['to_phone'] ?? ($currentCfg['whatsapp_alert_phone'] ?? '')));
        $msg = "*KEYSTONE COMMAND CONSOLE v4.5*\nPrueba operativa de enlace Evolution API verificada con éxito (" . date('H:i:s') . ").";
        $res = AdminCore::sendWhatsAppAlert($phone, $msg, $currentCfg);
        if (!$res['success']) {
            AdminCore::jsonError($res['error'] ?? 'Fallo prueba WhatsApp', 500);
        }
        AdminCore::logAudit($currentUser['username'], 'WHATSAPP_TEST', $phone, 'Despacho WhatsApp de prueba exitoso');
        AdminCore::jsonOk(['message' => "Mensaje WhatsApp despachado a +{$phone}."]);
    }

    if ($action === 'test_rua_imap') {
        if (!function_exists('imap_open')) {
            AdminCore::jsonError('Extensión PHP IMAP no disponible en el servidor.', 500);
        }
        $ruaHost = trim((string)($body['dmarc_rua_host'] ?? ($currentCfg['dmarc_rua_host'] ?? str_replace('smtp.', 'imap.', (string)($currentCfg['smtp_host'] ?? 'imap.titan.email')))));
        $ruaUser = trim((string)($body['dmarc_rua_user'] ?? ($currentCfg['dmarc_rua_user'] ?? ($currentCfg['smtp_user'] ?? ''))));
        $ruaPass = !empty($body['dmarc_rua_pass']) ? (string)$body['dmarc_rua_pass'] : (string)($currentCfg['dmarc_rua_pass'] ?: ($currentCfg['smtp_pass'] ?? ''));

        if ($ruaHost === '' || $ruaUser === '' || $ruaPass === '') {
            AdminCore::jsonError('Complete Servidor IMAP, Casilla RUA y Clave antes de probar.', 422);
        }

        $mbox = @imap_open("{{$ruaHost}:993/imap/ssl}INBOX", $ruaUser, $ruaPass, OP_READONLY, 1);
        if (!$mbox) {
            $err = imap_last_error() ?: 'Credenciales rechazadas o puerto 993 inaccesible';
            imap_errors();
            imap_alerts();
            AdminCore::jsonError("Fallo autenticación IMAP RUA ({$ruaUser} @ {$ruaHost}:993): {$err}", 422);
        }
        $chk = imap_check($mbox);
        $total = (int)($chk->Nmsgs ?? 0);
        @imap_close($mbox);
        imap_errors();
        imap_alerts();

        AdminCore::logAudit($currentUser['username'], 'RUA_IMAP_TEST_OK', $ruaUser, "Host {$ruaHost} · Mensajes: {$total}");
        AdminCore::jsonOk([
            'total_messages' => $total,
            'message' => "Conexión IMAP SSL exitosa en {$ruaUser} ({$ruaHost}:993) · {$total} mensaje(s) en bandeja.",
        ]);
    }

    if ($action === 'test_integrations_health') {
        $health = [];

        // 1. Google Ads OAuth Refresh Token Check
        $gRefresh = (string)($currentCfg['google_ads_refresh_token'] ?? '');
        $gClientId = trim((string)($currentCfg['google_ads_client_id'] ?? ($currentCfg['google_client_id'] ?? '')));
        $gSecret = trim((string)($currentCfg['google_ads_client_secret'] ?? ($currentCfg['google_client_secret'] ?? '')));
        $gCust = trim((string)($currentCfg['google_ads_customer_id'] ?? '396-771-8344'));
        $gDevTok = trim((string)($currentCfg['google_ads_developer_token'] ?? ''));

        if ($gRefresh === '' || $gClientId === '' || $gSecret === '') {
            $health['google_ads'] = ['status' => 'warning', 'detail' => "Cuenta {$gCust}: requiere vincular OAuth Refresh Token."];
        } else {
            $ch = curl_init('https://oauth2.googleapis.com/token');
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
                'client_id' => $gClientId,
                'client_secret' => $gSecret,
                'refresh_token' => $gRefresh,
                'grant_type' => 'refresh_token',
            ]));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 8);
            $resp = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $j = $resp ? json_decode($resp, true) : [];
            if ($code === 200 && !empty($j['access_token'])) {
                $modeLabel = $gDevTok !== '' ? 'API Directa + Exportador CSV activos' : 'OAuth Activo · Modo Exportador Google Ads Editor listo (agregue Developer Token para API directa)';
                $health['google_ads'] = ['status' => 'ok', 'detail' => "Cuenta {$gCust} autenticada en vivo ({$modeLabel})."];
            } else {
                $health['google_ads'] = ['status' => 'error', 'detail' => "Refresh Token rechazado por Google (HTTP {$code}). Reautorice OAuth."];
            }
        }

        // 2. LinkedIn REST API
        $liTok = trim((string)($currentCfg['linkedin_access_token'] ?? ''));
        if ($liTok === '') {
            $health['linkedin'] = ['status' => 'warning', 'detail' => 'Sin Access Token OAuth configurado.'];
        } else {
            $chL = curl_init('https://api.linkedin.com/v2/userinfo');
            curl_setopt($chL, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $liTok]);
            curl_setopt($chL, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($chL, CURLOPT_TIMEOUT, 7);
            $rL = curl_exec($chL);
            $cL = (int)curl_getinfo($chL, CURLINFO_HTTP_CODE);
            curl_close($chL);
            if ($cL === 200) {
                $jL = json_decode((string)$rL, true);
                $health['linkedin'] = ['status' => 'ok', 'detail' => 'Sesión activa (' . ($jL['name'] ?? 'Autorizado') . ') · Org ' . ($currentCfg['linkedin_org_urn'] ?? '')];
            } else {
                $health['linkedin'] = ['status' => 'error', 'detail' => "Token LinkedIn expirado o revocado (HTTP {$cL})."];
            }
        }

        // 3. Groq Cloud LPU
        $groqKey = trim((string)($currentCfg['groq_api_key'] ?? ''));
        if ($groqKey === '') {
            $health['groq'] = ['status' => 'warning', 'detail' => 'Sin API Key Groq (usando plantillas deterministas de respaldo).'];
        } else {
            $chG = curl_init('https://api.groq.com/openai/v1/models');
            curl_setopt($chG, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $groqKey]);
            curl_setopt($chG, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($chG, CURLOPT_TIMEOUT, 7);
            curl_exec($chG);
            $cG = (int)curl_getinfo($chG, CURLINFO_HTTP_CODE);
            curl_close($chG);
            $health['groq'] = ($cG === 200)
                ? ['status' => 'ok', 'detail' => 'Groq Cloud LPU operativo (< 800 ms).']
                : ['status' => 'error', 'detail' => "Clave Groq rechazada (HTTP {$cG})."];
        }

        // 4. Cloudflare Workers AI FLUX.1
        $cfTok = trim((string)($currentCfg['cf_ai_token'] ?? ''));
        if ($cfTok === '') {
            $health['cloudflare'] = ['status' => 'warning', 'detail' => 'Sin API Token Cloudflare Workers AI.'];
        } else {
            $chC = curl_init('https://api.cloudflare.com/client/v4/user/tokens/verify');
            curl_setopt($chC, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $cfTok]);
            curl_setopt($chC, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($chC, CURLOPT_TIMEOUT, 7);
            $rC = curl_exec($chC);
            $cC = (int)curl_getinfo($chC, CURLINFO_HTTP_CODE);
            curl_close($chC);
            $jC = $rC ? json_decode($rC, true) : [];
            $health['cloudflare'] = ($cC === 200 && !empty($jC['success']))
                ? ['status' => 'ok', 'detail' => 'Cloudflare FLUX.1 Schnell activo para generación de banners 1024x1024.']
                : ['status' => 'error', 'detail' => "Token Cloudflare inválido (HTTP {$cC})."];
        }

        AdminCore::jsonOk(['health' => $health]);
    }

    AdminCore::jsonError('Acción desconocida.', 400);
}

AdminCore::jsonError('Método no permitido.', 405);
