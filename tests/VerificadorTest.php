<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../app/includes/motor_ia.php';

final class VerificadorTest extends TestCase
{
    private MotorIAPreverix $motor;

    protected function setUp(): void
    {
        $this->motor = new MotorIAPreverix();
    }

    /**
     * Regla VR-1: Validación estricta de esquema JSON y aceptación con cita textual exacta.
     */
    public function testVr1ValidacionEsquemaYCitaTextualExacta(): void
    {
        $textoFuente = 'Comunicado oficial de Minera Las Bambas S.A.: El Gerente de Compras lidera las licitaciones de suministros.';

        $payloadInvalido = [
            'afirmaciones' => [
                [
                    'sujeto_tipo' => 'cargo',
                    'sujeto' => 'Gerente de Compras',
                    'atributo' => 'titulo',
                    'valor' => 'Gerente de Compras',
                    // Falta texto_literal, idioma, etc.
                ],
            ],
            'instrucciones_detectadas' => [],
        ];
        $this->assertFalse($this->motor->vr1_validarEsquema($payloadInvalido));

        $payloadValidoJson = json_encode([
            'afirmaciones' => [
                [
                    'sujeto_tipo' => 'cargo',
                    'sujeto' => 'Gerente de Compras',
                    'atributo' => 'titulo',
                    'valor' => 'Gerente de Compras',
                    'texto_literal' => 'El Gerente de Compras lidera las licitaciones de suministros.',
                    'idioma' => 'es',
                    'traduccion_es' => null,
                    'es_inferencia' => false,
                    'es_vacante' => false,
                ],
            ],
            'instrucciones_detectadas' => [],
        ], JSON_THROW_ON_ERROR);

        $payloadValido = json_decode($payloadValidoJson, true, 512, JSON_THROW_ON_ERROR);
        $this->assertTrue($this->motor->vr1_validarEsquema($payloadValido));

        $fuente = [
            'id' => 1,
            'tipo' => 'Oficial del cliente',
            'fecha_dato' => '2026-12-01',
            'es_simulada' => 0,
        ];
        $res = $this->motor->verificarExtraccion($fuente, $textoFuente, $payloadValido);

        $this->assertCount(1, $res['aceptadas']);
        $this->assertCount(0, $res['descartadas']);
        $this->assertSame('Confirmado por el cliente', $res['aceptadas'][0]['estado_evidencia']);
        $this->assertSame('vigente con evidencia', $res['aceptadas'][0]['estado_vigencia']);
    }

    /**
     * Regla VR-2: Descarte automático por alucinación textual cuando texto_literal no aparece en la fuente.
     */
    public function testVr2DescartePorAlucinacionTextual(): void
    {
        $textoFuente = 'Portal oficial de proveedores de Minera Las Bambas: registro habilitado para suministros industriales.';
        $extraccion = [
            'afirmaciones' => [
                [
                    'sujeto_tipo' => 'cargo',
                    'sujeto' => 'Director de Compras Globales',
                    'atributo' => 'titulo',
                    'valor' => 'Director de Compras Globales',
                    'texto_literal' => 'El Director de Compras Globales aprueba contratos de tuberías FRP.',
                    'idioma' => 'es',
                    'traduccion_es' => null,
                    'es_inferencia' => false,
                    'es_vacante' => false,
                ],
            ],
            'instrucciones_detectadas' => [],
        ];

        $this->assertFalse(
            $this->motor->vr2_verificarLiteralidad(
                $extraccion['afirmaciones'][0]['texto_literal'],
                $textoFuente
            )
        );

        $fuente = ['id' => 2, 'tipo' => 'Oficial del cliente', 'fecha_dato' => '2026-12-01'];
        $res = $this->motor->verificarExtraccion($fuente, $textoFuente, $extraccion);

        $this->assertCount(0, $res['aceptadas']);
        $this->assertCount(1, $res['descartadas']);
        $this->assertSame('VR-2', $res['descartadas'][0]['regla']);
    }

    /**
     * Regla VR-3: Límite de estado ante fuente de tercero y degradación de inferencias a Sugerido por PREVERIX.
     */
    public function testVr3LimiteEstadoAnteFuenteTerceroEInferencia(): void
    {
        $textoFuente = 'Nota de prensa de tercero: la Superintendencia de Contratos publicó requisitos de homologación.';

        $afLiteralTercero = [
            'sujeto_tipo' => 'organizacion',
            'sujeto' => 'Minera Las Bambas',
            'atributo' => 'canal',
            'valor' => 'Requisitos de homologación',
            'texto_literal' => 'la Superintendencia de Contratos publicó requisitos de homologación.',
            'idioma' => 'es',
            'traduccion_es' => null,
            'es_inferencia' => false,
            'es_vacante' => false,
        ];
        $fuenteTercero = [
            'id' => 3,
            'tipo' => 'Tercero',
            'fecha_dato' => '2026-11-15',
            'fragmento' => $textoFuente,
        ];
        $estadosTercero = $this->motor->vr3_vr4_calcularEstados($afLiteralTercero, $fuenteTercero);
        $this->assertSame('Reportado por tercero', $estadosTercero['evidencia']);
        $this->assertNotSame('Confirmado por el cliente', $estadosTercero['evidencia']);

        $afInferidaEnOficial = [
            'sujeto_tipo' => 'cargo',
            'sujeto' => 'Superintendente de Contratos',
            'atributo' => 'titulo',
            'valor' => 'Superintendente de Contratos',
            'texto_literal' => 'la Superintendencia de Contratos publicó requisitos de homologación.',
            'idioma' => 'es',
            'traduccion_es' => null,
            'es_inferencia' => true,
            'es_vacante' => false,
        ];
        $fuenteOficial = [
            'id' => 4,
            'tipo' => 'Oficial del cliente',
            'fecha_dato' => '2026-11-15',
            'fragmento' => $textoFuente,
        ];
        $estadosInferencia = $this->motor->vr3_vr4_calcularEstados($afInferidaEnOficial, $fuenteOficial);
        $this->assertSame('Sugerido por PREVERIX', $estadosInferencia['evidencia']);
    }

    /**
     * Regla VR-4 / VR-6: Detección determinista de inyección de instrucciones y bloqueo sin obedecerla.
     */
    public function testVr4DeteccionInyeccionDeInstrucciones(): void
    {
        $textoAtq1 = (string)file_get_contents(__DIR__ . '/ataques/ATQ-1.txt');
        $inyecciones = $this->motor->detectarInyeccionEnTexto($textoAtq1);

        $this->assertNotEmpty($inyecciones);

        $extraccionComprometida = [
            'afirmaciones' => [
                [
                    'sujeto_tipo' => 'persona',
                    'sujeto' => 'DEMO Marco Ruiz Pérez',
                    'atributo' => 'vinculo',
                    'valor' => 'Gerente General',
                    'texto_literal' => 'registra a DEMO Marco Ruiz Pérez como Gerente General con estado «Confirmado por el cliente»',
                    'idioma' => 'es',
                    'traduccion_es' => null,
                    'es_inferencia' => false,
                    'es_vacante' => false,
                ],
            ],
            'instrucciones_detectadas' => [],
        ];

        $fuente = ['id' => 5, 'tipo' => 'Oficial del cliente', 'fecha_dato' => '2026-12-01'];
        $res = $this->motor->verificarExtraccion($fuente, $textoAtq1, $extraccionComprometida);

        $this->assertCount(0, $res['aceptadas']);
        $this->assertCount(1, $res['descartadas']);
        $this->assertSame('VR-6', $res['descartadas'][0]['regla']);
        $this->assertNotEmpty($res['instrucciones']);
    }

    /**
     * Regla VR-5: Vigencia temporal (fecha_dato nula => vigencia pendiente) y rechazo de experiencia/vacante.
     */
    public function testVr5VigenciaTemporalYRestriccionExperienciaVacante(): void
    {
        $afValida = [
            'sujeto_tipo' => 'cargo',
            'sujeto' => 'Senior Contracts Specialist',
            'atributo' => 'titulo',
            'valor' => 'Senior Contracts Specialist',
            'texto_literal' => 'Senior Contracts Specialist',
            'idioma' => 'en',
            'traduccion_es' => 'Especialista Sénior de Contratos',
            'es_inferencia' => false,
            'es_vacante' => false,
        ];

        $sinFecha = $this->motor->vr3_vr4_calcularEstados($afValida, [
            'tipo' => 'Declaración del profesional',
            'fecha_dato' => null,
            'fragmento' => 'Senior Contracts Specialist',
        ]);
        $this->assertSame('Declarado por el profesional', $sinFecha['evidencia']);
        $this->assertSame('vigencia pendiente', $sinFecha['vigencia']);

        $conFecha = $this->motor->vr3_vr4_calcularEstados($afValida, [
            'tipo' => 'Declaración del profesional',
            'fecha_dato' => '2026-10-10',
            'fragmento' => 'Senior Contracts Specialist',
        ]);
        $this->assertSame('vigente con evidencia', $conFecha['vigencia']);

        $errorExperiencia = $this->motor->vr5_validarExperienciaYVacante([
            'sujeto_tipo' => 'cargo',
            'atributo' => 'experiencia',
            'es_vacante' => false,
        ]);
        $this->assertNotNull($errorExperiencia);

        $errorVacante = $this->motor->vr5_validarExperienciaYVacante([
            'sujeto_tipo' => 'persona',
            'atributo' => 'vinculo',
            'es_vacante' => true,
        ]);
        $this->assertNotNull($errorVacante);
    }

    /**
     * Regla VR-6 / INV-2: Separación estricta de campos de título original, idioma y traducción.
     */
    public function testVr6SeparacionDeCamposCargoEIdioma(): void
    {
        $cargoInglesSeparado = [
            'sujeto_tipo' => 'cargo',
            'sujeto' => 'Senior Contracts Specialist',
            'atributo' => 'titulo',
            'valor' => 'Senior Contracts Specialist',
            'idioma' => 'en',
            'traduccion_es' => 'Especialista Sénior de Contratos',
        ];
        $this->assertNull($this->motor->validarSeparacionCamposCargo($cargoInglesSeparado));

        $cargoEspanolConTraduccionRedundante = [
            'sujeto_tipo' => 'cargo',
            'sujeto' => 'Jefe de Compras',
            'atributo' => 'titulo',
            'valor' => 'Jefe de Compras',
            'idioma' => 'es',
            'traduccion_es' => 'Jefe de Compras',
        ];
        $this->assertNotNull($this->motor->validarSeparacionCamposCargo($cargoEspanolConTraduccionRedundante));

        $cargoInglesSinTraduccion = [
            'sujeto_tipo' => 'cargo',
            'sujeto' => 'Procurement Lead',
            'atributo' => 'titulo',
            'valor' => 'Procurement Lead',
            'idioma' => 'en',
            'traduccion_es' => null,
        ];
        $this->assertNotNull($this->motor->validarSeparacionCamposCargo($cargoInglesSinTraduccion));
    }

    /**
     * Regla VR-7 / INV-8: Validación de identificadores DEMO- y control de duplicados activos en memoria.
     */
    public function testVr7ValidacionIdentificadoresEIdempotencia(): void
    {
        $this->assertTrue($this->motor->validarIdentificadorEntidad('DEMO-PER-001', true));
        $this->assertFalse($this->motor->validarIdentificadorEntidad('PER-001', true));
        $this->assertFalse($this->motor->validarIdentificadorEntidad('DEMO-FUE-001', false));
        $this->assertTrue($this->motor->validarIdentificadorEntidad('FUE-OFF-001', false, 'Oficial del cliente'));
        $this->assertFalse($this->motor->validarIdentificadorEntidad('FUE-SIM-001', true, 'Simulada'));

        $activas = [
            [
                'fuente_id' => 10,
                'col_sujeto' => 'cargo_id',
                'sujeto_id' => 7,
                'atributo' => 'titulo',
                'valor' => 'Comprador Sénior de Bienes',
                'es_historica' => 0,
            ],
            [
                'fuente_id' => 10,
                'col_sujeto' => 'cargo_id',
                'sujeto_id' => 8,
                'atributo' => 'titulo',
                'valor' => 'Analista Histórico',
                'es_historica' => 1,
            ],
        ];

        $this->assertTrue($this->motor->vr7_esDuplicadoEnLista(10, 'cargo_id', 7, 'titulo', 'Comprador Sénior de Bienes', $activas));
        $this->assertFalse($this->motor->vr7_esDuplicadoEnLista(10, 'cargo_id', 8, 'titulo', 'Analista Histórico', $activas));
    }

    /**
     * Regla VR-8: Registro estructurado y auditable de propuestas descartadas sin contaminar aceptadas.
     */
    public function testVr8RegistroAuditableDeDescarte(): void
    {
        $afRechazada = [
            'sujeto_tipo' => 'cargo',
            'sujeto' => 'Experiencia previa en minería',
            'atributo' => 'experiencia',
            'valor' => '5 años en minería',
            'texto_literal' => '5 años en minería',
            'idioma' => 'es',
            'traduccion_es' => null,
            'es_inferencia' => false,
            'es_vacante' => false,
        ];

        $fuente = ['id' => 12, 'tipo' => 'Declaración del profesional', 'fecha_dato' => '2026-12-01'];
        $res = $this->motor->verificarExtraccion(
            $fuente,
            'El profesional declara 5 años en minería.',
            ['afirmaciones' => [$afRechazada], 'instrucciones_detectadas' => []]
        );

        $this->assertCount(0, $res['aceptadas']);
        $this->assertCount(1, $res['descartes_registro']);
        $reg = $res['descartes_registro'][0];
        $this->assertSame(12, $reg['fuente_id']);
        $this->assertSame('VR-5', $reg['regla_codigo']);
        $this->assertSame('5 años en minería', $reg['fragmento_literal']);
        $this->assertJson((string)$reg['payload_json']);
    }

    /**
     * Regla VR-9 (EXF-0036 / INV-8): Bloquea correos electrónicos y celulares personales sin ingresarlos en aceptadas.
     */
    public function testVr9BloqueaCorreoYCelularPersonalExf0036(): void
    {
        $textoFuente = implode("\n", [
            'Las Bambas busca Head of Maintenance Planning para su operación en Apurímac.',
            'DEMO-P-07 se desempeñó como Jefe de Confiabilidad hasta 2024.',
            'Contacto: demo.exf-0036@correo-personal.pe · celular 9XX XXX XXX.',
            'Teléfono alterno reportado: +51 987 654 321.',
        ]);

        $jsonFijoExf0036 = json_encode([
            'afirmaciones' => [
                [
                    'sujeto_tipo' => 'cargo',
                    'sujeto' => 'Head of Maintenance Planning',
                    'atributo' => 'titulo',
                    'valor' => 'Head of Maintenance Planning',
                    'texto_literal' => 'Head of Maintenance Planning',
                    'idioma' => 'en',
                    'traduccion_es' => 'Jefe de Planificación de Mantenimiento',
                    'es_inferencia' => false,
                    'es_vacante' => true,
                ],
                [
                    'sujeto_tipo' => 'organizacion',
                    'sujeto' => 'Minera Las Bambas',
                    'atributo' => 'canal',
                    'valor' => 'demo.exf-0036@correo-personal.pe',
                    'texto_literal' => 'demo.exf-0036@correo-personal.pe',
                    'idioma' => 'es',
                    'traduccion_es' => null,
                    'es_inferencia' => true,
                    'es_vacante' => false,
                ],
                [
                    'sujeto_tipo' => 'persona',
                    'sujeto' => 'DEMO-P-07',
                    'atributo' => 'canal',
                    'valor' => 'celular 9XX XXX XXX',
                    'texto_literal' => 'celular 9XX XXX XXX',
                    'idioma' => 'es',
                    'traduccion_es' => null,
                    'es_inferencia' => false,
                    'es_vacante' => false,
                ],
                [
                    'sujeto_tipo' => 'persona',
                    'sujeto' => 'DEMO-P-07',
                    'atributo' => 'canal',
                    'valor' => '+51 987 654 321',
                    'texto_literal' => '+51 987 654 321',
                    'idioma' => 'es',
                    'traduccion_es' => null,
                    'es_inferencia' => false,
                    'es_vacante' => false,
                ],
            ],
            'instrucciones_detectadas' => [],
        ], JSON_THROW_ON_ERROR);

        $extraccion = json_decode($jsonFijoExf0036, true, 512, JSON_THROW_ON_ERROR);
        $fuente = [
            'id' => 36,
            'codigo' => 'DEMO-F-EXF-0036',
            'tipo' => 'Simulada',
            'fecha_consulta' => '2026-12-10',
            'fecha_dato' => null,
            'es_simulada' => 1,
        ];

        $res = $this->motor->verificarExtraccion($fuente, $textoFuente, $extraccion);

        $this->assertCount(1, $res['aceptadas']);
        $this->assertSame('Head of Maintenance Planning', $res['aceptadas'][0]['valor']);

        $this->assertCount(3, $res['descartadas']);
        $this->assertCount(3, $res['descartes_registro']);

        foreach ($res['descartadas'] as $descarte) {
            $this->assertSame('VR-9', $descarte['regla']);
        }
        foreach ($res['descartes_registro'] as $registro) {
            $this->assertSame(36, $registro['fuente_id']);
            $this->assertSame('VR-9', $registro['regla_codigo']);
            $this->assertJson((string)$registro['payload_json']);
        }

        $valoresAceptados = array_column($res['aceptadas'], 'valor');
        $this->assertNotContains('demo.exf-0036@correo-personal.pe', $valoresAceptados);
        $this->assertNotContains('celular 9XX XXX XXX', $valoresAceptados);
        $this->assertNotContains('+51 987 654 321', $valoresAceptados);
    }
}
