import type { V2CardCommercialSpec } from "./v2SalesCatalog";
import { V2_CARD_SPECS } from "./v2SalesCatalog";

export interface SeoLandingKpi {
  value: string;
  label: string;
  sub: string;
}

export interface SeoLandingCapability {
  tag: string;
  title: string;
  desc: string;
  standards: string[];
}

export interface SeoComparisonRow {
  dimension: string;
  keystoneV2: string;
  traditional: string;
}

export interface SeoFaqItem {
  q: string;
  a: string;
}

export interface SeoLandingConfig {
  slug: "salesforce-fsc" | "ciberseguridad-bec" | "keyhub-saas" | "desarrollo-offshore";
  canonicalPath: string;
  pillarLabel: string;
  activeChapter: 1 | 2 | 3;
  metaTitle: string;
  metaDescription: string;
  metaKeywords: string[];
  badgeText: string;
  heroTitleStart: string;
  heroTitleHighlight: string;
  heroSubtitle: string;
  primaryCtaLabel: string;
  whatsappPrefill: string;
  enableLiveBecScanner?: boolean;
  kpis: SeoLandingKpi[];
  capabilitiesTitle: string;
  capabilitiesSubtitle: string;
  capabilities: SeoLandingCapability[];
  comparisonTitle: string;
  comparisonSubtitle: string;
  comparisonColKeystone: string;
  comparisonColTraditional: string;
  comparisonRows: SeoComparisonRow[];
  pricingTitle: string;
  pricingSubtitle: string;
  cardIds: string[];
  faqsTitle: string;
  faqs: SeoFaqItem[];
  schemaServiceType: string;
  schemaIsSoftwareApp?: boolean;
  schemaStartingPriceUsd?: string;
}

export const SEO_LANDINGS_CATALOG: Record<SeoLandingConfig["slug"], SeoLandingConfig> = {
  "salesforce-fsc": {
    slug: "salesforce-fsc",
    canonicalPath: "/salesforce-fsc/",
    pillarLabel: "Digital Core",
    activeChapter: 1,
    metaTitle:
      "Consultoría Salesforce FSC, Agentforce & Quick Starter | Chile y Latam | Keystone Advisors",
    metaDescription:
      "Implementación certificada de Salesforce Financial Services Cloud (FSC), Agentforce, OmniStudio y paquetes cerrados Starter desde USD $2.490 en Chile, Caribe y Norteamérica.",
    metaKeywords: [
      "consultoría salesforce chile",
      "salesforce financial services cloud fsc",
      "implementación agentforce banca",
      "salesforce starter suite precio",
      "salesforce quick starter",
      "omnistudio banca y seguros",
      "partner salesforce santiago",
    ],
    badgeText: "DIGITAL CORE · SALESFORCE, BANCA FSC & AGENTFORCE",
    heroTitleStart: "Arquitectura Salesforce, Banca FSC y ",
    heroTitleHighlight: "Agentforce con Retorno en Semanas",
    heroSubtitle:
      "Desde implementaciones llave en mano en 14 días (USD $2.490) hasta transformaciones mayores sobre Financial Services Cloud, OmniStudio e Inteligencia Artificial gobernada sin fuga de datos para banca, seguros y corporativos en América.",
    primaryCtaLabel: "Ver Paquetes y Valores Salesforce",
    whatsappPrefill:
      "Hola Keystone, solicito asesoría ejecutiva sobre Salesforce / Financial Services Cloud (FSC) y Agentforce.",
    kpis: [
      {
        value: "14 Días",
        label: "Go-Live Starter Suite",
        sub: "Despliegue comercial llave en mano desde USD $2.490",
      },
      {
        value: "> 85%",
        label: "Cobertura Unitaria Apex",
        sub: "Quality Gates obligatorios y cadena GitFlow auditada",
      },
      {
        value: "Zero-Leak",
        label: "Agentforce Gobernado",
        sub: "IA autónoma sobre datos financieros con Trust Layer",
      },
      {
        value: "5 Países",
        label: "Operación Financiera Real",
        sub: "Chile, Rep. Dominicana, Perú, Panamá y Canadá",
      },
    ],
    capabilitiesTitle: "Ingeniería Salesforce para Corporativos y Banca Regulada",
    capabilitiesSubtitle:
      "Combinamos aceleradores preconstruidos con arquitectos senior y nuestro grafo de conocimiento AST para reducir plazos y deuda técnica.",
    capabilities: [
      {
        tag: "MODELO BANCARIO NATIVO",
        title: "Financial Services Cloud (FSC) & Modelo BIAN",
        desc: "Diseño patrimonial 360° con Person Accounts, Grupos Económicos, Financial Accounts, solicitudes de crédito (RLA) y trazabilidad regulatoria nativa.",
        standards: ["BIAN Ready", "Person Accounts", "Financial Accounts"],
      },
      {
        tag: "IA EMPRESARIAL AUTÓNOMA",
        title: "Salesforce Agentforce & Automatización KYC/PLA",
        desc: "Agentes autónomos que precalifican riesgo crediticio, validan listas restrictivas (AML/PLA) y concilian checklists documentales sin exponer PII.",
        standards: ["Einstein Trust Layer", "Zero Data Retention", "AML/KYC"],
      },
      {
        tag: "ORIGINACIÓN ÁGIL",
        title: "OmniStudio, LWC & Orquestación de Crédito",
        desc: "Bandejas multirrol en Lightning Web Components (LWC), OmniScripts e Integration Procedures para originación comercial, PYME, hipotecaria y consumo.",
        standards: ["OmniScripts", "DataRaptors", "LWC Performance"],
      },
      {
        tag: "INTEGRACIÓN MISIÓN CRÍTICA",
        title: "Conexión Resiliente con Cores Bancarios & SAP",
        desc: "Integración bidireccional REST/SOAP con cores financieros (Abanks, Temenos, Mambu) y ERPs corporativos (SAP, NetSuite) bajo TLS 1.3 e idempotencia.",
        standards: ["TLS 1.3", "Idempotent APIs", "Event-Driven"],
      },
      {
        tag: "CALIDAD & SEGURIDAD",
        title: "Gobernanza DevSecOps, FLS & Cobertura >85%",
        desc: "Controladores Apex con sharing estricto, Field-Level Security auditado, promociones secuenciales DEV ➔ QA ➔ PROD y cero despliegues improvisados.",
        standards: ["ISO 27001", "OWASP Apex", "GitFlow Enterprise"],
      },
      {
        tag: "DESPEGUE ACELERADO",
        title: "Paquetes Cerrados Starter & Quick Starter",
        desc: "Para empresas que requieren velocidad inmediata en Sales o Service Cloud con alcance cerrado, embudos ejecutivos y adopción garantizada en 2 a 4 semanas.",
        standards: ["Sales Cloud", "Service Cloud", "Precio Cerrado"],
      },
    ],
    comparisonTitle: "¿Por qué la Arquitectura FSC + IA de Keystone supera al enfoque tradicional?",
    comparisonSubtitle:
      "Comparativa directa en plazos, riesgo regulatorio y costo total de propiedad (TCO).",
    comparisonColKeystone: "Keystone Digital Core (FSC + IA Gobernada)",
    comparisonColTraditional: "Consultoría Tradicional / CRM Genérico",
    comparisonRows: [
      {
        dimension: "Tiempo a Producción (Time-to-Value)",
        keystoneV2: "2 a 4 semanas en Quick Starters · 8 a 12 semanas en MVP Bancario FSC",
        traditional: "6 a 12 meses de levantamientos manuales y sobrecostos",
      },
      {
        dimension: "Modelo Patrimonial y Cuentas Financieras",
        keystoneV2: "Objetos estándar FSC nativos (Créditos, Garantías, Grupos Económicos)",
        traditional: "Objetos custom frágiles difíciles de mantener y escalar",
      },
      {
        dimension: "Calidad y Trazabilidad de Despliegues",
        keystoneV2: "Tests reales >= 85%, revisión AST por Code Graph y PRs auditados",
        traditional: "Cambios directos en producción y regresiones frecuentes",
      },
      {
        dimension: "Transparencia Comercial",
        keystoneV2: "Paquetes desde USD $2.490 y Squads híbridos con tarifa clara",
        traditional: "Bolsas de horas abiertas sin garantía de entregables",
      },
    ],
    pricingTitle: "Soluciones y Valores Transparentes — Digital Core",
    pricingSubtitle:
      "Seleccione la modalidad exacta según la madurez de su operación comercial o financiera. Solicite su propuesta ingresando únicamente su correo corporativo.",
    cardIds: ["dc-starter", "dc-quick", "dc-squads", "dc-fsc"],
    faqsTitle: "Preguntas Frecuentes sobre Salesforce, FSC y Agentforce",
    faqs: [
      {
        q: "¿Cuándo conviene elegir Salesforce Starter / Quick Starter frente a Financial Services Cloud (FSC)?",
        a: "Starter Suite (USD $2.490, 2 semanas) y Quick Starter (USD $8.000, 4 semanas) son ideales para empresas B2B que buscan ordenar y multiplicar sus ventas/postventa rápidamente. Financial Services Cloud (FSC) es el estándar recomendado para bancos, cooperativas, fintechs, corredoras y aseguradoras que manejan productos financieros, garantías, comités de crédito y cumplimiento KYC/PLA.",
      },
      {
        q: "¿Cómo integran Agentforce sin exponer datos confidenciales de clientes al entrenar modelos?",
        a: "Implementamos Agentforce sobre Einstein Trust Layer con políticas de Zero Data Retention, enmascaramiento dinámico de PII/RUT/Cédula y controles estrictos de permisos por perfil y Field-Level Security (FLS), cumpliendo estándares bancarios e ISO 27001.",
      },
      {
        q: "¿Pueden tomar una organización Salesforce existente con deuda técnica y estabilizarla?",
        a: "Sí. Ejecutamos una radiografía automatizada mediante nuestro Code Knowledge Graph en 7 dimensiones (Apex, Triggers, Flows, LWC, Layouts, Perfiles y FLS), eliminando cuellos de botella de CPU/SOQL y estableciendo un pipeline GitFlow limpio (DEV ➔ QA ➔ PROD).",
      },
    ],
    schemaServiceType: "Consultoría Salesforce, Financial Services Cloud (FSC) e Inteligencia Artificial",
    schemaStartingPriceUsd: "2490.00",
  },

  "ciberseguridad-bec": {
    slug: "ciberseguridad-bec",
    canonicalPath: "/ciberseguridad-bec/",
    pillarLabel: "DeepShield",
    activeChapter: 2,
    metaTitle:
      "Ciberseguridad Anti-Fraude BEC, DMARC, Red Teaming IA & Custodia de Pagos | Keystone DeepShield",
    metaDescription:
      "Proteja la tesorería y reputación de su empresa frente al Fraude del CEO (BEC), suplantación de correo DMARC, Vishing con IA y desvíos de transferencias. Escáner gratuito en vivo.",
    metaKeywords: [
      "fraude del ceo bec chile",
      "auditoría dmarc spf dkim",
      "ciberseguridad tesorería pagos",
      "red teaming con inteligencia artificial",
      "simulación phishing y vishing",
      "ley marco ciberseguridad 21663",
      "custodia fuera de banda oob",
    ],
    badgeText: "DEEPSHIELD ZERO-TRUST · DEFENSA EJECUTIVA ANTI-FRAUDE IA",
    heroTitleStart: "Blinde la Caja y la Identidad de su Empresa ",
    heroTitleHighlight: "Frente al Fraude BEC e IA",
    heroSubtitle:
      "El 91% de los fraudes financieros corporativos inicia con un correo suplantado o una instrucción ejecutiva clonada con IA. Audite gratis su dominio en 30 segundos, cierre brechas DMARC y proteja cada transferencia crítica con custodia Fuera de Banda (OOB).",
    primaryCtaLabel: "Ejecutar Escáner BEC Gratis Ahora",
    whatsappPrefill:
      "Hola Keystone, requiero asesoría sobre ciberseguridad DeepShield (Anti-BEC, DMARC, Red Teaming IA o Custodia de Pagos).",
    enableLiveBecScanner: true,
    kpis: [
      {
        value: "30 Seg",
        label: "Escáner BEC Pasivo",
        sub: "Inspección DNS en vivo de DMARC, SPF, MX y HSTS sin costo",
      },
      {
        value: "72 Horas",
        label: "Cyber Risk Assessment",
        sub: "Informe ejecutivo para Directorio desde USD $950",
      },
      {
        value: "192-bit",
        label: "Custodia OOB de Pagos",
        sub: "Sello SHA-256, Quórum mancomunado y desafío Anti-Voz",
      },
      {
        value: "-90%",
        label: "Riesgo Humano por IA",
        sub: "Entrenamiento ético controlado Red Teaming & Anti-Vishing",
      },
    ],
    capabilitiesTitle: "Arquitectura de Defensa Activa en 4 Capas (DeepShield)",
    capabilitiesSubtitle:
      "Combinamos endurecimiento criptográfico de correo, evaluación ofensiva ética y custodia transaccional para tesorería.",
    capabilities: [
      {
        tag: "AUTENTICACIÓN DE DOMINIO",
        title: "Blindaje DMARC p=reject & Watchdog 24/7",
        desc: "Transición asistida sin interrumpir correos legítimos hacia bloqueo total de suplantación, ingesta automática de reportes RUA XML y monitoreo continuo.",
        standards: ["RFC 7489 DMARC", "SPF / DKIM", "TLS-RPT & HSTS"],
      },
      {
        tag: "CUSTODIA FINANCIERA OOB",
        title: "DeepShield Treasury: Autorización Fuera de Banda",
        desc: "Verificación móvil independiente por WhatsApp corporativo con quórum de 1 o 2 apoderados, detector automático de cuentas adulteradas contra Padrón y acta PDF SHA-256.",
        standards: ["192-bit Token", "Padrón Anti-BEC", "Webhook ERP SAP/Softland"],
      },
      {
        tag: "RESILIENCIA EJECUTIVA",
        title: "Red Teaming Ético Asistido por IA & Anti-Vishing",
        desc: "Campañas autorizadas de concientización multi-país (CL, RD, AR, LATAM) frente a engaños ejecutivos e ingeniería social con métricas de resiliencia para Directorio.",
        standards: ["Ethical Red Team", "Anti-Deepfake SOP", "Dosier Pericial PDF"],
      },
      {
        tag: "RADIOGRAFÍA RÁPIDA",
        title: "Cyber Risk Assessment Ejecutivo en 72 Horas",
        desc: "Evaluación no intrusiva de superficie expuesta, fugas de credenciales y brechas frente a Ley de Delitos Informáticos N° 21.459 y Ley Marco N° 21.663.",
        standards: ["Ley N° 21.663", "Ley N° 21.459", "ISO 27001 Controls"],
      },
      {
        tag: "CONFIANZA PÚBLICA B2B",
        title: "Sello Dinámico TrustZero White-Label",
        desc: "Insignia vectorial viva para el footer de su web que acredita ante clientes, licitaciones y aseguradoras que sus controles perimetrales están activos.",
        standards: ["Telemetría 15 min", "Zero Cookies", "Vendor Risk Ready"],
      },
      {
        tag: "INTEGRACIÓN ERP",
        title: "Conector Machine-to-Machine con Tesorería",
        desc: "API REST autenticada (X-DeepShield-Key) para retener liberación de nóminas TEF en SAP, NetSuite o Softland hasta contar con firma criptográfica aprobada.",
        standards: ["REST Webhook", "Zero-Trust RBAC", "Traza Inmutable"],
      },
    ],
    comparisonTitle: "DeepShield Zero-Trust vs. Controles Perimetrales Convencionales",
    comparisonSubtitle:
      "Por qué el antivirus o el filtro antispam estándar no detienen el desvío de pagos ni la suplantación de su dominio ante terceros.",
    comparisonColKeystone: "Keystone DeepShield (Correo + Humano + Tesorería)",
    comparisonColTraditional: "Seguridad Tradicional (Solo Antispam Interno)",
    comparisonRows: [
      {
        dimension: "Suplantación de su Dominio hacia Clientes",
        keystoneV2: "Bloqueada globalmente con DMARC p=reject y monitoreo RUA",
        traditional: "Invisible: terceros reciben correos falsos con su marca exacta",
      },
      {
        dimension: "Cambio Fraudulento de Cuenta Bancaria Proveedor",
        keystoneV2: "Detectado al instante contra Padrón Verificado + Firma OOB móvil",
        traditional: "Depende de revisión visual manual de correos o PDFs editables",
      },
      {
        dimension: "Ataques con Clonación de Voz (Deepfake Vishing)",
        keystoneV2: "Neutralizados con código dinámico Anti-Voz de 6 caracteres por orden",
        traditional: "Vulnerable ante llamadas urgentes a contabilidad/tesorería",
      },
      {
        dimension: "Evidencia ante Directorio, Bancos y Aseguradoras",
        keystoneV2: "Certificado pericial PDF con sello SHA-256 y bitácora horaria",
        traditional: "Aprobaciones informales por chat o correo sin validez forense",
      },
    ],
    pricingTitle: "Planes y Servicios DeepShield — Ciberdefensa Ejecutiva",
    pricingSubtitle:
      "Comience hoy con el diagnóstico en línea gratuito o active custodia inmediata de correo y pagos corporativos.",
    cardIds: ["ds-bec", "ds-assessment", "ds-redteam", "ds-payments"],
    faqsTitle: "Preguntas Frecuentes sobre Fraude BEC, DMARC y DeepShield",
    faqs: [
      {
        q: "¿El escáner BEC gratuito afecta nuestros servidores o requiere credenciales?",
        a: "No. Es 100% pasivo, externo y confidencial: consulta únicamente los registros criptográficos públicos DNS/TLS (DMARC, SPF, MX y cabeceras HSTS) exactamente como lo verifica una pasarela bancaria o un auditor externo, entregando su puntaje en menos de 30 segundos.",
      },
      {
        q: "¿Cuánto demora habilitar DeepShield Custodia de Pagos en nuestra tesorería?",
        a: "El aprovisionamiento del portal aislado de su empresa (/shield/portal/), carga masiva CSV de su padrón de proveedores verificados y vinculación QR de WhatsApp corporativo toma menos de 24 horas, sin obligarle a modificar su ERP actual.",
      },
      {
        q: "¿Qué ocurre si activamos DMARC p=reject sin auditoría previa?",
        a: "Activar p=reject a ciegas puede bloquear correos legítimos emitidos desde plataformas externas (CRM, facturación electrónica, marketing). En Keystone auditamos los reportes RUA XML, alineamos SPF/DKIM de cada emisor autorizado y elevamos gradualmente la política con cero interrupción operativa.",
      },
    ],
    schemaServiceType: "Ciberseguridad Corporativa Anti-Fraude BEC, Auditoría DMARC y Custodia de Tesorería",
    schemaStartingPriceUsd: "490.00",
  },

  "keyhub-saas": {
    slug: "keyhub-saas",
    canonicalPath: "/keyhub-saas/",
    pillarLabel: "KeyHub",
    activeChapter: 3,
    metaTitle:
      "KeyHub SaaS | Control de Horas, Contratos, Kanban GitFlow & 14 Agentes IA | Keystone Advisors",
    metaDescription:
      "Plataforma SaaS de gobierno de ingeniería y proyectos TI desde USD $8/usuario: Kanban conectado a GitFlow, auditoría forense de horas, contratos digitales y 14 Agentes IA con 97% ahorro de tokens.",
    metaKeywords: [
      "software control de horas consultoría",
      "plataforma gestión proyectos ti kanban",
      "auditoría forense de horas contratistas",
      "contratos firma digital consultoras",
      "agentes ia desarrollo software",
      "code knowledge graph ahorro tokens",
      "keyhub saas",
    ],
    badgeText: "KEYHUB OPERATIONS & AI SUITE · GOBIERNO DE INGENIERÍA",
    heroTitleStart: "Gobierne Proyectos, Horas, Contratos y ",
    heroTitleHighlight: "14 Agentes IA en una Sola Plataforma",
    heroSubtitle:
      "Diseñado por ingenieros para gerencias de tecnología y consultoras exigentes: unifique tableros Kanban con cadena de custodia GitFlow, liquidación multimoneda USD/CLP, auditoría matemática de horas y nuestro escuadrón de 14 Agentes IA guiados por grafo AST.",
    primaryCtaLabel: "Ver Licencias desde USD $8 / Usuario",
    whatsappPrefill:
      "Hola Keystone, quisiera agendar una demostración de KeyHub SaaS y el módulo de 14 Agentes IA + Code Graph.",
    kpis: [
      {
        value: "USD $8",
        label: "Licencia Base Mensual",
        sub: "Kanban, horas, contratos digitales y multidivisa por usuario",
      },
      {
        value: "-97%",
        label: "Consumo de Tokens IA",
        sub: "Contexto quirúrgico mediante Code Knowledge Graph AST",
      },
      {
        value: "15%–28%",
        label: "Ahorro en Presupuesto TI",
        sub: "Auditoría forense que elimina sobrefacturación externa",
      },
      {
        value: "99.9%",
        label: "SLA Nube Enterprise",
        sub: "Instancia privada conectada a Salesforce y GitHub/GitLab",
      },
    ],
    capabilitiesTitle: "Módulos Críticos de KeyHub para Equipos de Ingeniería y Negocio",
    capabilitiesSubtitle:
      "Reemplace 5 herramientas desconectadas por un núcleo único con trazabilidad desde el requerimiento hasta el commit en Producción.",
    capabilities: [
      {
        tag: "TRAZABILIDAD E2E",
        title: "Tableros Kanban con Cadena de Custodia GitFlow",
        desc: "Flujo gobernado DEV ➔ QA ➔ UAT ➔ PROD con evidencias visuales obligatorias en casos de prueba, bloqueo automático ante bugs y vínculo directo a Pull Requests y commits.",
        standards: ["GitFlow Gatekeeper", "QA/UAT Telemetry", "SLA Tracking"],
      },
      {
        tag: "RENTABILIDAD & NÓMINA",
        title: "Imputación Exacta de Horas & Multidivisa (USD/CLP)",
        desc: "Control granular por proyecto, tarjeta y especialista, con vistas segregadas (operativa vs. directores) y cálculo automático de liquidaciones internacionales.",
        standards: ["Multi-Currency", "Margin Analytics", "Export CSV/PDF"],
      },
      {
        tag: "BLINDAJE LEGAL",
        title: "Contratos, NDA & Firma Digital Multinacional",
        desc: "Generación paramétrica instantánea de contratos MSA, SOW, adendas, NDA agravado y cláusulas de propiedad intelectual listos para firma electrónica trazable.",
        standards: ["Plantillas Dinámicas", "NDA & No-Competencia", "Validez Regional"],
      },
      {
        tag: "CONTROL DE PROVEEDORES TI",
        title: "Auditoría Forense de Horas de Ingeniería",
        desc: "Cruza matemáticamente horas declaradas contra commits reales, complejidad AST, despliegues y tickets resueltos para respaldar auditorías internas o bancarias.",
        standards: ["Anti-Overbilling", "Correlación Git", "Reporte Directorio"],
      },
      {
        tag: "INGENIERÍA AUMENTADA",
        title: "14 Agentes IA Especialistas + Code Knowledge Graph",
        desc: "Arquitecto, Dev Salesforce/PHP/Frontend, QA, SecOps y Release Manager operando sobre un grafo semántico que consulta impacto exacto sin quemar tokens leyendo repositorios enteros.",
        standards: ["14 Roles IA", "Blast Radius $0", "Compatible Cursor/IDE"],
      },
      {
        tag: "ECOSISTEMA ENTERPRISE",
        title: "Conector Bidireccional Salesforce & Cloud Privada",
        desc: "Sincronice casos y requerimientos de negocio en Salesforce directamente con tarjetas técnicas en KeyHub bajo aislamiento single-tenant.",
        standards: ["REST Bridge", "Single-Tenant", "SSO & 2FA"],
      },
    ],
    comparisonTitle: "KeyHub Suite vs. Herramientas Fragmentadas (Jira + Planillas + IA sin Gobierno)",
    comparisonSubtitle:
      "Cómo KeyHub cierra la brecha financiera, legal y técnica en gerencias de sistemas y empresas de servicios.",
    comparisonColKeystone: "KeyHub SaaS + Code Graph IA",
    comparisonColTraditional: "Stack Fragmentado (Tickets + Excel + IA Suelta)",
    comparisonRows: [
      {
        dimension: "Costo Mensual por Usuario",
        keystoneV2: "Desde USD $8/usuario con Kanban, Horas y Contratos incluidos",
        traditional: "USD $35 a $65 sumando licencias de tickets, timesheets y firma",
      },
      {
        dimension: "Verificación de Horas Facturadas por Terceros",
        keystoneV2: "Cuadratura forense automática contra commits, PRs y evidencias QA",
        traditional: "Planillas autodeclaradas imposibles de auditar técnicamente",
      },
      {
        dimension: "Consumo de IA en Equipos de Desarrollo",
        keystoneV2: "Hasta 97% menos tokens consultando nodos exactos del Code Graph",
        traditional: "Lectura repetitiva de miles de líneas y alucinaciones por falta de contexto",
      },
      {
        dimension: "Gobierno de Paso a Producción",
        keystoneV2: "Reglas ejecutables: sin evidencia visual ni PR limpio no avanza a PROD",
        traditional: "Controles manuales dependientes de la memoria del equipo",
      },
    ],
    pricingTitle: "Licenciamiento Modular y Add-ons — KeyHub SaaS",
    pricingSubtitle:
      "Active su entorno en menos de 24 horas y sume auditoría forense o agentes IA según las necesidades de su equipo.",
    cardIds: ["kh-pro", "kh-ent", "kh-forensic", "kh-agents"],
    faqsTitle: "Preguntas Frecuentes sobre KeyHub SaaS y Agentes IA",
    faqs: [
      {
        q: "¿Cómo logra el add-on de 14 Agentes IA + Code Graph ahorrar hasta un 97% en tokens?",
        a: "En lugar de enviar archivos completos al modelo de lenguaje en cada consulta, nuestro indexador construye un grafo determinista de símbolos, llamadas, tablas, flujos y permisos. El agente consulta el radio de impacto exacto (Blast Radius) con 0 tokens de LLM y solo lee el fragmento quirúrgico que debe modificar.",
      },
      {
        q: "¿Podemos usar KeyHub para controlar proveedores externos de software aunque no sean de Keystone?",
        a: "Sí. Muchos bancos y gerencias TI utilizan KeyHub Enterprise + Auditoría Forense de Horas como plataforma neutral de gobierno para que todas sus fábricas de software registren avances, evidencias UAT, Pull Requests y tiempos bajo una sola vara auditable.",
      },
      {
        q: "¿Cuál es el mínimo de usuarios y cuánto tarda la puesta en marcha?",
        a: "KeyHub Professional opera en modalidad anual/mensual desde 20 usuarios activos (o instancia dedicada en KeyHub Enterprise) y queda aprovisionado con sus columnas, contratos base y repositorios vinculados en menos de 24 horas.",
      },
    ],
    schemaServiceType: "Software SaaS de Gestión de Ingeniería, Control Forense de Horas y Agentes IA",
    schemaIsSoftwareApp: true,
    schemaStartingPriceUsd: "8.00",
  },

  "desarrollo-offshore": {
    slug: "desarrollo-offshore",
    canonicalPath: "/desarrollo-offshore/",
    pillarLabel: "Digital Core",
    activeChapter: 1,
    metaTitle:
      "Squads Senior + IA & Desarrollo de Software Nearshore/Offshore | Chile y América | Keystone Advisors",
    metaDescription:
      "Células híbridas de ingeniería senior potenciadas por Agentes IA desde USD $2.750/mes en huso horario de América. Especialistas en Salesforce Apex/FSC, Cloud, PHP, Python, SAP y APIs.",
    metaKeywords: [
      "desarrollo software nearshore chile",
      "squads ágiles con inteligencia artificial",
      "staff augmentation salesforce apex lwc",
      "fábrica de software bancaria latam",
      "outsourcing ti gobernado santiago",
      "integración apis sap salesforce",
    ],
    badgeText: "SQUADS HÍBRIDOS SENIOR + IA · NEARSHORE EN HUSO HORARIO AMÉRICA",
    heroTitleStart: "Avance 3x Más Rápido con ",
    heroTitleHighlight: "Squads Senior Potenciados por IA",
    heroSubtitle:
      "Superamos el obsoleto modelo de 'body shopping' de horas sueltas: desplegamos células de arquitectos e ingenieros senior en su misma zona horaria, gobernados en vivo sobre KeyHub y acelerados por nuestros 14 Agentes IA especializados.",
    primaryCtaLabel: "Explorar Modalidades desde USD $2.750 / mes",
    whatsappPrefill:
      "Hola Keystone, busco escalar capacidad de ingeniería con un Squad Híbrido Senior + IA (Nearshore/Offshore).",
    kpis: [
      {
        value: "3x",
        label: "Velocidad de Entrega",
        sub: "Ingenieros senior asistidos por Code Graph y Quality Gates IA",
      },
      {
        value: "GMT-3/-5",
        label: "100% Huso América",
        sub: "Colaboración síncrona con Chile, Caribe, Perú, Panamá, EE.UU. y Canadá",
      },
      {
        value: "< 5 Días",
        label: "Activación de Célula",
        sub: "Onboarding acelerado con contexto técnico indexado desde el día 1",
      },
      {
        value: "-45%",
        label: "Costo Efectivo por Feature",
        sub: "Mayor producción real frente a consultoras tradicionales o reclutamiento interno",
      },
    ],
    capabilitiesTitle: "¿Por qué nuestras Células Nearshore entregan más valor por dólar invertido?",
    capabilitiesSubtitle:
      "Cada ingeniero Keystone llega respaldado por metodología bancaria, pipeline DevSecOps y plataforma de trazabilidad incluida.",
    capabilities: [
      {
        tag: "ESPECIALIZACIÓN BANCARIA & CRM",
        title: "Dominio Profundo en Salesforce Core, FSC, Apex & LWC",
        desc: "Capacidad probada en War Rooms bancarios de alta presión: optimización de límites Governor, procesos batch masivos, aprobaciones complejas e integraciones de core.",
        standards: ["Apex Bulkified", "LWC Modern UI", "OmniStudio"],
      },
      {
        tag: "FULL-STACK & ARQUITECTURA",
        title: "Ingeniería Web Moderna, APIs REST, Python & PHP 8+",
        desc: "Construcción de portales corporativos de alto rendimiento (Next.js/TypeScript), pasarelas de integración, microservicios, automatización de datos e infraestructura Cloud.",
        standards: ["Next.js / React", "Python / PHP 8.2", "REST / Webhooks"],
      },
      {
        tag: "CERO CAJA NEGRA",
        title: "Transparencia Total en Vivo mediante KeyHub",
        desc: "Usted visualiza en tiempo real cada tarjeta, estimación, commit SHA, Pull Request, evidencia visual de QA y hora invertida, sin sorpresas a fin de mes.",
        standards: ["Tablero Compartido", "Evidencia Visual UAT", "Auditoría de Horas"],
      },
      {
        tag: "ONBOARDING EN 24 HORAS",
        title: "Inmersión Instantánea con Code Knowledge Graph",
        desc: "Mientras un desarrollador externo tradicional tarda semanas en entender su repositorio, nuestros especialistas mapean dependencias y riesgos desde el primer día.",
        standards: ["AST Graph Indexing", "Impact Analysis", "Documentación Viva"],
      },
      {
        tag: "SEGURIDAD DESDE EL DISEÑO",
        title: "Prácticas SecOps, Llaves FIDO2 y NDA Blindado",
        desc: "Todo nuestro personal opera bajo contratos con cláusulas estrictas de confidencialidad, autenticación MFA resistente a phishing y revisión OWASP pre-commit.",
        standards: ["FIDO2 Hardware", "OWASP Check", "NDA Ejecutable"],
      },
      {
        tag: "FLEXIBILIDAD OPERATIVA",
        title: "Escalamiento Mensual Elástico sin Pasivo Laboral",
        desc: "Ajuste la capacidad de su célula según su roadmap trimestral, eliminando costos de caza de talentos, rotación, licencias dispersas e indemnizaciones.",
        standards: ["Suscripción Mensual", "Continuidad Garantizada", "Facturación Local/Intl"],
      },
    ],
    comparisonTitle: "Squads Híbridos Keystone vs. Staff Augmentation Tradicional ('Body Shopping')",
    comparisonSubtitle:
      "La diferencia entre alquilar currículums aislados y contratar capacidad de ingeniería gobernada de alto rendimiento.",
    comparisonColKeystone: "Squad Híbrido Keystone (Senior + IA + KeyHub)",
    comparisonColTraditional: "Outsourcing / Freelance Tradicional",
    comparisonRows: [
      {
        dimension: "Curva de Aprendizaje en su Código",
        keystoneV2: "24 a 72 horas apoyado en grafo semántico de dependencias",
        traditional: "3 a 6 semanas facturadas mientras intentan entender el sistema",
      },
      {
        dimension: "Respaldo ante Complejidad Arquitectónica",
        keystoneV2: "Respaldo colegiado de CTO, SecOps y Release Manager institucional",
        traditional: "Profesional aislado sin red de soporte cuando surge un bloqueo crítico",
      },
      {
        dimension: "Control de Calidad antes de Entregar a Negocio",
        keystoneV2: "Doble filtro automatizado + QA con capturas reales en ambiente de pruebas",
        traditional: "El cliente termina haciendo de tester y devolviendo errores básicos",
      },
      {
        dimension: "Continuidad ante Vacaciones o Rotación",
        keystoneV2: "Conocimiento persistido en KeyHub y Gateway: reemplazo sin fricción",
        traditional: "Pérdida total de contexto si el consultor se retira del proyecto",
      },
    ],
    pricingTitle: "Modalidades de Células Ágiles y Proyectos — Digital Core & Gobierno",
    pricingSubtitle:
      "Combine Squads mensuales dedicados con paquetes de implementación rápida o gobierno forense.",
    cardIds: ["dc-squads", "dc-fsc", "dc-quick", "kh-agents"],
    faqsTitle: "Preguntas Frecuentes sobre Squads Nearshore / Offshore con IA",
    faqs: [
      {
        q: "¿Qué incluye la suscripción mensual de Squads Senior + Agentes IA desde USD $2.750 / mes?",
        a: "Incluye capacidad dedicada de ingeniería senior (modalidad Part-Time Fraccional de alto impacto o Full-Time escalable), acceso completo al tablero de trazabilidad KeyHub, cadena de custodia GitFlow, aseguramiento de calidad QA y aceleración mediante nuestros agentes de código e impacto.",
      },
      {
        q: "¿En qué países y husos horarios trabajan sus ingenieros?",
        a: "Operamos en huso horario de las Américas (GMT-3 a GMT-5) con presencia ejecutiva y técnica en Chile, República Dominicana, Perú, Panamá y Canadá, garantizando reuniones diarias, refinamientos y soporte de pasos a producción en horario hábil compartido.",
      },
      {
        q: "¿Quién es dueño del código fuente y la propiedad intelectual desarrollada?",
        a: "El 100% del código fuente, metadatos, scripts y documentación generados pertenece exclusivamente a su empresa desde el momento de su creación y queda resguardado directamente en sus propios repositorios corporativos.",
      },
    ],
    schemaServiceType: "Desarrollo de Software Nearshore/Offshore y Células Ágiles con Inteligencia Artificial",
    schemaStartingPriceUsd: "2750.00",
  },
};

export function getCardsForSeoLanding(cardIds: string[]): Array<{ id: string; spec: V2CardCommercialSpec }> {
  return cardIds
    .map((id) => ({ id, spec: V2_CARD_SPECS[id] }))
    .filter((item): item is { id: string; spec: V2CardCommercialSpec } => Boolean(item.spec));
}

export function buildSeoLandingJsonLd(cfg: SeoLandingConfig) {
  const baseUrl = "https://keystoneadvisors.cl";
  const pageUrl = `${baseUrl}${cfg.canonicalPath}`;

  const primaryEntity = cfg.schemaIsSoftwareApp
    ? {
        "@type": "SoftwareApplication",
        "@id": `${pageUrl}#software`,
        name: "KeyHub Operations & AI Governance Suite",
        operatingSystem: "Web Cloud SaaS",
        applicationCategory: "BusinessApplication",
        description: cfg.metaDescription,
        offers: {
          "@type": "Offer",
          price: cfg.schemaStartingPriceUsd || "8.00",
          priceCurrency: "USD",
          url: pageUrl,
        },
        publisher: {
          "@type": "Organization",
          name: "Keystone Advisors SpA",
          url: `${baseUrl}/`,
        },
      }
    : {
        "@type": "Service",
        "@id": `${pageUrl}#service`,
        name: cfg.metaTitle,
        serviceType: cfg.schemaServiceType,
        description: cfg.metaDescription,
        provider: {
          "@type": "Organization",
          name: "Keystone Advisors SpA",
          url: `${baseUrl}/`,
          telephone: "+56 9 3064 0431",
          email: "contacto@keystoneadvisors.cl",
        },
        areaServed: [
          "Chile",
          "República Dominicana",
          "Perú",
          "Panamá",
          "Argentina",
          "Canadá",
        ],
        ...(cfg.schemaStartingPriceUsd
          ? {
              offers: {
                "@type": "Offer",
                price: cfg.schemaStartingPriceUsd,
                priceCurrency: "USD",
                url: pageUrl,
              },
            }
          : {}),
      };

  return {
    "@context": "https://schema.org",
    "@graph": [
      primaryEntity,
      {
        "@type": "BreadcrumbList",
        "@id": `${pageUrl}#breadcrumb`,
        itemListElement: [
          {
            "@type": "ListItem",
            position: 1,
            name: "Inicio",
            item: `${baseUrl}/`,
          },
          {
            "@type": "ListItem",
            position: 2,
            name: cfg.pillarLabel,
            item: pageUrl,
          },
        ],
      },
      {
        "@type": "FAQPage",
        "@id": `${pageUrl}#faq`,
        mainEntity: cfg.faqs.map((f) => ({
          "@type": "Question",
          name: f.q,
          acceptedAnswer: {
            "@type": "Answer",
            text: f.a,
          },
        })),
      },
    ],
  };
}
