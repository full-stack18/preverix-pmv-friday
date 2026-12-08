"""Servidor MCP de solo lectura para consultar evidencia de PREVERIX en MySQL/MariaDB."""

from __future__ import annotations

import json
import os
from datetime import datetime
from pathlib import Path
from typing import Any

import mysql.connector
from dotenv import load_dotenv
try:
    from mcp.server.fastmcp import FastMCP
except ModuleNotFoundError:
    from mcp.server.mcpserver import MCPServer as FastMCP

ROOT_DIR = Path(__file__).resolve().parent.parent
load_dotenv(ROOT_DIR / ".env")

mcp = FastMCP("preverix-mcp")


def _get_connection() -> mysql.connector.MySQLConnection:
    """Abre una conexión MySQL/MariaDB usando el usuario de solo lectura del .env."""
    return mysql.connector.connect(
        host=os.getenv("DB_HOST", "127.0.0.1"),
        database=os.getenv("DB_NAME", "preverix_pmv"),
        user=os.getenv("MCP_DB_USER", "preverix_mcp_ro"),
        password=os.getenv("MCP_DB_PASS", ""),
        charset="utf8mb4",
    )


@mcp.tool()
def buscar_cargos(
    familia: str = "",
    nivel: str = "",
    solo_sin_titular: bool = False,
) -> list[dict[str, Any]]:
    """Busca cargos en preverix_pmv con filtros opcionales de familia, nivel y ausencia de titular."""
    condiciones: list[str] = []
    params: list[Any] = []

    familia_limpia = familia.strip()
    nivel_limpio = nivel.strip()

    if familia_limpia:
        condiciones.append("c.familia = %s")
        params.append(familia_limpia)

    if nivel_limpio:
        condiciones.append("c.nivel = %s")
        params.append(nivel_limpio)

    if solo_sin_titular:
        condiciones.append(
            "NOT EXISTS ("
            "SELECT 1 FROM vinculo v "
            "WHERE v.cargo_id = c.id AND v.estado <> 'Histórico'"
            ")"
        )

    where_sql = f"WHERE {' AND '.join(condiciones)}" if condiciones else ""

    sql = f"""
        SELECT
            c.codigo,
            c.titulo_original,
            c.idioma_titulo,
            c.traduccion,
            c.familia,
            c.nivel,
            a.estado_evidencia
        FROM cargo c
        LEFT JOIN afirmacion a
            ON a.cargo_id = c.id
           AND a.id = (
                SELECT a2.id
                FROM afirmacion a2
                WHERE a2.cargo_id = c.id
                  AND a2.es_historica = 0
                  AND (a2.atributo = 'titulo' OR a2.atributo LIKE 'Título%%')
                ORDER BY (a2.atributo = 'titulo') DESC, a2.id DESC
                LIMIT 1
           )
        {where_sql}
        ORDER BY c.familia, c.nivel, c.codigo
    """

    conn = _get_connection()
    cursor = conn.cursor(dictionary=True)
    try:
        cursor.execute(sql, tuple(params))
        rows = cursor.fetchall()
        return [
            {
                "codigo": row["codigo"],
                "titulo_original": row["titulo_original"],
                "idioma_titulo": row["idioma_titulo"],
                "traduccion": row["traduccion"],
                "familia": row["familia"],
                "nivel": row["nivel"],
                "estado_evidencia": row["estado_evidencia"],
            }
            for row in rows
        ]
    finally:
        cursor.close()
        conn.close()


@mcp.tool()
def ver_afirmaciones(codigo: str) -> list[dict[str, Any]]:
    """Lista las afirmaciones vigentes (es_historica = 0) de un cargo o persona por código o nombre."""
    termino = codigo.strip()
    if not termino:
        return []

    patron = f"%{termino}%"
    sql = """
        SELECT
            a.codigo AS afirmacion_codigo,
            COALESCE(c.codigo, p.codigo) AS entidad_codigo,
            COALESCE(c.titulo_original, p.nombre_completo) AS entidad_nombre,
            a.atributo,
            a.valor,
            a.estado_evidencia,
            a.estado_vigencia,
            f.codigo AS fuente_codigo,
            f.tipo AS fuente_tipo,
            f.fecha_dato,
            f.fecha_consulta
        FROM afirmacion a
        JOIN fuente f ON f.id = a.fuente_id
        LEFT JOIN cargo c ON c.id = a.cargo_id
        LEFT JOIN persona p ON p.id = a.persona_id
        WHERE a.es_historica = 0
          AND (a.cargo_id IS NOT NULL OR a.persona_id IS NOT NULL)
          AND (
                c.codigo = %s
             OR p.codigo = %s
             OR LOWER(c.titulo_original) LIKE LOWER(%s)
             OR LOWER(p.nombre_completo) LIKE LOWER(%s)
          )
        ORDER BY a.id DESC
    """

    conn = _get_connection()
    cursor = conn.cursor(dictionary=True)
    try:
        cursor.execute(sql, (termino, termino, patron, patron))
        rows = cursor.fetchall()
        resultados: list[dict[str, Any]] = []
        for row in rows:
            fecha_dato = row["fecha_dato"]
            fecha_consulta = row["fecha_consulta"]
            resultados.append(
                {
                    "afirmacion_codigo": row["afirmacion_codigo"],
                    "entidad_codigo": row["entidad_codigo"],
                    "entidad_nombre": row["entidad_nombre"],
                    "atributo": row["atributo"],
                    "valor": row["valor"],
                    "estado_evidencia": row["estado_evidencia"],
                    "estado_vigencia": row["estado_vigencia"],
                    "fuente_codigo": row["fuente_codigo"],
                    "fuente_tipo": row["fuente_tipo"],
                    "fecha_dato": str(fecha_dato) if fecha_dato is not None else None,
                    "fecha_consulta": str(fecha_consulta) if fecha_consulta is not None else None,
                }
            )
        return resultados
    finally:
        cursor.close()
        conn.close()


FAMILIAS_MATRIZ: tuple[str, ...] = (
    "Compras de bienes",
    "Procura de proyectos",
    "Contratos",
)

NIVELES_MATRIZ: tuple[str, ...] = (
    "Gerencia",
    "Jefatura o Superintendencia",
    "Profesional",
)

ESTADO_NO_APLICA = "No aplica"
ESTADO_SIN_EVIDENCIA = "Sin evidencia"
ESTADO_SOLO_SUGERIDA = "Solo sugerida"
ESTADO_EVIDENCIA_PARCIAL = "Evidencia parcial"
ESTADO_CON_EVIDENCIA_CLIENTE = "Con evidencia del cliente"
MENSAJE_CIERRE_SIN_VACIOS = (
    "Sin vacíos detectados en las fuentes registradas; "
    "esto no prueba que no existan otros cargos."
)

RESUMEN_D0: dict[str, dict[str, dict[str, str]]] = {
    "Compras de bienes": {
        "Gerencia": {
            "prioridad": "Alta",
            "hipotesis": "Lidera la estrategia de abastecimiento de suministros industriales y equipamiento minero.",
            "consulta_es": '"Minera Las Bambas" ("gerente de compras" OR "gerente de abastecimiento" OR "gerencia de cadena de suministro")',
            "consulta_en": '"Minera Las Bambas" ("purchasing manager" OR "procurement manager" OR "supply chain manager")',
        },
        "Jefatura o Superintendencia": {
            "prioridad": "Alta",
            "hipotesis": "Coordina procesos de licitación de bienes y homologación técnica de proveedores.",
            "consulta_es": '"Minera Las Bambas" ("superintendente de compras" OR "jefe de compras" OR "superintendente de abastecimiento")',
            "consulta_en": '"Minera Las Bambas" ("procurement superintendent" OR "head of purchasing" OR "supply superintendent")',
        },
        "Profesional": {
            "prioridad": "Media",
            "hipotesis": "Gestiona solicitudes de cotización (RFQ) operativas y emisión de órdenes de compra.",
            "consulta_es": '"Minera Las Bambas" comprador compras',
            "consulta_en": '"Minera Las Bambas" buyer procurement',
        },
    },
    "Procura de proyectos": {
        "Gerencia": {
            "prioridad": "Alta",
            "hipotesis": "Dirige el abastecimiento para ampliaciones, infraestructura y proyectos de capital (CapEx).",
            "consulta_es": '"Minera Las Bambas" ("gerente de procura" OR "abastecimiento de proyectos" OR "procura de proyectos")',
            "consulta_en": '"Minera Las Bambas" ("projects procurement manager" OR "project sourcing manager" OR "projects supply")',
        },
        "Jefatura o Superintendencia": {
            "prioridad": "Media",
            "hipotesis": "Supervisa paquetes de suministro técnico (rejillas, plataformas y tuberías) en proyectos.",
            "consulta_es": '"Minera Las Bambas" procura proyectos jefatura',
            "consulta_en": '"Minera Las Bambas" project procurement lead',
        },
        "Profesional": {
            "prioridad": "Baja",
            "hipotesis": "Apoya el seguimiento documental y control de entregas de suministros de proyecto.",
            "consulta_es": '"Minera Las Bambas" especialista abastecimiento proyectos',
            "consulta_en": '"Minera Las Bambas" project procurement specialist',
        },
    },
    "Contratos": {
        "Gerencia": {
            "prioridad": "Media",
            "hipotesis": "Define lineamientos contractuales y acuerdos marco para suministros recurrentes.",
            "consulta_es": '"Minera Las Bambas" gerente contratos',
            "consulta_en": '"Minera Las Bambas" contracts manager',
        },
        "Jefatura o Superintendencia": {
            "prioridad": "Media",
            "hipotesis": "Administra licitaciones y contratos de suministro e instalación en unidad minera.",
            "consulta_es": '"Minera Las Bambas" jefe contratos',
            "consulta_en": '"Minera Las Bambas" contracts superintendent',
        },
        "Profesional": {
            "prioridad": "Baja",
            "hipotesis": "Gestiona adendas, expedientes contractuales y cumplimiento administrativo.",
            "consulta_es": '"Minera Las Bambas" analista contratos',
            "consulta_en": '"Minera Las Bambas" contracts analyst',
        },
    },
}


def _es_celda_no_aplicable(db_celda: dict[str, Any] | None) -> bool:
    if db_celda is None:
        return False
    aplicabilidad = str(db_celda.get("aplicabilidad") or "Sí")
    estado = str(db_celda.get("estado") or "")
    aplica_flag = db_celda.get("aplica")
    return (
        aplicabilidad == "No"
        or estado in ("No aplicable", "No aplica")
        or (aplica_flag is not None and int(aplica_flag) == 0)
    )


def _clasificar_estado_celda(afirmaciones: list[dict[str, Any]]) -> str:
    if not afirmaciones:
        return ESTADO_SIN_EVIDENCIA

    tiene_evidencia_cliente = False
    tiene_evidencia_parcial = False

    for af in afirmaciones:
        evidencia = str(af.get("estado_evidencia") or "")
        vigencia = str(af.get("estado_vigencia") or "")

        if (
            evidencia in ("Confirmado por el cliente", "Corroborado por fuentes independientes")
            and vigencia == "vigente con evidencia"
        ):
            tiene_evidencia_cliente = True
            continue

        if evidencia in ("Reportado por tercero", "Declarado por el profesional"):
            tiene_evidencia_parcial = True
            continue

        if (
            evidencia in ("Confirmado por el cliente", "Corroborado por fuentes independientes")
            and vigencia != "vigente con evidencia"
        ):
            tiene_evidencia_parcial = True

    if tiene_evidencia_cliente:
        return ESTADO_CON_EVIDENCIA_CLIENTE
    if tiene_evidencia_parcial:
        return ESTADO_EVIDENCIA_PARCIAL
    return ESTADO_SOLO_SUGERIDA


def _construir_motivo_celda(estado: str, total_afirmaciones: int) -> str:
    if estado == ESTADO_NO_APLICA:
        return "Celda marcada como no aplicable para el alcance del expediente."
    if estado == ESTADO_SIN_EVIDENCIA:
        return "Ninguna afirmación vigente apunta a un cargo de esta familia y nivel."
    if estado == ESTADO_SOLO_SUGERIDA:
        return (
            f"Las {total_afirmaciones} afirmaciones vigentes de la celda están en "
            "Sugerido por PREVERIX o Pendiente o en conflicto (sin respaldo público validado)."
        )
    if estado == ESTADO_EVIDENCIA_PARCIAL:
        return (
            "Existe evidencia declarada por profesional o reportada por tercero "
            "(o con vigencia pendiente), sin confirmación directa del cliente vigente."
        )
    if estado == ESTADO_CON_EVIDENCIA_CLIENTE:
        return (
            "Cuenta con al menos una afirmación Confirmado por el cliente o "
            "Corroborado por fuentes independientes vigente con evidencia."
        )
    return "Estado pendiente de evaluación."


def _construir_tarea_correctiva(
    familia: str,
    nivel: str,
    estado: str,
    consulta_es: str,
    consulta_en: str,
) -> str:
    if estado == ESTADO_SIN_EVIDENCIA:
        accion_base = f"Buscar fuentes públicas oficiales para identificar cargos en {familia} — {nivel}."
    elif estado == ESTADO_SOLO_SUGERIDA:
        accion_base = f"Verificar con fuente pública independiente o portal oficial las propuestas sugeridas en {familia} — {nivel}."
    elif estado == ESTADO_EVIDENCIA_PARCIAL:
        accion_base = f"Corroborar con fuente oficial del cliente y registrar fecha del dato vigente para {familia} — {nivel}."
    else:
        accion_base = f"Ejecutar consulta planificada para {familia} — {nivel}."
    return f"{accion_base} Consulta ES: {consulta_es} | Consulta EN: {consulta_en}"


@mcp.tool()
def ver_vacios(expediente_id: int = 1) -> dict[str, Any]:
    """Ejecuta la auditoría determinista de vacíos sobre la matriz 3x3 (solo lectura SELECT)."""
    conn = _get_connection()
    cursor = conn.cursor(dictionary=True)
    try:
        cursor.execute(
            """
            SELECT id, expediente_id, familia, nivel, aplicabilidad, prioridad,
                   estado, descripcion_hipotesis, consulta_es, consulta_en
            FROM celda_matriz
            WHERE expediente_id = %s
            """,
            (expediente_id,),
        )
        celdas_por_clave: dict[str, dict[str, Any]] = {}
        for row in cursor.fetchall():
            clave = f"{row['familia']}||{row['nivel']}"
            celdas_por_clave[clave] = row

        cursor.execute(
            """
            SELECT id, codigo, titulo_original, idioma_titulo, traduccion,
                   familia, nivel, es_simulado
            FROM cargo
            ORDER BY familia, nivel, id
            """
        )
        cargos_por_clave: dict[str, list[dict[str, Any]]] = {}
        for cargo in cursor.fetchall():
            clave = f"{cargo['familia']}||{cargo['nivel']}"
            cargos_por_clave.setdefault(clave, []).append(
                {
                    "id": int(cargo["id"]),
                    "codigo": str(cargo["codigo"]),
                    "titulo_original": str(cargo["titulo_original"]),
                    "idioma_titulo": str(cargo["idioma_titulo"]),
                    "traduccion": str(cargo["traduccion"]) if cargo["traduccion"] is not None else None,
                    "es_simulado": int(cargo["es_simulado"]) == 1,
                    "afirmaciones_vigentes": 0,
                }
            )

        cursor.execute(
            """
            SELECT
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
            ORDER BY c.familia, c.nivel, a.id
            """
        )
        afirmaciones_por_clave: dict[str, list[dict[str, Any]]] = {}
        conteo_por_cargo: dict[int, int] = {}
        for af in cursor.fetchall():
            clave = f"{af['familia']}||{af['nivel']}"
            afirmaciones_por_clave.setdefault(clave, []).append(af)
            cargo_id = int(af["cargo_id"])
            conteo_por_cargo[cargo_id] = conteo_por_cargo.get(cargo_id, 0) + 1

        conteo_por_estado: dict[str, int] = {
            ESTADO_NO_APLICA: 0,
            ESTADO_SIN_EVIDENCIA: 0,
            ESTADO_SOLO_SUGERIDA: 0,
            ESTADO_EVIDENCIA_PARCIAL: 0,
            ESTADO_CON_EVIDENCIA_CLIENTE: 0,
        }
        celdas: list[dict[str, Any]] = []
        vacios: list[dict[str, Any]] = []
        total_aplicables = 0

        for familia in FAMILIAS_MATRIZ:
            for nivel in NIVELES_MATRIZ:
                clave = f"{familia}||{nivel}"
                db_celda = celdas_por_clave.get(clave)
                default_d0 = RESUMEN_D0[familia][nivel]

                consulta_es = str((db_celda or {}).get("consulta_es") or "").strip() or default_d0["consulta_es"]
                consulta_en = str((db_celda or {}).get("consulta_en") or "").strip() or default_d0["consulta_en"]
                hipotesis = str((db_celda or {}).get("descripcion_hipotesis") or "").strip() or default_d0["hipotesis"]
                prioridad = str((db_celda or {}).get("prioridad") or default_d0["prioridad"])
                aplicabilidad = str((db_celda or {}).get("aplicabilidad") or "Sí")
                estado_bd = str((db_celda or {}).get("estado") or "No iniciada")

                cargos_celda = cargos_por_clave.get(clave, [])
                tiene_simulados = False
                for cargo_item in cargos_celda:
                    cargo_item["afirmaciones_vigentes"] = conteo_por_cargo.get(int(cargo_item["id"]), 0)
                    if cargo_item["es_simulado"]:
                        tiene_simulados = True

                afirmaciones_celda = afirmaciones_por_clave.get(clave, [])
                for af in afirmaciones_celda:
                    if int(af["cargo_simulado"]) == 1 or int(af["fuente_simulada"]) == 1:
                        tiene_simulados = True

                no_aplica = _es_celda_no_aplicable(db_celda)
                if not no_aplica:
                    total_aplicables += 1

                if no_aplica:
                    estado_auditor = ESTADO_NO_APLICA
                else:
                    estado_auditor = _clasificar_estado_celda(afirmaciones_celda)

                conteo_por_estado[estado_auditor] += 1
                es_vacio = estado_auditor in (
                    ESTADO_SIN_EVIDENCIA,
                    ESTADO_SOLO_SUGERIDA,
                    ESTADO_EVIDENCIA_PARCIAL,
                )

                motivo = _construir_motivo_celda(estado_auditor, len(afirmaciones_celda))
                tarea_correctiva = (
                    _construir_tarea_correctiva(familia, nivel, estado_auditor, consulta_es, consulta_en)
                    if es_vacio
                    else ""
                )
                celda_label = f"{familia} · {nivel}"
                celda_resultado = {
                    "celda_id": int(db_celda["id"]) if db_celda is not None else None,
                    "celda": celda_label,
                    "familia": familia,
                    "nivel": nivel,
                    "aplicabilidad": aplicabilidad,
                    "estado_matriz_bd": estado_bd,
                    "prioridad": prioridad,
                    "estado": estado_auditor,
                    "es_vacio": es_vacio,
                    "total_cargos": len(cargos_celda),
                    "total_afirmaciones_vigentes": len(afirmaciones_celda),
                    "tiene_simulados": tiene_simulados,
                    "cargos": cargos_celda,
                    "descripcion_hipotesis": hipotesis,
                    "consulta_es": consulta_es,
                    "consulta_en": consulta_en,
                    "motivo": motivo,
                    "tarea_correctiva": tarea_correctiva,
                }
                celdas.append(celda_resultado)

                if es_vacio:
                    vacios.append(
                        {
                            "celda_id": celda_resultado["celda_id"],
                            "celda": celda_label,
                            "familia": familia,
                            "nivel": nivel,
                            "prioridad": prioridad,
                            "estado": estado_auditor,
                            "motivo": motivo,
                            "tarea_correctiva": tarea_correctiva,
                            "consulta_es": consulta_es,
                            "consulta_en": consulta_en,
                        }
                    )

        total_vacios = len(vacios)
        mensaje_cierre = (
            MENSAJE_CIERRE_SIN_VACIOS
            if total_vacios == 0
            else (
                f"Se detectaron {total_vacios} vacíos pendientes en {total_aplicables} celdas aplicables "
                f"({conteo_por_estado[ESTADO_SIN_EVIDENCIA]} sin evidencia, "
                f"{conteo_por_estado[ESTADO_SOLO_SUGERIDA]} solo sugeridas, "
                f"{conteo_por_estado[ESTADO_EVIDENCIA_PARCIAL]} con evidencia parcial); "
                "los hallazgos reflejan únicamente las fuentes registradas y no implican ausencia de otros cargos."
            )
        )

        return {
            "expediente_id": expediente_id,
            "fecha_auditoria": datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
            "total_celdas": len(celdas),
            "total_aplicables": total_aplicables,
            "total_vacios": total_vacios,
            "conteo_por_estado": conteo_por_estado,
            "celdas": celdas,
            "vacios": vacios,
            "mensaje_cierre": mensaje_cierre,
        }
    finally:
        cursor.close()
        conn.close()


@mcp.tool()
def ver_expediente(expediente_id: int = 1) -> dict[str, Any]:
    """Consulta la ficha del expediente, acciones R01 (accion y accion_r01) y canales oficiales registrados."""
    conn = _get_connection()
    cursor = conn.cursor(dictionary=True)
    try:
        cursor.execute(
            """
            SELECT id, cliente, pais, oferta, objetivo, sector, relacion_actual,
                   areas_interes, ruta, estado_avance, profundidad, modo,
                   idiomas_busqueda, actualizado_en
            FROM expediente
            WHERE id = %s
            LIMIT 1
            """,
            (expediente_id,),
        )
        exp_row = cursor.fetchone()
        if not exp_row:
            return {
                "encontrado": False,
                "expediente_id": expediente_id,
                "mensaje": f"No existe un expediente con id={expediente_id}.",
            }

        expediente_data = {
            "id": int(exp_row["id"]),
            "cliente": str(exp_row["cliente"]),
            "pais": str(exp_row["pais"]),
            "oferta": str(exp_row["oferta"]),
            "objetivo": str(exp_row["objetivo"]),
            "sector": str(exp_row["sector"]),
            "relacion_actual": str(exp_row["relacion_actual"]),
            "areas_interes": str(exp_row["areas_interes"]),
            "ruta": str(exp_row["ruta"]),
            "estado_avance": str(exp_row["estado_avance"]),
            "profundidad": str(exp_row["profundidad"]),
            "modo": str(exp_row["modo"]),
            "idiomas_busqueda": str(exp_row["idiomas_busqueda"]),
            "actualizado_en": str(exp_row["actualizado_en"]),
        }

        cursor.execute(
            """
            SELECT id, hito, estado, descripcion
            FROM accion
            WHERE expediente_id = %s
            ORDER BY id ASC
            """,
            (expediente_id,),
        )
        acciones_base = [
            {
                "id": int(r["id"]),
                "hito": str(r["hito"]),
                "estado": str(r["estado"]),
                "descripcion": str(r["descripcion"]),
            }
            for r in cursor.fetchall()
        ]

        acciones_r01: list[dict[str, Any]] = []
        try:
            cursor.execute(
                """
                SELECT id, paso, hito, accion, cargo_o_canal, pertinencia, confianza,
                       afirmaciones_citadas, es_verificacion, simulado, estado, creado_en
                FROM accion_r01
                WHERE expediente_id = %s
                ORDER BY paso ASC, id ASC
                """,
                (expediente_id,),
            )
            for r in cursor.fetchall():
                citadas_raw = r["afirmaciones_citadas"]
                if isinstance(citadas_raw, str):
                    try:
                        citadas = json.loads(citadas_raw)
                    except json.JSONDecodeError:
                        citadas = [citadas_raw]
                else:
                    citadas = citadas_raw
                acciones_r01.append(
                    {
                        "id": int(r["id"]),
                        "paso": int(r["paso"]),
                        "hito": str(r["hito"]),
                        "accion": str(r["accion"]),
                        "cargo_o_canal": str(r["cargo_o_canal"]),
                        "pertinencia": str(r["pertinencia"]),
                        "confianza": str(r["confianza"]),
                        "afirmaciones_citadas": citadas,
                        "es_verificacion": int(r["es_verificacion"]) == 1,
                        "simulado": int(r["simulado"]) == 1,
                        "estado": str(r["estado"]),
                        "creado_en": str(r["creado_en"]),
                    }
                )
        except mysql.connector.Error:
            acciones_r01 = []

        cursor.execute(
            """
            SELECT
                f.codigo AS fuente_codigo,
                f.titulo AS fuente_titulo,
                f.url AS fuente_url,
                f.tipo AS fuente_tipo,
                f.fecha_consulta,
                f.fecha_dato,
                f.fragmento,
                f.es_simulada,
                a.codigo AS afirmacion_codigo,
                a.atributo,
                a.valor,
                a.estado_evidencia,
                a.estado_vigencia
            FROM fuente f
            LEFT JOIN afirmacion a
                ON a.fuente_id = f.id
               AND a.es_historica = 0
            WHERE f.es_simulada = 0
               OR f.tipo = 'Portal oficial de proveedores'
               OR LOWER(COALESCE(a.atributo, '')) IN ('canal', 'dominio oficial')
            ORDER BY f.id ASC, a.id ASC
            """
        )
        canales_oficiales: list[dict[str, Any]] = []
        for r in cursor.fetchall():
            canales_oficiales.append(
                {
                    "fuente_codigo": str(r["fuente_codigo"]),
                    "fuente_titulo": str(r["fuente_titulo"]),
                    "fuente_url": str(r["fuente_url"]),
                    "fuente_tipo": str(r["fuente_tipo"]),
                    "fecha_consulta": str(r["fecha_consulta"]),
                    "fecha_dato": str(r["fecha_dato"]) if r["fecha_dato"] is not None else None,
                    "fragmento": str(r["fragmento"]),
                    "es_simulada": int(r["es_simulada"]) == 1,
                    "afirmacion_codigo": str(r["afirmacion_codigo"]) if r["afirmacion_codigo"] is not None else None,
                    "atributo": str(r["atributo"]) if r["atributo"] is not None else None,
                    "valor": str(r["valor"]) if r["valor"] is not None else None,
                    "estado_evidencia": str(r["estado_evidencia"]) if r["estado_evidencia"] is not None else None,
                    "estado_vigencia": str(r["estado_vigencia"]) if r["estado_vigencia"] is not None else None,
                }
            )

        return {
            "encontrado": True,
            "expediente": expediente_data,
            "acciones_hito": acciones_base,
            "acciones_r01": acciones_r01,
            "canales_oficiales": canales_oficiales,
        }
    finally:
        cursor.close()
        conn.close()


if __name__ == "__main__":
    mcp.run()
