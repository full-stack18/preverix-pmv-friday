-- PREVERIX D3 · Semilla para una BD vacía con database/schema.sql ya importado.
-- Fuentes/afirmaciones DEMO son datos de software, no describen personal real de Las Bambas.
SET NAMES utf8mb4;
START TRANSACTION;

INSERT INTO fuente (id,codigo,titulo,url,tipo,fecha_consulta,fecha_dato,fragmento,es_simulada) VALUES
(1,'SRC-OFF-001','Política de Privacidad - Las Bambas','https://www.lasbambas.com/menu-footer-2-declaracion-de-privacidad-politica-de-privacidad','Oficial institucional','2026-12-06','2023-12-20','La política identifica a Minera Las Bambas S.A. y señala su última modificación: 20/12/2023.',0),
(2,'SRC-OFF-002','Nuestra Operación - Las Bambas','https://www.lasbambas.com/seccion-acerca-de-las-bambas-nuestra-operacion','Oficial institucional','2026-12-06',NULL,'La página oficial presenta la operación bajo el nombre Las Bambas y describe la operación minera.',0),
(3,'SRC-OFF-003','Registro para Proveedores - Las Bambas','https://www.lasbambas.com/index.php/proveedores-registro-de-proveedores','Portal oficial de proveedores','2026-12-06',NULL,'El portal oficial ofrece el Registro para Proveedores de Minera Las Bambas.',0),
(4,'DEMO-FUE-001','Ficha ficticia de perfiles de prueba','https://demo.invalid/preverix/ficha-perfiles-01','Simulada','2026-12-06',NULL,'Contenido ficticio creado solo para demostrar el modelo relacional. No atribuye cargos a Las Bambas.',1),
(5,'DEMO-FUE-002','Matriz de escenarios ficticios','https://demo.invalid/preverix/matriz-escenarios-02','Simulada','2026-12-06',NULL,'Contenido ficticio creado solo para probar filtros y estados. No es una publicación de Las Bambas.',1),
(6,'DEMO-FUE-003','Registro de vínculos de demostración','https://demo.invalid/preverix/vinculos-demo-03','Simulada','2026-12-06',NULL,'Relaciones ficticias para probar vínculos con cargo y sin cargo; no representan personas ni empleos reales.',1);

INSERT INTO organizacion (id,razon_social,nombre_comercial,alias_espanol,alias_ingles,dominio_oficial,pais,fuente_identidad_id) VALUES
(1,'Minera Las Bambas S.A.','Minera Las Bambas','Las Bambas','Las Bambas','lasbambas.com','Perú',1);

INSERT INTO cargo (id,codigo,titulo_original,idioma_titulo,traduccion,familia,nivel,es_simulado) VALUES
(1,'DEMO-CAR-001','Gerente de Compras','es',NULL,'Compras de bienes','Gerencia',1),
(2,'DEMO-CAR-002','Procurement Superintendent','en','Superintendente de Procura','Compras de bienes','Jefatura o Superintendencia',1),
(3,'DEMO-CAR-003','Comprador Senior','es',NULL,'Compras de bienes','Profesional',1),
(4,'DEMO-CAR-004','Gerente de Procura de Proyectos','es',NULL,'Procura de proyectos','Gerencia',1),
(5,'DEMO-CAR-005','Project Procurement Lead','en','Jefe de Procura de Proyectos','Procura de proyectos','Jefatura o Superintendencia',1),
(6,'DEMO-CAR-006','Especialista de Abastecimiento de Proyectos','es',NULL,'Procura de proyectos','Profesional',1),
(7,'DEMO-CAR-007','Gerente de Contratos','es',NULL,'Contratos','Gerencia',1),
(8,'DEMO-CAR-008','Jefe de Contratos','es',NULL,'Contratos','Jefatura o Superintendencia',1),
(9,'DEMO-CAR-009','Contract Analyst','en','Analista de Contratos','Contratos','Profesional',1),
(10,'DEMO-CAR-010','Coordinador de Contratos','es',NULL,'Contratos','Profesional',1);

INSERT INTO persona (id,codigo,nombre_completo,es_simulada) VALUES
(1,'DEMO-PER-001','Persona de demostración 01',1),
(2,'DEMO-PER-002','Persona de demostración 02',1),
(3,'DEMO-PER-003','Persona de demostración 03',1),
(4,'DEMO-PER-004','Persona de demostración 04',1),
(5,'DEMO-PER-005','Persona de demostración 05',1),
(6,'DEMO-PER-006','Persona de demostración 06',1),
(7,'DEMO-PER-007','Persona de demostración 07',1),
(8,'DEMO-PER-008','Persona de demostración 08',1);

INSERT INTO vinculo (id,codigo,persona_id,cargo_id,organizacion_id,fuente_id,estado) VALUES
(1,'DEMO-VIN-001',1,1,1,4,'Pendiente de confirmar'),
(2,'DEMO-VIN-002',2,2,1,4,'Pendiente de confirmar'),
(3,'DEMO-VIN-003',3,4,1,5,'Pendiente de confirmar'),
(4,'DEMO-VIN-004',4,5,1,5,'Pendiente de confirmar'),
(5,'DEMO-VIN-005',5,7,1,6,'Pendiente de confirmar'),
(6,'DEMO-VIN-006',6,8,1,6,'Pendiente de confirmar'),
(7,'DEMO-VIN-007',7,NULL,1,4,'Pendiente de confirmar'),
(8,'DEMO-VIN-008',8,NULL,1,5,'Pendiente de confirmar');

INSERT INTO expediente (id,cliente,pais,oferta,objetivo,sector,relacion_actual,areas_interes,ruta,estado_avance,profundidad,modo,idiomas_busqueda) VALUES
(1,'Minera Las Bambas','Perú','FRP/PRFV: rejillas, plataformas y tuberías','Preparar la identificación de un cargo o canal pertinente con evidencia (R00) y orientar el avance hacia una primera solicitud de cotización por vía oficial (R01).','Minería','Nunca le ha vendido','Logística, compras, abastecimiento, contratos, materiales y almacenes','R00','Preparación inicial','Estándar','Desde cero','Español e inglés');

INSERT INTO celda_matriz (expediente_id,familia,nivel,aplicabilidad,prioridad,estado,descripcion_hipotesis,consulta_es,consulta_en) VALUES
(1,'Compras de bienes','Gerencia','Sí','Alta','No iniciada','Hipótesis de búsqueda: estrategia de abastecimiento. No confirma estructura real.','"Minera Las Bambas" ("gerente de compras" OR "gerente de abastecimiento")','"Minera Las Bambas" ("purchasing manager" OR "procurement manager")'),
(1,'Compras de bienes','Jefatura o Superintendencia','Sí','Alta','No iniciada','Hipótesis de búsqueda: licitaciones y homologación. No confirma estructura real.','"Minera Las Bambas" ("superintendente de compras" OR "jefe de compras")','"Minera Las Bambas" ("procurement superintendent" OR "head of purchasing")'),
(1,'Compras de bienes','Profesional','Sí','Media','No iniciada','Hipótesis de búsqueda: solicitudes de cotización y órdenes.','"Minera Las Bambas" comprador compras','"Minera Las Bambas" buyer procurement'),
(1,'Procura de proyectos','Gerencia','Sí','Alta','No iniciada','Hipótesis de búsqueda: suministros para proyectos. No confirma estructura real.','"Minera Las Bambas" ("gerente de procura" OR "abastecimiento de proyectos")','"Minera Las Bambas" ("projects procurement manager" OR "project sourcing manager")'),
(1,'Procura de proyectos','Jefatura o Superintendencia','Sí','Media','No iniciada','Hipótesis de búsqueda: paquetes técnicos de proyectos.','"Minera Las Bambas" procura proyectos jefatura','"Minera Las Bambas" project procurement lead'),
(1,'Procura de proyectos','Profesional','Sí','Baja','No iniciada','Hipótesis de búsqueda: seguimiento documental.','"Minera Las Bambas" especialista abastecimiento proyectos','"Minera Las Bambas" project procurement specialist'),
(1,'Contratos','Gerencia','Sí','Media','No iniciada','Hipótesis de búsqueda: lineamientos y acuerdos.','"Minera Las Bambas" gerente contratos','"Minera Las Bambas" contracts manager'),
(1,'Contratos','Jefatura o Superintendencia','Sí','Media','No iniciada','Hipótesis de búsqueda: licitaciones y contratos.','"Minera Las Bambas" jefe contratos','"Minera Las Bambas" contracts superintendent'),
(1,'Contratos','Profesional','Sí','Baja','No iniciada','Hipótesis de búsqueda: adendas y expedientes.','"Minera Las Bambas" analista contratos','"Minera Las Bambas" contracts analyst');

INSERT INTO accion (expediente_id,hito,estado,descripcion) VALUES
(1,'Registro','pendiente','Completar el registro por el canal oficial de proveedores cuando corresponda.'),
(1,'Categoría','pendiente','Identificar la categoría de bienes/servicios aplicable al caso.'),
(1,'Interlocutor','pendiente','Identificar un interlocutor pertinente mediante evidencia pública.'),
(1,'Presentación','pendiente','Preparar una presentación institucional verificable de la oferta.'),
(1,'Evaluación','pendiente','Revisar criterios y requisitos oficiales para proveedores.'),
(1,'Solicitud de cotización','pendiente','Orientar el expediente a recibir una solicitud de cotización por vía oficial.');

-- 29 afirmaciones base que cubren los siete estados y los tres estados de vigencia.
-- Las afirmaciones de personas, cargos y vínculos solo describen registros DEMO, no hechos sobre empleados.
INSERT INTO afirmacion (id,codigo,organizacion_id,cargo_id,persona_id,vinculo_id,fuente_id,atributo,valor,fragmento_literal,estado_evidencia,estado_vigencia,numero_version,afirmacion_raiz_id,afirmacion_anterior_id,es_historica) VALUES
(1,'AFI-OFF-001',1,NULL,NULL,NULL,1,'Razón social','Minera Las Bambas S.A.','La política identifica a Minera Las Bambas S.A. como la entidad responsable.','Confirmado por el cliente','vigente con evidencia',1,NULL,NULL,0),
(2,'AFI-OFF-002',1,NULL,NULL,NULL,2,'Nombre comercial','Minera Las Bambas','La página oficial se identifica como Las Bambas y presenta la operación bajo esa denominación.','Reportado por tercero','vigente con evidencia',1,NULL,NULL,0),
(3,'AFI-OFF-003',1,NULL,NULL,NULL,3,'Dominio oficial','lasbambas.com','El portal oficial para proveedores se aloja en lasbambas.com.','Declarado por el profesional','vigente con evidencia',1,NULL,NULL,0),
(4,'DEMO-AFI-004',NULL,1,NULL,NULL,4,'Título de cargo (DEMO)','Gerente de Compras','Registro de rol ficticio para probar directorio; no confirma que el cargo exista en Las Bambas.','Sugerido por PREVERIX','vigencia pendiente',1,NULL,NULL,0),
(5,'DEMO-AFI-005',NULL,2,NULL,NULL,4,'Título original y traducción (DEMO)','Procurement Superintendent / Superintendente de Procura','Ejemplo de demostración bilingüe; ambos textos son datos ficticios.','Pendiente o en conflicto','vigencia pendiente',1,NULL,NULL,0),
(6,'DEMO-AFI-006',NULL,3,NULL,NULL,5,'Título de cargo (DEMO)','Comprador Senior','Registro de rol ficticio para mostrar la familia Compras de bienes.','Corroborado por fuentes independientes','vigente con evidencia',1,NULL,NULL,0),
(7,'DEMO-AFI-007',NULL,4,NULL,NULL,5,'Título de cargo (DEMO)','Gerente de Procura de Proyectos','Registro ficticio de prueba; no atribuye estructura real a la organización.','Declarado por el profesional','vigencia pendiente',1,NULL,NULL,0),
(8,'DEMO-AFI-008',NULL,5,NULL,NULL,5,'Título original y traducción (DEMO)','Project Procurement Lead / Jefe de Procura de Proyectos','Ejemplo bilingüe ficticio utilizado para demostrar la separación de campos.','Validado por el usuario','vigente con evidencia',1,NULL,NULL,0),
(9,'DEMO-AFI-009',NULL,6,NULL,NULL,6,'Título de cargo (DEMO)','Especialista de Abastecimiento de Proyectos','Registro ficticio de prueba.','Reportado por tercero','histórico',1,NULL,NULL,0),
(10,'DEMO-AFI-010',NULL,NULL,1,NULL,4,'Nombre simulado','Persona de demostración 01','Persona ficticia creada para probar la etiqueta Simulado.','Sugerido por PREVERIX','vigencia pendiente',1,NULL,NULL,0),
(11,'DEMO-AFI-011',NULL,NULL,2,NULL,4,'Nombre simulado','Persona de demostración 02','Persona ficticia creada para probar el filtro de evidencia.','Pendiente o en conflicto','vigencia pendiente',1,NULL,NULL,0),
(12,'DEMO-AFI-012',NULL,NULL,3,NULL,5,'Nombre simulado','Persona de demostración 03','Persona ficticia creada para probar personas relacionadas con cargos.','Validado por el usuario','vigente con evidencia',1,NULL,NULL,0),
(13,'DEMO-AFI-013',NULL,NULL,4,NULL,5,'Nombre simulado','Persona de demostración 04','Persona ficticia creada para probar personas relacionadas con cargos.','Declarado por el profesional','vigente con evidencia',1,NULL,NULL,0),
(14,'DEMO-AFI-014',NULL,NULL,5,NULL,6,'Nombre simulado','Persona de demostración 05','Persona ficticia creada para probar personas relacionadas con cargos.','Corroborado por fuentes independientes','vigencia pendiente',1,NULL,NULL,0),
(15,'DEMO-AFI-015',NULL,NULL,6,NULL,6,'Nombre simulado','Persona de demostración 06','Persona ficticia creada para probar personas relacionadas con cargos.','Reportado por tercero','vigente con evidencia',1,NULL,NULL,0),
(16,'DEMO-AFI-016',NULL,NULL,7,NULL,4,'Nombre simulado','Persona de demostración 07','Persona ficticia creada para probar persona sin cargo asignado.','Sugerido por PREVERIX','vigencia pendiente',1,NULL,NULL,0),
(17,'DEMO-AFI-017',NULL,NULL,8,NULL,5,'Nombre simulado','Persona de demostración 08','Persona ficticia creada para probar persona sin cargo asignado.','Pendiente o en conflicto','vigente con evidencia',1,NULL,NULL,0),
(18,'DEMO-AFI-018',NULL,NULL,NULL,1,4,'Vínculo DEMO','Relación ficticia con DEMO-CAR-001','Enlace de demostración; no afirma empleo real ni relación laboral comprobada.','Validado por el usuario','vigente con evidencia',1,NULL,NULL,0),
(19,'DEMO-AFI-019',NULL,NULL,NULL,2,4,'Vínculo DEMO','Relación ficticia con DEMO-CAR-002','Enlace de demostración; la fuente es simulada.','Declarado por el profesional','vigencia pendiente',1,NULL,NULL,0),
(20,'DEMO-AFI-020',NULL,NULL,NULL,3,5,'Vínculo DEMO','Relación ficticia con DEMO-CAR-004','Enlace de demostración; no afirma autoridad de compra.','Reportado por tercero','vigente con evidencia',1,NULL,NULL,0),
(21,'DEMO-AFI-021',NULL,NULL,NULL,4,5,'Vínculo DEMO','Relación ficticia con DEMO-CAR-005','Enlace de demostración; no afirma autoridad de compra.','Corroborado por fuentes independientes','vigencia pendiente',1,NULL,NULL,0),
(22,'DEMO-AFI-022',NULL,NULL,NULL,5,6,'Vínculo DEMO','Relación ficticia con DEMO-CAR-007','Enlace de demostración; no afirma autoridad de compra.','Sugerido por PREVERIX','vigencia pendiente',1,NULL,NULL,0),
(23,'DEMO-AFI-023',NULL,NULL,NULL,6,6,'Vínculo DEMO','Relación ficticia con DEMO-CAR-008','Enlace de demostración; no afirma autoridad de compra.','Pendiente o en conflicto','vigente con evidencia',1,NULL,NULL,0),
(24,'DEMO-AFI-024',NULL,NULL,NULL,7,4,'Vínculo DEMO sin cargo','Vínculo ficticio sin cargo asignado','El cargo se deja sin asignar porque el escenario no lo proporciona.','Validado por el usuario','vigencia pendiente',1,NULL,NULL,0),
(25,'DEMO-AFI-025',NULL,NULL,NULL,8,5,'Vínculo DEMO sin cargo','Vínculo ficticio sin cargo asignado','El cargo se deja sin asignar porque el escenario no lo proporciona.','Reportado por tercero','vigente con evidencia',1,NULL,NULL,0);

INSERT INTO afirmacion (id,codigo,organizacion_id,cargo_id,persona_id,vinculo_id,fuente_id,atributo,valor,fragmento_literal,estado_evidencia,estado_vigencia,numero_version,afirmacion_raiz_id,afirmacion_anterior_id,es_historica) VALUES
(26,'DEMO-AFI-026',NULL,7,NULL,NULL,6,'Título de cargo (DEMO)','Gerente de Contratos','Ejemplo ficticio para completar las nueve celdas; no describe la estructura real.','Sugerido por PREVERIX','vigencia pendiente',1,NULL,NULL,0),
(27,'DEMO-AFI-027',NULL,8,NULL,NULL,6,'Título de cargo (DEMO)','Jefe de Contratos','Ejemplo ficticio sin persona titular; no describe la estructura real.','Pendiente o en conflicto','vigencia pendiente',1,NULL,NULL,0),
(28,'DEMO-AFI-028',NULL,9,NULL,NULL,5,'Título de cargo (DEMO)','Contract Analyst','Ejemplo ficticio bilingüe, con traducción en la entidad Cargo.','Reportado por tercero','vigencia pendiente',1,NULL,NULL,0),
(29,'DEMO-AFI-029',NULL,10,NULL,NULL,5,'Título de cargo (DEMO)','Coordinador de Contratos','Ejemplo ficticio sin persona titular; no describe la estructura real.','Declarado por el profesional','vigencia pendiente',1,NULL,NULL,0);

-- Segunda versión: no sobrescribe el valor anterior. La anterior ya está marcada histórica.
INSERT INTO afirmacion (id,codigo,organizacion_id,cargo_id,persona_id,vinculo_id,fuente_id,atributo,valor,fragmento_literal,estado_evidencia,estado_vigencia,numero_version,afirmacion_raiz_id,afirmacion_anterior_id,es_historica) VALUES
(30,'DEMO-AFI-030',NULL,3,NULL,NULL,5,'Título de cargo (DEMO)','Comprador de Bienes Senior','Versión 2 ficticia para demostrar corrección inmutable; el texto previo permanece en el historial.','Sugerido por PREVERIX','vigencia pendiente',2,6,6,0);

COMMIT;
