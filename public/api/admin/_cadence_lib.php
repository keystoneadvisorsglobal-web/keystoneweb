<?php
/**
 * Keystone Command Console v4.6.0 — Motor de Secuencias Ejecutivas B2B de 3 Toques + Estudio HTML Editable (SOL-0418)
 * Librería interna (_cadence_lib.php, bloqueada ante acceso HTTP directo por .htaccess).
 */
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath((string)$_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}

require_once __DIR__ . '/_core.php';

class KeystoneCadenceLib {
    public const SETTING_KEY = 'cadence_engine_config';
    public const RUNTIME_STATE_KEY = 'cadence_runtime_state';

    /**
     * Calcula el próximo timestamp UTC sumando únicamente días hábiles reales (Lunes a Viernes en America/Santiago)
     * y asignando una hora/minuto aleatoria dentro de la ventana comercial (09:20 a 16:50 CLT) para evitar
     * ráfagas artificiales a las 09:00:00 del lunes.
     */
    public static function computeNextBusinessTouchTimestamp(int $businessDaysToAdd): string {
        $tzCl = new DateTimeZone('America/Santiago');
        $dt = new DateTime('now', $tzCl);
        $added = 0;
        $target = max(1, $businessDaysToAdd);
        while ($added < $target) {
            $dt->modify('+1 day');
            $dow = (int)$dt->format('N'); // 1=Lun .. 7=Dom
            if ($dow >= 1 && $dow <= 5) {
                $added++;
            }
        }
        $randHour = random_int(9, 16);
        $randMin = ($randHour === 9) ? random_int(20, 59) : (($randHour === 16) ? random_int(0, 50) : random_int(0, 59));
        $randSec = random_int(5, 55);
        $dt->setTime($randHour, $randMin, $randSec);
        $dt->setTimezone(new DateTimeZone('UTC'));
        return $dt->format('Y-m-d H:i:s');
    }

    public static function getRuntimeState(): array {
        $raw = AdminCore::getSetting(self::RUNTIME_STATE_KEY);
        return is_array($raw) ? $raw : [
            'last_sent_at' => null,
            'last_recipient' => null,
            'next_global_send_at' => 0,
        ];
    }

    public static function getDefaultConfig(): array {
        $executiveLetterHtml = <<<'HTML'
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin:0;padding:24px 12px;background-color:#F8FAFC;font-family:Arial,Helvetica,sans-serif;color:#0F172A;">
  <div style="max-width:600px;margin:0 auto;background-color:#FFFFFF;border:1px solid #E2E8F0;border-radius:12px;padding:30px 32px;">
    <div style="font-size:11px;font-weight:700;letter-spacing:1.4px;text-transform:uppercase;color:#0284C7;margin-bottom:16px;">
      KEYSTONE ADVISORS · NOTA EJECUTIVA ({{TOQUE_LABEL}})
    </div>
    <div style="font-size:14.5px;line-height:1.72;color:#1E293B;">
      {{CUERPO_HTML}}
    </div>
    <div style="margin:26px 0 22px;">
      <a href="{{CTA_URL}}" style="display:inline-block;background-color:#0F172A;color:#FFFFFF;font-size:13px;font-weight:700;text-decoration:none;padding:12px 22px;border-radius:8px;">
        {{CTA_TEXTO}} &rarr;
      </a>
    </div>
    <hr style="border:0;border-top:1px solid #E2E8F0;margin:24px 0 16px;" />
    <div style="font-size:12.5px;line-height:1.55;color:#475569;">
      <strong style="color:#0F172A;">Rodrigo Díaz</strong> · Socio Director<br>
      Keystone Advisors Global · <a href="mailto:{{REMITENTE}}" style="color:#0284C7;text-decoration:none;">{{REMITENTE}}</a><br>
      <span style="font-size:11px;color:#94A3B8;">Chile · República Dominicana · Perú · Panamá · Canadá</span>
    </div>
    <div style="margin-top:14px;font-size:10.5px;color:#94A3B8;">
      Comunicación B2B personalizada para {{EMPRESA}}. Si prefiere no recibir seguimiento sobre esta nota, <a href="{{OPTOUT_URL}}" style="color:#64748B;text-decoration:underline;">indíquelo en 1 clic aquí</a>.
    </div>
    {{PIXEL_HTML}}
  </div>
</body>
</html>
HTML;

        $sapphireBriefingHtml = <<<'HTML'
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin:0;padding:24px 12px;background-color:#040812;font-family:Arial,Helvetica,sans-serif;color:#F8FAFC;">
  <div style="max-width:610px;margin:0 auto;background-color:#0A1120;border:1px solid #1E293B;border-radius:14px;padding:30px 32px;">
    <div style="font-size:11px;font-weight:700;letter-spacing:1.8px;text-transform:uppercase;color:#38BDF8;margin-bottom:10px;">
      KEYSTONE ADVISORS GLOBAL · {{TOQUE_LABEL}}
    </div>
    <h2 style="font-size:18px;line-height:1.38;color:#FFFFFF;margin:0 0 18px;font-weight:700;">
      {{ASUNTO}}
    </h2>
    <div style="font-size:14px;line-height:1.72;color:#CBD5E1;">
      {{CUERPO_HTML}}
    </div>
    <div style="margin:26px 0 22px;">
      <a href="{{CTA_URL}}" style="display:inline-block;background-color:#38BDF8;color:#020617;font-size:12.5px;font-weight:700;text-decoration:none;padding:12px 22px;border-radius:8px;">
        {{CTA_TEXTO}} &rarr;
      </a>
    </div>
    <hr style="border:0;border-top:1px solid #1E293B;margin:22px 0 14px;" />
    <div style="font-size:12px;line-height:1.55;color:#94A3B8;">
      <strong style="color:#F8FAFC;">Rodrigo Díaz</strong> · Keystone Advisors Global ({{REMITENTE}})<br>
      <span style="font-size:10.5px;color:#64748B;">¿No aplica para este trimestre? <a href="{{OPTOUT_URL}}" style="color:#94A3B8;text-decoration:underline;">Pausar avisos aquí</a>.</span>
    </div>
    {{PIXEL_HTML}}
  </div>
</body>
</html>
HTML;

        return [
            'autopilot_enabled' => false,
            'sender_email' => 'contacto@keystoneadvisors.cl',
            'sender_name' => 'Rodrigo Díaz · Keystone Advisors',
            'daily_limit' => 10,
            'min_jitter_minutes' => 18,
            'max_jitter_minutes' => 32,
            'domain_cooldown_hours' => 48,
            'delay_touch2_days' => 4,
            'delay_touch3_days' => 5,
            'include_pixel' => false,
            'active_style' => 'executive_letter',
            'html_wrappers' => [
                'executive_letter' => $executiveLetterHtml,
                'sapphire_briefing' => $sapphireBriefingHtml,
            ],
            'touches' => [
                '1' => [
                    'label' => 'Toque 1 · Día 1 (Valor / Hallazgo Inicial)',
                    'subject' => '{{EMPRESA}} | Criterio técnico sobre {{SERVICIO}}',
                    'body' => "Hola {{NOMBRE_CORTO}},\n\nTe escribo brevemente desde Keystone Advisors porque estamos acompañando a equipos líderes en {{PAIS}} en iniciativas de {{SERVICIO}}.\n\n{{BLOQUE_PERSONALIZADO}}\n\nDejé disponible una vista ejecutiva con nuestra arquitectura, plazos y valores de referencia. Si te hace sentido explorar cómo aplicarlo en {{EMPRESA}}, ¿tienes 15 minutos esta semana para conversar?",
                    'cta_text' => 'Revisar Arquitectura & Casos Keystone',
                ],
                '2' => [
                    'label' => 'Toque 2 · Día 4 (Seguimiento Breve de Valor)',
                    'subject' => 'Re: {{EMPRESA}} | Criterio técnico sobre {{SERVICIO}}',
                    'body' => "Hola {{NOMBRE_CORTO}},\n\nSiguiendo mi nota anterior, te comparto un dato concreto: combinando arquitectos senior con nuestro motor de gobierno IA (KeyHub + Code Graph), nuestros clientes en banca y corporativos están reduciendo en más de 60% los tiempos de paso a producción en {{SERVICIO}}, con trazabilidad completa de calidad.\n\nSi están evaluando acelerar su roadmap este trimestre en {{EMPRESA}}, encantado de mostrarte una demo real de 15 minutos (sin presentaciones genéricas).",
                    'cta_text' => 'Ver Resumen Técnico ({{SERVICIO}})',
                ],
                '3' => [
                    'label' => 'Toque 3 · Día 9 (Cierre Elegante sin Presión)',
                    'subject' => '{{EMPRESA}} · Consulta rápida para cerrar hilo',
                    'body' => "Hola {{NOMBRE_CORTO}},\n\nSé que las agendas ejecutivas están intensas, así que este es mi último mensaje para no saturar tu bandeja.\n\n¿Prefieres que retomemos la conversación sobre {{SERVICIO}} el próximo trimestre, o debería coordinarlo con otra persona de tu equipo en {{EMPRESA}}?\n\nDe cualquier forma, dejo abajo el acceso directo a nuestro portal técnico por si les sirve de referencia.",
                    'cta_text' => 'Explorar Portal Keystone Advisors',
                ],
            ],
            'client_domain_rules' => [
                [
                    'domain' => 'bv.com.do',
                    'client_name' => 'Banco Vimenca',
                    'excluded_pillars' => ['Salesforce FSC'],
                    'mode' => 'CROSS_SELL_CLIENT',
                    'note' => 'Cliente activo en Salesforce FSC — prohibido ofertar FSC; aplica Track Cross-Sell (DeepShield, KeyHub SaaS y Squads para otros sistemas) con tono de socio actual.',
                ],
            ],
            'cross_sell_touches' => [
                '1' => [
                    'label' => 'Cross-Sell Toque 1 · Día 1 (DeepShield Ciberseguridad & Anti-Vishing IA)',
                    'landing_slug' => 'ciberseguridad-bec',
                    'subject' => '{{EMPRESA}} · Práctica de Ciberdefensa Activa & Anti-Vishing IA (Keystone)',
                    'body' => "Hola {{NOMBRE_CORTO}},\n\nAprovechando el trabajo conjunto que ya venimos desarrollando con {{EMPRESA}}, quería compartirte brevemente una práctica independiente de Keystone que está apoyando a entidades financieras de la región: nuestra suite DeepShield.\n\nEstá enfocada en simulaciones éticas de Red Teaming frente a clonación de voz con IA (Vishing ejecutivo) y validación criptográfica fuera de banda (OOB) para operaciones críticas y tesorería.\n\nTe dejo abajo el resumen de arquitectura por si les suma valor revisarlo junto al equipo de Seguridad de la Información.",
                    'cta_text' => 'Conocer Suite DeepShield & Anti-Vishing IA',
                ],
                '2' => [
                    'label' => 'Cross-Sell Toque 2 · Día 4 (KeyHub Enterprise & Gobierno de Agentes IA)',
                    'landing_slug' => 'keyhub-saas',
                    'subject' => 'Re: {{EMPRESA}} · Plataforma KeyHub & Gobierno de Ingeniería con IA',
                    'body' => "Hola {{NOMBRE_CORTO}},\n\nSumando un segundo frente complementario para el radar tecnológico de {{EMPRESA}}: la misma plataforma KeyHub + Code Knowledge Graph con la que gobernamos calidad, cadena de custodia GitFlow y despliegues está disponible en modalidad Enterprise para los equipos internos de TI del banco (sobre cualquier stack: Java, .NET, PHP, APIs o Cloud).\n\nPermite coordinar células humanas y agentes especializados reduciendo hasta en 97% el gasto de tokens y evitando colisiones en producción. Si quieres verla por dentro en 15 minutos, encantado de mostrártela.",
                    'cta_text' => 'Ver Arquitectura KeyHub Enterprise & IA',
                ],
                '3' => [
                    'label' => 'Cross-Sell Toque 3 · Día 9 (Squads Híbridos para Otros Sistemas fuera de CRM)',
                    'landing_slug' => 'desarrollo-offshore',
                    'subject' => '{{EMPRESA}} · Células Senior + IA para otros sistemas y canales digitales',
                    'body' => "Hola {{NOMBRE_CORTO}},\n\nCierro este breve recorrido por nuestras otras líneas solo para que tengas presente que, más allá de nuestra operación actual en el frente CRM, contamos con Squads Híbridos Senior + IA dedicados a modernización de portales web, middleware/APIs y automatización sobre otros sistemas core del banco.\n\nQuedo 100% a tu disposición cuando tengan algún proyecto o cuello de botella en otras áreas de TI donde podamos apoyarlos con la misma agilidad.",
                    'cta_text' => 'Explorar Células Híbridas Senior + IA',
                ],
            ],
        ];
    }

    private static function normalizeTouchMap(array $defMap, $savedMap): array {
        if (!is_array($savedMap) || empty($savedMap)) {
            return $defMap;
        }
        // Si en JSON se serializó como lista 0-indexada [0, 1, 2...], mapear exactamente 0->1, 1->2, 2->3
        if (array_key_exists(0, $savedMap)) {
            $remapped = [];
            foreach ([1, 2, 3] as $i) {
                if (isset($savedMap[$i - 1]) && is_array($savedMap[$i - 1])) {
                    $remapped[$i] = $savedMap[$i - 1];
                }
            }
            $savedMap = $remapped;
        }
        $out = [];
        foreach ([1, 2, 3] as $k) {
            $base = $defMap[$k] ?? ($defMap[(string)$k] ?? []);
            $ov = $savedMap[$k] ?? ($savedMap[(string)$k] ?? []);
            $out[(string)$k] = is_array($ov) ? array_merge($base, $ov) : $base;
        }
        return $out;
    }

    public static function getConfig(): array {
        $saved = AdminCore::getSetting(self::SETTING_KEY);
        $def = self::getDefaultConfig();
        if (!is_array($saved)) {
            return $def;
        }
        $merged = array_replace($def, $saved);
        $merged['html_wrappers'] = array_replace($def['html_wrappers'], is_array($saved['html_wrappers'] ?? null) ? $saved['html_wrappers'] : []);
        $merged['touches'] = self::normalizeTouchMap($def['touches'], $saved['touches'] ?? null);
        $merged['cross_sell_touches'] = self::normalizeTouchMap($def['cross_sell_touches'], $saved['cross_sell_touches'] ?? null);
        if (empty($saved['client_domain_rules']) || !is_array($saved['client_domain_rules'])) {
            $merged['client_domain_rules'] = $def['client_domain_rules'];
        }
        return $merged;
    }

    public static function matchClientDomainRule(array $lead, ?array $cfg = null): ?array {
        $cfg = $cfg ?? self::getConfig();
        $rules = is_array($cfg['client_domain_rules'] ?? null) ? $cfg['client_domain_rules'] : [];
        $email = strtolower(trim((string)($lead['email'] ?? '')));
        $emailDom = strpos($email, '@') !== false ? substr(strrchr($email, '@'), 1) : '';
        $leadDom = strtolower(trim((string)($lead['domain'] ?? '')));
        $checkDom = $leadDom !== '' ? $leadDom : $emailDom;

        foreach ($rules as $r) {
            $rDom = strtolower(trim((string)($r['domain'] ?? '')));
            if ($rDom === '') continue;
            if ($checkDom === $rDom || $emailDom === $rDom || (substr($checkDom, -strlen('.' . $rDom)) === '.' . $rDom)) {
                return $r;
            }
        }
        return null;
    }

    public static function isValidCorporateEmail(string $email): bool {
        $em = strtolower(trim($email));
        if ($em === '' || !filter_var($em, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        if (strpos($em, 'pendiente-correo-') === 0 || substr($em, -24) === '@prospeccion-linkedin.b2b') {
            return false;
        }
        return true;
    }

    public static function resolvePillarLandingSlug(array $lead): string {
        $srv = strtolower((string)($lead['service_name'] ?? '') . ' ' . (string)($lead['pillar'] ?? ''));
        if (strpos($srv, 'ciberseguridad') !== false || strpos($srv, 'bec') !== false || strpos($srv, 'dmarc') !== false || strpos($srv, 'deepshield') !== false) {
            return 'ciberseguridad-bec';
        }
        if (strpos($srv, 'offshore') !== false || strpos($srv, 'nearshore') !== false || strpos($srv, 'fábrica') !== false || strpos($srv, 'fabrica') !== false || strpos($srv, 'squad') !== false) {
            return 'desarrollo-offshore';
        }
        if (strpos($srv, 'keyhub') !== false) {
            return 'keyhub-saas';
        }
        return 'salesforce-fsc';
    }

    public static function buildPersonalizedBlock(array $lead): string {
        $slug = self::resolvePillarLandingSlug($lead);
        $dom = trim((string)($lead['domain'] ?? ''));
        $score = isset($lead['latest_bec_score']) && $lead['latest_bec_score'] !== null ? (int)$lead['latest_bec_score'] : null;
        $dmarc = trim((string)($lead['latest_dmarc'] ?? ''));

        if ($score !== null && $score < 85 && $dom !== '') {
            return "Además, al revisar de forma 100% pasiva los registros públicos de {$dom}, observamos una oportunidad rápida de endurecimiento frente a suplantación de dominio BEC (Score actual {$score}/100 · DMARC: {$dmarc}).";
        }
        if ($slug === 'salesforce-fsc') {
            return "En instituciones financieras de la región estamos desplegando flujos complejos en Salesforce Financial Services Cloud (originación, motores de buró, comités de crédito y excepciones) en semanas en lugar de meses, con cobertura unitaria sobre 85%.";
        }
        if ($slug === 'desarrollo-offshore') {
            return "Reemplazamos el modelo lento de outsourcing tradicional por células híbridas (Arquitectos Senior + 14 Agentes IA gobernados sobre grafo de código), entregando software auditable a una fracción del tiempo y costo habitual.";
        }
        if ($slug === 'ciberseguridad-bec') {
            return "Ayudamos a directorios y gerencias a cerrar en 7 días el riesgo de fraude ejecutivo BEC y clonación de voz en tesorería mediante endurecimiento DMARC p=reject y validación criptográfica fuera de banda (DeepShield OOB).";
        }
        return "Con nuestra plataforma KeyHub gobernamos equipos de ingeniería e IA con cadena de custodia GitFlow, control forense de horas y ahorro de hasta 97% en consumo de tokens.";
    }

    public static function renderTouchEmail(array $lead, int $touchStep = 1, ?array $overrideCfg = null, string $trackToken = 'preview_demo'): array {
        $cfg = $overrideCfg ?? self::getConfig();
        $stepKey = (string)max(1, min(3, $touchStep));
        $matchedRule = self::matchClientDomainRule($lead, $cfg);
        $isClientCrossSell = ($matchedRule !== null && ($matchedRule['mode'] ?? 'CROSS_SELL_CLIENT') === 'CROSS_SELL_CLIENT');

        if ($isClientCrossSell) {
            $touchTpl = $cfg['cross_sell_touches'][$stepKey] ?? $cfg['cross_sell_touches']['1'];
        } else {
            $touchTpl = $cfg['touches'][$stepKey] ?? $cfg['touches']['1'];
        }
        $styleKey = (string)($cfg['active_style'] ?? 'executive_letter');
        $wrapperHtml = (string)($cfg['html_wrappers'][$styleKey] ?? $cfg['html_wrappers']['executive_letter']);

        $fullName = trim((string)($lead['contact_name'] ?? ''));
        $firstName = $fullName !== '' ? explode(' ', $fullName)[0] : 'Estimado(a)';
        if (stripos($fullName, 'Gerencia') === 0) {
            $firstName = 'Equipo Directivo';
        }
        $company = trim((string)($lead['company'] ?? '')) ?: (trim((string)($lead['domain'] ?? '')) ?: 'su organización');
        $country = trim((string)($lead['country'] ?? '')) ?: 'la región';
        $domain = trim((string)($lead['domain'] ?? 'keystoneadvisors.cl'));
        $service = trim((string)($lead['service_name'] ?? 'Arquitectura Digital & IA'));
        $pillar = trim((string)($lead['pillar'] ?? 'Digital Core'));
        $senderEmail = trim((string)($cfg['sender_email'] ?? 'contacto@keystoneadvisors.cl'));

        if ($isClientCrossSell && !empty($touchTpl['landing_slug'])) {
            $landingSlug = (string)$touchTpl['landing_slug'];
            $service = 'Suite Complementaria Keystone (DeepShield · KeyHub · Squads IA)';
        } else {
            $landingSlug = self::resolvePillarLandingSlug($lead);
        }
        $host = 'keystoneadvisors.cl';
        $ctaUrl = "https://{$host}/api/track.php?c=" . rawurlencode($trackToken) . "&p=" . rawurlencode($landingSlug);
        if ($landingSlug === 'ciberseguridad-bec' && $domain !== '') {
            $ctaUrl = "https://{$host}/api/track.php?c=" . rawurlencode($trackToken) . "&p=trust&d=" . rawurlencode($domain);
        }
        $optoutUrl = "https://{$host}/api/track.php?optout=" . rawurlencode($trackToken);
        $pixelHtml = !empty($cfg['include_pixel'])
            ? '<img src="https://' . $host . '/api/track.php?o=' . htmlspecialchars($trackToken, ENT_QUOTES, 'UTF-8') . '" width="1" height="1" alt="" style="display:block;opacity:0;" />'
            : '';

        $vars = [
            '{{NOMBRE}}' => $fullName ?: $firstName,
            '{{NOMBRE_CORTO}}' => $firstName,
            '{{EMPRESA}}' => $company,
            '{{CARGO}}' => trim((string)($lead['role_title'] ?? 'Ejecutivo')),
            '{{PAIS}}' => $country,
            '{{DOMINIO}}' => $domain,
            '{{SERVICIO}}' => $service,
            '{{PILAR}}' => $pillar,
            '{{BLOQUE_PERSONALIZADO}}' => self::buildPersonalizedBlock($lead),
            '{{REMITENTE}}' => $senderEmail,
        ];

        $subject = strtr((string)($touchTpl['subject'] ?? ''), $vars);
        $rawBody = strtr((string)($touchTpl['body'] ?? ''), $vars);
        $ctaText = strtr((string)($touchTpl['cta_text'] ?? 'Revisar Arquitectura Keystone'), $vars);

        $paragraphs = preg_split("/\r\n|\n|\r/", trim($rawBody));
        $htmlParas = [];
        $buf = [];
        foreach ($paragraphs as $line) {
            if (trim($line) === '') {
                if (!empty($buf)) {
                    $htmlParas[] = '<p style="margin:0 0 14px;">' . implode('<br>', array_map(function ($l) {
                        return htmlspecialchars($l, ENT_QUOTES, 'UTF-8');
                    }, $buf)) . '</p>';
                    $buf = [];
                }
            } else {
                $buf[] = $line;
            }
        }
        if (!empty($buf)) {
            $htmlParas[] = '<p style="margin:0 0 14px;">' . implode('<br>', array_map(function ($l) {
                return htmlspecialchars($l, ENT_QUOTES, 'UTF-8');
            }, $buf)) . '</p>';
        }
        $bodyHtml = implode("\n", $htmlParas);

        $wrapperVars = array_merge($vars, [
            '{{ASUNTO}}' => htmlspecialchars($subject, ENT_QUOTES, 'UTF-8'),
            '{{TOQUE_LABEL}}' => htmlspecialchars("Toque {$stepKey} de 3", ENT_QUOTES, 'UTF-8'),
            '{{CUERPO_HTML}}' => $bodyHtml,
            '{{CTA_URL}}' => htmlspecialchars($ctaUrl, ENT_QUOTES, 'UTF-8'),
            '{{CTA_TEXTO}}' => htmlspecialchars($ctaText, ENT_QUOTES, 'UTF-8'),
            '{{OPTOUT_URL}}' => htmlspecialchars($optoutUrl, ENT_QUOTES, 'UTF-8'),
            '{{PIXEL_HTML}}' => $pixelHtml,
        ]);

        $finalHtml = strtr($wrapperHtml, $wrapperVars);

        return [
            'touch_step' => (int)$stepKey,
            'style' => $styleKey,
            'sender_email' => $senderEmail,
            'sender_name' => (string)($cfg['sender_name'] ?? 'Rodrigo Díaz · Keystone Advisors'),
            'subject' => $subject,
            'body_text' => $rawBody,
            'cta_url' => $ctaUrl,
            'landing_slug' => $landingSlug,
            'is_existing_client' => ($matchedRule !== null),
            'client_rule_mode' => $matchedRule['mode'] ?? null,
            'client_rule_note' => $matchedRule
                ? ("Regla Activa @" . ($matchedRule['domain'] ?? '') . ": Excluye " . implode(', ', (array)($matchedRule['excluded_pillars'] ?? [])) . " → Track Cross-Sell Socio Actual")
                : null,
            'html' => $finalHtml,
        ];
    }

    /**
     * Revisa respuestas entrantes registradas en email_replies (sincronizadas desde contacto@keystoneadvisors.cl)
     * y detiene automáticamente cualquier secuencia activa (Auto-Stop).
     */
    public static function syncRepliesAndAutoStop(PDO $db): int {
        $stopped = 0;
        $replies = $db->query("SELECT DISTINCT LOWER(TRIM(sender_email)) AS em FROM email_replies WHERE sender_email != ''")->fetchAll(PDO::FETCH_COLUMN);
        if (empty($replies)) {
            return 0;
        }
        $updLead = $db->prepare("
            UPDATE micro_leads
            SET cadence_status = 'STOPPED_REPLY',
                status = CASE WHEN status IN ('NUEVO', 'DIAGNOSTICO_ENVIADO') THEN 'REUNION_EJECUTIVA' ELSE status END,
                updated_at = CURRENT_TIMESTAMP
            WHERE LOWER(email) = ? AND COALESCE(cadence_status, 'IDLE') != 'STOPPED_REPLY'
        ");
        $updOut = $db->prepare("
            UPDATE outbound_dispatches
            SET status = 'REPLIED', replied_at = COALESCE(replied_at, CURRENT_TIMESTAMP)
            WHERE LOWER(recipient_email) = ?
        ");
        foreach ($replies as $em) {
            if (!$em) continue;
            $updLead->execute([$em]);
            if ($updLead->rowCount() > 0) {
                $stopped += $updLead->rowCount();
                $updOut->execute([$em]);
            }
        }
        return $stopped;
    }

    public static function dispatchLeadTouch(PDO $db, array $lead, int $touchStep, string $actor = 'cadence_engine'): array {
        $toEmail = strtolower(trim((string)($lead['email'] ?? '')));
        if (!self::isValidCorporateEmail($toEmail)) {
            $db->prepare("UPDATE micro_leads SET cadence_status = 'SKIPPED_NO_EMAIL' WHERE id = ?")->execute([(int)$lead['id']]);
            return ['success' => false, 'error' => 'Prospecto sin correo corporativo válido (pendiente LinkedIn).'];
        }

        $cfg = self::getConfig();
        $matchedRule = self::matchClientDomainRule($lead, $cfg);
        if ($matchedRule !== null && ($matchedRule['mode'] ?? '') === 'BLOCK_ALL') {
            $db->prepare("UPDATE micro_leads SET cadence_status = 'PAUSED' WHERE id = ?")->execute([(int)$lead['id']]);
            return ['success' => false, 'error' => 'Dominio bloqueado por regla de cuenta activa (@' . ($matchedRule['domain'] ?? '') . ').'];
        }
        $trackTok = 'cad' . $touchStep . '_' . bin2hex(random_bytes(10));
        $rendered = self::renderTouchEmail($lead, $touchStep, $cfg, $trackTok);

        $smtpCfg = AdminCore::getNotificationSettings();
        $smtpCfg['smtp_from'] = $rendered['sender_email'];
        $smtpCfg['smtp_name'] = $rendered['sender_name'];

        $sendRes = AdminCore::sendSmtpEmail($toEmail, $rendered['subject'], $rendered['html'], $smtpCfg);
        if (!$sendRes['success']) {
            return ['success' => false, 'error' => $sendRes['error'] ?? 'Error SMTP'];
        }

        $ins = $db->prepare("
            INSERT INTO outbound_dispatches (
                campaign_id, lead_id, recipient_email, recipient_name, subject,
                track_token, status, touch_step, sender_email, rendered_html
            ) VALUES (0, ?, ?, ?, ?, ?, 'SENT', ?, ?, ?)
        ");
        $ins->execute([
            (int)$lead['id'],
            $toEmail,
            (string)($lead['contact_name'] ?? ''),
            $rendered['subject'],
            $trackTok,
            $touchStep,
            $rendered['sender_email'],
            $rendered['html'],
        ]);

        $nextStatus = 'ACTIVE';
        $nextTouchAt = null;
        if ($touchStep === 1) {
            $d2 = max(1, (int)($cfg['delay_touch2_days'] ?? 4));
            $nextTouchAt = self::computeNextBusinessTouchTimestamp($d2);
        } elseif ($touchStep === 2) {
            $d3 = max(1, (int)($cfg['delay_touch3_days'] ?? 5));
            $nextTouchAt = self::computeNextBusinessTouchTimestamp($d3);
        } else {
            $nextStatus = 'COMPLETED';
        }

        $db->prepare("
            UPDATE micro_leads
            SET status = CASE WHEN COALESCE(status, 'NUEVO') = 'NUEVO' THEN 'DIAGNOSTICO_ENVIADO' ELSE status END,
                cadence_status = ?,
                cadence_step = ?,
                last_touch_at = CURRENT_TIMESTAMP,
                next_touch_at = ?,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ")->execute([$nextStatus, $touchStep, $nextTouchAt, (int)$lead['id']]);

        $minJ = max(5, (int)($cfg['min_jitter_minutes'] ?? 18));
        $maxJ = max($minJ + 1, (int)($cfg['max_jitter_minutes'] ?? 32));
        $nextWindowEpoch = time() + random_int($minJ * 60, $maxJ * 60);
        AdminCore::saveSetting(self::RUNTIME_STATE_KEY, [
            'last_sent_at' => date('Y-m-d H:i:s'),
            'last_recipient' => $toEmail,
            'next_global_send_at' => $nextWindowEpoch,
        ], $actor);

        AdminCore::logAudit($actor, 'CADENCE_TOUCH_SENT', $toEmail, "Toque {$touchStep}/3 desde {$rendered['sender_email']}");
        return [
            'success' => true,
            'track_token' => $trackTok,
            'touch_step' => $touchStep,
            'recipient' => $toEmail,
            'next_touch_at' => $nextTouchAt,
        ];
    }

    public static function processScheduledBatch(PDO $db, int $maxOverride = 0, string $actor = 'cron_cadence'): array {
        self::syncRepliesAndAutoStop($db);
        $cfg = self::getConfig();
        $dailyLimit = max(1, min(60, (int)($cfg['daily_limit'] ?? 10)));
        $cooldownHours = max(1, min(168, (int)($cfg['domain_cooldown_hours'] ?? 48)));
        $rt = self::getRuntimeState();

        // En modo pulso autónomo Cron ($maxOverride === 0):
        // 1) Respetar pausa humana aleatoria (jitter 18-32 min) entre cada envío individual
        // 2) Enviar estrictamente MÁXIMO 1 correo por pulso (Modo Humano 1-a-1)
        if ($maxOverride <= 0) {
            $nextAllowed = (int)($rt['next_global_send_at'] ?? 0);
            if ($nextAllowed > time()) {
                $waitMin = (int)ceil(($nextAllowed - time()) / 60);
                return [
                    'sent' => 0,
                    'reason' => "Pausa humana anti-spam activa (próxima ventana en ~{$waitMin} min).",
                    'next_global_send_at' => date('Y-m-d H:i:s', $nextAllowed),
                ];
            }
        }

        $bounds = AdminCore::chileTodayBoundsUtc();
        $stToday = $db->prepare("
            SELECT COUNT(*) FROM outbound_dispatches
            WHERE created_at >= ? AND created_at <= ?
        ");
        $stToday->execute([$bounds['start_utc'], $bounds['end_utc']]);
        $sentToday = (int)$stToday->fetchColumn();

        $remainingToday = max(0, $dailyLimit - $sentToday);
        if ($remainingToday <= 0) {
            return ['sent' => 0, 'reason' => "Tope diario alcanzado ({$sentToday}/{$dailyLimit})."];
        }

        if ($maxOverride > 0) {
            $batchLimit = min($maxOverride, $remainingToday);
        } else {
            // Modo Humano 1-a-1: máximo 1 correo por ciclo Cron
            $batchLimit = 1;
        }

        $cooldownModifier = '-' . $cooldownHours . ' hours';
        $stmt = $db->prepare("
            SELECT m.*,
                (SELECT b.score FROM bec_scans b WHERE LOWER(b.domain) = LOWER(m.domain) ORDER BY b.id DESC LIMIT 1) AS latest_bec_score,
                (SELECT b.dmarc_label FROM bec_scans b WHERE LOWER(b.domain) = LOWER(m.domain) ORDER BY b.id DESC LIMIT 1) AS latest_dmarc
            FROM micro_leads m
            WHERE m.lead_origin = 'OUTBOUND_PROSPECT'
              AND COALESCE(m.cadence_status, 'IDLE') = 'ACTIVE'
              AND COALESCE(m.cadence_step, 0) < 3
              AND m.status IN ('NUEVO', 'DIAGNOSTICO_ENVIADO')
              AND m.email NOT LIKE 'pendiente-correo-%'
              AND (m.next_touch_at IS NULL OR datetime(m.next_touch_at) <= datetime('now'))
              AND LOWER(COALESCE(NULLIF(TRIM(m.domain), ''), SUBSTR(m.email, INSTR(m.email, '@') + 1))) NOT IN (
                  SELECT DISTINCT LOWER(SUBSTR(recipient_email, INSTR(recipient_email, '@') + 1))
                  FROM outbound_dispatches
                  WHERE INSTR(recipient_email, '@') > 0
                    AND datetime(created_at) >= datetime('now', ?)
              )
            ORDER BY COALESCE(m.cadence_step, 0) DESC, m.id ASC
            LIMIT ?
        ");
        $stmt->bindValue(1, $cooldownModifier, PDO::PARAM_STR);
        $stmt->bindValue(2, $batchLimit, PDO::PARAM_INT);
        $stmt->execute();
        $dueLeads = $stmt->fetchAll();

        $sentCount = 0;
        $errors = [];
        $sentDomainsThisRun = [];
        foreach ($dueLeads as $lead) {
            $em = strtolower(trim((string)($lead['email'] ?? '')));
            $leadDom = strtolower(trim((string)($lead['domain'] ?? '')));
            if ($leadDom === '' && strpos($em, '@') !== false) {
                $leadDom = substr(strrchr($em, '@'), 1);
            }
            if ($leadDom !== '' && isset($sentDomainsThisRun[$leadDom])) {
                continue;
            }
            $nextStep = ((int)($lead['cadence_step'] ?? 0)) + 1;
            $res = self::dispatchLeadTouch($db, $lead, $nextStep, $actor);
            if ($res['success']) {
                $sentCount++;
                if ($leadDom !== '') {
                    $sentDomainsThisRun[$leadDom] = true;
                }
            } else {
                $errors[] = $res['error'];
            }
        }

        return [
            'sent' => $sentCount,
            'sent_today_total' => $sentToday + $sentCount,
            'daily_limit' => $dailyLimit,
            'domain_cooldown_hours' => $cooldownHours,
            'errors' => $errors,
        ];
    }
}
