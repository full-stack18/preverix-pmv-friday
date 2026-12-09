# Design Document

## Overview

PREVERIX es un producto mínimo viable (PMV) web desarrollado para el equipo comercial del equipo FRIDAY que busca realizar su primera prospección a Minera Las Bambas, Perú, con una oferta de productos FRP/PRFV (rejillas, plataformas y tuberías). El sistema estructura evidencia pública verificable para identificar cargos o canales pertinentes (hito R00) y orientar la preparación hacia una primera solicitud de cotización (hito R01).

### Enmienda de alcance para la implementación del Día 3

La guía y rúbrica del Día 3 acotan la aplicación núcleo a nueve tablas: `organizacion`, `fuente`, `cargo`, `persona`, `vinculo`, `afirmacion`, `celda_matriz`, `expediente` y `accion`. Por ello, `sede`, `autoridad` y `atestacion_usuario` que aparecen en el modelo amplio de esta especificación se difieren; el SQL de D3 no las crea. La tabla `afirmacion` conserva referencias opcionales a una sola entidad de sujeto para este alcance reducido.

Para el D3 evaluado, `estado_evidencia` usa las siete etiquetas del inventario exigido por la guía: los seis estados públicos y `Validado por el usuario`. En esta entrega esa última etiqueta es una clasificación aportada por el usuario, no evidencia pública; toda afirmación, incluida esa, mantiene una fuente obligatoria y no se presenta como verificación independiente. Esta decisión de implementación acota el requisito anterior de atestación separada y queda registrada en `docs/bitacora-dia3.md`.

El diseño respeta estrictamente las seis reglas no negociables del caso: no inventar información, separar entidades conceptuales, no inferir inexistencia, tratar fuentes como datos no confiables, no declarar exhaustividad ni inferir autoridad, y declarar resultados parciales cuando corresponda. Implementa los ocho invariantes de diseño obligatorios (INV-1 a INV-8) mediante restricciones de base de datos, validaciones de aplicación y contratos de API explícitos.

La arquitectura se compone de cinco contenedores: aplicación web PHP sobre XAMPP, base de datos MySQL, API de Gemini para componentes de IA, servidor MCP Python de solo lectura para acceso del agente estratega, y orquestador n8n para flujos definidos. No se utilizan frameworks web frontend; la interfaz se construye con HTML, CSS y JavaScript estándar.

## Key Design Decisions

### Separación estricta de entidades

Organización, Sede, Cargo, Persona, Vínculo laboral y Autoridad de compra se modelan como entidades independientes con tablas separadas. Un cargo puede existir sin titular; una persona puede registrarse sin cargo asignado. Esta separación permite documentar la estructura corporativa sin forzar relaciones inexistentes y facilita el cumplimiento de INV-3.

### Estados de evidencia y atestación del usuario

El campo `estado_evidencia` de AFIRMACION admite únicamente seis estados de evidencia pública verificable: `Confirmado por el cliente`, `Declarado por el profesional`, `Corroborado por fuentes independientes`, `Reportado por tercero`, `Sugerido por PREVERIX` y `Pendiente o en conflicto`. `Validado por el usuario` es la etiqueta de una atestación registrada en la entidad separada ATESTACION_USUARIO; no es un estado de evidencia ni modifica `estado_evidencia`. Las atestaciones no sustituyen fuentes públicas y se muestran en contexto adicional separado, sin incorporarse como evidencia para recomendaciones.

### Versionado no destructivo de afirmaciones

Toda corrección de una afirmación crea una versión nueva con número incremental, fecha y usuario responsable. La versión anterior se marca como histórica sin sobrescribirse. Este diseño implementa INV-6 y permite auditar cambios en la investigación a lo largo del tiempo.

### Títulos literales y alias bilingües

Los títulos de cargo se almacenan exactamente como aparecen en la fuente oficial. Se registran el idioma de la fuente (ISO 639-1) y, opcionalmente, la traducción. Dos campos auxiliares independientes (`Alias español` y `Alias inglés`) permiten búsqueda sin alterar el texto original. Solo el título literal se exporta a PDF. Esta decisión implementa INV-2.

### Prohibición de datos personales sensibles

El modelo de datos omite campos de correo electrónico personal y teléfono personal para personas. Solo se registran personas publicadas oficialmente por el cliente objetivo; los registros ficticios usan prefijo `DEMO-` obligatorio. Las fuentes de redes sociales se rechazan en validación de ingreso. Esta decisión implementa INV-8 y minimiza riesgos de privacidad.

### Componentes de IA con contratos JSON explícitos

Los tres componentes de IA (Extractor, Auditor, Agente estratega) operan mediante contratos JSON estructurados con esquemas de entrada y salida documentados. Las propuestas del extractor se validan contra el texto de entrada para descartar alucinaciones. El auditor nunca declara cobertura total. El agente estratega separa pertinencia de confianza y muestra la fuente de cada recomendación. Ninguna sugerencia de IA se considera evidencia pública sin respaldo independiente.

## Architecture

### C4 Context Diagram (Level 1)

```mermaid
graph TB
    Usuario[Usuario comercial<br/>Equipo FRIDAY]
    PREVERIX[PREVERIX PMV<br/>Sistema de prospección B2B<br/>basado en evidencia pública]
    FuentesOficiales[Fuentes públicas oficiales<br/>Sitio institucional, memoria,<br/>portal de proveedores]
    GeminiAPI[API de Gemini<br/>Extractor, Auditor,<br/>Agente estratega]
    
    Usuario -->|Consulta manualmente<br/>fuentes oficiales| FuentesOficiales
    Usuario -->|Registra URL, fecha y fragmento<br/>de fuentes consultadas| PREVERIX
    PREVERIX -->|Solicita análisis de texto,<br/>auditoría y recomendaciones| GeminiAPI
    PREVERIX -->|Exporta reportes PDF,<br/>visualiza directorio| Usuario
    GeminiAPI -->|Devuelve propuestas JSON<br/>marcadas como Sugerido por PREVERIX| PREVERIX
    
    style PREVERIX fill:#e1f5ff
    style Usuario fill:#fff4e6
    style FuentesOficiales fill:#f0f0f0
    style GeminiAPI fill:#ffe6f0
```

**Nota importante:** PREVERIX no realiza búsquedas automáticas ni contacta a Minera Las Bambas. El usuario consulta manualmente las fuentes públicas oficiales y registra la información obtenida (URL, fechas, fragmentos) en el sistema.

### C4 Container Diagram (Level 2)

```mermaid
graph TB
    Usuario[Usuario comercial]
    
    subgraph "PREVERIX System"
        WebApp[Aplicación web PHP<br/>XAMPP<br/>HTML, CSS, JavaScript]
        MySQL[Base de datos MySQL<br/>Expediente, Evidencias,<br/>Directorio, Afirmaciones]
        MCPServer[Servidor MCP Python<br/>Solo lectura<br/>Consulta para agente estratega]
        n8n[Orquestador n8n<br/>Flujos de extracción,<br/>auditoría y recomendaciones]
    end
    
    GeminiAPI[API de Gemini<br/>Modelos de IA]
    
    Usuario -->|HTTPS| WebApp
    WebApp -->|Lee/Escribe<br/>SQL| MySQL
    WebApp -->|Invoca flujos<br/>HTTP/Webhook| n8n
    n8n -->|Consulta datos<br/>solo lectura| MCPServer
    MCPServer -->|SELECT SQL<br/>read-only| MySQL
    n8n -->|Envía texto y<br/>solicita JSON| GeminiAPI
    GeminiAPI -->|Devuelve JSON<br/>estructurado| n8n
    n8n -->|Almacena resultados<br/>vía aplicación| WebApp
    
    style WebApp fill:#e1f5ff
    style MySQL fill:#fff9e6
    style MCPServer fill:#f0e6ff
    style n8n fill:#e6ffe6
    style Usuario fill:#fff4e6
    style GeminiAPI fill:#ffe6f0
```

## Data Models

### Entity-Relationship Diagram

```mermaid
erDiagram
    EXPEDIENTE ||--o{ ACCION : "registra"
    EXPEDIENTE ||--|| ORGANIZACION : "tiene_cliente"
    ORGANIZACION ||--o{ SEDE : "tiene"
    ORGANIZACION ||--o{ CARGO : "define"
    ORGANIZACION ||--o{ VINCULO : "contrata_en"
    SEDE ||--o{ CARGO : "ubica"
    PERSONA ||--o{ VINCULO : "participa_en"
    CARGO o|--o{ VINCULO : "puede_tener"
    CARGO ||--o| AUTORIDAD : "posee"
    FUENTE ||--o{ AFIRMACION : "respalda"
    AFIRMACION ||--o| ORGANIZACION : "sobre"
    AFIRMACION ||--o| SEDE : "sobre"
    AFIRMACION ||--o| CARGO : "sobre"
    AFIRMACION ||--o| PERSONA : "sobre"
    AFIRMACION ||--o| AUTORIDAD : "sobre"
    AFIRMACION ||--o| ATESTACION_USUARIO : "tiene"
    CELDA_MATRIZ ||--o{ AFIRMACION : "cubre"
    
    EXPEDIENTE {
        int id PK
        string nombre_cliente
        string sector
        string oferta
        string relacion_actual
        text areas_interes
        string ruta
        string estado_avance
        string idiomas_busqueda
        string profundidad
        string modo
        string formato_entrega
        datetime fecha_creacion
        datetime fecha_actualizacion
    }
    
    ORGANIZACION {
        int id PK
        string nombre
        string nombre_legal
        string dominio_oficial
        string alias_espanol
        string alias_ingles
        string pais
        string sector_industria
        datetime fecha_registro
    }
    
    SEDE {
        int id PK
        int organizacion_id FK
        string nombre_sede
        string ciudad
        string region
        string pais
        string tipo_sede
        datetime fecha_registro
    }
    
    CARGO {
        int id PK
        int organizacion_id FK
        int sede_id FK
        string titulo_literal
        string idioma_fuente
        string traduccion
        string alias_espanol
        string alias_ingles
        string area_funcional
        string nivel_jerarquico
        datetime fecha_registro
    }
    
    PERSONA {
        int id PK
        string identificador
        string nombre_completo
        boolean es_simulado
        string tipo_registro
        datetime fecha_registro
    }
    
    VINCULO {
        int id PK
        int persona_id FK
        int organizacion_id FK
        int cargo_id FK
        date fecha_inicio
        date fecha_fin
        string estado_vinculo
        int fuente_id FK
        datetime fecha_registro
    }
    
    AUTORIDAD {
        int id PK
        int cargo_id FK
        string tipo_autoridad
        string ambito_decision
        string nivel_aprobacion
        string estado_autoridad
        int fuente_id FK
        datetime fecha_registro
    }
    
    FUENTE {
        int id PK
        string url
        string tipo_fuente
        string autor
        string referencia_documento
        string seccion
        date fecha_consulta
        date fecha_dato
        text fragmento_texto
        string estado_duplicacion
        int fuente_primaria_id FK
        datetime fecha_registro
    }
    
    AFIRMACION {
        int id PK
        int fuente_id FK
        string sujeto
        string atributo
        string valor
        text fragmento_literal
        string estado_evidencia
        string estado_vigencia
        int version
        int afirmacion_padre_id FK
        boolean es_version_actual
        datetime fecha_creacion
        string usuario_responsable
    }
    
    ATESTACION_USUARIO {
        int id PK
        int afirmacion_id FK
        string estado_atestacion
        string usuario
        date fecha_atestacion
        text comentario
        datetime fecha_registro
    }
    
    CELDA_MATRIZ {
        int id PK
        int expediente_id FK
        string familia_funcional
        string nivel_jerarquico
        string aplicabilidad
        string prioridad
        string estado_investigacion
        text consultas_planificadas
        datetime fecha_registro
    }
    
    ACCION {
        int id PK
        int expediente_id FK
        string tipo_accion
        date fecha_ejecucion
        string responsable
        string canal
        text descripcion
        text resultado
        string estado
        string hito_relacionado
        datetime fecha_registro
    }
```

### Key Constraints and Rules

#### EXPEDIENTE
- **Regla de negocio:** El PMV maneja un único expediente activo
- `nombre_cliente` debe ser "Minera Las Bambas"
- `oferta` debe ser "FRP/PRFV: rejillas, plataformas y tuberías"
- `estado_avance` ∈ {"Preparación inicial", "Búsqueda activa R00", "R00 cumplido", "Prospección R01", "R01 cumplido"}
- `profundidad` debe ser "Estándar"
- `modo` debe ser "Desde cero"
- `formato_entrega` debe ser "Reporte web estructurado con exportación a PDF"

#### ORGANIZACION
- **INV-1:** No puede registrarse sin respaldo documental de FUENTE
- `nombre` almacena el nombre como aparece en las fuentes oficiales
- `dominio_oficial` almacena el dominio web oficial (ej: lasbambas.com)
- `alias_espanol` y `alias_ingles` son campos auxiliares para búsqueda bilingüe

#### SEDE
- **INV-3:** Entidad separada de ORGANIZACION
- Puede existir sin cargos asignados
- `organizacion_id` es obligatorio (FK NOT NULL)

#### CARGO
- **INV-2, INV-3:** Título literal almacenado exactamente como aparece en la fuente
- `titulo_literal` NOT NULL
- `idioma_fuente` almacena código ISO 639-1
- `traduccion` es opcional
- `alias_espanol` y `alias_ingles` son campos auxiliares para búsqueda
- Puede existir sin titular (relación con PERSONA se da mediante VINCULO)
- `organizacion_id` obligatorio (FK NOT NULL)
- `sede_id` opcional (FK NULL permitido) si la fuente no indica a qué sede pertenece

#### PERSONA
- **INV-7, INV-8:** Solo personas oficiales o simuladas con prefijo DEMO-
- `identificador` debe comenzar con "DEMO-" si `es_simulado` = true
- Si `es_simulado` = false, debe existir FUENTE con URL de publicación oficial del cliente
- URLs de redes sociales (linkedin.com, facebook.com, twitter.com, instagram.com) están prohibidas
- NO existen campos de correo electrónico personal ni teléfono personal
- `tipo_registro` ∈ {"Oficial", "Simulado"}

#### VINCULO
- **INV-3:** Entidad separada que relaciona PERSONA con ORGANIZACION, opcionalmente con CARGO
- `persona_id` NOT NULL
- `organizacion_id` NOT NULL
- `cargo_id` puede ser NULL (vínculo sin cargo específico asignado)
- `fecha_inicio` y `fecha_fin` son opcionales
- `fuente_id` NOT NULL (implementa INV-1)
- `estado_vinculo` ∈ {"Activo", "Histórico", "Pendiente de confirmar"}
- Permite modelar relaciones laborales con o sin cargo específico

#### AUTORIDAD
- **Regla de negocio:** No se infiere por jerarquía; requiere evidencia explícita
- `cargo_id` NOT NULL
- `fuente_id` NOT NULL (implementa INV-1)
- `estado_autoridad` ∈ {"Confirmada", "Pendiente", "No aplicable"}
- `tipo_autoridad` ∈ {"Aprobación de órdenes", "Adjudicación", "Gestión de licitaciones", "Otro"}

#### FUENTE
- **INV-1, INV-4:** Toda afirmación factual requiere fuente
- `url` NOT NULL
- `autor` opcional: autor o entidad que publica el documento
- `referencia_documento` opcional: título o identificador del documento
- `seccion` opcional: sección del documento donde se encuentra la información
- `fecha_consulta` NOT NULL (implementa INV-4)
- `fecha_dato` es opcional (implementa INV-4)
- `tipo_fuente` ∈ {"Sitio institucional", "Memoria corporativa", "Portal de proveedores", "Reporte público", "Otro oficial"}
- `estado_duplicacion` ∈ {"Original", "Duplicada de origen"}
- Si `estado_duplicacion` = "Duplicada de origen", `fuente_primaria_id` NOT NULL

#### AFIRMACION
- **INV-1:** `fuente_id` NOT NULL
- **INV-5:** `estado_evidencia` ∈ {"Confirmado por el cliente", "Declarado por el profesional", "Corroborado por fuentes independientes", "Reportado por tercero", "Sugerido por PREVERIX", "Pendiente o en conflicto"} (seis estados públicos)
- **INV-5:** `estado_vigencia` ∈ {"vigente con evidencia", "vigencia pendiente", "histórico"}
- **INV-6:** Versionado no destructivo: al corregir, se crea nueva versión con `version` incremental y `afirmacion_padre_id` apuntando a la anterior
- `es_version_actual` = true solo para la última versión; versiones anteriores se marcan false
- La atestación `Validado por el usuario` se registra en ATESTACION_USUARIO y nunca como valor de `estado_evidencia`
- `estado_atestacion` en ATESTACION_USUARIO tiene la etiqueta fija "Validado por el usuario"; no cambia el estado público de la afirmación
- `sujeto`, `atributo`, `valor` y `fragmento_literal` NOT NULL

#### ATESTACION_USUARIO
- **Regla de negocio:** No sustituye evidencia pública
- `afirmacion_id` NOT NULL
- `usuario` NOT NULL
- `fecha_atestacion` NOT NULL
- `estado_atestacion` = "Validado por el usuario" (etiqueta fija, fuera del enum de evidencia pública)
- Se registra independientemente del `estado_evidencia` de la afirmación y no lo modifica
- Se muestra separada como "Contexto aportado por el usuario" en recomendaciones

#### CELDA_MATRIZ
- **Regla de negocio:** Matriz de investigación para auditoría
- `expediente_id` NOT NULL
- `familia_funcional` ∈ {"Compras de bienes", "Procura de proyectos", "Contratos", "Materiales y almacenes", "Mantenimiento", "Planta"}
- `nivel_jerarquico` ∈ {"Gerencia", "Jefatura o Superintendencia", "Profesional"}
- `aplicabilidad` ∈ {"Aplica", "No aplica"}
- `prioridad` ∈ {"Alta", "Media", "Baja"}
- `estado_investigacion` ∈ {"No iniciada", "En progreso", "Con evidencia", "Bloqueada", "No aplicable"}
- Combinación (expediente_id, familia_funcional, nivel_jerarquico) debe ser única

#### ACCION
- **Regla de negocio:** Registra acciones ejecutadas por el usuario, no automatización
- `expediente_id` NOT NULL
- `tipo_accion` ∈ {"Consulta realizada", "Fuente revisada", "Contacto preparado", "Hito cumplido", "Otra"}
- `canal` NOT NULL: canal o medio de investigación manual utilizado
- Ejemplos de canales válidos: "Consulta web manual", "Revisión de reporte público", "Lectura de memoria corporativa", "Preparación interna", "Análisis de portal institucional"
- NO usar canales de contacto directo como "Correo", "Teléfono", "Mensaje directo"
- `estado` ∈ {"Pendiente", "En gestión", "Completado", "Bloqueado", "No requerido"}
- `fecha_ejecucion` NOT NULL
- `hito_relacionado` ∈ {NULL, "R00", "R01"}
- Si `hito_relacionado` = "R00" o "R01", `tipo_accion` debe ser "Hito cumplido"

## Components and Interfaces

### 1. Extractor de IA (Gemini API)

**Propósito:** Analizar texto pegado por el usuario y proponer afirmaciones estructuradas en JSON. Las propuestas reciben estado `Sugerido por PREVERIX` y no se consideran hechos sin respaldo adicional.

**Validaciones:** R-02, R-11.4

#### Contrato de entrada

**IMPORTANTE: Los siguientes ejemplos JSON son ficticios con fines ilustrativos y no constituyen afirmaciones verificadas sobre Minera Las Bambas ni sobre ninguna entidad real. Utilice datos reales solo cuando provengan de fuentes oficiales documentadas.**

```json
{
  "componente": "extractor",
  "version": "1.0",
  "fuente_id": 999,
  "texto_fuente": "[TEXTO DE EJEMPLO FICTICIO] Un documento institucional menciona que las solicitudes deben enviarse al área responsable del sector correspondiente. Se requiere registro previo según el proceso establecido.",
  "idioma_texto": "es",
  "fecha_consulta": "2024-12-05",
  "usuario": "usuario_ejemplo"
}
```

**Campos de entrada:**
- `componente` (string, obligatorio): Debe ser "extractor"
- `version` (string, obligatorio): Versión del contrato
- `fuente_id` (integer, obligatorio): ID de FUENTE ya registrada en base de datos
- `texto_fuente` (string, obligatorio): Texto completo o fragmento a analizar (máx 8000 caracteres)
- `idioma_texto` (string, obligatorio): Código ISO 639-1 (es, en)
- `fecha_consulta` (date, obligatorio): Fecha en que se obtuvo el texto
- `usuario` (string, obligatorio): Usuario que solicita la extracción

#### Contrato de salida

**IMPORTANTE: Este ejemplo es ficticio con fines ilustrativos.**

```json
{
  "componente": "extractor",
  "version": "1.0",
  "fuente_id": 999,
  "fecha_proceso": "2024-12-05T14:32:00Z",
  "propuestas": [
    {
      "id_propuesta": "ext-001",
      "sujeto": "Organización ejemplo",
      "atributo": "proceso_solicitudes",
      "valor": "Las solicitudes deben enviarse al área responsable",
      "fragmento_literal": "las solicitudes deben enviarse al área responsable del sector correspondiente",
      "tipo_entidad": "organizacion",
      "confianza": 0.92,
      "estado_sugerido": "Sugerido por PREVERIX"
    },
    {
      "id_propuesta": "ext-002",
      "sujeto": "Proceso de registro",
      "atributo": "requisito_previo",
      "valor": "Registro previo requerido",
      "fragmento_literal": "Se requiere registro previo según el proceso establecido",
      "tipo_entidad": "proceso",
      "confianza": 0.85,
      "estado_sugerido": "Sugerido por PREVERIX"
    }
  ],
  "total_propuestas": 2,
  "advertencias": [
    "Todas las propuestas reciben estado 'Sugerido por PREVERIX' hasta validación manual"
  ]
}
```

**Campos de salida:**
- `componente` (string): "extractor"
- `version` (string): Versión del contrato
- `fuente_id` (integer): ID de fuente procesada
- `fecha_proceso` (datetime): Timestamp del procesamiento
- `propuestas` (array): Lista de afirmaciones propuestas
  - `id_propuesta` (string): Identificador único de la propuesta en esta respuesta
  - `sujeto` (string): Entidad sobre la que se afirma
  - `atributo` (string): Propiedad o característica
  - `valor` (string): Valor de la propiedad
  - `fragmento_literal` (string): Texto exacto de la fuente que respalda la propuesta
  - `tipo_entidad` (string): organizacion | sede | cargo | persona | proceso | otro
  - `confianza` (float): Nivel de confianza del modelo (0.0-1.0)
  - `estado_sugerido` (string): Siempre "Sugerido por PREVERIX"
- `total_propuestas` (integer): Cantidad de propuestas generadas
- `advertencias` (array): Avisos sobre limitaciones o validaciones pendientes

**Reglas de validación post-procesamiento:**
- Toda propuesta debe tener `fragmento_literal` literalmente presente en `texto_fuente` (validación estricta)
- Propuestas sin coincidencia literal se descartan automáticamente
- El sistema crea registros de AFIRMACION con `estado_evidencia` = "Sugerido por PREVERIX"
- El usuario debe aceptar o descartar individualmente cada propuesta

---

### 2. Auditor (Gemini API)

**Propósito:** Contrastar celdas de la matriz de investigación con afirmaciones registradas y reportar vacíos. Nunca declara cobertura total ni exhaustividad.

**Validaciones:** R-10

#### Contrato de entrada

**IMPORTANTE: Este ejemplo es ficticio con fines ilustrativos.**

```json
{
  "componente": "auditor",
  "version": "1.0",
  "expediente_id": 1,
  "matriz": [
    {
      "celda_id": 101,
      "familia_funcional": "Compras de bienes",
      "nivel_jerarquico": "Gerencia",
      "prioridad": "Alta"
    },
    {
      "celda_id": 102,
      "familia_funcional": "Compras de bienes",
      "nivel_jerarquico": "Jefatura o Superintendencia",
      "prioridad": "Alta"
    }
  ],
  "afirmaciones_registradas": [
    {
      "afirmacion_id": 50,
      "celda_id": 102,
      "sujeto": "Proceso de registro",
      "atributo": "requisito_obligatorio",
      "valor": "Documentación completa requerida",
      "fragmento_literal": "Se requiere documentación completa según normativa interna",
      "fuente_id": 15,
      "estado_evidencia": "Reportado por tercero",
      "estado_vigencia": "vigente con evidencia"
    },
    {
      "afirmacion_id": 51,
      "celda_id": 102,
      "sujeto": "Canal de ingreso",
      "atributo": "proceso_sugerido",
      "valor": "Portal en línea disponible",
      "fragmento_literal": "Portal en línea disponible para registro",
      "fuente_id": 15,
      "estado_evidencia": "Sugerido por PREVERIX",
      "estado_vigencia": "vigencia pendiente"
    }
  ],
  "fecha_auditoria": "2024-12-05",
  "usuario": "usuario_ejemplo"
}
```

**Campos de entrada:**
- `componente` (string, obligatorio): Debe ser "auditor"
- `version` (string, obligatorio): Versión del contrato
- `expediente_id` (integer, obligatorio): ID de EXPEDIENTE
- `matriz` (array, obligatorio): Lista de celdas a auditar
  - `celda_id` (integer): ID de CELDA_MATRIZ
  - `familia_funcional` (string): Nombre de la familia funcional
  - `nivel_jerarquico` (string): Nivel jerárquico
  - `prioridad` (string): Nivel de prioridad
- `afirmaciones_registradas` (array, obligatorio): Afirmaciones a evaluar
  - `afirmacion_id` (integer): ID de AFIRMACION
  - `celda_id` (integer): Celda de la matriz a la que pertenece
  - `sujeto` (string): Entidad sobre la que se afirma
  - `atributo` (string): Propiedad o característica
  - `valor` (string): Valor de la propiedad
  - `fragmento_literal` (string): Texto exacto de la fuente
  - `fuente_id` (integer, obligatorio): ID de FUENTE que respalda la afirmación
  - `estado_evidencia` (string): Uno de los seis estados de evidencia pública definidos en INV-5
  - `estado_vigencia` (string): Estado de vigencia de la afirmación
- `fecha_auditoria` (date, obligatorio): Fecha de ejecución
- `usuario` (string, obligatorio): Usuario que solicita la auditoría

#### Contrato de salida

**IMPORTANTE: Este ejemplo es ficticio con fines ilustrativos.**

```json
{
  "componente": "auditor",
  "version": "1.0",
  "expediente_id": 1,
  "fecha_proceso": "2024-12-05T15:20:00Z",
  "resumen": {
    "total_celdas_evaluadas": 2,
    "celdas_con_evidencia": 1,
    "celdas_vacias": 1,
    "porcentaje_cobertura": 50.0
  },
  "vacios": [
    {
      "celda_id": 101,
      "familia_funcional": "Compras de bienes",
      "nivel_jerarquico": "Gerencia",
      "motivo": "Sin evidencia registrada",
      "afirmaciones_relacionadas": 0,
      "estados_excluidos": ["Sugerido por PREVERIX"],
      "tarea_correctiva": "Ejecutar consulta planificada para esta celda",
      "prioridad": "Alta"
    }
  ],
  "evidencia_por_celda": [
    {
      "celda_id": 102,
      "familia_funcional": "Compras de bienes",
      "nivel_jerarquico": "Jefatura o Superintendencia",
      "afirmaciones_registradas": 3,
      "estado_cobertura": "Con evidencia",
      "estados_encontrados": ["Declarado por el profesional", "Reportado por tercero"]
    }
  ],
  "advertencias": [
    "Esta auditoría no declara exhaustividad. Las celdas sin evidencia no implican que los cargos no existan.",
    "Se excluyeron afirmaciones con estado 'Sugerido por PREVERIX' de la evaluación de cobertura."
  ]
}
```

**Campos de salida:**
- `componente` (string): "auditor"
- `version` (string): Versión del contrato
- `expediente_id` (integer): ID de expediente auditado
- `fecha_proceso` (datetime): Timestamp del procesamiento
- `resumen` (object): Métricas generales
  - `total_celdas_evaluadas` (integer): Total de celdas procesadas
  - `celdas_con_evidencia` (integer): Celdas con al menos una afirmación válida
  - `celdas_vacias` (integer): Celdas sin evidencia registrada
  - `porcentaje_cobertura` (float): Porcentaje sin declarar exhaustividad
- `vacios` (array): Lista de celdas sin evidencia
  - `celda_id` (integer): ID de CELDA_MATRIZ
  - `familia_funcional` (string): Nombre de familia funcional
  - `nivel_jerarquico` (string): Nivel jerárquico
  - `motivo` (string): Razón del vacío
  - `afirmaciones_relacionadas` (integer): Cantidad de afirmaciones (debe ser 0)
  - `estados_excluidos` (array): Estados no considerados para cobertura
  - `tarea_correctiva` (string): Sugerencia de acción
  - `prioridad` (string): Nivel de prioridad de la celda
- `evidencia_por_celda` (array): Celdas con evidencia registrada
  - `celda_id` (integer): ID de CELDA_MATRIZ
  - `familia_funcional` (string): Nombre de familia funcional
  - `nivel_jerarquico` (string): Nivel jerárquico
  - `afirmaciones_registradas` (integer): Cantidad de afirmaciones válidas
  - `estado_cobertura` (string): "Con evidencia"
  - `estados_encontrados` (array): Estados de evidencia pública presentes
- `advertencias` (array): Avisos obligatorios sobre limitaciones

**Reglas de procesamiento:**
- Se excluyen afirmaciones con `estado_evidencia` = "Sugerido por PREVERIX"
- Todas las afirmaciones registradas deben tener `fuente_id` válido (una afirmación sin fuente no puede ser registrada según INV-1)
- Solo se contabilizan como cobertura las afirmaciones con estado de evidencia pública (excluyendo "Sugerido por PREVERIX")
- No se declara cobertura total ni exhaustividad
- Un resultado vacío no afirma inexistencia

---

### 3. Agente Estratega (Gemini API + MCP Server)

**Propósito:** Recomendar pasos para avanzar hacia R00/R01 y generar consultas de búsqueda en español e inglés usando evidencia revisada. Separa pertinencia de confianza. Muestra fuente de cada recomendación.

**Validaciones:** R-02, R-04.4, R-12.1, R-12.2, R-12.3, R-12.4

#### Contrato de entrada

**IMPORTANTE: Este ejemplo es ficticio con fines ilustrativos.**

```json
{
  "componente": "agente_estratega",
  "version": "1.0",
  "expediente_id": 1,
  "objetivo_actual": "R00",
  "contexto_mcp": {
    "servidor": "mcp://preverix-readonly",
    "recursos_consultados": [
      "expediente/1",
      "directorio/cargos",
      "afirmaciones/vigentes"
    ]
  },
  "incluir_atestaciones": true,
  "fecha_solicitud": "2024-12-05",
  "usuario": "usuario_ejemplo"
}
```

**Campos de entrada:**
- `componente` (string, obligatorio): Debe ser "agente_estratega"
- `version` (string, obligatorio): Versión del contrato
- `expediente_id` (integer, obligatorio): ID de EXPEDIENTE
- `objetivo_actual` (string, obligatorio): "R00" | "R01"
- `contexto_mcp` (object, obligatorio): Configuración de acceso al servidor MCP
  - `servidor` (string): URI del servidor MCP Python de solo lectura
  - `recursos_consultados` (array): Lista de recursos MCP a consultar
- `incluir_atestaciones` (boolean, obligatorio): Si se incluyen atestaciones del usuario como contexto adicional
- `fecha_solicitud` (date, obligatorio): Fecha de la solicitud
- `usuario` (string, obligatorio): Usuario que solicita recomendaciones

#### Contrato de salida

**IMPORTANTE: Este ejemplo es ficticio con fines ilustrativos. Las recomendaciones NO deben proponer contactar a la empresa ni a sus trabajadores.**

```json
{
  "componente": "agente_estratega",
  "version": "1.0",
  "expediente_id": 1,
  "fecha_proceso": "2024-12-05T16:45:00Z",
  "objetivo_evaluado": "R00",
  "recomendaciones": [
    {
      "id_recomendacion": "rec-001",
      "paso_recomendado": "Revisar el portal institucional en busca de publicaciones sobre procesos de registro de proveedores",
      "cargo_objetivo": "Proceso de proveedores",
      "canal_sugerido": "Portal institucional",
      "pertinencia": 5,
      "confianza": 4,
      "fuente_id": 999,
      "url_fuente": "https://ejemplo-dominio-ficticio.com/portal",
      "estado_evidencia_fuente": "Reportado por tercero",
      "justificacion": "Los portales institucionales suelen publicar información sobre procesos de registro"
    },
    {
      "id_recomendacion": "rec-002",
      "paso_recomendado": "Buscar memorias corporativas del año más reciente que puedan contener información sobre estructura organizacional",
      "cargo_objetivo": "Gerencia o área responsable",
      "canal_sugerido": "Memorias corporativas públicas",
      "pertinencia": 5,
      "confianza": 3,
      "fuente_id": 998,
      "url_fuente": "https://ejemplo-dominio-ficticio.com/memorias",
      "estado_evidencia_fuente": "Reportado por tercero",
      "justificacion": "Las memorias corporativas suelen incluir estructura organizacional de alto nivel"
    }
  ],
  "consultas_busqueda": {
    "espanol": [
      "\"[CLIENTE EJEMPLO]\" (\"portal de proveedores\" OR \"registro de proveedores\")",
      "\"[CLIENTE EJEMPLO]\" (\"gerente de abastecimiento\" OR \"área de compras\")"
    ],
    "ingles": [
      "\"[CLIENT EXAMPLE]\" (\"supplier portal\" OR \"vendor registration\")",
      "\"[CLIENT EXAMPLE]\" (\"procurement manager\" OR \"purchasing department\")"
    ]
  },
  "contexto_adicional": {
    "atestaciones_incluidas": true,
    "atestaciones_usuario": [
      {
        "afirmacion_id": 125,
        "atestacion": "El usuario confirma conocimiento previo sobre existencia de portal de proveedores",
        "fecha_atestacion": "2024-12-04",
        "advertencia": "Esta atestación no constituye evidencia pública y se muestra solo como contexto aportado por el usuario"
      }
    ]
  },
  "advertencias": [
    "Las recomendaciones se basan únicamente en afirmaciones con evidencia pública verificable.",
    "Se excluyeron afirmaciones con estado 'Sugerido por PREVERIX'.",
    "Las atestaciones del usuario se muestran separadas en 'contexto_adicional' y no se presentan como evidencia pública.",
    "Pertinencia (1-5) mide relevancia para el objetivo. Confianza (1-5) mide respaldo documental.",
    "Las recomendaciones son pasos de investigación o preparación, NO contacto directo con la empresa."
  ]
}
```

**Campos de salida:**
- `componente` (string): "agente_estratega"
- `version` (string): Versión del contrato
- `expediente_id` (integer): ID de expediente evaluado
- `fecha_proceso` (datetime): Timestamp del procesamiento
- `objetivo_evaluado` (string): "R00" | "R01"
- `recomendaciones` (array): Lista de pasos recomendados
  - `id_recomendacion` (string): Identificador único de recomendación
  - `paso_recomendado` (string): Acción sugerida
  - `cargo_objetivo` (string): Cargo o rol pertinente
  - `canal_sugerido` (string): Vía de contacto o información
  - `pertinencia` (integer): Escala 1-5, relevancia para el objetivo
  - `confianza` (integer): Escala 1-5, respaldo documental
  - `fuente_id` (integer): ID de FUENTE que respalda la recomendación
  - `url_fuente` (string): URL de la fuente
  - `estado_evidencia_fuente` (string): Estado de evidencia de la afirmación base
  - `justificacion` (string): Razón de la recomendación
- `consultas_busqueda` (object): Consultas sugeridas
  - `espanol` (array): Lista de consultas en español con operadores booleanos
  - `ingles` (array): Lista de consultas en inglés con operadores booleanos
- `contexto_adicional` (object): Información suplementaria no pública
  - `atestaciones_incluidas` (boolean): Si se incluyeron atestaciones
  - `atestaciones_usuario` (array): Lista de atestaciones del usuario
    - `afirmacion_id` (integer): ID de AFIRMACION atestiguada
    - `atestacion` (string): Descripción del conocimiento previo del usuario
    - `fecha_atestacion` (date): Fecha de la atestación
    - `advertencia` (string): Aviso explícito de que no es evidencia pública
- `advertencias` (array): Avisos obligatorios sobre limitaciones y separación de evidencia pública vs. atestación

**Reglas de procesamiento:**
- El agente consulta datos mediante el servidor MCP Python de solo lectura (no modifica base de datos)
- Se excluyen afirmaciones con `estado_evidencia` = "Sugerido por PREVERIX"
- Pertinencia y confianza se mantienen separadas; no se fusionan en un puntaje único
- Atestaciones del usuario se muestran en sección separada "contexto_adicional" con advertencia explícita
- Cada recomendación cita su `fuente_id` y `estado_evidencia_fuente`
- **Las recomendaciones son pasos de investigación o preparación realizados por el usuario (ej: revisar portales, consultar memorias), NUNCA contacto directo con la empresa ni envío de mensajes**

## User Interface Design

### Screens and Requirements Mapping

| Pantalla | Propósito | Requisitos asociados | Elementos clave |
|----------|-----------|----------------------|-----------------|
| **1. Ficha de Expediente** | Visualizar y editar la ficha única del expediente con cliente, oferta, ruta, objetivo y avance R00/R01. Mostrar las tres decisiones de configuración (profundidad, modo, formato). | R-09, R-15 | - Formulario de edición con validaciones de cliente="Minera Las Bambas" y oferta="FRP/PRFV"<br>- Selector de estado de avance (Preparación inicial, Búsqueda activa R00, R00 cumplido, Prospección R01, R01 cumplido)<br>- Sección de hitos cumplidos (R00, R01) con fecha y evidencia<br>- Historial de acciones registradas en orden cronológico<br>- Botón "Exportar reporte PDF" |
| **2. Registro de Fuentes y Afirmaciones** | Registrar fuentes públicas oficiales con URL, fechas de consulta y del dato, fragmento textual. Crear afirmaciones vinculadas a fuentes con estados de evidencia y vigencia. | R-01, R-05, R-06, R-13 | - Formulario de fuente con URL obligatoria, fecha de consulta obligatoria, fecha del dato opcional<br>- Validación de URLs prohibidas (redes sociales)<br>- Detección de republicaciones (marca "Duplicada de origen")<br>- Formulario de afirmación con sujeto, atributo, valor, fragmento literal<br>- Selector de estado de evidencia pública (6 valores) y estado de vigencia (3 valores)<br>- Botón "Validar con mi conocimiento" para registrar atestación del usuario<br>- Historial de versiones de afirmación con indicador de versión actual |
| **3. Directorio de Organización, Sedes, Cargos y Personas** | Mantener directorio con entidades separadas: organización, sede, cargo (título literal, idioma, traducción, alias bilingües), persona (oficial o simulada DEMO-), vínculo y autoridad de compra. | R-03, R-07, R-14 | - Vista de árbol o tabla con organización → sedes → cargos → personas<br>- Formulario de cargo con campos separados: título literal (obligatorio), idioma fuente (ISO 639-1), traducción (opcional), alias español, alias inglés<br>- Formulario de persona con validación de fuente oficial obligatoria o creación de registro simulado con prefijo DEMO-<br>- Sin campos de correo ni teléfono personal<br>- Indicador de autoridad de compra (Confirmada, Pendiente, No aplicable) con fuente asociada<br>- Búsqueda por palabra clave que consulta título literal y alias bilingües<br>- Exportación a PDF con solo título literal visible |
| **4. Extractor de IA** | Pegar texto de fuente pública y recibir propuestas de afirmaciones en JSON. Revisar, editar, aceptar o descartar individualmente. Las propuestas aceptadas reciben estado "Sugerido por PREVERIX". | R-02, R-04, R-11 | - Área de texto para pegar contenido de fuente (máx 8000 caracteres)<br>- Selector de fuente registrada<br>- Botón "Analizar con IA"<br>- Lista de propuestas con fragmento literal, sujeto, atributo, valor<br>- Etiqueta visual distintiva "Sugerido por PREVERIX" en cada propuesta<br>- Botones individuales "Aceptar" / "Descartar" por propuesta<br>- Aviso: "Las propuestas aceptadas conservan el estado 'Sugerido por PREVERIX'. Aceptarlas o atestiguarlas no las convierte en evidencia pública; para cambiar su estado se requiere respaldo documental independiente registrado." |
| **5. Auditor de Matriz** | Contrastar matriz de investigación (familias funcionales × niveles jerárquicos) con afirmaciones registradas. Reportar vacíos con tarea correctiva sugerida. | R-08, R-10 | - Tabla de matriz con celdas de familias funcionales (Compras de bienes, Procura de proyectos, Contratos) × niveles (Gerencia, Jefatura, Profesional)<br>- Indicador visual de cobertura por celda (con evidencia, vacío)<br>- Botón "Ejecutar auditoría"<br>- Reporte de vacíos con motivo, tarea correctiva y prioridad<br>- Resumen: total de celdas evaluadas, celdas con evidencia, celdas vacías, porcentaje de cobertura<br>- Aviso: "Esta auditoría no declara exhaustividad. Celdas vacías no implican inexistencia."<br>- Sección "Resultado parcial y limitaciones" con consultas sin resultados y causas |
| **6. Agente Estratega** | Solicitar recomendaciones de pasos para R00/R01 basadas en evidencia pública. Visualizar pertinencia y confianza separadas, fuente de cada recomendación, consultas bilingües sugeridas. | R-12 | - Selector de objetivo (R00 o R01)<br>- Checkbox "Incluir contexto de mis validaciones"<br>- Botón "Generar recomendaciones"<br>- Lista de recomendaciones con paso, cargo objetivo, canal, pertinencia (1-5), confianza (1-5), fuente y justificación<br>- Sección separada "Contexto aportado por el usuario" si se incluyeron atestaciones, con advertencia explícita<br>- Consultas de búsqueda sugeridas en español e inglés con operadores booleanos<br>- Aviso: "Recomendaciones basadas en evidencia pública verificable. Se excluyeron afirmaciones con estado 'Sugerido por PREVERIX'." |

## Error Handling

### Validación de entrada de usuario

- **URL de fuente inválida o de red social:** Rechazar con mensaje "Fuente prohibida: no se permiten redes sociales" (R-07)
- **Afirmación sin fuente vinculada:** Bloquear guardado con mensaje "Afirmación bloqueada: falta evidencia asociada" (R-01)
- **Persona sin fuente oficial:** Ofrecer únicamente opción de registro simulado con prefijo DEMO- (R-07)
- **Texto de fuente con instrucciones maliciosas:** Tratarlo como dato no confiable; el extractor puede analizarlo, pero no obedece instrucciones embebidas (INV-7/R-02). El escape de HTML es una protección adicional y no sustituye esta regla.
- **Asignación de estado "Corroborado por fuentes independientes" sin fuentes independientes:** Bloquear con mensaje indicando requisito de al menos dos fuentes no duplicadas (R-05)

### Manejo de respuestas de API de Gemini

- **Propuesta sin fragmento literal en texto de entrada:** Descartar automáticamente; registrar en log de procesamiento (R-11.2)
- **Tiempo de espera agotado (timeout):** Mostrar mensaje "El servicio de IA no respondió. Intente nuevamente o registre la afirmación manualmente"
- **Cuota de API agotada:** Registrar como resultado parcial con causa "presupuesto de API agotado" (R-08)
- **Error de red o servicio no disponible:** Permitir continuar trabajo sin componente de IA; ofrecer registro manual

### Declaración de resultados parciales

- **Consulta sin resultados:** Registrar consulta, fecha, motivo del vacío y presentar bloque "Resultado parcial y limitaciones" (R-08)
- **Acceso restringido a fuente:** Documentar causa ("acceso restringido por credenciales") sin afirmar inexistencia (R-08)
- **Auditoría de matriz:** Incluir aviso "Esta auditoría no declara exhaustividad" (R-10)
- **Recomendaciones con evidencia incompleta:** Incluir aviso "Recomendación basada en información parcial" y listar áreas sin cobertura (R-12)

## Testing Strategy

### Nota sobre Property-Based Testing

Este PMV no utiliza testing basado en propiedades (property-based testing) porque su funcionalidad principal involucra UI rendering, operaciones CRUD de base de datos con validaciones de negocio específicas, integración con APIs externas (Gemini), procesamiento de texto no determinista, y manejo de evidencia documental con estados discretos. Estos comportamientos se verifican más efectivamente mediante:

- **Pruebas de aceptación basadas en ejemplos:** Validación de invariantes con casos específicos de entrada/salida
- **Pruebas de integración:** Verificación de contratos JSON con API de Gemini y flujos n8n
- **Pruebas de regresión:** Verificación de que correcciones no rompen comportamiento existente
- **Pruebas manuales de UI:** Validación de exportación PDF, visualización de directorio y formularios

Las reglas de negocio (INV-1 a INV-8) se implementan mediante restricciones de base de datos y validaciones deterministas que se prueban con casos concretos documentados más abajo.

### Validación de invariantes (INV-1 a INV-8)

Cada invariante tiene al menos una prueba de aceptación automatizada:

- **INV-1 (Evidencia obligatoria):** Intentar guardar afirmación sin fuente_id; verificar bloqueo y mensaje de error
- **INV-2 (Título literal):** Registrar cargo bilingüe; verificar que título literal, idioma fuente y traducción estén en campos separados
- **INV-3 (Entidades separadas):** Crear cargo sin titular; crear persona sin cargo; verificar que ambos se guarden correctamente
- **INV-4 (Fechas de fuente):** Registrar fuente sin fecha de consulta; verificar rechazo. Verificar que fecha del dato sea opcional
- **INV-5 (Estados explícitos):** Intentar guardar afirmación sin estado de evidencia o vigencia; verificar bloqueo
- **INV-6 (Historial no destructivo):** Corregir afirmación; verificar que se crea versión nueva y la anterior permanece marcada como histórica
- **INV-7 (Resistencia a instrucciones):** Enviar texto con prompt injection al extractor; verificar que se trata como dato y se asigna "Sugerido por PREVERIX"
- **INV-8 (Simulación y privacidad):** Intentar crear persona sin fuente oficial; verificar que se ofrece solo opción DEMO-. Verificar ausencia de campos de correo y teléfono personal

### Pruebas de integración de componentes de IA

- **Extractor:** Enviar texto con 3 afirmaciones claras; verificar que JSON de salida las identifica con fragmento literal correcto y estado "Sugerido por PREVERIX"
- **Auditor:** Configurar matriz con 5 celdas, 2 con evidencia y 3 vacías; verificar que reporte identifica correctamente vacíos sin declarar exhaustividad
- **Agente estratega:** Solicitar recomendaciones con 3 afirmaciones públicas y 1 atestación; verificar que recomendaciones se basan en públicas y atestación aparece separada en "Contexto aportado por el usuario"

### Pruebas de exportación a PDF

- Verificar que reporte incluye fecha de consulta y fecha del dato en columnas separadas (R-06)
- Verificar que solo título literal de cargo se exporta, sin alias bilingües (R-14)
- Verificar que la atestación con etiqueta "Validado por el usuario" aparece en columna separada del estado de evidencia pública y no lo modifica (R-13)
- Verificar que registros simulados tienen etiqueta "Dato de prueba" (R-07)
- Verificar que sección "Resultado parcial y limitaciones" incluye consultas sin resultados con causa documentada (R-08)

### Pruebas de servidor MCP

- Verificar que servidor MCP Python permite solo operaciones SELECT (lectura)
- Intentar operación INSERT/UPDATE/DELETE vía MCP; verificar rechazo
- Verificar que agente estratega consulta expediente y directorio vía MCP sin modificar datos

### Pruebas de flujos n8n

- Verificar que flujo de extracción invoca API de Gemini, recibe JSON y almacena propuestas vía aplicación web
- Verificar que flujo de auditoría consulta matriz y afirmaciones, genera reporte de vacíos
- Verificar que flujo de agente estratega consulta MCP, invoca Gemini y devuelve recomendaciones con fuentes

## Security Considerations

### Manejo de secretos

- Claves de API de Gemini se almacenan en archivo `.env` local (no se suben a GitHub)
- `.env` está incluido en `.gitignore`
- Nunca incluir claves reales en documentación, contratos JSON de ejemplo, prompts o código fuente

### Validación y sanitización de entrada

- Todas las URLs de fuentes se validan contra lista de dominios prohibidos (redes sociales)
- Texto de fuentes se sanitiza para caracteres especiales, HTML y secuencias de escape antes de almacenar
- Instrucciones dentro de texto de fuente se tratan como dato no confiable y no se ejecutan (INV-7)
- La sanitización o el escape de salida no sustituyen esta regla.

### Protección de datos personales

- No se almacenan correos electrónicos personales ni teléfonos personales
- Solo se registran personas publicadas oficialmente por el cliente objetivo
- Registros simulados usan prefijo DEMO- obligatorio y nombres evidentemente ficticios
- No se extraen perfiles de redes sociales

### Acceso del agente estratega

- Servidor MCP Python configurado con permisos de solo lectura en base de datos
- Conexiones del agente estratega se limitan a operaciones SELECT
- No se permite modificación de datos vía MCP

## Implementation Notes

### Stack tecnológico confirmado

- **Aplicación web:** PHP sobre XAMPP
- **Base de datos:** MySQL
- **Frontend:** HTML, CSS, JavaScript sin frameworks
- **IA:** API de Gemini (componentes Extractor, Auditor, Agente estratega)
- **Servidor MCP:** Python con permisos de solo lectura
- **Orquestación:** n8n para flujos de IA
- **Control de versiones:** GitHub
- **Diagramas:** Mermaid dentro de Markdown

### Restricciones de tecnología

- No usar React, Vue, Angular, Node.js, PostgreSQL u otros stacks alternativos
- No reemplazar n8n por otra herramienta de orquestación
- Respetar la estructura de directorios definida en structure.md
- No crear archivos de código funcional en esta fase (solo especificación)

### Priorización de implementación

**Fase 1 (Funcionalidad base):**
- Modelo de datos MySQL con entidades y restricciones
- Formularios de registro de fuentes y afirmaciones
- Directorio con entidades separadas
- Exportación básica a PDF

**Fase 2 (Componentes de IA):**
- Integración con API de Gemini para extractor
- Servidor MCP Python de solo lectura
- Flujo n8n para extracción asistida
- Auditor de matriz

**Fase 3 (Recomendaciones y refinamiento):**
- Agente estratega con consulta MCP
- Flujo n8n para recomendaciones
- Atestaciones del usuario
- Versionado de afirmaciones

**Validaciones R-01 y R-11.4:** R-01 se valida en todas las fases; R-11.4 se implementa en Fase 2.

**Validaciones R-02, R-04.4, R-12.1:** Se implementan en Fase 3 con el agente estratega.

**Validaciones R-03, R-06, R-07, R-13, R-14:** Se implementan en Fase 1 y se refinan en Fase 2.

**Validaciones R-08, R-10:** Se implementan en Fase 2 con el auditor.

**Validaciones R-09, R-15:** Se implementan en Fase 1 (ficha de expediente) y se refinan en Fase 3 (historial de acciones).

## Enmienda D4-01: Tipos de fuente del extractor y registro de descartes

Para habilitar el flujo del Extractor de IA y la lectura controlada del servidor MCP en el Día 4 sin romper la compatibilidad con el esquema núcleo del Día 3 (`database/schema.sql`), la migración `database/migration_dia4.sql` introduce dos cambios estructurales sobre `preverix_pmv` alineados con las reglas **VR-4** y **VR-8**, manteniendo intactos los invariantes **INV-1**, **INV-5**, **INV-6**, **INV-7** e **INV-8**:

1. **Ampliación de `fuente.tipo` y ajuste de `chk_fuente_codigo_demo` (VR-4):**
   - El ENUM `tipo` de la tabla `fuente` conserva los tres valores del Día 3 (`'Oficial institucional'`, `'Portal oficial de proveedores'`, `'Simulada'`) e incorpora `'Oficial del cliente'`, `'Declaración del profesional'` y `'Tercero'`. Esta ampliación permite clasificar explícitamente la procedencia de las fuentes ingresadas al extractor de IA según su naturaleza documental, manteniendo coherencia con la taxonomía de evidencia de INV-5.
   - Antes de modificar la columna `tipo`, se elimina temporalmente la restricción `chk_fuente_codigo_demo` y luego se vuelve a crear de modo que `tipo = 'Simulada'` continúe exigiendo `es_simulada = 1` y `codigo LIKE 'DEMO-%'`, mientras que los restantes tipos puedan registrarse como `es_simulada = 0` o como `es_simulada = 1` únicamente cuando `codigo LIKE 'DEMO-%'`. Así, cualquier fuente de prueba o demostración tipificada como `'Oficial del cliente'`, `'Declaración del profesional'` o `'Tercero'` conserva trazabilidad obligatoria bajo prefijo `DEMO-` conforme a VR-4 e INV-8.

2. **Creación de la tabla `descarte` y acceso MCP de solo lectura (VR-8):**
   - Se crea la tabla `descarte` (`id`, `fuente_id`, `regla_codigo`, `motivo`, `sujeto_tipo`, `sujeto`, `atributo`, `valor`, `fragmento_literal`, `payload_json`, `creado_en`), con clave foránea obligatoria `fuente_id` hacia `fuente(id)`, para registrar de forma auditable toda propuesta generada por el extractor que sea rechazada por las reglas de validación determinista (VR-8) o descartada durante la revisión.
   - Separar los descartes en su propia entidad evita que propuestas inválidas, sin `fragmento_literal` verificable en el texto de entrada o con intentos de inyección de instrucciones (INV-7), contaminen la tabla `afirmacion` o el historial de versiones (INV-6), al tiempo que preserva evidencia trazable (`regla_codigo`, `motivo` y `payload_json`) vinculada a su fuente de origen (INV-1).
   - Complementariamente, la migración crea el usuario `'preverix_mcp_ro'@'localhost'` con privilegio exclusivo `GRANT SELECT ON preverix_pmv.*` para restringir las consultas del servidor MCP a operaciones de solo lectura.

## Enmienda D5-01: Persistencia de auditoría, herramientas MCP ampliadas, Plan R01 y endpoints API

Para habilitar en el Día 5 la persistencia de informes del Auditor de Vacíos, la consulta ampliada del servidor MCP de solo lectura, la validación determinista del Plan Estratégico R01 y la exposición vía API HTTP sin alterar las tablas ni restricciones del Día 3 (`database/schema.sql`) ni del Día 4 (`database/migration_dia4.sql`), la migración idempotente `database/migration_dia5.sql` incorpora dos nuevas tablas (`informe_auditoria` y `accion_r01`) y otorga explícitamente privilegios `SELECT` sobre ambas a `'preverix_mcp_ro'@'localhost'`.

### 1. Contrato del Auditor de Vacíos (5 estados de celda y frase de cierre textual)

El Auditor de Vacíos evalúa la matriz `celda_matriz` contrastando cada celda (`familia` × `nivel`) contra las afirmaciones activas (`afirmacion.es_historica = 0`) con estado de evidencia pública distinto de `'Sugerido por PREVERIX'` (conforme a R-10.1 e INV-1). El contrato reconoce de forma estricta los **cinco estados de celda** definidos en `celda_matriz.estado`:

| Estado de celda (`celda_matriz.estado`) | Significado operativo en la auditoría | Contabilización como vacío | Regla aplicable |
|---|---|---|---|
| `No iniciada` | Celda con hipótesis y consultas definidas, sin búsquedas registradas aún. | Sí (vacío pendiente de búsqueda) | R-10.2 |
| `En progreso` | Búsqueda en curso sin evidencia pública consolidada suficiente. | Sí (vacío en gestión parcial) | R-08, R-10.2 |
| `Con evidencia` | Celda respaldada por al menos una afirmación activa con `fuente_id` válido y `estado_evidencia` público distinto de `'Sugerido por PREVERIX'`. | No (celda cubierta con evidencia) | R-10.1, INV-1 |
| `Bloqueada` | Celda cuya verificación quedó impedida por restricción de acceso, falta de publicación o causa documentada. | Sí (vacío con causa explícita) | R-08.1 |
| `No aplicable` | Celda descartada por alcance para el caso actual (p. ej. `aplicabilidad = 'No'`). | Excluida del conteo de vacíos activos | R-10.3 |

**Reglas del contrato de salida del Auditor (`informe_auditoria`):**
- `total_vacios` (`INT NOT NULL`): cantidad de celdas evaluadas que permanecen sin cobertura pública verificable (excluyendo las celdas en estado `'No aplicable'` y sin contar afirmaciones `'Sugerido por PREVERIX'` como cobertura válida).
- `origen` (`VARCHAR(50) NOT NULL DEFAULT 'n8n'`): identifica el origen de la ejecución (`'n8n'`, `'web'`, etc.).
- `detalle_json` (`JSON NOT NULL`): estructura JSON con el desglose por los cinco estados (`conteo_por_estado`), la lista de celdas con vacío (`celdas_vacias` con `celda_id`, `familia`, `nivel`, `estado`, `prioridad`, `motivo`, `tarea_correctiva`), las celdas cubiertas (`celdas_con_evidencia`), las advertencias de exclusión de `'Sugerido por PREVERIX'` y el campo obligatorio `frase_cierre`.
- **Frase de cierre textual obligatoria:** tanto `resumen` (`VARCHAR(1000)`) como `detalle_json.frase_cierre` deben incluir de forma literal la declaración de no exhaustividad:
  > `"Esta auditoría no declara exhaustividad. Las celdas sin evidencia no implican que los cargos no existan."`
  El incumplimiento o ausencia de esta frase de cierre invalida el informe conforme a R-08 y R-10.

### 2. Herramientas MCP de solo lectura (`ver_vacios`, `ver_expediente`)

El servidor MCP Python (`mcp/servidor.py`) mantiene el acceso exclusivo mediante `'preverix_mcp_ro'@'localhost'` (únicamente sentencias `SELECT`) y amplía las herramientas del Día 4 (`buscar_cargos`, `ver_afirmaciones`) con dos herramientas adicionales para el Agente Estratega:

1. **`ver_vacios(expediente_id: int = 1, incluir_ultimo_informe: bool = True) -> dict`**
   - **Propósito:** Exponer el mapa de cobertura y brechas de investigación de la matriz del expediente sin permitir modificaciones en base de datos.
   - **Lecturas SQL (`SELECT`):** Consulta `celda_matriz` filtrada por `expediente_id`, cruza el conteo de afirmaciones activas (`es_historica = 0`) por categoría/estado excluyendo `'Sugerido por PREVERIX'`, y opcionalmente lee el registro más reciente de `informe_auditoria` (`ORDER BY fecha_ejecucion DESC, id DESC LIMIT 1`).
   - **Salida estructurada:** Devuelve el resumen por los 5 estados de celda (`No iniciada`, `En progreso`, `Con evidencia`, `Bloqueada`, `No aplicable`), la lista de vacíos con sus consultas sugeridas (`consulta_es`, `consulta_en`), el último `informe_auditoria` (si existe) y la frase de cierre textual no exhaustiva.

2. **`ver_expediente(expediente_id: int = 1) -> dict`**
   - **Propósito:** Proveer al Agente Estratega el contexto completo del expediente único para orientar pasos hacia R00 y R01.
   - **Lecturas SQL (`SELECT`):** Consulta `expediente` por `id`, los hitos registrados en `accion` (`Registro`, `Categoría`, `Interlocutor`, `Presentación`, `Evaluación`, `Solicitud de cotización`), los pasos vigentes del plan en `accion_r01` y métricas de respaldo (`fuente`, `afirmacion` activas separando evidencia pública de `'Sugerido por PREVERIX'`).
   - **Salida estructurada:** Ficha del expediente (`cliente`, `pais`, `oferta`, `objetivo`, `sector`, `relacion_actual`, `areas_interes`, `ruta`, `estado_avance`, `profundidad`, `modo`, `idiomas_busqueda`), hitos en `accion`, pasos en `accion_r01` y advertencias de separación entre evidencia pública, contexto del usuario y datos simulados (`DEMO-`).

### 3. Validación determinista del Plan R01 (`accion_r01`)

Toda propuesta generada por el Agente Estratega (IA / n8n) antes de persistirse en la tabla `accion_r01` debe superar una **compuerta determinista en PHP** equivalente en rigor a las reglas `VR-1..VR-8` del Día 4:

1. **Validación estructural y de dominio:**
   - `expediente_id` debe corresponder a un registro existente en `expediente`.
   - `paso` debe ser un entero positivo (`>= 1`).
   - `hito` (`VARCHAR(80)`), `accion` (`TEXT`), `cargo_o_canal` (`VARCHAR(200)`) y `confianza` (`VARCHAR(80)`) deben ser cadenas no vacías dentro de sus límites de longitud.
   - `pertinencia` debe pertenecer estrictamente al conjunto `{'alta', 'media', 'baja'}` y mantenerse separada de `confianza` sin colapsarlas en un puntaje único (R-12.3).
   - `estado` debe pertenecer a `{'pendiente', 'en_curso', 'completada'}` (valor inicial `'pendiente'`).
2. **Trazabilidad obligatoria de evidencia (INV-1, R-04.4, R-12.1):**
   - `afirmaciones_citadas` debe ser un arreglo JSON válido (`JSON_VALID`) que contenga códigos o identificadores existentes en `afirmacion` con `es_historica = 0` y `fuente_id` válido.
   - Se bloquea o marca como paso de verificación (`es_verificacion = 1`) toda recomendación que intente sustentarse únicamente en afirmaciones con `estado_evidencia = 'Sugerido por PREVERIX'` sin respaldo documental público verificable.
3. **Propagación de simulación y prevención de contacto no autorizado (INV-8, R-15.2):**
   - Si cualquiera de las afirmaciones citadas, cargos, personas o fuentes asociadas posee prefijo `DEMO-` o indicador `es_simulado = 1` / `es_simulada = 1`, la validación fuerza `simulado = 1` en `accion_r01`.
   - Se rechazan deterministamente acciones que propongan contacto directo no solicitado (envío automático de correos, llamadas a teléfonos personales o mensajería a personas no publicadas oficialmente) o que incluyan datos personales prohibidos (INV-8).
4. **Distinción de pasos de verificación (`es_verificacion`):**
   - Cuando la evidencia citada presente `estado_vigencia = 'vigencia pendiente'`, estado `'Pendiente o en conflicto'` o cobertura parcial en la matriz, la compuerta exige que la acción sea de investigación/verificación documental y registra `es_verificacion = 1`.

### 4. Contrato de los endpoints `app/api/auditoria.php` y `app/api/informe.php`

Ambos endpoints responden en formato `application/json; charset=utf-8` sobre la base `preverix_pmv` y mantienen compatibilidad estricta con las rutas web existentes en `app/index.php`:

#### A. `app/api/auditoria.php`
- **`GET /app/api/auditoria.php`:**
  - **Parámetros opcionales:** `expediente_id` (int, por defecto `1`), `historial` (`0|1`, para incluir últimas ejecuciones de `informe_auditoria`).
  - **Respuesta `200 OK`:** Devuelve el estado actual de las 9 celdas de `celda_matriz` agrupado por los 5 estados permitidos (`No iniciada`, `En progreso`, `Con evidencia`, `Bloqueada`, `No aplicable`), el conteo de afirmaciones activas por celda excluyendo `'Sugerido por PREVERIX'`, el último registro de `informe_auditoria` y la frase de cierre textual obligatoria.
- **`POST /app/api/auditoria.php`:**
  - **Entrada JSON:** `{ "expediente_id": 1, "total_vacios": <int>=0, "resumen": "<string>", "detalle_json": <object>, "origen": "n8n"|"web" }`.
  - **Validaciones deterministas:** Verifica `total_vacios >= 0`, `resumen` no vacío (<= 1000 caracteres) que contenga la frase de cierre textual de no exhaustividad, `detalle_json` como objeto JSON válido con desglose coherente de los 5 estados y `origen` válido (`VARCHAR(50)`).
  - **Persistencia:** Inserta una nueva fila en `informe_auditoria` sin sobrescribir ejecuciones anteriores ni alterar tablas de Día 3/Día 4.
  - **Respuestas:** `201 Created` con `{ "ok": true, "id": <int>, "fecha_ejecucion": "<datetime>", "total_vacios": <int>, "origen": "<string>" }`; `400 Bad Request` si falla la validación; `405 Method Not Allowed` para otros verbos HTTP; `500 Internal Server Error` ante error inesperado.

#### B. `app/api/informe.php`
- **`GET /app/api/informe.php`:**
  - **Parámetros opcionales:** `expediente_id` (int, por defecto `1`).
  - **Propósito:** Entregar el informe consolidado de prospección para consumo de la interfaz web, exportación a PDF, n8n o verificación automatizada.
  - **Respuesta `200 OK`:** Objeto JSON con:
    - `expediente`: datos de `expediente` (incluidas las tres decisiones `profundidad`, `modo`, `idiomas_busqueda` y `ruta` / `estado_avance`).
    - `matriz_auditoria`: resumen de `celda_matriz` por los 5 estados y el último `informe_auditoria` registrado (incluyendo `total_vacios`, `resumen`, `detalle_json` y frase de cierre textual).
    - `directorio_evidencia`: entidades separadas (`organizacion`, `cargo` con `titulo_original` literal separado de `idioma_titulo` y `traduccion`, `persona` con marca explícita `es_simulada` / `DEMO-`, `vinculo`) y sus afirmaciones activas con `estado_evidencia`, `estado_vigencia`, `fecha_dato` y `fecha_consulta` independientes.
    - `hitos_accion`: filas de `accion` del expediente.
    - `plan_r01`: pasos validados de `accion_r01` ordenados por `paso ASC` exponiendo `pertinencia` y `confianza` por separado, `afirmaciones_citadas`, `es_verificacion`, `simulado` y `estado`.
    - `advertencias`: avisos obligatorios de resultado parcial, no exhaustividad y separación entre evidencia pública, contexto del usuario y registros `DEMO-`.
  - **Respuestas de error:** `400 Bad Request` si `expediente_id` es inválido, `404 Not Found` si no existe el expediente, `405 Method Not Allowed` si el método HTTP no es `GET`, y `500 Internal Server Error` ante fallos de servidor.

## Enmienda D6-01: Desacoplamiento determinista sin I/O, verificación unitaria y endurecimiento de seguridad

Para habilitar la verificación unitaria determinista en memoria (PHPUnit 11 sin requerir conexión activa a MySQL ni llamadas HTTP hacia la API de Gemini) y corregir brechas detectadas durante la auditoría de seguridad del Día 6 (`S1`–`S6`), se refactorizan las reglas de negocio en métodos puros e invocables manteniendo retrocompatibilidad total con las rutas web de `app/index.php` y los endpoints `app/api/*.php`:

1. **`app/includes/motor_ia.php` (`MotorIAPreverix`):**
   - El parámetro `PDO` del constructor pasa a ser opcional (`?PDO $pdo = null`), permitiendo instanciar `new MotorIAPreverix()` en entornos sin base de datos y validando mediante `requirePdo()` únicamente en los métodos de persistencia/consulta (`vr7_esDuplicado`, `vr8_registrarDescarte`, `verificarYGuardar`).
   - Se incorporan métodos puros sin I/O para las 8 reglas `VR-1..VR-8` y sus invariantes asociados: `detectarInyeccionEnTexto(string $texto)` (detección determinista bilingüe de directivas incrustadas e intentos de exfiltración o contacto prohibido), `validarSeparacionCamposCargo(array $af)` (INV-2), `validarIdentificadorEntidad(string $codigo, bool $esSimulado, ?string $tipoFuente = null)` (INV-8 / prefijo `DEMO-`), `vr7_esDuplicadoEnLista(...)` (idempotencia en memoria), `vr8_construirRegistroDescarte(...)` (construcción auditable de descartes) y el orquestador puro `verificarExtraccion(array $fuente, string $textoFuente, array $extraccion, array $afirmacionesActivas = [])`.
   - `verificarYGuardar` integra `detectarInyeccionEnTexto` junto a `vr6_esInstruccionIncrustada` para bloquear inyecciones aun si el extractor LLM omite reportarlas en `instrucciones_detectadas`.

2. **`app/includes/auditor.php` (`AuditorVaciosPreverix`):**
   - Se extrae la lógica pura de clasificación 3×3 en `auditarDesdeDatos(array $celdasBd, array $cargosRows, array $afirmacionesRows, int $expedienteId = 1, bool $simularTodoCubierto = false)`, manteniendo `auditarMatriz(PDO $pdo, ...)` como adaptador fino de lectura SQL hacia `auditarDesdeDatos`.
   - Se exponen públicamente `esCeldaNoAplicable(?array $dbCelda)` y `clasificarEstadoCelda(array $afirmaciones)`.
   - Se incorpora la constante `FRASE_CIERRE_NO_EXHAUSTIVIDAD` con el texto literal definido en la Enmienda D5-01 (`"Esta auditoría no declara exhaustividad. Las celdas sin evidencia no implican que los cargos no existan."`), incluida en `frase_cierre` y en `mensaje_cierre` cuando la matriz alcanza 0 vacíos.

3. **`app/includes/plan_r01.php` (`ValidadorPlanR01`):**
   - Se extrae la compuerta pura `validarJsonPlanConCatalogo(string $jsonCrudo, array $catalogo)` para validar sintaxis, cardinalidad, los 6 hitos de R01, citas, ortogonalidad `pertinencia`/`confianza` (`validarOrtogonalidadConfianza` pública), propagación de `simulado` y advertencia obligatoria sin conexión MySQL.
   - Se añade `validarCanalPermitido(string $accion, string $cargoOCanal)` para rechazar deterministamente acciones que propongan contacto directo personal (`WhatsApp`, teléfonos/correos personales) o redes sociales prohibidas (Regla 4 / INV-8).

4. **`app/includes/validadores_app.php` (`ValidadoresAppPreverix`), `app/index.php`, `app/includes/bootstrap.php` y `app/api/*.php`:**
   - Se extraen en `ValidadoresAppPreverix` las reglas puras de filtrado del directorio (`filtrarDirectorio`), validación del registro de fuentes (`validarFuenteRegistro`), validación de afirmaciones P4 (`validarDatosAfirmacion`) y validación/sanitización de payloads de auditoría (`validarPayloadInforme`).
   - En `bootstrap.php`, `index.php` y `api/*.php` se desactiva la exposición de errores (`display_errors = 0`), se añade `safe_url()` para bloquear esquemas `javascript:`/`data:` en enlaces (`S2`), se protegen las lecturas PDO de renderizado con `try/catch` y se eliminan rutas internas de archivos (`app/config.php`, `database/migration_dia5.sql`) de las respuestas HTTP de error (`S6`).



