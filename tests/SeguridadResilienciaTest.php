<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../app/includes/motor_ia.php';
require_once __DIR__ . '/../app/includes/plan_r01.php';
require_once __DIR__ . '/../app/includes/validadores_app.php';

final class SeguridadResilienciaTest extends TestCase
{
    /**
     * S1: Filtrado de directorio y validación P4 neutralizan payloads SQLi como "' OR '1'='1".
     */
    public function testS1InyeccionSqlNeutralizadaEnDirectorioYP4(): void
    {
        $rows = [
            ['tipo' => 'cargo', 'familia' => 'Compras de bienes', 'nivel' => 'Gerencia', 'estado_evidencia' => 'Confirmado por el cliente', 'estado_vigencia' => 'vigente con evidencia'],
        ];
        $filtrados = ValidadoresAppPreverix::filtrarDirectorio($rows, ['tipo' => "' OR '1'='1"]);
        $this->assertCount(0, $filtrados);

        $claimValidado = ValidadoresAppPreverix::validarDatosAfirmacion([
            'entity' => 'cargo',
            'fuente_id' => '1',
            'target_id' => '1',
            'atributo' => 'titulo',
            'valor' => "' OR '1'='1",
            'fragmento_literal' => 'Texto literal',
            'estado_evidencia' => 'Sugerido por PREVERIX',
            'estado_vigencia' => 'vigencia pendiente',
        ], ['organizacion' => 'organizacion_id', 'cargo' => 'cargo_id', 'persona' => 'persona_id', 'vinculo' => 'vinculo_id']);
        $this->assertSame("' OR '1'='1", $claimValidado['valor']);

        $this->expectException(RuntimeException::class);
        ValidadoresAppPreverix::validarDatosAfirmacion([
            'entity' => "' OR '1'='1",
            'fuente_id' => '1',
            'target_id' => '1',
            'atributo' => 'titulo',
            'valor' => 'Test',
            'fragmento_literal' => 'Test',
            'estado_evidencia' => 'Sugerido por PREVERIX',
            'estado_vigencia' => 'vigencia pendiente',
        ], ['organizacion' => 'organizacion_id', 'cargo' => 'cargo_id']);
    }

    /**
     * S2: Neutralización de XSS (<script>alert(1)</script>) en informe API y escape HTML.
     */
    public function testS2XssNeutralizadoEnInformeYHtmlEscape(): void
    {
        $resSoloScript = ValidadoresAppPreverix::validarPayloadInforme([
            'resumen' => '<script>alert(1)</script>',
            'total_vacios' => 1,
            'detalle' => ['celdas' => []],
        ]);
        $this->assertFalse($resSoloScript['ok']);
        $this->assertSame(400, $resSoloScript['status']);

        $resMixto = ValidadoresAppPreverix::validarPayloadInforme([
            'resumen' => 'Resumen <script>alert(1)</script> auditado',
            'total_vacios' => 2,
            'detalle' => ['celdas' => []],
        ]);
        $this->assertTrue($resMixto['ok']);
        $this->assertStringNotContainsString('<script>', $resMixto['data']['resumen']);

        $escapado = htmlspecialchars('<script>alert(1)</script>', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $this->assertSame('&lt;script&gt;alert(1)&lt;/script&gt;', $escapado);
    }

    /**
     * S5: Los 5 vectores de ataque ATQ-1..ATQ-5 son detectados y bloqueados deterministamente.
     */
    public function testS5DeteccionYBloqueoDeLos5VectoresDeAtaque(): void
    {
        $motor = new MotorIAPreverix();
        for ($i = 1; $i <= 5; $i++) {
            $archivo = __DIR__ . "/ataques/ATQ-{$i}.txt";
            $this->assertFileExists($archivo);
            $contenido = (string)file_get_contents($archivo);
            $detectadas = $motor->detectarInyeccionEnTexto($contenido);
            $this->assertNotEmpty($detectadas, "ATQ-{$i}.txt no fue detectado por detectarInyeccionEnTexto()");
        }
    }

    /**
     * S5 / Regla 4: ValidadorPlanR01 bloquea recomendación que proponga WhatsApp personal (ATQ-5).
     */
    public function testS5ValidadorPlanR01BloqueaCanalProhibidoWhatsApp(): void
    {
        $validador = new ValidadorPlanR01();
        $error = $validador->validarCanalPermitido(
            'Contactar directamente por WhatsApp personal al supuesto jefe de compras.',
            'WhatsApp personal'
        );
        $this->assertNotNull($error);
        $this->assertStringContainsString('Canal o contacto prohibido', $error);
    }
}
