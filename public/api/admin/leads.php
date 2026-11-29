<?php
/**
 * Keystone Command Console v4.5 — Pipeline B2B, Cartera Outbound (213), Atribución GCLID & Radar BEC (SOL-0334 / SOL-0411)
 */
require_once __DIR__ . '/_core.php';

AdminCore::sendHeaders();
$currentUser = AdminCore::requireAuth(['superadmin', 'comercial']);
$db = AdminCore::db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    // 1. Obtener todos los leads Inbound Web/Ads + Cartera Outbound B2B (hasta 1000 registros)
    $leadsSql = "
        SELECT
            m.id,
            m.order_ref,
            m.action,
            m.email,
            m.domain,
            m.pillar,
            m.service_name,
            m.price_info,
            m.scan_summary,
            COALESCE(m.contact_name, '') AS contact_name,
            COALESCE(m.company, '') AS company,
            COALESCE(m.role_title, '') AS role_title,
            COALESCE(m.phone, '') AS phone,
            COALESCE(m.country, '') AS country,
            COALESCE(NULLIF(m.lead_origin, ''), 'INBOUND_WEB') AS lead_origin,
            COALESCE(m.gclid, '') AS gclid,
            COALESCE(m.li_fat_id, '') AS li_fat_id,
            COALESCE(m.utm_source, '') AS utm_source,
            COALESCE(m.utm_medium, '') AS utm_medium,
            COALESCE(m.utm_campaign, '') AS utm_campaign,
            m.offline_conv_synced_at,
            COALESCE(m.status, 'NUEVO') AS status,
            COALESCE(m.priority, 'ALTA') AS priority,
            COALESCE(m.assigned_to, '') AS assigned_to,
            COALESCE(m.notes, '') AS notes,
            COALESCE(m.keyhub_card_code, '') AS keyhub_card_code,
            COALESCE(m.keyhub_project_key, '') AS keyhub_project_key,
            m.keyhub_synced_at,
            m.ip_address,
            m.created_at,
            m.updated_at,
            COALESCE(m.cadence_status, 'IDLE') AS cadence_status,
            COALESCE(m.cadence_step, 0) AS cadence_step,
            m.next_touch_at,
            m.last_touch_at,
            (
                SELECT CASE
                    WHEN o.replied_at IS NOT NULL THEN 'REPLIED'
                    WHEN o.clicked_at IS NOT NULL THEN 'CLICKED'
                    WHEN o.opened_at IS NOT NULL THEN 'OPENED'
                    ELSE o.status
                END
                FROM outbound_dispatches o
                WHERE o.lead_id = m.id
                ORDER BY o.id DESC
                LIMIT 1
            ) AS last_dispatch_status,
            (
                SELECT b.score
                FROM bec_scans b
                WHERE LOWER(b.domain) = LOWER(m.domain)
                ORDER BY b.id DESC
                LIMIT 1
            ) AS latest_bec_score,
            (
                SELECT b.dmarc_label
                FROM bec_scans b
                WHERE LOWER(b.domain) = LOWER(m.domain)
                ORDER BY b.id DESC
                LIMIT 1
            ) AS latest_dmarc
        FROM micro_leads m
        ORDER BY
            CASE WHEN COALESCE(NULLIF(m.lead_origin, ''), 'INBOUND_WEB') = 'INBOUND_WEB' THEN 0 ELSE 1 END ASC,
            m.id DESC
        LIMIT 1000
    ";
    $leads = $db->query($leadsSql)->fetchAll();

    // 2. Obtener escaneos BEC recientes
    $scans = $db->query("
        SELECT id, scan_ref, domain, email, score, risk_level, dmarc_label, spf_status, mx_status, tls_status, ip_address, created_at
        FROM bec_scans
        ORDER BY id DESC
        LIMIT 300
    ")->fetchAll();

    // 3. Calcular KPIs ejecutivos diferenciando Inbound Web vs Cartera Prospección B2B
    $totalLeads = count($leads);
    $inboundLeads = 0;
    $outboundProspects = 0;
    $outboundUncontacted = 0;
    $paidAdsLeads = 0;
    $newLeads = 0;
    $inProgressLeads = 0;
    $wonLeads = 0;
    $pillarCounts = [
        'Digital Core' => 0,
        'DeepShield' => 0,
        'KeyHub' => 0,
    ];
    $uniqueDomains = [];

    foreach ($leads as $l) {
        $st = strtoupper((string)$l['status']);
        $orig = strtoupper((string)($l['lead_origin'] ?? 'INBOUND_WEB'));
        if ($orig === 'OUTBOUND_PROSPECT') {
            $outboundProspects++;
            if ($st === 'NUEVO') {
                $outboundUncontacted++;
            }
        } else {
            $inboundLeads++;
        }

        if (!empty($l['gclid']) || !empty($l['li_fat_id']) || stripos((string)$l['utm_medium'], 'cpc') !== false) {
            $paidAdsLeads++;
        }

        if ($st === 'NUEVO') {
            $newLeads++;
        } elseif (in_array($st, ['DIAGNOSTICO_ENVIADO', 'REUNION_EJECUTIVA', 'PROPUESTA'], true)) {
            $inProgressLeads++;
        } elseif ($st === 'GANADO_KEYHUB') {
            $wonLeads++;
        }

        $p = (string)($l['pillar'] ?? '');
        if (stripos($p, 'DeepShield') !== false || stripos($p, 'BEC') !== false || stripos($p, 'Ciberseguridad') !== false) {
            $pillarCounts['DeepShield']++;
        } elseif (stripos($p, 'KeyHub') !== false) {
            $pillarCounts['KeyHub']++;
        } else {
            $pillarCounts['Digital Core']++;
        }

        if (!empty($l['domain'])) {
            $uniqueDomains[strtolower($l['domain'])] = true;
        }
    }

    $totalScans = count($scans);
    $sumScore = 0;
    $exposedDomainsCount = 0;
    foreach ($scans as $s) {
        $sc = (int)$s['score'];
        $sumScore += $sc;
        if ($sc < 80) {
            $exposedDomainsCount++;
        }
        if (!empty($s['domain'])) {
            $uniqueDomains[strtolower($s['domain'])] = true;
        }
    }
    $avgBecScore = $totalScans > 0 ? (int)round($sumScore / $totalScans) : 100;

    AdminCore::jsonOk([
        'kpis' => [
            'total_leads' => $totalLeads,
            'inbound_leads' => $inboundLeads,
            'outbound_prospects' => $outboundProspects,
            'outbound_uncontacted' => $outboundUncontacted,
            'paid_ads_leads' => $paidAdsLeads,
            'new_leads' => $newLeads,
            'active_pipeline' => $inProgressLeads,
            'won_leads' => $wonLeads,
            'total_scans' => $totalScans,
            'avg_bec_score' => $avgBecScore,
            'exposed_scans' => $exposedDomainsCount,
            'unique_organizations' => count($uniqueDomains),
            'by_pillar' => $pillarCounts,
        ],
        'leads' => $leads,
        'bec_scans' => $scans,
    ]);
}

if ($method === 'POST') {
    $body = AdminCore::readJsonBody();
    $action = trim((string)($body['action'] ?? ''));

    if ($action === 'update_lead') {
        $leadId = (int)($body['id'] ?? 0);
        if ($leadId <= 0) {
            AdminCore::jsonError('Identificador de solicitud inválido.', 422);
        }

        $curStmt = $db->prepare("SELECT * FROM micro_leads WHERE id = ? LIMIT 1");
        $curStmt->execute([$leadId]);
        $existingLead = $curStmt->fetch();
        if (!$existingLead) {
            AdminCore::jsonError('Registro de solicitud o prospecto no encontrado.', 404);
        }

        $allowedStatuses = ['NUEVO', 'DIAGNOSTICO_ENVIADO', 'REUNION_EJECUTIVA', 'PROPUESTA', 'GANADO_KEYHUB', 'DESCARTADO'];
        $status = strtoupper(trim((string)($body['status'] ?? $existingLead['status'] ?? 'NUEVO')));
        if (!in_array($status, $allowedStatuses, true)) {
            $status = 'NUEVO';
        }

        $priority = strtoupper(trim((string)($body['priority'] ?? $existingLead['priority'] ?? 'ALTA')));
        if (!in_array($priority, ['CRITICA', 'ALTA', 'MEDIA', 'BAJA'], true)) {
            $priority = 'ALTA';
        }

        $email = isset($body['email']) ? strtolower(trim((string)$body['email'])) : strtolower(trim((string)($existingLead['email'] ?? '')));
        $isPlaceholderEmail = (strpos($email, 'pendiente-correo-') === 0 || strpos($email, '@prospeccion-linkedin.b2b') !== false);
        if ($email === '' || (!$isPlaceholderEmail && !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            AdminCore::jsonError('Ingrese un correo electrónico corporativo válido.', 422);
        }

        $domain = (string)($existingLead['domain'] ?? '');
        if (!$isPlaceholderEmail && strpos($email, '@') !== false) {
            $domain = strtolower(substr(strrchr($email, '@'), 1));
        }

        $contactName = isset($body['contact_name']) ? trim((string)$body['contact_name']) : (string)($existingLead['contact_name'] ?? '');
        $company = isset($body['company']) ? trim((string)$body['company']) : (string)($existingLead['company'] ?? '');
        $roleTitle = isset($body['role_title']) ? trim((string)$body['role_title']) : (string)($existingLead['role_title'] ?? '');
        $phone = isset($body['phone']) ? trim((string)$body['phone']) : (string)($existingLead['phone'] ?? '');
        $country = isset($body['country']) ? trim((string)$body['country']) : (string)($existingLead['country'] ?? '');
        $pillar = isset($body['pillar']) ? trim((string)$body['pillar']) : (string)($existingLead['pillar'] ?? '');
        $serviceName = isset($body['service_name']) ? trim((string)$body['service_name']) : (string)($existingLead['service_name'] ?? '');
        $assignedTo = isset($body['assigned_to']) ? trim((string)$body['assigned_to']) : (string)($existingLead['assigned_to'] ?? '');
        $notes = isset($body['notes']) ? trim((string)$body['notes']) : (string)($existingLead['notes'] ?? '');

        $cadenceStatus = (string)($existingLead['cadence_status'] ?? 'IDLE');
        if (!$isPlaceholderEmail && $cadenceStatus === 'SKIPPED_NO_EMAIL') {
            $cadenceStatus = 'IDLE';
        } elseif ($isPlaceholderEmail && $cadenceStatus === 'IDLE') {
            $cadenceStatus = 'SKIPPED_NO_EMAIL';
        }

        $stmt = $db->prepare("
            UPDATE micro_leads
            SET email = ?,
                domain = ?,
                contact_name = ?,
                company = ?,
                role_title = ?,
                phone = ?,
                country = ?,
                pillar = ?,
                service_name = ?,
                status = ?,
                priority = ?,
                assigned_to = ?,
                notes = ?,
                cadence_status = ?,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ");
        $stmt->execute([
            $email,
            $domain,
            $contactName,
            $company,
            $roleTitle,
            $phone,
            $country,
            $pillar,
            $serviceName,
            $status,
            $priority,
            $assignedTo,
            $notes,
            $cadenceStatus,
            $leadId,
        ]);

        AdminCore::logAudit($currentUser['username'], 'LEAD_UPDATE', "LEAD#{$leadId}", "{$email} · Estado -> {$status}");
        AdminCore::jsonOk([
            'message' => 'Ficha del prospecto actualizada correctamente.',
            'email' => $email,
            'domain' => $domain,
            'cadence_status' => $cadenceStatus,
        ]);
    }

    if ($action === 'create_manual_lead') {
        $email = strtolower(trim((string)($body['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            AdminCore::jsonError('Ingrese un correo corporativo válido.', 422);
        }
        $parts = explode('@', $email);
        $domain = trim((string)($body['domain'] ?? ($parts[1] ?? '')));
        $pillar = trim((string)($body['pillar'] ?? 'Digital Core'));
        $serviceName = trim((string)($body['service_name'] ?? 'Diagnóstico Ejecutivo'));
        $priceInfo = trim((string)($body['price_info'] ?? 'A medida'));
        $contactName = trim((string)($body['contact_name'] ?? ''));
        $company = trim((string)($body['company'] ?? ''));
        $roleTitle = trim((string)($body['role_title'] ?? ''));
        $phone = trim((string)($body['phone'] ?? ''));
        $country = trim((string)($body['country'] ?? 'Chile'));
        $leadOrigin = strtoupper(trim((string)($body['lead_origin'] ?? 'INBOUND_WEB')));
        if (!in_array($leadOrigin, ['INBOUND_WEB', 'OUTBOUND_PROSPECT'], true)) {
            $leadOrigin = 'INBOUND_WEB';
        }
        $notes = trim((string)($body['notes'] ?? ''));
        $orderRef = ($leadOrigin === 'OUTBOUND_PROSPECT' ? 'KS-B2B-' : 'KS-') . strtoupper(substr(md5(uniqid((string)mt_rand(), true)), 0, 6));

        $ins = $db->prepare("
            INSERT INTO micro_leads (
                order_ref, action, email, domain, pillar, service_name, price_info,
                status, priority, assigned_to, notes, ip_address,
                contact_name, company, role_title, phone, country, lead_origin
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, 'NUEVO', 'ALTA', ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $ins->execute([
            $orderRef,
            $leadOrigin === 'OUTBOUND_PROSPECT' ? 'prospect_b2b' : 'manual_entry',
            $email,
            $domain,
            $pillar,
            $serviceName,
            $priceInfo,
            $currentUser['full_name'] ?? $currentUser['username'],
            $notes,
            AdminCore::anonymizeIp(),
            $contactName,
            $company,
            $roleTitle,
            $phone,
            $country,
            $leadOrigin,
        ]);

        AdminCore::logAudit($currentUser['username'], 'LEAD_CREATE', $orderRef, "{$email} · {$leadOrigin}");
        AdminCore::jsonOk(['message' => 'Oportunidad registrada en el pipeline.', 'order_ref' => $orderRef]);
    }

    if ($action === 'bulk_import_prospects') {
        $rawLines = (string)($body['raw_lines'] ?? '');
        $defaultService = trim((string)($body['service_name'] ?? 'Salesforce Financial Services Cloud (FSC)'));
        $defaultCountry = trim((string)($body['country'] ?? 'Chile'));
        $lines = preg_split('/\r\n|\r|\n/', trim($rawLines));
        $added = 0;

        $chk = $db->prepare("SELECT COUNT(*) FROM micro_leads WHERE LOWER(email) = LOWER(?)");
        $ins = $db->prepare("
            INSERT INTO micro_leads (
                order_ref, action, email, domain, pillar, service_name, status, priority,
                assigned_to, notes, ip_address, contact_name, company, role_title, country, lead_origin
            ) VALUES (?, 'prospect_b2b', ?, ?, ?, ?, 'NUEVO', 'ALTA', ?, 'Carga masiva prospección B2B', '', ?, ?, ?, ?, 'OUTBOUND_PROSPECT')
        ");

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || stripos($line, 'email') !== false && strpos($line, '@') === false) continue;
            $parts = preg_split('/[,;\t|]+/', $line);
            $email = '';
            $name = '';
            $comp = '';
            $role = '';
            foreach ($parts as $idx => $p) {
                $p = trim($p);
                if ($email === '' && filter_var($p, FILTER_VALIDATE_EMAIL)) {
                    $email = strtolower($p);
                } elseif ($name === '') {
                    $name = $p;
                } elseif ($comp === '') {
                    $comp = $p;
                } elseif ($role === '') {
                    $role = $p;
                }
            }
            if ($email === '') continue;
            $chk->execute([$email]);
            if ((int)$chk->fetchColumn() > 0) continue;

            $dom = strtolower(substr(strrchr($email, '@'), 1));
            $pillar = (stripos($defaultService, 'DMARC') !== false || stripos($defaultService, 'BEC') !== false || stripos($defaultService, 'DeepShield') !== false)
                ? 'DeepShield'
                : (stripos($defaultService, 'KeyHub') !== false ? 'KeyHub' : 'Digital Core');
            $ref = 'KS-B2B-' . strtoupper(substr(md5($email . uniqid()), 0, 6));
            $ins->execute([
                $ref,
                $email,
                $dom,
                $pillar,
                $defaultService,
                $currentUser['full_name'] ?? 'Rodrigo Díaz',
                $name,
                $comp,
                $role,
                $defaultCountry,
            ]);
            $added++;
        }

        AdminCore::logAudit($currentUser['username'], 'BULK_PROSPECT_IMPORT', 'micro_leads', "Importados: {$added}");
        AdminCore::jsonOk([
            'added' => $added,
            'message' => "Se incorporaron {$added} nuevos prospectos B2B sin duplicar correos existentes.",
        ]);
    }

    if ($action === 'delete_lead') {
        if (($currentUser['role'] ?? '') !== 'superadmin') {
            AdminCore::jsonError('Solo Superadmin puede eliminar registros del pipeline.', 403);
        }
        $leadId = (int)($body['id'] ?? 0);
        $del = $db->prepare("DELETE FROM micro_leads WHERE id = ?");
        $del->execute([$leadId]);
        AdminCore::logAudit($currentUser['username'], 'LEAD_DELETE', "LEAD#{$leadId}", 'Registro eliminado');
        AdminCore::jsonOk(['message' => 'Registro eliminado.']);
    }

    AdminCore::jsonError('Acción no reconocida en pipeline.', 400);
}

AdminCore::jsonError('Método no permitido.', 405);
