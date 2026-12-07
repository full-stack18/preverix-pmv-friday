"""Servidor MCP de solo lectura para consultar evidencia de PREVERIX en MySQL/MariaDB."""

from __future__ import annotations

import os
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


if __name__ == "__main__":
    mcp.run()
