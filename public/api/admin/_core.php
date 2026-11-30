<?php
/**
 * Keystone Command Console v4.5 — Core Database, Auth, RBAC, TOTP 2FA, SMTP & WhatsApp Engine (SOL-0335 / SOL-0348 / SOL-0409 / SOL-0411)
 */
@ini_set('display_errors', '0');
@ini_set('log_errors', '1');

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath((string)$_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}

class AdminCore {
    public const CONSOLE_VERSION = '4.6.5';
    public const CONSOLE_SOL_REF = 'SOL-0426';
    public const CONSOLE_RELEASE_DATE = '2026-11-30';

    public static function isGenericEmailDomain(string $domain): bool {
        $d = strtolower(trim($domain));
        if ($d === '' || strpos($d, 'prospeccion-linkedin.b2b') !== false) {
            return true;
        }
        $generics = [
            'gmail.com', 'googlemail.com', 'hotmail.com', 'hotmail.cl', 'hotmail.es',
            'outlook.com', 'outlook.cl', 'outlook.es', 'live.com', 'live.cl', 'msn.com',
            'yahoo.com', 'yahoo.es', 'yahoo.cl', 'icloud.com', 'me.com', 'mac.com',
            'proton.me', 'protonmail.com', 'aol.com', 'zoho.com',
        ];
        return in_array($d, $generics, true);
    }

    /**
     * Convierte un timestamp UTC ("YYYY-MM-DD HH:MM:SS") a Hora Oficial de Chile (America/Santiago).
     */
    public static function toChileTime(?string $utcTs): ?string {
        if ($utcTs === null || trim($utcTs) === '') {
            return $utcTs;
        }
        try {
            $dt = new DateTime(trim($utcTs), new DateTimeZone('UTC'));
            $dt->setTimezone(new DateTimeZone('America/Santiago'));
            return $dt->format('Y-m-d H:i:s');
        } catch (Throwable $e) {
            return $utcTs;
        }
    }

    public static function chileTodayBoundsUtc(): array {
        $tzCl = new DateTimeZone('America/Santiago');
        $tzUtc = new DateTimeZone('UTC');
        $startCl = new DateTime('today 00:00:00', $tzCl);
        $endCl = new DateTime('today 23:59:59', $tzCl);
        $startCl->setTimezone($tzUtc);
        $endCl->setTimezone($tzUtc);
        return [
            'start_utc' => $startCl->format('Y-m-d H:i:s'),
            'end_utc' => $endCl->format('Y-m-d H:i:s'),
        ];
    }

    private static ?PDO $pdo = null;

    public static function sendHeaders(): void {
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
            http_response_code(200);
            exit;
        }
    }

    public static function startSecureSession(): void {
        if (session_status() === PHP_SESSION_NONE) {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['SERVER_PORT'] ?? '') == 443);
            @session_start([
                'name' => 'KS_SPATIAL_ADMIN_SID',
                'cookie_httponly' => true,
                'cookie_secure' => $isHttps,
                'cookie_samesite' => 'Lax',
                'gc_maxlifetime' => 14400,
            ]);
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
        }
    }

    public static function detectEnvTier(): string {
        $dirPath = str_replace('\\', '/', __DIR__);
        if (strpos($dirPath, '/public_html/dev/') !== false) {
            return 'DEV';
        }
        if (strpos($dirPath, '/public_html/qa/') !== false) {
            return 'QA';
        }
        $host = strtolower($_SERVER['HTTP_HOST'] ?? '');
        if (strpos($host, 'dev.') === 0) {
            return 'DEV';
        }
        if (strpos($host, 'qa.') === 0) {
            return 'QA';
        }
        return 'PROD';
    }

    public static function getPublicHtmlRoot(): string {
        // En subdirectorios (public_html/dev/api/admin o public_html/qa/api/admin) -> dirname(__DIR__, 3) = public_html
        // En raíz de producción (public_html/api/admin) -> dirname(__DIR__, 2) = public_html
        $dirPath = str_replace('\\', '/', __DIR__);
        if (strpos($dirPath, '/public_html/dev/') !== false || strpos($dirPath, '/public_html/qa/') !== false) {
            return dirname(__DIR__, 3);
        }
        return dirname(__DIR__, 2);
    }

    public static function getDataDir(): string {
        $tier = self::detectEnvTier();
        $root = self::getPublicHtmlRoot();
        if ($tier === 'DEV') {
            $dataDir = $root . '/dev_leads_data';
        } elseif ($tier === 'QA') {
            $dataDir = $root . '/qa_leads_data';
        } else {
            // Para Producción: carpeta protegida fuera de sobreescritura estática
            $dataDir = $root . '/prod_leads_data';
        }
        if (!is_dir($dataDir)) {
            @mkdir($dataDir, 0700, true);
        }
        @chmod($dataDir, 0700);
        $htFile = $dataDir . '/.htaccess';
        if (!is_file($htFile)) {
            @file_put_contents($htFile, "Require all denied\nDeny from all\n");
        }
        return $dataDir;
    }

    public static function db(): PDO {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $dbPath = self::getDataDir() . '/spatial_leads.sqlite';
        $pdo = new PDO('sqlite:' . $dbPath);
        @chmod($dbPath, 0600);
        if (is_file($dbPath . '-wal')) {
            @chmod($dbPath . '-wal', 0600);
        }
        if (is_file($dbPath . '-shm')) {
            @chmod($dbPath . '-shm', 0600);
        }
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA journal_mode = WAL;');
        $pdo->exec('PRAGMA foreign_keys = ON;');

        self::initSchema($pdo);
        self::$pdo = $pdo;
        return $pdo;
    }

    private static function initSchema(PDO $db): void {
        // 1. Usuarios administrativos con RBAC + 2FA TOTP + Google SSO
        $db->exec("CREATE TABLE IF NOT EXISTS admin_users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT UNIQUE NOT NULL,
            email TEXT DEFAULT '',
            password_hash TEXT NOT NULL,
            full_name TEXT DEFAULT '',
            role TEXT DEFAULT 'comercial',
            totp_secret TEXT DEFAULT '',
            totp_enabled INTEGER DEFAULT 0,
            google_sub TEXT DEFAULT '',
            is_active INTEGER DEFAULT 1,
            last_login DATETIME,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $uCols = array_column($db->query("PRAGMA table_info(admin_users)")->fetchAll(), 'name');
        if (!in_array('email', $uCols, true)) {
            $db->exec("ALTER TABLE admin_users ADD COLUMN email TEXT DEFAULT ''");
        }
        if (!in_array('totp_secret', $uCols, true)) {
            $db->exec("ALTER TABLE admin_users ADD COLUMN totp_secret TEXT DEFAULT ''");
        }
        if (!in_array('totp_enabled', $uCols, true)) {
            $db->exec("ALTER TABLE admin_users ADD COLUMN totp_enabled INTEGER DEFAULT 0");
        }
        if (!in_array('google_sub', $uCols, true)) {
            $db->exec("ALTER TABLE admin_users ADD COLUMN google_sub TEXT DEFAULT ''");
        }

        // 2. Rate Limiting anti fuerza bruta y abuso de endpoints públicos (SOL-0348)
        $db->exec("CREATE TABLE IF NOT EXISTS login_attempts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            ip_address TEXT NOT NULL,
            username TEXT DEFAULT '',
            attempted_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $db->exec("CREATE TABLE IF NOT EXISTS api_rate_limits (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            bucket TEXT NOT NULL,
            ip_hash TEXT NOT NULL,
            created_at INTEGER NOT NULL
        )");
        $db->exec("CREATE INDEX IF NOT EXISTS idx_rate_bucket_ip ON api_rate_limits(bucket, ip_hash, created_at)");

        // 2b. Telemetría First-Party Anonimizada & Embudo Comercial Espacial v2 (SOL-0410)
        $db->exec("CREATE TABLE IF NOT EXISTS site_events (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            session_id TEXT NOT NULL,
            event_name TEXT NOT NULL,
            page_path TEXT DEFAULT '/',
            chapter_label TEXT DEFAULT '',
            card_id TEXT DEFAULT '',
            card_title TEXT DEFAULT '',
            cta_label TEXT DEFAULT '',
            scroll_pct INTEGER DEFAULT 0,
            duration_seconds INTEGER DEFAULT 0,
            referrer_host TEXT DEFAULT '',
            utm_source TEXT DEFAULT '',
            utm_medium TEXT DEFAULT '',
            utm_campaign TEXT DEFAULT '',
            device_type TEXT DEFAULT 'Escritorio',
            bot_name TEXT DEFAULT '',
            country TEXT DEFAULT 'CL',
            ip_hash TEXT DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        $db->exec("CREATE INDEX IF NOT EXISTS idx_site_events_created ON site_events(created_at)");
        $db->exec("CREATE INDEX IF NOT EXISTS idx_site_events_session ON site_events(session_id)");
        $db->exec("CREATE INDEX IF NOT EXISTS idx_site_events_name ON site_events(event_name)");

        // 3. Micro-leads del sitio espacial + trazabilidad KeyHub
        $db->exec("CREATE TABLE IF NOT EXISTS micro_leads (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_ref TEXT NOT NULL,
            action TEXT NOT NULL,
            email TEXT NOT NULL,
            domain TEXT,
            pillar TEXT,
            service_name TEXT,
            price_info TEXT,
            scan_summary TEXT,
            status TEXT DEFAULT 'NUEVO',
            priority TEXT DEFAULT 'ALTA',
            assigned_to TEXT DEFAULT '',
            notes TEXT DEFAULT '',
            keyhub_card_code TEXT DEFAULT '',
            keyhub_project_key TEXT DEFAULT '',
            keyhub_synced_at DATETIME,
            ip_address TEXT,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $leadCols = array_column($db->query("PRAGMA table_info(micro_leads)")->fetchAll(), 'name');
        foreach ([
            'status' => "TEXT DEFAULT 'NUEVO'",
            'priority' => "TEXT DEFAULT 'ALTA'",
            'assigned_to' => "TEXT DEFAULT ''",
            'notes' => "TEXT DEFAULT ''",
            'keyhub_card_code' => "TEXT DEFAULT ''",
            'keyhub_project_key' => "TEXT DEFAULT ''",
            'keyhub_synced_at' => "DATETIME",
            'updated_at' => "DATETIME",
            'contact_name' => "TEXT DEFAULT ''",
            'company' => "TEXT DEFAULT ''",
            'role_title' => "TEXT DEFAULT ''",
            'phone' => "TEXT DEFAULT ''",
            'country' => "TEXT DEFAULT ''",
            'lead_origin' => "TEXT DEFAULT 'INBOUND_WEB'",
            'gclid' => "TEXT DEFAULT ''",
            'li_fat_id' => "TEXT DEFAULT ''",
            'utm_source' => "TEXT DEFAULT ''",
            'utm_medium' => "TEXT DEFAULT ''",
            'utm_campaign' => "TEXT DEFAULT ''",
            'offline_conv_synced_at' => "DATETIME",
            'cadence_status' => "TEXT DEFAULT 'IDLE'",
            'cadence_step' => "INTEGER DEFAULT 0",
            'next_touch_at' => "DATETIME",
            'last_touch_at' => "DATETIME",
        ] as $cName => $cDef) {
            if (!in_array($cName, $leadCols, true)) {
                $db->exec("ALTER TABLE micro_leads ADD COLUMN {$cName} {$cDef}");
            }
        }
        $db->exec("CREATE INDEX IF NOT EXISTS idx_micro_leads_origin ON micro_leads(lead_origin)");
        $db->exec("CREATE INDEX IF NOT EXISTS idx_micro_leads_email ON micro_leads(email)");

        // 4. Escaneos pasivos BEC
        $db->exec("CREATE TABLE IF NOT EXISTS bec_scans (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            scan_ref TEXT NOT NULL,
            domain TEXT NOT NULL,
            email TEXT,
            score INTEGER NOT NULL,
            risk_level TEXT NOT NULL,
            dmarc_label TEXT,
            spf_status TEXT,
            mx_status TEXT DEFAULT '',
            tls_status TEXT DEFAULT '',
            ip_address TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $scanCols = array_column($db->query("PRAGMA table_info(bec_scans)")->fetchAll(), 'name');
        if (!in_array('mx_status', $scanCols, true)) {
            $db->exec("ALTER TABLE bec_scans ADD COLUMN mx_status TEXT DEFAULT ''");
        }
        if (!in_array('tls_status', $scanCols, true)) {
            $db->exec("ALTER TABLE bec_scans ADD COLUMN tls_status TEXT DEFAULT ''");
        }

        // 5. Configuración viva del sitio, SMTP, WhatsApp y OAuth
        $db->exec("CREATE TABLE IF NOT EXISTS site_settings (
            setting_key TEXT PRIMARY KEY,
            setting_value TEXT NOT NULL,
            updated_by TEXT DEFAULT 'system',
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // 6. Dominios corporativos bajo vigilancia activa
        $db->exec("CREATE TABLE IF NOT EXISTS watched_domains (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            domain TEXT UNIQUE NOT NULL,
            client_name TEXT NOT NULL,
            tier TEXT DEFAULT 'Enterprise',
            last_score INTEGER DEFAULT 100,
            dmarc_policy TEXT DEFAULT 'Verificando',
            spf_status TEXT DEFAULT 'Verificando',
            tls_status TEXT DEFAULT 'Verificando',
            is_active INTEGER DEFAULT 1,
            badge_installed INTEGER DEFAULT 0,
            badge_impressions INTEGER DEFAULT 0,
            badge_last_origin TEXT DEFAULT '',
            badge_last_seen_at DATETIME,
            last_checked_at DATETIME,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $wdCols = array_column($db->query("PRAGMA table_info(watched_domains)")->fetchAll(), 'name');
        foreach ([
            'badge_installed' => "INTEGER DEFAULT 0",
            'badge_impressions' => "INTEGER DEFAULT 0",
            'badge_last_origin' => "TEXT DEFAULT ''",
            'badge_last_seen_at' => "DATETIME",
        ] as $cName => $cDef) {
            if (!in_array($cName, $wdCols, true)) {
                $db->exec("ALTER TABLE watched_domains ADD COLUMN {$cName} {$cDef}");
            }
        }

        // 7. Órdenes DeepShield Treasury OOB (en staging DB con tenant_slug incluido)
        $db->exec("CREATE TABLE IF NOT EXISTS deepshield_orders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_code TEXT UNIQUE NOT NULL,
            tenant_slug TEXT DEFAULT '',
            company_name TEXT NOT NULL,
            request_type TEXT NOT NULL DEFAULT 'PAYMENT_TRANSFER',
            amount REAL NOT NULL,
            currency TEXT NOT NULL DEFAULT 'CLP',
            beneficiary_name TEXT NOT NULL,
            beneficiary_rut_dni TEXT NOT NULL,
            bank_name TEXT NOT NULL,
            account_number TEXT NOT NULL,
            account_type TEXT NOT NULL DEFAULT 'Cuenta Corriente',
            invoice_folio TEXT DEFAULT '',
            approver_name TEXT NOT NULL,
            approver_email TEXT NOT NULL,
            approver_phone TEXT DEFAULT '',
            token_hash TEXT UNIQUE NOT NULL,
            status TEXT NOT NULL DEFAULT 'PENDING_APPROVAL',
            security_challenge TEXT NOT NULL,
            approval_method TEXT,
            approved_by_ip TEXT,
            approved_user_agent TEXT,
            approved_at DATETIME,
            cryptographic_signature TEXT,
            audit_notes TEXT,
            assigned_to TEXT,
            assigned_at DATETIME,
            operator_notes TEXT,
            expires_at DATETIME NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $ordCols = array_column($db->query("PRAGMA table_info(deepshield_orders)")->fetchAll(), 'name');
        foreach ([
            'whitelist_status' => "TEXT DEFAULT 'UNVERIFIED'",
            'whitelist_detail' => "TEXT DEFAULT ''",
            'required_approvals' => "INTEGER DEFAULT 1",
            'approval_count' => "INTEGER DEFAULT 0",
            'secondary_approver_name' => "TEXT DEFAULT ''",
            'secondary_approver_phone' => "TEXT DEFAULT ''",
            'secondary_token_hash' => "TEXT DEFAULT ''",
            'approvals_log_json' => "TEXT DEFAULT '[]'",
        ] as $cName => $cDef) {
            if (!in_array($cName, $ordCols, true)) {
                $db->exec("ALTER TABLE deepshield_orders ADD COLUMN {$cName} {$cDef}");
            }
        }

        // 8. Reportes agregados DMARC RUA (RFC 7489)
        $db->exec("CREATE TABLE IF NOT EXISTS dmarc_reports (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            report_id TEXT UNIQUE NOT NULL,
            org_name TEXT NOT NULL,
            email TEXT DEFAULT '',
            domain TEXT NOT NULL,
            policy_p TEXT DEFAULT 'none',
            policy_pct INTEGER DEFAULT 100,
            date_begin DATETIME NOT NULL,
            date_end DATETIME NOT NULL,
            total_messages INTEGER DEFAULT 0,
            total_pass INTEGER DEFAULT 0,
            total_fail INTEGER DEFAULT 0,
            spoofing_ips INTEGER DEFAULT 0,
            raw_filename TEXT DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // 9. Campañas y Simulaciones IA Red Teaming
        $db->exec("CREATE TABLE IF NOT EXISTS redteam_campaigns (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            company_name TEXT NOT NULL,
            contact_name TEXT NOT NULL,
            contact_email TEXT NOT NULL,
            plan_type TEXT DEFAULT 'PROFESSIONAL',
            target_domains TEXT NOT NULL,
            target_users_count INTEGER DEFAULT 15,
            simulated_vectors TEXT NOT NULL DEFAULT 'BEC_CEO_FRAUD,SUPPLIER_ACCOUNT_CHANGE',
            status TEXT DEFAULT 'PLANNING',
            last_lure_subject TEXT DEFAULT '',
            last_lure_body TEXT DEFAULT '',
            notes TEXT DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // 10. Bitácora de despachos SMTP & WhatsApp
        $db->exec("CREATE TABLE IF NOT EXISTS dispatch_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            channel TEXT NOT NULL,
            recipient TEXT NOT NULL,
            subject_or_ref TEXT DEFAULT '',
            status TEXT NOT NULL,
            detail TEXT DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // 11. Bitácora de auditoría ejecutiva
        $db->exec("CREATE TABLE IF NOT EXISTS admin_audit_log (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            actor TEXT NOT NULL,
            action_code TEXT NOT NULL,
            target_ref TEXT DEFAULT '',
            detail TEXT DEFAULT '',
            ip_address TEXT DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // 12. Empresas Clientes Multi-Tenant DeepShield + Proveedores Whitelist
        $db->exec("CREATE TABLE IF NOT EXISTS deepshield_tenants (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            tenant_slug TEXT UNIQUE NOT NULL,
            company_name TEXT NOT NULL,
            rut_dni TEXT NOT NULL,
            threshold_amount REAL DEFAULT 2000000,
            threshold_currency TEXT DEFAULT 'CLP',
            primary_approver_name TEXT NOT NULL,
            primary_approver_email TEXT NOT NULL,
            primary_approver_phone TEXT DEFAULT '',
            treasury_operator_name TEXT DEFAULT 'Tesorero Corporativo',
            treasury_operator_email TEXT NOT NULL,
            treasury_operator_phone TEXT DEFAULT '',
            treasury_operator_password TEXT NOT NULL,
            whatsapp_instance TEXT DEFAULT 'keystone-general',
            client_api_key TEXT UNIQUE NOT NULL,
            status TEXT DEFAULT 'ACTIVE',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $tenCols = array_column($db->query("PRAGMA table_info(deepshield_tenants)")->fetchAll(), 'name');
        foreach ([
            'secondary_approver_name' => "TEXT DEFAULT ''",
            'secondary_approver_email' => "TEXT DEFAULT ''",
            'secondary_approver_phone' => "TEXT DEFAULT ''",
            'dual_approval_threshold' => "REAL DEFAULT 0",
        ] as $cName => $cDef) {
            if (!in_array($cName, $tenCols, true)) {
                $db->exec("ALTER TABLE deepshield_tenants ADD COLUMN {$cName} {$cDef}");
            }
        }

        $db->exec("CREATE TABLE IF NOT EXISTS deepshield_whitelist (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            tenant_slug TEXT NOT NULL,
            supplier_name TEXT NOT NULL,
            supplier_rut TEXT NOT NULL,
            bank_name TEXT NOT NULL,
            account_number TEXT NOT NULL,
            verified_by TEXT DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // 13. Bandeja Espejo de Respuestas Entrantes IMAP
        $db->exec("CREATE TABLE IF NOT EXISTS email_replies (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            message_id TEXT UNIQUE NOT NULL,
            sender_name TEXT DEFAULT '',
            sender_email TEXT NOT NULL,
            subject TEXT DEFAULT '',
            snippet TEXT DEFAULT '',
            linked_lead_ref TEXT DEFAULT '',
            received_at DATETIME,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // 14. Growth, Google Ads Search Studio, Campañas Outbound & LinkedIn IA (SOL-0411)
        $db->exec("CREATE TABLE IF NOT EXISTS growth_campaigns (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            campaign_name TEXT NOT NULL,
            channel TEXT NOT NULL DEFAULT 'LINKEDIN',
            pillar_focus TEXT DEFAULT 'Digital Core',
            target_audience TEXT DEFAULT '',
            ai_copy_headline TEXT DEFAULT '',
            ai_copy_body TEXT DEFAULT '',
            budget_usd REAL DEFAULT 0,
            status TEXT DEFAULT 'READY',
            published_url TEXT DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $grCols = array_column($db->query("PRAGMA table_info(growth_campaigns)")->fetchAll(), 'name');
        foreach ([
            'landing_url' => "TEXT DEFAULT ''",
            'utm_url' => "TEXT DEFAULT ''",
            'google_headlines_json' => "TEXT DEFAULT ''",
            'google_descriptions_json' => "TEXT DEFAULT ''",
            'google_keywords_json' => "TEXT DEFAULT ''",
            'google_negatives_json' => "TEXT DEFAULT ''",
            'google_sitelinks_json' => "TEXT DEFAULT ''",
            'founder_linkedin_copy' => "TEXT DEFAULT ''",
            'video_script_json' => "TEXT DEFAULT ''",
            'banner_filename' => "TEXT DEFAULT ''",
            'scheduled_at' => "DATETIME",
            'external_campaign_id' => "TEXT DEFAULT ''",
        ] as $cName => $cDef) {
            if (!in_array($cName, $grCols, true)) {
                $db->exec("ALTER TABLE growth_campaigns ADD COLUMN {$cName} {$cDef}");
            }
        }

        $rtCampCols = array_column($db->query("PRAGMA table_info(redteam_campaigns)")->fetchAll(), 'name');
        foreach ([
            'lure_cta_label' => "TEXT DEFAULT 'REVISAR SOLICITUD EN PORTAL INTERNO'",
            'lure_accent_color' => "TEXT DEFAULT '#0F172A'",
            'custom_html_body' => "TEXT DEFAULT ''",
        ] as $cName => $cDef) {
            if (!in_array($cName, $rtCampCols, true)) {
                $db->exec("ALTER TABLE redteam_campaigns ADD COLUMN {$cName} {$cDef}");
            }
        }

        // 18. Biblioteca Reutilizable de Plantillas HTML de Concientización & Cliente (SOL-0344)
        $db->exec("CREATE TABLE IF NOT EXISTS redteam_templates (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            client_scope TEXT DEFAULT 'GLOBAL',
            template_name TEXT NOT NULL,
            category TEXT DEFAULT 'Corporativo',
            subject TEXT NOT NULL,
            body_text TEXT DEFAULT '',
            custom_html TEXT DEFAULT '',
            cta_label TEXT DEFAULT 'REVISAR DOCUMENTO EN LINEA',
            accent_color TEXT DEFAULT '#0F172A',
            created_by TEXT DEFAULT 'system',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        if ((int)$db->query("SELECT COUNT(*) FROM redteam_templates")->fetchColumn() === 0) {
            $seedTpl = $db->prepare("
                INSERT INTO redteam_templates (client_scope, template_name, category, subject, body_text, custom_html, cta_label, accent_color, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'system')
            ");
            $seedTpl->execute([
                'GLOBAL',
                'Expediente / Carpeta Tributaria Electrónica (Formato Institucional)',
                'Tributario / Cumplimiento',
                'NOTIFICACIÓN DE EXPEDIENTE TRIBUTARIO ELECTRÓNICO — {{EMPRESA}}',
                "Estimado(a) {{NOMBRE}},\n\nSe ha puesto a disposición para revisión de cumplimiento un expediente electrónico de Carpeta Tributaria y consistencia de declaraciones mensuales asociado a {{EMPRESA}}.\n\nPara verificar folios y validar consistencia contable del período vigente, ingrese al acceso documental seguro.",
                '',
                'Revisar Expediente Tributario ->',
                '#004B93',
            ]);
            $seedTpl->execute([
                'GLOBAL',
                'Aviso de Transferencia Saliente Alto Monto (Tesorería)',
                'Tesorería / Finanzas',
                'Aviso de Instrucción de Transferencia de Fondos — {{EMPRESA}}',
                "Estimado(a) {{NOMBRE}} ({{DEPARTAMENTO}}),\n\nSe ha registrado en bandeja una instrucción de transferencia electrónica saliente por CLP $14.850.000 con cargo a la cuenta corriente operativa de {{EMPRESA}}.\n\nSi usted reconoce esta operación o desea auditar el comprobante antes del corte de las 14:00 hrs, revise el detalle a continuación.",
                '',
                'Ver Detalle de Transferencia',
                '#B91C1C',
            ]);
            $seedTpl->execute([
                'GLOBAL',
                'Cartola Mensual e Informe de Liquidación Cifrado',
                'Inversiones / Finanzas',
                'Estado de Cuenta y Cartola Mensual de Fondos — {{EMPRESA}}',
                "Estimado(a) {{NOMBRE}},\n\nYa se encuentra emitido el estado consolidado de fondos y movimientos de tesorería del cierre mensual de {{EMPRESA}}.\n\nAcceda al visor documental interno para descargar el respaldo de conciliación.",
                '',
                'Abrir Cartola del Período',
                '#1E3A8A',
            ]);
            $seedTpl->execute([
                'GLOBAL',
                'Actualización Urgente de Cuenta Corriente Proveedor (Anti-BEC)',
                'Proveedores / Pagos',
                'IMPORTANTE: Nueva Cuenta Receptora para Pago de Facturas — {{EMPRESA}}',
                "Estimado equipo de {{DEPARTAMENTO}} de {{EMPRESA}},\n\nPor reestructuración bancaria informamos el cambio de nuestra cuenta corriente receptora para las facturas con vencimiento esta semana. Rogamos actualizar nuestro maestro y confirmar recepción.",
                '',
                'Validar Certificado Bancario Adjunto',
                '#047857',
            ]);
            $seedTpl->execute([
                'GLOBAL',
                'Instrucción Reservada de Directorio / Pretexto Anti-Voz',
                'Ejecutivo / Directorio',
                'RESERVADO COMITÉ: Gestión Prioritaria antes de las 14:00 hrs — {{EMPRESA}}',
                "Hola {{NOMBRE}},\n\nEstoy entrando a sesión de directorio sin señal telefónica estable. Necesito dejar validado hoy un anticipo reservado para consultores legales de {{EMPRESA}}. Revisa los antecedentes en el enlace interno.",
                '',
                'Revisar Antecedentes Reservados',
                '#4C1D95',
            ]);
        }

        // Poblar maquetas HTML transaccionales genéricas descargables en las plantillas base que aún tengan custom_html vacío (SOL-0345)
        $emptyHtmlTpls = $db->query("SELECT id, category, template_name, body_text, cta_label, accent_color FROM redteam_templates WHERE created_by = 'system' AND (custom_html IS NULL OR custom_html = '')")->fetchAll();
        if (!empty($emptyHtmlTpls)) {
            $updHtml = $db->prepare("UPDATE redteam_templates SET custom_html = ? WHERE id = ?");
            foreach ($emptyHtmlTpls as $et) {
                $acc = $et['accent_color'] ?: '#0F172A';
                $cta = htmlspecialchars((string)$et['cta_label'], ENT_QUOTES, 'UTF-8');
                $cat = htmlspecialchars((string)$et['category'], ENT_QUOTES, 'UTF-8');
                $bTxt = nl2br(htmlspecialchars((string)$et['body_text'], ENT_QUOTES, 'UTF-8'));
                $htmlTpl = "<!DOCTYPE html>\n<html lang=\"es\">\n<head><meta charset=\"utf-8\"></head>\n"
                    . "<body style=\"font-family:Arial,Helvetica,sans-serif;background:#F1F5F9;margin:0;padding:24px;color:#1E293B;\">\n"
                    . "  <table width=\"620\" align=\"center\" cellpadding=\"0\" cellspacing=\"0\" style=\"background:#FFFFFF;border:1px solid #CBD5E1;border-radius:6px;overflow:hidden;\">\n"
                    . "    <tr>\n"
                    . "      <td style=\"background:{$acc};color:#FFFFFF;padding:18px 24px;\">\n"
                    . "        <div style=\"font-size:16px;font-weight:bold;letter-spacing:0.3px;\">PORTAL DOCUMENTAL INTERNO · {{EMPRESA}}</div>\n"
                    . "        <div style=\"font-size:11px;opacity:0.85;margin-top:2px;\">Módulo: {$cat}</div>\n"
                    . "      </td>\n"
                    . "    </tr>\n"
                    . "    <tr>\n"
                    . "      <td style=\"padding:24px;\">\n"
                    . "        <div style=\"font-size:13.5px;line-height:1.6;color:#334155;\">{$bTxt}</div>\n"
                    . "        <table width=\"100%\" cellpadding=\"8\" cellspacing=\"0\" style=\"margin:18px 0;border:1px solid #E2E8F0;background:#F8FAFC;font-size:12px;\">\n"
                    . "          <tr><td style=\"border-bottom:1px solid #E2E8F0;color:#64748B;width:38%;\">Organización</td><td style=\"border-bottom:1px solid #E2E8F0;font-weight:bold;\">{{EMPRESA}}</td></tr>\n"
                    . "          <tr><td style=\"border-bottom:1px solid #E2E8F0;color:#64748B;\">Área Destinataria</td><td style=\"border-bottom:1px solid #E2E8F0;\">{{DEPARTAMENTO}} ({{CORREO}})</td></tr>\n"
                    . "          <tr><td style=\"color:#64748B;\">Estado de Revisión</td><td style=\"font-weight:bold;color:{$acc};\">Pendiente de Confirmación</td></tr>\n"
                    . "        </table>\n"
                    . "        <div style=\"text-align:center;margin:22px 0;\">\n"
                    . "          <a href=\"{{LINK_CAPSULA}}\" style=\"display:inline-block;background:{$acc};color:#FFFFFF;text-decoration:none;padding:11px 24px;border-radius:5px;font-size:13px;font-weight:bold;\">{$cta}</a>\n"
                    . "        </div>\n"
                    . "        <div style=\"border-top:1px solid #E2E8F0;padding-top:12px;font-size:10.5px;color:#94A3B8;line-height:1.4;\">\n"
                    . "          Notificación generada para fines de verificación procedimental interna. Nunca ingrese contraseñas en enlaces recibidos por correo.\n"
                    . "        </div>\n"
                    . "      </td>\n"
                    . "    </tr>\n"
                    . "  </table>\n"
                    . "</body>\n</html>";
                $updHtml->execute([$htmlTpl, $et['id']]);
            }
        }

        // 15. Objetivos & Telemetría Ética de Concientización Red Teaming (SOL-0342)
        $db->exec("CREATE TABLE IF NOT EXISTS redteam_targets (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            campaign_id INTEGER NOT NULL,
            full_name TEXT NOT NULL,
            email TEXT NOT NULL,
            department TEXT DEFAULT 'General',
            role_title TEXT DEFAULT '',
            tracking_token TEXT UNIQUE NOT NULL,
            status TEXT DEFAULT 'PENDING',
            sent_at DATETIME,
            opened_at DATETIME,
            clicked_at DATETIME,
            reported_at DATETIME,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // 16. Bóveda de Insumos de Referencia por Campaña o Central sin Campaña (SOL-0342 / SOL-0346)
        $db->exec("CREATE TABLE IF NOT EXISTS redteam_assets (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            campaign_id INTEGER NOT NULL DEFAULT 0,
            client_label TEXT DEFAULT 'General',
            asset_name TEXT NOT NULL,
            asset_type TEXT DEFAULT 'DOCUMENT',
            stored_filename TEXT NOT NULL,
            file_size INTEGER DEFAULT 0,
            uploaded_by TEXT DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $rtAssetCols = array_column($db->query("PRAGMA table_info(redteam_assets)")->fetchAll(), 'name');
        if (!in_array('client_label', $rtAssetCols, true)) {
            $db->exec("ALTER TABLE redteam_assets ADD COLUMN client_label TEXT DEFAULT 'General'");
        }

        // Sembrar plantillas corporativas internas regionales (RD, Argentina y LATAM) si aún no existen (SOL-0346)
        $chkReg = (int)$db->query("SELECT COUNT(*) FROM redteam_templates WHERE category LIKE 'Regional%'")->fetchColumn();
        if ($chkReg === 0) {
            $insReg = $db->prepare("
                INSERT INTO redteam_templates (client_scope, template_name, category, subject, body_text, custom_html, cta_label, accent_color, created_by)
                VALUES (?, ?, ?, ?, ?, '', ?, ?, 'system')
            ");
            $insReg->execute([
                'GLOBAL',
                'República Dominicana: Validación Interna RNC / Comprobante e-CF y Cuenta DOP',
                'Regional · Rep. Dominicana',
                '[Cuentas por Pagar RD] Validación de RNC y Comprobante e-CF Pendiente — {{EMPRESA}}',
                "Estimado(a) {{NOMBRE}} ({{DEPARTAMENTO}}),\n\nPrevio al cierre de nómina de suplidores locales de {{EMPRESA}}, se requiere validar la actualización de cuenta receptora en DOP/USD y concordancia de comprobante fiscal electrónico (e-CF / NCF) reportada por el proveedor.\n\nIngrese al visor interno de tesorería para confirmar los antecedentes antes de autorizar el desembolso.",
                'Revisar Ficha RNC / e-CF',
                '#0F4C81',
            ]);
            $insReg->execute([
                'GLOBAL',
                'Argentina: Solicitud Interna de Actualización de CBU / Alias Proveedor (CUIT)',
                'Regional · Argentina',
                '[Tesorería AR] Cambio de CBU / Alias para Liquidación Factura — {{EMPRESA}}',
                "Estimado(a) {{NOMBRE}} ({{DEPARTAMENTO}}),\n\nInformamos que se ha recibido una solicitud de modificación de CBU y Alias bancario asociada al CUIT de un proveedor activo de {{EMPRESA}} para pagos en ARS/USD de esta semana.\n\nPor protocolo interno Anti-BEC, verifique la constancia en bandeja documental antes de liberar la transferencia.",
                'Verificar Constancia CBU / CUIT',
                '#1D4ED8',
            ]);
            $insReg->execute([
                'GLOBAL',
                'LATAM Internacional: Instrucción Wire USD (SWIFT / ABA) Pendiente de Control',
                'Regional · Multi-País USD',
                '[Tesorería Internacional] Confirmación de Instrucción Wire SWIFT/ABA — {{EMPRESA}}',
                "Estimado(a) {{NOMBRE}},\n\nSe encuentra retenida para control fuera de banda una instrucción de transferencia internacional en USD (código SWIFT / Routing ABA) con cargo a {{EMPRESA}}.\n\nRevise las coordenadas bancarias del beneficiario exterior en el portal documental interno.",
                'Inspeccionar Coordenadas SWIFT',
                '#065F46',
            ]);
        }

        // 17. Despachos Outbound B2B con Telemetría de Apertura, Clic, HTML Auditado y Toque de Secuencia (SOL-0342 / SOL-0418)
        $db->exec("CREATE TABLE IF NOT EXISTS outbound_dispatches (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            campaign_id INTEGER DEFAULT 0,
            lead_id INTEGER DEFAULT 0,
            recipient_email TEXT NOT NULL,
            recipient_name TEXT DEFAULT '',
            subject TEXT NOT NULL,
            track_token TEXT UNIQUE NOT NULL,
            status TEXT DEFAULT 'SENT',
            touch_step INTEGER DEFAULT 1,
            sender_email TEXT DEFAULT 'contacto@keystoneadvisors.cl',
            rendered_html TEXT DEFAULT '',
            opened_at DATETIME,
            clicked_at DATETIME,
            replied_at DATETIME,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $outCols = array_column($db->query("PRAGMA table_info(outbound_dispatches)")->fetchAll(), 'name');
        foreach ([
            'touch_step' => "INTEGER DEFAULT 1",
            'sender_email' => "TEXT DEFAULT 'contacto@keystoneadvisors.cl'",
            'rendered_html' => "TEXT DEFAULT ''",
            'replied_at' => "DATETIME",
        ] as $cName => $cDef) {
            if (!in_array($cName, $outCols, true)) {
                $db->exec("ALTER TABLE outbound_dispatches ADD COLUMN {$cName} {$cDef}");
            }
        }

        // Seed inicial de Tenant Demo Corporativo SOLO en DEV/QA (estrictamente prohibido en PROD — SOL-0409)
        if (self::detectEnvTier() !== 'PROD' && (int)$db->query("SELECT COUNT(*) FROM deepshield_tenants")->fetchColumn() === 0) {
            $demoPass = password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT);
            $insT = $db->prepare("INSERT INTO deepshield_tenants (
                tenant_slug, company_name, rut_dni, threshold_amount, threshold_currency,
                primary_approver_name, primary_approver_email, primary_approver_phone,
                treasury_operator_name, treasury_operator_email, treasury_operator_phone,
                treasury_operator_password, whatsapp_instance, client_api_key, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'ACTIVE')");
            $insT->execute([
                'keystone-demo',
                'Keystone Demo Financiero SpA',
                '77.542.910-K',
                1500000,
                'CLP',
                'Rodrigo Díaz (CFO)',
                'contacto@keystoneadvisors.cl',
                '56930640431',
                'Operador Tesorería',
                'tesoreria@keystoneadvisors.cl',
                '56930640431',
                $demoPass,
                'keystone-general',
                'dst_' . bin2hex(random_bytes(16)),
            ]);
        }

        // Bootstrap inicial de usuario superadmin desde ../data/leads_keystone.sqlite (sin claves fijas en código — SOL-0409)
        $countStmt = $db->query("SELECT COUNT(*) FROM admin_users");
        if ((int)$countStmt->fetchColumn() === 0) {
            $seeded = false;
            $legacyDbFile = self::getPublicHtmlRoot() . '/data/leads_keystone.sqlite';
            if (is_readable($legacyDbFile)) {
                try {
                    $legacyPdo = new PDO('sqlite:' . $legacyDbFile);
                    $legacyPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                    $rows = $legacyPdo->query("SELECT username, password_hash, full_name, role, is_active FROM admin_users")->fetchAll(PDO::FETCH_ASSOC);
                    if (!empty($rows)) {
                        $ins = $db->prepare("INSERT INTO admin_users (username, email, password_hash, full_name, role, is_active) VALUES (?, ?, ?, ?, ?, ?)");
                        foreach ($rows as $r) {
                            $roleNorm = ($r['role'] === 'admin') ? 'superadmin' : ($r['role'] ?: 'superadmin');
                            $mailGuess = ($r['username'] === 'keystone_admin') ? 'rodrigo.diaz@keystoneadvisors.cl' : '';
                            $ins->execute([
                                $r['username'],
                                $mailGuess,
                                $r['password_hash'],
                                $r['full_name'] ?: 'Rodrigo Díaz',
                                $roleNorm,
                                (int)($r['is_active'] ?? 1),
                            ]);
                        }
                        $seeded = true;
                    }
                } catch (Exception $e) {
                    $seeded = false;
                }
            }
            if (!$seeded) {
                $randomBootSecret = bin2hex(random_bytes(20));
                $hash = password_hash($randomBootSecret, PASSWORD_BCRYPT);
                $ins = $db->prepare("INSERT INTO admin_users (username, email, password_hash, full_name, role, is_active) VALUES (?, ?, ?, ?, ?, 1)");
                $ins->execute(['keystone_admin', 'rodrigo.diaz@keystoneadvisors.cl', $hash, 'Rodrigo Díaz', 'superadmin']);
            }
        }

        // Bootstrap inicial de canales SMTP + WhatsApp si aún no existe en site_settings
        $chkNotif = $db->prepare("SELECT COUNT(*) FROM site_settings WHERE setting_key = 'notification_settings'");
        $chkNotif->execute();
        if ((int)$chkNotif->fetchColumn() === 0) {
            $defaultNotif = [
                'smtp_enabled' => true,
                'smtp_host' => 'smtp.titan.email',
                'smtp_port' => 465,
                'smtp_user' => 'contacto@keystoneadvisors.cl',
                'smtp_pass' => '',
                'smtp_from' => 'contacto@keystoneadvisors.cl',
                'smtp_name' => 'Keystone Advisors Global',
                'sales_alert_email' => 'contacto@keystoneadvisors.cl',
                'send_prospect_autoresponder' => true,
                'whatsapp_enabled' => true,
                'whatsapp_gateway_url' => (string)(getenv('KS_WHATSAPP_GATEWAY_URL') ?: ''),
                'whatsapp_api_key' => (string)(getenv('KS_WHATSAPP_API_KEY') ?: ''),
                'whatsapp_instance' => 'keystone-general',
                'whatsapp_alert_phone' => '56930640431',
                'google_sso_enabled' => true,
                'google_allowed_domain' => 'keystoneadvisors.cl',
                'google_client_id' => (string)(getenv('KS_GOOGLE_CLIENT_ID') ?: '36671885786-e2lok6cv5a8rpakvudrko9u0rsh78248.apps.googleusercontent.com'),
                'google_client_secret' => (string)(getenv('KS_GOOGLE_CLIENT_SECRET') ?: ''),
            ];

            // Heredar credenciales SMTP existentes en el servidor si están disponibles
            $legacyDbFile = self::getPublicHtmlRoot() . '/data/leads_keystone.sqlite';
            if (is_readable($legacyDbFile)) {
                try {
                    $legacyPdo = new PDO('sqlite:' . $legacyDbFile);
                    $sRows = $legacyPdo->query("SELECT setting_key, setting_value FROM app_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
                    foreach (['smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass', 'smtp_from', 'smtp_name'] as $k) {
                        if (!empty($sRows[$k])) {
                            $defaultNotif[$k] = ($k === 'smtp_port') ? (int)$sRows[$k] : $sRows[$k];
                        }
                    }
                    if (!empty($sRows['dmarc_imap_host'])) $defaultNotif['dmarc_rua_host'] = $sRows['dmarc_imap_host'];
                    if (!empty($sRows['dmarc_imap_user'])) $defaultNotif['dmarc_rua_user'] = $sRows['dmarc_imap_user'];
                    if (!empty($sRows['dmarc_imap_pass'])) $defaultNotif['dmarc_rua_pass'] = $sRows['dmarc_imap_pass'];
                } catch (Exception $e) {
                    // ignore
                }
            }

            $insSet = $db->prepare("INSERT INTO site_settings (setting_key, setting_value, updated_by) VALUES ('notification_settings', ?, 'bootstrap')");
            $insSet->execute([json_encode($defaultNotif, JSON_UNESCAPED_UNICODE)]);
        }

        // Seed inicial de dominios vigilados
        if ((int)$db->query("SELECT COUNT(*) FROM watched_domains")->fetchColumn() === 0) {
            $insWd = $db->prepare("INSERT INTO watched_domains (domain, client_name, tier, last_score, dmarc_policy, spf_status, tls_status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $insWd->execute(['keystoneadvisors.cl', 'Keystone Advisors Global', 'Internal Core', 100, 'Blindado (p=reject)', 'Activo (-all)', 'TLS 1.3 + HSTS']);
        }
    }

    public static function getNotificationSettings(): array {
        $db = self::db();
        $stmt = $db->prepare("SELECT setting_value FROM site_settings WHERE setting_key = 'notification_settings' LIMIT 1");
        $stmt->execute();
        $val = $stmt->fetchColumn();
        $decoded = $val ? json_decode((string)$val, true) : [];
        $cfg = is_array($decoded) ? $decoded : [];

        // Enriquecer idempotentemente en modo solo lectura desde marketing_keystone.sqlite del servidor si aún no se han migrado tokens OAuth/IA (SOL-0411)
        if (empty($cfg['_mkt_hydrated_v45'])) {
            $mktFile = self::getPublicHtmlRoot() . '/data/marketing_keystone.sqlite';
            if (is_readable($mktFile) && class_exists('SQLite3')) {
                try {
                    $roMkt = new SQLite3($mktFile, SQLITE3_OPEN_READONLY);
                    $res = $roMkt->query("SELECT setting_key, setting_value FROM mkt_settings");
                    $mktMap = [];
                    while ($r = $res->fetchArray(SQLITE3_ASSOC)) {
                        $mktMap[(string)$r['setting_key']] = (string)$r['setting_value'];
                    }
                    $roMkt->close();

                    $syncKeys = [
                        'google_ads_customer_id',
                        'google_ads_account_name',
                        'google_ads_account_email',
                        'google_ads_client_id',
                        'google_ads_client_secret',
                        'google_ads_refresh_token',
                        'google_ads_developer_token',
                        'linkedin_access_token',
                        'linkedin_org_urn',
                        'groq_api_key',
                        'google_ai_api_key',
                        'cf_account_id',
                        'cf_ai_token',
                    ];
                    foreach ($syncKeys as $sk) {
                        if (empty($cfg[$sk]) && !empty($mktMap[$sk])) {
                            $cfg[$sk] = $mktMap[$sk];
                        }
                    }
                } catch (Throwable $e) {
                    // continuar sin bloquear
                }
            }
            if (empty($cfg['dmarc_rua_host'])) {
                $cfg['dmarc_rua_host'] = str_replace('smtp.', 'imap.', (string)($cfg['smtp_host'] ?? 'imap.titan.email'));
            }
            if (empty($cfg['google_ads_customer_id'])) {
                $cfg['google_ads_customer_id'] = '396-771-8344';
            }
            $cfg['_mkt_hydrated_v45'] = true;
            self::saveSetting('notification_settings', $cfg, 'auto_hydrate_v45');
        }

        return $cfg;
    }

    public static function getSetting(string $key): ?array {
        $db = self::db();
        $stmt = $db->prepare("SELECT setting_value FROM site_settings WHERE setting_key = ? LIMIT 1");
        $stmt->execute([$key]);
        $val = $stmt->fetchColumn();
        if (!$val) {
            return null;
        }
        $decoded = json_decode((string)$val, true);
        return is_array($decoded) ? $decoded : null;
    }

    public static function saveSetting(string $key, array $data, string $actor = 'system'): void {
        $db = self::db();
        $upsert = $db->prepare("
            INSERT INTO site_settings (setting_key, setting_value, updated_by, updated_at)
            VALUES (?, ?, ?, CURRENT_TIMESTAMP)
            ON CONFLICT(setting_key) DO UPDATE SET
                setting_value = excluded.setting_value,
                updated_by = excluded.updated_by,
                updated_at = CURRENT_TIMESTAMP
        ");
        $upsert->execute([$key, json_encode($data, JSON_UNESCAPED_UNICODE), $actor]);
    }

    // =========================================================================
    // MOTOR SMTP NATIVO TLS/SSL (SIN DEPENDENCIAS EXTERNAS)
    // =========================================================================
    public static function sendSmtpEmail(
        string $toEmail,
        string $subject,
        string $htmlBody,
        ?array $overrideCfg = null,
        ?string $pdfAttachmentBytes = null,
        string $pdfFilename = 'Dosier_Keystone.pdf'
    ): array {
        $cfg = $overrideCfg ?? self::getNotificationSettings();
        $toEmail = trim($toEmail);
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'Destinatario inválido'];
        }
        $host = trim((string)($cfg['smtp_host'] ?? 'smtp.titan.email'));
        $port = (int)($cfg['smtp_port'] ?? 465);
        $user = trim((string)($cfg['smtp_user'] ?? ''));
        $pass = (string)($cfg['smtp_pass'] ?? '');
        $from = trim((string)($cfg['smtp_from'] ?? $user));
        $name = trim((string)($cfg['smtp_name'] ?? 'Keystone Advisors Global'));

        if ($host === '' || $user === '' || $pass === '') {
            self::logDispatch('SMTP', $toEmail, $subject, 'SKIPPED', 'Credenciales SMTP incompletas');
            return ['success' => false, 'error' => 'Credenciales SMTP no configuradas'];
        }

        $remote = ($port === 465 ? 'ssl://' : '') . $host;
        $fp = @fsockopen($remote, $port, $errno, $errstr, 8);
        if (!$fp) {
            self::logDispatch('SMTP', $toEmail, $subject, 'ERROR', "Socket {$errno}: {$errstr}");
            return ['success' => false, 'error' => "Conexión SMTP fallida: {$errstr}"];
        }
        stream_set_timeout($fp, 8);

        $read = static function ($sock): string {
            $out = '';
            while ($line = fgets($sock, 515)) {
                $out .= $line;
                if (isset($line[3]) && $line[3] === ' ') {
                    break;
                }
            }
            return $out;
        };

        $cmd = static function ($sock, string $c) use ($read): string {
            fwrite($sock, $c . "\r\n");
            return $read($sock);
        };

        $banner = $read($fp);
        if (substr($banner, 0, 3) !== '220') {
            fclose($fp);
            return ['success' => false, 'error' => 'Servidor SMTP no disponible'];
        }

        $ehlo = $cmd($fp, 'EHLO keystoneadvisors.cl');
        if ($port === 587 && stripos($ehlo, 'STARTTLS') !== false) {
            $tlsRes = $cmd($fp, 'STARTTLS');
            if (substr($tlsRes, 0, 3) === '220') {
                @stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                $cmd($fp, 'EHLO keystoneadvisors.cl');
            }
        }

        $cmd($fp, 'AUTH LOGIN');
        $cmd($fp, base64_encode($user));
        $authRes = $cmd($fp, base64_encode($pass));
        if (substr($authRes, 0, 3) !== '235') {
            fclose($fp);
            self::logDispatch('SMTP', $toEmail, $subject, 'AUTH_ERROR', trim($authRes));
            return ['success' => false, 'error' => 'Autenticación SMTP rechazada'];
        }

        $cmd($fp, "MAIL FROM:<{$from}>");
        $rcpt = $cmd($fp, "RCPT TO:<{$toEmail}>");
        if (substr($rcpt, 0, 3) !== '250' && substr($rcpt, 0, 3) !== '251') {
            fclose($fp);
            self::logDispatch('SMTP', $toEmail, $subject, 'RCPT_ERROR', trim($rcpt));
            return ['success' => false, 'error' => 'Destinatario rechazado por SMTP'];
        }

        $dataRes = $cmd($fp, 'DATA');
        if (substr($dataRes, 0, 3) !== '354') {
            fclose($fp);
            return ['success' => false, 'error' => 'Servidor rechazó comando DATA'];
        }

        $encodedSubj = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $encodedName = '=?UTF-8?B?' . base64_encode($name) . '?=';
        if ($pdfAttachmentBytes !== null && strlen($pdfAttachmentBytes) > 0) {
            $boundary = '----=_KSConsolePart_' . bin2hex(random_bytes(8));
            $headers = [
                "From: {$encodedName} <{$from}>",
                "To: <{$toEmail}>",
                "Reply-To: <{$from}>",
                "Subject: {$encodedSubj}",
                'Date: ' . date('r'),
                'MIME-Version: 1.0',
                "Content-Type: multipart/mixed; boundary=\"{$boundary}\"",
                'X-Mailer: Keystone-Console-v' . self::CONSOLE_VERSION,
            ];
            $safeFn = preg_replace('/[^a-zA-Z0-9_.-]/', '_', $pdfFilename);
            $bodyMime = "--{$boundary}\r\n"
                . "Content-Type: text/html; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: 8bit\r\n\r\n"
                . $htmlBody . "\r\n\r\n"
                . "--{$boundary}\r\n"
                . "Content-Type: application/pdf; name=\"{$safeFn}\"\r\n"
                . "Content-Transfer-Encoding: base64\r\n"
                . "Content-Disposition: attachment; filename=\"{$safeFn}\"\r\n\r\n"
                . chunk_split(base64_encode($pdfAttachmentBytes)) . "\r\n"
                . "--{$boundary}--";
            $mime = implode("\r\n", $headers) . "\r\n\r\n" . $bodyMime . "\r\n.";
        } else {
            $headers = [
                "From: {$encodedName} <{$from}>",
                "To: <{$toEmail}>",
                "Reply-To: <{$from}>",
                "Subject: {$encodedSubj}",
                'Date: ' . date('r'),
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'Content-Transfer-Encoding: 8bit',
                'X-Mailer: Keystone-Console-v' . self::CONSOLE_VERSION,
            ];
            $mime = implode("\r\n", $headers) . "\r\n\r\n" . $htmlBody . "\r\n.";
        }
        $sendRes = $cmd($fp, $mime);
        $cmd($fp, 'QUIT');
        fclose($fp);

        $ok = substr($sendRes, 0, 3) === '250';
        self::logDispatch('SMTP', $toEmail, $subject, $ok ? 'SENT' : 'FAILED', trim($sendRes));
        return $ok
            ? ['success' => true]
            : ['success' => false, 'error' => 'Error entregando cuerpo MIME'];
    }

    // =========================================================================
    // MOTOR WHATSAPP EVOLUTION API v2 (ALERTAS EJECUTIVAS, MULTI-TENANT QR & OOB)
    // =========================================================================
    public static function sendWhatsAppAlert(string $phone, string $message, ?array $overrideCfg = null, ?string $preferredInstance = null): array {
        $cfg = $overrideCfg ?? self::getNotificationSettings();
        $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($cleanPhone) < 8) {
            return ['success' => false, 'error' => 'Número WhatsApp inválido'];
        }

        $gateway = rtrim((string)($cfg['whatsapp_gateway_url'] ?? ''), '/');
        $apiKey = trim((string)($cfg['whatsapp_api_key'] ?? ''));
        $fallbackInstance = trim((string)($cfg['whatsapp_instance'] ?? 'keystone-general'));
        if ($fallbackInstance === '') {
            $fallbackInstance = 'keystone-general';
        }

        $customInst = $preferredInstance !== null
            ? preg_replace('/[^a-zA-Z0-9_-]/', '', trim($preferredInstance))
            : '';
        $instance = $customInst !== '' ? $customInst : $fallbackInstance;

        if ($gateway === '' || $apiKey === '') {
            self::logDispatch('WHATSAPP', $cleanPhone, $instance, 'SKIPPED', 'Gateway WhatsApp no configurado');
            return ['success' => false, 'error' => 'Gateway WhatsApp sin credenciales'];
        }

        $sendVia = function (string $instName) use ($gateway, $apiKey, $cleanPhone, $message): array {
            $url = "{$gateway}/message/sendText/{$instName}";
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 6);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'apikey: ' . $apiKey,
                'Content-Type: application/json',
            ]);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
                'number' => $cleanPhone,
                'text' => $message,
                'delay' => 800,
                'linkPreview' => true,
            ]));

            $resp = curl_exec($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);

            $ok = ($err === '' && $httpCode >= 200 && $httpCode < 300);
            return [
                'ok' => $ok,
                'http_code' => $httpCode,
                'err' => $err,
                'resp' => $resp,
                'instance' => $instName,
            ];
        };

        $res = $sendVia($instance);
        if (!$res['ok'] && $instance !== $fallbackInstance) {
            self::logDispatch('WHATSAPP', $cleanPhone, $instance, 'FALLBACK', "Instancia propia no disponible (HTTP {$res['http_code']}), reintentando vía {$fallbackInstance}");
            $res = $sendVia($fallbackInstance);
        }

        self::logDispatch('WHATSAPP', $cleanPhone, $res['instance'], $res['ok'] ? 'SENT' : 'FAILED', $res['err'] ?: "HTTP {$res['http_code']}");
        return $res['ok']
            ? ['success' => true, 'http_code' => $res['http_code'], 'instance_used' => $res['instance']]
            : ['success' => false, 'error' => $res['err'] ?: "Gateway retornó HTTP {$res['http_code']}", 'raw' => $res['resp']];
    }

    /**
     * Envía un Dosier PDF Ejecutivo por WhatsApp (Evolution API v2 /message/sendMedia) resolviendo el JID real (+56 / +521 / +1829).
     */
    public static function sendWhatsAppDocument(
        string $phone,
        string $pdfBytes,
        string $fileName,
        string $caption,
        ?array $overrideCfg = null,
        ?string $preferredInstance = null
    ): array {
        $cfg = $overrideCfg ?? self::getNotificationSettings();
        $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($cleanPhone) < 8) {
            return ['success' => false, 'error' => 'Número de WhatsApp inválido (incluya código de país, ej. +569... o +52...).'];
        }
        if ($pdfBytes === '') {
            return ['success' => false, 'error' => 'Archivo PDF vacío.'];
        }

        $gateway = rtrim((string)($cfg['whatsapp_gateway_url'] ?? ''), '/');
        $apiKey = trim((string)($cfg['whatsapp_api_key'] ?? ''));
        $fallbackInstance = trim((string)($cfg['whatsapp_instance'] ?? 'keystone-general'));
        if ($fallbackInstance === '') {
            $fallbackInstance = 'keystone-general';
        }
        $customInst = $preferredInstance !== null
            ? preg_replace('/[^a-zA-Z0-9_-]/', '', trim($preferredInstance))
            : '';
        $instance = $customInst !== '' ? $customInst : $fallbackInstance;

        if ($gateway === '' || $apiKey === '') {
            self::logDispatch('WHATSAPP_PDF', $cleanPhone, $fileName, 'SKIPPED', 'Gateway WhatsApp no configurado');
            return ['success' => false, 'error' => 'Gateway WhatsApp sin credenciales configuradas.'];
        }

        $safeFileName = preg_replace('/[^a-zA-Z0-9_.-]/', '_', $fileName);
        if (substr(strtolower($safeFileName), -4) !== '.pdf') {
            $safeFileName .= '.pdf';
        }

        $sendPdfVia = static function (string $instName) use ($gateway, $apiKey, $cleanPhone, $pdfBytes, $safeFileName, $caption): array {
            $targetNumber = $cleanPhone;

            // Resolver JID oficial en WhatsApp (crítico para México 52 -> 521, RD 1809/1829, Chile 569)
            $chCheck = curl_init("{$gateway}/chat/whatsappNumbers/{$instName}");
            curl_setopt($chCheck, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($chCheck, CURLOPT_POST, true);
            curl_setopt($chCheck, CURLOPT_TIMEOUT, 6);
            curl_setopt($chCheck, CURLOPT_HTTPHEADER, [
                'apikey: ' . $apiKey,
                'Content-Type: application/json; charset=utf-8',
            ]);
            curl_setopt($chCheck, CURLOPT_POSTFIELDS, json_encode(['numbers' => [$cleanPhone]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            $chkResp = curl_exec($chCheck);
            $chkCode = (int)curl_getinfo($chCheck, CURLINFO_HTTP_CODE);
            curl_close($chCheck);

            if ($chkCode >= 200 && $chkCode < 300 && $chkResp) {
                $chkArr = json_decode((string)$chkResp, true);
                if (is_array($chkArr) && !empty($chkArr[0])) {
                    if (isset($chkArr[0]['exists']) && $chkArr[0]['exists'] === false) {
                        return [
                            'ok' => false,
                            'http_code' => 422,
                            'err' => "El número +{$cleanPhone} no registra cuenta activa en WhatsApp.",
                            'resp' => (string)$chkResp,
                            'instance' => $instName,
                            'jid' => $cleanPhone,
                        ];
                    }
                    if (!empty($chkArr[0]['jid'])) {
                        $jidDigits = preg_replace('/@.*$/', '', (string)$chkArr[0]['jid']);
                        if ($jidDigits !== '') {
                            $targetNumber = $jidDigits;
                        }
                    }
                }
            }

            $payload = json_encode([
                'number' => $targetNumber,
                'mediatype' => 'document',
                'mimetype' => 'application/pdf',
                'caption' => $caption,
                'media' => base64_encode($pdfBytes),
                'fileName' => $safeFileName,
                'delay' => 900,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            $ch = curl_init("{$gateway}/message/sendMedia/{$instName}");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 14);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'apikey: ' . $apiKey,
                'Content-Type: application/json; charset=utf-8',
            ]);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);

            $resp = curl_exec($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);

            $ok = ($err === '' && $httpCode >= 200 && $httpCode < 300);
            return [
                'ok' => $ok,
                'http_code' => $httpCode,
                'err' => $err,
                'resp' => $resp,
                'instance' => $instName,
                'jid' => $targetNumber,
            ];
        };

        $res = $sendPdfVia($instance);
        if (!$res['ok'] && $instance !== $fallbackInstance && (int)$res['http_code'] !== 422) {
            $res = $sendPdfVia($fallbackInstance);
        }

        self::logDispatch('WHATSAPP_PDF', $res['jid'] ?? $cleanPhone, $safeFileName, $res['ok'] ? 'SENT' : 'FAILED', $res['err'] ?: "HTTP {$res['http_code']}");
        return $res['ok']
            ? ['success' => true, 'http_code' => $res['http_code'], 'instance_used' => $res['instance'], 'resolved_number' => $res['jid']]
            : ['success' => false, 'error' => $res['err'] ?: "Gateway WhatsApp retornó HTTP {$res['http_code']}"];
    }

    /**
     * Construye el HTML ejecutivo corporativo para el envío manual 1-clic de Dosier BEC / DNS con adjunto PDF.
     */
    public static function buildExecutiveBecEmailHtml(
        array $scan,
        string $recipientName = '',
        string $companyName = '',
        string $customNote = '',
        string $ctaUrl = '',
        string $pixelUrl = ''
    ): string {
        $domain = htmlspecialchars((string)($scan['domain'] ?? ''), ENT_QUOTES, 'UTF-8');
        $score = (int)($scan['score'] ?? 100);
        $risk = htmlspecialchars((string)($scan['risk_level'] ?? 'Evaluado'), ENT_QUOTES, 'UTF-8');
        $dmarc = htmlspecialchars((string)($scan['dmarc'] ?? ($scan['dmarc_label'] ?? 'No detectado')), ENT_QUOTES, 'UTF-8');
        $spf = htmlspecialchars((string)($scan['spf'] ?? ($scan['spf_status'] ?? 'No detectado')), ENT_QUOTES, 'UTF-8');
        $mx = htmlspecialchars((string)($scan['mx'] ?? ($scan['mx_status'] ?? 'Verificado')), ENT_QUOTES, 'UTF-8');
        $tls = htmlspecialchars((string)($scan['https_hsts'] ?? ($scan['tls_status'] ?? 'Verificado')), ENT_QUOTES, 'UTF-8');

        $firstName = trim($recipientName) !== '' ? explode(' ', trim($recipientName))[0] : '';
        $greeting = $firstName !== ''
            ? 'Hola ' . htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8') . ','
            : 'Estimado(a),';
        $orgLabel = trim($companyName) !== ''
            ? htmlspecialchars(trim($companyName), ENT_QUOTES, 'UTF-8') . " ({$domain})"
            : $domain;

        $scoreBg = $score >= 85 ? '#064E3B' : ($score >= 65 ? '#78350F' : '#7F1D1D');
        $scoreBorder = $score >= 85 ? '#10B981' : ($score >= 65 ? '#F59E0B' : '#EF4444');
        $scoreText = $score >= 85 ? '#6EE7B7' : ($score >= 65 ? '#FCD34D' : '#FCA5A5');

        $noteHtml = '';
        if (trim($customNote) !== '') {
            $safeNote = nl2br(htmlspecialchars(trim($customNote), ENT_QUOTES, 'UTF-8'));
            $noteHtml = "<div style='margin:16px 0;padding:14px 16px;background:#111827;border-left:3px solid #38BDF8;border-radius:8px;font-size:13.5px;line-height:1.65;color:#E2E8F0;'>{$safeNote}</div>";
        }

        $findingsHtml = '';
        $findings = is_array($scan['findings'] ?? null) ? array_slice($scan['findings'], 0, 3) : [];
        foreach ($findings as $f) {
            $ft = htmlspecialchars((string)($f['title'] ?? 'Control DNS'), ENT_QUOTES, 'UTF-8');
            $fd = htmlspecialchars((string)($f['desc'] ?? ''), ENT_QUOTES, 'UTF-8');
            $findingsHtml .= "<li style='margin-bottom:8px;color:#CBD5E1;'><strong style='color:#FFFFFF;'>{$ft}:</strong> {$fd}</li>";
        }
        if ($findingsHtml !== '') {
            $findingsHtml = "<div style='margin-top:18px;'><div style='font-size:11px;font-weight:bold;letter-spacing:1.2px;text-transform:uppercase;color:#94A3B8;margin-bottom:8px;'>Principales Hallazgos Detectados</div><ul style='margin:0;padding-left:18px;font-size:13px;line-height:1.6;'>{$findingsHtml}</ul></div>";
        }

        $finalCta = $ctaUrl !== '' ? $ctaUrl : ('https://keystoneadvisors.cl/trust/?domain=' . rawurlencode((string)($scan['domain'] ?? '')));
        $pixelTag = $pixelUrl !== '' ? "<img src='" . htmlspecialchars($pixelUrl, ENT_QUOTES, 'UTF-8') . "' width='1' height='1' alt='' style='display:block;opacity:0;' />" : '';

        return "<div style='font-family:Arial,sans-serif;max-width:640px;margin:0 auto;background:#0A0E15;color:#F8FAFC;padding:28px 30px;border-radius:16px;border:1px solid #1E293B;'>"
            . "<div style='font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#38BDF8;font-weight:bold;'>KEYSTONE ADVISORS GLOBAL · DEEPSHIELD CYBER DEFENSE</div>"
            . "<h2 style='font-size:19px;color:#FFFFFF;margin:10px 0 16px;line-height:1.35;'>Dosier Ejecutivo de Exposición Anti-BEC &amp; Autenticación DNS — {$domain}</h2>"
            . "<p style='font-size:14px;line-height:1.65;color:#E2E8F0;margin:0 0 12px;'>{$greeting}</p>"
            . "<p style='font-size:13.5px;line-height:1.68;color:#CBD5E1;margin:0 0 14px;'>Te comparto adjunto en PDF el <strong>Dosier Ejecutivo de Superficie BEC &amp; Autenticación DNS</strong> realizado de forma 100% pasiva y confidencial sobre los registros públicos de <strong>{$orgLabel}</strong>, evaluando su nivel actual de protección frente a suplantación de identidad ejecutiva (Business Email Compromise) e ingeniería social asistida por IA.</p>"
            . $noteHtml
            . "<div style='margin:18px 0;padding:16px 18px;background:{$scoreBg};border:1px solid {$scoreBorder};border-radius:12px;'>"
            . "<div style='font-size:11px;text-transform:uppercase;letter-spacing:1.2px;color:{$scoreText};font-weight:bold;'>Índice de Blindaje Actual</div>"
            . "<div style='font-size:24px;font-weight:bold;color:#FFFFFF;margin-top:4px;'>{$score} / 100 <span style='font-size:13px;font-weight:normal;color:#E2E8F0;'>· {$risk}</span></div>"
            . "</div>"
            . "<table width='100%' cellpadding='0' cellspacing='0' style='border-collapse:collapse;font-size:12.5px;background:#0F172A;border:1px solid #1E293B;border-radius:10px;overflow:hidden;'>"
            . "<tr><td style='padding:9px 12px;border-bottom:1px solid #1E293B;color:#94A3B8;width:38%;'><strong>Política DMARC (_dmarc)</strong></td><td style='padding:9px 12px;border-bottom:1px solid #1E293B;color:#F8FAFC;'>{$dmarc}</td></tr>"
            . "<tr><td style='padding:9px 12px;border-bottom:1px solid #1E293B;color:#94A3B8;'><strong>Política SPF (RFC 7208)</strong></td><td style='padding:9px 12px;border-bottom:1px solid #1E293B;color:#F8FAFC;'>{$spf}</td></tr>"
            . "<tr><td style='padding:9px 12px;border-bottom:1px solid #1E293B;color:#94A3B8;'><strong>Correo Entrante (MX)</strong></td><td style='padding:9px 12px;border-bottom:1px solid #1E293B;color:#F8FAFC;'>{$mx}</td></tr>"
            . "<tr><td style='padding:9px 12px;color:#94A3B8;'><strong>Transporte TLS / HSTS</strong></td><td style='padding:9px 12px;color:#F8FAFC;'>{$tls}</td></tr>"
            . "</table>"
            . $findingsHtml
            . "<div style='margin:22px 0 18px;padding:12px 14px;background:#0F172A;border:1px dashed #334155;border-radius:10px;font-size:12.5px;color:#BAE6FD;'>"
            . "📎 <strong>Informe PDF Adjunto:</strong> Encontrarás en este correo el documento <code>Dosier_BEC_{$domain}.pdf</code> listo para revisión con tu equipo de TI, CISO o Directorio."
            . "</div>"
            . "<div style='margin:22px 0;'>"
            . "<a href='" . htmlspecialchars($finalCta, ENT_QUOTES, 'UTF-8') . "' style='display:inline-block;background:#34D399;color:#06281E;font-weight:bold;font-size:12.5px;text-decoration:none;padding:12px 22px;border-radius:8px;'>Verificar Postura en Vivo en Keystone Trust Center &rarr;</a>"
            . "</div>"
            . "<hr style='border:0;border-top:1px solid #1E293B;margin:22px 0 16px;'/>"
            . "<div style='font-size:12px;color:#E2E8F0;font-weight:bold;'>Rodrigo Díaz</div>"
            . "<div style='font-size:11.5px;color:#94A3B8;margin-top:2px;'>Socio Director · Keystone Advisors Global · Salesforce FSC, DeepShield &amp; Gobierno IA</div>"
            . "<div style='font-size:11px;color:#64748B;margin-top:2px;'>contacto@keystoneadvisors.cl · +56 9 3064 0431 · keystoneadvisors.cl</div>"
            . $pixelTag
            . "</div>";
    }

    /**
     * Consulta estado o aprovisiona automáticamente una instancia dedicada en Evolution API v2 y retorna su QR Base64.
     */
    public static function getOrConnectWhatsAppInstance(string $instanceName): array {
        $inst = preg_replace('/[^a-zA-Z0-9_-]/', '', trim($instanceName));
        if ($inst === '') {
            return ['success' => false, 'error' => 'Identificador de instancia WhatsApp inválido.'];
        }

        $cfg = self::getNotificationSettings();
        $gw = rtrim((string)($cfg['whatsapp_gateway_url'] ?? ''), '/');
        $key = trim((string)($cfg['whatsapp_api_key'] ?? ''));
        if ($gw === '' || $key === '') {
            return ['success' => false, 'error' => 'Gateway Evolution API no configurado.'];
        }

        // 1. Verificar si la instancia ya existe y su estado de sesión
        $ch = curl_init("{$gw}/instance/connectionState/{$inst}");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 8);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ["apikey: {$key}"]);
        $resp = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $dec = $resp ? json_decode($resp, true) : [];
        $state = $dec['instance']['state'] ?? ($dec['state'] ?? 'uncreated');

        if ($httpCode === 200 && $state === 'open') {
            return [
                'success' => true,
                'connected' => true,
                'instance' => $inst,
                'state' => 'open',
                'qr_base64' => null,
                'message' => "La instancia WhatsApp '{$inst}' se encuentra vinculada y transmitiendo en línea.",
            ];
        }

        $qrBase64 = null;

        // 2. Si no existe aún (HTTP 404), crearla automáticamente en Evolution API v2 con generación de QR
        if ($httpCode === 404 || $httpCode === 400 || $state === 'uncreated') {
            $chCreate = curl_init("{$gw}/instance/create");
            curl_setopt($chCreate, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($chCreate, CURLOPT_POST, true);
            curl_setopt($chCreate, CURLOPT_TIMEOUT, 12);
            curl_setopt($chCreate, CURLOPT_HTTPHEADER, [
                "apikey: {$key}",
                'Content-Type: application/json',
            ]);
            curl_setopt($chCreate, CURLOPT_POSTFIELDS, json_encode([
                'instanceName' => $inst,
                'token' => bin2hex(random_bytes(16)),
                'qrcode' => true,
                'integration' => 'WHATSAPP-BAILEYS',
            ]));
            $createResp = curl_exec($chCreate);
            curl_close($chCreate);
            $createDec = $createResp ? json_decode($createResp, true) : [];
            $qrBase64 = $createDec['qrcode']['base64'] ?? ($createDec['base64'] ?? null);
            $state = 'connecting';
        }

        // 3. Solicitar código QR activo si aún no viene en el payload
        if (empty($qrBase64)) {
            $chQr = curl_init("{$gw}/instance/connect/{$inst}");
            curl_setopt($chQr, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($chQr, CURLOPT_TIMEOUT, 10);
            curl_setopt($chQr, CURLOPT_HTTPHEADER, ["apikey: {$key}"]);
            $qrResp = curl_exec($chQr);
            curl_close($chQr);
            $qrDec = $qrResp ? json_decode($qrResp, true) : [];
            $qrBase64 = $qrDec['base64'] ?? ($qrDec['qrcode']['base64'] ?? null);
        }

        return [
            'success' => true,
            'connected' => false,
            'instance' => $inst,
            'state' => $state,
            'qr_base64' => $qrBase64,
            'message' => $qrBase64
                ? "Escanee el código QR desde WhatsApp Corporativo (Dispositivos vinculados) para activar '{$inst}'."
                : "Instancia '{$inst}' preparada ({$state}). Pulse Actualizar QR si no visualiza la imagen.",
        ];
    }

    /**
     * Cierra la sesión vinculada de una instancia WhatsApp dedicada de cliente (protegiendo keystone-general).
     */
    public static function logoutWhatsAppInstance(string $instanceName): array {
        $inst = preg_replace('/[^a-zA-Z0-9_-]/', '', trim($instanceName));
        if ($inst === '' || $inst === 'keystone-general') {
            return ['success' => false, 'error' => 'La instancia maestra keystone-general está protegida contra desconexión de clientes.'];
        }
        $cfg = self::getNotificationSettings();
        $gw = rtrim((string)($cfg['whatsapp_gateway_url'] ?? ''), '/');
        $key = trim((string)($cfg['whatsapp_api_key'] ?? ''));
        if ($gw === '' || $key === '') {
            return ['success' => false, 'error' => 'Gateway no configurado.'];
        }
        $ch = curl_init("{$gw}/instance/logout/{$inst}");
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 8);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ["apikey: {$key}"]);
        curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ['success' => ($code >= 200 && $code < 500), 'instance' => $inst];
    }

    public static function logDispatch(string $channel, string $recipient, string $ref, string $status, string $detail = ''): void {
        try {
            $db = self::db();
            $ins = $db->prepare("INSERT INTO dispatch_logs (channel, recipient, subject_or_ref, status, detail) VALUES (?, ?, ?, ?, ?)");
            $ins->execute([$channel, $recipient, $ref, $status, substr($detail, 0, 240)]);
        } catch (Exception $e) {
            // ignore
        }
    }

    // =========================================================================
    // MOTOR NATIVO TOTP 2FA (RFC 6238 — GOOGLE AUTHENTICATOR / AUTHY)
    // =========================================================================
    private const BASE32_CHARS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function generateTotpSecret(int $length = 16): string {
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= self::BASE32_CHARS[random_int(0, 31)];
        }
        return $secret;
    }

    private static function base32Decode(string $secret): string {
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/', '', $secret));
        $bits = '';
        $out = '';
        for ($i = 0, $len = strlen($secret); $i < $len; $i++) {
            $val = strpos(self::BASE32_CHARS, $secret[$i]);
            if ($val === false) {
                continue;
            }
            $bits .= str_pad(decbin($val), 5, '0', STR_PAD_LEFT);
            while (strlen($bits) >= 8) {
                $out .= chr(bindec(substr($bits, 0, 8)));
                $bits = substr($bits, 8);
            }
        }
        return $out;
    }

    public static function computeTotpCode(string $secret, int $timeSlice): string {
        $key = self::base32Decode($secret);
        $timeBin = pack('N*', 0) . pack('N*', $timeSlice);
        $hm = hash_hmac('sha1', $timeBin, $key, true);
        $offset = ord($hm[19]) & 0x0F;
        $hashpart = substr($hm, $offset, 4);
        $value = unpack('N', $hashpart)[1] & 0x7FFFFFFF;
        return str_pad((string)($value % 1000000), 6, '0', STR_PAD_LEFT);
    }

    public static function verifyTotpCode(string $secret, string $code, int $discrepancy = 1): bool {
        $cleanCode = preg_replace('/[^0-9]/', '', $code);
        if (strlen($cleanCode) !== 6 || empty($secret)) {
            return false;
        }
        $slice = (int)floor(time() / 30);
        for ($i = -$discrepancy; $i <= $discrepancy; $i++) {
            if (hash_equals(self::computeTotpCode($secret, $slice + $i), $cleanCode)) {
                return true;
            }
        }
        return false;
    }

    // =========================================================================
    // UTILIDADES HTTP, AUTH & ESCANEO DNS BEC
    // =========================================================================
    private static ?array $cachedJsonBody = null;

    public static function readJsonBody(): array {
        if (self::$cachedJsonBody !== null) {
            return self::$cachedJsonBody;
        }
        $raw = file_get_contents('php://input');
        if (!$raw) {
            self::$cachedJsonBody = [];
            return [];
        }
        $decoded = json_decode($raw, true);
        self::$cachedJsonBody = is_array($decoded) ? $decoded : [];
        return self::$cachedJsonBody;
    }

    public static function jsonOk(array $payload = []): void {
        echo json_encode(array_merge(['success' => true], $payload), JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function jsonError(string $message, int $httpCode = 400): void {
        http_response_code($httpCode);
        echo json_encode(['success' => false, 'error' => $message], JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function requireAuth(array $allowedRoles = ['superadmin', 'comercial', 'secops'], bool $checkCsrf = true): array {
        self::startSecureSession();
        if (empty($_SESSION['ks_admin_user'])) {
            self::jsonError('Sesión no autenticada o expirada.', 401);
        }

        // Expiración automática de sesión por inactividad (2 horas — SOL-0414)
        $now = time();
        if (!empty($_SESSION['ks_last_activity']) && ($now - (int)$_SESSION['ks_last_activity']) > 7200) {
            $_SESSION = [];
            @session_destroy();
            self::jsonError('Sesión cerrada automáticamente por inactividad (Zero-Trust Timeout).', 401);
        }
        $_SESSION['ks_last_activity'] = $now;

        $user = $_SESSION['ks_admin_user'];
        $role = $user['role'] ?? 'comercial';
        if ($role !== 'superadmin' && !in_array($role, $allowedRoles, true)) {
            self::jsonError('Su rol (' . $role . ') no cuenta con permisos para esta operación.', 403);
        }

        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($checkCsrf && in_array($method, ['POST', 'PUT', 'DELETE'], true)) {
            $jsonBody = self::readJsonBody();
            $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($jsonBody['csrf_token'] ?? ($_POST['csrf_token'] ?? ''));
            if (empty($headerToken) || !hash_equals($_SESSION['csrf_token'] ?? '', (string)$headerToken)) {
                self::jsonError('Token de seguridad CSRF inválido. Recargue la consola.', 403);
            }
        }

        return $user;
    }

    public static function clientIp(): string {
        // Anti-IP-Spoofing (SOL-0409): Si REMOTE_ADDR ya es una IP pública enrutable, jamás confiar en X-Forwarded-For enviados por el cliente
        $remote = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
        if ($remote !== '' && filter_var($remote, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return $remote;
        }
        // Solo si REMOTE_ADDR es un reverse proxy local/interno (ej. 127.0.0.1 / red interna CDN), evaluar cabeceras de proxy
        $proxyHeaders = [
            $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '',
            $_SERVER['HTTP_X_REAL_IP'] ?? '',
            isset($_SERVER['HTTP_X_FORWARDED_FOR']) ? trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR'])[0]) : '',
        ];
        foreach ($proxyHeaders as $cand) {
            if ($cand !== '' && filter_var($cand, FILTER_VALIDATE_IP)) {
                return $cand;
            }
        }
        return ($remote !== '' && filter_var($remote, FILTER_VALIDATE_IP)) ? $remote : '0.0.0.0';
    }

    public static function validateSafeDmarcXmlString(string $xmlString): ?SimpleXMLElement {
        // Tope de seguridad 5 MB y rechazo explícito de DOCTYPE / ENTITY contra XXE y XML Billion Laughs (SOL-0409)
        if ($xmlString === '' || strlen($xmlString) > 5 * 1024 * 1024) {
            return null;
        }
        if (preg_match('/<!\s*(DOCTYPE|ENTITY)\b/i', $xmlString)) {
            return null;
        }
        if (stripos($xmlString, '<feedback') === false) {
            return null;
        }
        libxml_use_internal_errors(true);
        $flags = LIBXML_NOCDATA | (defined('LIBXML_NONET') ? LIBXML_NONET : 0);
        $xml = @simplexml_load_string($xmlString, 'SimpleXMLElement', $flags);
        if (!$xml || !isset($xml->report_metadata) || !isset($xml->policy_published)) {
            return null;
        }
        return $xml;
    }

    public static function anonymizeIp(?string $ip = null): string {
        $raw = $ip ?? self::clientIp();
        return 'ip_' . substr(hash('sha256', 'ks_ley19628_salt_v4|' . $raw), 0, 16);
    }

    public static function safeHost(): string {
        $rawHost = strtolower(trim((string)($_SERVER['HTTP_HOST'] ?? 'www.keystoneadvisors.cl')));
        $allowed = [
            'dev.keystoneadvisors.cl',
            'qa.keystoneadvisors.cl',
            'keystoneadvisors.cl',
            'www.keystoneadvisors.cl',
            'localhost:3000',
            'localhost:3001',
        ];
        if (in_array($rawHost, $allowed, true)) {
            return $rawHost;
        }
        $tier = self::detectEnvTier();
        if ($tier === 'DEV') return 'dev.keystoneadvisors.cl';
        if ($tier === 'QA') return 'qa.keystoneadvisors.cl';
        return 'keystoneadvisors.cl';
    }

    public static function checkRateLimit(string $bucket, int $maxHits, int $windowSeconds = 900): void {
        try {
            $db = self::db();
            $now = time();
            $cutoff = $now - $windowSeconds;
            $ipHash = self::anonymizeIp();

            if (mt_rand(1, 20) === 1) {
                $db->prepare("DELETE FROM api_rate_limits WHERE created_at < ?")->execute([$now - 7200]);
            }

            $chk = $db->prepare("SELECT COUNT(*) FROM api_rate_limits WHERE bucket = ? AND ip_hash = ? AND created_at >= ?");
            $chk->execute([$bucket, $ipHash, $cutoff]);
            if ((int)$chk->fetchColumn() >= $maxHits) {
                self::jsonError('Límite de solicitudes alcanzado por seguridad Zero-Trust. Intente nuevamente en unos minutos.', 429);
            }

            $ins = $db->prepare("INSERT INTO api_rate_limits (bucket, ip_hash, created_at) VALUES (?, ?, ?)");
            $ins->execute([$bucket, $ipHash, $now]);
        } catch (Exception $e) {
            // No bloquear operación legítima ante contención transitoria SQLite
        }
    }

    public static function enforceSameOrigin(): void {
        $expectedHost = self::safeHost();
        $origin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
        $referer = trim((string)($_SERVER['HTTP_REFERER'] ?? ''));

        if ($origin !== '') {
            $oHost = strtolower((string)(parse_url($origin, PHP_URL_HOST) ?? ''));
            $oPort = parse_url($origin, PHP_URL_PORT);
            $oFull = $oPort ? "{$oHost}:{$oPort}" : $oHost;
            if ($oFull !== $expectedHost && $oHost !== $expectedHost) {
                self::jsonError('Origen cruzado (CSRF) bloqueado por política Zero-Trust.', 403);
            }
            return;
        }

        if ($referer !== '') {
            $rHost = strtolower((string)(parse_url($referer, PHP_URL_HOST) ?? ''));
            $rPort = parse_url($referer, PHP_URL_PORT);
            $rFull = $rPort ? "{$rHost}:{$rPort}" : $rHost;
            if ($rFull !== $expectedHost && $rHost !== $expectedHost) {
                self::jsonError('Referencia cruzada bloqueada por política Zero-Trust.', 403);
            }
        }
    }

    public static function sanitizeCsvCell($val): string {
        $str = (string)($val ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }
        return $str;
    }

    public static function logAudit(string $actor, string $actionCode, string $targetRef = '', string $detail = ''): void {
        try {
            $db = self::db();
            $stmt = $db->prepare("INSERT INTO admin_audit_log (actor, action_code, target_ref, detail, ip_address) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([
                $actor,
                $actionCode,
                $targetRef,
                $detail,
                self::clientIp(),
            ]);
        } catch (Exception $e) {
            // ignore
        }
    }

    public static function runPassiveDomainCheck(string $rawDomain): array {
        $domain = preg_replace('#^https?://#i', '', strtolower(trim($rawDomain)));
        $domain = explode('/', $domain)[0];
        $domain = preg_replace('/^www\./i', '', $domain);
        $domain = trim($domain);

        if (
            empty($domain) ||
            strlen($domain) > 190 ||
            filter_var($domain, FILTER_VALIDATE_IP) ||
            !preg_match('/^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?(\.[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?)+$/i', $domain)
        ) {
            throw new InvalidArgumentException('Dominio corporativo inválido.');
        }

        // Prevención anti-SSRF: verificar que el dominio no resuelva a IPs privadas/loopback/metadata
        $resolvedIp = @gethostbyname($domain);
        if ($resolvedIp !== $domain && filter_var($resolvedIp, FILTER_VALIDATE_IP)) {
            if (!filter_var($resolvedIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new InvalidArgumentException('Dominio interno o reservado no permitido.');
            }
        }

        $score = 100;
        $findings = [];

        $hasMx = @checkdnsrr($domain, 'MX');
        if (!$hasMx) {
            $score -= 15;
            $findings[] = ['severity' => 'medium', 'title' => 'Sin registros MX públicos', 'desc' => 'No se detectaron servidores MX entrantes activos.'];
        }

        $hasSpf = false;
        $spfStrict = false;
        $txtRecords = @dns_get_record($domain, DNS_TXT);
        if (is_array($txtRecords)) {
            foreach ($txtRecords as $rec) {
                $txt = (string)($rec['txt'] ?? '');
                if (stripos($txt, 'v=spf1') !== false) {
                    $hasSpf = true;
                    if (strpos($txt, '-all') !== false || strpos($txt, '~all') !== false) {
                        $spfStrict = true;
                    }
                }
            }
        }
        if (!$hasSpf) {
            $score -= 30;
            $findings[] = ['severity' => 'high', 'title' => 'Ausencia de SPF', 'desc' => 'Sin lista autorizada de despacho para @' . $domain . '.'];
        } elseif (!$spfStrict) {
            $score -= 10;
            $findings[] = ['severity' => 'medium', 'title' => 'SPF permisivo', 'desc' => 'Falta directiva estricta -all o ~all.'];
        }

        $hasDmarc = false;
        $dmarcPolicy = 'none';
        $dmarcLabel = 'No configurado';
        $dmarcRecords = @dns_get_record('_dmarc.' . $domain, DNS_TXT);
        if (is_array($dmarcRecords)) {
            foreach ($dmarcRecords as $rec) {
                $txt = (string)($rec['txt'] ?? '');
                if (stripos($txt, 'v=DMARC1') !== false) {
                    $hasDmarc = true;
                    if (preg_match('/p\s*=\s*([a-zA-Z]+)/i', $txt, $m)) {
                        $dmarcPolicy = strtolower($m[1]);
                    }
                    if ($dmarcPolicy === 'reject') {
                        $dmarcLabel = 'Blindado (p=reject)';
                    } elseif ($dmarcPolicy === 'quarantine') {
                        $dmarcLabel = 'Cuarentena (p=quarantine)';
                        $score -= 10;
                        $findings[] = ['severity' => 'low', 'title' => 'DMARC en cuarentena', 'desc' => 'Recomendable evolucionar a p=reject definitivo.'];
                    } else {
                        $dmarcLabel = 'Solo monitoreo (p=none)';
                        $score -= 35;
                        $findings[] = ['severity' => 'high', 'title' => 'DMARC sin bloqueo (p=none)', 'desc' => 'Suplantaciones ejecutivas llegan a bandeja de entrada.'];
                    }
                }
            }
        }
        if (!$hasDmarc) {
            $score -= 45;
            $findings[] = ['severity' => 'critical', 'title' => 'Sin protección DMARC', 'desc' => 'Exposición directa a fraude BEC y spoofing de identidad.'];
        }

        $hasSsl = false;
        $hasHsts = false;
        $ctx = stream_context_create([
            'http' => ['method' => 'HEAD', 'timeout' => 2.5, 'ignore_errors' => true],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        $headers = @get_headers('https://' . $domain, true, $ctx);
        if (is_array($headers)) {
            $hasSsl = true;
            foreach ($headers as $k => $v) {
                if (strtolower((string)$k) === 'strict-transport-security') {
                    $hasHsts = true;
                    break;
                }
            }
        }
        if (!$hasSsl) {
            $score -= 10;
        } elseif (!$hasHsts) {
            $score -= 5;
        }

        $score = max(15, min(100, $score));
        $riskLevel = 'Protegido';
        if ($score < 50) {
            $riskLevel = 'Riesgo Crítico BEC';
        } elseif ($score < 78) {
            $riskLevel = 'Exposición Media / Alta';
        } elseif ($score < 92) {
            $riskLevel = 'Aceptable (Mejorable)';
        }

        if (empty($findings)) {
            $findings[] = ['severity' => 'ok', 'title' => 'Postura DNS endurecida', 'desc' => 'Controles SPF, DMARC y TLS verificados correctamente.'];
        }

        return [
            'domain' => $domain,
            'score' => $score,
            'risk_level' => $riskLevel,
            'spf' => $hasSpf ? ($spfStrict ? 'Activo (-all/~all)' : 'Activo (Permisivo)') : 'Ausente',
            'dmarc' => $dmarcLabel,
            'mx' => $hasMx ? 'Activo' : 'No detectado',
            'https_hsts' => $hasSsl ? ($hasHsts ? 'TLS + HSTS Activo' : 'TLS Activo (Sin HSTS)') : 'Sin HTTPS directo',
            'findings' => $findings,
            'scanned_at' => date('Y-m-d H:i:s'),
        ];
    }

    /**
     * Evalúa una cuenta de destino contra el Padrón Verificado (Whitelist Anti-BEC) del Tenant.
     * Retorna status: VERIFIED | ACCOUNT_MISMATCH | UNREGISTERED_SUPPLIER
     */
    public static function evaluateWhitelistMatch(string $tenantSlug, string $rut, string $bank, string $account, string $companyName = ''): array {
        $normRut = strtoupper(preg_replace('/[^0-9kK]/', '', $rut));
        $normAcc = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $account));
        if ($normRut === '' || $normAcc === '') {
            return [
                'status' => 'UNREGISTERED_SUPPLIER',
                'detail' => 'Sin RUT o cuenta normalizable para contrastar con Padrón.',
            ];
        }

        $db = self::db();
        if ($tenantSlug !== '') {
            $stmt = $db->prepare("SELECT * FROM deepshield_whitelist WHERE LOWER(tenant_slug) = LOWER(?)");
            $stmt->execute([$tenantSlug]);
            $rows = $stmt->fetchAll();
        } elseif ($companyName !== '') {
            $stmt = $db->prepare("
                SELECT w.* FROM deepshield_whitelist w
                LEFT JOIN deepshield_tenants t ON LOWER(t.tenant_slug) = LOWER(w.tenant_slug)
                WHERE LOWER(t.company_name) = LOWER(?) OR LOWER(w.verified_by) LIKE LOWER(?)
            ");
            $stmt->execute([$companyName, $companyName . '%']);
            $rows = $stmt->fetchAll();
        } else {
            $rows = [];
        }

        $rutMatches = [];
        foreach ($rows as $w) {
            $wRut = strtoupper(preg_replace('/[^0-9kK]/', '', (string)$w['supplier_rut']));
            $wAcc = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string)$w['account_number']));
            if ($wRut !== '' && $wRut === $normRut) {
                if ($wAcc === $normAcc) {
                    return [
                        'status' => 'VERIFIED',
                        'detail' => "Cuenta certificada en Padrón Verificado ({$w['supplier_name']} · {$w['bank_name']}).",
                    ];
                }
                $rutMatches[] = $w;
            }
        }

        if (!empty($rutMatches)) {
            $ref = $rutMatches[0];
            return [
                'status' => 'ACCOUNT_MISMATCH',
                'detail' => "ALERTA ANTI-BEC: El proveedor {$ref['supplier_name']} ({$ref['supplier_rut']}) tiene inscrita oficialmente la cuenta {$ref['account_number']} ({$ref['bank_name']}), distinta a la cuenta solicitada ({$account}).",
            ];
        }

        return [
            'status' => 'UNREGISTERED_SUPPLIER',
            'detail' => 'Proveedor no inscrito aún en el Padrón Verificado de la empresa. Se recomienda confirmar por teléfono antes de autorizar.',
        ];
    }
}
