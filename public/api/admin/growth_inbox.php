<?php
/**
 * Keystone Command Console v4.5 — Suite Omnicanal Growth, Google Ads Search Studio (RSA + API REST v18 + Editor CSV),
 * Banners IA (Cloudflare FLUX.1 / Gemini), LinkedIn Dual, Caballo de Troya DNS & Bandeja IMAP (SOL-0336 / SOL-0342 / SOL-0411)
 */
require_once __DIR__ . '/_core.php';
require_once __DIR__ . '/_pdf_generator.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// =========================================================================
// ENDPOINT PÚBLICO CONTROLADO: STREAM SEGURO DE BANNERS IA (SIN ESCRIBIR EN GIT WEBROOT)
// =========================================================================
if ($method === 'GET' && !empty($_GET['public_banner'])) {
    $file = basename((string)$_GET['public_banner']);
    if (!preg_match('/^banner_[a-zA-Z0-9_\-]+\.(jpg|png)$/', $file)) {
        http_response_code(404);
        exit('Not found');
    }
    $fullPath = AdminCore::getDataDir() . '/creatives/' . $file;
    if (!is_file($fullPath)) {
        http_response_code(404);
        exit('Banner not found');
    }
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    header('Content-Type: ' . ($ext === 'png' ? 'image/png' : 'image/jpeg'));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=86400');
    header('Content-Length: ' . filesize($fullPath));
    readfile($fullPath);
    exit;
}

// =========================================================================
// EXPORTADORES DESCARGABLES CSV (GOOGLE ADS EDITOR & CONVERSIONES OFFLINE GCLID)
// =========================================================================
if ($method === 'GET' && (!empty($_GET['export_gads_csv']) || !empty($_GET['export_offline_conversions']))) {
    AdminCore::startSecureSession();
    $u = $_SESSION['ks_admin_user'] ?? null;
    if (!$u || !in_array($u['role'] ?? '', ['superadmin', 'comercial'], true)) {
        http_response_code(403);
        die('No autorizado.');
    }
    $db = AdminCore::db();

    if (!empty($_GET['export_offline_conversions'])) {
        $rows = $db->query("
            SELECT order_ref, email, company, service_name, status, gclid, created_at, updated_at
            FROM micro_leads
            WHERE COALESCE(gclid, '') != ''
            ORDER BY id DESC
        ")->fetchAll();

        $fname = 'Keystone_GoogleAds_Offline_Conversions_' . date('Ymd_Hi') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $fname . '"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Parameters:TimeZone=America/Santiago']);
        fputcsv($out, ['Google Click ID', 'Conversion Name', 'Conversion Time', 'Conversion Value', 'Conversion Currency']);
        foreach ($rows as $r) {
            $st = strtoupper((string)$r['status']);
            $val = ($st === 'GANADO_KEYHUB') ? '3500.00' : (in_array($st, ['REUNION_EJECUTIVA', 'PROPUESTA'], true) ? '850.00' : '150.00');
            $convTime = date('Y-m-d H:i:s', strtotime((string)($r['updated_at'] ?: $r['created_at'])));
            fputcsv($out, [
                AdminCore::sanitizeCsvCell((string)$r['gclid']),
                'Lead_B2B_Calificado_Keystone',
                $convTime,
                $val,
                'USD',
            ]);
        }
        fclose($out);
        exit;
    }

    $campId = (int)$_GET['export_gads_csv'];
    $st = $db->prepare("SELECT * FROM growth_campaigns WHERE id = ? LIMIT 1");
    $st->execute([$campId]);
    $camp = $st->fetch();
    if (!$camp) {
        http_response_code(404);
        die('Campaña no encontrada.');
    }

    $headlines = json_decode((string)($camp['google_headlines_json'] ?? '[]'), true) ?: [];
    $descriptions = json_decode((string)($camp['google_descriptions_json'] ?? '[]'), true) ?: [];
    $keywords = json_decode((string)($camp['google_keywords_json'] ?? '[]'), true) ?: [];
    $negatives = json_decode((string)($camp['google_negatives_json'] ?? '[]'), true) ?: [];

    while (count($headlines) < 3) {
        $headlines[] = mb_substr($camp['campaign_name'] ?: 'Keystone Advisors B2B', 0, 30);
    }
    while (count($descriptions) < 2) {
        $descriptions[] = mb_substr($camp['ai_copy_headline'] ?: 'Ingeniería Senior Salesforce FSC, Ciberseguridad BEC y Gobierno IA.', 0, 90);
    }

    $campName = trim((string)$camp['campaign_name']);
    $adGroupName = $campName . ' · Intención Comercial B2B';
    $dailyBudget = max(5, round(((float)($camp['budget_usd'] ?: 300)) / 30, 2));
    $finalUrl = trim((string)($camp['landing_url'] ?: 'https://keystoneadvisors.cl/'));
    $slugCamp = preg_replace('/[^a-z0-9_-]/i', '_', strtolower($campName));
    $trackingTpl = "{lpurl}?utm_source=google_ads&utm_medium=cpc&utm_campaign={$slugCamp}&utm_term={keyword}";

    $headers = [
        'Campaign', 'Campaign Status', 'Campaign Type', 'Networks', 'Budget', 'Budget type', 'Bid Strategy Type',
        'Ad Group', 'Ad Group Status', 'Keyword', 'Criterion Type', 'Ad type', 'Final URL', 'Tracking template',
    ];
    for ($i = 1; $i <= 15; $i++) $headers[] = "Headline {$i}";
    for ($d = 1; $d <= 4; $d++) $headers[] = "Description {$d}";

    $fname = 'GoogleAds_Editor_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $campName) . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $fname . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $headers);

    $emptyTail = array_fill(0, 19, '');

    // 1. Fila Campaña (PAUSED para revisión humana segura antes de activar gasto)
    fputcsv($out, array_merge([
        AdminCore::sanitizeCsvCell($campName), 'Paused', 'Search', 'Google search', (string)$dailyBudget, 'Daily', 'Maximize clicks',
        '', '', '', '', '', '', AdminCore::sanitizeCsvCell($trackingTpl),
    ], $emptyTail));

    // 2. Fila Grupo de Anuncios
    fputcsv($out, array_merge([
        AdminCore::sanitizeCsvCell($campName), '', '', '', '', '', '',
        AdminCore::sanitizeCsvCell($adGroupName), 'Enabled', '', '', '', '', '',
    ], $emptyTail));

    // 3. Palabras Clave Positivas (Exact & Phrase)
    foreach ($keywords as $kwRaw) {
        $kw = trim((string)$kwRaw);
        if ($kw === '') continue;
        $crit = 'Phrase';
        if (substr($kw, 0, 1) === '[' && substr($kw, -1) === ']') {
            $crit = 'Exact';
            $kw = trim($kw, '[]');
        } else {
            $kw = trim($kw, '"');
        }
        fputcsv($out, array_merge([
            AdminCore::sanitizeCsvCell($campName), '', '', '', '', '', '',
            AdminCore::sanitizeCsvCell($adGroupName), '', AdminCore::sanitizeCsvCell($kw), $crit, '', AdminCore::sanitizeCsvCell($finalUrl), '',
        ], $emptyTail));
    }

    // 4. Palabras Clave Negativas de Campaña (Blindaje Anti-Desperdicio B2B)
    foreach ($negatives as $negRaw) {
        $neg = trim((string)$negRaw, " \t\n\r\0\x0B-\"[]");
        if ($neg === '') continue;
        fputcsv($out, array_merge([
            AdminCore::sanitizeCsvCell($campName), '', '', '', '', '', '',
            '', '', AdminCore::sanitizeCsvCell($neg), 'Campaign Negative Broad', '', '', '',
        ], $emptyTail));
    }

    // 5. Anuncio Responsivo de Búsqueda (RSA Validado <=30 / <=90 caracteres)
    $rsaCols = [];
    for ($i = 0; $i < 15; $i++) {
        $h = isset($headlines[$i]) ? mb_substr(trim((string)$headlines[$i]), 0, 30) : '';
        $rsaCols[] = AdminCore::sanitizeCsvCell($h);
    }
    for ($d = 0; $d < 4; $d++) {
        $desc = isset($descriptions[$d]) ? mb_substr(trim((string)$descriptions[$d]), 0, 90) : '';
        $rsaCols[] = AdminCore::sanitizeCsvCell($desc);
    }

    fputcsv($out, array_merge([
        AdminCore::sanitizeCsvCell($campName), '', '', '', '', '', '',
        AdminCore::sanitizeCsvCell($adGroupName), '', '', '', 'Responsive search ad', AdminCore::sanitizeCsvCell($finalUrl), '',
    ], $rsaCols));

    fclose($out);
    exit;
}

AdminCore::sendHeaders();
$currentUser = AdminCore::requireAuth(['superadmin', 'comercial']);
$db = AdminCore::db();

/**
 * Helper: Obtener Access Token fresco de Google Ads vía Refresh Token OAuth
 */
function ksRefreshGoogleAdsToken(array &$cfg): array {
    $refresh = trim((string)($cfg['google_ads_refresh_token'] ?? ''));
    $clientId = trim((string)($cfg['google_ads_client_id'] ?? ($cfg['google_client_id'] ?? '')));
    $clientSecret = trim((string)($cfg['google_ads_client_secret'] ?? ($cfg['google_client_secret'] ?? '')));

    if ($refresh === '' || $clientId === '' || $clientSecret === '') {
        return ['success' => false, 'error' => 'Falta Refresh Token o credenciales OAuth de Google Ads.'];
    }

    if (!empty($cfg['google_ads_access_token']) && (int)($cfg['google_ads_token_expires_at'] ?? 0) > (time() + 120)) {
        return ['success' => true, 'access_token' => (string)$cfg['google_ads_access_token']];
    }

    $ch = curl_init('https://oauth2.googleapis.com/token');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'client_id' => $clientId,
        'client_secret' => $clientSecret,
        'refresh_token' => $refresh,
        'grant_type' => 'refresh_token',
    ]));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $resp = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $json = $resp ? json_decode($resp, true) : [];
    if ($code === 200 && !empty($json['access_token'])) {
        $cfg['google_ads_access_token'] = (string)$json['access_token'];
        $cfg['google_ads_token_expires_at'] = time() + (int)($json['expires_in'] ?? 3500);
        AdminCore::saveSetting('notification_settings', $cfg, 'gads_token_refresh');
        return ['success' => true, 'access_token' => (string)$json['access_token']];
    }

    return ['success' => false, 'error' => "OAuth Google rechazó la renovación (HTTP {$code})."];
}

/**
 * Helper: Generador Creativo Multicanal IA (Groq Cloud LPU -> Fallback Gemini -> Respaldo Determinista B2B)
 */
function ksGenerateOmnichannelPack(array $cfg, string $name, string $pillar, string $audience, string $landingUrl): array {
    $defaultNegatives = [
        'gratis', 'gratuito', 'curso', 'cursos', 'empleo', 'trabajo', 'vacantes',
        'sueldo', 'practica', 'pasantia', 'tutorial', 'pdf', 'descargar gratis', 'que es',
    ];

    $prompt = "Eres el Director Senior de Performance B2B y Google Ads para Keystone Advisors Global (Chile, LATAM y Canadá).\n"
        . "Campaña: {$name}\n"
        . "Línea / Pilar: {$pillar}\n"
        . "Buyer Persona: {$audience}\n"
        . "Landing de destino: {$landingUrl}\n\n"
        . "Devuelve ÚNICAMENTE un objeto JSON válido (sin bloques markdown) con estas claves exactas:\n"
        . "1. \"google_headlines\": array de 12 titulares de alta intención comercial para Google Search RSA (CADA UNO ESTRICTAMENTE <= 30 CARACTERES).\n"
        . "2. \"google_descriptions\": array de 4 descripciones persuasivas para Google Search RSA (CADA UNA ESTRICTAMENTE <= 90 CARACTERES).\n"
        . "3. \"google_keywords\": array de 10 palabras clave B2B combinando concordancia exacta [palabra] y de frase \"palabra\".\n"
        . "4. \"google_sitelinks\": array de 4 textos cortos (<= 25 caracteres) de extensiones de enlace.\n"
        . "5. \"linkedin_headline\": titular ejecutivo potente (1 línea).\n"
        . "6. \"linkedin_company_post\": post corporativo para la página Keystone Advisors Global (120-160 palabras + 3 hashtags).\n"
        . "7. \"founder_linkedin_post\": post en primera persona para el perfil personal del Socio Fundador contando el problema real de negocio y criterio técnico (120-160 palabras, tono cercano y senior, alcance orgánico 5x).\n"
        . "8. \"youtube_script\": resumen estructurado en 4 bloques para cápsula técnica de 3 minutos en YouTube (0:00 Gancho, 0:30 Riesgo/Dolor, 1:30 Demo Arquitectura, 2:30 CTA).\n"
        . "9. \"banner_prompt\": prompt en inglés para banner corporativo minimalista 8k navy blue #0A0E15 y cyan/violet neon.";

    $parsed = null;
    $providerUsed = 'Plantilla Determinista B2B';

    // 1. Intentar Groq Cloud LPU (Modelos activos con fallback automático)
    $groqKey = trim((string)($cfg['groq_api_key'] ?? ''));
    if ($groqKey !== '') {
        foreach (['llama-3.3-70b-versatile', 'qwen/qwen3-32b', 'openai/gpt-oss-120b'] as $gModel) {
            $ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $groqKey,
                'Content-Type: application/json',
            ]);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
                'model' => $gModel,
                'messages' => [
                    ['role' => 'system', 'content' => 'Responde exclusivamente con un objeto JSON válido sin texto adicional ni etiquetas <think>.'],
                    ['role' => 'user', 'content' => $prompt],
                ],
                'temperature' => 0.25,
                'max_tokens' => 1800,
            ]));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 16);
            $resp = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($code === 200 && $resp) {
                $j = json_decode($resp, true);
                $raw = (string)($j['choices'][0]['message']['content'] ?? '');
                $raw = preg_replace('/<think>[\s\S]*?<\/think>/i', '', $raw);
                $raw = preg_replace('/^```json\s*|^```\s*|\s*```$/i', '', trim((string)$raw));
                $cand = json_decode(trim((string)$raw), true);
                if (is_array($cand) && !empty($cand['google_headlines'])) {
                    $parsed = $cand;
                    $providerUsed = "Groq LPU ({$gModel})";
                    break;
                }
            }
        }
    }

    // 2. Fallback Google Gemini Flash si Groq no respondió
    if (!$parsed && !empty($cfg['google_ai_api_key'])) {
        $gKey = trim((string)$cfg['google_ai_api_key']);
        foreach (['gemini-2.5-flash', 'gemini-2.0-flash'] as $m) {
            $ch = curl_init("https://generativelanguage.googleapis.com/v1beta/models/{$m}:generateContent?key={$gKey}");
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['contents' => [['parts' => [['text' => $prompt]]]]]));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 18);
            $resp = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($code === 200 && $resp) {
                $j = json_decode($resp, true);
                $raw = (string)($j['candidates'][0]['content']['parts'][0]['text'] ?? '');
                $raw = preg_replace('/^```json\s*|^```\s*|\s*```$/i', '', trim($raw));
                $cand = json_decode(trim($raw), true);
                if (is_array($cand) && !empty($cand['google_headlines'])) {
                    $parsed = $cand;
                    $providerUsed = "Google AI ({$m})";
                    break;
                }
            }
        }
    }

    // 3. Respaldo determinista especializado por pilar (0 fallos operativos)
    if (!$parsed) {
        if (stripos($pillar, 'DeepShield') !== false || stripos($pillar, 'BEC') !== false || stripos($pillar, 'DMARC') !== false) {
            $parsed = [
                'google_headlines' => [
                    'Prevención Fraude BEC Banca', 'Blindaje DMARC p=reject 7 Días', 'Aprobación Pagos Fuera Banda',
                    'Cumplimiento Ley 21.459 Chile', 'Auditoría DNS Pasiva en 30s', 'Proteja Tesorería Corporativa',
                    'Anti-Clonación Voz IA Pagos', 'Ciberseguridad Ejecutiva B2B', 'Frene Suplantación de Dominio',
                    'Red Teaming Ejecutivo IA', 'Certificación TrustZero 100%', 'Keystone DeepShield Enterprise',
                ],
                'google_descriptions' => [
                    'Frene transferencias fraudulentas BEC con validación criptográfica fuera de banda OOB.',
                    'Endurecimiento DMARC p=reject en 7 días sin afectar la entregabilidad de su empresa.',
                    'Cumpla Ley 21.459 y Ley Marco 21.663 con actas periciales listas para directorio.',
                    'Ejecute diagnóstico pasivo gratuito de exposición DNS y proteja su tesorería hoy.',
                ],
                'google_keywords' => [
                    '[prevencion fraude bec]', '[configurar dmarc empresa]', '"seguridad correo corporativo chile"',
                    '[auditoria ciberseguridad ley 21459]', '"proteccion transferencias tesoreria"', '[simulacion phishing empresas]',
                    '"consultoria ciberseguridad b2b"', '[dmarc reject implementacion]',
                ],
                'google_sitelinks' => ['Escáner BEC en 30 Segundos', 'Trust Center & Sello', 'Salesforce Banca FSC', 'Gobierno Ingeniería IA'],
                'linkedin_headline' => 'El fraude BEC asistido por clonación de voz ya no se detiene solo con charlas de concientización.',
                'linkedin_company_post' => "Hoy los directorios y gerencias de finanzas enfrentan suplantaciones ejecutivas indistinguibles del correo o la voz real.\n\nEn Keystone Advisors combinamos endurecimiento DMARC p=reject en 7 días con aprobación Fuera de Banda (DeepShield Treasury OOB), validación contra Padrón Verificado y desafío Anti-Voz IA.\n\nEvalúe en 30 segundos la exposición pública de su dominio en {$landingUrl}\n\n#CiberseguridadB2B #FraudeBEC #Ley21663",
                'founder_linkedin_post' => "Esta semana revisando dominios corporativos en la región me volvió a llamar la atención un patrón: empresas con ERPs millonarios siguen teniendo su correo en p=none.\n\nEso significa que cualquier atacante puede escribirle hoy al tesorero usando el dominio exacto del gerente general.\n\nPor eso diseñamos DeepShield como un control criptográfico fuera de banda en menos de 7 días, sin fricción burocrática. Si quieres revisar cómo se ve tu dominio desde afuera, te dejo el verificador pasivo en {$landingUrl}",
                'youtube_script' => "0:00 Gancho: Cómo un correo idéntico al del CFO desvía USD 150.000 en 4 minutos.\n0:30 Diagnóstico: Por qué p=none no bloquea spoofing.\n1:30 Demo en Vivo: Aprobación mancomunada OOB en WhatsApp + Padrón Anti-BEC en DeepShield.\n2:30 Cierre: Prueba tu dominio en 30s en keystoneadvisors.cl.",
                'banner_prompt' => 'Minimalist dark sapphire executive cybersecurity command shield protecting corporate wire transfers, subtle cyan neon geometry, 8k photorealistic',
            ];
        } elseif (stripos($pillar, 'KeyHub') !== false) {
            $parsed = [
                'google_headlines' => [
                    'Gobierno de Ingeniería & IA', 'Control Rentabilidad Proyectos', 'KeyHub SaaS Consultoras TI',
                    'Cadena Custodia GitFlow Real', 'Ahorre 90% Tokens Código IA', 'Kanban + Horas + Margen Real',
                    'Auditoría Despliegues Banca', 'Code Knowledge Graph Empresarial', 'Trazabilidad QA a Producción',
                    'Escuadrones Humanos + IA', ' Visibilidad Ejecutiva TI', 'Prueba KeyHub Corporativo',
                ],
                'google_descriptions' => [
                    'Gobierne equipos humanos y agentes IA con trazabilidad GitFlow y control de margen real.',
                    'Reduzca hasta 97% el gasto de tokens con nuestro Code Knowledge Graph determinista.',
                    'Unifique Kanban, bitácora de producción, contratos y cuadratura de horas en USD y CLP.',
                    'Solicite una demostración ejecutiva de KeyHub SaaS para su gerencia de ingeniería.',
                ],
                'google_keywords' => [
                    '[software gestion proyectos consultoras]', '"control rentabilidad horas ti"', '[gobierno agentes ia ingenieria]',
                    '"herramienta gitflow auditoria banca"', '[keyhub saas]', '"control costos desarrollo software"',
                ],
                'google_sitelinks' => ['Arquitectura KeyHub SaaS', 'Células Híbridas IA', 'Salesforce FSC Banca', 'Trust Center Keystone'],
                'linkedin_headline' => 'La IA comoditizó escribir código; el nuevo cuello de botella empresarial es gobernarlo sin deuda técnica.',
                'linkedin_company_post' => "Multiplicar la generación de código sin cadena de custodia solo acelera los incidentes en producción.\n\nCon KeyHub + Code Knowledge Graph gobernamos escuadrones híbridos (arquitectos senior + agentes especializados) con control estricto DEV -> QA -> PROD y visibilidad financiera en tiempo real.\n\nConozca la arquitectura en {$landingUrl}\n\n#GobiernoTI #IngenieriaIA #KeyHub",
                'founder_linkedin_post' => "Muchos CTOs me comentan lo mismo: sus desarrolladores usan IA todos los días, pero los pases a producción siguen fallando por dependencias invisibles.\n\nEn Keystone resolvimos eso construyendo KeyHub sobre un grafo determinista del código y reglas estrictas de cadena de custodia antes de cada merge. Así pasamos de promesas a ingeniería auditable en banca. Detalles en {$landingUrl}",
                'youtube_script' => "0:00 Gancho: El peligro oculto del 'vibe coding' en sistemas bancarios.\n0:30 Problema: Gasto explosivo de tokens y PRs sin contexto.\n1:30 Demo Pantalla: KeyHub + Blast Radius Graph + Cadena de Custodia QA/Prod.\n2:30 CTA: Agenda recorrido ejecutivo en keystoneadvisors.cl/keyhub-saas/.",
                'banner_prompt' => 'Ultra sleek dark obsidian enterprise software governance dashboard with glowing violet and cyan code graph nodes, 8k',
            ];
        } else {
            $parsed = [
                'google_headlines' => [
                    'Consultoría Salesforce FSC', 'Expertos Salesforce Banca', 'Implementación CRM Financiero',
                    'Células Senior + Agentes IA', 'Partner Arquitectos Salesforce', 'Onboarding Digital Bancario',
                    'Integración Core Bancario API', 'Desarrollo LWC & Apex Senior', 'Resultados Rápidos Sin Humo',
                    'Squads Híbridos Nearshore', 'Modernización Core Digital', 'Keystone Advisors Global',
                ],
                'google_descriptions' => [
                    'Implementación y evolución Salesforce Financial Services Cloud para banca y seguros.',
                    'Células híbridas de arquitectos senior + agentes IA con entregas auditables en semanas.',
                    'Integramos Salesforce FSC con motores de buró, core bancario y flujos de comité.',
                    'Cotice su diagnóstico o célula dedicada con precios transparentes en Keystone Advisors.',
                ],
                'google_keywords' => [
                    '[consultoria salesforce chile]', '[salesforce financial services cloud]', '"implementacion salesforce banca"',
                    '[desarrollo salesforce apex lwc]', '"partner salesforce servicios financieros"', '[celulas agiles desarrollo ia]',
                    '"outsourcing ti senior chile"', '[arquitecto salesforce certificado]',
                ],
                'google_sitelinks' => ['Salesforce FSC Banca', 'Células Offshore + IA', 'Ciberseguridad Anti-BEC', 'KeyHub Gobierno TI'],
                'linkedin_headline' => 'De meses de "body shopping" tradicional a arquitecturas Salesforce FSC & IA operativas en semanas.',
                'linkedin_company_post' => "Las instituciones financieras ya no compran horas hombre infladas; exigen flujos de originación, excepciones de crédito y onboarding funcionando en producción con cobertura certificada.\n\nEn Keystone Advisors desplegamos Squads Híbridos Senior + IA sobre Salesforce Financial Services Cloud y APIs core.\n\nExplore alcances y valores transparentes en {$landingUrl}\n\n#SalesforceFSC #BancaDigital #TransformacionTI",
                'founder_linkedin_post' => "En proyectos bancarios sobre Salesforce FSC, la diferencia entre tardar 9 meses o 5 semanas casi nunca es la licencia: es entender el negocio de riesgo, comité y core bancario desde el día 1.\n\nCombinando arquitectos senior con nuestra propia plataforma de agentes gobernados hemos reducido drásticamente los tiempos de ciclo en banca regional. Mira cómo trabajamos en {$landingUrl}",
                'youtube_script' => "0:00 Gancho: Por qué fracasan las implementaciones lentas de CRM en banca.\n0:30 Caso Real: Originación y comité de crédito en Salesforce FSC.\n1:30 Método Keystone: Arquitectos Senior + Grafo AST + Quality Gates >=85%.\n2:30 CTA: Revisa paquetes desde USD 2.490 en keystoneadvisors.cl/salesforce-fsc/.",
                'banner_prompt' => 'High-end futuristic financial cloud architecture tunnel in deep navy blue and electric cyan light, corporate B2B 8k',
            ];
        }
    }

    // Normalizar límites estrictos de Google Ads (<= 30 en titulares, <= 90 en descripciones)
    $cleanHeadlines = [];
    foreach (($parsed['google_headlines'] ?? []) as $h) {
        $t = trim((string)$h);
        if ($t !== '') {
            $cleanHeadlines[] = mb_substr($t, 0, 30);
        }
    }
    $cleanDescs = [];
    foreach (($parsed['google_descriptions'] ?? []) as $d) {
        $t = trim((string)$d);
        if ($t !== '') {
            $cleanDescs[] = mb_substr($t, 0, 90);
        }
    }

    return [
        'provider' => $providerUsed,
        'headlines' => array_slice($cleanHeadlines, 0, 15),
        'descriptions' => array_slice($cleanDescs, 0, 4),
        'keywords' => array_values(array_filter(array_map('strval', $parsed['google_keywords'] ?? []))),
        'negatives' => $defaultNegatives,
        'sitelinks' => array_slice(array_values(array_filter(array_map('strval', $parsed['google_sitelinks'] ?? []))), 0, 4),
        'linkedin_headline' => trim((string)($parsed['linkedin_headline'] ?? $name)),
        'linkedin_company_post' => trim((string)($parsed['linkedin_company_post'] ?? '')),
        'founder_linkedin_post' => trim((string)($parsed['founder_linkedin_post'] ?? '')),
        'youtube_script' => is_array($parsed['youtube_script'] ?? null)
            ? json_encode($parsed['youtube_script'], JSON_UNESCAPED_UNICODE)
            : trim((string)($parsed['youtube_script'] ?? '')),
        'banner_prompt' => trim((string)($parsed['banner_prompt'] ?? "Corporate dark tech banner for {$name}")),
    ];
}

/**
 * Helper: Generar Banner 1024x1024 con Cloudflare FLUX.1 Schnell (o Gemini fallback) fuera del árbol Git
 */
function ksGenerateCreativeBanner(array $cfg, string $prompt, string $logoMode = 'keystone', string $customLogoData = ''): array {
    $cfAcc = trim((string)($cfg['cf_account_id'] ?? ''));
    $cfTok = trim((string)($cfg['cf_ai_token'] ?? ''));

    $imgBytes = null;
    $ext = 'jpg';
    $modelLabel = '';

    if ($cfAcc !== '' && $cfTok !== '') {
        $ch = curl_init("https://api.cloudflare.com/client/v4/accounts/{$cfAcc}/ai/run/@cf/black-forest-labs/flux-1-schnell");
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $cfTok,
            'Content-Type: application/json',
        ]);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['prompt' => $prompt, 'steps' => 4]));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 35);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code === 200 && $resp) {
            $j = json_decode($resp, true);
            if (!empty($j['result']['image'])) {
                $imgBytes = base64_decode((string)$j['result']['image']);
                $modelLabel = 'Cloudflare FLUX.1 Schnell';
            }
        }
    }

    if (!$imgBytes && !empty($cfg['google_ai_api_key'])) {
        $gKey = trim((string)$cfg['google_ai_api_key']);
        $ch = curl_init("https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash-image:generateContent?key={$gKey}");
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['contents' => [['parts' => [['text' => $prompt]]]]]));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 35);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code === 200 && $resp) {
            $j = json_decode($resp, true);
            foreach (($j['candidates'][0]['content']['parts'] ?? []) as $p) {
                $b64 = $p['inlineData']['data'] ?? ($p['inline_data']['data'] ?? null);
                if ($b64) {
                    $imgBytes = base64_decode((string)$b64);
                    $ext = 'png';
                    $modelLabel = 'Google Gemini Flash Image';
                    break;
                }
            }
        }
    }

    if (!$imgBytes) {
        return ['success' => false, 'error' => 'Configure Cloudflare Workers AI o Google AI Studio en Canales & SSO para generar banners.'];
    }

    if ($logoMode !== 'none' && function_exists('imagecreatefromstring')) {
        $logoBytes = null;
        if ($logoMode === 'custom' && preg_match('/^data:image\/(?:png|jpeg|jpg|webp);base64,(.+)$/i', $customLogoData, $m)) {
            $logoBytes = base64_decode($m[1]);
        } elseif ($logoMode === 'keystone') {
            $defaultLogo = __DIR__ . '/../../logo-keystone-white.png';
            if (is_file($defaultLogo)) {
                $logoBytes = file_get_contents($defaultLogo);
            }
        }
        if ($logoBytes) {
            $baseImg = @imagecreatefromstring($imgBytes);
            $logoImg = @imagecreatefromstring($logoBytes);
            if ($baseImg && $logoImg) {
                $bw = imagesx($baseImg);
                $bh = imagesy($baseImg);
                $lw = imagesx($logoImg);
                $lh = imagesy($logoImg);
                if ($bw > 0 && $lw > 0 && $lh > 0) {
                    $targetW = (int)round($bw * 0.24);
                    $targetH = (int)round($targetW * ($lh / $lw));
                    $margin = (int)round($bw * 0.04);
                    $dstX = $bw - $targetW - $margin;
                    $dstY = $bh - $targetH - $margin;
                    imagealphablending($baseImg, true);
                    imagesavealpha($baseImg, true);
                    imagecopyresampled($baseImg, $logoImg, $dstX, $dstY, 0, 0, $targetW, $targetH, $lw, $lh);
                    ob_start();
                    if ($ext === 'png') {
                        imagepng($baseImg);
                    } else {
                        imagejpeg($baseImg, null, 92);
                    }
                    $composited = ob_get_clean();
                    if ($composited) {
                        $imgBytes = $composited;
                    }
                }
                imagedestroy($logoImg);
                imagedestroy($baseImg);
            }
        }
    }

    $dir = AdminCore::getDataDir() . '/creatives';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    $filename = 'banner_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    file_put_contents($dir . '/' . $filename, $imgBytes);

    return [
        'success' => true,
        'filename' => $filename,
        'public_url' => '/api/admin/growth_inbox.php?public_banner=' . rawurlencode($filename),
        'model' => $modelLabel,
    ];
}

if ($method === 'GET') {
    $cfg = AdminCore::getNotificationSettings();
    $imapUser = trim((string)($cfg['smtp_user'] ?? 'contacto@keystoneadvisors.cl'));
    $imapHost = str_replace('smtp.', 'imap.', (string)($cfg['smtp_host'] ?? 'imap.titan.email'));

    $replies = $db->query("SELECT * FROM email_replies ORDER BY received_at DESC, id DESC LIMIT 60")->fetchAll();
    $campaigns = $db->query("SELECT * FROM growth_campaigns ORDER BY id DESC LIMIT 50")->fetchAll();
    $outbound = $db->query("SELECT * FROM outbound_dispatches ORDER BY id DESC LIMIT 80")->fetchAll();

    // Cartera completa (Solicitudes Inbound Web + 213 Ejecutivos Outbound B2B) lista para accionar desde Growth (SOL-0426)
    $prospects = $db->query("
        SELECT
            m.id, m.order_ref, COALESCE(m.contact_name, '') AS contact_name, m.email, m.domain,
            COALESCE(m.company, '') AS company, COALESCE(m.role_title, '') AS role_title,
            COALESCE(m.phone, '') AS phone, COALESCE(m.country, '') AS country,
            COALESCE(NULLIF(m.lead_origin, ''), 'INBOUND_WEB') AS lead_origin,
            m.pillar, m.service_name, m.status, m.notes, m.scan_summary, m.created_at,
            (SELECT b.score FROM bec_scans b WHERE LOWER(b.domain) = LOWER(m.domain) ORDER BY b.id DESC LIMIT 1) AS bec_score,
            (SELECT b.dmarc_label FROM bec_scans b WHERE LOWER(b.domain) = LOWER(m.domain) ORDER BY b.id DESC LIMIT 1) AS dmarc_label
        FROM micro_leads m
        ORDER BY
            CASE WHEN COALESCE(NULLIF(m.lead_origin, ''), 'INBOUND_WEB') = 'INBOUND_WEB' THEN 0 ELSE 1 END ASC,
            CASE WHEN COALESCE(m.status, 'NUEVO') = 'NUEVO' THEN 0 ELSE 1 END ASC,
            m.id DESC
        LIMIT 400
    ")->fetchAll();

    $knownMap = [
        'inmotion.com.do' => 'INMOTION',
        'falp.org' => 'FALP · Fundación Arturo López Pérez',
        'kvz.cl' => 'KUVAZ SOLUTIONS',
        'dercoparts.cl' => 'DERCO / DERCOPARTS',
        'bv.com.do' => 'BANCO VIMENCA',
        'bsc.com.do' => 'BANCO SANTA CRUZ',
    ];
    $slugToCorp = [];
    foreach ($prospects as $pr) {
        $pd = strtolower(trim((string)($pr['domain'] ?? '')));
        $pc = trim((string)($pr['company'] ?? ''));
        $pn = trim((string)($pr['contact_name'] ?? ''));
        $pe = strtolower(trim((string)($pr['email'] ?? '')));
        if ($pd !== '' && !AdminCore::isGenericEmailDomain($pd)) {
            if (!isset($knownMap[$pd])) {
                $knownMap[$pd] = $pc !== '' ? $pc : strtoupper($pd);
            }
            if ($pn !== '') {
                $ns = preg_replace('/[^a-z0-9]/', '', strtolower(@iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $pn) ?: $pn));
                if (strlen($ns) >= 5) $slugToCorp[$ns] = ['domain' => $pd, 'company' => $pc, 'contact_name' => $pn, 'phone' => (string)$pr['phone']];
            }
            if (strpos($pe, '@') !== false && strpos($pe, 'pendiente-correo-') !== 0) {
                $ls = preg_replace('/[^a-z0-9]/', '', explode('@', $pe)[0]);
                if (strlen($ls) >= 5 && !isset($slugToCorp[$ls])) {
                    $slugToCorp[$ls] = ['domain' => $pd, 'company' => $pc, 'contact_name' => $pn, 'phone' => (string)$pr['phone']];
                }
            }
        }
    }
    foreach ($prospects as &$pRef) {
        $pd = strtolower(trim((string)($pRef['domain'] ?? '')));
        if (!AdminCore::isGenericEmailDomain($pd)) {
            $pRef['suggested_corp_domain'] = $pd;
            continue;
        }
        $pe = strtolower(trim((string)($pRef['email'] ?? '')));
        $ls = strpos($pe, '@') !== false ? preg_replace('/[^a-z0-9]/', '', explode('@', $pe)[0]) : '';
        $ns = $pRef['contact_name'] !== '' ? preg_replace('/[^a-z0-9]/', '', strtolower(@iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $pRef['contact_name']) ?: $pRef['contact_name'])) : '';
        $hit = ($ns !== '' && isset($slugToCorp[$ns])) ? $slugToCorp[$ns] : (($ls !== '' && isset($slugToCorp[$ls])) ? $slugToCorp[$ls] : null);
        $pRef['suggested_corp_domain'] = $hit ? $hit['domain'] : '';
        if ($hit) {
            if ($pRef['contact_name'] === '' && $hit['contact_name'] !== '') $pRef['contact_name'] = $hit['contact_name'];
            if ($pRef['company'] === '' && $hit['company'] !== '') $pRef['company'] = $hit['company'];
            if ($pRef['phone'] === '' && $hit['phone'] !== '') $pRef['phone'] = $hit['phone'];
        }
    }
    unset($pRef);

    $knownDomainsOut = [];
    foreach ($knownMap as $dk => $cl) {
        $knownDomainsOut[] = ['domain' => $dk, 'company' => $cl];
    }

    $gclidLeads = $db->query("
        SELECT id, order_ref, email, company, domain, service_name, status, gclid, li_fat_id, utm_source, utm_campaign, created_at
        FROM micro_leads
        WHERE COALESCE(gclid, '') != '' OR COALESCE(li_fat_id, '') != '' OR COALESCE(utm_source, '') != ''
        ORDER BY id DESC
        LIMIT 50
    ")->fetchAll();

    AdminCore::jsonOk([
        'imap_supported' => function_exists('imap_open'),
        'imap_mailbox' => $imapUser,
        'imap_host' => $imapHost . ':993/SSL',
        'linkedin_configured' => !empty($cfg['linkedin_access_token']),
        'linkedin_org_urn' => (string)($cfg['linkedin_org_urn'] ?? ''),
        'google_ads' => [
            'customer_id' => (string)($cfg['google_ads_customer_id'] ?? '396-771-8344'),
            'account_name' => (string)($cfg['google_ads_account_name'] ?? 'Keystone Advisors'),
            'account_email' => (string)($cfg['google_ads_account_email'] ?? ''),
            'oauth_connected' => !empty($cfg['google_ads_refresh_token']),
            'developer_token_ready' => !empty($cfg['google_ads_developer_token']),
            'groq_ready' => !empty($cfg['groq_api_key']),
            'flux_ready' => !empty($cfg['cf_ai_token']),
        ],
        'replies' => $replies,
        'growth_campaigns' => $campaigns,
        'outbound_dispatches' => $outbound,
        'b2b_prospects' => $prospects,
        'known_domains' => $knownDomainsOut,
        'attributed_leads' => $gclidLeads,
    ]);
}

if ($method === 'POST') {
    $body = AdminCore::readJsonBody();
    $action = trim((string)($body['action'] ?? ''));

    // 1. Sincronización en vivo de respuestas entrantes IMAP (Titan Mail) + Cruce automático con Prospectos 213
    if ($action === 'sync_imap') {
        if (!function_exists('imap_open')) {
            AdminCore::jsonError('La extensión PHP IMAP no está activa en este worker.', 500);
        }
        $cfg = AdminCore::getNotificationSettings();
        $user = trim((string)($cfg['smtp_user'] ?? 'contacto@keystoneadvisors.cl'));
        $pass = (string)($cfg['smtp_pass'] ?? '');
        if ($pass === '') {
            AdminCore::jsonError('Configure primero la clave de casilla en Canales & SSO.', 422);
        }

        $imapHost = str_replace('smtp.', 'imap.', (string)($cfg['smtp_host'] ?? 'imap.titan.email'));
        $mbox = @imap_open("{{$imapHost}:993/imap/ssl}INBOX", $user, $pass, OP_READONLY, 1);
        if (!$mbox) {
            $err = imap_last_error() ?: 'Verifique credenciales';
            imap_errors();
            imap_alerts();
            AdminCore::jsonError('No fue posible abrir casilla IMAP: ' . $err, 500);
        }

        $check = imap_check($mbox);
        $total = (int)($check->Nmsgs ?? 0);
        if ($total === 0) {
            $purged = $db->exec("DELETE FROM email_replies");
            @imap_close($mbox);
            AdminCore::logAudit($currentUser['username'], 'IMAP_SYNC_EMPTY', $user, 'Casilla vacía; bandeja espejo limpiada');
            AdminCore::jsonOk([
                'new_count' => 0,
                'message' => "La casilla {$user} está vacía. Se limpiaron {$purged} registros locales.",
            ]);
        }

        $start = max(1, $total - 49);
        $added = 0;
        $serverMessageIds = [];

        $ins = $db->prepare("
            INSERT OR IGNORE INTO email_replies (message_id, sender_name, sender_email, subject, snippet, linked_lead_ref, received_at)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        for ($i = $total; $i >= $start; $i--) {
            $hdr = @imap_headerinfo($mbox, $i);
            if (!$hdr) continue;
            $fromObj = $hdr->from[0] ?? null;
            $senderEmail = strtolower(trim(($fromObj->mailbox ?? '') . '@' . ($fromObj->host ?? '')));
            if ($senderEmail === '' || $senderEmail === strtolower($user) || strpos($senderEmail, 'mailer-daemon') !== false) {
                continue;
            }
            $msgId = trim((string)($hdr->message_id ?? md5($senderEmail . ($hdr->date ?? '') . $i)));
            $serverMessageIds[] = $msgId;
            $senderName = isset($fromObj->personal) ? imap_utf8((string)$fromObj->personal) : $senderEmail;
            $subj = isset($hdr->subject) ? imap_utf8((string)$hdr->subject) : '(Sin asunto)';
            $dateStr = date('Y-m-d H:i:s', strtotime((string)($hdr->date ?? 'now')));

            $rawBody = @imap_fetchbody($mbox, $i, '1');
            $cleanText = trim(preg_replace('/\s+/', ' ', strip_tags(quoted_printable_decode((string)$rawBody))));
            $snippet = mb_substr($cleanText, 0, 220);

            $lStmt = $db->prepare("SELECT id, order_ref, status FROM micro_leads WHERE LOWER(email) = ? ORDER BY id DESC LIMIT 1");
            $lStmt->execute([$senderEmail]);
            $leadMatch = $lStmt->fetch();
            $leadRef = $leadMatch ? (string)$leadMatch['order_ref'] : '';

            $ins->execute([$msgId, $senderName, $senderEmail, $subj, $snippet, $leadRef, $dateStr]);
            if ($ins->rowCount() > 0) {
                $added++;
                if ($leadMatch && in_array($leadMatch['status'], ['NUEVO', 'DIAGNOSTICO_ENVIADO'], true)) {
                    $db->prepare("UPDATE micro_leads SET status = 'REUNION_EJECUTIVA', updated_at = CURRENT_TIMESTAMP WHERE id = ?")
                       ->execute([(int)$leadMatch['id']]);
                }
            }
        }

        if (!empty($serverMessageIds)) {
            $placeholders = implode(',', array_fill(0, count($serverMessageIds), '?'));
            $purgeStmt = $db->prepare("DELETE FROM email_replies WHERE message_id NOT IN ({$placeholders})");
            $purgeStmt->execute($serverMessageIds);
        } else {
            $db->exec("DELETE FROM email_replies");
        }

        @imap_close($mbox);
        imap_errors();
        imap_alerts();

        AdminCore::logAudit($currentUser['username'], 'IMAP_SYNC', $user, "Nuevas respuestas: {$added}");
        AdminCore::jsonOk([
            'new_count' => $added,
            'message' => "Casilla {$user} sincronizada ({$added} nuevos correos; respuestas cruzadas con Pipeline).",
        ]);
    }

    if ($action === 'clear_imap_replies') {
        $deleted = (int)$db->exec("DELETE FROM email_replies");
        AdminCore::logAudit($currentUser['username'], 'IMAP_CLEAR', 'email_replies', "Registros limpiados: {$deleted}");
        AdminCore::jsonOk([
            'deleted' => $deleted,
            'message' => "Bandeja sincronizada limpiada ({$deleted} correos removidos de la vista local).",
        ]);
    }

    // 2. Generador Multicanal IA: Google Ads Search RSA + Keywords + Negativas + LinkedIn Empresa/Fundador + Banner FLUX.1
    if ($action === 'create_growth_campaign') {
        $name = trim((string)($body['campaign_name'] ?? ''));
        $channel = strtoupper(trim((string)($body['channel'] ?? 'OMNICHANNEL')));
        $pillar = trim((string)($body['pillar_focus'] ?? 'Salesforce FSC'));
        $audience = trim((string)($body['target_audience'] ?? 'CIOs, CTOs, CISOs y Gerentes de Finanzas'));
        $budget = (float)($body['budget_usd'] ?? 300);
        $landingUrl = trim((string)($body['landing_url'] ?? 'https://keystoneadvisors.cl/salesforce-fsc/'));
        $withBanner = !empty($body['generate_banner']);

        if ($name === '') {
            AdminCore::jsonError('Indique el nombre u objetivo comercial de la campaña.', 422);
        }

        $cfg = AdminCore::getNotificationSettings();
        $pack = ksGenerateOmnichannelPack($cfg, $name, $pillar, $audience, $landingUrl);

        $slugCamp = preg_replace('/[^a-z0-9_-]/i', '_', strtolower($name));
        $sep = (strpos($landingUrl, '?') !== false) ? '&' : '?';
        $utmSrc = ($channel === 'GOOGLE_ADS') ? 'google_ads' : 'linkedin';
        $utmMed = ($channel === 'GOOGLE_ADS') ? 'cpc' : 'organic_social';
        $utmUrl = $landingUrl . $sep . "utm_source={$utmSrc}&utm_medium={$utmMed}&utm_campaign={$slugCamp}";

        $bannerFilename = '';
        if ($withBanner) {
            $bRes = ksGenerateCreativeBanner($cfg, $pack['banner_prompt']);
            if (!empty($bRes['success'])) {
                $bannerFilename = (string)$bRes['filename'];
            }
        }

        $insG = $db->prepare("
            INSERT INTO growth_campaigns (
                campaign_name, channel, pillar_focus, target_audience,
                ai_copy_headline, ai_copy_body, budget_usd, status,
                landing_url, utm_url, google_headlines_json, google_descriptions_json,
                google_keywords_json, google_negatives_json, google_sitelinks_json,
                founder_linkedin_copy, video_script_json, banner_filename
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, 'READY', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $insG->execute([
            $name,
            $channel,
            $pillar,
            $audience,
            $pack['linkedin_headline'],
            $pack['linkedin_company_post'],
            $budget,
            $landingUrl,
            $utmUrl,
            json_encode($pack['headlines'], JSON_UNESCAPED_UNICODE),
            json_encode($pack['descriptions'], JSON_UNESCAPED_UNICODE),
            json_encode($pack['keywords'], JSON_UNESCAPED_UNICODE),
            json_encode($pack['negatives'], JSON_UNESCAPED_UNICODE),
            json_encode($pack['sitelinks'], JSON_UNESCAPED_UNICODE),
            $pack['founder_linkedin_post'],
            $pack['youtube_script'],
            $bannerFilename,
        ]);

        AdminCore::logAudit($currentUser['username'], 'GROWTH_OMNI_CREATE', $name, "{$channel} · {$pack['provider']}");
        AdminCore::jsonOk([
            'campaign_id' => (int)$db->lastInsertId(),
            'provider' => $pack['provider'],
            'banner_generated' => $bannerFilename !== '',
            'message' => "Campaña omnicanal generada con {$pack['provider']} (RSA Google Ads + Keywords + Negativas + LinkedIn Empresa/Fundador).",
        ]);
    }

    // 2B. Generar / Regenerar Banner Visual IA (FLUX.1 / Gemini) para una campaña existente
    if ($action === 'generate_campaign_banner') {
        $id = (int)($body['id'] ?? 0);
        $customStyle = trim((string)($body['style_hint'] ?? ''));
        $cStmt = $db->prepare("SELECT * FROM growth_campaigns WHERE id = ? LIMIT 1");
        $cStmt->execute([$id]);
        $camp = $cStmt->fetch();
        if (!$camp) {
            AdminCore::jsonError('Campaña no encontrada.', 404);
        }

        $cfg = AdminCore::getNotificationSettings();
        $prompt = "High-end 3D corporate enterprise technology illustration for {$camp['pillar_focus']}: {$camp['campaign_name']}. "
            . "Deep sapphire obsidian #0A0E15 background, glowing cyan #00F0FF and violet #8B5CF6 interconnected cloud nodes, isometric data architecture, photorealistic 8k render, zero text, zero letters. "
            . $customStyle;

        $logoMode = trim((string)($body['logo_mode'] ?? 'keystone'));
        $customLogoData = trim((string)($body['custom_logo_data'] ?? ''));
        $res = ksGenerateCreativeBanner($cfg, $prompt, $logoMode, $customLogoData);
        if (empty($res['success'])) {
            AdminCore::jsonError($res['error'] ?? 'Error generando banner.', 422);
        }

        $db->prepare("UPDATE growth_campaigns SET banner_filename = ? WHERE id = ?")->execute([$res['filename'], $id]);
        AdminCore::logAudit($currentUser['username'], 'GROWTH_BANNER_GEN', (string)$id, $res['model']);
        AdminCore::jsonOk([
            'banner_filename' => $res['filename'],
            'public_url' => $res['public_url'],
            'message' => "Banner 1024x1024 generado con {$res['model']}.",
        ]);
    }

    // 2C. Sincronización en Vivo con Google Ads REST API v18 (Métricas + Estado OAuth)
    if ($action === 'sync_google_ads_live') {
        $cfg = AdminCore::getNotificationSettings();
        $tokRes = ksRefreshGoogleAdsToken($cfg);
        if (!$tokRes['success']) {
            AdminCore::jsonError($tokRes['error'], 422);
        }

        $custRaw = trim((string)($cfg['google_ads_customer_id'] ?? '396-771-8344'));
        $custId = preg_replace('/[^0-9]/', '', $custRaw);
        $devToken = trim((string)($cfg['google_ads_developer_token'] ?? ''));
        $loginCust = preg_replace('/[^0-9]/', '', (string)($cfg['google_ads_login_customer_id'] ?? ''));

        if ($devToken === '') {
            AdminCore::jsonOk([
                'oauth_valid' => true,
                'api_mode' => 'EDITOR_CSV_MODE',
                'live_campaigns' => [],
                'message' => "OAuth de cuenta {$custRaw} validado y activo en vivo. Para lectura directa REST agregue su Developer Token en Canales & SSO, o descargue en 1 clic el CSV oficial para Google Ads Editor.",
            ]);
        }

        $headers = [
            'Authorization: Bearer ' . $tokRes['access_token'],
            'developer-token: ' . $devToken,
            'Content-Type: application/json',
        ];
        if ($loginCust !== '') {
            $headers[] = 'login-customer-id: ' . $loginCust;
        }

        $gaql = "SELECT campaign.id, campaign.name, campaign.status, campaign.advertising_channel_type, "
            . "metrics.impressions, metrics.clicks, metrics.ctr, metrics.cost_micros, metrics.conversions "
            . "FROM campaign WHERE campaign.status != 'REMOVED' ORDER BY campaign.id DESC LIMIT 25";

        $ch = curl_init("https://googleads.googleapis.com/v18/customers/{$custId}/googleAds:searchStream");
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['query' => $gaql]));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 14);
        $resp = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            $errSnippet = mb_substr(trim((string)$resp), 0, 220);
            AdminCore::jsonOk([
                'oauth_valid' => true,
                'api_mode' => 'DEV_TOKEN_RESTRICTED',
                'live_campaigns' => [],
                'message' => "OAuth activo en {$custRaw}, pero Google Ads API respondió HTTP {$httpCode} (verifique nivel Basic Access del Developer Token). Use el botón Exportar CSV Google Ads Editor mientras Google aprueba el token. Detalle: {$errSnippet}",
            ]);
        }

        $batches = json_decode((string)$resp, true) ?: [];
        $liveList = [];
        foreach ($batches as $batch) {
            foreach (($batch['results'] ?? []) as $r) {
                $c = $r['campaign'] ?? [];
                $m = $r['metrics'] ?? [];
                $liveList[] = [
                    'id' => (string)($c['id'] ?? ''),
                    'name' => (string)($c['name'] ?? ''),
                    'status' => (string)($c['status'] ?? ''),
                    'channel' => (string)($c['advertisingChannelType'] ?? 'SEARCH'),
                    'impressions' => (int)($m['impressions'] ?? 0),
                    'clicks' => (int)($m['clicks'] ?? 0),
                    'ctr_pct' => round(((float)($m['ctr'] ?? 0)) * 100, 2),
                    'cost_amount' => round(((float)($m['costMicros'] ?? 0)) / 1000000, 2),
                    'conversions' => (float)($m['conversions'] ?? 0),
                ];
            }
        }

        AdminCore::logAudit($currentUser['username'], 'GOOGLE_ADS_SYNC_OK', $custRaw, 'Campañas leídas: ' . count($liveList));
        AdminCore::jsonOk([
            'oauth_valid' => true,
            'api_mode' => 'LIVE_REST_V18',
            'live_campaigns' => $liveList,
            'message' => 'Sincronización en vivo con Google Ads API v18 completada (' . count($liveList) . ' campañas en cuenta ' . $custRaw . ').',
        ]);
    }

    // 2D. Enviar Borrador Seguro (PAUSED) a Google Ads vía API REST v18
    if ($action === 'push_google_ads_draft') {
        $id = (int)($body['id'] ?? 0);
        $cStmt = $db->prepare("SELECT * FROM growth_campaigns WHERE id = ? LIMIT 1");
        $cStmt->execute([$id]);
        $camp = $cStmt->fetch();
        if (!$camp) {
            AdminCore::jsonError('Campaña no encontrada.', 404);
        }

        $cfg = AdminCore::getNotificationSettings();
        $devToken = trim((string)($cfg['google_ads_developer_token'] ?? ''));
        if ($devToken === '') {
            AdminCore::jsonError('Falta el Developer Token en Canales & SSO para mutación directa vía API. Descargue el CSV Google Ads Editor en 1 clic para importarla ahora mismo.', 422);
        }

        $tokRes = ksRefreshGoogleAdsToken($cfg);
        if (!$tokRes['success']) {
            AdminCore::jsonError($tokRes['error'], 422);
        }

        $custId = preg_replace('/[^0-9]/', '', (string)($cfg['google_ads_customer_id'] ?? '396-771-8344'));
        $loginCust = preg_replace('/[^0-9]/', '', (string)($cfg['google_ads_login_customer_id'] ?? ''));
        $headers = [
            'Authorization: Bearer ' . $tokRes['access_token'],
            'developer-token: ' . $devToken,
            'Content-Type: application/json',
        ];
        if ($loginCust !== '') {
            $headers[] = 'login-customer-id: ' . $loginCust;
        }

        $dailyMicros = (int)max(5, round(((float)($camp['budget_usd'] ?: 300)) / 30)) * 1000000;
        $budgetPayload = [
            'operations' => [[
                'create' => [
                    'name' => 'Presupuesto ' . $camp['campaign_name'] . ' ' . date('Ymd_His'),
                    'amountMicros' => (string)$dailyMicros,
                    'deliveryMethod' => 'STANDARD',
                ],
            ]],
        ];

        $chB = curl_init("https://googleads.googleapis.com/v18/customers/{$custId}/campaignBudgets:mutate");
        curl_setopt($chB, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($chB, CURLOPT_POST, true);
        curl_setopt($chB, CURLOPT_POSTFIELDS, json_encode($budgetPayload));
        curl_setopt($chB, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($chB, CURLOPT_TIMEOUT, 14);
        $bResp = curl_exec($chB);
        $bCode = (int)curl_getinfo($chB, CURLINFO_HTTP_CODE);
        curl_close($chB);

        $bJson = $bResp ? json_decode($bResp, true) : [];
        $budgetResName = $bJson['results'][0]['resourceName'] ?? '';
        if ($bCode !== 200 || $budgetResName === '') {
            AdminCore::jsonError('Google Ads API rechazó crear presupuesto (HTTP ' . $bCode . '): verifique permisos Basic Access del Developer Token o use Exportar CSV Google Ads Editor.', 422);
        }

        $campPayload = [
            'operations' => [[
                'create' => [
                    'name' => $camp['campaign_name'] . ' [Keystone Console]',
                    'advertisingChannelType' => 'SEARCH',
                    'status' => 'PAUSED',
                    'campaignBudget' => $budgetResName,
                    'networkSettings' => [
                        'targetGoogleSearch' => true,
                        'targetSearchNetwork' => true,
                        'targetContentNetwork' => false,
                    ],
                    'manualCpc' => new stdClass(),
                ],
            ]],
        ];

        $chC = curl_init("https://googleads.googleapis.com/v18/customers/{$custId}/campaigns:mutate");
        curl_setopt($chC, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($chC, CURLOPT_POST, true);
        curl_setopt($chC, CURLOPT_POSTFIELDS, json_encode($campPayload));
        curl_setopt($chC, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($chC, CURLOPT_TIMEOUT, 14);
        $cResp = curl_exec($chC);
        $cCode = (int)curl_getinfo($chC, CURLINFO_HTTP_CODE);
        curl_close($chC);

        $cJson = $cResp ? json_decode($cResp, true) : [];
        $campResName = $cJson['results'][0]['resourceName'] ?? '';
        if ($cCode !== 200 || $campResName === '') {
            AdminCore::jsonError('Presupuesto creado, pero falló alta de campaña Search (HTTP ' . $cCode . ').', 422);
        }

        $db->prepare("UPDATE growth_campaigns SET status = 'GADS_PAUSED_DRAFT', external_campaign_id = ? WHERE id = ?")
           ->execute([$campResName, $id]);

        AdminCore::logAudit($currentUser['username'], 'GOOGLE_ADS_DRAFT_CREATED', (string)$id, $campResName);
        AdminCore::jsonOk([
            'resource_name' => $campResName,
            'message' => "Campaña creada en Google Ads ({$custId}) en estado PAUSED (Borrador seguro): {$campResName}.",
        ]);
    }

    // 3. Publicación Directa vía API Oficial de LinkedIn REST v202610
    if ($action === 'publish_linkedin') {
        $id = (int)($body['id'] ?? 0);
        $targetMode = strtolower(trim((string)($body['target_mode'] ?? 'org'))); // 'org' o 'founder'
        $cStmt = $db->prepare("SELECT * FROM growth_campaigns WHERE id = ? LIMIT 1");
        $cStmt->execute([$id]);
        $camp = $cStmt->fetch();
        if (!$camp) {
            AdminCore::jsonError('Campaña no encontrada.', 404);
        }

        $cfg = AdminCore::getNotificationSettings();
        $liToken = trim((string)($cfg['linkedin_access_token'] ?? ''));
        $orgUrn = trim((string)($cfg['linkedin_org_urn'] ?? ''));

        if ($liToken === '') {
            $db->prepare("UPDATE growth_campaigns SET status = 'APPROVED' WHERE id = ?")->execute([$id]);
            AdminCore::jsonOk([
                'published_live' => false,
                'message' => 'Pieza marcada como Aprobada. Verifique su Access Token OAuth de LinkedIn en Canales & SSO.',
            ]);
        }

        $candidateUrns = [];
        if ($targetMode === 'org' && $orgUrn !== '') {
            $candidateUrns[] = strpos($orgUrn, 'urn:li:') === 0 ? $orgUrn : ('urn:li:organization:' . preg_replace('/[^0-9]/', '', $orgUrn));
        }

        $chMe = curl_init('https://api.linkedin.com/v2/userinfo');
        curl_setopt($chMe, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $liToken]);
        curl_setopt($chMe, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($chMe, CURLOPT_TIMEOUT, 8);
        $meRes = curl_exec($chMe);
        $meCode = (int)curl_getinfo($chMe, CURLINFO_HTTP_CODE);
        curl_close($chMe);
        if ($meCode === 200 && $meRes) {
            $meJson = json_decode($meRes, true);
            if (!empty($meJson['sub'])) {
                $mUrn = 'urn:li:person:' . $meJson['sub'];
                if ($targetMode === 'founder') {
                    array_unshift($candidateUrns, $mUrn);
                } elseif ($targetMode !== 'company' && !in_array($mUrn, $candidateUrns, true)) {
                    $candidateUrns[] = $mUrn;
                }
            }
        }

        if (empty($candidateUrns)) {
            AdminCore::jsonError('El Access Token de LinkedIn expiró o no retornó un URN válido en /v2/userinfo.', 422);
        }

        $fullCommentary = ($targetMode === 'founder' && !empty($camp['founder_linkedin_copy']))
            ? (string)$camp['founder_linkedin_copy']
            : ($camp['ai_copy_headline'] . "\n\n" . $camp['ai_copy_body']);
        $articleUrl = !empty($camp['utm_url']) ? (string)$camp['utm_url'] : 'https://keystoneadvisors.cl';
        $lastErr = '';

        foreach ($candidateUrns as $authorUrn) {
            $contentBlock = [
                'article' => [
                    'source' => $articleUrl,
                    'title' => $camp['campaign_name'] . ' | Keystone Advisors Global',
                ],
            ];

            if (!empty($camp['banner_filename'])) {
                $bannerPath = AdminCore::getDataDir() . '/creatives/' . basename((string)$camp['banner_filename']);
                if (is_file($bannerPath)) {
                    $chInit = curl_init('https://api.linkedin.com/rest/images?action=initializeUpload');
                    curl_setopt($chInit, CURLOPT_HTTPHEADER, [
                        'Authorization: Bearer ' . $liToken,
                        'Content-Type: application/json',
                        'LinkedIn-Version: 202610',
                        'X-Restli-Protocol-Version: 2.0.0',
                    ]);
                    curl_setopt($chInit, CURLOPT_POST, true);
                    curl_setopt($chInit, CURLOPT_POSTFIELDS, json_encode([
                        'initializeUploadRequest' => ['owner' => $authorUrn],
                    ]));
                    curl_setopt($chInit, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($chInit, CURLOPT_TIMEOUT, 15);
                    $initResp = curl_exec($chInit);
                    $initCode = (int)curl_getinfo($chInit, CURLINFO_HTTP_CODE);
                    curl_close($chInit);

                    if ($initCode === 200 && $initResp) {
                        $initJson = json_decode($initResp, true);
                        $uploadUrl = $initJson['value']['uploadUrl'] ?? '';
                        $imageUrn = $initJson['value']['image'] ?? '';
                        if ($uploadUrl !== '' && $imageUrn !== '') {
                            $imgBytes = file_get_contents($bannerPath);
                            $chPut = curl_init($uploadUrl);
                            curl_setopt($chPut, CURLOPT_CUSTOMREQUEST, 'PUT');
                            curl_setopt($chPut, CURLOPT_HTTPHEADER, [
                                'Authorization: Bearer ' . $liToken,
                                'Content-Type: application/octet-stream',
                            ]);
                            curl_setopt($chPut, CURLOPT_POSTFIELDS, $imgBytes);
                            curl_setopt($chPut, CURLOPT_RETURNTRANSFER, true);
                            curl_setopt($chPut, CURLOPT_TIMEOUT, 25);
                            curl_exec($chPut);
                            $putCode = (int)curl_getinfo($chPut, CURLINFO_HTTP_CODE);
                            curl_close($chPut);
                            if ($putCode >= 200 && $putCode < 300) {
                                $contentBlock = [
                                    'media' => [
                                        'id' => $imageUrn,
                                    ],
                                ];
                            }
                        }
                    }
                }
            }

            $payload = [
                'author' => $authorUrn,
                'commentary' => $fullCommentary,
                'visibility' => 'PUBLIC',
                'distribution' => [
                    'feedDistribution' => 'MAIN_FEED',
                    'targetEntities' => [],
                    'thirdPartyDistributionChannels' => [],
                ],
                'content' => $contentBlock,
                'lifecycleState' => 'PUBLISHED',
                'isReshareDisabledByAuthor' => false,
            ];

            $chPost = curl_init('https://api.linkedin.com/rest/posts');
            curl_setopt($chPost, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $liToken,
                'Content-Type: application/json',
                'LinkedIn-Version: 202610',
                'X-Restli-Protocol-Version: 2.0.0',
            ]);
            curl_setopt($chPost, CURLOPT_POST, true);
            curl_setopt($chPost, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($chPost, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($chPost, CURLOPT_HEADER, true);
            curl_setopt($chPost, CURLOPT_TIMEOUT, 12);

            $resp = curl_exec($chPost);
            $httpCode = (int)curl_getinfo($chPost, CURLINFO_HTTP_CODE);
            $hdrSize = (int)curl_getinfo($chPost, CURLINFO_HEADER_SIZE);
            $hdrStr = substr((string)$resp, 0, $hdrSize);
            $bodyStr = substr((string)$resp, $hdrSize);
            curl_close($chPost);

            if ($httpCode === 201) {
                $postUrn = '';
                if (preg_match('/x-restli-id:\s*([^\r\n]+)/i', $hdrStr, $m)) {
                    $postUrn = trim($m[1]);
                }
                $feedUrl = $postUrn !== '' ? ('https://www.linkedin.com/feed/update/' . rawurlencode($postUrn) . '/') : 'https://www.linkedin.com/';
                $db->prepare("UPDATE growth_campaigns SET status = 'PUBLISHED', published_url = ? WHERE id = ?")->execute([$feedUrl, $id]);
                AdminCore::logAudit($currentUser['username'], 'LINKEDIN_API_PUBLISHED', (string)$id, "URN: {$postUrn} ({$authorUrn})");
                AdminCore::jsonOk([
                    'published_live' => true,
                    'post_urn' => $postUrn,
                    'published_url' => $feedUrl,
                    'message' => "Publicado en vivo en LinkedIn ({$authorUrn}).",
                ]);
            }
            $lastErr = "HTTP {$httpCode}: " . substr($bodyStr, 0, 180);
        }

        AdminCore::jsonError('LinkedIn API rechazó la publicación: ' . $lastErr, 502);
    }

    // 4A. Caballo de Troya DNS Pasivo ($0 Pauta): Auditar dominio de un prospecto de la cartera 213 y armar mensaje a medida
    if ($action === 'scan_prospect_domain') {
        $leadId = (int)($body['lead_id'] ?? 0);
        $domainInput = strtolower(trim((string)($body['domain'] ?? '')));

        $leadRow = null;
        if ($leadId > 0) {
            $st = $db->prepare("SELECT * FROM micro_leads WHERE id = ? LIMIT 1");
            $st->execute([$leadId]);
            $leadRow = $st->fetch();
            if ($leadRow && $domainInput === '') {
                $domainInput = strtolower(trim((string)$leadRow['domain']));
            }
        }

        if ($domainInput === '') {
            AdminCore::jsonError('Dominio corporativo requerido.', 422);
        }

        try {
            $scan = AdminCore::runPassiveDomainCheck($domainInput);
        } catch (InvalidArgumentException $e) {
            AdminCore::jsonError('Dominio inválido: ' . $domainInput, 422);
        }

        $scanRef = 'BEC-' . strtoupper(substr(md5(uniqid((string)mt_rand(), true)), 0, 7));
        $db->prepare("
            INSERT INTO bec_scans (scan_ref, domain, email, score, risk_level, dmarc_label, spf_status, mx_status, tls_status, ip_address)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ")->execute([
            $scanRef,
            $scan['domain'],
            $leadRow['email'] ?? '',
            $scan['score'],
            $scan['risk_level'],
            $scan['dmarc'],
            $scan['spf'],
            $scan['mx'],
            $scan['https_hsts'],
            AdminCore::anonymizeIp(),
        ]);

        $summaryLabel = "Score {$scan['score']}/100 · DMARC: {$scan['dmarc']}";
        if ($leadRow) {
            $db->prepare("UPDATE micro_leads SET scan_summary = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?")
               ->execute([$summaryLabel, (int)$leadRow['id']]);
        }

        $firstName = $leadRow && !empty($leadRow['contact_name'])
            ? explode(' ', trim((string)$leadRow['contact_name']))[0]
            : 'Estimado(a)';
        $companyLabel = $leadRow && !empty($leadRow['company']) ? (string)$leadRow['company'] : $scan['domain'];
        $serviceFocus = $leadRow && !empty($leadRow['service_name']) ? (string)$leadRow['service_name'] : 'Arquitectura & Ciberseguridad';

        // Regla Anti-Colisión para Clientes Activos (@bv.com.do — SOL-0419): jamás ofrecer Salesforce FSC donde ya somos implementadores
        if (strtolower($scan['domain']) === 'bv.com.do' || stripos($companyLabel, 'vimenca') !== false) {
            $suggestedSubject = "{$companyLabel} · Práctica complementaria Keystone: DeepShield Anti-Vishing IA & KeyHub Enterprise";
            $suggestedBody = "Hola {$firstName},\n\n"
                . "Aprovechando el trabajo conjunto que ya venimos desarrollando en el banco, revisamos también de forma pasiva la postura pública de {$scan['domain']} ({$scan['score']}/100 · {$scan['dmarc']}) y quería compartirte nuestras dos líneas complementarias fuera del frente CRM:\n\n"
                . "1) Suite DeepShield: Simulaciones de Red Teaming frente a clonación de voz con IA (Vishing) y custodia criptográfica fuera de banda (OOB) para operaciones críticas.\n"
                . "2) KeyHub Enterprise & Squads IA: Nuestra plataforma de gobierno GitFlow + Code Graph (-97% tokens) y células híbridas para otros sistemas core del banco.\n\n"
                . "¿Te parece si lo revisamos 15 minutos esta semana?";
        } elseif ((int)$scan['score'] < 85) {
            $suggestedSubject = "{$companyLabel} | Hallazgo de exposición pasiva en {$scan['domain']} ({$scan['score']}/100)";
            $suggestedBody = "Hola {$firstName},\n\n"
                . "Junto con saludarte, en el marco de nuestro radar preventivo para {$serviceFocus}, verificamos de forma 100% pasiva los registros públicos de {$scan['domain']} y notamos una brecha relevante ante suplantación ejecutiva (BEC):\n\n"
                . "• Postura actual: {$scan['score']}/100 ({$scan['risk_level']})\n"
                . "• Política DMARC: {$scan['dmarc']}\n"
                . "• Registro SPF: {$scan['spf']}\n\n"
                . "Cuando DMARC no está en bloqueo criptográfico (p=reject), terceros pueden enviar instrucciones de pago o correos usando el dominio exacto de {$companyLabel}.\n\n"
                . "Dejé habilitado el diagnóstico técnico de tu dominio en nuestro Trust Center para que tu equipo pueda revisarlo sin costo. Si te hace sentido, conversemos 15 minutos esta semana sobre cómo cerrarlo en 7 días y apoyar sus iniciativas de {$serviceFocus}.";
        } else {
            $suggestedSubject = "{$companyLabel} | Arquitectura {$serviceFocus} & Gobierno IA en Banca/Corporativos";
            $suggestedBody = "Hola {$firstName},\n\n"
                . "Felicitaciones a tu equipo: revisamos pasivamente {$scan['domain']} y mantienen una postura perimetral sólida ({$scan['score']}/100 · {$scan['dmarc']}).\n\n"
                . "Te escribo directamente porque en Keystone Advisors estamos apoyando a líderes de {$companyLabel} y la región en {$serviceFocus}, combinando arquitectos senior con escuadrones de IA gobernados (reduciendo tiempos de entrega en más de 60% con trazabilidad completa).\n\n"
                . "¿Tienes 15 minutos este jueves o viernes para compartirte dos casos concretos aplicables a su roadmap?";
        }

        AdminCore::jsonOk([
            'scan' => $scan,
            'scan_summary' => $summaryLabel,
            'suggested_subject' => $suggestedSubject,
            'suggested_body' => $suggestedBody,
            'message' => "Diagnóstico pasivo completado para {$scan['domain']}: {$summaryLabel}.",
        ]);
    }

    // 4B. Despacho Outbound B2B Personalizado con Telemetría (/api/track.php) + Actualización Automática de Cartera 213
    if ($action === 'send_outbound_b2b') {
        $campId = (int)($body['campaign_id'] ?? 0);
        $leadId = (int)($body['lead_id'] ?? 0);
        $toEmail = strtolower(trim((string)($body['recipient_email'] ?? '')));
        $toName = trim((string)($body['recipient_name'] ?? 'Ejecutivo'));
        $customSubject = trim((string)($body['custom_subject'] ?? ''));
        $customBody = trim((string)($body['custom_body'] ?? ''));

        if ($leadId > 0 && $toEmail === '') {
            $lSt = $db->prepare("SELECT * FROM micro_leads WHERE id = ? LIMIT 1");
            $lSt->execute([$leadId]);
            $lRow = $lSt->fetch();
            if ($lRow) {
                $toEmail = strtolower(trim((string)$lRow['email']));
                $toName = trim((string)($lRow['contact_name'] ?: $toName));
            }
        }

        if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            AdminCore::jsonError('Indique un correo corporativo válido para el despacho outbound.', 422);
        }

        $subj = $customSubject;
        $rawBodyText = $customBody;

        if ($subj === '' || $rawBodyText === '') {
            $cStmt = $db->prepare("SELECT * FROM growth_campaigns WHERE id = ? LIMIT 1");
            $cStmt->execute([$campId]);
            $camp = $cStmt->fetch();
            if (!$camp) {
                AdminCore::jsonError('Seleccione una campaña o redacte asunto y mensaje personalizado.', 422);
            }
            if ($subj === '') {
                $subj = 'Keystone Advisors | ' . $camp['ai_copy_headline'];
            }
            if ($rawBodyText === '') {
                $rawBodyText = "Hola {$toName},\n\n" . (string)$camp['ai_copy_body'];
            }
        }

        $emailDomain = strtolower(substr(strrchr($toEmail, '@'), 1));
        $attachBecPdf = !empty($body['attach_bec_pdf']);
        $becDomainRaw = strtolower(trim((string)($body['bec_domain'] ?? '')));
        $becDomainRaw = preg_replace('/^https?:\/\/(www\.)?/i', '', $becDomainRaw);
        $becDomainRaw = trim(explode('/', $becDomainRaw)[0]);
        if ($becDomainRaw === '' && !AdminCore::isGenericEmailDomain($emailDomain)) {
            $becDomainRaw = $emailDomain;
        }

        $pdfBytes = null;
        $pdfFilename = 'Dosier_Keystone.pdf';
        $attachedScanNote = '';

        if ($attachBecPdf) {
            if ($becDomainRaw === '' || AdminCore::isGenericEmailDomain($becDomainRaw)) {
                AdminCore::jsonError('Para adjuntar el Dosier PDF BEC indique un dominio corporativo válido (ej. inmotion.com.do o falp.org).', 422);
            }
            try {
                $scanBec = AdminCore::runPassiveDomainCheck($becDomainRaw);
            } catch (InvalidArgumentException $e) {
                AdminCore::jsonError('Dominio BEC inválido: ' . $becDomainRaw, 422);
            }
            $scanRefBec = 'BEC-' . strtoupper(substr(md5(uniqid((string)mt_rand(), true)), 0, 7));
            $db->prepare("
                INSERT INTO bec_scans (scan_ref, domain, email, score, risk_level, dmarc_label, spf_status, mx_status, tls_status, ip_address)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ")->execute([
                $scanRefBec,
                $scanBec['domain'],
                $toEmail,
                $scanBec['score'],
                $scanBec['risk_level'],
                $scanBec['dmarc'],
                $scanBec['spf'],
                $scanBec['mx'],
                $scanBec['https_hsts'],
                AdminCore::anonymizeIp(),
            ]);
            $pdfBytes = KeystoneExecutivePdf::buildBecDossierBytes(array_merge($scanBec, ['scan_ref' => $scanRefBec]));
            $pdfFilename = 'Dosier_BEC_' . preg_replace('/[^a-zA-Z0-9.-]/', '_', (string)$scanBec['domain']) . '.pdf';
            $emailDomain = (string)$scanBec['domain'];
            $attachedScanNote = "<div style='margin:16px 0;padding:12px 14px;background:#0F172A;border:1px dashed #38BDF8;border-radius:8px;font-size:12.5px;color:#BAE6FD;'>📎 <strong>Dosier Ejecutivo Adjunto:</strong> <code>" . htmlspecialchars($pdfFilename, ENT_QUOTES, 'UTF-8') . "</code> (Score " . (int)$scanBec['score'] . "/100 · DMARC: " . htmlspecialchars((string)$scanBec['dmarc'], ENT_QUOTES, 'UTF-8') . ")</div>";
        }

        $trackTok = 'out_' . bin2hex(random_bytes(12));
        $host = AdminCore::safeHost();
        $pixelUrl = "https://{$host}/api/track.php?o={$trackTok}";
        $ctaUrl = "https://{$host}/api/track.php?c={$trackTok}&p=trust&domain=" . rawurlencode($emailDomain);

        $safeSubjectHtml = htmlspecialchars($subj, ENT_QUOTES, 'UTF-8');
        $bodyParagraphs = nl2br(htmlspecialchars($rawBodyText, ENT_QUOTES, 'UTF-8'));

        $html = "<div style='font-family:Arial,sans-serif;max-width:620px;margin:0 auto;background:#0A0E15;color:#F8FAFC;padding:28px;border-radius:14px;border:1px solid #1E293B;'>"
            . "<div style='font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#38BDF8;font-weight:bold;'>KEYSTONE ADVISORS GLOBAL · BRIEFING EJECUTIVO</div>"
            . "<h2 style='font-size:18px;color:#FFFFFF;margin:12px 0 16px;'>{$safeSubjectHtml}</h2>"
            . "<p style='font-size:13.5px;line-height:1.68;color:#CBD5E1;'>{$bodyParagraphs}</p>"
            . $attachedScanNote
            . "<div style='margin:24px 0;'>"
            . "<a href='{$ctaUrl}' style='display:inline-block;background:#FFFFFF;color:#0A0E15;font-weight:bold;font-size:12px;text-decoration:none;padding:12px 22px;border-radius:8px;'>Revisar Trust Center &amp; Arquitectura Keystone (" . htmlspecialchars($emailDomain, ENT_QUOTES, 'UTF-8') . ") &rarr;</a>"
            . "</div>"
            . "<hr style='border:0;border-top:1px solid #1E293B;margin:20px 0;'/>"
            . "<div style='font-size:11px;color:#64748B;'>Rodrigo Díaz · Keystone Advisors Global · Chile · LATAM · Canadá</div>"
            . "<img src='{$pixelUrl}' width='1' height='1' alt='' style='display:block;opacity:0;' />"
            . "</div>";

        $cfg = AdminCore::getNotificationSettings();
        $sendRes = AdminCore::sendSmtpEmail($toEmail, $subj, $html, $cfg, $pdfBytes, $pdfFilename);
        if (!$sendRes['success']) {
            AdminCore::jsonError('Fallo despacho SMTP: ' . ($sendRes['error'] ?? 'Revise credenciales SMTP'), 500);
        }

        // Vincular con micro_leads y mover automáticamente de NUEVO a DIAGNOSTICO_ENVIADO (Contactado)
        if ($leadId <= 0) {
            $findL = $db->prepare("SELECT id FROM micro_leads WHERE LOWER(email) = ? ORDER BY id DESC LIMIT 1");
            $findL->execute([$toEmail]);
            $leadId = (int)($findL->fetchColumn() ?: 0);
        }
        if ($leadId > 0) {
            $db->prepare("
                UPDATE micro_leads
                SET status = CASE WHEN COALESCE(status, 'NUEVO') = 'NUEVO' THEN 'DIAGNOSTICO_ENVIADO' ELSE status END,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ")->execute([$leadId]);
        }

        $insOut = $db->prepare("
            INSERT INTO outbound_dispatches (campaign_id, lead_id, recipient_email, recipient_name, subject, track_token, status)
            VALUES (?, ?, ?, ?, ?, ?, 'SENT')
        ");
        $insOut->execute([$campId, $leadId, $toEmail, $toName, $subj, $trackTok]);

        AdminCore::logAudit($currentUser['username'], 'OUTBOUND_B2B_SENT', $toEmail, "LeadID: {$leadId} · Track: {$trackTok}");
        AdminCore::jsonOk([
            'track_token' => $trackTok,
            'lead_id' => $leadId,
            'message' => "Correo ejecutivo enviado a {$toEmail} con telemetría activa (estado actualizado a Contactado).",
        ]);
    }

    if ($action === 'delete_growth_campaign') {
        $id = (int)($body['id'] ?? 0);
        $db->prepare("DELETE FROM growth_campaigns WHERE id = ?")->execute([$id]);
        AdminCore::logAudit($currentUser['username'], 'GROWTH_DELETE', (string)$id, 'Campaña eliminada');
        AdminCore::jsonOk(['message' => 'Campaña eliminada.']);
    }

    AdminCore::jsonError('Acción no reconocida en Growth.', 400);
}

AdminCore::jsonError('Método no permitido.', 405);
