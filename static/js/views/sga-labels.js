/**
 * static/js/views/sga-labels.js
 * Generador de Etiquetas SGA / GHS Automatizado (integrado desde index.html raíz)
 * Consulta PubChem por nombre o CAS, traduce frases H/P al español y exporta plantilla Excel (.xlsx).
 */
'use strict';

(function () {
    const PUBCHEM_BASE = 'https://pubchem.ncbi.nlm.nih.gov/rest';
    const OUTPUT_FILE = 'plantilla_etiquetas_sga.xlsx';

    const SGA_ES = {
        // Frases H - peligros físicos
        H220: 'Gas extremadamente inflamable.',
        H221: 'Gas inflamable.',
        H222: 'Aerosol extremadamente inflamable.',
        H223: 'Aerosol inflamable.',
        H224: 'Líquido y vapores extremadamente inflamables.',
        H225: 'Líquido y vapores muy inflamables.',
        H226: 'Líquidos y vapores inflamables.',
        H228: 'Sólido inflamable.',
        H240: 'Peligro de explosión en caso de calentamiento.',
        H241: 'Peligro de incendio o explosión en caso de calentamiento.',
        H242: 'Peligro de incendio en caso de calentamiento.',
        H250: 'Se inflama espontáneamente en contacto con el aire.',
        H251: 'Se calienta espontáneamente; puede inflamarse.',
        H252: 'Se calienta espontáneamente en grandes cantidades; puede inflamarse.',
        H260: 'En contacto con el agua desprende gases inflamables que pueden inflamarse espontáneamente.',
        H261: 'En contacto con el agua desprende gases inflamables.',
        H270: 'Puede provocar o agravar un incendio; comburente.',
        H271: 'Puede provocar un incendio o una explosión; muy comburente.',
        H272: 'Puede agravar un incendio; comburente.',
        H280: 'Contiene gas a presión; peligro de explosión en caso de calentamiento.',
        H290: 'Puede ser corrosivo para los metales.',

        // Frases H - salud
        H300: 'Mortal en caso de ingestión.',
        H301: 'Tóxico en caso de ingestión.',
        H302: 'Nocivo en caso de ingestión.',
        H304: 'Puede ser mortal en caso de ingestión y penetración en las vías respiratorias.',
        H310: 'Mortal en contacto con la piel.',
        H311: 'Tóxico en contacto con la piel.',
        H312: 'Nocivo en contacto con la piel.',
        H314: 'Provoca quemaduras graves en la piel y lesiones oculares graves.',
        H315: 'Provoca irritación cutánea.',
        H317: 'Puede provocar una reacción alérgica en la piel.',
        H318: 'Provoca lesiones oculares graves.',
        H319: 'Provoca irritación ocular grave.',
        H330: 'Mortal en caso de inhalación.',
        H331: 'Tóxico en caso de inhalación.',
        H332: 'Nocivo en caso de inhalación.',
        H334: 'Puede provocar síntomas de alergia o asma o dificultades respiratorias en caso de inhalación.',
        H335: 'Puede irritar las vías respiratorias.',
        H336: 'Puede provocar somnolencia o vértigo.',
        H340: 'Puede provocar defectos genéticos.',
        H341: 'Se sospecha que provoca defectos genéticos.',
        H350: 'Puede provocar cáncer.',
        H351: 'Se sospecha que provoca cáncer.',
        H360: 'Puede perjudicar la fertilidad o dañar al feto.',
        H361: 'Se sospecha que perjudica la fertilidad o daña al feto.',
        H362: 'Puede perjudicar a los niños alimentados con leche materna.',
        H370: 'Provoca daños en los órganos.',
        H371: 'Puede provocar daños en los órganos.',
        H372: 'Provoca daños en los órganos tras exposiciones prolongadas o repetidas.',
        H373: 'Puede provocar daños en los órganos tras exposiciones prolongadas o repetidas.',

        // Frases H - ambiente
        H400: 'Muy tóxico para los organismos acuáticos.',
        H410: 'Muy tóxico para los organismos acuáticos, con efectos duraderos.',
        H411: 'Tóxico para los organismos acuáticos, con efectos duraderos.',
        H412: 'Nocivo para los organismos acuáticos, con efectos duraderos.',
        H413: 'Puede ser nocivo para los organismos acuáticos, con efectos duraderos.',

        // Combinaciones H frecuentes
        'H302+H312': 'Nocivo en caso de ingestión o en contacto con la piel.',
        'H302+H332': 'Nocivo en caso de ingestión o inhalación.',
        'H312+H332': 'Nocivo en contacto con la piel o inhalación.',
        'H302+H312+H332': 'Nocivo en caso de ingestión, en contacto con la piel o inhalación.',

        // Consejos P - prevención
        P201: 'Solicitar instrucciones especiales antes del uso.',
        P202: 'No manipular la sustancia antes de haber leído y comprendido todas las instrucciones de seguridad.',
        P210: 'Mantener alejado del calor, superficies calientes, chispas, llamas abiertas y otras fuentes de ignición. No fumar.',
        P211: 'No pulverizar sobre una llama abierta u otra fuente de ignición.',
        P220: 'Mantener alejado de la ropa y otros materiales combustibles.',
        P223: 'No permitir el contacto con el agua.',
        P233: 'Mantener el recipiente herméticamente cerrado.',
        P234: 'Conservar únicamente en el embalaje original.',
        P240: 'Toma de tierra y enlace equipotencial del recipiente y del equipo receptor.',
        P241: 'Utilizar material eléctrico, de ventilación o de iluminación antideflagrante.',
        P242: 'Utilizar únicamente herramientas que no produzcan chispas.',
        P243: 'Tomar medidas de precaución contra las descargas electrostáticas.',
        P260: 'No respirar el polvo, el humo, el gas, la niebla, los vapores o el aerosol.',
        P261: 'Evitar respirar el polvo, el humo, el gas, la niebla, los vapores o el aerosol.',
        P264: 'Lavarse concienzudamente tras la manipulación.',
        P270: 'No comer, beber ni fumar durante su utilización.',
        P271: 'Utilizar únicamente en exteriores o en un lugar bien ventilado.',
        P273: 'Evitar su liberación al medio ambiente.',
        P280: 'Llevar guantes, ropa de protección, equipo de protección para los ojos y la cara.',
        P284: 'Llevar equipo de protección respiratoria.',

        // Consejos P - respuesta
        P301: 'EN CASO DE INGESTIÓN:',
        P302: 'EN CASO DE CONTACTO CON LA PIEL:',
        P303: 'EN CASO DE CONTACTO CON LA PIEL o el pelo:',
        P304: 'EN CASO DE INHALACIÓN:',
        P305: 'EN CASO DE CONTACTO CON LOS OJOS:',
        P310: 'Llamar inmediatamente a un CENTRO DE TOXICOLOGÍA o a un médico.',
        P312: 'Llamar a un CENTRO DE TOXICOLOGÍA o a un médico si la persona se encuentra mal.',
        P321: 'Se necesita un tratamiento específico.',
        P330: 'Enjuagarse la boca.',
        P331: 'NO provocar el vómito.',
        P332: 'En caso de irritación cutánea:',
        P337: 'Si persiste la irritación ocular:',
        P338: 'Quitar las lentes de contacto, si lleva y resulta fácil. Seguir aclarando.',
        P351: 'Aclarar cuidadosamente con agua durante varios minutos.',
        P353: 'Aclararse la piel con agua o ducharse.',
        P361: 'Quitar inmediatamente todas las prendas contaminadas.',
        P362: 'Quitar las prendas contaminadas.',
        P364: 'Lavar las prendas contaminadas antes de volver a usarlas.',
        P370: 'En caso de incendio:',
        P378: 'Utilizar medios adecuados para la extinción.',

        // Combinaciones P frecuentes
        'P301+P310': 'EN CASO DE INGESTIÓN: llamar inmediatamente a un CENTRO DE TOXICOLOGÍA o a un médico.',
        'P301+P312': 'EN CASO DE INGESTIÓN: llamar a un CENTRO DE TOXICOLOGÍA o a un médico si la persona se encuentra mal.',
        'P301+P330+P331': 'EN CASO DE INGESTIÓN: enjuagarse la boca. NO provocar el vómito.',
        'P303+P361+P353': 'EN CASO DE CONTACTO CON LA PIEL o el pelo: quitar inmediatamente todas las prendas contaminadas. Aclararse la piel con agua o ducharse.',
        'P304+P340': 'EN CASO DE INHALACIÓN: transportar a la persona al aire libre y mantenerla en una posición que le facilite la respiración.',
        'P305+P351+P338': 'EN CASO DE CONTACTO CON LOS OJOS: aclarar cuidadosamente con agua durante varios minutos. Quitar las lentes de contacto, si lleva y resulta fácil. Seguir aclarando.',
        'P332+P313': 'En caso de irritación cutánea: consultar a un médico.',
        'P337+P313': 'Si persiste la irritación ocular: consultar a un médico.',
        'P370+P378': 'En caso de incendio: utilizar medios adecuados para la extinción.',

        // Consejos P - almacenamiento y eliminación
        P403: 'Almacenar en un lugar bien ventilado.',
        P405: 'Guardar bajo llave.',
        P406: 'Almacenar en un recipiente resistente a la corrosión con revestimiento interior resistente.',
        P410: 'Proteger de la luz solar.',
        P412: 'No exponer a temperaturas superiores a 50 °C.',
        P501: 'Eliminar el contenido o el recipiente conforme a la normativa local, regional, nacional e internacional.',
        'P403+P233': 'Almacenar en un lugar bien ventilado. Mantener el recipiente herméticamente cerrado.',
        'P403+P235': 'Almacenar en un lugar bien ventilado. Mantener en lugar fresco.',
        'P405+P501': 'Guardar bajo llave. Eliminar el contenido o el recipiente conforme a la normativa aplicable.',
    };

    const HAZARD_PRIORITY = {
        H300: 1, H310: 1, H330: 1,
        H340: 2, H350: 2, H360: 2,
        H314: 3, H318: 4,
        H370: 5, H372: 6,
        H304: 7,
        H224: 8, H225: 9, H226: 10,
        H260: 11, H261: 12,
        H270: 13, H271: 13, H272: 14,
        H301: 15, H311: 15, H331: 15,
        H302: 20, H312: 20, H332: 20,
        H315: 25, H319: 25, H335: 26, H336: 27,
        H400: 30, H410: 31, H411: 32, H412: 33, H413: 34,
    };

    const PREFERRED_P_CODES = [
        'P280', 'P210', 'P260', 'P261', 'P271', 'P273',
        'P301+P330+P331', 'P303+P361+P353', 'P304+P340', 'P305+P351+P338',
        'P310', 'P312', 'P370+P378', 'P403+P235', 'P403+P233', 'P405', 'P501',
    ];

    let _generatedRows = [];

    function sleep(ms) {
        return new Promise((resolve) => setTimeout(resolve, ms));
    }

    async function fetchJson(url, errorMessage) {
        const response = await fetch(url, {
            method: 'GET',
            headers: { Accept: 'application/json' },
        });
        if (!response.ok) {
            throw new Error(`${errorMessage}. Código HTTP: ${response.status}`);
        }
        return response.json();
    }

    async function getCidFromQuery(query) {
        const encodedQuery = encodeURIComponent(query.trim());
        const url = `${PUBCHEM_BASE}/pug/compound/name/${encodedQuery}/cids/JSON`;
        const data = await fetchJson(url, 'No se encontró CID para la sustancia en PubChem');
        const cid = data?.IdentifierList?.CID?.[0];
        if (!cid) {
            throw new Error('PubChem no devolvió un CID válido.');
        }
        return cid;
    }

    async function getGhsClassification(cid) {
        const url = `${PUBCHEM_BASE}/pug_view/data/compound/${cid}/JSON?heading=GHS+Classification`;
        return fetchJson(url, 'No se pudo obtener la clasificación GHS desde PubChem');
    }

    async function getSynonyms(cid) {
        const url = `${PUBCHEM_BASE}/pug/compound/cid/${cid}/synonyms/JSON`;
        try {
            const data = await fetchJson(url, 'No se pudieron obtener sinónimos');
            return data?.InformationList?.Information?.[0]?.Synonym || [];
        } catch {
            return [];
        }
    }

    function isValidCas(cas) {
        if (!/^\d{2,7}-\d{2}-\d$/.test(cas)) return false;
        const digits = cas.replace(/-/g, '');
        const checkDigit = Number(digits.at(-1));
        const body = digits.slice(0, -1).split('').reverse();
        const sum = body.reduce((acc, digit, index) => acc + Number(digit) * (index + 1), 0);
        return sum % 10 === checkDigit;
    }

    function extractCasFromSynonyms(synonyms, originalQuery) {
        const cleanQuery = originalQuery.trim();
        if (isValidCas(cleanQuery)) return cleanQuery;
        const cas = synonyms.find((item) => isValidCas(String(item).trim()));
        return cas || 'No identificado';
    }

    function collectStringsDeep(value, output = []) {
        if (value === null || value === undefined) return output;
        if (typeof value === 'string') {
            output.push(value);
            return output;
        }
        if (Array.isArray(value)) {
            for (const item of value) collectStringsDeep(item, output);
            return output;
        }
        if (typeof value === 'object') {
            for (const item of Object.values(value)) collectStringsDeep(item, output);
        }
        return output;
    }

    function normalizeCodeExpression(expression) {
        const compact = String(expression).replace(/\s+/g, '').toUpperCase();
        const parts = compact.split('+');
        let currentPrefix = '';
        const normalizedParts = parts.map((part) => {
            if (/^[HP]/.test(part)) {
                currentPrefix = part[0];
                return part;
            }
            return `${currentPrefix}${part}`;
        });
        return normalizedParts.join('+');
    }

    function getCodeExpressionsFromText(text) {
        const regex = /\b[HP]\d{3}[A-Z]?(?:\s*\+\s*(?:[HP])?\d{3}[A-Z]?)*\b/g;
        const matches = String(text).match(regex) || [];
        return matches.map(normalizeCodeExpression);
    }

    function splitCodeExpression(codeExpression) {
        return String(codeExpression)
            .split('+')
            .map((part) => part.trim().toUpperCase())
            .filter(Boolean);
    }

    function buildCodeRegex(codeExpression) {
        const parts = splitCodeExpression(codeExpression);
        const flexible = parts
            .map((part) => part.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'))
            .join('\\s*\\+\\s*');
        return new RegExp(flexible, 'i');
    }

    function extractStatementNearCode(rawText, codeExpression) {
        const compactText = String(rawText)
            .replace(/\s+/g, ' ')
            .replace(/\u00A0/g, ' ')
            .trim();
        const codeRegex = buildCodeRegex(codeExpression);
        const match = compactText.match(codeRegex);
        if (!match || match.index === undefined) return '';

        let segment = compactText.slice(match.index, match.index + 300);
        segment = segment
            .replace(codeRegex, '')
            .replace(/^[:;,\-\s()[\]{}0-9%.]+/, '')
            .replace(/\s+/g, ' ')
            .trim();

        const sentenceEnd = segment.search(/\.\s/);
        if (sentenceEnd > 20) {
            segment = segment.slice(0, sentenceEnd + 1);
        }
        return segment;
    }

    function extractCodesFromGhsJson(ghsJson) {
        const allStrings = collectStringsDeep(ghsJson);
        const codes = new Map();
        for (const rawText of allStrings) {
            const expressions = getCodeExpressionsFromText(rawText);
            for (const expression of expressions) {
                if (!codes.has(expression)) {
                    codes.set(expression, {
                        code: expression,
                        rawText,
                        englishText: extractStatementNearCode(rawText, expression),
                    });
                }
            }
        }
        return { codes, allStrings };
    }

    function getLocalSpanishText(codeExpression) {
        if (SGA_ES[codeExpression]) return SGA_ES[codeExpression];
        const parts = splitCodeExpression(codeExpression);
        const translatedParts = parts.map((part) => SGA_ES[part]).filter(Boolean);
        if (translatedParts.length === parts.length && translatedParts.length > 0) {
            return translatedParts.join(' ');
        }
        return '';
    }

    async function translateBriefTextToSpanish(text) {
        const cleanText = String(text || '').trim();
        if (!cleanText) return '';
        try {
            const url = `https://api.mymemory.translated.net/get?q=${encodeURIComponent(cleanText)}&langpair=en|es`;
            const data = await fetchJson(url, 'No se pudo traducir el texto');
            return data?.responseData?.translatedText || cleanText;
        } catch {
            return cleanText;
        }
    }

    async function resolveStatementInSpanish(codeInfo) {
        const localText = getLocalSpanishText(codeInfo.code);
        if (localText) return `${codeInfo.code}: ${localText}`;
        const translated = await translateBriefTextToSpanish(codeInfo.englishText || codeInfo.rawText);
        return `${codeInfo.code}: ${translated || 'Texto no disponible en español.'}`;
    }

    function getHazardPriority(codeExpression) {
        const parts = splitCodeExpression(codeExpression);
        const priorities = parts.map((part) => HAZARD_PRIORITY[part] ?? 999);
        return Math.min(...priorities);
    }

    function selectTopHazardCodes(codesMap) {
        return Array.from(codesMap.values())
            .filter((item) => item.code.startsWith('H'))
            .sort((a, b) => {
                const pa = getHazardPriority(a.code);
                const pb = getHazardPriority(b.code);
                return pa !== pb ? pa - pb : a.code.localeCompare(b.code);
            })
            .slice(0, 2);
    }

    function selectPrecautionCodes(codesMap) {
        const pCodes = Array.from(codesMap.values()).filter((item) => item.code.startsWith('P'));
        const selected = [];
        for (const preferred of PREFERRED_P_CODES) {
            const match = pCodes.find((item) => item.code === preferred);
            if (match) selected.push(match);
            if (selected.length >= 3) return selected;
        }
        for (const item of pCodes) {
            if (!selected.some((s) => s.code === item.code)) selected.push(item);
            if (selected.length >= 3) break;
        }
        return selected;
    }

    function extractSignalWord(allStrings, selectedHazards) {
        const joined = allStrings.join(' ').toLowerCase();
        if (joined.includes('danger')) return 'Peligro';
        if (joined.includes('warning')) return 'Atención';
        const severe = selectedHazards.some((item) => getHazardPriority(item.code) <= 15);
        if (severe) return 'Peligro';
        if (selectedHazards.length > 0) return 'Atención';
        return 'Sin clasificar';
    }

    function assignShelfColor(hazardCodes) {
        const expanded = hazardCodes.flatMap((item) => splitCodeExpression(item.code));
        const has = (...codes) => codes.some((c) => expanded.includes(c));
        if (has('H220', 'H221', 'H222', 'H223', 'H224', 'H225', 'H226', 'H228', 'H240', 'H241', 'H242', 'H250', 'H251', 'H252', 'H260', 'H261')) return 'ROJO';
        if (has('H314', 'H318', 'H290')) return 'BLANCO';
        if (has('H270', 'H271', 'H272')) return 'AMARILLO';
        if (has('H300', 'H301', 'H310', 'H311', 'H330', 'H331', 'H340', 'H350', 'H360', 'H370', 'H372')) return 'AZUL';
        if (has('H400', 'H410', 'H411', 'H412', 'H413')) return 'GRIS';
        if (expanded.length > 0) return 'VERDE';
        return 'SIN COLOR';
    }

    function shelfBadgeStyle(colorName) {
        const map = {
            ROJO: 'bg-rose-500/15 text-rose-400 border-rose-500/35',
            BLANCO: 'bg-slate-200 text-slate-900 border-slate-300',
            AMARILLO: 'bg-amber-500/15 text-amber-400 border-amber-500/35',
            AZUL: 'bg-sky-500/15 text-sky-400 border-sky-500/35',
            GRIS: 'bg-slate-500/20 text-slate-300 border-slate-500/35',
            VERDE: 'bg-emerald-500/15 text-emerald-400 border-emerald-500/35',
        };
        return map[colorName] || 'bg-slate-500/15 text-slate-400 border-slate-500/30';
    }

    function calculateColumnWidths(rows) {
        const headers = ['Sustancia', 'CAS', 'Palabra_Advertencia', 'Indicacion_H1', 'Indicacion_H2', 'Consejo_P', 'Color_Anaquel'];
        return headers.map((header) => {
            const maxLen = rows.reduce((max, row) => Math.max(max, String(row[header] || '').length), header.length);
            return { wch: Math.min(Math.max(maxLen + 2, 16), 80) };
        });
    }

    function exportToExcel(rows) {
        if (typeof XLSX === 'undefined') {
            throw new Error('La librería SheetJS (XLSX) no está cargada en esta página.');
        }
        const worksheet = XLSX.utils.json_to_sheet(rows);
        worksheet['!cols'] = calculateColumnWidths(rows);
        const workbook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(workbook, worksheet, 'Etiquetas SGA');
        XLSX.writeFile(workbook, OUTPUT_FILE);
    }

    window.renderSgaLabelsView = async function (container) {
        container.innerHTML = `
            <div class="space-y-6 animate-fade-in">
                <div class="glass-card p-5 sm:p-7">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 border-b border-white/10 pb-5 mb-5">
                        <div>
                            <span class="inline-flex items-center gap-1.5 text-2xs font-bold uppercase tracking-widest text-teal-400 bg-teal-500/10 border border-teal-500/25 px-2.5 py-1 rounded-md">
                                <i data-lucide="tag" class="w-3.5 h-3.5"></i>
                                SGA / GHS Automation
                            </span>
                            <h2 class="text-xl sm:text-2xl font-black tracking-tight mt-2">Generador de Etiquetas SGA Automatizado</h2>
                            <p class="text-xs sm:text-sm text-slate-400 mt-1 max-w-3xl">
                                Consulta una sustancia por nombre en inglés o número CAS desde PubChem, traduce indicaciones H y consejos P al español, asigna el color de anaquel y exporta la plantilla Excel (.xlsx).
                            </p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" id="sga-export-batch-btn" class="hidden glass-btn px-4 py-2.5 rounded-lg text-xs font-bold flex items-center gap-2 cursor-pointer text-teal-400 border-teal-500/40">
                                <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                                <span>Descargar Lote Excel (<span id="sga-batch-count">0</span>)</span>
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-end">
                        <div class="lg:col-span-4">
                            <label for="sga-local-select" class="block text-2xs font-bold uppercase tracking-wider text-slate-400 mb-1.5">
                                Cargar reactivo del inventario local (opcional)
                            </label>
                            <select id="sga-local-select" class="w-full glass-input px-3.5 py-2.5 text-xs sm:text-sm font-semibold">
                                <option value="">-- Seleccionar de LabKeep --</option>
                            </select>
                        </div>
                        <div class="lg:col-span-5">
                            <label for="sga-query-input" class="block text-2xs font-bold uppercase tracking-wider text-slate-400 mb-1.5">
                                Nombre de la sustancia (inglés) o número CAS
                            </label>
                            <input
                                id="sga-query-input"
                                type="text"
                                placeholder="Ej. acetone, ethanol, sulfuric acid, 64-17-5"
                                class="w-full glass-input px-3.5 py-2.5 text-xs sm:text-sm font-semibold"
                            />
                        </div>
                        <div class="lg:col-span-3 flex gap-2">
                            <button
                                type="button"
                                id="sga-generate-btn"
                                class="flex-1 bg-teal-600 hover:bg-teal-500 disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold text-xs sm:text-sm px-4 py-2.5 rounded-lg transition flex items-center justify-center gap-2 cursor-pointer"
                            >
                                <i data-lucide="search" class="w-4 h-4"></i>
                                <span>Buscar y exportar</span>
                            </button>
                        </div>
                    </div>

                    <div class="mt-5 rounded-xl border border-white/10 bg-slate-950/30 p-4" id="sga-status-box">
                        <div class="flex items-center gap-2.5">
                            <div id="sga-status-dot" class="h-2.5 w-2.5 rounded-full bg-slate-400 shrink-0"></div>
                            <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-300">Estatus de consulta</h3>
                        </div>
                        <p id="sga-status-text" class="mt-2 text-xs sm:text-sm font-semibold text-slate-200">
                            Esperando consulta...
                        </p>
                        <ul id="sga-status-log" class="mt-2.5 space-y-1 text-2xs sm:text-xs text-slate-400 font-mono"></ul>
                    </div>
                </div>

                <div id="sga-preview-section" class="hidden glass-table-container">
                    <div class="px-5 py-3.5 border-b border-white/10 flex items-center justify-between">
                        <h3 class="text-sm font-extrabold flex items-center gap-2">
                            <i data-lucide="table" class="w-4 h-4 text-teal-400"></i>
                            <span>Vista previa de etiquetas generadas</span>
                        </h3>
                        <button type="button" id="sga-clear-btn" class="text-2xs font-bold text-slate-400 hover:text-rose-400 transition cursor-pointer">
                            Limpiar tabla
                        </button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="glass-table w-full text-left text-xs sm:text-sm">
                            <thead>
                                <tr>
                                    <th class="px-4 py-3">Sustancia</th>
                                    <th class="px-4 py-3">CAS</th>
                                    <th class="px-4 py-3">Palabra</th>
                                    <th class="px-4 py-3">Indicación H1</th>
                                    <th class="px-4 py-3">Indicación H2</th>
                                    <th class="px-4 py-3">Consejo P</th>
                                    <th class="px-4 py-3">Anaquel</th>
                                </tr>
                            </thead>
                            <tbody id="sga-preview-body" class="divide-y divide-white/5"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        `;

        if (window.lucide) window.lucide.createIcons();

        const localSelect = document.getElementById('sga-local-select');
        const queryInput = document.getElementById('sga-query-input');
        const generateBtn = document.getElementById('sga-generate-btn');
        const exportBatchBtn = document.getElementById('sga-export-batch-btn');
        const batchCountEl = document.getElementById('sga-batch-count');
        const clearBtn = document.getElementById('sga-clear-btn');
        const statusDot = document.getElementById('sga-status-dot');
        const statusText = document.getElementById('sga-status-text');
        const statusLog = document.getElementById('sga-status-log');
        const previewSection = document.getElementById('sga-preview-section');
        const previewBody = document.getElementById('sga-preview-body');

        // Cargar reactivos locales para autocompletado rápido
        try {
            const res = await fetch('/api/substances').then((r) => r.json());
            if (res.status === 'success' && Array.isArray(res.data)) {
                res.data.forEach((s) => {
                    const opt = document.createElement('option');
                    const cas = (s.cas_number || '').trim();
                    const validCas = isValidCas(cas) ? cas : '';
                    opt.value = validCas || (s.name || '').trim();
                    opt.textContent = validCas ? `${s.name} (CAS: ${validCas})` : s.name;
                    localSelect.appendChild(opt);
                });
            }
        } catch {
        }

        localSelect.addEventListener('change', () => {
            if (localSelect.value) {
                queryInput.value = localSelect.value;
            }
        });

        function setStatus(message, type = 'info') {
            statusText.textContent = message;
            const colorMap = {
                info: 'bg-sky-500',
                success: 'bg-emerald-500',
                warning: 'bg-amber-500',
                error: 'bg-rose-500',
                idle: 'bg-slate-400',
            };
            statusDot.className = `h-2.5 w-2.5 rounded-full shrink-0 ${colorMap[type] || colorMap.info}`;
            const li = document.createElement('li');
            li.textContent = `> ${message}`;
            statusLog.appendChild(li);
        }

        function renderPreviewTable() {
            previewBody.innerHTML = '';
            if (_generatedRows.length === 0) {
                previewSection.classList.add('hidden');
                exportBatchBtn.classList.add('hidden');
                return;
            }

            _generatedRows.forEach((row) => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td class="px-4 py-3 font-bold">${escHtml(row.Sustancia)}</td>
                    <td class="px-4 py-3 font-mono text-xs tabular-nums">${escHtml(row.CAS)}</td>
                    <td class="px-4 py-3 font-bold">${escHtml(row.Palabra_Advertencia)}</td>
                    <td class="px-4 py-3 max-w-xs">${escHtml(row.Indicacion_H1)}</td>
                    <td class="px-4 py-3 max-w-xs">${escHtml(row.Indicacion_H2)}</td>
                    <td class="px-4 py-3 max-w-md">${escHtml(row.Consejo_P)}</td>
                    <td class="px-4 py-3"><span class="px-2 py-0.5 text-2xs font-extrabold rounded border ${shelfBadgeStyle(row.Color_Anaquel)}">${escHtml(row.Color_Anaquel)}</span></td>
                `;
                previewBody.appendChild(tr);
            });

            previewSection.classList.remove('hidden');
            exportBatchBtn.classList.remove('hidden');
            batchCountEl.textContent = String(_generatedRows.length);
        }

        if (_generatedRows.length > 0) {
            renderPreviewTable();
        }

        async function runSgaGeneration() {
            const query = queryInput.value.trim();
            if (!query) {
                setStatus('Ingresa un nombre de sustancia o número CAS.', 'warning');
                return;
            }

            generateBtn.disabled = true;
            statusLog.innerHTML = '';
            setStatus('Conectando a la API de PubChem...', 'info');

            try {
                await sleep(100);
                const cid = await getCidFromQuery(query);
                setStatus(`CID encontrado en PubChem: ${cid}`, 'success');

                setStatus('Extrayendo clasificación GHS...', 'info');
                const ghsJson = await getGhsClassification(cid);

                setStatus('Buscando sinónimos y número CAS...', 'info');
                const synonyms = await getSynonyms(cid);
                const cas = extractCasFromSynonyms(synonyms, query);

                setStatus('Parseando códigos H y P...', 'info');
                const { codes, allStrings } = extractCodesFromGhsJson(ghsJson);
                if (codes.size === 0) {
                    throw new Error('No se detectaron frases H o P en la clasificación GHS disponible para esta sustancia.');
                }

                const selectedHazards = selectTopHazardCodes(codes);
                const selectedPrecautions = selectPrecautionCodes(codes);

                setStatus('Traduciendo frases al español...', 'info');
                const hazardStatements = await Promise.all(selectedHazards.map(resolveStatementInSpanish));
                const precautionStatements = await Promise.all(selectedPrecautions.map(resolveStatementInSpanish));

                const row = {
                    Sustancia: ghsJson?.Record?.RecordTitle || query,
                    CAS: cas,
                    Palabra_Advertencia: extractSignalWord(allStrings, selectedHazards),
                    Indicacion_H1: hazardStatements[0] || 'No disponible',
                    Indicacion_H2: hazardStatements[1] || 'No disponible',
                    Consejo_P: precautionStatements.join(' | ') || 'No disponible',
                    Color_Anaquel: assignShelfColor(selectedHazards),
                };

                _generatedRows.unshift(row);
                renderPreviewTable();

                setStatus('Generando archivo Excel...', 'info');
                exportToExcel([row]);
                setStatus(`Excel generado correctamente: ${OUTPUT_FILE}`, 'success');
            } catch (err) {
                setStatus(err.message || 'Ocurrió un error inesperado.', 'error');
            } finally {
                generateBtn.disabled = false;
            }
        }

        generateBtn.addEventListener('click', runSgaGeneration);
        queryInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') runSgaGeneration();
        });
        exportBatchBtn.addEventListener('click', () => {
            if (_generatedRows.length > 0) {
                exportToExcel(_generatedRows);
                if (typeof showToast === 'function') {
                    showToast(`Exportadas ${_generatedRows.length} etiquetas a ${OUTPUT_FILE}`, 'success');
                }
            }
        });
        clearBtn.addEventListener('click', () => {
            _generatedRows = [];
            renderPreviewTable();
        });
    };
})();
