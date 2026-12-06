# PREVERIX PMV · Equipo FRIDAY

**Integrante:** Chaupin Sota Juan
**Entrega:** Día 3 · Base de evidencias y aplicación núcleo

PREVERIX organiza evidencia pública para preparar la prospección B2B del caso académico Minera Las Bambas y una oferta FRP/PRFV. La entrega del Día 3 incluye una aplicación PHP sin frameworks, una base MySQL y datos ficticios claramente marcados para demostrar el directorio. Los cargos y las personas `DEMO-` no representan trabajadores ni la estructura real de Minera Las Bambas.

## Instalación local con XAMPP

1. Copia o clona el repositorio dentro de `C:\xampp\htdocs\preverix-pmv-friday` (Windows) o la carpeta `htdocs` de tu instalación de XAMPP.
2. Abre XAMPP e inicia **Apache** y **MySQL**.
3. Entra a `http://localhost/phpmyadmin`, crea una base vacía llamada `preverix_pmv` con cotejamiento `utf8mb4_unicode_ci`.
4. Importa primero `database/schema.sql` y después `database/seed.sql`. La semilla es para una base vacía; no la vuelvas a importar sobre una base ya cargada.
5. Copia `app/config.example.php` como `app/config.php`. Para XAMPP local, completa host, base, usuario y contraseña según tu instalación. `app/config.php` está excluido de Git.
6. Abre `http://localhost/preverix-pmv-friday/app/`.

La aplicación usa PDO, consultas preparadas y `utf8mb4`. El archivo de configuración real no se versiona. No se requiere Composer, npm ni framework.

## Las cuatro pantallas

- **P1 · Ficha de expediente:** valida cliente, país, oferta y objetivo; permite guardar la ficha del caso.
- **P2 · Directorio:** filtra cargos y personas por familia, nivel, estado de evidencia y vigencia. Distingue sugerencias y registros simulados; muestra cargos sin titular y personas sin cargo.
- **P3 · Detalle y evidencia:** separa título original/traducción, muestra fuente enlazada y fechas, y conserva versiones históricas.
- **P4 · Registrar/corregir:** exige fuente, atributo, valor y fragmento. Una corrección inserta otra versión; no reemplaza el valor anterior.

## Verificación de la semilla

Tras importar, estas consultas permiten comprobar los mínimos del reto:

```sql
SELECT COUNT(*) AS fuentes FROM fuente;
SELECT COUNT(*) AS fuentes_oficiales FROM fuente WHERE es_simulada = 0;
SELECT COUNT(*) AS fuentes_demo FROM fuente WHERE es_simulada = 1;
SELECT COUNT(*) AS cargos FROM cargo;
SELECT COUNT(*) AS personas_demo FROM persona WHERE es_simulada = 1;
SELECT COUNT(*) AS vinculos FROM vinculo;
SELECT COUNT(*) AS vinculos_sin_cargo FROM vinculo WHERE cargo_id IS NULL;
SELECT COUNT(*) AS afirmaciones FROM afirmacion;
SELECT estado_evidencia, COUNT(*) FROM afirmacion GROUP BY estado_evidencia;
SELECT estado_vigencia, COUNT(*) FROM afirmacion GROUP BY estado_vigencia;
SELECT COUNT(*) AS celdas_matriz FROM celda_matriz;
SELECT hito, estado FROM accion ORDER BY id;
```

## Pruebas de demostración

Consulta `docs/bitacora-dia3.md` para las cinco pruebas V1–V5, la enmienda al modelo del Día 2, las fuentes oficiales y las explicaciones que puede usar el equipo en su video.

## Archivos de la entrega

- `database/schema.sql` — nueve tablas e invariantes de base de datos.
- `database/seed.sql` — tres fuentes oficiales consultadas el 06/12/2026 y registros simulados con código `DEMO-`.
- `app/` — aplicación PHP y `config.example.php` sin credenciales reales.
- `docs/bitacora-dia3.md` — prompts, explicaciones, estado de tareas, enmiendas y fuentes.
- `.kiro/specs/preverix-pmv/design.md` — diseño original y alcance implementativo del Día 3.

## Límites de la demostración

La semilla no afirma que los cargos o las personas `DEMO-` existan en Las Bambas. No contiene correos ni teléfonos personales, ni registra contacto con la empresa. Las tres afirmaciones de organización remiten a páginas oficiales y mantienen `fecha_dato` en `NULL` cuando la página no presenta una fecha del dato.
