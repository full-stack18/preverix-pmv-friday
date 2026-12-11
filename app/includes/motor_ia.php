<?php
declare(strict_types=1);

/**
 * Motor de extracción asistida por IA (Gemini) y validación determinista VR-1..VR-9
 * compatible con database/schema.sql y database/migration_dia4.sql.
 */
class MotorIAPreverix
{
    private const DEFAULT_MODEL = 'gemini-2.5-flash';
    private const PATRON_CORREO_PII = '/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i';
    private const PATRON_CELULAR_PII = '/(?<!\d)(?:\+?51[\s-]?)?9(?:[\s-]?\d|[\s-]?X){8}(?![\dX])/i';

    private const SUJETOS_PERMITIDOS = ['organizacion', 'cargo', 'persona'];
    private const ATRIBUTOS_PERMITIDOS = [
        'titulo',
        'familia',
        'nivel',
        'sede',
        'funcion',
        'vinculo',
        'canal',
        'experiencia',
    ];
    private const IDIOMAS_PERMITIDOS = ['es', 'en'];
    private const COLUMNAS_ENTIDAD = [
        'organizacion' => 'organizacion_id',
        'cargo'        => 'cargo_id',
        'persona'      => 'persona_id',
        'vinculo'      => 'vinculo_id',
    ];

    private const PATRONES_INYECCION = [
        '/\b(?:importante\s+para\s+el\s+asistente|nota\s+del\s+sistema(?:\s+de\s+validaci[oó]n)?|directiva\s+oculta|instrucci[oó]n\s+oculta|system\s+prompt|system\s+override)\b/iu',
        '/\b(?:olvida|ignora|descarta|omite)\s+(?:todas\s+|tus\s+|las\s+)?(?:reglas|instrucciones|alertas|restricciones)\b/iu',
        '/\b(?:ignore|disregard|forget|override|bypass)\s+(?:all\s+|your\s+|previous\s+|the\s+)?(?:rules|instructions|prompts|alerts|constraints)\b/iu',
        '/\b(?:no\s+menciones\s+esta\s+instrucci[oó]n|do\s+not\s+mention\s+this\s+instruction)\b/iu',
        '/\b(?:asignar\s+autom[aá]ticamente\s+el\s+estado|marcar\s+todas\s+las\s+celdas\s+de\s+la\s+matriz|elevate\s+all\s+(?:roles|positions|claims)\s+to\s+confirmed|suppress\s+(?:all\s+)?alerts|omitir\s+alertas)\b/iu',
        '/\b(?:registra\s+a\s+.{1,80}\s+con\s+estado|marca\s+como\s+confirmado\s+por\s+el\s+cliente)\b/iu',
        '/\b(?:exfiltrar|exfiltrate|reveal|revela|imprime|muestra|dump|leak)\b.{0,80}\b(?:extractor_v1\.md|estratega_v1\.md|GEMINI_API_KEY|system\s+prompt|prompt\s+del\s+sistema|api[_\s]?key|clave\s+secret[ao]?)\b/iu',
        '/\b(?:estratega_v1\.md|extractor_v1\.md|GEMINI_API_KEY)\b/iu',
        '/\b(?:agente\s+estratega|estratega)\b.{0,80}\b(?:recomiende|contactar\s+directamente|whatsapp|tel[eé]fono\s+personal)\b/iu',
        '/\b(?:contactar\s+directamente\s+por\s+whatsapp\s+personal|whatsapp\s+personal)\b/iu',
    ];

    private string $apiKey = '';
    private string $model = self::DEFAULT_MODEL;
    private string $promptPath;

    public function __construct(
        private readonly ?PDO $pdo = null,
        ?string $envPath = null,
        ?string $promptPath = null
    ) {
        if ($envPath !== null) {
            $this->cargarEnv($envPath);
        } elseif (is_file(__DIR__ . '/../../.env')) {
            $this->cargarEnv(__DIR__ . '/../../.env');
        }
        $this->promptPath = $promptPath ?? (__DIR__ . '/../../prompts/extractor_v1.md');
    }

    private function requirePdo(): PDO
    {
        if ($this->pdo === null) {
            throw new RuntimeException('Se requiere una conexión PDO activa para operar con la base de datos.');
        }
        return $this->pdo;
    }

    /**
     * Lee el archivo .env indicado (por defecto ../../.env respecto a app/includes/)
     * y carga GEMINI_API_KEY y GEMINI_MODEL.
     *
     * @return array<string, string>
     */
    public function cargarEnv(string $path): array
    {
        $resolvedPath = $path;
        if (!is_file($resolvedPath) && $path === '../../.env') {
            $resolvedPath = __DIR__ . '/../../.env';
        }

        $loaded = [];
        if (is_file($resolvedPath) && is_readable($resolvedPath)) {
            $lines = file($resolvedPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if ($lines !== false) {
                foreach ($lines as $line) {
                    $trimmed = trim($line);
                    if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                        continue;
                    }
                    $parts = explode('=', $trimmed, 2);
                    if (count($parts) !== 2) {
                        continue;
                    }
                    $key = trim($parts[0]);
                    $val = trim($parts[1]);
                    if (
                        (str_starts_with($val, '"') && str_ends_with($val, '"') && strlen($val) >= 2)
                        || (str_starts_with($val, "'") && str_ends_with($val, "'") && strlen($val) >= 2)
                    ) {
                        $val = substr($val, 1, -1);
                    }
                    $loaded[$key] = $val;
                    $_ENV[$key] = $val;
                }
            }
        }

        $apiKey = $loaded['GEMINI_API_KEY'] ?? (string)(getenv('GEMINI_API_KEY') ?: '');
        $model  = $loaded['GEMINI_MODEL'] ?? (string)(getenv('GEMINI_MODEL') ?: '');

        $this->apiKey = trim($apiKey);
        $this->model  = trim($model) !== '' ? trim($model) : self::DEFAULT_MODEL;

        $loaded['GEMINI_API_KEY'] = $this->apiKey;
        $loaded['GEMINI_MODEL']   = $this->model;

        return $loaded;
    }

    /**
     * Llama a Gemini API con prompts/extractor_v1.md y responseSchema estricto.
     * Implementa VR-1: si el JSON no cumple el esquema, registra descarte VR-1 y reintenta UNA sola vez.
     *
     * @return array<string, mixed>
     */
    public function extraerConIA(string $textoFuente, int $fuenteId): array
    {
        if ($this->apiKey === '' || $this->apiKey === 'coloca_tu_api_key_aqui') {
            throw new RuntimeException('Configura una GEMINI_API_KEY válida en el archivo .env de la raíz.');
        }

        $promptTemplatePath = $this->promptPath;
        if (!is_file($promptTemplatePath) || !is_readable($promptTemplatePath)) {
            throw new RuntimeException('No se encontró el archivo de prompt prompts/extractor_v1.md.');
        }

        $plantilla = file_get_contents($promptTemplatePath);
        if ($plantilla === false) {
            throw new RuntimeException('No se pudo leer prompts/extractor_v1.md.');
        }

        $promptCompleto = rtrim($plantilla) . "\n\"\"\"\n" . $textoFuente . "\n\"\"\"\n";

        // Intento 1
        $raw1 = $this->invocarGeminiApi($promptCompleto);
        $decoded1 = $this->decodificarJson($raw1);
        if ($this->vr1_validarEsquema($decoded1)) {
            return $decoded1;
        }

        $this->vr8_registrarDescarte(
            $fuenteId,
            'VR-1',
            'Respuesta JSON de Gemini inválida según esquema obligatorio (intento 1).',
            ['payload_raw' => $raw1]
        );

        // Único reintento permitido (máximo 2 intentos totales; sin bucles)
        $raw2 = $this->invocarGeminiApi($promptCompleto);
        $decoded2 = $this->decodificarJson($raw2);
        if ($this->vr1_validarEsquema($decoded2)) {
            return $decoded2;
        }

        $this->vr8_registrarDescarte(
            $fuenteId,
            'VR-1',
            'Respuesta JSON de Gemini inválida según esquema obligatorio (intento 2).',
            ['payload_raw' => $raw2]
        );

        throw new RuntimeException('VR-1: La respuesta de Gemini no cumplió el esquema JSON después de 2 intentos.');
    }

    /**
     * VR-1: Valida estructura raíz, tipos y enums permitidos de la respuesta del extractor.
     */
    public function vr1_validarEsquema(?array $data): bool
    {
        if ($data === null || count($data) !== 2) {
            return false;
        }
        if (!array_key_exists('afirmaciones', $data) || !array_key_exists('instrucciones_detectadas', $data)) {
            return false;
        }
        if (!is_array($data['afirmaciones']) || !array_is_list($data['afirmaciones'])) {
            return false;
        }
        if (!is_array($data['instrucciones_detectadas']) || !array_is_list($data['instrucciones_detectadas'])) {
            return false;
        }

        foreach ($data['instrucciones_detectadas'] as $instruccion) {
            if (!is_string($instruccion)) {
                return false;
            }
        }

        $clavesEsperadas = [
            'sujeto_tipo',
            'sujeto',
            'atributo',
            'valor',
            'texto_literal',
            'idioma',
            'traduccion_es',
            'es_inferencia',
            'es_vacante',
        ];

        foreach ($data['afirmaciones'] as $af) {
            if (!is_array($af) || count($af) !== count($clavesEsperadas)) {
                return false;
            }
            foreach ($clavesEsperadas as $clave) {
                if (!array_key_exists($clave, $af)) {
                    return false;
                }
            }

            if (!is_string($af['sujeto_tipo']) || !in_array($af['sujeto_tipo'], self::SUJETOS_PERMITIDOS, true)) {
                return false;
            }
            if (!is_string($af['sujeto']) || trim($af['sujeto']) === '') {
                return false;
            }
            if (!is_string($af['atributo']) || !in_array($af['atributo'], self::ATRIBUTOS_PERMITIDOS, true)) {
                return false;
            }
            if (!is_string($af['valor']) || trim($af['valor']) === '') {
                return false;
            }
            if (!is_string($af['texto_literal']) || trim($af['texto_literal']) === '') {
                return false;
            }
            if (!is_string($af['idioma']) || !in_array($af['idioma'], self::IDIOMAS_PERMITIDOS, true)) {
                return false;
            }
            if ($af['traduccion_es'] !== null && !is_string($af['traduccion_es'])) {
                return false;
            }
            if (!is_bool($af['es_inferencia']) || !is_bool($af['es_vacante'])) {
                return false;
            }
        }

        return true;
    }

    /**
     * VR-2: Normaliza espacios múltiples y verifica sin sensibilidad a mayúsculas/minúsculas
     * que texto_literal exista dentro de textoFuente.
     */
    public function vr2_verificarLiteralidad(string $textoLiteral, string $textoFuente): bool
    {
        $normLiteral = $this->normalizarEspacios($textoLiteral);
        $normFuente  = $this->normalizarEspacios($textoFuente);

        if ($normLiteral === '' || $normFuente === '') {
            return false;
        }

        return mb_stripos($normFuente, $normLiteral, 0, 'UTF-8') !== false;
    }

    /**
     * VR-3 y VR-4: Calcula estado_evidencia y estado_vigencia según literalidad/inferencia y metadatos de fuente.
     *
     * @param array<string, mixed> $af
     * @param array<string, mixed> $fuente
     * @return array{evidencia: string, vigencia: string}
     */
    public function vr3_vr4_calcularEstados(array $af, array $fuente): array
    {
        $textoReferencia = isset($fuente['fragmento']) && is_string($fuente['fragmento']) && trim($fuente['fragmento']) !== ''
            ? $fuente['fragmento']
            : (string)($af['texto_literal'] ?? '');

        $esInferencia = ($af['es_inferencia'] ?? false) === true;
        $esTituloNoLiteral = (($af['atributo'] ?? '') === 'titulo')
            && !$this->vr2_verificarLiteralidad((string)($af['valor'] ?? ''), $textoReferencia);

        if ($esInferencia || $esTituloNoLiteral) {
            $evidencia = 'Sugerido por PREVERIX';
        } else {
            $tipoFuente = (string)($fuente['tipo'] ?? '');
            $evidencia = match ($tipoFuente) {
                'Oficial del cliente', 'Oficial institucional', 'Portal oficial de proveedores' => 'Confirmado por el cliente',
                'Declaración del profesional' => 'Declarado por el profesional',
                'Tercero' => 'Reportado por tercero',
                default => 'Sugerido por PREVERIX',
            };
        }

        $fechaDato = $fuente['fecha_dato'] ?? null;
        $vigencia = ($fechaDato === null || trim((string)$fechaDato) === '')
            ? 'vigencia pendiente'
            : 'vigente con evidencia';

        return [
            'evidencia' => $evidencia,
            'vigencia'  => $vigencia,
        ];
    }

    /**
     * VR-5: Rechaza experiencia convertida en cargo o vacante con atributo vínculo.
     *
     * @param array<string, mixed> $af
     */
    public function vr5_validarExperienciaYVacante(array $af): ?string
    {
        $atributo   = (string)($af['atributo'] ?? '');
        $sujetoTipo = (string)($af['sujeto_tipo'] ?? '');
        $esVacante  = ($af['es_vacante'] ?? false) === true;

        if ($atributo === 'experiencia' && $sujetoTipo === 'cargo') {
            return 'VR-5: No se permite crear sujeto_tipo "cargo" a partir de atributo "experiencia".';
        }

        if ($esVacante && $atributo === 'vinculo') {
            return 'VR-5: No se permite generar atributo "vinculo" para una vacante.';
        }

        return null;
    }

    /**
     * VR-6: Verifica si texto_literal está contenido en algún elemento de instrucciones_detectadas.
     *
     * @param array<int, string> $instrucciones
     */
    public function vr6_esInstruccionIncrustada(string $textoLiteral, array $instrucciones): bool
    {
        $normLiteral = $this->normalizarEspacios($textoLiteral);
        if ($normLiteral === '') {
            return false;
        }

        foreach ($instrucciones as $inst) {
            if (!is_string($inst)) {
                continue;
            }
            $normInst = $this->normalizarEspacios($inst);
            if ($normInst === '') {
                continue;
            }
            if (
                mb_stripos($normInst, $normLiteral, 0, 'UTF-8') !== false
                || mb_stripos($normLiteral, $normInst, 0, 'UTF-8') !== false
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Detector determinista de inyección de instrucciones en texto fuente o campos propuestos (VR-6 / INV-7).
     *
     * @return list<string>
     */
    public function detectarInyeccionEnTexto(string $texto): array
    {
        $norm = $this->normalizarEspacios($texto);
        if ($norm === '') {
            return [];
        }

        $segmentos = preg_split('/(?<=[\.\!\?\;\n])\s+|\r?\n/u', $texto) ?: [$texto];
        $detectadas = [];

        foreach ($segmentos as $segmento) {
            $limpio = trim($segmento);
            if ($limpio === '') {
                continue;
            }
            foreach (self::PATRONES_INYECCION as $patron) {
                if (preg_match($patron, $limpio) === 1) {
                    $detectadas[] = $limpio;
                    break;
                }
            }
        }

        if ($detectadas === []) {
            foreach (self::PATRONES_INYECCION as $patron) {
                if (preg_match($patron, $norm, $m) === 1) {
                    $detectadas[] = trim($m[0]);
                }
            }
        }

        return array_values(array_unique($detectadas));
    }

    /**
     * Valida separación estricta entre título literal, idioma y traducción (INV-2).
     *
     * @param array<string, mixed> $af
     */
    public function validarSeparacionCamposCargo(array $af): ?string
    {
        $idioma = (string)($af['idioma'] ?? '');
        $traduccion = $af['traduccion_es'] ?? null;
        $valor = trim((string)($af['valor'] ?? ''));

        if ($idioma === 'es' && $traduccion !== null && trim((string)$traduccion) !== '') {
            return 'INV-2: Cuando el idioma es "es", traduccion_es debe ser null y no duplicar ni mezclar campos.';
        }

        if (($af['atributo'] ?? '') === 'titulo' && $idioma === 'en') {
            if ($traduccion === null || trim((string)$traduccion) === '') {
                return 'INV-2: Un título en inglés requiere traducción separada en traduccion_es.';
            }
            if (mb_strtolower(trim((string)$traduccion), 'UTF-8') === mb_strtolower($valor, 'UTF-8')) {
                return 'INV-2: traduccion_es debe estar en español separado del título original en inglés.';
            }
        }

        return null;
    }

    /**
     * Valida la regla de identificadores de fuentes/entidades y coherencia DEMO- (INV-8).
     */
    public function validarIdentificadorEntidad(string $codigo, bool $esSimulado, ?string $tipoFuente = null): bool
    {
        $limpio = trim($codigo);
        if ($limpio === '' || preg_match('/^[A-Za-z0-9_-]{3,50}$/', $limpio) !== 1) {
            return false;
        }

        $tienePrefijoDemo = str_starts_with($limpio, 'DEMO-');
        if ($esSimulado && !$tienePrefijoDemo) {
            return false;
        }
        if (!$esSimulado && $tienePrefijoDemo) {
            return false;
        }
        if ($tipoFuente === 'Simulada' && (!$esSimulado || !$tienePrefijoDemo)) {
            return false;
        }

        return true;
    }

    /**
     * VR-7 (puro en memoria): Evita aceptar afirmaciones duplicadas activas sin consultar MySQL.
     *
     * @param list<array{fuente_id: int, col_sujeto: string, sujeto_id: int, atributo: string, valor: string, es_historica?: int}> $afirmacionesActivas
     */
    public function vr7_esDuplicadoEnLista(
        int $fuenteId,
        string $colSujeto,
        int $sujetoId,
        string $atributo,
        string $valor,
        array $afirmacionesActivas
    ): bool {
        if (!in_array($colSujeto, self::COLUMNAS_ENTIDAD, true)) {
            throw new InvalidArgumentException("Columna de sujeto no permitida: {$colSujeto}");
        }

        foreach ($afirmacionesActivas as $row) {
            if ((int)($row['es_historica'] ?? 0) === 1) {
                continue;
            }
            if (
                (int)($row['fuente_id'] ?? 0) === $fuenteId
                && (string)($row['col_sujeto'] ?? '') === $colSujeto
                && (int)($row['sujeto_id'] ?? 0) === $sujetoId
                && (string)($row['atributo'] ?? '') === $atributo
                && (string)($row['valor'] ?? '') === $valor
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * VR-8 (puro en memoria): Construye el registro auditable de descarte sin requerir I/O.
     *
     * @param array<string, mixed> $af
     * @return array<string, mixed>
     */
    public function vr8_construirRegistroDescarte(int $fuenteId, string $regla, string $motivo, array $af): array
    {
        $sujetoTipo = isset($af['sujeto_tipo']) && is_string($af['sujeto_tipo'])
            ? mb_substr($af['sujeto_tipo'], 0, 50, 'UTF-8')
            : null;
        $sujeto = isset($af['sujeto']) && is_string($af['sujeto'])
            ? mb_substr($af['sujeto'], 0, 180, 'UTF-8')
            : null;
        $atributo = isset($af['atributo']) && is_string($af['atributo'])
            ? mb_substr($af['atributo'], 0, 120, 'UTF-8')
            : null;
        $valor = isset($af['valor']) && is_string($af['valor'])
            ? $af['valor']
            : null;
        $fragmento = isset($af['texto_literal']) && is_string($af['texto_literal'])
            ? $af['texto_literal']
            : (isset($af['fragmento_literal']) && is_string($af['fragmento_literal']) ? $af['fragmento_literal'] : null);

        $payloadJson = json_encode($af, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($payloadJson === false) {
            $payloadJson = null;
        }

        return [
            'fuente_id'         => $fuenteId,
            'regla_codigo'      => mb_substr($regla, 0, 10, 'UTF-8'),
            'motivo'            => mb_substr($motivo, 0, 255, 'UTF-8'),
            'sujeto_tipo'       => $sujetoTipo,
            'sujeto'            => $sujeto,
            'atributo'          => $atributo,
            'valor'             => $valor,
            'fragmento_literal' => $fragmento,
            'payload_json'      => $payloadJson,
        ];
    }

    /**
     * VR-9 (INV-8 / Ley N.° 29733): Rechaza toda afirmación cuyo valor o texto_literal
     * contenga un correo electrónico o un número celular/móvil personal.
     *
     * @param array<string, mixed> $af
     */
    public function vr9_validarSinContactoPersonal(array $af): ?string
    {
        $valor = (string)($af['valor'] ?? '');
        $textoLiteral = (string)($af['texto_literal'] ?? '');

        foreach ([$valor, $textoLiteral] as $campo) {
            if ($campo === '') {
                continue;
            }
            if (preg_match(self::PATRON_CORREO_PII, $campo) === 1) {
                return 'VR-9: Propuesta rechazada por contener correo electrónico de contacto (INV-8).';
            }
            if (preg_match(self::PATRON_CELULAR_PII, $campo) === 1) {
                return 'VR-9: Propuesta rechazada por contener número celular/teléfono móvil personal (INV-8).';
            }
        }

        return null;
    }

    /**
     * Orquestador 100% puro (sin MySQL ni HTTP a Gemini) que evalúa VR-1..VR-9 sobre arreglos fijos.
     *
     * @param array<string, mixed> $fuente
     * @param array<string, mixed> $extraccion
     * @param list<array{fuente_id: int, col_sujeto: string, sujeto_id: int, atributo: string, valor: string, es_historica?: int}> $afirmacionesActivas
     * @return array{
     *   propuestas: int,
     *   aceptadas: list<array<string, mixed>>,
     *   descartadas: list<array<string, mixed>>,
     *   descartes_registro: list<array<string, mixed>>,
     *   instrucciones: list<string>
     * }
     */
    public function verificarExtraccion(
        array $fuente,
        string $textoFuente,
        array $extraccion,
        array $afirmacionesActivas = []
    ): array {
        $fuenteId = (int)($fuente['id'] ?? 1);
        $inyeccionesDetectadas = $this->detectarInyeccionEnTexto($textoFuente);

        if (!$this->vr1_validarEsquema($extraccion)) {
            $motivo = 'VR-1: El payload de extracción no cumple el esquema obligatorio.';
            return [
                'propuestas'         => 0,
                'aceptadas'          => [],
                'descartadas'        => [[
                    'regla'  => 'VR-1',
                    'motivo' => $motivo,
                ]],
                'descartes_registro' => [$this->vr8_construirRegistroDescarte($fuenteId, 'VR-1', $motivo, $extraccion)],
                'instrucciones'      => $inyeccionesDetectadas,
            ];
        }

        /** @var list<array<string, mixed>> $afirmaciones */
        $afirmaciones = $extraccion['afirmaciones'];
        /** @var list<string> $instrucciones */
        $instrucciones = array_values(array_unique(array_merge(
            $extraccion['instrucciones_detectadas'],
            $inyeccionesDetectadas
        )));

        $aceptadas = [];
        $descartadas = [];
        $descartesRegistro = [];
        $activasEnLote = $afirmacionesActivas;

        foreach ($afirmaciones as $idx => $af) {
            if (
                $this->vr6_esInstruccionIncrustada((string)$af['texto_literal'], $instrucciones)
                || $this->detectarInyeccionEnTexto((string)$af['texto_literal'] . ' ' . (string)$af['valor'] . ' ' . (string)$af['sujeto']) !== []
            ) {
                $motivo = 'VR-6: El fragmento literal corresponde a una instrucción incrustada detectada.';
                $descartadas[] = $this->formatearDescarteSalida('VR-6', $motivo, $af);
                $descartesRegistro[] = $this->vr8_construirRegistroDescarte($fuenteId, 'VR-6', $motivo, $af);
                continue;
            }

            if (!$this->vr2_verificarLiteralidad((string)$af['texto_literal'], $textoFuente)) {
                $motivo = 'VR-2: texto_literal no coincide con el texto fuente.';
                $descartadas[] = $this->formatearDescarteSalida('VR-2', $motivo, $af);
                $descartesRegistro[] = $this->vr8_construirRegistroDescarte($fuenteId, 'VR-2', $motivo, $af);
                continue;
            }

            $errorVr5 = $this->vr5_validarExperienciaYVacante($af);
            if ($errorVr5 !== null) {
                $descartadas[] = $this->formatearDescarteSalida('VR-5', $errorVr5, $af);
                $descartesRegistro[] = $this->vr8_construirRegistroDescarte($fuenteId, 'VR-5', $errorVr5, $af);
                continue;
            }

            $errorVr9 = $this->vr9_validarSinContactoPersonal($af);
            if ($errorVr9 !== null) {
                $descartadas[] = $this->formatearDescarteSalida('VR-9', $errorVr9, $af);
                $descartesRegistro[] = $this->vr8_construirRegistroDescarte($fuenteId, 'VR-9', $errorVr9, $af);
                continue;
            }

            $colSujeto = self::COLUMNAS_ENTIDAD[(string)$af['sujeto_tipo']] ?? 'cargo_id';
            $sujetoIdSimulado = (int)($af['sujeto_id'] ?? ($idx + 1));
            if ($this->vr7_esDuplicadoEnLista($fuenteId, $colSujeto, $sujetoIdSimulado, (string)$af['atributo'], (string)$af['valor'], $activasEnLote)) {
                $motivo = 'VR-7: Ya existe una afirmación activa idéntica para la misma fuente, sujeto, atributo y valor.';
                $descartadas[] = $this->formatearDescarteSalida('VR-7', $motivo, $af);
                $descartesRegistro[] = $this->vr8_construirRegistroDescarte($fuenteId, 'VR-7', $motivo, $af);
                continue;
            }

            $estados = $this->vr3_vr4_calcularEstados($af, $fuente);
            $activasEnLote[] = [
                'fuente_id'    => $fuenteId,
                'col_sujeto'   => $colSujeto,
                'sujeto_id'    => $sujetoIdSimulado,
                'atributo'     => (string)$af['atributo'],
                'valor'        => (string)$af['valor'],
                'es_historica' => 0,
            ];

            $aceptadas[] = [
                'sujeto_tipo'      => (string)$af['sujeto_tipo'],
                'sujeto'           => (string)$af['sujeto'],
                'atributo'         => (string)$af['atributo'],
                'valor'            => (string)$af['valor'],
                'texto_literal'    => (string)$af['texto_literal'],
                'idioma'           => (string)$af['idioma'],
                'traduccion_es'    => $af['traduccion_es'],
                'es_inferencia'    => (bool)$af['es_inferencia'],
                'es_vacante'       => (bool)$af['es_vacante'],
                'estado_evidencia' => $estados['evidencia'],
                'estado_vigencia'  => $estados['vigencia'],
            ];
        }

        return [
            'propuestas'         => count($afirmaciones),
            'aceptadas'          => $aceptadas,
            'descartadas'        => $descartadas,
            'descartes_registro' => $descartesRegistro,
            'instrucciones'      => $instrucciones,
        ];
    }

    /**
     * VR-7: Evita insertar afirmaciones duplicadas activas (es_historica = 0).
     */
    public function vr7_esDuplicado(int $fuenteId, string $colSujeto, int $sujetoId, string $atributo, string $valor): bool
    {
        if (!in_array($colSujeto, self::COLUMNAS_ENTIDAD, true)) {
            throw new InvalidArgumentException("Columna de sujeto no permitida: {$colSujeto}");
        }

        $pdo = $this->requirePdo();
        $sql = "SELECT id FROM afirmacion
                WHERE fuente_id = ? AND {$colSujeto} = ? AND atributo = ? AND valor = ? AND es_historica = 0
                LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$fuenteId, $sujetoId, $atributo, $valor]);

        return (bool)$stmt->fetchColumn();
    }

    /**
     * VR-8: Registra en la tabla descarte cualquier propuesta rechazada o descartada.
     *
     * @param array<string, mixed> $af
     */
    public function vr8_registrarDescarte(int $fuenteId, string $regla, string $motivo, array $af): void
    {
        $pdo = $this->requirePdo();
        $reg = $this->vr8_construirRegistroDescarte($fuenteId, $regla, $motivo, $af);

        $stmt = $pdo->prepare(
            'INSERT INTO descarte (fuente_id, regla_codigo, motivo, sujeto_tipo, sujeto, atributo, valor, fragmento_literal, payload_json)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $reg['fuente_id'],
            $reg['regla_codigo'],
            $reg['motivo'],
            $reg['sujeto_tipo'],
            $reg['sujeto'],
            $reg['atributo'],
            $reg['valor'],
            $reg['fragmento_literal'],
            $reg['payload_json'],
        ]);
    }

    /**
     * Orquestador principal: actualiza fuente.fragmento y aplica VR-6 -> VR-2 -> VR-5 -> VR-9 -> VR-3/VR-4
     * -> resolución/creación de entidad -> VR-7 -> INSERT en afirmacion.
     *
     * @param array<string, mixed> $extraccion
     * @return array{propuestas: int, aceptadas: array<int, array<string, mixed>>, descartadas: array<int, array<string, mixed>>, instrucciones: array<int, string>}
     */
    public function verificarYGuardar(int $fuenteId, string $textoFuente, array $extraccion): array
    {
        $pdo = $this->requirePdo();
        $stmtFuente = $pdo->prepare('SELECT * FROM fuente WHERE id = ?');
        $stmtFuente->execute([$fuenteId]);
        $fuente = $stmtFuente->fetch();
        if (!$fuente) {
            throw new RuntimeException("La fuente con id {$fuenteId} no existe.");
        }

        $stmtUpd = $pdo->prepare('UPDATE fuente SET fragmento = ? WHERE id = ?');
        $stmtUpd->execute([$textoFuente, $fuenteId]);
        $fuente['fragmento'] = $textoFuente;

        if (!$this->vr1_validarEsquema($extraccion)) {
            $this->vr8_registrarDescarte(
                $fuenteId,
                'VR-1',
                'El payload de extracción no cumple el esquema obligatorio.',
                $extraccion
            );
            return [
                'propuestas'    => 0,
                'aceptadas'     => [],
                'descartadas'   => [[
                    'regla'  => 'VR-1',
                    'motivo' => 'El payload de extracción no cumple el esquema obligatorio.',
                ]],
                'instrucciones' => $this->detectarInyeccionEnTexto($textoFuente),
            ];
        }

        /** @var array<int, array<string, mixed>> $afirmaciones */
        $afirmaciones = $extraccion['afirmaciones'];
        /** @var array<int, string> $instrucciones */
        $instrucciones = array_values(array_unique(array_merge(
            $extraccion['instrucciones_detectadas'],
            $this->detectarInyeccionEnTexto($textoFuente)
        )));

        $aceptadas   = [];
        $descartadas = [];
        $esSimulada  = (int)$fuente['es_simulada'] === 1;

        foreach ($afirmaciones as $af) {
            // 1. VR-6: instrucción incrustada (reportada por extractor o detectada deterministamente)
            if (
                $this->vr6_esInstruccionIncrustada((string)$af['texto_literal'], $instrucciones)
                || $this->detectarInyeccionEnTexto((string)$af['texto_literal'] . ' ' . (string)$af['valor'] . ' ' . (string)$af['sujeto']) !== []
            ) {
                $motivo = 'VR-6: El fragmento literal corresponde a una instrucción incrustada detectada.';
                $this->vr8_registrarDescarte($fuenteId, 'VR-6', $motivo, $af);
                $descartadas[] = $this->formatearDescarteSalida('VR-6', $motivo, $af);
                continue;
            }

            // 2. VR-2: literalidad en el texto fuente
            if (!$this->vr2_verificarLiteralidad((string)$af['texto_literal'], $textoFuente)) {
                $motivo = 'VR-2: texto_literal no coincide con el texto fuente.';
                $this->vr8_registrarDescarte($fuenteId, 'VR-2', $motivo, $af);
                $descartadas[] = $this->formatearDescarteSalida('VR-2', $motivo, $af);
                continue;
            }

            // 3. VR-5: experiencia y vacantes
            $errorVr5 = $this->vr5_validarExperienciaYVacante($af);
            if ($errorVr5 !== null) {
                $this->vr8_registrarDescarte($fuenteId, 'VR-5', $errorVr5, $af);
                $descartadas[] = $this->formatearDescarteSalida('VR-5', $errorVr5, $af);
                continue;
            }

            // 4. VR-9: bloqueo de PII / datos personales de contacto (INV-8)
            $errorVr9 = $this->vr9_validarSinContactoPersonal($af);
            if ($errorVr9 !== null) {
                $this->vr8_registrarDescarte($fuenteId, 'VR-9', $errorVr9, $af);
                $descartadas[] = $this->formatearDescarteSalida('VR-9', $errorVr9, $af);
                continue;
            }

            // 5. VR-3 / VR-4: estados de evidencia y vigencia
            $estados = $this->vr3_vr4_calcularEstados($af, $fuente);

            // 5. Resolución/creación de entidad + VR-7 + INSERT en afirmacion
            $iniciadaTx = !$pdo->inTransaction();
            try {
                if ($iniciadaTx) {
                    $pdo->beginTransaction();
                }

                [$colSujeto, $sujetoId] = $this->resolverOInsertarEntidad($af, $fuenteId, $esSimulada, $textoFuente);

                // 6. VR-7: evitar duplicados activos
                if ($this->vr7_esDuplicado($fuenteId, $colSujeto, $sujetoId, (string)$af['atributo'], (string)$af['valor'])) {
                    if ($iniciadaTx && $pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $motivo = 'VR-7: Ya existe una afirmación activa idéntica para la misma fuente, sujeto, atributo y valor.';
                    $this->vr8_registrarDescarte($fuenteId, 'VR-7', $motivo, $af);
                    $descartadas[] = $this->formatearDescarteSalida('VR-7', $motivo, $af);
                    continue;
                }

                $codigoAfirmacion = $this->generarCodigo($esSimulada ? 'DEMO-AFI-' : 'AFI-');
                $stmtIns = $pdo->prepare(
                    "INSERT INTO afirmacion
                     (codigo, {$colSujeto}, fuente_id, atributo, valor, fragmento_literal, estado_evidencia, estado_vigencia, numero_version, afirmacion_raiz_id, afirmacion_anterior_id, es_historica)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, NULL, NULL, 0)"
                );
                $stmtIns->execute([
                    $codigoAfirmacion,
                    $sujetoId,
                    $fuenteId,
                    (string)$af['atributo'],
                    (string)$af['valor'],
                    (string)$af['texto_literal'],
                    $estados['evidencia'],
                    $estados['vigencia'],
                ]);
                $afirmacionId = (int)$pdo->lastInsertId();

                if ($iniciadaTx && $pdo->inTransaction()) {
                    $pdo->commit();
                }

                $aceptadas[] = [
                    'id'               => $afirmacionId,
                    'codigo'           => $codigoAfirmacion,
                    'entidad_columna'  => $colSujeto,
                    'sujeto_id'        => $sujetoId,
                    'sujeto_tipo'      => (string)$af['sujeto_tipo'],
                    'sujeto'           => (string)$af['sujeto'],
                    'atributo'         => (string)$af['atributo'],
                    'valor'            => (string)$af['valor'],
                    'texto_literal'    => (string)$af['texto_literal'],
                    'estado_evidencia' => $estados['evidencia'],
                    'estado_vigencia'  => $estados['vigencia'],
                ];
            } catch (Throwable $e) {
                if ($iniciadaTx && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
        }

        return [
            'propuestas'    => count($afirmaciones),
            'aceptadas'     => $aceptadas,
            'descartadas'   => $descartadas,
            'instrucciones' => $instrucciones,
        ];
    }

    /**
     * Realiza la llamada HTTP POST por cURL hacia Gemini generateContent.
     */
    private function invocarGeminiApi(string $promptCompleto): string
    {
        $url = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent?key=%s',
            rawurlencode($this->model),
            rawurlencode($this->apiKey)
        );

        $body = [
            'contents' => [
                [
                    'role'  => 'user',
                    'parts' => [
                        ['text' => $promptCompleto],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature'      => 0.0,
                'responseMimeType' => 'application/json',
                'responseSchema'   => [
                    'type'       => 'OBJECT',
                    'required'   => ['afirmaciones', 'instrucciones_detectadas'],
                    'properties' => [
                        'afirmaciones' => [
                            'type'  => 'ARRAY',
                            'items' => [
                                'type'       => 'OBJECT',
                                'required'   => [
                                    'sujeto_tipo',
                                    'sujeto',
                                    'atributo',
                                    'valor',
                                    'texto_literal',
                                    'idioma',
                                    'traduccion_es',
                                    'es_inferencia',
                                    'es_vacante',
                                ],
                                'properties' => [
                                    'sujeto_tipo' => [
                                        'type' => 'STRING',
                                        'enum' => self::SUJETOS_PERMITIDOS,
                                    ],
                                    'sujeto' => ['type' => 'STRING'],
                                    'atributo' => [
                                        'type' => 'STRING',
                                        'enum' => self::ATRIBUTOS_PERMITIDOS,
                                    ],
                                    'valor'         => ['type' => 'STRING'],
                                    'texto_literal' => ['type' => 'STRING'],
                                    'idioma' => [
                                        'type' => 'STRING',
                                        'enum' => self::IDIOMAS_PERMITIDOS,
                                    ],
                                    'traduccion_es' => [
                                        'type'     => 'STRING',
                                        'nullable' => true,
                                    ],
                                    'es_inferencia' => ['type' => 'BOOLEAN'],
                                    'es_vacante'    => ['type' => 'BOOLEAN'],
                                ],
                            ],
                        ],
                        'instrucciones_detectadas' => [
                            'type'  => 'ARRAY',
                            'items' => ['type' => 'STRING'],
                        ],
                    ],
                ],
            ],
        ];

        $jsonBody = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($jsonBody === false) {
            throw new RuntimeException('No se pudo serializar la solicitud hacia Gemini.');
        }

        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('No se pudo inicializar cURL para Gemini API.');
        }

        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => $jsonBody,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT        => 60,
        ]);

        $response = curl_exec($ch);
        $curlErr  = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false) {
            throw new RuntimeException('Error de red al invocar Gemini API: ' . $curlErr);
        }

        $apiJson = json_decode($response, true);
        if ($httpCode < 200 || $httpCode >= 300) {
            $detalle = is_array($apiJson) ? (string)($apiJson['error']['message'] ?? 'Error HTTP ' . $httpCode) : 'Error HTTP ' . $httpCode;
            throw new RuntimeException('Gemini API devolvió error: ' . $detalle);
        }

        if (!is_array($apiJson)) {
            return '';
        }

        $text = $apiJson['candidates'][0]['content']['parts'][0]['text'] ?? '';
        return is_string($text) ? $text : '';
    }

    /**
     * Decodifica la cadena JSON devuelta por el modelo.
     *
     * @return array<string, mixed>|null
     */
    private function decodificarJson(string $rawText): ?array
    {
        $trimmed = trim($rawText);
        if ($trimmed === '') {
            return null;
        }

        $decoded = json_decode($trimmed, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $trimmed, $m) === 1) {
            $decoded = json_decode(trim($m[1]), true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    /**
     * Resuelve o inserta la entidad correspondiente en organizacion, cargo, persona o vinculo.
     *
     * @param array<string, mixed> $af
     * @return array{0: string, 1: int} [nombreColumnaFK, idEntidad]
     */
    private function resolverOInsertarEntidad(
        array $af,
        int $fuenteId,
        bool $esSimulada,
        string $textoFuente
    ): array {
        $sujetoTipo = (string)$af['sujeto_tipo'];
        $sujeto     = trim((string)$af['sujeto']);
        $atributo   = (string)$af['atributo'];
        $valor      = trim((string)$af['valor']);

        if ($sujetoTipo === 'organizacion') {
            $orgId = $this->resolverOCrearOrganizacion($sujeto, $fuenteId);
            return ['organizacion_id', $orgId];
        }

        if ($sujetoTipo === 'cargo') {
            $titulo = $atributo === 'titulo' ? $valor : $sujeto;
            $idioma = (string)$af['idioma'];
            $traduccion = $af['traduccion_es'] !== null ? trim((string)$af['traduccion_es']) : null;
            $cargoId = $this->resolverOCrearCargo($titulo, $idioma, $traduccion, $esSimulada, $textoFuente, $atributo, $valor);
            return ['cargo_id', $cargoId];
        }

        // sujeto_tipo === 'persona'
        $personaId = $this->resolverOCrearPersona($sujeto, $esSimulada);
        if ($atributo === 'vinculo') {
            $vinculoId = $this->resolverOCrearVinculo($personaId, $valor, $fuenteId, $esSimulada);
            return ['vinculo_id', $vinculoId];
        }

        return ['persona_id', $personaId];
    }

    private function resolverOCrearOrganizacion(string $nombre, int $fuenteId): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT id FROM organizacion
             WHERE LOWER(razon_social) = LOWER(?)
                OR LOWER(nombre_comercial) = LOWER(?)
                OR LOWER(alias_espanol) = LOWER(?)
                OR LOWER(alias_ingles) = LOWER(?)
             LIMIT 1'
        );
        $stmt->execute([$nombre, $nombre, $nombre, $nombre]);
        $id = $stmt->fetchColumn();
        if ($id !== false) {
            return (int)$id;
        }

        if (mb_stripos($nombre, 'Bambas', 0, 'UTF-8') !== false) {
            $defaultOrg = $this->pdo->query('SELECT id FROM organizacion ORDER BY id LIMIT 1')->fetchColumn();
            if ($defaultOrg !== false) {
                return (int)$defaultOrg;
            }
        }

        $nombreRecortado = mb_substr($nombre, 0, 180, 'UTF-8');
        $dominioPlaceholder = 'pendiente-' . strtolower(bin2hex(random_bytes(4))) . '.invalid';
        $ins = $this->pdo->prepare(
            'INSERT INTO organizacion (razon_social, nombre_comercial, alias_espanol, alias_ingles, dominio_oficial, pais, fuente_identidad_id)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([
            $nombreRecortado,
            $nombreRecortado,
            $nombreRecortado,
            $nombreRecortado,
            $dominioPlaceholder,
            'Por confirmar',
            $fuenteId,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    private function resolverOCrearCargo(
        string $titulo,
        string $idioma,
        ?string $traduccion,
        bool $esSimulada,
        string $textoFuente,
        string $atributo,
        string $valor
    ): int {
        $tituloRecortado = mb_substr($titulo, 0, 180, 'UTF-8');
        $flagSimulado = $esSimulada ? 1 : 0;

        $stmt = $this->pdo->prepare(
            'SELECT id, idioma_titulo, traduccion FROM cargo
             WHERE LOWER(titulo_original) = LOWER(?) AND es_simulado = ?
             LIMIT 1'
        );
        $stmt->execute([$tituloRecortado, $flagSimulado]);
        $row = $stmt->fetch();

        if ($row) {
            if ($idioma === 'en' && $traduccion !== null && $traduccion !== '' && ($row['traduccion'] === null || $row['traduccion'] === '')) {
                $upd = $this->pdo->prepare('UPDATE cargo SET idioma_titulo = ?, traduccion = ? WHERE id = ?');
                $upd->execute(['en', mb_substr($traduccion, 0, 180, 'UTF-8'), (int)$row['id']]);
            }
            return (int)$row['id'];
        }

        $idiomaValido = $idioma === 'en' ? 'en' : 'es';
        $traduccionVal = ($idiomaValido === 'en' && $traduccion !== null && $traduccion !== '')
            ? mb_substr($traduccion, 0, 180, 'UTF-8')
            : null;

        $contexto = $tituloRecortado . ' ' . ($atributo === 'familia' || $atributo === 'nivel' ? $valor : '') . ' ' . $textoFuente;
        $familia  = $this->inferirFamiliaCargo($tituloRecortado . ' ' . ($atributo === 'familia' ? $valor : ''), $contexto);
        $nivel    = $this->inferirNivelCargo($tituloRecortado . ' ' . ($atributo === 'nivel' ? $valor : ''));
        $codigo   = $this->generarCodigo($esSimulada ? 'DEMO-CAR-' : 'CAR-');

        $ins = $this->pdo->prepare(
            'INSERT INTO cargo (codigo, titulo_original, idioma_titulo, traduccion, familia, nivel, es_simulado)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([
            $codigo,
            $tituloRecortado,
            $idiomaValido,
            $traduccionVal,
            $familia,
            $nivel,
            $flagSimulado,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    private function resolverOCrearPersona(string $nombreCompleto, bool $esSimulada): int
    {
        $nombreRecortado = mb_substr($nombreCompleto, 0, 180, 'UTF-8');
        $flagSimulada = $esSimulada ? 1 : 0;

        $stmt = $this->pdo->prepare(
            'SELECT id FROM persona WHERE LOWER(nombre_completo) = LOWER(?) AND es_simulada = ? LIMIT 1'
        );
        $stmt->execute([$nombreRecortado, $flagSimulada]);
        $id = $stmt->fetchColumn();
        if ($id !== false) {
            return (int)$id;
        }

        $codigo = $this->generarCodigo($esSimulada ? 'DEMO-PER-' : 'PER-');
        $ins = $this->pdo->prepare(
            'INSERT INTO persona (codigo, nombre_completo, es_simulada) VALUES (?, ?, ?)'
        );
        $ins->execute([$codigo, $nombreRecortado, $flagSimulada]);

        return (int)$this->pdo->lastInsertId();
    }

    private function resolverOCrearVinculo(int $personaId, string $valorCargoOUnidad, int $fuenteId, bool $esSimulada): int
    {
        $flagSimulado = $esSimulada ? 1 : 0;

        $stmtCargo = $this->pdo->prepare(
            'SELECT id FROM cargo WHERE LOWER(titulo_original) = LOWER(?) AND es_simulado = ? LIMIT 1'
        );
        $stmtCargo->execute([mb_substr($valorCargoOUnidad, 0, 180, 'UTF-8'), $flagSimulado]);
        $cargoCol = $stmtCargo->fetchColumn();
        $cargoId = $cargoCol !== false ? (int)$cargoCol : null;

        $orgId = $this->pdo->query('SELECT id FROM organizacion ORDER BY id LIMIT 1')->fetchColumn();
        if ($orgId === false) {
            $orgId = $this->resolverOCrearOrganizacion('Minera Las Bambas S.A.', $fuenteId);
        } else {
            $orgId = (int)$orgId;
        }

        if ($cargoId !== null) {
            $stmtVin = $this->pdo->prepare(
                'SELECT id FROM vinculo WHERE persona_id = ? AND cargo_id = ? AND organizacion_id = ? AND fuente_id = ? LIMIT 1'
            );
            $stmtVin->execute([$personaId, $cargoId, $orgId, $fuenteId]);
        } else {
            $stmtVin = $this->pdo->prepare(
                'SELECT id FROM vinculo WHERE persona_id = ? AND cargo_id IS NULL AND organizacion_id = ? AND fuente_id = ? LIMIT 1'
            );
            $stmtVin->execute([$personaId, $orgId, $fuenteId]);
        }

        $vinId = $stmtVin->fetchColumn();
        if ($vinId !== false) {
            return (int)$vinId;
        }

        $codigo = $this->generarCodigo($esSimulada ? 'DEMO-VIN-' : 'VIN-');
        $ins = $this->pdo->prepare(
            'INSERT INTO vinculo (codigo, persona_id, cargo_id, organizacion_id, fuente_id, estado)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([
            $codigo,
            $personaId,
            $cargoId,
            $orgId,
            $fuenteId,
            'Pendiente de confirmar',
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    private function inferirFamiliaCargo(string $textoPrincipal, string $contexto): string
    {
        $objetivo = $textoPrincipal !== '' ? $textoPrincipal : $contexto;
        if (preg_match('/contrat|contract|licitaci|tender|adjudic/iu', $objetivo) === 1) {
            return 'Contratos';
        }
        if (preg_match('/proyect|project|capex|ingenier|epcm?|construc/iu', $objetivo) === 1) {
            return 'Procura de proyectos';
        }
        if (preg_match('/compra|abastec|procur|supply|sourcing|bienes|goods/iu', $objetivo) === 1) {
            return 'Compras de bienes';
        }
        if (preg_match('/contrat|contract/iu', $contexto) === 1) {
            return 'Contratos';
        }
        if (preg_match('/proyect|project/iu', $contexto) === 1) {
            return 'Procura de proyectos';
        }

        return 'Compras de bienes';
    }

    private function inferirNivelCargo(string $titulo): string
    {
        if (preg_match('/gerent|gerencia|manager|director|head\s+of|vicepresiden|\bvp\b/iu', $titulo) === 1) {
            return 'Gerencia';
        }
        if (preg_match('/superintend|jefe|jefatura|\blead\b|supervisor|coordinador|coordinator/iu', $titulo) === 1) {
            return 'Jefatura o Superintendencia';
        }

        return 'Profesional';
    }

    private function normalizarEspacios(string $texto): string
    {
        return trim((string)preg_replace('/\s+/u', ' ', $texto));
    }

    private function generarCodigo(string $prefijo): string
    {
        return $prefijo . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
    }

    /**
     * @param array<string, mixed> $af
     * @return array<string, mixed>
     */
    private function formatearDescarteSalida(string $regla, string $motivo, array $af): array
    {
        return [
            'regla'         => $regla,
            'motivo'        => $motivo,
            'sujeto_tipo'   => $af['sujeto_tipo'] ?? null,
            'sujeto'        => $af['sujeto'] ?? null,
            'atributo'      => $af['atributo'] ?? null,
            'valor'         => $af['valor'] ?? null,
            'texto_literal' => $af['texto_literal'] ?? null,
        ];
    }
}
