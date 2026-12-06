<?php
/**
 * Keystone Command Console v4.6.0 — Endpoint REST Motor de Secuencia B2B de 3 Toques & Estudio HTML (SOL-0418)
 */
require_once __DIR__ . '/_cadence_lib.php';

AdminCore::sendHeaders();
$me = AdminCore::requireAuth(['superadmin', 'comercial']);
$db = AdminCore::db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $action = $_GET['action'] ?? 'dashboard';

    if ($action === 'dashboard') {
        KeystoneCadenceLib::syncRepliesAndAutoStop($db);
        $cfg = KeystoneCadenceLib::getConfig();

        // Marcar automáticamente los sin correo como SKIPPED_NO_EMAIL si están IDLE
        $db->exec("
            UPDATE micro_leads
            SET cadence_status = 'SKIPPED_NO_EMAIL'
            WHERE lead_origin = 'OUTBOUND_PROSPECT'
              AND email LIKE 'pendiente-correo-%'
              AND COALESCE(cadence_status, 'IDLE') = 'IDLE'
        ");

        $bounds = AdminCore::chileTodayBoundsUtc();
        $stSentToday = $db->prepare("SELECT COUNT(*) FROM outbound_dispatches WHERE created_at >= ? AND created_at <= ?");
        $stSentToday->execute([$bounds['start_utc'], $bounds['end_utc']]);

        $stats = [
            'total_b2b' => (int)$db->query("SELECT COUNT(*) FROM micro_leads WHERE lead_origin = 'OUTBOUND_PROSPECT'")->fetchColumn(),
            'valid_email_count' => (int)$db->query("SELECT COUNT(*) FROM micro_leads WHERE lead_origin = 'OUTBOUND_PROSPECT' AND email NOT LIKE 'pendiente-correo-%'")->fetchColumn(),
            'missing_email_count' => (int)$db->query("SELECT COUNT(*) FROM micro_leads WHERE lead_origin = 'OUTBOUND_PROSPECT' AND email LIKE 'pendiente-correo-%'")->fetchColumn(),
            'pending_enroll_count' => (int)$db->query("SELECT COUNT(*) FROM micro_leads WHERE lead_origin = 'OUTBOUND_PROSPECT' AND status = 'NUEVO' AND COALESCE(cadence_status, 'IDLE') IN ('IDLE', 'PAUSED') AND email NOT LIKE 'pendiente-correo-%'")->fetchColumn(),
            'active_queue' => (int)$db->query("SELECT COUNT(*) FROM micro_leads WHERE lead_origin = 'OUTBOUND_PROSPECT' AND cadence_status = 'ACTIVE'")->fetchColumn(),
            'touch1_sent' => (int)$db->query("SELECT COUNT(*) FROM outbound_dispatches WHERE touch_step = 1")->fetchColumn(),
            'touch2_sent' => (int)$db->query("SELECT COUNT(*) FROM outbound_dispatches WHERE touch_step = 2")->fetchColumn(),
            'touch3_sent' => (int)$db->query("SELECT COUNT(*) FROM outbound_dispatches WHERE touch_step = 3")->fetchColumn(),
            'opened_or_clicked' => (int)$db->query("SELECT COUNT(*) FROM outbound_dispatches WHERE opened_at IS NOT NULL OR clicked_at IS NOT NULL")->fetchColumn(),
            'stopped_replies' => (int)$db->query("SELECT COUNT(*) FROM micro_leads WHERE cadence_status = 'STOPPED_REPLY'")->fetchColumn(),
            'sent_today' => (int)$stSentToday->fetchColumn(),
        ];

        $sampleLeads = $db->query("
            SELECT m.id, m.order_ref, m.contact_name, m.email, m.domain, m.company, m.role_title,
                   m.country, m.pillar, m.service_name, m.status,
                   COALESCE(m.cadence_status, 'IDLE') AS cadence_status,
                   COALESCE(m.cadence_step, 0) AS cadence_step,
                   m.last_touch_at, m.next_touch_at,
                   (SELECT b.score FROM bec_scans b WHERE LOWER(b.domain) = LOWER(m.domain) ORDER BY b.id DESC LIMIT 1) AS latest_bec_score,
                   (SELECT b.dmarc_label FROM bec_scans b WHERE LOWER(b.domain) = LOWER(m.domain) ORDER BY b.id DESC LIMIT 1) AS latest_dmarc
            FROM micro_leads m
            WHERE m.lead_origin = 'OUTBOUND_PROSPECT'
            ORDER BY CASE WHEN m.email LIKE 'pendiente-correo-%' THEN 1 ELSE 0 END ASC, m.id DESC
            LIMIT 250
        ")->fetchAll();

        $recentDispatches = $db->query("
            SELECT id, lead_id, recipient_email, recipient_name, subject, status,
                   COALESCE(touch_step, 1) AS touch_step,
                   COALESCE(sender_email, 'contacto@keystoneadvisors.cl') AS sender_email,
                   opened_at, clicked_at, replied_at, created_at, rendered_html
            FROM outbound_dispatches
            ORDER BY id DESC
            LIMIT 60
        ")->fetchAll();

        $rt = KeystoneCadenceLib::getRuntimeState();
        $lastCronRun = AdminCore::getSetting('last_cron_run') ?: null;
        $nextGlobalSendEpoch = (int)($rt['next_global_send_at'] ?? 0);
        $tzCl = new DateTimeZone('America/Santiago');
        $nowCl = new DateTime('now', $tzCl);
        $candidateTs = max(time(), $nextGlobalSendEpoch);
        $candCl = new DateTime('@' . $candidateTs);
        $candCl->setTimezone($tzCl);
        $dow = (int)$candCl->format('N');
        $hr = (int)$candCl->format('G');
        if ($dow >= 6 || $hr < 9 || $hr >= 18) {
            if ($dow >= 6 || $hr >= 18) {
                $candCl->modify('+1 day');
            }
            while ((int)$candCl->format('N') >= 6) {
                $candCl->modify('+1 day');
            }
            $candCl->setTime(9, 0, 0);
        }
        $nextGlobalSendClt = $candCl->format('Y-m-d H:i:s');

        AdminCore::jsonOk([
            'console_version' => AdminCore::CONSOLE_VERSION,
            'config' => $cfg,
            'stats' => $stats,
            'runtime_state' => [
                'last_sent_at' => $rt['last_sent_at'] ?? null,
                'last_recipient' => $rt['last_recipient'] ?? null,
                'next_global_send_at' => $nextGlobalSendEpoch,
                'next_global_send_clt' => $nextGlobalSendClt,
                'last_cron_run' => $lastCronRun,
            ],
            'prospects' => $sampleLeads,
            'recent_dispatches' => $recentDispatches,
        ]);
    }

    AdminCore::jsonError('Acción GET desconocida.', 400);
}

if ($method === 'POST') {
    AdminCore::enforceSameOrigin();
    $body = AdminCore::readJsonBody();
    $action = trim((string)($body['action'] ?? ''));

    // 1. Previsualizar HTML exacto y asunto para cualquier prospecto + toque + overrides en vivo
    if ($action === 'preview_touch') {
        $leadId = (int)($body['lead_id'] ?? 0);
        $touchStep = max(1, min(3, (int)($body['touch_step'] ?? 1)));
        $overrideCfg = is_array($body['config'] ?? null) ? array_replace_recursive(KeystoneCadenceLib::getConfig(), $body['config']) : null;

        $lead = null;
        if ($leadId > 0) {
            $st = $db->prepare("
                SELECT m.*,
                    (SELECT b.score FROM bec_scans b WHERE LOWER(b.domain) = LOWER(m.domain) ORDER BY b.id DESC LIMIT 1) AS latest_bec_score,
                    (SELECT b.dmarc_label FROM bec_scans b WHERE LOWER(b.domain) = LOWER(m.domain) ORDER BY b.id DESC LIMIT 1) AS latest_dmarc
                FROM micro_leads m WHERE m.id = ? LIMIT 1
            ");
            $st->execute([$leadId]);
            $lead = $st->fetch();
        }
        if (!$lead) {
            $lead = [
                'contact_name' => 'Arturo Grullón',
                'company' => 'BANCO QIK',
                'role_title' => 'Líder de Proyecto',
                'country' => 'República Dominicana',
                'domain' => 'bpd.com.do',
                'pillar' => 'Digital Core',
                'service_name' => 'Salesforce Financial Services Cloud (FSC)',
                'email' => 'argrullon@bpd.com.do',
            ];
        }

        $rendered = KeystoneCadenceLib::renderTouchEmail($lead, $touchStep, $overrideCfg, 'preview_token');
        AdminCore::jsonOk(['preview' => $rendered]);
    }

    // 2. Guardar configuración de cadencia, tope diario, interruptor Autopiloto y plantillas HTML editadas
    if ($action === 'save_config') {
        $incoming = is_array($body['config'] ?? null) ? $body['config'] : [];
        $current = KeystoneCadenceLib::getConfig();

        $updated = [
            'autopilot_enabled' => !empty($incoming['autopilot_enabled']),
            'sender_email' => filter_var(trim((string)($incoming['sender_email'] ?? '')), FILTER_VALIDATE_EMAIL)
                ? strtolower(trim((string)$incoming['sender_email']))
                : 'contacto@keystoneadvisors.cl',
            'sender_name' => trim((string)($incoming['sender_name'] ?? 'Rodrigo Díaz · Keystone Advisors')),
            'daily_limit' => max(1, min(60, (int)($incoming['daily_limit'] ?? 10))),
            'min_jitter_minutes' => max(5, min(90, (int)($incoming['min_jitter_minutes'] ?? $current['min_jitter_minutes'] ?? 18))),
            'max_jitter_minutes' => max(10, min(120, (int)($incoming['max_jitter_minutes'] ?? $current['max_jitter_minutes'] ?? 32))),
            'domain_cooldown_hours' => max(1, min(168, (int)($incoming['domain_cooldown_hours'] ?? $current['domain_cooldown_hours'] ?? 48))),
            'delay_touch2_days' => max(1, min(21, (int)($incoming['delay_touch2_days'] ?? 4))),
            'delay_touch3_days' => max(1, min(30, (int)($incoming['delay_touch3_days'] ?? 5))),
            'include_pixel' => !empty($incoming['include_pixel']),
            'active_style' => in_array($incoming['active_style'] ?? '', ['executive_letter', 'sapphire_briefing'], true)
                ? (string)$incoming['active_style']
                : 'executive_letter',
            'html_wrappers' => array_replace($current['html_wrappers'], is_array($incoming['html_wrappers'] ?? null) ? $incoming['html_wrappers'] : []),
            'touches' => array_replace($current['touches'], is_array($incoming['touches'] ?? null) ? $incoming['touches'] : []),
            'cross_sell_touches' => array_replace($current['cross_sell_touches'], is_array($incoming['cross_sell_touches'] ?? null) ? $incoming['cross_sell_touches'] : []),
            'client_domain_rules' => is_array($incoming['client_domain_rules'] ?? null) ? array_values($incoming['client_domain_rules']) : $current['client_domain_rules'],
        ];

        AdminCore::saveSetting(KeystoneCadenceLib::SETTING_KEY, $updated, $me['username']);
        AdminCore::logAudit($me['username'], 'CADENCE_CONFIG_SAVED', $updated['sender_email'], 'Autopiloto:' . ($updated['autopilot_enabled'] ? 'ON' : 'OFF') . ' · Limit:' . $updated['daily_limit']);
        AdminCore::jsonOk(['message' => 'Configuración y plantillas HTML de la secuencia guardadas.', 'config' => $updated]);
    }

    // 3. Restaurar plantillas HTML por defecto recomendadas
    if ($action === 'reset_templates') {
        $def = KeystoneCadenceLib::getDefaultConfig();
        AdminCore::saveSetting(KeystoneCadenceLib::SETTING_KEY, $def, $me['username']);
        AdminCore::jsonOk(['message' => 'Plantillas HTML restauradas al estándar ejecutivo v4.6.', 'config' => $def]);
    }

    // 4. Enviar correo de prueba real a la casilla de Rodrigo sin afectar el estado del prospecto
    if ($action === 'send_test_email') {
        $testTo = strtolower(trim((string)($body['test_to'] ?? 'contacto@keystoneadvisors.cl')));
        if (!filter_var($testTo, FILTER_VALIDATE_EMAIL)) {
            AdminCore::jsonError('Ingrese un correo de prueba válido.', 422);
        }
        $leadId = (int)($body['lead_id'] ?? 0);
        $touchStep = max(1, min(3, (int)($body['touch_step'] ?? 1)));
        $overrideCfg = is_array($body['config'] ?? null) ? array_replace_recursive(KeystoneCadenceLib::getConfig(), $body['config']) : null;

        $lead = null;
        if ($leadId > 0) {
            $st = $db->prepare("
                SELECT m.*,
                    (SELECT b.score FROM bec_scans b WHERE LOWER(b.domain) = LOWER(m.domain) ORDER BY b.id DESC LIMIT 1) AS latest_bec_score,
                    (SELECT b.dmarc_label FROM bec_scans b WHERE LOWER(b.domain) = LOWER(m.domain) ORDER BY b.id DESC LIMIT 1) AS latest_dmarc
                FROM micro_leads m WHERE m.id = ? LIMIT 1
            ");
            $st->execute([$leadId]);
            $lead = $st->fetch();
        }
        if (!$lead) {
            $lead = [
                'contact_name' => 'Rodrigo Díaz',
                'company' => 'EMPRESA DEMO B2B',
                'country' => 'Chile',
                'domain' => 'keystoneadvisors.cl',
                'service_name' => 'Salesforce Financial Services Cloud (FSC)',
            ];
        }

        $rendered = KeystoneCadenceLib::renderTouchEmail($lead, $touchStep, $overrideCfg, 'test_' . bin2hex(random_bytes(4)));
        $smtpCfg = AdminCore::getNotificationSettings();
        $smtpCfg['smtp_from'] = $rendered['sender_email'];
        $smtpCfg['smtp_name'] = $rendered['sender_name'];

        $res = AdminCore::sendSmtpEmail($testTo, '[PRUEBA TOQUE ' . $touchStep . '] ' . $rendered['subject'], $rendered['html'], $smtpCfg);
        if (!$res['success']) {
            AdminCore::jsonError('Fallo al enviar prueba SMTP: ' . ($res['error'] ?? ''), 500);
        }
        AdminCore::logAudit($me['username'], 'CADENCE_TEST_SENT', $testTo, "Prueba Toque {$touchStep} desde {$rendered['sender_email']}");
        AdminCore::jsonOk(['message' => "Correo de prueba (Toque {$touchStep}/3) enviado desde {$rendered['sender_email']} hacia {$testTo}."]);
    }

    // 5. Enrolar en cola los 192 prospectos con correo válido (sin disparar de golpe)
    if ($action === 'enroll_all_valid') {
        $upd = $db->prepare("
            UPDATE micro_leads
            SET cadence_status = 'ACTIVE',
                next_touch_at = COALESCE(next_touch_at, CURRENT_TIMESTAMP),
                updated_at = CURRENT_TIMESTAMP
            WHERE lead_origin = 'OUTBOUND_PROSPECT'
              AND status = 'NUEVO'
              AND COALESCE(cadence_status, 'IDLE') IN ('IDLE', 'PAUSED')
              AND email NOT LIKE 'pendiente-correo-%'
        ");
        $upd->execute();
        $cnt = $upd->rowCount();
        AdminCore::logAudit($me['username'], 'CADENCE_ENROLL_ALL', 'portfolio_b2b', "{$cnt} prospectos enrolados en cola");
        AdminCore::jsonOk(['enrolled' => $cnt, 'message' => "{$cnt} prospectos con correo válido enrolados en la cola de goteo seguro."]);
    }

    // 6. Enviar un toque puntual a 1 prospecto específico ahora mismo
    if ($action === 'send_single_touch') {
        $leadId = (int)($body['lead_id'] ?? 0);
        $touchStep = max(1, min(3, (int)($body['touch_step'] ?? 1)));
        $st = $db->prepare("
            SELECT m.*,
                (SELECT b.score FROM bec_scans b WHERE LOWER(b.domain) = LOWER(m.domain) ORDER BY b.id DESC LIMIT 1) AS latest_bec_score,
                (SELECT b.dmarc_label FROM bec_scans b WHERE LOWER(b.domain) = LOWER(m.domain) ORDER BY b.id DESC LIMIT 1) AS latest_dmarc
            FROM micro_leads m WHERE m.id = ? LIMIT 1
        ");
        $st->execute([$leadId]);
        $lead = $st->fetch();
        if (!$lead) {
            AdminCore::jsonError('Prospecto no encontrado.', 404);
        }
        $res = KeystoneCadenceLib::dispatchLeadTouch($db, $lead, $touchStep, $me['username']);
        if (!$res['success']) {
            AdminCore::jsonError($res['error'], 422);
        }
        AdminCore::jsonOk(['message' => "Toque {$touchStep}/3 enviado exitosamente a {$res['recipient']} desde contacto@keystoneadvisors.cl."]);
    }

    // 7. Ejecutar manualmente un micro-lote controlado ahora (ej. 5 prospectos en cola)
    if ($action === 'run_batch_now') {
        $batchSize = max(1, min(15, (int)($body['batch_size'] ?? 5)));
        $res = KeystoneCadenceLib::processScheduledBatch($db, $batchSize, $me['username']);
        AdminCore::jsonOk([
            'result' => $res,
            'message' => $res['sent'] > 0
                ? "Lote despachado: {$res['sent']} correos enviados hoy ({$res['sent_today_total']}/{$res['daily_limit']} del tope diario)."
                : ($res['reason'] ?? 'No hay prospectos con toque vencido en la cola activa (enrólelos primero).'),
        ]);
    }

    // 8. Actualizar el correo real de uno de los 21 contactos de LinkedIn sin correo
    if ($action === 'set_prospect_email') {
        $leadId = (int)($body['lead_id'] ?? 0);
        $newEmail = strtolower(trim((string)($body['email'] ?? '')));
        if ($leadId <= 0 || !KeystoneCadenceLib::isValidCorporateEmail($newEmail)) {
            AdminCore::jsonError('Ingrese un correo corporativo real válido.', 422);
        }
        $dom = strtolower(substr(strrchr($newEmail, '@'), 1));
        $db->prepare("
            UPDATE micro_leads
            SET email = ?, domain = ?, cadence_status = 'IDLE', updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ")->execute([$newEmail, $dom, $leadId]);
        AdminCore::logAudit($me['username'], 'PROSPECT_EMAIL_ENRICHED', "LEAD#{$leadId}", $newEmail);
        AdminCore::jsonOk(['message' => "Correo {$newEmail} asignado y habilitado para secuencia."]);
    }

    AdminCore::jsonError('Acción POST no reconocida.', 400);
}

AdminCore::jsonError('Método HTTP no soportado.', 405);
