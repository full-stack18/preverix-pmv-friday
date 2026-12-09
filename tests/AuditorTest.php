<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../app/includes/auditor.php';

final class AuditorTest extends TestCase
{
    private AuditorVaciosPreverix $auditor;

    protected function setUp(): void
    {
        $this->auditor = new AuditorVaciosPreverix();
    }

    /**
     * Prueba 1: Celda sin afirmaciones vigentes debe clasificarse como "Sin evidencia".
     */
    public function testCeldaSinEvidencia(): void
    {
        $resultado = $this->auditor->auditarDesdeDatos([], [], [], 1, false);
        $celda = $resultado['matriz']['Procura de proyectos']['Profesional'];

        $this->assertSame(AuditorVaciosPreverix::ESTADO_SIN_EVIDENCIA, $celda['estado']);
        $this->assertTrue($celda['es_vacio']);
        $this->assertNotSame('', $celda['tarea_correctiva']);
        $this->assertSame(9, $resultado['total_vacios']);
    }

    /**
     * Prueba 2: Celda con propuestas únicamente en "Sugerido por PREVERIX" debe clasificarse como "Solo sugerida".
     */
    public function testCeldaSoloSugerida(): void
    {
        $celdasBd = [
            [
                'id' => 2,
                'expediente_id' => 1,
                'familia' => 'Compras de bienes',
                'nivel' => 'Jefatura o Superintendencia',
                'aplicabilidad' => 'Sí',
                'prioridad' => 'Alta',
                'estado' => 'En progreso',
                'descripcion_hipotesis' => 'Hipótesis D0',
                'consulta_es' => 'consulta es',
                'consulta_en' => 'consulta en',
            ],
        ];
        $cargos = [
            [
                'id' => 20,
                'codigo' => 'DEMO-CAR-020',
                'titulo_original' => 'Procurement Superintendent',
                'idioma_titulo' => 'en',
                'traduccion' => 'Superintendente de Compras',
                'familia' => 'Compras de bienes',
                'nivel' => 'Jefatura o Superintendencia',
                'es_simulado' => 1,
            ],
        ];
        $afirmaciones = [
            [
                'id' => 200,
                'codigo' => 'DEMO-AFI-200',
                'cargo_id' => 20,
                'estado_evidencia' => 'Sugerido por PREVERIX',
                'estado_vigencia' => 'vigencia pendiente',
                'es_historica' => 0,
                'familia' => 'Compras de bienes',
                'nivel' => 'Jefatura o Superintendencia',
                'cargo_simulado' => 1,
                'fuente_simulada' => 1,
            ],
        ];

        $resultado = $this->auditor->auditarDesdeDatos($celdasBd, $cargos, $afirmaciones, 1, false);
        $celda = $resultado['matriz']['Compras de bienes']['Jefatura o Superintendencia'];

        $this->assertSame(AuditorVaciosPreverix::ESTADO_SOLO_SUGERIDA, $celda['estado']);
        $this->assertTrue($celda['es_vacio']);
        $this->assertSame(1, $resultado['conteo_por_estado'][AuditorVaciosPreverix::ESTADO_SOLO_SUGERIDA]);
    }

    /**
     * Prueba 3: Celda con al menos una afirmación "Confirmado por el cliente" y "vigente con evidencia".
     */
    public function testCeldaCubiertaConEvidenciaDelCliente(): void
    {
        $cargos = [
            [
                'id' => 1,
                'codigo' => 'CAR-OFF-001',
                'titulo_original' => 'Gerente de Compras',
                'idioma_titulo' => 'es',
                'traduccion' => null,
                'familia' => 'Compras de bienes',
                'nivel' => 'Gerencia',
                'es_simulado' => 0,
            ],
        ];
        $afirmaciones = [
            [
                'id' => 1,
                'codigo' => 'AFI-OFF-001',
                'cargo_id' => 1,
                'estado_evidencia' => 'Confirmado por el cliente',
                'estado_vigencia' => 'vigente con evidencia',
                'es_historica' => 0,
                'familia' => 'Compras de bienes',
                'nivel' => 'Gerencia',
                'cargo_simulado' => 0,
                'fuente_simulada' => 0,
            ],
        ];

        $resultado = $this->auditor->auditarDesdeDatos([], $cargos, $afirmaciones, 1, false);
        $celda = $resultado['matriz']['Compras de bienes']['Gerencia'];

        $this->assertSame(AuditorVaciosPreverix::ESTADO_CON_EVIDENCIA_CLIENTE, $celda['estado']);
        $this->assertFalse($celda['es_vacio']);
        $this->assertSame('', $celda['tarea_correctiva']);
        $this->assertSame(1, $resultado['conteo_por_estado'][AuditorVaciosPreverix::ESTADO_CON_EVIDENCIA_CLIENTE]);
    }

    /**
     * Prueba 4: Matriz completa al 100% (9/9 celdas cubiertas) verificando la frase textual exacta de design.md.
     */
    public function testMatrizCompletaAl100VerificaFraseCierreDesignMd(): void
    {
        $cargos = [];
        $afirmaciones = [];
        $id = 1;

        foreach (AuditorVaciosPreverix::FAMILIAS as $familia) {
            foreach (AuditorVaciosPreverix::NIVELES as $nivel) {
                $cargos[] = [
                    'id' => $id,
                    'codigo' => 'CAR-TEST-' . $id,
                    'titulo_original' => "Cargo {$familia} {$nivel}",
                    'idioma_titulo' => 'es',
                    'traduccion' => null,
                    'familia' => $familia,
                    'nivel' => $nivel,
                    'es_simulado' => 0,
                ];
                $afirmaciones[] = [
                    'id' => $id,
                    'codigo' => 'AFI-TEST-' . $id,
                    'cargo_id' => $id,
                    'estado_evidencia' => 'Confirmado por el cliente',
                    'estado_vigencia' => 'vigente con evidencia',
                    'es_historica' => 0,
                    'familia' => $familia,
                    'nivel' => $nivel,
                    'cargo_simulado' => 0,
                    'fuente_simulada' => 0,
                ];
                $id++;
            }
        }

        $resultado = $this->auditor->auditarDesdeDatos([], $cargos, $afirmaciones, 1, false);
        $fraseEsperadaDesignMd = 'Esta auditoría no declara exhaustividad. Las celdas sin evidencia no implican que los cargos no existan.';

        $this->assertSame(0, $resultado['total_vacios']);
        $this->assertSame(9, $resultado['conteo_por_estado'][AuditorVaciosPreverix::ESTADO_CON_EVIDENCIA_CLIENTE]);
        $this->assertSame($fraseEsperadaDesignMd, $resultado['frase_cierre']);
        $this->assertStringContainsString($fraseEsperadaDesignMd, $resultado['mensaje_cierre']);
    }
}
