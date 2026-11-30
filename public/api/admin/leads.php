<?php
/**
 * Keystone Command Console v4.5 — Pipeline B2B, Cartera Outbound (213), Atribución GCLID & Radar BEC (SOL-0334 / SOL-0411)
 */
require_once __DIR__ . '/_core.php';
require_once __DIR__ . '/_pdf_generator.php';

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

    // 4. Catálogo de Dominios Corporativos Conocidos + Auto-Resolución de Correos Personales (SOL-0426)
    $knownDomainMap = [
        'inmotion.com.do' => 'INMOTION',
        'falp.org' => 'FALP · Fundación Arturo López Pérez',
        'kvz.cl' => 'KUVAZ SOLUTIONS',
        'dercoparts.cl' => 'DERCO / DERCOPARTS',
        'bv.com.do' => 'BANCO VIMENCA',
        'bsc.com.do' => 'BANCO SANTA CRUZ',
        'surgescapacitaciones.cl' => 'SURGES CAPACITACIONES',
        'sinnotario.cl' => 'SIN NOTARIO',
    ];

    try {
        $wRows = $db->query("SELECT domain, client_name FROM watched_domains ORDER BY id DESC")->fetchAll();
        foreach ($wRows as $wr) {
            $wd = strtolower(trim((string)($wr['domain'] ?? '')));
            if ($wd !== '' && $wd !== 'keystoneadvisors.cl' && !AdminCore::isGenericEmailDomain($wd) && !isset($knownDomainMap[$wd])) {
                $knownDomainMap[$wd] = trim((string)($wr['client_name'] ?? '')) ?: strtoupper($wd);
            }
        }
    } catch (Throwable $e) {
        // continuar
    }

    // Índices cruzados para resolver automáticamente correos personales (ej. marcelofuchs@gmail.com -> falp.org)
    $corpProfileBySlug = [];
    $corpDomainByCompany = [
        'falp' => 'falp.org',
        'inmotion' => 'inmotion.com.do',
        'kuvaz' => 'kvz.cl',
        'derco' => 'dercoparts.cl',
        'vimenca' => 'bv.com.do',
        'santacruz' => 'bsc.com.do',
    ];

    foreach ($leads as $lr) {
        $ld = strtolower(trim((string)($lr['domain'] ?? '')));
        $lc = trim((string)($lr['company'] ?? ''));
        $ln = trim((string)($lr['contact_name'] ?? ''));
        $le = strtolower(trim((string)($lr['email'] ?? '')));
        $lp = trim((string)($lr['phone'] ?? ''));

        if ($ld !== '' && !AdminCore::isGenericEmailDomain($ld)) {
            if (!isset($knownDomainMap[$ld]) || $knownDomainMap[$ld] === strtoupper($ld)) {
                $knownDomainMap[$ld] = $lc !== '' ? $lc : strtoupper($ld);
            }
            if ($lc !== '') {
                $compSlug = preg_replace('/[^a-z0-9]/', '', strtolower($lc));
                if ($compSlug !== '') {
                    $corpDomainByCompany[$compSlug] = $ld;
                }
            }
            if ($ln !== '') {
                $nameSlug = preg_replace('/[^a-z0-9]/', '', strtolower(@iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $ln) ?: $ln));
                if (strlen($nameSlug) >= 5) {
                    $corpProfileBySlug[$nameSlug] = [
                        'domain' => $ld,
                        'contact_name' => $ln,
                        'company' => $lc,
                        'phone' => $lp,
                    ];
                }
            }
            if (strpos($le, '@') !== false && strpos($le, 'pendiente-correo-') !== 0) {
                $localPart = explode('@', $le)[0];
                $localSlug = preg_replace('/[^a-z0-9]/', '', $localPart);
                if (strlen($localSlug) >= 5 && !isset($corpProfileBySlug[$localSlug])) {
                    $corpProfileBySlug[$localSlug] = [
                        'domain' => $ld,
                        'contact_name' => $ln,
                        'company' => $lc,
                        'phone' => $lp,
                    ];
                }
            }
        }
    }

    foreach ($scans as $sr) {
        $sd = strtolower(trim((string)($sr['domain'] ?? '')));
        if ($sd !== '' && $sd !== 'keystoneadvisors.cl' && !AdminCore::isGenericEmailDomain($sd) && !isset($knownDomainMap[$sd])) {
            $knownDomainMap[$sd] = strtoupper($sd);
        }
    }

    foreach ($leads as &$lRef) {
        $curDom = strtolower(trim((string)($lRef['domain'] ?? '')));
        if (!AdminCore::isGenericEmailDomain($curDom)) {
            $lRef['suggested_corp_domain'] = $curDom;
            continue;
        }
        $suggested = '';
        $lEmail = strtolower(trim((string)($lRef['email'] ?? '')));
        $lLocal = strpos($lEmail, '@') !== false ? preg_replace('/[^a-z0-9]/', '', explode('@', $lEmail)[0]) : '';
        $lName = trim((string)($lRef['contact_name'] ?? ''));
        $lNameSlug = $lName !== '' ? preg_replace('/[^a-z0-9]/', '', strtolower(@iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $lName) ?: $lName)) : '';
        $lComp = trim((string)($lRef['company'] ?? ''));
        $lCompSlug = $lComp !== '' ? preg_replace('/[^a-z0-9]/', '', strtolower($lComp)) : '';

        if ($lNameSlug !== '' && isset($corpProfileBySlug[$lNameSlug])) {
            $hit = $corpProfileBySlug[$lNameSlug];
            $suggested = $hit['domain'];
            if (empty($lRef['company']) && !empty($hit['company'])) $lRef['suggested_company'] = $hit['company'];
            if (empty($lRef['phone']) && !empty($hit['phone'])) $lRef['suggested_phone'] = $hit['phone'];
        } elseif ($lLocal !== '' && isset($corpProfileBySlug[$lLocal])) {
            $hit = $corpProfileBySlug[$lLocal];
            $suggested = $hit['domain'];
            if (empty($lRef['contact_name']) && !empty($hit['contact_name'])) $lRef['suggested_contact_name'] = $hit['contact_name'];
            if (empty($lRef['company']) && !empty($hit['company'])) $lRef['suggested_company'] = $hit['company'];
            if (empty($lRef['phone']) && !empty($hit['phone'])) $lRef['suggested_phone'] = $hit['phone'];
        } elseif ($lCompSlug !== '') {
            foreach ($corpDomainByCompany as $cKey => $cDom) {
                if (strpos($lCompSlug, $cKey) !== false || strpos($cKey, $lCompSlug) !== false) {
                    $suggested = $cDom;
                    break;
                }
            }
        }
        $lRef['suggested_corp_domain'] = $suggested;
    }
    unset($lRef);

    $knownDomainsList = [];
    foreach ($knownDomainMap as $dKey => $cLabel) {
        $knownDomainsList[] = [
            'domain' => $dKey,
            'company' => $cLabel,
        ];
    }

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
        'known_domains' => $knownDomainsList,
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
        $explicitDomain = isset($body['domain']) ? strtolower(trim((string)$body['domain'])) : '';
        if ($explicitDomain !== '' && !AdminCore::isGenericEmailDomain($explicitDomain)) {
            $domain = preg_replace('/^https?:\/\/(www\.)?/i', '', $explicitDomain);
            $domain = explode('/', $domain)[0];
        } elseif (!$isPlaceholderEmail && strpos($email, '@') !== false) {
            $emailDom = strtolower(substr(strrchr($email, '@'), 1));
            if (!AdminCore::isGenericEmailDomain($emailDom) || $domain === '') {
                $domain = $emailDom;
            }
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

    // Envío Manual 1-Clic de Dosier Ejecutivo BEC / DNS en PDF (Email SMTP + WhatsApp PDF — SOL-0426)
    if ($action === 'send_bec_dossier') {
        $leadId = (int)($body['lead_id'] ?? 0);
        $rawDomain = strtolower(trim((string)($body['domain'] ?? '')));
        $rawDomain = preg_replace('/^https?:\/\/(www\.)?/i', '', $rawDomain);
        $rawDomain = trim(explode('/', $rawDomain)[0]);
        if (strpos($rawDomain, '@') !== false) {
            $rawDomain = strtolower(substr(strrchr($rawDomain, '@'), 1));
        }

        if ($rawDomain === '' || strpos($rawDomain, '.') === false) {
            AdminCore::jsonError('Indique un dominio corporativo válido para generar el Dosier BEC (ej. inmotion.com.do o falp.org).', 422);
        }
        if (AdminCore::isGenericEmailDomain($rawDomain)) {
            AdminCore::jsonError("El dominio '{$rawDomain}' es un proveedor de correo personal gratuito. Ingrese o seleccione el dominio corporativo de la empresa (ej. falp.org, inmotion.com.do).", 422);
        }

        $channels = $body['channels'] ?? ['email'];
        if (!is_array($channels) || empty($channels)) {
            $channels = ['email'];
        }
        $wantEmail = in_array('email', $channels, true);
        $wantWhatsApp = in_array('whatsapp', $channels, true);
        $scanOnly = in_array('scan_only', $channels, true);

        $leadRow = null;
        if ($leadId > 0) {
            $lSt = $db->prepare("SELECT * FROM micro_leads WHERE id = ? LIMIT 1");
            $lSt->execute([$leadId]);
            $leadRow = $lSt->fetch() ?: null;
        }

        $toEmail = strtolower(trim((string)($body['to_email'] ?? ($leadRow['email'] ?? ''))));
        $toWhatsApp = trim((string)($body['to_whatsapp'] ?? ($leadRow['phone'] ?? '')));
        $recipientName = trim((string)($body['recipient_name'] ?? ($leadRow['contact_name'] ?? '')));
        $companyName = trim((string)($body['company_name'] ?? ($leadRow['company'] ?? '')));
        $customNote = trim((string)($body['custom_note'] ?? ''));

        if ($wantEmail) {
            $isPlaceholder = (strpos($toEmail, 'pendiente-correo-') === 0 || strpos($toEmail, '@prospeccion-linkedin.b2b') !== false);
            if ($toEmail === '' || $isPlaceholder || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
                AdminCore::jsonError('Indique un correo electrónico válido para enviar el Dosier PDF por Email.', 422);
            }
        }
        if ($wantWhatsApp && strlen(preg_replace('/[^0-9]/', '', $toWhatsApp)) < 8) {
            AdminCore::jsonError('Indique un número de teléfono móvil válido con código de país (ej. +569... o +52...) para enviar el PDF por WhatsApp.', 422);
        }

        try {
            $scan = AdminCore::runPassiveDomainCheck($rawDomain);
        } catch (InvalidArgumentException $e) {
            AdminCore::jsonError('Dominio inválido para auditoría DNS: ' . $rawDomain, 422);
        }

        $scanRef = 'BEC-' . strtoupper(substr(md5(uniqid((string)mt_rand(), true)), 0, 7));
        $db->prepare("
            INSERT INTO bec_scans (scan_ref, domain, email, score, risk_level, dmarc_label, spf_status, mx_status, tls_status, ip_address)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ")->execute([
            $scanRef,
            $scan['domain'],
            $toEmail,
            $scan['score'],
            $scan['risk_level'],
            $scan['dmarc'],
            $scan['spf'],
            $scan['mx'],
            $scan['https_hsts'],
            AdminCore::anonymizeIp(),
        ]);
        $newScanId = (int)$db->lastInsertId();

        $scanForPdf = array_merge($scan, ['scan_ref' => $scanRef]);
        $pdfBytes = KeystoneExecutivePdf::buildBecDossierBytes($scanForPdf);
        $pdfFilename = 'Dosier_BEC_' . preg_replace('/[^a-zA-Z0-9.-]/', '_', (string)$scan['domain']) . '.pdf';
        $summaryLabel = "Score {$scan['score']}/100 · DMARC: {$scan['dmarc']}";

        if ($scanOnly) {
            if ($leadRow) {
                $updDom = AdminCore::isGenericEmailDomain((string)($leadRow['domain'] ?? '')) ? $scan['domain'] : (string)$leadRow['domain'];
                $db->prepare("UPDATE micro_leads SET domain = ?, scan_summary = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?")
                   ->execute([$updDom, $summaryLabel, (int)$leadRow['id']]);
            }
            AdminCore::logAudit($currentUser['username'], 'BEC_DOSSIER_GEN', $scan['domain'], "Scan#{$newScanId} ({$summaryLabel})");
            AdminCore::jsonOk([
                'scan_id' => $newScanId,
                'scan_ref' => $scanRef,
                'scan' => $scan,
                'pdf_url' => "/api/admin/reports.php?type=bec_pdf&id={$newScanId}",
                'message' => "Dosier PDF generado para {$scan['domain']} ({$summaryLabel}).",
            ]);
        }

        $cfg = AdminCore::getNotificationSettings();
        $results = [];
        $errors = [];

        if ($wantEmail) {
            $trackTok = 'bec_' . bin2hex(random_bytes(11));
            $host = AdminCore::safeHost();
            $pixelUrl = "https://{$host}/api/track.php?o={$trackTok}";
            $ctaUrl = "https://{$host}/api/track.php?c={$trackTok}&p=trust&domain=" . rawurlencode((string)$scan['domain']);

            $subject = "Dosier Ejecutivo Anti-BEC & Autenticación DNS — {$scan['domain']} ({$scan['score']}/100) | Keystone Advisors";
            $htmlBody = AdminCore::buildExecutiveBecEmailHtml($scanForPdf, $recipientName, $companyName, $customNote, $ctaUrl, $pixelUrl);

            $mailRes = AdminCore::sendSmtpEmail($toEmail, $subject, $htmlBody, $cfg, $pdfBytes, $pdfFilename);
            if (!empty($mailRes['success'])) {
                $results[] = "Email SMTP entregado a {$toEmail} (con {$pdfFilename})";
                $resolvedLeadId = $leadId;
                if ($resolvedLeadId <= 0) {
                    $fSt = $db->prepare("SELECT id FROM micro_leads WHERE LOWER(email) = ? ORDER BY id DESC LIMIT 1");
                    $fSt->execute([$toEmail]);
                    $resolvedLeadId = (int)($fSt->fetchColumn() ?: 0);
                }
                $db->prepare("
                    INSERT INTO outbound_dispatches (campaign_id, lead_id, recipient_email, recipient_name, subject, track_token, status)
                    VALUES (0, ?, ?, ?, ?, ?, 'SENT')
                ")->execute([$resolvedLeadId, $toEmail, $recipientName ?: 'Ejecutivo', $subject, $trackTok]);
            } else {
                $errors[] = 'Email: ' . ($mailRes['error'] ?? 'Error SMTP');
            }
        }

        if ($wantWhatsApp) {
            $firstName = $recipientName !== '' ? explode(' ', $recipientName)[0] : '';
            $waGreet = $firstName !== '' ? "Hola {$firstName}, te" : "Hola, te";
            $noteBlock = $customNote !== '' ? ("\n\n💬 " . $customNote) : '';
            $waCaption = "🛡️ *Keystone Advisors · Dosier Ejecutivo BEC & DNS*\n\n"
                . "{$waGreet} adjunto en PDF el diagnóstico pasivo de seguridad de correo para *{$scan['domain']}*:\n\n"
                . "• *Score de Blindaje:* {$scan['score']}/100 ({$scan['risk_level']})\n"
                . "• *Política DMARC:* {$scan['dmarc']}\n"
                . "• *Política SPF:* {$scan['spf']}"
                . $noteBlock . "\n\n"
                . "🔗 Verificación en vivo: https://keystoneadvisors.cl/trust/?domain=" . rawurlencode((string)$scan['domain']) . "\n"
                . "— *Rodrigo Díaz · Keystone Advisors*";

            $waRes = AdminCore::sendWhatsAppDocument($toWhatsApp, $pdfBytes, $pdfFilename, $waCaption, $cfg, 'keystone-general');
            if (!empty($waRes['success'])) {
                $results[] = "PDF enviado por WhatsApp a +{$waRes['resolved_number']}";
            } else {
                $errors[] = 'WhatsApp: ' . ($waRes['error'] ?? 'Error Gateway');
            }
        }

        if (empty($results) && !empty($errors)) {
            AdminCore::jsonError('No se pudo completar el despacho: ' . implode(' | ', $errors), 502);
        }

        // Actualizar ficha del lead con el dominio corporativo auditado, teléfono y estado DIAGNOSTICO_ENVIADO
        if ($leadRow) {
            $newDom = AdminCore::isGenericEmailDomain((string)($leadRow['domain'] ?? '')) ? $scan['domain'] : (string)$leadRow['domain'];
            $newPhone = (!empty($leadRow['phone'])) ? (string)$leadRow['phone'] : $toWhatsApp;
            $newName = (!empty($leadRow['contact_name'])) ? (string)$leadRow['contact_name'] : $recipientName;
            $newComp = (!empty($leadRow['company'])) ? (string)$leadRow['company'] : $companyName;
            $stampCl = AdminCore::toChileTime(gmdate('Y-m-d H:i:s'));
            $appendNote = "[{$stampCl} CLT] Dosier BEC ({$scan['domain']} · {$scan['score']}/100) enviado vía " . implode(' + ', $channels);
            $mergedNotes = trim(((string)($leadRow['notes'] ?? '')) . "\n" . $appendNote);

            $db->prepare("
                UPDATE micro_leads
                SET domain = ?,
                    phone = ?,
                    contact_name = ?,
                    company = ?,
                    scan_summary = ?,
                    notes = ?,
                    status = CASE WHEN COALESCE(status, 'NUEVO') = 'NUEVO' THEN 'DIAGNOSTICO_ENVIADO' ELSE status END,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ")->execute([$newDom, $newPhone, $newName, $newComp, $summaryLabel, $mergedNotes, (int)$leadRow['id']]);
        }

        AdminCore::logAudit(
            $currentUser['username'],
            'BEC_DOSSIER_SENT',
            $scan['domain'],
            implode(' | ', $results) . (!empty($errors) ? ' [Parcial: ' . implode('; ', $errors) . ']' : '')
        );

        AdminCore::jsonOk([
            'scan_id' => $newScanId,
            'scan_ref' => $scanRef,
            'scan' => $scan,
            'scan_summary' => $summaryLabel,
            'pdf_url' => "/api/admin/reports.php?type=bec_pdf&id={$newScanId}",
            'delivered' => $results,
            'warnings' => $errors,
            'message' => implode(' · ', $results) . (!empty($errors) ? ' (Aviso: ' . implode('; ', $errors) . ')' : ''),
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
