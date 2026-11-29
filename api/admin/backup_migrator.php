<?php
/**
 * Keystone Command Console v4.5 — Respaldo Atómico SQLite & Migrador de Solo Lectura Pre-Corte a Producción (SOL-0342 / SOL-0410 / SOL-0411)
 * Acceso exclusivo: Rol superadmin.
 * Regla Global #1: Jamás escribe ni altera las bases de producción; solo lee en modo SQLITE3_OPEN_READONLY cuando se consulta o importa.
 */
require_once __DIR__ . '/_core.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET' && ($_GET['action'] ?? '') === 'download_sqlite') {
    AdminCore::startSecureSession();
    if (empty($_SESSION['ks_admin_user']) || ($_SESSION['ks_admin_user']['role'] ?? '') !== 'superadmin') {
        http_response_code(403);
        die('Solo Superadmin puede descargar respaldos íntegros de base de datos.');
    }

    $db = AdminCore::db();
    $tmpBackup = sys_get_temp_dir() . '/ks_console_backup_' . bin2hex(random_bytes(8)) . '.sqlite';
    @unlink($tmpBackup);

    $quoted = str_replace("'", "''", $tmpBackup);
    $db->exec("VACUUM INTO '{$quoted}'");

    if (!is_file($tmpBackup)) {
        http_response_code(500);
        die('No fue posible empaquetar el respaldo SQLite.');
    }

    AdminCore::logAudit($_SESSION['ks_admin_user']['username'], 'DB_BACKUP_DOWNLOAD', 'spatial_leads.sqlite', 'Descarga snapshot atómico');

    $dlName = 'Keystone_Console_Snapshot_' . date('Ymd_Hi') . '.sqlite';
    header('Content-Type: application/x-sqlite3');
    header('Content-Disposition: attachment; filename="' . $dlName . '"');
    header('Content-Length: ' . filesize($tmpBackup));
    readfile($tmpBackup);
    @unlink($tmpBackup);
    exit;
}

AdminCore::sendHeaders();
$currentUser = AdminCore::requireAuth(['superadmin']);
$db = AdminCore::db();

$pubRoot = AdminCore::getPublicHtmlRoot();
$candidateLegacyPaths = [
    $pubRoot . '/data/leads_keystone.sqlite',
    dirname(__DIR__, 4) . '/data/leads_keystone.sqlite',
    dirname(__DIR__, 3) . '/data/leads_keystone.sqlite',
    '/home/u705937345/domains/keystoneadvisors.cl/public_html/data/leads_keystone.sqlite',
];
$legacyDbPath = null;
foreach ($candidateLegacyPaths as $cand) {
    if (is_file($cand) && is_readable($cand)) {
        $legacyDbPath = $cand;
        break;
    }
}

$candidateMktPaths = [
    $pubRoot . '/data/marketing_keystone.sqlite',
    '/home/u705937345/domains/keystoneadvisors.cl/public_html/data/marketing_keystone.sqlite',
];
$legacyMktPath = null;
foreach ($candidateMktPaths as $candM) {
    if (is_file($candM) && is_readable($candM)) {
        $legacyMktPath = $candM;
        break;
    }
}

if ($method === 'GET') {
    $stagingStats = [
        'leads' => (int)$db->query("SELECT COUNT(*) FROM micro_leads")->fetchColumn(),
        'outbound_prospects' => (int)$db->query("SELECT COUNT(*) FROM micro_leads WHERE lead_origin = 'OUTBOUND_PROSPECT'")->fetchColumn(),
        'scans' => (int)$db->query("SELECT COUNT(*) FROM bec_scans")->fetchColumn(),
        'tenants' => (int)$db->query("SELECT COUNT(*) FROM deepshield_tenants")->fetchColumn(),
        'orders' => (int)$db->query("SELECT COUNT(*) FROM deepshield_orders")->fetchColumn(),
        'dmarc_reports' => (int)$db->query("SELECT COUNT(*) FROM dmarc_reports")->fetchColumn(),
        'site_events' => (int)$db->query("SELECT COUNT(*) FROM site_events")->fetchColumn(),
    ];

    $legacyInfo = ['available' => false, 'path_detected' => false, 'tables' => [], 'counts' => []];
    if ($legacyDbPath && class_exists('SQLite3')) {
        try {
            $ro = new SQLite3($legacyDbPath, SQLITE3_OPEN_READONLY);
            $tRes = $ro->query("SELECT name FROM sqlite_master WHERE type='table'");
            $tables = [];
            while ($r = $tRes->fetchArray(SQLITE3_ASSOC)) {
                $tables[] = $r['name'];
            }
            $counts = [];
            foreach (['requests', 'lead_status', 'leads', 'cyber_scans', 'bec_scans', 'dmarc_domains', 'watched_domains', 'deepshield_orders', 'site_events'] as $tb) {
                if (in_array($tb, $tables, true)) {
                    $counts[$tb] = (int)$ro->querySingle("SELECT COUNT(*) FROM \"{$tb}\"");
                }
            }
            $ro->close();

            if ($legacyMktPath) {
                $roM = new SQLite3($legacyMktPath, SQLITE3_OPEN_READONLY);
                $counts['mkt_settings'] = (int)$roM->querySingle("SELECT COUNT(*) FROM mkt_settings");
                $roM->close();
            }

            $legacyInfo = [
                'available' => true,
                'path_detected' => basename(dirname($legacyDbPath)) . '/' . basename($legacyDbPath),
                'tables' => $tables,
                'counts' => $counts,
            ];
        } catch (Exception $e) {
            $legacyInfo['error'] = $e->getMessage();
        }
    }

    AdminCore::jsonOk([
        'staging_stats' => $stagingStats,
        'legacy_source' => $legacyInfo,
    ]);
}

if ($method === 'POST') {
    $body = AdminCore::readJsonBody();
    $action = trim((string)($body['action'] ?? ''));

    if ($action === 'import_legacy_readonly') {
        if (!$legacyDbPath || !class_exists('SQLite3')) {
            AdminCore::jsonError('No se detectó archivo histórico leads_keystone.sqlite accesible en lectura.', 404);
        }

        $ro = new SQLite3($legacyDbPath, SQLITE3_OPEN_READONLY);
        $tRes = $ro->query("SELECT name FROM sqlite_master WHERE type='table'");
        $tables = [];
        while ($r = $tRes->fetchArray(SQLITE3_ASSOC)) {
            $tables[] = $r['name'];
        }

        $importedLeads = 0;
        $importedProspects = 0;
        $importedScans = 0;
        $importedDomains = 0;
        $importedEvents = 0;
        $importedMktSettings = 0;

        // 1A. Importar Cartera Estratégica de 213 Prospectos B2B desde requests + lead_status (SOL-0411)
        if (in_array('requests', $tables, true)) {
            $statusMap = [];
            if (in_array('lead_status', $tables, true)) {
                $qLs = $ro->query("SELECT * FROM lead_status");
                while ($lsRow = $qLs->fetchArray(SQLITE3_ASSOC)) {
                    $lid = (string)($lsRow['lead_id'] ?? '');
                    if ($lid !== '') {
                        $statusMap[$lid] = $lsRow;
                    }
                }
            }

            $qReq = $ro->query("SELECT * FROM requests ORDER BY id ASC LIMIT 2000");
            $chkReq = $db->prepare("SELECT COUNT(*) FROM micro_leads WHERE order_ref = ?");
            $insReq = $db->prepare("
                INSERT INTO micro_leads (
                    order_ref, action, email, domain, pillar, service_name,
                    contact_name, company, role_title, phone, country, lead_origin,
                    status, priority, assigned_to, notes, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'ALTA', ?, ?, ?, ?)
            ");

            while ($row = $qReq->fetchArray(SQLITE3_ASSOC)) {
                $idStr = (string)($row['id'] ?? '');
                $reqType = strtolower(trim((string)($row['type'] ?? 'prospect_b2b')));
                $origin = ($reqType === 'prospect_b2b') ? 'OUTBOUND_PROSPECT' : 'INBOUND_WEB';
                $ref = ($origin === 'OUTBOUND_PROSPECT' ? 'KS-B2B-' : 'KS-LEG-') . str_pad($idStr ?: (string)rand(100, 999), 4, '0', STR_PAD_LEFT);

                $chkReq->execute([$ref]);
                if ((int)$chkReq->fetchColumn() > 0) continue;

                $em = strtolower(trim((string)($row['email'] ?? '')));
                $dom = ($em !== '' && strpos($em, '@') !== false)
                    ? strtolower(substr(strrchr($em, '@'), 1))
                    : '';
                if ($em === '') {
                    $em = 'pendiente-correo-' . $idStr . '@prospeccion-linkedin.b2b';
                }
                $ls = $statusMap[$idStr] ?? ($statusMap['req_' . $idStr] ?? []);
                $rawSt = strtoupper(trim((string)($ls['status'] ?? 'NUEVO')));

                // Preservar fielmente los 179 NUEVO (por contactar) vs los 34 EN_SEGUIMIENTO
                $mappedStatus = 'NUEVO';
                if ($rawSt === 'EN_SEGUIMIENTO' || $rawSt === 'CONTACTADO') {
                    $mappedStatus = 'DIAGNOSTICO_ENVIADO';
                } elseif (in_array($rawSt, ['REUNION_EJECUTIVA', 'PROPUESTA', 'GANADO_KEYHUB', 'DESCARTADO'], true)) {
                    $mappedStatus = $rawSt;
                }

                $srv = trim((string)($row['service'] ?? 'Consultoría Ejecutiva'));
                $pillar = 'Digital Core';
                if (stripos($srv, 'Ciberseguridad') !== false || stripos($srv, 'DMARC') !== false || stripos($srv, 'BEC') !== false || stripos($srv, 'DeepShield') !== false) {
                    $pillar = 'DeepShield';
                } elseif (stripos($srv, 'KeyHub') !== false) {
                    $pillar = 'KeyHub';
                }

                $cName = trim((string)($row['name'] ?? ''));
                $comp = trim((string)($row['company'] ?? ''));
                $role = trim((string)($row['product_name'] ?? ''));
                $phone = trim((string)($row['phone'] ?? ''));
                $country = trim((string)($row['country'] ?? 'Chile'));
                $assigned = trim((string)($ls['assigned_to'] ?? 'Rodrigo Díaz'));

                $noteParts = [];
                if (!empty($ls['notes'])) $noteParts[] = trim((string)$ls['notes']);
                if (!empty($row['message'])) $noteParts[] = trim((string)$row['message']);
                $fullNotes = implode(' · ', $noteParts);

                $cAt = (string)($row['created_at'] ?? date('Y-m-d H:i:s'));
                $uAt = (string)($ls['updated_at'] ?? $cAt);

                $insReq->execute([
                    $ref,
                    $reqType ?: 'prospect_b2b',
                    $em,
                    $dom,
                    $pillar,
                    $srv,
                    $cName,
                    $comp,
                    $role,
                    $phone,
                    $country,
                    $origin,
                    $mappedStatus,
                    $assigned,
                    $fullNotes,
                    $cAt,
                    $uAt,
                ]);

                if ($origin === 'OUTBOUND_PROSPECT') {
                    $importedProspects++;
                } else {
                    $importedLeads++;
                }
            }
        }

        // 1B. Compatibilidad adicional si existiera tabla leads
        if (in_array('leads', $tables, true)) {
            $q = $ro->query("SELECT * FROM leads ORDER BY id ASC LIMIT 500");
            $chkL = $db->prepare("SELECT COUNT(*) FROM micro_leads WHERE LOWER(email) = LOWER(?) AND created_at = ?");
            $insL = $db->prepare("
                INSERT INTO micro_leads (order_ref, action, email, domain, pillar, service_name, notes, status, lead_origin, created_at)
                VALUES (?, 'legacy_import', ?, ?, 'Digital Core', ?, ?, 'NUEVO', 'INBOUND_WEB', ?)
            ");
            while ($row = $q->fetchArray(SQLITE3_ASSOC)) {
                $em = trim((string)($row['email'] ?? ''));
                if ($em === '' || strpos($em, '@') === false) continue;
                $cAt = (string)($row['created_at'] ?? date('Y-m-d H:i:s'));
                $chkL->execute([$em, $cAt]);
                if ((int)$chkL->fetchColumn() > 0) continue;

                $dom = strtolower(substr(strrchr($em, '@'), 1));
                $ref = 'KS-LEG-' . str_pad((string)($row['id'] ?? rand(100, 999)), 4, '0', STR_PAD_LEFT);
                $srv = trim((string)($row['service'] ?? ($row['interest'] ?? 'Consulta Histórica')));
                $nts = trim((string)($row['message'] ?? ($row['company'] ?? '')));
                $insL->execute([$ref, $em, $dom, $srv, $nts, $cAt]);
                $importedLeads++;
            }
        }

        // 2. Importar Escaneos BEC históricos desde cyber_scans y bec_scans
        foreach (['cyber_scans', 'bec_scans'] as $scanTb) {
            if (in_array($scanTb, $tables, true)) {
                $qS = $ro->query("SELECT * FROM \"{$scanTb}\" ORDER BY id ASC LIMIT 500");
                $chkS = $db->prepare("SELECT COUNT(*) FROM bec_scans WHERE LOWER(domain) = LOWER(?) AND created_at = ?");
                $insS = $db->prepare("
                    INSERT INTO bec_scans (scan_ref, domain, email, score, risk_level, dmarc_label, spf_status, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                while ($row = $qS->fetchArray(SQLITE3_ASSOC)) {
                    $dom = strtolower(trim((string)($row['domain'] ?? '')));
                    if ($dom === '') continue;
                    $cAt = (string)($row['created_at'] ?? date('Y-m-d H:i:s'));
                    $chkS->execute([$dom, $cAt]);
                    if ((int)$chkS->fetchColumn() > 0) continue;

                    $ref = (string)($row['scan_ref'] ?? ('BEC-LEG-' . ($row['id'] ?? rand(100, 999))));
                    $sc = (int)($row['score'] ?? ($row['security_score'] ?? 60));
                    $rk = (string)($row['risk_level'] ?? ($sc >= 80 ? 'Bajo' : 'Exposición Detectada'));
                    $dm = (string)($row['dmarc_status'] ?? ($row['dmarc_label'] ?? ($row['dmarc_policy'] ?? 'Histórico')));
                    $sp = (string)($row['spf_status'] ?? 'Histórico');
                    $insS->execute([$ref, $dom, $row['email'] ?? '', $sc, $rk, $dm, $sp, $cAt]);
                    $importedScans++;
                }
            }
        }

        // 3. Importar Dominios custodiados históricos
        foreach (['watched_domains', 'dmarc_domains'] as $domTable) {
            if (in_array($domTable, $tables, true)) {
                $qD = $ro->query("SELECT * FROM \"{$domTable}\"");
                $insD = $db->prepare("INSERT OR IGNORE INTO watched_domains (domain, client_name, tier) VALUES (?, ?, 'Enterprise')");
                while ($row = $qD->fetchArray(SQLITE3_ASSOC)) {
                    $dom = strtolower(trim((string)($row['domain'] ?? '')));
                    $cli = trim((string)($row['client_name'] ?? ($row['company_name'] ?? $dom)));
                    if ($dom !== '') {
                        $insD->execute([$dom, $cli]);
                        if ($insD->rowCount() > 0) {
                            $importedDomains++;
                        }
                    }
                }
            }
        }

        // 4. Importar Telemetría histórica de navegación (SOL-0281 -> SOL-0410) con IP anonimizada
        if (in_array('site_events', $tables, true)) {
            $qE = $ro->query("SELECT * FROM site_events ORDER BY id DESC LIMIT 2000");
            $chkE = $db->prepare("SELECT COUNT(*) FROM site_events WHERE session_id = ? AND event_name = ? AND created_at = ?");
            $insE = $db->prepare("
                INSERT INTO site_events (
                    session_id, event_name, page_path, card_id, card_title, cta_label,
                    duration_seconds, referrer_host, device_type, country, ip_hash, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            while ($row = $qE->fetchArray(SQLITE3_ASSOC)) {
                $sid = trim((string)($row['session_id'] ?? '')) ?: ('leg_' . ($row['id'] ?? rand(1000, 9999)));
                $evName = trim((string)($row['event_name'] ?? 'page_view'));
                $cAt = (string)($row['created_at'] ?? date('Y-m-d H:i:s'));
                $chkE->execute([$sid, $evName, $cAt]);
                if ((int)$chkE->fetchColumn() > 0) continue;

                $pPath = trim((string)($row['page_url'] ?? ($row['section'] ?? '/'))) ?: '/';
                $rawRef = trim((string)($row['referrer'] ?? ''));
                $rHost = $rawRef !== '' ? strtolower((string)(parse_url($rawRef, PHP_URL_HOST) ?? '')) : '';
                $ipHash = !empty($row['ip_address']) ? AdminCore::anonymizeIp((string)$row['ip_address']) : '';

                $insE->execute([
                    $sid,
                    $evName,
                    substr($pPath, 0, 120),
                    substr((string)($row['product_id'] ?? ''), 0, 40),
                    substr((string)($row['product_name'] ?? ''), 0, 100),
                    substr((string)($row['cta_text'] ?? ($row['cta_type'] ?? '')), 0, 100),
                    (int)($row['duration_seconds'] ?? 0),
                    substr($rHost, 0, 100),
                    (string)($row['device'] ?? 'Escritorio'),
                    (string)($row['country'] ?? 'CL'),
                    $ipHash,
                    $cAt,
                ]);
                $importedEvents++;
            }
        }

        $ro->close();

        // 5. Importar Credenciales OAuth de Google Ads, LinkedIn e IA desde marketing_keystone.sqlite (SOL-0411)
        if ($legacyMktPath) {
            try {
                $roM = new SQLite3($legacyMktPath, SQLITE3_OPEN_READONLY);
                $resM = $roM->query("SELECT setting_key, setting_value FROM mkt_settings");
                $cfg = AdminCore::getNotificationSettings();
                while ($mRow = $resM->fetchArray(SQLITE3_ASSOC)) {
                    $k = (string)$mRow['setting_key'];
                    $v = (string)$mRow['setting_value'];
                    if ($v !== '' && empty($cfg[$k])) {
                        $cfg[$k] = $v;
                        $importedMktSettings++;
                    }
                }
                $roM->close();
                if ($importedMktSettings > 0) {
                    AdminCore::saveSetting('notification_settings', $cfg, $currentUser['username']);
                }
            } catch (Throwable $e) {
                // ignore
            }
        }

        AdminCore::logAudit(
            $currentUser['username'],
            'LEGACY_DB_IMPORT',
            basename($legacyDbPath),
            "ProspectosB2B:{$importedProspects} · Leads:{$importedLeads} · Scans:{$importedScans} · Dom:{$importedDomains} · Events:{$importedEvents} · MktKeys:{$importedMktSettings}"
        );
        AdminCore::jsonOk([
            'imported_prospects' => $importedProspects,
            'imported_leads' => $importedLeads,
            'imported_scans' => $importedScans,
            'imported_domains' => $importedDomains,
            'imported_events' => $importedEvents,
            'imported_mkt_settings' => $importedMktSettings,
            'message' => "Sincronización histórica completada (lectura segura): {$importedProspects} prospectos B2B, {$importedLeads} leads web, {$importedScans} escaneos BEC, {$importedDomains} dominios, {$importedEvents} eventos y {$importedMktSettings} llaves OAuth/IA incorporados.",
        ]);
    }

    AdminCore::jsonError('Acción desconocida.', 400);
}
