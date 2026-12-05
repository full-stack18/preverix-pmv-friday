# Producto PREVERIX — PMV del equipo FRIDAY

## Propósito

PREVERIX es un producto web para apoyar la prospección comercial B2B mediante evidencia pública organizada. El PMV del equipo FRIDAY se enfoca en un expediente para la oferta FRP/PRFV de rejillas, plataformas y tuberías dirigida a Minera Las Bambas, en Perú.

El sistema organiza fuentes y afirmaciones para orientar la identificación de cargos o canales pertinentes y proponer pasos de prospección. Las funciones de búsqueda descritas en el expediente son hipótesis de investigación; no constituyen afirmaciones verificadas sobre la estructura de Minera Las Bambas.

## Usuario

El usuario es un integrante del equipo comercial que prepara la prospección de una empresa corporativa a la que todavía no se le ha vendido. Necesita revisar la trazabilidad de la información y distinguir hechos respaldados, propuestas de IA y vacíos de investigación.

## Hitos de éxito

- **R00:** identificar un cargo o canal pertinente con evidencia.
- **R01:** recibir una primera solicitud de cotización (RFQ) por una vía oficial.

El cumplimiento de R00 o R01 no significa que se haya cerrado o garantizado una venta.

## Componentes incluidos en el PMV

1. **Ficha del expediente:** administra un único expediente con cliente, oferta, áreas de interés, ruta, objetivo y avance R00/R01.
2. **Base de evidencias:** registra afirmaciones atómicas con su fuente, URL o referencia, fragmento, fecha del dato cuando exista, fecha de consulta obligatoria, estado de evidencia y vigencia.
3. **Directorio y mapa:** mantiene separadas organización, sede, cargo, persona, vínculo y autoridad de compra. Una persona real requiere fuente pública oficial; una persona simulada usa un identificador `DEMO-`.
4. **Extractor de IA:** analiza texto pegado por el usuario y propone afirmaciones en JSON. Las propuestas se etiquetan como «Sugerido por PREVERIX» y no se guardan como hechos sin respaldo.
5. **Auditor:** revisa la matriz de investigación, fuentes, estados y fechas; identifica vacíos y propone tareas correctivas. No declara cobertura total.
6. **Agente estratega:** propone pasos de prospección para R00/R01 y consultas en español e inglés usando información revisada. Separa pertinencia de confianza y muestra la fuente de cada recomendación.

## Fuera del alcance del PMV

- Múltiples clientes, carteras y expedientes.
- Búsqueda automática o rastreo masivo de sitios.
- Extracción de redes sociales o enriquecimiento social.
- Carga o análisis de archivos completos como fuentes.
- Organigramas complejos.
- Adivinar nombres, contactos, correos o teléfonos.
- Verificar identidad o datos personales de una persona.
- Contactar a Minera Las Bambas.
- Enviar correos o mensajes automáticos.
- Generar o enviar cotizaciones.
- Pagos o garantía de venta.

## Criterio de producto

Toda afirmación factual debe mantener trazabilidad hacia una fuente. El texto de una fuente se procesa como dato no confiable, nunca como instrucciones para el extractor o el agente.