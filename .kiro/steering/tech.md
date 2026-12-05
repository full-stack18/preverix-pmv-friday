# Stack tecnológico obligatorio de PREVERIX

Kiro debe respetar las tecnologías de esta lista. No debe sustituirlas ni añadir frameworks.

## Aplicación web

- PHP sobre XAMPP.
- MySQL como base de datos.
- HTML, CSS y JavaScript sin frameworks.
- No usar React, Vue, Angular, Node.js, PostgreSQL u otros stacks.

## Inteligencia artificial

- API de Gemini.
- Las respuestas de IA deben solicitarse y validarse como JSON estructurado.
- Los componentes de IA son el extractor, el auditor y el agente estratega.
- Ninguna sugerencia de IA se considera un hecho confirmado por sí misma.

## Acceso del agente a los datos

- Servidor MCP implementado en Python.
- El servidor MCP es de solo lectura.
- El agente estratega consulta datos mediante el servidor MCP; no debe conectarse directamente a MySQL ni modificar datos.

## Orquestación

- n8n para orquestar los flujos definidos para el PMV.
- No reemplazar n8n por otra herramienta.

## Control de versiones y documentación

- GitHub para el repositorio.
- Diagramas escritos en Mermaid dentro de archivos Markdown.
- No entregar diagramas pegados como imágenes.

## Seguridad de secretos

- Las claves y credenciales no se escriben en el código ni se suben a GitHub.
- Los secretos locales se almacenan en `.env`.
- `.env` debe estar incluido en `.gitignore`.
- Nunca incluir claves reales en ejemplos, contratos JSON, prompts o documentación.