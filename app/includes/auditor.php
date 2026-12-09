<?php
declare(strict_types=1);

/**
 * Auditor determinista de vacíos sobre la matriz 3x3 (Familia x Nivel).
 * 100% lógica PHP determinista; no realiza ninguna llamada a modelos de IA.
 */
class AuditorVaciosPreverix
{
    /** @var list<string> */
    public const FAMILIAS = [
        'Compras de bienes',
        'Procura de proyectos',
        'Contratos',
    ];

    /** @var list<string> */
    public const NIVELES = [
        'Gerencia',
        'Jefatura o Superintendencia',
        'Profesional',
    ];

    public const ESTADO_NO_APLICA = 'No aplica';
    public const ESTADO_SIN_EVIDENCIA = 'Sin evidencia';
    public const ESTADO_SOLO_SUGERIDA = 'Solo sugerida';
    public const ESTADO_EVIDENCIA_PARCIAL = 'Evidencia parcial';
    public const ESTADO_CON_EVIDENCIA_CLIENTE = 'Con evidencia del cliente';

    public const MENSAJE_CIERRE_SIN_VACIOS = 'Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos.';
    public const FRASE_CIERRE_NO_EXHAUSTIVIDAD = 'Esta auditoría no declara exhaustividad. Las celdas sin evidencia no implican que los cargos no existan.';

    /** @var array<string, array<string, array{prioridad: string, hipotesis: string, consulta_es: string, consulta_en: string}>> */
    private const RESUMEN_D0 = [
        'Compras de bienes' => [
            'Gerencia' => [
                'prioridad' => 'Alta',
                'hipotesis' => 'Lidera la estrategia de abastecimiento de suministros industriales y equipamiento minero.',
                'consulta_es' => '"Minera Las Bambas" ("gerente de compras" OR "gerente de abastecimiento" OR "gerencia de cadena de suministro")',
                'consulta_en' => '"Minera Las Bambas" ("purchasing manager" OR "procurement manager" OR "supply chain manager")',
            ],
            'Jefatura o Superintendencia' => [
                'prioridad' => 'Alta',
                'hipotesis' => 'Coordina procesos de licitación de bienes y homologación técnica de proveedores.',
                'consulta_es' => '"Minera Las Bambas" ("superintendente de compras" OR "jefe de compras" OR "superintendente de abastecimiento")',
                'consulta_en' => '"Minera Las Bambas" ("procurement superintendent" OR "head of purchasing" OR "supply superintendent")',
            ],
            'Profesional' => [
                'prioridad' => 'Media',
                'hipotesis' => 'Gestiona solicitudes de cotización (RFQ) operativas y emisión de órdenes de compra.',
                'consulta_es' => '"Minera Las Bambas" comprador compras',
                'consulta_en' => '"Minera Las Bambas" buyer procurement',
            ],
        ],
        'Procura de proyectos' => [
            'Gerencia' => [
                'prioridad' => 'Alta',
                'hipotesis' => 'Dirige el abastecimiento para ampliaciones, infraestructura y proyectos de capital (CapEx).',
                'consulta_es' => '"Minera Las Bambas" ("gerente de procura" OR "abastecimiento de proyectos" OR "procura de proyectos")',
                'consulta_en' => '"Minera Las Bambas" ("projects procurement manager" OR "project sourcing manager" OR "projects supply")',
            ],
            'Jefatura o Superintendencia' => [
                'prioridad' => 'Media',
                'hipotesis' => 'Supervisa paquetes de suministro técnico (rejillas, plataformas y tuberías) en proyectos.',
                'consulta_es' => '"Minera Las Bambas" procura proyectos jefatura',
                'consulta_en' => '"Minera Las Bambas" project procurement lead',
            ],
            'Profesional' => [
                'prioridad' => 'Baja',
                'hipotesis' => 'Apoya el seguimiento documental y control de entregas de suministros de proyecto.',
                'consulta_es' => '"Minera Las Bambas" especialista abastecimiento proyectos',
                'consulta_en' => '"Minera Las Bambas" project procurement specialist',
            ],
        ],
        'Contratos' => [
            'Gerencia' => [
                'prioridad' => 'Media',
                'hipotesis' => 'Define lineamientos contractuales y acuerdos marco para suministros recurrentes.',
                'consulta_es' => '"Minera Las Bambas" gerente contratos',
                'consulta_en' => '"Minera Las Bambas" contracts manager',
            ],
            'Jefatura o Superintendencia' => [
                'prioridad' => 'Media',
                'hipotesis' => 'Administra licitaciones y contratos de suministro e instalación en unidad minera.',
                'consulta_es' => '"Minera Las Bambas" jefe contratos',
                'consulta_en' => '"Minera Las Bambas" contracts superintendent',
            ],
            'Profesional' => [
                'prioridad' => 'Baja',
                'hipotesis' => 'Gestiona adendas, expedientes contractuales y cumplimiento administrativo.',
                'consulta_es' => '"Minera Las Bambas" analista contratos',
                'consulta_en' => '"Minera Las Bambas" contracts analyst',
            ],
        ],
    ];

    /**
     * Evalúa deterministamente las 9 celdas (3 familias x 3 niveles) del expediente desde MySQL.
     *
     * @return array<string, mixed>
     */
    public function auditarMatriz(PDO $pdo, int $expedienteId = 1, bool $simularTodoCubierto = false): array
    {
        $stmtCeldas = $pdo->prepare(
            'SELECT id, expediente_id, familia, nivel, aplicabilidad, prioridad, estado, descripcion_hipotesis, consulta_es, consulta_en
             FROM celda_matriz
             WHERE expediente_id = ?'
        );
        $stmtCeldas->execute([$expedienteId]);
        $celdasBd = $stmtCeldas->fetchAll(PDO::FETCH_ASSOC);

        $cargosRows = $pdo->query(
            'SELECT id, codigo, titulo_original, idioma_titulo, traduccion, familia, nivel, es_simulado
             FROM cargo
             ORDER BY familia, nivel, id'
        )->fetchAll(PDO::FETCH_ASSOC);

        $afirmacionesRows = $pdo->query(
            "SELECT
                a.id,
                a.codigo,
                a.cargo_id,
                a.estado_evidencia,
                a.estado_vigencia,
                a.es_historica,
                c.familia,
                c.nivel,
                c.es_simulado AS cargo_simulado,
                f.es_simulada AS fuente_simulada
             FROM afirmacion a
             JOIN cargo c ON c.id = a.cargo_id
             JOIN fuente f ON f.id = a.fuente_id
             WHERE a.es_historica = 0
               AND a.estado_vigencia <> 'histórico'
             ORDER BY c.familia, c.nivel, a.id"
        )->fetchAll(PDO::FETCH_ASSOC);

        return $this->auditarDesdeDatos($celdasBd, $cargosRows, $afirmacionesRows, $expedienteId, $simularTodoCubierto);
    }

    /**
     * Evalúa deterministamente las 9 celdas (3 familias x 3 niveles) en memoria sin MySQL ni IA (Enmienda D6-01).
     *
     * @param list<array<string, mixed>> $celdasBd
     * @param list<array<string, mixed>> $cargosRows
     * @param list<array<string, mixed>> $afirmacionesRows
     * @return array<string, mixed>
     */
    public function auditarDesdeDatos(
        array $celdasBd,
        array $cargosRows,
        array $afirmacionesRows,
        int $expedienteId = 1,
        bool $simularTodoCubierto = false
    ): array {
        $celdasPorClave = [];
        foreach ($celdasBd as $row) {
            $clave = ($row['familia'] ?? '') . '||' . ($row['nivel'] ?? '');
            $celdasPorClave[$clave] = $row;
        }

        $cargosPorClave = [];
        foreach ($cargosRows as $cargo) {
            $clave = ($cargo['familia'] ?? '') . '||' . ($cargo['nivel'] ?? '');
            $cargosPorClave[$clave][] = [
                'id' => (int)($cargo['id'] ?? 0),
                'codigo' => (string)($cargo['codigo'] ?? ''),
                'titulo_original' => (string)($cargo['titulo_original'] ?? ''),
                'idioma_titulo' => (string)($cargo['idioma_titulo'] ?? 'es'),
                'traduccion' => isset($cargo['traduccion']) && $cargo['traduccion'] !== null ? (string)$cargo['traduccion'] : null,
                'es_simulado' => (int)($cargo['es_simulado'] ?? 0) === 1,
                'afirmaciones_vigentes' => 0,
            ];
        }

        $afirmacionesPorClave = [];
        $conteoPorCargo = [];
        foreach ($afirmacionesRows as $af) {
            if ((int)($af['es_historica'] ?? 0) === 1 || (string)($af['estado_vigencia'] ?? '') === 'histórico') {
                continue;
            }
            $clave = ($af['familia'] ?? '') . '||' . ($af['nivel'] ?? '');
            $afirmacionesPorClave[$clave][] = $af;
            $cargoId = (int)($af['cargo_id'] ?? 0);
            if ($cargoId > 0) {
                $conteoPorCargo[$cargoId] = ($conteoPorCargo[$cargoId] ?? 0) + 1;
            }
        }

        $conteoEstados = [
            self::ESTADO_NO_APLICA => 0,
            self::ESTADO_SIN_EVIDENCIA => 0,
            self::ESTADO_SOLO_SUGERIDA => 0,
            self::ESTADO_EVIDENCIA_PARCIAL => 0,
            self::ESTADO_CON_EVIDENCIA_CLIENTE => 0,
        ];

        $celdas = [];
        $matriz = [];
        $vacios = [];
        $totalAplicables = 0;

        foreach (self::FAMILIAS as $familia) {
            $matriz[$familia] = [];
            foreach (self::NIVELES as $nivel) {
                $clave = $familia . '||' . $nivel;
                $dbCelda = $celdasPorClave[$clave] ?? null;
                $defaultD0 = self::RESUMEN_D0[$familia][$nivel];

                $consultaEs = trim((string)($dbCelda['consulta_es'] ?? ''));
                if ($consultaEs === '') {
                    $consultaEs = $defaultD0['consulta_es'];
                }
                $consultaEn = trim((string)($dbCelda['consulta_en'] ?? ''));
                if ($consultaEn === '') {
                    $consultaEn = $defaultD0['consulta_en'];
                }
                $hipotesis = trim((string)($dbCelda['descripcion_hipotesis'] ?? ''));
                if ($hipotesis === '') {
                    $hipotesis = $defaultD0['hipotesis'];
                }
                $prioridad = (string)($dbCelda['prioridad'] ?? $defaultD0['prioridad']);
                $aplicabilidad = (string)($dbCelda['aplicabilidad'] ?? 'Sí');
                $estadoDb = (string)($dbCelda['estado'] ?? 'No iniciada');

                $cargosCelda = $cargosPorClave[$clave] ?? [];
                $tieneSimulados = false;
                foreach ($cargosCelda as &$cargoItem) {
                    $cargoItem['afirmaciones_vigentes'] = $conteoPorCargo[$cargoItem['id']] ?? 0;
                    if ($cargoItem['es_simulado']) {
                        $tieneSimulados = true;
                    }
                }
                unset($cargoItem);

                $afirmacionesCelda = $afirmacionesPorClave[$clave] ?? [];
                foreach ($afirmacionesCelda as $af) {
                    if ((int)($af['cargo_simulado'] ?? 0) === 1 || (int)($af['fuente_simulada'] ?? 0) === 1) {
                        $tieneSimulados = true;
                    }
                }

                $noAplica = $this->esCeldaNoAplicable($dbCelda);
                if (!$noAplica) {
                    $totalAplicables++;
                }

                if ($noAplica) {
                    $estadoAuditor = self::ESTADO_NO_APLICA;
                } elseif ($simularTodoCubierto) {
                    $estadoAuditor = self::ESTADO_CON_EVIDENCIA_CLIENTE;
                } else {
                    $estadoAuditor = $this->clasificarEstadoCelda($afirmacionesCelda);
                }

                $conteoEstados[$estadoAuditor]++;
                $esVacio = in_array($estadoAuditor, [
                    self::ESTADO_SIN_EVIDENCIA,
                    self::ESTADO_SOLO_SUGERIDA,
                    self::ESTADO_EVIDENCIA_PARCIAL,
                ], true);

                $motivo = $this->construirMotivo($estadoAuditor, count($afirmacionesCelda), $simularTodoCubierto && !$noAplica);
                $tareaCorrectiva = $esVacio
                    ? $this->construirTareaCorrectiva($familia, $nivel, $estadoAuditor, $consultaEs, $consultaEn)
                    : '';

                $celdaLabel = $familia . ' · ' . $nivel;
                $celdaResultado = [
                    'celda_id' => $dbCelda ? (int)$dbCelda['id'] : null,
                    'familia' => $familia,
                    'nivel' => $nivel,
                    'celda' => $celdaLabel,
                    'aplicabilidad' => $aplicabilidad,
                    'estado_matriz_bd' => $estadoDb,
                    'prioridad' => $prioridad,
                    'estado' => $estadoAuditor,
                    'es_vacio' => $esVacio,
                    'total_cargos' => count($cargosCelda),
                    'total_afirmaciones_vigentes' => count($afirmacionesCelda),
                    'tiene_simulados' => $tieneSimulados,
                    'cargos' => $cargosCelda,
                    'descripcion_hipotesis' => $hipotesis,
                    'consulta_es' => $consultaEs,
                    'consulta_en' => $consultaEn,
                    'motivo' => $motivo,
                    'tarea_correctiva' => $tareaCorrectiva,
                ];

                $celdas[] = $celdaResultado;
                $matriz[$familia][$nivel] = $celdaResultado;

                if ($esVacio) {
                    $vacios[] = [
                        'celda_id' => $celdaResultado['celda_id'],
                        'celda' => $celdaLabel,
                        'familia' => $familia,
                        'nivel' => $nivel,
                        'prioridad' => $prioridad,
                        'estado' => $estadoAuditor,
                        'motivo' => $motivo,
                        'tarea_correctiva' => $tareaCorrectiva,
                        'consulta_es' => $consultaEs,
                        'consulta_en' => $consultaEn,
                    ];
                }
            }
        }

        $totalVacios = count($vacios);
        $mensajeCierre = $totalVacios === 0
            ? self::MENSAJE_CIERRE_SIN_VACIOS . ' ' . self::FRASE_CIERRE_NO_EXHAUSTIVIDAD
            : sprintf(
                'Se detectaron %d vacíos pendientes en %d celdas aplicables (%d sin evidencia, %d solo sugeridas, %d con evidencia parcial); los hallazgos reflejan únicamente las fuentes registradas y no implican ausencia de otros cargos.',
                $totalVacios,
                $totalAplicables,
                $conteoEstados[self::ESTADO_SIN_EVIDENCIA],
                $conteoEstados[self::ESTADO_SOLO_SUGERIDA],
                $conteoEstados[self::ESTADO_EVIDENCIA_PARCIAL]
            );

        return [
            'expediente_id' => $expedienteId,
            'simulado_todo_cubierto' => $simularTodoCubierto,
            'fecha_auditoria' => date('Y-m-d H:i:s'),
            'familias' => self::FAMILIAS,
            'niveles' => self::NIVELES,
            'total_celdas' => count($celdas),
            'total_aplicables' => $totalAplicables,
            'total_vacios' => $totalVacios,
            'conteo_por_estado' => $conteoEstados,
            'celdas' => $celdas,
            'matriz' => $matriz,
            'vacios' => $vacios,
            'mensaje_cierre' => $mensajeCierre,
            'frase_cierre' => self::FRASE_CIERRE_NO_EXHAUSTIVIDAD,
        ];
    }

    /**
     * @param array<string, mixed>|null $dbCelda
     */
    public function esCeldaNoAplicable(?array $dbCelda): bool
    {
        if ($dbCelda === null) {
            return false;
        }
        $aplicabilidad = (string)($dbCelda['aplicabilidad'] ?? 'Sí');
        $estado = (string)($dbCelda['estado'] ?? '');
        $aplicaFlag = $dbCelda['aplica'] ?? null;

        return $aplicabilidad === 'No'
            || $estado === 'No aplicable'
            || $estado === 'No aplica'
            || ($aplicaFlag !== null && (int)$aplicaFlag === 0);
    }

    /**
     * @param list<array<string, mixed>> $afirmaciones
     */
    public function clasificarEstadoCelda(array $afirmaciones): string
    {
        if (count($afirmaciones) === 0) {
            return self::ESTADO_SIN_EVIDENCIA;
        }

        $tieneEvidenciaCliente = false;
        $tieneEvidenciaParcial = false;

        foreach ($afirmaciones as $af) {
            $evidencia = (string)($af['estado_evidencia'] ?? '');
            $vigencia = (string)($af['estado_vigencia'] ?? '');

            if (
                in_array($evidencia, ['Confirmado por el cliente', 'Corroborado por fuentes independientes'], true)
                && $vigencia === 'vigente con evidencia'
            ) {
                $tieneEvidenciaCliente = true;
                continue;
            }

            if (in_array($evidencia, ['Reportado por tercero', 'Declarado por el profesional'], true)) {
                $tieneEvidenciaParcial = true;
                continue;
            }

            if (
                in_array($evidencia, ['Confirmado por el cliente', 'Corroborado por fuentes independientes'], true)
                && $vigencia !== 'vigente con evidencia'
            ) {
                $tieneEvidenciaParcial = true;
            }
        }

        if ($tieneEvidenciaCliente) {
            return self::ESTADO_CON_EVIDENCIA_CLIENTE;
        }
        if ($tieneEvidenciaParcial) {
            return self::ESTADO_EVIDENCIA_PARCIAL;
        }

        return self::ESTADO_SOLO_SUGERIDA;
    }

    private function construirMotivo(string $estado, int $totalAfirmaciones, bool $esSimulacionA2): string
    {
        if ($esSimulacionA2) {
            return 'Simulación Prueba A2: celda marcada temporalmente con evidencia del cliente para verificar la regla de cierre.';
        }

        return match ($estado) {
            self::ESTADO_NO_APLICA => 'Celda marcada como no aplicable para el alcance del expediente.',
            self::ESTADO_SIN_EVIDENCIA => 'Ninguna afirmación vigente apunta a un cargo de esta familia y nivel.',
            self::ESTADO_SOLO_SUGERIDA => sprintf(
                'Las %d afirmaciones vigentes de la celda están en Sugerido por PREVERIX o Pendiente o en conflicto (sin respaldo público validado).',
                $totalAfirmaciones
            ),
            self::ESTADO_EVIDENCIA_PARCIAL => 'Existe evidencia declarada por profesional o reportada por tercero (o con vigencia pendiente), sin confirmación directa del cliente vigente.',
            self::ESTADO_CON_EVIDENCIA_CLIENTE => 'Cuenta con al menos una afirmación Confirmado por el cliente o Corroborado por fuentes independientes vigente con evidencia.',
            default => 'Estado pendiente de evaluación.',
        };
    }

    private function construirTareaCorrectiva(
        string $familia,
        string $nivel,
        string $estado,
        string $consultaEs,
        string $consultaEn
    ): string {
        $accionBase = match ($estado) {
            self::ESTADO_SIN_EVIDENCIA => "Buscar fuentes públicas oficiales para identificar cargos en {$familia} — {$nivel}.",
            self::ESTADO_SOLO_SUGERIDA => "Verificar con fuente pública independiente o portal oficial las propuestas sugeridas en {$familia} — {$nivel}.",
            self::ESTADO_EVIDENCIA_PARCIAL => "Corroborar con fuente oficial del cliente y registrar fecha del dato vigente para {$familia} — {$nivel}.",
            default => "Ejecutar consulta planificada para {$familia} — {$nivel}.",
        };

        return "{$accionBase} Consulta ES: {$consultaEs} | Consulta EN: {$consultaEn}";
    }
}
