<?php
declare(strict_types=1);

/**
 * Validadores puros y funciones de filtrado/sanitización desacopladas de HTTP,
 * $_POST/$_GET y PDO (Enmienda D6-01).
 */
class ValidadoresAppPreverix
{
    /** @var list<string> */
    public const ESTADOS_EVIDENCIA = [
        'Confirmado por el cliente',
        'Declarado por el profesional',
        'Corroborado por fuentes independientes',
        'Reportado por tercero',
        'Sugerido por PREVERIX',
        'Pendiente o en conflicto',
        'Validado por el usuario',
    ];

    /** @var list<string> */
    public const ESTADOS_VIGENCIA = [
        'vigente con evidencia',
        'vigencia pendiente',
        'histórico',
    ];

    /** @var list<string> */
    public const TIPOS_FUENTE_EXTRACTOR = [
        'Oficial del cliente',
        'Declaración del profesional',
        'Tercero',
    ];

    /**
     * Filtra filas del directorio en memoria usando comparación estricta (inmune a SQLi).
     *
     * @param list<array<string, mixed>> $rows
     * @param array<string, string> $filtros
     * @return list<array<string, mixed>>
     */
    public static function filtrarDirectorio(array $rows, array $filtros): array
    {
        $tipo = (string)($filtros['tipo'] ?? '');
        $familia = (string)($filtros['familia'] ?? '');
        $nivel = (string)($filtros['nivel'] ?? '');
        $estado = (string)($filtros['estado'] ?? '');
        $vigencia = (string)($filtros['vigencia'] ?? '');

        return array_values(array_filter(
            $rows,
            static fn(array $r): bool =>
                ($tipo === '' || ($r['tipo'] ?? '') === $tipo)
                && ($familia === '' || ($r['familia'] ?? '') === $familia)
                && ($nivel === '' || ($r['nivel'] ?? '') === $nivel)
                && ($estado === '' || ($r['estado_evidencia'] ?? '') === $estado)
                && ($vigencia === '' || ($r['estado_vigencia'] ?? '') === $vigencia)
        ));
    }

    /**
     * Valida los datos de registro manual de una fuente sin depender de MySQL.
     *
     * @param array<string, mixed> $input
     * @return array{codigo: string, titulo: string, tipo: string, fecha_dato: ?string, es_simulada: int}
     */
    public static function validarFuenteRegistro(array $input): array
    {
        $codigo = trim((string)($input['codigo'] ?? ''));
        $titulo = trim((string)($input['titulo'] ?? ''));
        $tipo = (string)($input['tipo'] ?? '');
        $fechaDatoRaw = trim((string)($input['fecha_dato'] ?? ''));

        if ($codigo === '' || $titulo === '') {
            throw new RuntimeException('Completa los campos obligatorios: código y título de la fuente.');
        }
        if (!in_array($tipo, self::TIPOS_FUENTE_EXTRACTOR, true)) {
            throw new RuntimeException('Selecciona un tipo de fuente permitido.');
        }

        $fechaDato = null;
        if ($fechaDatoRaw !== '') {
            $dt = DateTimeImmutable::createFromFormat('Y-m-d', $fechaDatoRaw);
            if (!$dt || $dt->format('Y-m-d') !== $fechaDatoRaw) {
                throw new RuntimeException('La fecha del dato debe tener formato AAAA-MM-DD.');
            }
            $fechaDato = $fechaDatoRaw;
        }

        return [
            'codigo' => $codigo,
            'titulo' => $titulo,
            'tipo' => $tipo,
            'fecha_dato' => $fechaDato,
            'es_simulada' => str_starts_with($codigo, 'DEMO-') ? 1 : 0,
        ];
    }

    /**
     * Valida la consistencia entre entidad, fuente e insumos del formulario P4 sin I/O.
     *
     * @param array<string, mixed> $input
     * @return array{
     *   entity: string,
     *   fuente_id: int,
     *   target_id: int,
     *   atributo: string,
     *   valor: string,
     *   fragmento_literal: string,
     *   estado_evidencia: string,
     *   estado_vigencia: string
     * }
     */
    public static function validarDatosAfirmacion(array $input, array $entityColumns): array
    {
        $entity = (string)($input['entity'] ?? '');
        if (!isset($entityColumns[$entity])) {
            throw new RuntimeException('Selecciona una entidad válida.');
        }

        $sourceId = filter_var($input['fuente_id'] ?? null, FILTER_VALIDATE_INT);
        $targetId = filter_var($input['target_id'] ?? null, FILTER_VALIDATE_INT);
        $attribute = trim((string)($input['atributo'] ?? ''));
        $value = trim((string)($input['valor'] ?? ''));
        $excerpt = trim((string)($input['fragmento_literal'] ?? ''));
        $evidence = (string)($input['estado_evidencia'] ?? '');
        $currency = (string)($input['estado_vigencia'] ?? '');

        if (!$sourceId || $attribute === '' || $value === '' || $excerpt === '') {
            throw new RuntimeException('No se guarda sin fuente, atributo, valor y fragmento de respaldo.');
        }
        if (!in_array($evidence, self::ESTADOS_EVIDENCIA, true) || !in_array($currency, self::ESTADOS_VIGENCIA, true)) {
            throw new RuntimeException('Selecciona estados permitidos.');
        }
        if (!$targetId) {
            throw new RuntimeException('Selecciona el registro al que corresponde la afirmación.');
        }

        return [
            'entity' => $entity,
            'fuente_id' => (int)$sourceId,
            'target_id' => (int)$targetId,
            'atributo' => $attribute,
            'valor' => $value,
            'fragmento_literal' => $excerpt,
            'estado_evidencia' => $evidence,
            'estado_vigencia' => $currency,
        ];
    }

    /**
     * Valida y sanitiza el payload JSON del endpoint POST /app/api/informe.php sin I/O.
     *
     * @param array<string, mixed> $payload
     * @return array{ok: bool, status: int, error?: string, data?: array{total_vacios: int, resumen: string, detalle_json: string, origen: string}}
     */
    public static function validarPayloadInforme(array $payload): array
    {
        if (!isset($payload['resumen']) || !is_string($payload['resumen'])) {
            return [
                'ok' => false,
                'status' => 400,
                'error' => 'El campo resumen es obligatorio y debe ser texto.',
            ];
        }

        $resumenBruto = trim($payload['resumen']);
        if ($resumenBruto === '' || mb_strlen($resumenBruto, 'UTF-8') > 1000) {
            return [
                'ok' => false,
                'status' => 400,
                'error' => 'El campo resumen no puede estar vacío ni exceder los 1000 caracteres.',
            ];
        }

        $sinBloquesPeligrosos = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', '', $resumenBruto) ?? $resumenBruto;
        $resumenPlano = trim(strip_tags(html_entity_decode($sinBloquesPeligrosos, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        $resumenPlano = trim(strip_tags($resumenPlano));

        if ($resumenPlano === '' || mb_strlen($resumenPlano, 'UTF-8') > 1000) {
            return [
                'ok' => false,
                'status' => 400,
                'error' => 'El campo resumen quedó vacío tras neutralizar HTML/scripts o excede los 1000 caracteres.',
            ];
        }

        if (!array_key_exists('total_vacios', $payload) || filter_var($payload['total_vacios'], FILTER_VALIDATE_INT) === false) {
            return [
                'ok' => false,
                'status' => 400,
                'error' => 'El campo total_vacios es obligatorio y debe ser un número entero.',
            ];
        }

        $totalVacios = (int)$payload['total_vacios'];
        if ($totalVacios < 0) {
            return [
                'ok' => false,
                'status' => 400,
                'error' => 'El campo total_vacios no puede ser negativo.',
            ];
        }

        $detalleRaw = $payload['detalle'] ?? ($payload['detalle_json'] ?? null);
        if ($detalleRaw === null) {
            return [
                'ok' => false,
                'status' => 400,
                'error' => 'El campo detalle es obligatorio.',
            ];
        }

        if (is_string($detalleRaw)) {
            try {
                $detalleDecodificado = json_decode($detalleRaw, true, 512, JSON_THROW_ON_ERROR);
                $detalleJson = json_encode($detalleDecodificado, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } catch (JsonException) {
                $detalleJson = json_encode(['texto' => strip_tags($detalleRaw)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        } else {
            $detalleJson = json_encode($detalleRaw, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        if ($detalleJson === false) {
            return [
                'ok' => false,
                'status' => 400,
                'error' => 'No se pudo serializar detalle a JSON válido.',
            ];
        }

        $origenRaw = trim(strip_tags((string)($payload['origen'] ?? 'n8n')));
        $origen = $origenRaw !== '' ? mb_substr($origenRaw, 0, 50, 'UTF-8') : 'n8n';

        return [
            'ok' => true,
            'status' => 200,
            'data' => [
                'total_vacios' => $totalVacios,
                'resumen' => $resumenPlano,
                'detalle_json' => $detalleJson,
                'origen' => $origen,
            ],
        ];
    }
}
