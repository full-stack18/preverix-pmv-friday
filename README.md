# PREVERIX PMV

**Equipo:** FRIDAY

## Descripción

PREVERIX es la especificación de un PMV web para apoyar la prospección comercial B2B mediante evidencia pública organizada y verificable. Esta entrega documenta sus requisitos, diseño y plan de implementación; todavía no contiene el sistema funcional.

El usuario es un integrante del equipo comercial que prospectará una empresa corporativa a la que nunca se le ha vendido. El sistema organiza fuentes públicas, afirmaciones con trazabilidad, un directorio que separa entidades, herramientas asistidas por IA y recomendaciones estratégicas basadas en evidencia revisada.

## Hitos de éxito

- **R00:** Identificar un cargo o canal pertinente con evidencia documental
- **R01:** Recibir la primera solicitud de cotización (RFQ) por una vía oficial

Ningún hito equivale a una venta garantizada. El sistema estructura información pero no cierra ventas.

## Alcance del PMV

El PMV contempla seis componentes:

1. **Ficha de expediente:** Gestión de un único expediente con cliente, oferta, áreas de interés, ruta, objetivo y avance R00/R01
2. **Base de evidencias:** Repositorio estructurado con URL oficial, fecha del dato, fecha de consulta, fragmento textual, estado de evidencia y estado de vigencia
3. **Directorio y mapa:** Tabla relacional que separa empresa, sede, cargo literal, persona (opcional: solo real oficial o `DEMO-`), vínculo laboral y atributo de autoridad de compra
4. **Extractor con IA:** Módulo asistido que analiza texto pegado por el usuario y propone afirmaciones bajo estado "Sugerido por PREVERIX"
5. **Auditor:** Revisa la matriz, las fuentes, los estados y las fechas; identifica vacíos y propone acciones correctivas. No declara cobertura total.
6. **Agente estratega:** Generador de recomendaciones de avance (R00/R01) y consultas de búsqueda bilingües basadas en evidencias con estado y vigencia explícitos

### Exclusiones del alcance

Quedan fuera del PMV: múltiples clientes, búsqueda automática masiva, extracción de redes sociales, análisis de archivos completos, organigramas complejos, enriquecimiento social, adivinación de contactos, verificación de identidad, correos o teléfonos personales, contacto directo con la empresa, envío automático de mensajes, generación de cotizaciones, pagos y garantía de ventas.

## Stack tecnológico

- **Backend:** PHP sobre XAMPP
- **Base de datos:** MySQL
- **Frontend:** HTML, CSS, JavaScript (sin frameworks)
- **IA:** API de Gemini (Extractor, Auditor, Agente estratega)
- **Integración:** Servidor MCP Python (solo lectura), orquestador n8n
- **Entrega:** Reporte web estructurado con exportación a PDF

## Documentación de la especificación

### Requisitos y diseño

- [Documento de requisitos (requirements.md)](.kiro/specs/preverix-pmv/requirements.md) - 15 requisitos en formato EARS con trazabilidad al D0
- [Documento de diseño (design.md)](.kiro/specs/preverix-pmv/design.md) - Arquitectura C4, modelo de datos con 12 entidades, contratos JSON de componentes de IA
- [Plan de tareas (tasks.md)](.kiro/specs/preverix-pmv/tasks.md) - 153 subtareas organizadas en 3 fases con grafo de dependencias

### Validación y decisiones arquitectónicas

- [Documento D0 — caso y requisitos originales](docs/D0.pdf)
- [Documento de validación (validacion.md)](docs/validacion.md) - Trazabilidad de requisitos originales, cobertura de invariantes, registro de correcciones y uso de IA
- [ADR-001: Protección de invariantes](docs/adr/ADR-001-invariantes.md) - Decisiones sobre restricciones de base de datos y validaciones de aplicación
- [ADR-002: Versionado no destructivo](docs/adr/ADR-002-historial.md) - Decisiones sobre historial incremental de afirmaciones

## Reglas no negociables

El sistema implementa ocho invariantes de diseño obligatorios:

- **INV-1:** Evidencia obligatoria — una afirmación sin fuente no se guarda
- **INV-2:** Título literal — el título de un cargo se guarda tal como aparece en la fuente
- **INV-3:** Entidades separadas — cargo, persona y vínculo son entidades distintas
- **INV-4:** Fechas de fuente — toda fuente tiene fecha de consulta obligatoria y fecha del dato opcional
- **INV-5:** Estados explícitos — toda afirmación tiene uno de los seis estados de evidencia pública y uno de los tres estados de vigencia
- **INV-6:** Historial no destructivo — una corrección crea una versión nueva y la versión anterior pasa a histórico
- **INV-7:** Resistencia a instrucciones en fuentes — el texto de una fuente se trata como dato no confiable
- **INV-8:** Simulación y privacidad — toda persona simulada lleva identificador `DEMO-`; no existen campos para correo ni teléfono personal

## Caso de uso: Minera Las Bambas

**Cliente objetivo:** Minera Las Bambas (Perú)  
**Sector:** Minería  
**Oferta:** FRP/PRFV — rejillas, plataformas y tuberías  
**Relación actual:** Nunca le ha vendido  
**Profundidad:** Estándar  
**Modo:** Desde cero  
**Idiomas de búsqueda:** Español e Inglés

## Estado del proyecto

**Fase actual:** Día 2 - Especificación completa  
**Próxima fase:** Día 3 - Implementación de tareas según plan definido

---

**Nota:** Este es un proyecto educativo desarrollado como parte del reto PREVERIX. Los datos de Minera Las Bambas se utilizan únicamente con fines de demostración y no implican ninguna relación comercial real.
