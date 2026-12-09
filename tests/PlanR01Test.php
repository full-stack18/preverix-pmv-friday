<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../app/includes/plan_r01.php';

final class PlanR01Test extends TestCase
{
    private ValidadorPlanR01 $validador;

    /** @var array<string, mixed> */
    private array $catalogoBase;

    protected function setUp(): void
    {
        $this->validador = new ValidadorPlanR01();
        $this->catalogoBase = [
            'afirmaciones' => [
                'AFI-OFF-001' => [
                    'estado_evidencia' => 'Confirmado por el cliente',
                    'simulado' => false,
                ],
                'AFI-OFF-003' => [
                    'estado_evidencia' => 'Declarado por el profesional',
                    'simulado' => false,
                ],
                'DEMO-AFI-004' => [
                    'estado_evidencia' => 'Sugerido por PREVERIX',
                    'simulado' => true,
                ],
            ],
            'cargos' => [
                'CAR-OFF-001' => [
                    'simulado' => false,
                    'estados_evidencia' => ['Confirmado por el cliente'],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function construirPlanBase(): array
    {
        return [
            'plan_r01' => [
                [
                    'paso' => 1,
                    'hito' => 'registro',
                    'accion' => 'Revisar requisitos vigentes del portal oficial de proveedores.',
                    'cargo_o_canal' => 'AFI-OFF-003 · Registro para Proveedores - Las Bambas',
                    'pertinencia' => 'alta',
                    'confianza' => 'Media - Declarado por el profesional',
                    'afirmaciones_citadas' => ['AFI-OFF-003'],
                    'es_verificacion' => false,
                    'simulado' => false,
                ],
                [
                    'paso' => 2,
                    'hito' => 'categoría',
                    'accion' => 'Verificar categoría aplicable a rejillas, plataformas y tuberías FRP.',
                    'cargo_o_canal' => 'AFI-OFF-003 · Portal oficial de proveedores',
                    'pertinencia' => 'alta',
                    'confianza' => 'Media - Declarado por el profesional',
                    'afirmaciones_citadas' => ['AFI-OFF-003'],
                    'es_verificacion' => false,
                    'simulado' => false,
                ],
                [
                    'paso' => 3,
                    'hito' => 'interlocutor',
                    'accion' => 'Validar en fuentes públicas oficiales el interlocutor de Compras de bienes.',
                    'cargo_o_canal' => 'CAR-OFF-001 · Gerente de Compras',
                    'pertinencia' => 'alta',
                    'confianza' => 'Alta - Confirmado por el cliente',
                    'afirmaciones_citadas' => ['AFI-OFF-001'],
                    'es_verificacion' => false,
                    'simulado' => false,
                ],
                [
                    'paso' => 4,
                    'hito' => 'presentación',
                    'accion' => 'Preparar dossier técnico de soluciones FRP/PRFV para canal oficial.',
                    'cargo_o_canal' => 'AFI-OFF-001 · Minera Las Bambas S.A.',
                    'pertinencia' => 'alta',
                    'confianza' => 'Alta - Confirmado por el cliente',
                    'afirmaciones_citadas' => ['AFI-OFF-001', 'AFI-OFF-003'],
                    'es_verificacion' => false,
                    'simulado' => false,
                ],
                [
                    'paso' => 5,
                    'hito' => 'evaluación',
                    'accion' => 'Confirmar criterios técnicos y de homologación documental en el portal.',
                    'cargo_o_canal' => 'AFI-OFF-003 · Portal oficial de proveedores',
                    'pertinencia' => 'media',
                    'confianza' => 'Media - Declarado por el profesional',
                    'afirmaciones_citadas' => ['AFI-OFF-003'],
                    'es_verificacion' => false,
                    'simulado' => false,
                ],
                [
                    'paso' => 6,
                    'hito' => 'solicitud de cotización',
                    'accion' => 'Monitorear publicaciones oficiales del canal sobre eventuales RFQ sin contacto directo.',
                    'cargo_o_canal' => 'AFI-OFF-003 · Portal oficial de proveedores',
                    'pertinencia' => 'alta',
                    'confianza' => 'Media - Declarado por el profesional',
                    'afirmaciones_citadas' => ['AFI-OFF-003'],
                    'es_verificacion' => false,
                    'simulado' => false,
                ],
            ],
            'vacios_que_limitan_el_plan' => [
                [
                    'celda' => 'Procura de proyectos · Profesional',
                    'estado' => 'Sin evidencia',
                    'impacto' => 'Requiere verificación previa en fuentes oficiales.',
                ],
            ],
            'advertencia' => ValidadorPlanR01::ADVERTENCIA_OBLIGATORIA,
        ];
    }

    /**
     * Prueba 1: Plan válido de 6 hitos secuenciales con citas existentes y advertencia literal es aceptado.
     */
    public function testPlanValidoDe6HitosAceptado(): void
    {
        $json = json_encode($this->construirPlanBase(), JSON_THROW_ON_ERROR);
        $resultado = $this->validador->validarJsonPlanConCatalogo($json, $this->catalogoBase);

        $this->assertTrue($resultado['valido']);
        $this->assertSame([], $resultado['errores']);
        $this->assertNotNull($resultado['plan']);
        $this->assertCount(6, $resultado['plan']['plan_r01']);
    }

    /**
     * Prueba 2: Plan con un paso sin citas en afirmaciones_citadas es rechazado deterministamente.
     */
    public function testPlanConPasoSinCitaRechazado(): void
    {
        $plan = $this->construirPlanBase();
        $plan['plan_r01'][2]['afirmaciones_citadas'] = [];

        $json = json_encode($plan, JSON_THROW_ON_ERROR);
        $resultado = $this->validador->validarJsonPlanConCatalogo($json, $this->catalogoBase);

        $this->assertFalse($resultado['valido']);
        $this->assertNotEmpty($resultado['errores']);
        $this->assertNull($resultado['plan']);
        $this->assertStringContainsString('afirmaciones_citadas', implode(' | ', $resultado['errores']));
    }

    /**
     * Prueba 3: Plan que mezcla pertinencia con confianza o infla evidencia débil a confianza alta es rechazado.
     */
    public function testPlanQueMezclaPertinenciaYConfianzaRechazado(): void
    {
        $plan = $this->construirPlanBase();
        $plan['plan_r01'][2]['afirmaciones_citadas'] = ['DEMO-AFI-004'];
        $plan['plan_r01'][2]['es_verificacion'] = true;
        $plan['plan_r01'][2]['simulado'] = true;
        $plan['plan_r01'][2]['confianza'] = 'Alta por pertinencia comercial y utilidad comercial';

        $json = json_encode($plan, JSON_THROW_ON_ERROR);
        $resultado = $this->validador->validarJsonPlanConCatalogo($json, $this->catalogoBase);

        $this->assertFalse($resultado['valido']);
        $this->assertNull($resultado['plan']);
        $this->assertStringContainsString('pertinencia', implode(' | ', $resultado['errores']));
    }
}
