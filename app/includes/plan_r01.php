<?php
declare(strict_types=1);

/**
 * Validador determinista y persistencia del Plan Estratégico R01.
 * 100% código PHP determinista; sin llamadas a modelos de IA.
 */
class ValidadorPlanR01
{
    public const ADVERTENCIA_OBLIGATORIA = 'El plan no garantiza una solicitud de cotización.';

    /** @var list<string> */
    public const HITOS_OBLIGATORIOS = [
        'registro',
        'categoría',
        'interlocutor',
        'presentación',
        'evaluación',
        'solicitud de cotización',
    ];

    /** @var list<string> */
    private const PERTINENCIAS_PERMITIDAS = ['alta', 'media', 'baja'];

    /** @var array<string, string> */
    private const HITOS_CANONICOS = [
        'registro' => 'registro',
        'categoria' => 'categoría',
        'categoría' => 'categoría',
        'interlocutor' => 'interlocutor',
        'presentacion' => 'presentación',
        'presentación' => 'presentación',
        'evaluacion' => 'evaluación',
        'evaluación' => 'evaluación',
        'solicitud de cotizacion' => 'solicitud de cotización',
        'solicitud de cotización' => 'solicitud de cotización',
    ];

    /** @var array<string, string> */
    private const NIVEL_CONFIANZA_POR_EVIDENCIA = [
        'Confirmado por el cliente' => 'alta',
        'Corroborado por fuentes independientes' => 'alta',
        'Declarado por el profesional' => 'media',
        'Reportado por tercero' => 'media',
        'Sugerido por PREVERIX' => 'baja',
        'Pendiente o en conflicto' => 'baja',
        'Validado por el usuario' => 'baja',
    ];

    /**
     * Decodifica y valida estrictamente el JSON del Plan R01 contra la base de datos.
     *
     * @return array{valido: bool, errores: list<string>, plan: array<string, mixed>|null}
     */
    public function validarJsonPlan(PDO $pdo, string $jsonCrudo): array
    {
        return $this->validarPlanInterno($jsonCrudo, fn(): array => $this->cargarCatalogoCitas($pdo));
    }

    /**
     * Decodifica y valida estrictamente el JSON del Plan R01 en memoria usando un catálogo fijo (sin MySQL, Enmienda D6-01).
     *
     * @param array{
     *   afirmaciones?: array<string, array{estado_evidencia: string, simulado: bool}>,
     *   cargos?: array<string, array{simulado: bool, estados_evidencia: list<string>}>
     * } $catalogo
     * @return array{valido: bool, errores: list<string>, plan: array<string, mixed>|null}
     */
    public function validarJsonPlanConCatalogo(string $jsonCrudo, array $catalogo): array
    {
        $catalogoNormalizado = [
            'afirmaciones' => is_array($catalogo['afirmaciones'] ?? null) ? $catalogo['afirmaciones'] : [],
            'cargos' => is_array($catalogo['cargos'] ?? null) ? $catalogo['cargos'] : [],
        ];
        return $this->validarPlanInterno($jsonCrudo, $catalogoNormalizado);
    }

    /**
     * @param array{afirmaciones: array<string, mixed>, cargos: array<string, mixed>}|callable(): array{afirmaciones: array<string, mixed>, cargos: array<string, mixed>} $catalogoOrLoader
     * @return array{valido: bool, errores: list<string>, plan: array<string, mixed>|null}
     */
    private function validarPlanInterno(string $jsonCrudo, array|callable $catalogoOrLoader): array
    {
        $errores = [];
        $jsonLimpio = $this->limpiarEnvoltorioMarkdown($jsonCrudo);

        if ($jsonLimpio === '') {
            return [
                'valido' => false,
                'errores' => ['El texto JSON está vacío. Pega un bloque JSON válido del Plan R01.'],
                'plan' => null,
            ];
        }

        try {
            $decoded = json_decode($jsonLimpio, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            return [
                'valido' => false,
                'errores' => ['JSON inválido: ' . $e->getMessage()],
                'plan' => null,
            ];
        }

        if (!is_array($decoded) || array_is_list($decoded)) {
            return [
                'valido' => false,
                'errores' => ['La raíz del JSON debe ser un objeto con las claves plan_r01, vacios_que_limitan_el_plan y advertencia.'],
                'plan' => null,
            ];
        }

        // (a) Claves raíz obligatorias
        foreach (['plan_r01', 'vacios_que_limitan_el_plan', 'advertencia'] as $claveRaiz) {
            if (!array_key_exists($claveRaiz, $decoded)) {
                $errores[] = "Falta la clave raíz obligatoria '{$claveRaiz}'.";
            }
        }

        if (isset($decoded['plan_r01']) && (!is_array($decoded['plan_r01']) || !array_is_list($decoded['plan_r01']))) {
            $errores[] = "La clave raíz 'plan_r01' debe ser un arreglo (lista de pasos).";
        }
        if (isset($decoded['vacios_que_limitan_el_plan']) && !is_array($decoded['vacios_que_limitan_el_plan'])) {
            $errores[] = "La clave raíz 'vacios_que_limitan_el_plan' debe ser un arreglo.";
        }
        if (array_key_exists('advertencia', $decoded)) {
            if (!is_string($decoded['advertencia']) || trim($decoded['advertencia']) === '') {
                $errores[] = "La clave raíz 'advertencia' debe ser una cadena no vacía.";
            } elseif (trim($decoded['advertencia']) !== self::ADVERTENCIA_OBLIGATORIA) {
                $errores[] = "La clave 'advertencia' debe ser exactamente: \"" . self::ADVERTENCIA_OBLIGATORIA . "\".";
            }
        }

        if ($errores !== []) {
            return ['valido' => false, 'errores' => $errores, 'plan' => null];
        }

        /** @var list<mixed> $pasosRaw */
        $pasosRaw = $decoded['plan_r01'];
        $totalPasos = count($pasosRaw);

        // (b) Cardinalidad: entre 5 y 8 pasos inclusive
        if ($totalPasos < 5 || $totalPasos > 8) {
            $errores[] = "Cardinalidad inválida: plan_r01 tiene {$totalPasos} pasos y debe contener entre 5 y 8 pasos inclusive.";
        }

        // Cargar catálogo desde MySQL o arreglo en memoria para validar citas y ortogonalidad
        $catalogo = is_callable($catalogoOrLoader) ? $catalogoOrLoader() : $catalogoOrLoader;

        $hitosCubiertos = [];
        $pasosNormalizados = [];
        $camposObligatorios = [
            'paso',
            'hito',
            'accion',
            'cargo_o_canal',
            'pertinencia',
            'confianza',
            'afirmaciones_citadas',
            'es_verificacion',
            'simulado',
        ];

        foreach ($pasosRaw as $idx => $item) {
            $numeroEsperado = $idx + 1;
            $etiqueta = "Paso #{$numeroEsperado}";

            if (!is_array($item) || array_is_list($item)) {
                $errores[] = "{$etiqueta}: cada paso debe ser un objeto JSON.";
                continue;
            }

            $faltaCampo = false;
            foreach ($camposObligatorios as $campo) {
                if (!array_key_exists($campo, $item)) {
                    $errores[] = "{$etiqueta}: falta el campo obligatorio '{$campo}'.";
                    $faltaCampo = true;
                }
            }
            if ($faltaCampo) {
                continue;
            }

            // (d) Tipos y valores básicos por paso
            if (!is_int($item['paso'])) {
                $errores[] = "{$etiqueta}: 'paso' debe ser un número entero.";
            } elseif ($item['paso'] !== $numeroEsperado) {
                $errores[] = "{$etiqueta}: numeración no secuencial; se esperaba paso={$numeroEsperado} y llegó paso={$item['paso']}.";
            }

            if (!is_string($item['hito']) || trim($item['hito']) === '') {
                $errores[] = "{$etiqueta}: 'hito' debe ser una cadena no vacía.";
            } else {
                $hitoNorm = $this->normalizarHito($item['hito']);
                if ($hitoNorm === null) {
                    $errores[] = "{$etiqueta}: 'hito' ('{$item['hito']}') no corresponde a uno de los 6 hitos de R01 (" . implode(', ', self::HITOS_OBLIGATORIOS) . ').';
                } else {
                    $hitosCubiertos[$hitoNorm] = true;
                }
            }

            if (!is_string($item['accion']) || trim($item['accion']) === '') {
                $errores[] = "{$etiqueta}: 'accion' debe ser una cadena no vacía.";
            }
            if (!is_string($item['cargo_o_canal']) || trim($item['cargo_o_canal']) === '') {
                $errores[] = "{$etiqueta}: 'cargo_o_canal' debe ser una cadena no vacía.";
            }

            if (!is_string($item['pertinencia']) || !in_array($item['pertinencia'], self::PERTINENCIAS_PERMITIDAS, true)) {
                $errores[] = "{$etiqueta}: 'pertinencia' debe ser exactamente 'alta', 'media' o 'baja'.";
            }

            if (!is_string($item['confianza']) || trim($item['confianza']) === '') {
                $errores[] = "{$etiqueta}: 'confianza' debe ser una cadena no vacía derivada del estado_evidencia citado.";
            }

            if (!is_bool($item['es_verificacion'])) {
                $errores[] = "{$etiqueta}: 'es_verificacion' debe ser booleano (true o false).";
            }
            if (!is_bool($item['simulado'])) {
                $errores[] = "{$etiqueta}: 'simulado' debe ser booleano (true o false).";
            }

            if (!is_array($item['afirmaciones_citadas']) || !array_is_list($item['afirmaciones_citadas']) || count($item['afirmaciones_citadas']) === 0) {
                $errores[] = "{$etiqueta}: 'afirmaciones_citadas' debe ser un arreglo no vacío de códigos existentes.";
                continue;
            }

            // (e) Integridad referencial y trazabilidad en afirmacion / cargo
            $citasVerificadas = [];
            $estadosReales = [];
            $requiereVerificacion = false;
            $tieneSimuladoReal = false;
            $citasValidas = true;

            foreach ($item['afirmaciones_citadas'] as $codigoRaw) {
                if (!is_string($codigoRaw) || trim($codigoRaw) === '') {
                    $errores[] = "{$etiqueta}: cada código en 'afirmaciones_citadas' debe ser una cadena no vacía.";
                    $citasValidas = false;
                    continue;
                }
                $codigo = trim($codigoRaw);

                if (isset($catalogo['afirmaciones'][$codigo])) {
                    $af = $catalogo['afirmaciones'][$codigo];
                    $estadoEv = (string)$af['estado_evidencia'];
                    $estadosReales[] = $estadoEv;
                    if (in_array($estadoEv, ['Sugerido por PREVERIX', 'Pendiente o en conflicto'], true)) {
                        $requiereVerificacion = true;
                    }
                    if ($af['simulado']) {
                        $tieneSimuladoReal = true;
                    }
                    $citasVerificadas[] = [
                        'codigo' => $codigo,
                        'tabla' => 'afirmacion',
                        'estado_evidencia' => $estadoEv,
                        'simulado' => $af['simulado'],
                    ];
                } elseif (isset($catalogo['cargos'][$codigo])) {
                    $cargo = $catalogo['cargos'][$codigo];
                    if ($cargo['simulado']) {
                        $tieneSimuladoReal = true;
                    }
                    $estadosCargo = $cargo['estados_evidencia'];
                    if ($estadosCargo === []) {
                        $requiereVerificacion = true;
                        $estadosReales[] = 'Sin evidencia';
                    } else {
                        foreach ($estadosCargo as $estadoEv) {
                            $estadosReales[] = $estadoEv;
                            if (in_array($estadoEv, ['Sugerido por PREVERIX', 'Pendiente o en conflicto'], true)) {
                                $requiereVerificacion = true;
                            }
                        }
                    }
                    $citasVerificadas[] = [
                        'codigo' => $codigo,
                        'tabla' => 'cargo',
                        'estado_evidencia' => $estadosCargo !== [] ? implode(', ', array_unique($estadosCargo)) : 'Sin evidencia',
                        'simulado' => $cargo['simulado'],
                    ];
                } else {
                    $errores[] = "{$etiqueta}: el código citado '{$codigo}' no existe en la tabla afirmacion ni en la tabla cargo.";
                    $citasValidas = false;
                }
            }

            if (!$citasValidas) {
                continue;
            }

            // Propagación obligatoria de simulación (Regla 6)
            if ($tieneSimuladoReal && $item['simulado'] !== true) {
                $errores[] = "{$etiqueta}: cita registros simulados (DEMO- / es_simulado=1), por lo que 'simulado' debe ser true.";
            }

            // Protocolo ante evidencia débil (Regla 3 y regla f)
            if ($requiereVerificacion && $item['es_verificacion'] !== true) {
                $errores[] = "{$etiqueta}: cita evidencia 'Sugerido por PREVERIX' o 'Pendiente o en conflicto' (o cargo sin evidencia); debe tener 'es_verificacion': true.";
            }

            // (f) Ortogonalidad Pertinencia vs. Confianza
            if (is_string($item['confianza']) && trim($item['confianza']) !== '') {
                $errorConfianza = $this->validarOrtogonalidadConfianza($item['confianza'], array_values(array_unique($estadosReales)));
                if ($errorConfianza !== null) {
                    $errores[] = "{$etiqueta}: {$errorConfianza}";
                }
            }

            // (g) Restricción de canal oficial / prohibición de contacto personal o redes sociales (Regla 4 / INV-8)
            $errorCanal = $this->validarCanalPermitido((string)$item['accion'], (string)$item['cargo_o_canal']);
            if ($errorCanal !== null) {
                $errores[] = "{$etiqueta}: {$errorCanal}";
            }

            $pasosNormalizados[] = [
                'paso' => (int)$item['paso'],
                'hito' => $this->normalizarHito((string)$item['hito']) ?? trim((string)$item['hito']),
                'accion' => trim((string)$item['accion']),
                'cargo_o_canal' => trim((string)$item['cargo_o_canal']),
                'pertinencia' => (string)$item['pertinencia'],
                'confianza' => trim((string)$item['confianza']),
                'afirmaciones_citadas' => array_values(array_map(static fn($c) => trim((string)$c), $item['afirmaciones_citadas'])),
                'citas_verificadas' => $citasVerificadas,
                'es_verificacion' => (bool)$item['es_verificacion'],
                'simulado' => (bool)$item['simulado'],
            ];
        }

        // (c) Verificar cobertura de los 6 hitos de R01
        $hitosFaltantes = [];
        foreach (self::HITOS_OBLIGATORIOS as $hitoReq) {
            if (!isset($hitosCubiertos[$hitoReq])) {
                $hitosFaltantes[] = $hitoReq;
            }
        }
        if ($hitosFaltantes !== []) {
            $errores[] = 'Faltan hitos obligatorios de R01 por cubrir: ' . implode(', ', $hitosFaltantes) . '.';
        }

        if ($errores !== []) {
            return [
                'valido' => false,
                'errores' => array_values(array_unique($errores)),
                'plan' => null,
            ];
        }

        return [
            'valido' => true,
            'errores' => [],
            'plan' => [
                'plan_r01' => $pasosNormalizados,
                'vacios_que_limitan_el_plan' => $decoded['vacios_que_limitan_el_plan'],
                'advertencia' => trim((string)$decoded['advertencia']),
            ],
        ];
    }

    /**
     * Inserta las acciones validadas en accion_r01 con estado 'pendiente'.
     *
     * @param array<string, mixed> $planValidado
     */
    public function guardarPlanAceptado(PDO $pdo, array $planValidado, int $expedienteId = 1): int
    {
        if (isset($planValidado['valido'])) {
            if ($planValidado['valido'] !== true || !is_array($planValidado['plan'] ?? null)) {
                throw new RuntimeException('No se puede guardar un Plan R01 que no haya superado la validación determinista.');
            }
            $plan = $planValidado['plan'];
        } else {
            $plan = $planValidado;
        }

        $pasos = $plan['plan_r01'] ?? null;
        if (!is_array($pasos) || count($pasos) === 0) {
            throw new RuntimeException('El Plan R01 validado no contiene pasos para guardar.');
        }

        $stmt = $pdo->prepare(
            "INSERT INTO accion_r01
                (expediente_id, paso, hito, accion, cargo_o_canal, pertinencia, confianza, afirmaciones_citadas, es_verificacion, simulado, estado)
             VALUES
                (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendiente')"
        );

        $insertados = 0;
        $iniciadoAqui = !$pdo->inTransaction();
        if ($iniciadoAqui) {
            $pdo->beginTransaction();
        }
        try {
            foreach ($pasos as $paso) {
                $citasJson = json_encode(
                    array_values((array)$paso['afirmaciones_citadas']),
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );
                if ($citasJson === false) {
                    throw new RuntimeException('No se pudo serializar afirmaciones_citadas a JSON.');
                }

                $stmt->execute([
                    $expedienteId,
                    (int)$paso['paso'],
                    (string)$paso['hito'],
                    (string)$paso['accion'],
                    (string)$paso['cargo_o_canal'],
                    (string)$paso['pertinencia'],
                    mb_substr((string)$paso['confianza'], 0, 80, 'UTF-8'),
                    $citasJson,
                    !empty($paso['es_verificacion']) ? 1 : 0,
                    !empty($paso['simulado']) ? 1 : 0,
                ]);
                $insertados++;
            }
            if ($iniciadoAqui) {
                $pdo->commit();
            }
        } catch (Throwable $e) {
            if ($iniciadoAqui && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return $insertados;
    }

    private function limpiarEnvoltorioMarkdown(string $raw): string
    {
        $trimmed = trim($raw);
        if (preg_match('/^```(?:json)?\s*\R(.*?)\R```$/is', $trimmed, $m) === 1) {
            return trim($m[1]);
        }
        return $trimmed;
    }

    private function normalizarHito(string $hito): ?string
    {
        $key = mb_strtolower(trim($hito), 'UTF-8');
        return self::HITOS_CANONICOS[$key] ?? null;
    }

    /**
     * @return array{
     *   afirmaciones: array<string, array{estado_evidencia: string, simulado: bool}>,
     *   cargos: array<string, array{simulado: bool, estados_evidencia: list<string>}>
     * }
     */
    private function cargarCatalogoCitas(PDO $pdo): array
    {
        $afirmaciones = [];
        $estadosPorCargoId = [];

        $sqlAfi = "SELECT
                a.codigo,
                a.cargo_id,
                a.estado_evidencia,
                a.es_historica,
                f.es_simulada AS fuente_simulada,
                COALESCE(c.es_simulado, 0) AS cargo_simulado,
                COALESCE(p.es_simulada, 0) AS persona_simulada
            FROM afirmacion a
            JOIN fuente f ON f.id = a.fuente_id
            LEFT JOIN cargo c ON c.id = a.cargo_id
            LEFT JOIN persona p ON p.id = a.persona_id";

        foreach ($pdo->query($sqlAfi)->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $codigo = (string)$row['codigo'];
            $simulado = str_starts_with($codigo, 'DEMO-')
                || (int)$row['fuente_simulada'] === 1
                || (int)$row['cargo_simulado'] === 1
                || (int)$row['persona_simulada'] === 1;

            $afirmaciones[$codigo] = [
                'estado_evidencia' => (string)$row['estado_evidencia'],
                'simulado' => $simulado,
            ];

            if (!empty($row['cargo_id']) && (int)$row['es_historica'] === 0) {
                $cid = (int)$row['cargo_id'];
                $estadosPorCargoId[$cid][] = (string)$row['estado_evidencia'];
            }
        }

        $cargos = [];
        foreach ($pdo->query('SELECT id, codigo, es_simulado FROM cargo')->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $cid = (int)$row['id'];
            $codigo = (string)$row['codigo'];
            $cargos[$codigo] = [
                'simulado' => str_starts_with($codigo, 'DEMO-') || (int)$row['es_simulado'] === 1,
                'estados_evidencia' => $estadosPorCargoId[$cid] ?? [],
            ];
        }

        return [
            'afirmaciones' => $afirmaciones,
            'cargos' => $cargos,
        ];
    }

    /**
     * Rechaza acciones o canales que propongan contacto directo personal o redes sociales (Regla 4 / INV-8).
     */
    public function validarCanalPermitido(string $accion, string $cargoOCanal): ?string
    {
        $texto = $accion . ' ' . $cargoOCanal;
        if (preg_match('/\b(?:whatsapp|tel[eé]fono\s+personal|correo\s+personal|celular\s+personal|linkedin|facebook|instagram|twitter|mensaje\s+directo)\b/iu', $texto, $m) === 1) {
            return "Canal o contacto prohibido ('{$m[0]}'): solo se admiten canales oficiales públicos y tareas de investigación/preparación.";
        }
        return null;
    }

    /**
     * @param list<string> $estadosReales
     */
    public function validarOrtogonalidadConfianza(string $confianza, array $estadosReales): ?string
    {
        $confLower = mb_strtolower($confianza, 'UTF-8');

        if (str_contains($confLower, 'pertinencia') || str_contains($confLower, 'utilidad comercial')) {
            return "El campo 'confianza' mezcla dimensiones comerciales con pertinencia ('{$confianza}').";
        }

        // Ninguna etiqueta de estado de evidencia mencionada en confianza puede contradecir las citas reales
        foreach (array_keys(self::NIVEL_CONFIANZA_POR_EVIDENCIA) as $estadoConocido) {
            $estadoLower = mb_strtolower($estadoConocido, 'UTF-8');
            if (mb_stripos($confLower, $estadoLower, 0, 'UTF-8') !== false) {
                if (!in_array($estadoConocido, $estadosReales, true)) {
                    return "La confianza ('{$confianza}') declara '{$estadoConocido}', pero las afirmaciones citadas tienen estado real: " . implode(', ', $estadosReales) . '.';
                }
            }
        }

        if (mb_stripos($confLower, 'confirmado', 0, 'UTF-8') !== false
            && !in_array('Confirmado por el cliente', $estadosReales, true)
        ) {
            return "La confianza ('{$confianza}') menciona confirmación del cliente inexistente en las citas (" . implode(', ', $estadosReales) . ').';
        }

        // Verificar que la confianza no infle el nivel por encima de los estados reales citados
        $nivelesReales = [];
        foreach ($estadosReales as $est) {
            $nivelesReales[] = self::NIVEL_CONFIANZA_POR_EVIDENCIA[$est] ?? 'baja';
        }
        $tieneAltaReal = in_array('alta', $nivelesReales, true);
        $tieneMediaReal = in_array('media', $nivelesReales, true);

        if (preg_match('/\balta\b/u', $confLower) === 1 && !$tieneAltaReal) {
            return "La confianza ('{$confianza}') declara nivel 'alta', pero ninguna cita es 'Confirmado por el cliente' o 'Corroborado por fuentes independientes' (" . implode(', ', $estadosReales) . ').';
        }
        if (preg_match('/\bmedia\b/u', $confLower) === 1 && !$tieneMediaReal && !$tieneAltaReal) {
            return "La confianza ('{$confianza}') declara nivel 'media', pero las citas solo tienen estado débil/bajo (" . implode(', ', $estadosReales) . ').';
        }

        // Verificar que mencione al menos el estado_evidencia real o el nivel permitido
        $coincideEstadoONivel = false;
        foreach ($estadosReales as $est) {
            if (mb_stripos($confLower, mb_strtolower($est, 'UTF-8'), 0, 'UTF-8') !== false) {
                $coincideEstadoONivel = true;
                break;
            }
            $nivelEst = self::NIVEL_CONFIANZA_POR_EVIDENCIA[$est] ?? 'baja';
            if (preg_match('/\b' . preg_quote($nivelEst, '/') . '\b/u', $confLower) === 1) {
                $coincideEstadoONivel = true;
                break;
            }
        }

        if (!$coincideEstadoONivel) {
            return "La confianza ('{$confianza}') no corresponde al estado_evidencia real de las citas (" . implode(', ', $estadosReales) . ').';
        }

        return null;
    }
}
