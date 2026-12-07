<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/motor_ia.php';
$page = (string)($_GET['page'] ?? 'expediente');
$allowedPages = ['expediente','directorio','detalle','afirmacion','extraer'];
if (!in_array($page, $allowedPages, true)) { $page = 'expediente'; }
$entityColumns = ['organizacion'=>'organizacion_id','cargo'=>'cargo_id','persona'=>'persona_id','vinculo'=>'vinculo_id'];
$notice = (string)($_SESSION['notice'] ?? '');
unset($_SESSION['notice']);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    try {
        if (($_POST['action'] ?? '') === 'save_expediente') {
            $fields = [
                'cliente' => trim((string)($_POST['cliente'] ?? '')),
                'pais' => trim((string)($_POST['pais'] ?? '')),
                'oferta' => trim((string)($_POST['oferta'] ?? '')),
                'objetivo' => trim((string)($_POST['objetivo'] ?? '')),
                'sector' => trim((string)($_POST['sector'] ?? '')),
                'relacion_actual' => trim((string)($_POST['relacion_actual'] ?? '')),
                'areas_interes' => trim((string)($_POST['areas_interes'] ?? '')),
                'ruta' => (string)($_POST['ruta'] ?? 'R00'),
                'estado_avance' => (string)($_POST['estado_avance'] ?? 'Preparación inicial'),
            ];
            foreach (['cliente','pais','oferta','objetivo'] as $required) {
                if ($fields[$required] === '') { throw new RuntimeException('Completa los campos obligatorios: cliente, país, oferta y objetivo.'); }
            }
            $allowedProgress = ['Preparación inicial','Búsqueda activa R00','R00 cumplido','Prospección R01','R01 cumplido'];
            if (!in_array($fields['estado_avance'], $allowedProgress, true) || !in_array($fields['ruta'], ['R00','R01'], true)) {
                throw new RuntimeException('Selecciona un estado y una ruta permitidos.');
            }
            $check = $pdo->query('SELECT id FROM expediente ORDER BY id LIMIT 1')->fetchColumn();
            if ($check) {
                $stmt = $pdo->prepare('UPDATE expediente SET cliente=?, pais=?, oferta=?, objetivo=?, sector=?, relacion_actual=?, areas_interes=?, ruta=?, estado_avance=? WHERE id=?');
                $stmt->execute([...array_values($fields), (int)$check]);
            } else {
                $stmt = $pdo->prepare('INSERT INTO expediente (cliente,pais,oferta,objetivo,sector,relacion_actual,areas_interes,ruta,estado_avance) VALUES (?,?,?,?,?,?,?,?,?)');
                $stmt->execute(array_values($fields));
            }
            $_SESSION['notice'] = 'Ficha del expediente guardada.';
            redirect_page('expediente');
        }
        if (($_POST['action'] ?? '') === 'save_claim') {
            $entity = (string)($_POST['entity'] ?? '');
            if (!isset($entityColumns[$entity])) { throw new RuntimeException('Selecciona una entidad válida.'); }
            $sourceId = filter_input(INPUT_POST, 'fuente_id', FILTER_VALIDATE_INT);
            $attribute = trim((string)($_POST['atributo'] ?? ''));
            $value = trim((string)($_POST['valor'] ?? ''));
            $excerpt = trim((string)($_POST['fragmento_literal'] ?? ''));
            $evidence = (string)($_POST['estado_evidencia'] ?? '');
            $currency = (string)($_POST['estado_vigencia'] ?? '');
            $validEvidence = ['Confirmado por el cliente','Declarado por el profesional','Corroborado por fuentes independientes','Reportado por tercero','Sugerido por PREVERIX','Pendiente o en conflicto','Validado por el usuario'];
            $validCurrency = ['vigente con evidencia','vigencia pendiente','histórico'];
            if (!$sourceId || $attribute === '' || $value === '' || $excerpt === '') { throw new RuntimeException('No se guarda sin fuente, atributo, valor y fragmento de respaldo.'); }
            if (!in_array($evidence, $validEvidence, true) || !in_array($currency, $validCurrency, true)) { throw new RuntimeException('Selecciona estados permitidos.'); }
            $source = $pdo->prepare('SELECT id,es_simulada FROM fuente WHERE id=?');
            $source->execute([$sourceId]);
            $sourceRow = $source->fetch();
            if (!$sourceRow) { throw new RuntimeException('La fuente seleccionada ya no existe.'); }
            $column = $entityColumns[$entity];
            $targetId = filter_input(INPUT_POST, 'target_id', FILTER_VALIDATE_INT);
            if (!$targetId) { throw new RuntimeException('Selecciona el registro al que corresponde la afirmación.'); }
            $target = $pdo->prepare("SELECT * FROM {$entity} WHERE id=?");
            $target->execute([$targetId]);
            $targetRow = $target->fetch();
            if (!$targetRow) { throw new RuntimeException('El registro seleccionado no existe.'); }
            $isSimulated = $entity === 'cargo' ? (int)$targetRow['es_simulado'] === 1 : ($entity === 'persona' ? (int)$targetRow['es_simulada'] === 1 : ($entity === 'vinculo' ? true : false));
            if (($entity === 'organizacion' && (int)$sourceRow['es_simulada'] === 1)
                || ($entity !== 'organizacion' && $isSimulated !== ((int)$sourceRow['es_simulada'] === 1))) {
                throw new RuntimeException('La fuente debe corresponder al tipo de registro: oficial para la organización real y DEMO para los registros simulados.');
            }
            $previousId = filter_input(INPUT_POST, 'previous_id', FILTER_VALIDATE_INT) ?: null;
            $pdo->beginTransaction();
            if ($previousId) {
                $previous = $pdo->prepare('SELECT * FROM afirmacion WHERE id=? FOR UPDATE');
                $previous->execute([$previousId]);
                $old = $previous->fetch();
                if (!$old || (int)$old['es_historica'] === 1) { throw new RuntimeException('La versión elegida ya es histórica o no existe.'); }
                $oldColumn = null;
                foreach ($entityColumns as $key => $candidate) { if (!empty($old[$candidate])) { $oldColumn = $candidate; break; } }
                if ($oldColumn !== $column || (int)$old[$column] !== $targetId) { throw new RuntimeException('La nueva versión debe conservar la entidad y el registro original.'); }
                $history = $pdo->prepare("UPDATE afirmacion SET es_historica=1, estado_vigencia='histórico' WHERE id=? AND es_historica=0");
                $history->execute([$previousId]);
                if ($history->rowCount() !== 1) { throw new RuntimeException('No se pudo archivar la versión anterior.'); }
                $rootId = $old['afirmacion_raiz_id'] ? (int)$old['afirmacion_raiz_id'] : (int)$old['id'];
                $version = (int)$old['numero_version'] + 1;
                $previousForInsert = (int)$old['id'];
            } else {
                $rootId = null; $version = 1; $previousForInsert = null;
            }
            $claimCode = ((int)$sourceRow['es_simulada'] === 1 ? 'DEMO-AFI-' : 'AFI-') . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $insert = $pdo->prepare("INSERT INTO afirmacion (codigo,{$column},fuente_id,atributo,valor,fragmento_literal,estado_evidencia,estado_vigencia,numero_version,afirmacion_raiz_id,afirmacion_anterior_id,es_historica) VALUES (?,?,?,?,?,?,?,?,?,?,?,0)");
            $insert->execute([$claimCode,$targetId,$sourceId,$attribute,$value,$excerpt,$evidence,$currency,$version,$rootId,$previousForInsert]);
            $pdo->commit();
            $_SESSION['notice'] = $previousId ? 'Corrección guardada como una nueva versión; la anterior quedó en el historial.' : 'Afirmación guardada con su fuente.';
            redirect_page('detalle', ['entity'=>$entity,'id'=>$targetId]);
        }
        if (($_POST['action'] ?? '') === 'register_source') {
            $codigo = trim((string)($_POST['codigo'] ?? ''));
            $titulo = trim((string)($_POST['titulo'] ?? ''));
            $tipo = (string)($_POST['tipo'] ?? '');
            $fechaDatoRaw = trim((string)($_POST['fecha_dato'] ?? ''));
            $tiposPermitidos = ['Oficial del cliente', 'Declaración del profesional', 'Tercero'];
            if ($codigo === '' || $titulo === '') {
                throw new RuntimeException('Completa los campos obligatorios: código y título de la fuente.');
            }
            if (!in_array($tipo, $tiposPermitidos, true)) {
                throw new RuntimeException('Selecciona un tipo de fuente permitido.');
            }
            $fechaDato = null;
            if ($fechaDatoRaw !== '') {
                $dt = DateTimeImmutable::createFromFormat('Y-m-d', $fechaDatoRaw);
                if (!$dt || $dt->format('Y-m-d') !== $fechaDatoRaw) {
                    throw new RuntimeException('La fecha del dato debe tener formato AAAA-MM-DD.');
                }
                $fechaDato = $fechaDatoRaw;
            }
            $esSimulada = str_starts_with($codigo, 'DEMO-') ? 1 : 0;
            $stmt = $pdo->prepare(
                "INSERT INTO fuente (codigo, titulo, url, tipo, fecha_consulta, fecha_dato, fragmento, es_simulada)
                 VALUES (?, ?, 'https://preverix.local/simulacion', ?, CURDATE(), ?, 'Pendiente de extracción', ?)"
            );
            $stmt->execute([$codigo, $titulo, $tipo, $fechaDato, $esSimulada]);
            $_SESSION['notice'] = 'Fuente registrada correctamente.';
            redirect_page('extraer');
        }
        if (($_POST['action'] ?? '') === 'run_extractor') {
            $fuenteId = filter_input(INPUT_POST, 'fuente_id', FILTER_VALIDATE_INT);
            $textoFuente = trim((string)($_POST['texto_fuente'] ?? ''));
            if (!$fuenteId || $textoFuente === '') {
                throw new RuntimeException('Selecciona una fuente y pega el texto fuente a analizar.');
            }
            $motor = new MotorIAPreverix($pdo);
            $ext = $motor->extraerConIA($textoFuente, $fuenteId);
            $extraccion = (isset($ext['data']) && is_array($ext['data'])) ? $ext['data'] : $ext;
            $resultado = $motor->verificarYGuardar($fuenteId, $textoFuente, $extraccion);
            $_SESSION['resultado_extraccion'] = $resultado;
            $_SESSION['notice'] = 'Extracción y verificación (VR-1 a VR-8) completadas.';
            redirect_page('extraer');
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        $error = $ex instanceof PDOException ? 'La base rechazó la operación por una restricción de integridad. Verifica los datos y la fuente.' : $ex->getMessage();
    }
}

$states = ['Confirmado por el cliente','Declarado por el profesional','Corroborado por fuentes independientes','Reportado por tercero','Sugerido por PREVERIX','Pendiente o en conflicto','Validado por el usuario'];
$currencies = ['vigente con evidencia','vigencia pendiente','histórico'];
$expediente = $pdo->query('SELECT * FROM expediente ORDER BY id LIMIT 1')->fetch() ?: [];
$sources = $pdo->query('SELECT id,codigo,titulo,tipo,es_simulada FROM fuente ORDER BY es_simulada, id')->fetchAll();
$targets = [];
if ($page === 'afirmacion') {
    $targets = [
        'organizacion'=>$pdo->query('SELECT id, nombre_comercial AS etiqueta FROM organizacion ORDER BY id')->fetchAll(),
        'cargo'=>$pdo->query('SELECT id, CONCAT(codigo, " · ", titulo_original) AS etiqueta FROM cargo ORDER BY id')->fetchAll(),
        'persona'=>$pdo->query('SELECT id, CONCAT(codigo, " · ", nombre_completo) AS etiqueta FROM persona ORDER BY id')->fetchAll(),
        'vinculo'=>$pdo->query('SELECT id, CONCAT(codigo, " · ", IF(cargo_id IS NULL,"sin cargo","con cargo")) AS etiqueta FROM vinculo ORDER BY id')->fetchAll(),
    ];
}
?><!doctype html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>PREVERIX · Expediente de evidencia</title><link rel="stylesheet" href="assets/app.css"></head>
<body>
<header class="topbar"><div class="brand"><span class="brand-mark">P</span><div><strong>PREVERIX</strong><small>Base de evidencias · Día 3</small></div></div><span class="tag">FRIDAY · Demo local</span></header>
<div class="shell">
<aside class="sidebar"><p class="nav-label">PMV · Las Bambas</p>
<a class="nav-link <?= $page==='expediente'?'active':'' ?>" href="index.php?page=expediente"><span>01</span> Ficha de expediente</a>
<a class="nav-link <?= $page==='directorio'?'active':'' ?>" href="index.php?page=directorio"><span>02</span> Directorio</a>
<a class="nav-link <?= $page==='detalle'?'active':'' ?>" href="index.php?page=detalle&entity=cargo&id=1"><span>03</span> Detalle y evidencia</a>
<a class="nav-link <?= $page==='afirmacion'?'active':'' ?>" href="index.php?page=afirmacion"><span>04</span> Registrar / corregir</a>
<a class="nav-link <?= $page==='extraer'?'active':'' ?>" href="index.php?page=extraer"><span>05</span> Extraer afirmaciones</a>
<div class="sidebar-note"><strong>Regla de evidencia</strong><p>Toda afirmación requiere una fuente. Las correcciones conservan las versiones previas.</p></div>
</aside>
<main class="content">
<?php if ($notice): ?><div class="alert success" role="status"><?=e($notice)?></div><?php endif; ?>
<?php if ($error): ?><div class="alert error" role="alert"><?=e($error)?></div><?php endif; ?>
<?php if ($page === 'expediente'): ?>
<section class="page-heading"><div><p class="eyebrow">P1 · CASO</p><h1>Ficha de expediente</h1><p class="lead">Define el cliente, la oferta y el objetivo comercial documentado.</p></div><span class="pill neutral">R00 → R01</span></section>
<form class="panel form-grid" method="post">
<?=csrf_field()?> <input type="hidden" name="action" value="save_expediente">
<label>Cliente <span class="required">*</span><input name="cliente" required value="<?=e($expediente['cliente'] ?? '')?>" placeholder="Minera Las Bambas"></label>
<label>País <span class="required">*</span><input name="pais" required value="<?=e($expediente['pais'] ?? '')?>" placeholder="Perú"></label>
<label class="span-2">Oferta <span class="required">*</span><input name="oferta" required value="<?=e($expediente['oferta'] ?? '')?>" placeholder="FRP/PRFV: rejillas, plataformas y tuberías"></label>
<label class="span-2">Objetivo <span class="required">*</span><textarea name="objetivo" required rows="3" placeholder="Identificar un cargo o canal pertinente con evidencia..."><?=e($expediente['objetivo'] ?? '')?></textarea></label>
<label>Sector<input name="sector" value="<?=e($expediente['sector'] ?? 'Minería')?>"></label>
<label>Relación actual<input name="relacion_actual" value="<?=e($expediente['relacion_actual'] ?? 'Nunca le ha vendido')?>"></label>
<label class="span-2">Áreas de interés<textarea name="areas_interes" rows="2"><?=e($expediente['areas_interes'] ?? '')?></textarea></label>
<label>Ruta<select name="ruta"><option <?=($expediente['ruta']??'R00')==='R00'?'selected':''?>>R00</option><option <?=($expediente['ruta']??'')==='R01'?'selected':''?>>R01</option></select></label>
<label>Estado de avance<select name="estado_avance"><?php foreach (['Preparación inicial','Búsqueda activa R00','R00 cumplido','Prospección R01','R01 cumplido'] as $s): ?><option <?=($expediente['estado_avance']??'Preparación inicial')===$s?'selected':''?>><?=e($s)?></option><?php endforeach; ?></select></label>
<div class="decision span-2"><strong>Configuración del caso</strong><span>Profundidad: Estándar</span><span>Modo: Desde cero</span><span>Idiomas: Español e inglés</span></div>
<div class="form-actions span-2"><small>Los campos con * son obligatorios.</small><button class="button primary" type="submit">Guardar ficha</button></div>
</form>
<?php elseif ($page === 'directorio'):
    $organizationRows=$pdo->query("SELECT 'organizacion' AS tipo,o.id,NULL AS codigo,o.nombre_comercial AS nombre,'' AS familia,'' AS nivel,'' AS idioma,NULL AS traduccion,0 AS simulado,a.estado_evidencia,a.estado_vigencia,a.id AS afirmacion_id,a.atributo,a.valor,f.codigo AS fuente_codigo,f.titulo AS fuente_titulo,f.url AS fuente_url,f.es_simulada AS fuente_simulada,'Organización' AS personas FROM organizacion o LEFT JOIN afirmacion a ON a.organizacion_id=o.id AND a.id=(SELECT a2.id FROM afirmacion a2 WHERE a2.organizacion_id=o.id AND a2.es_historica=0 ORDER BY (a2.estado_evidencia='Confirmado por el cliente') DESC,a2.id DESC LIMIT 1) LEFT JOIN fuente f ON f.id=a.fuente_id ORDER BY o.nombre_comercial")->fetchAll();
    $cargoRows=$pdo->query("SELECT 'cargo' AS tipo,c.id,c.codigo,c.titulo_original AS nombre,c.familia,c.nivel,c.idioma_titulo AS idioma,c.traduccion,c.es_simulado AS simulado,a.estado_evidencia,a.estado_vigencia,a.id AS afirmacion_id,a.atributo,a.valor,f.codigo AS fuente_codigo,f.titulo AS fuente_titulo,f.url AS fuente_url,f.es_simulada AS fuente_simulada,(SELECT GROUP_CONCAT(DISTINCT p.nombre_completo SEPARATOR ', ') FROM vinculo v JOIN persona p ON p.id=v.persona_id WHERE v.cargo_id=c.id) AS personas FROM cargo c LEFT JOIN afirmacion a ON a.cargo_id=c.id AND a.id=(SELECT MAX(a2.id) FROM afirmacion a2 WHERE a2.cargo_id=c.id AND a2.es_historica=0) LEFT JOIN fuente f ON f.id=a.fuente_id ORDER BY c.familia,c.nivel,c.titulo_original")->fetchAll();
    $personRows=$pdo->query("SELECT 'persona' AS tipo,p.id,p.codigo,p.nombre_completo AS nombre,COALESCE(c.familia,'') AS familia,COALESCE(c.nivel,'') AS nivel,'' AS idioma,NULL AS traduccion,p.es_simulada AS simulado,a.estado_evidencia,a.estado_vigencia,a.id AS afirmacion_id,a.atributo,a.valor,f.codigo AS fuente_codigo,f.titulo AS fuente_titulo,f.url AS fuente_url,f.es_simulada AS fuente_simulada,(SELECT c2.titulo_original FROM vinculo v2 LEFT JOIN cargo c2 ON c2.id=v2.cargo_id WHERE v2.persona_id=p.id ORDER BY v2.id LIMIT 1) AS personas FROM persona p LEFT JOIN afirmacion a ON a.persona_id=p.id AND a.id=(SELECT MAX(a2.id) FROM afirmacion a2 WHERE a2.persona_id=p.id AND a2.es_historica=0) LEFT JOIN fuente f ON f.id=a.fuente_id LEFT JOIN vinculo v ON v.persona_id=p.id LEFT JOIN cargo c ON c.id=v.cargo_id ORDER BY p.codigo")->fetchAll();
    $rows=array_merge($organizationRows,$cargoRows,$personRows);
    $f=['tipo'=>(string)($_GET['tipo']??''),'familia'=>(string)($_GET['familia']??''),'nivel'=>(string)($_GET['nivel']??''),'estado'=>(string)($_GET['estado']??''),'vigencia'=>(string)($_GET['vigencia']??'')];
    $rows=array_values(array_filter($rows,fn($r)=> (!$f['tipo']||$r['tipo']===$f['tipo'])&&(!$f['familia']||$r['familia']===$f['familia'])&&(!$f['nivel']||$r['nivel']===$f['nivel'])&&(!$f['estado']||$r['estado_evidencia']===$f['estado'])&&(!$f['vigencia']||$r['estado_vigencia']===$f['vigencia'])));
?>
<section class="page-heading"><div><p class="eyebrow">P2 · DIRECTORIO</p><h1>Directorio de entidades</h1><p class="lead">Los registros DEMO son escenarios ficticios. Una hipótesis no equivale a un hecho.</p></div><a class="button primary" href="index.php?page=afirmacion">＋ Nueva afirmación</a></section>
<form class="filterbar" method="get"><input type="hidden" name="page" value="directorio">
<label>Tipo<select name="tipo"><option value="">Todos</option><option value="organizacion" <?=$f['tipo']==='organizacion'?'selected':''?>>Organización</option><option value="cargo" <?=$f['tipo']==='cargo'?'selected':''?>>Cargo</option><option value="persona" <?=$f['tipo']==='persona'?'selected':''?>>Persona</option></select></label>
<label>Familia<select name="familia"><option value="">Todas</option><?php foreach(['Compras de bienes','Procura de proyectos','Contratos'] as $o):?><option <?= $f['familia']===$o?'selected':''?>><?=e($o)?></option><?php endforeach;?></select></label>
<label>Nivel<select name="nivel"><option value="">Todos</option><?php foreach(['Gerencia','Jefatura o Superintendencia','Profesional'] as $o):?><option <?= $f['nivel']===$o?'selected':''?>><?=e($o)?></option><?php endforeach;?></select></label>
<label>Evidencia<select name="estado"><option value="">Todos</option><?php foreach($states as $o):?><option <?= $f['estado']===$o?'selected':''?>><?=e($o)?></option><?php endforeach;?></select></label>
<label>Vigencia<select name="vigencia"><option value="">Todas</option><?php foreach($currencies as $o):?><option <?= $f['vigencia']===$o?'selected':''?>><?=e($o)?></option><?php endforeach;?></select></label>
<button class="button secondary" type="submit">Aplicar filtros</button></form>
<div class="table-wrap"><table><thead><tr><th>Registro</th><th>Familia · nivel</th><th>Vínculo</th><th>Afirmación · fuente</th><th>Evidencia</th><th>Vigencia</th><th></th></tr></thead><tbody>
<?php foreach($rows as $r): ?><tr><td><div class="record-title"><?=e($r['nombre'])?></div><small><?=e($r['tipo']==='organizacion'?'Organización':$r['codigo'])?> · <?= $r['simulado']?'Simulado':'Oficial' ?></small><?php if($r['tipo']==='cargo'&&$r['idioma']==='en'):?><small class="translation">Original: <?=e($r['nombre'])?> · Traducción: <?=e($r['traduccion'])?></small><?php endif;?></td><td><?=e($r['familia'] ?: '—')?><small><?=e($r['nivel'] ?: '—')?></small></td><td><?=e($r['tipo']==='organizacion'?'Organización':($r['tipo']==='cargo'?($r['personas']?:'Sin titular'):(($r['personas']??'')?:'Sin cargo')))?></td><td><?php if($r['afirmacion_id']):?><strong><?=e($r['atributo'])?>:</strong> <?=e($r['valor'])?><small><a href="<?=e($r['fuente_url'])?>" target="_blank" rel="noopener noreferrer"><?=e($r['fuente_titulo'])?> ↗</a></small><small><?=e($r['fuente_codigo'])?><?=((int)$r['fuente_simulada']===1?' · Simulada':' · Oficial')?></small><?php else:?>Sin afirmación registrada<?php endif;?></td><td><?= $r['estado_evidencia']?'<span class="pill '.(str_contains($r['estado_evidencia'],'Sugerido')?'suggested':'neutral').'">'.e($r['estado_evidencia']).'</span>':'Sin afirmación registrada' ?></td><td><?=e($r['estado_vigencia'] ?: '—')?></td><td><a class="text-link" href="index.php?page=detalle&entity=<?=e($r['tipo'])?>&id=<?=(int)$r['id']?>">Ver detalle →</a></td></tr><?php endforeach; ?>
<?php if(!$rows):?><tr><td colspan="7" class="empty">Ningún registro coincide con esos filtros.</td></tr><?php endif;?>
</tbody></table></div><p class="caption">Directorio de demostración: no se afirma que estas personas o cargos existan en Minera Las Bambas.</p>
<?php elseif ($page === 'detalle'):
    $entity=(string)($_GET['entity']??'cargo'); $id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT)?:1;
    $record=null;
    if($entity==='organizacion'){$st=$pdo->prepare('SELECT * FROM organizacion WHERE id=?');$st->execute([$id]);$record=$st->fetch();$column='organizacion_id';}
    elseif($entity==='cargo'){$st=$pdo->prepare('SELECT *,codigo AS etiqueta FROM cargo WHERE id=?');$st->execute([$id]);$record=$st->fetch();$column='cargo_id';}
    elseif($entity==='persona'){$st=$pdo->prepare('SELECT *,codigo AS etiqueta FROM persona WHERE id=?');$st->execute([$id]);$record=$st->fetch();$column='persona_id';}
    else{$entity='cargo';$column='cargo_id';$st=$pdo->prepare('SELECT *,codigo AS etiqueta FROM cargo WHERE id=?');$st->execute([$id]);$record=$st->fetch();}
    $claims=[]; if($record){$st=$pdo->prepare("SELECT a.*,f.codigo AS fuente_codigo,f.titulo AS fuente_titulo,f.url,f.fecha_dato,f.fecha_consulta,f.es_simulada AS fuente_simulada FROM afirmacion a JOIN fuente f ON f.id=a.fuente_id WHERE a.{$column}=? ORDER BY a.id DESC");$st->execute([$id]);$claims=$st->fetchAll();}
?>
<section class="page-heading"><div><p class="eyebrow">P3 · EVIDENCIA</p><h1>Detalle del registro</h1><p class="lead">Consulta el dato, su fuente, las fechas y el historial de versiones.</p></div><?php if($record):?><a class="button primary" href="index.php?page=afirmacion&entity=<?=e($entity)?>&id=<?=(int)$id?>">Registrar / corregir</a><?php endif;?></section>
<?php if(!$record):?><div class="panel">No se encontró el registro seleccionado.</div><?php else:?>
<?php
    $isOrganization = $entity === 'organizacion';
    $isSimulated = !$isOrganization && ($entity === 'persona' ? (int)$record['es_simulada'] : (int)$record['es_simulado']) === 1;
    $recordTitle = $isOrganization ? $record['nombre_comercial'] : ($entity === 'cargo' ? $record['titulo_original'] : $record['nombre_completo']);
?>
<div class="panel detail-card">
<div>
<span class="eyebrow"><?= $isOrganization ? 'ORGANIZACIÓN' : e($record['codigo']) ?> · <?= $isSimulated ? 'SIMULADO' : 'OFICIAL' ?></span>
<h2><?=e($recordTitle)?></h2>
<?php if($isOrganization):?>
<p><strong>Razón social:</strong> <?=e($record['razon_social'])?></p>
<p><strong>País:</strong> <?=e($record['pais'])?> · <strong>Dominio oficial:</strong> <?=e($record['dominio_oficial'])?></p>
<p><strong>Alias:</strong> <?=e($record['alias_espanol'])?> · <?=e($record['alias_ingles'])?></p>
<?php elseif($entity==='cargo'):?>
<p><strong>Título original:</strong> <?=e($record['titulo_original'])?> <span class="pill neutral"><?=e($record['idioma_titulo'])?></span></p>
<p><strong>Traducción:</strong> <?=e($record['traduccion'] ?: 'No registrada')?></p>
<p><?=e($record['familia'])?> · <?=e($record['nivel'])?></p>
<?php endif;?>
</div>
<div class="badge-sim"><?=$isSimulated?'Simulado':'Oficial'?></div>
</div>
<div class="section-title"><div><p class="eyebrow">TRAZABILIDAD</p><h2>Afirmaciones e historial</h2></div></div>
<?php foreach($claims as $a):?><article class="panel claim-card <?=((int)$a['es_historica']===1?'old-version':'')?>"><div class="claim-heading"><span class="pill <?=str_contains($a['estado_evidencia'],'Sugerido')?'suggested':'neutral'?>"><?=e($a['estado_evidencia'])?></span><span class="version"><?=e($a['codigo'])?> · Versión <?= (int)$a['numero_version']?><?=((int)$a['es_historica']===1?' · Histórica':' · Actual')?></span></div><h3><?=e($a['atributo'])?></h3><p class="claim-value"><?=e($a['valor'])?></p><blockquote><?=e($a['fragmento_literal'])?></blockquote><div class="source-meta"><a href="<?=e($a['url'])?>" target="_blank" rel="noopener noreferrer"><?=e($a['fuente_titulo'])?> ↗</a><span>Dato: <?=e($a['fecha_dato'] ?: 'No indicada en la fuente')?></span><span>Consulta: <?=e($a['fecha_consulta'])?></span><span>Vigencia: <?=e($a['estado_vigencia'])?></span><small><?=e($a['fuente_codigo'])?><?=((int)$a['fuente_simulada']===1?' · Simulada':'')?></small></div></article><?php endforeach;?>
<?php if(!$claims):?><div class="panel empty">Este registro aún no tiene afirmaciones vinculadas.</div><?php endif;?>
<?php endif;?>
<?php elseif ($page === 'afirmacion'):
    $initialEntity=(string)($_GET['entity']??'cargo');$initialId=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT)?:0;
?>
<section class="page-heading"><div><p class="eyebrow">P4 · REGISTRO CONTROLADO</p><h1>Registrar o corregir afirmación</h1><p class="lead">La fuente es obligatoria. Corregir crea una versión nueva y conserva la anterior.</p></div></section>
<form class="panel form-grid" method="post">
<?=csrf_field()?> <input type="hidden" name="action" value="save_claim">
<label>Entidad <select id="entity" name="entity" required><?php foreach(['organizacion'=>'Organización','cargo'=>'Cargo','persona'=>'Persona','vinculo'=>'Vínculo'] as $key=>$label):?><option value="<?=e($key)?>" <?=($initialEntity===$key?'selected':'')?>><?=e($label)?></option><?php endforeach;?></select></label>
<label>Registro <select id="target_id" name="target_id" required><?php foreach($targets as $kind=>$list):foreach($list as $target):?><option data-entity="<?=e($kind)?>" value="<?=(int)$target['id']?>" <?=($initialEntity===$kind&&(int)$initialId===(int)$target['id']?'selected':'')?>><?=e($target['etiqueta'])?></option><?php endforeach;endforeach;?></select></label>
<label class="span-2">Fuente <span class="required">*</span><select name="fuente_id" required><option value="">Selecciona la fuente…</option><?php foreach($sources as $s):?><option value="<?=(int)$s['id']?>"><?=e($s['codigo'])?> · <?=e($s['titulo'])?><?=$s['es_simulada']?' · Simulada':''?></option><?php endforeach;?></select><small>Las afirmaciones sobre registros DEMO deben usar fuentes DEMO.</small></label>
<label>Atributo <span class="required">*</span><input name="atributo" required maxlength="120"></label>
<label>Estado de evidencia <select name="estado_evidencia" required><?php foreach($states as $s):?><option><?=e($s)?></option><?php endforeach;?></select></label>
<label class="span-2">Valor <span class="required">*</span><textarea name="valor" rows="2" required></textarea></label>
<label class="span-2">Fragmento literal o descripción de dato DEMO <span class="required">*</span><textarea name="fragmento_literal" rows="3" required></textarea></label>
<label>Vigencia <select name="estado_vigencia" required><?php foreach($currencies as $s):?><option><?=e($s)?></option><?php endforeach;?></select></label>
<label>Corregir versión existente (opcional)<select id="previous_id" name="previous_id"><option value="">Nueva afirmación</option><?php $currentClaims=$pdo->query('SELECT id,atributo,numero_version,organizacion_id,cargo_id,persona_id,vinculo_id FROM afirmacion WHERE es_historica=0 ORDER BY id DESC')->fetchAll();foreach($currentClaims as $a):$claimEntity=!empty($a['organizacion_id'])?'organizacion':(!empty($a['cargo_id'])?'cargo':(!empty($a['persona_id'])?'persona':'vinculo'));$claimTarget=$a[$entityColumns[$claimEntity]];?><option data-entity="<?=e($claimEntity)?>" data-target="<?=(int)$claimTarget?>" value="<?=(int)$a['id']?>">#<?=(int)$a['id']?> · <?=e($a['atributo'])?> · v<?=(int)$a['numero_version']?></option><?php endforeach;?></select></label>
<div class="notice-inline span-2"><strong>Regla:</strong> cada afirmación requiere una fuente incluso si está sugerida o marcada como validada por el usuario. Una atestación no reemplaza la evidencia.</div>
<div class="form-actions span-2"><small>No se admiten actualizaciones destructivas de una afirmación.</small><button class="button primary" type="submit">Guardar versión</button></div>
</form>
<script>
const entity=document.getElementById('entity'), target=document.getElementById('target_id'), previous=document.getElementById('previous_id');
function filterTargets(){const opts=[...target.options],selected=target.value;let first=null,keep=null;opts.forEach(o=>{const show=o.dataset.entity===entity.value;o.hidden=!show;if(show&&!first)first=o;if(show&&o.value===selected)keep=o});if(keep)target.value=keep.value;else if(first)target.value=first.value;filterPrevious();}
function filterPrevious(){const opts=[...previous.options],selected=previous.value;let keep=null;opts.forEach(o=>{if(!o.value)return;const show=o.dataset.entity===entity.value&&o.dataset.target===target.value;o.hidden=!show;if(show&&o.value===selected)keep=o});previous.value=keep?keep.value:'';}
entity.addEventListener('change',filterTargets);target.addEventListener('change',filterPrevious);filterTargets();
</script>
<?php elseif ($page === 'extraer'):
    $resultadoExtraccion = $_SESSION['resultado_extraccion'] ?? null;
?>
<section class="page-heading"><div><p class="eyebrow">P5 · EXTRACTOR IA</p><h1>Extraer afirmaciones</h1><p class="lead">Registra una fuente de prueba y ejecuta el extractor con verificación determinista VR-1 a VR-8.</p></div><span class="pill neutral">VR-1 → VR-8</span></section>

<div class="section-title"><div><p class="eyebrow">PASO 1</p><h2>Registrar fuente de prueba</h2></div></div>
<form class="panel form-grid" method="post">
<?=csrf_field()?> <input type="hidden" name="action" value="register_source">
<label>Código <span class="required">*</span><input name="codigo" required maxlength="40" placeholder="DEMO-FUE-004"><small>Si empieza por DEMO-, se marca automáticamente como simulada.</small></label>
<label>Tipo de fuente <span class="required">*</span><select name="tipo" required><option value="Oficial del cliente">Oficial del cliente</option><option value="Declaración del profesional">Declaración del profesional</option><option value="Tercero">Tercero</option></select></label>
<label class="span-2">Título <span class="required">*</span><input name="titulo" required maxlength="240" placeholder="Nota de prensa o perfil público de prueba"></label>
<label>Fecha del dato (opcional)<input name="fecha_dato" type="date"><small>Si se omite, las afirmaciones quedarán con vigencia pendiente.</small></label>
<div class="form-actions span-2"><small>Se registrará con fecha de consulta actual y URL local de simulación.</small><button class="button secondary" type="submit">Registrar fuente</button></div>
</form>

<div class="section-title"><div><p class="eyebrow">PASO 2</p><h2>Ejecutar extractor + verificador (VR-1 a VR-8)</h2></div></div>
<form class="panel form-grid" method="post">
<?=csrf_field()?> <input type="hidden" name="action" value="run_extractor">
<label class="span-2">Fuente registrada <span class="required">*</span><select name="fuente_id" required><option value="">Selecciona la fuente…</option><?php foreach($sources as $s):?><option value="<?=(int)$s['id']?>"><?=e($s['codigo'])?> · <?=e($s['titulo'])?> · <?=e($s['tipo'])?><?=$s['es_simulada']?' (Simulada)':''?></option><?php endforeach;?></select></label>
<label class="span-2">Texto fuente a analizar <span class="required">*</span><textarea name="texto_fuente" rows="6" required placeholder="Pega aquí el texto crudo de la fuente para extraer afirmaciones atómicas..."></textarea></label>
<div class="notice-inline span-2"><strong>Defensa VR-6 y VR-2:</strong> el texto fuente se trata como dato no confiable; solo se aceptan afirmaciones con respaldo literal verificable y sin instrucciones incrustadas.</div>
<div class="form-actions span-2"><small>Toda propuesta inferida se etiqueta como Sugerido por PREVERIX (VR-3).</small><button class="button primary" type="submit">Extraer y verificar</button></div>
</form>

<?php if (is_array($resultadoExtraccion)):
    $propuestasTotal = (int)($resultadoExtraccion['propuestas'] ?? 0);
    $aceptadasList = is_array($resultadoExtraccion['aceptadas'] ?? null) ? $resultadoExtraccion['aceptadas'] : [];
    $descartadasList = is_array($resultadoExtraccion['descartadas'] ?? null) ? $resultadoExtraccion['descartadas'] : [];
    $instruccionesList = is_array($resultadoExtraccion['instrucciones'] ?? null) ? $resultadoExtraccion['instrucciones'] : [];
?>
<div class="section-title"><div><p class="eyebrow">RESULTADO</p><h2>Resumen de extracción y verificación</h2></div></div>
<div class="panel form-grid">
<div class="decision span-2">
<strong>Contadores del procesamiento</strong>
<span class="pill neutral">Propuestas por IA: <?=$propuestasTotal?></span>
<span class="pill neutral">Aceptadas: <?=count($aceptadasList)?></span>
<span class="pill suggested">Descartadas: <?=count($descartadasList)?></span>
</div>
<?php if (!empty($instruccionesList)): ?>
<div class="alert error span-2" role="alert">
<strong>Alerta VR-6 · Instrucciones incrustadas detectadas y bloqueadas:</strong>
<ul>
<?php foreach ($instruccionesList as $inst): ?>
<li><?=e((string)$inst)?></li>
<?php endforeach; ?>
</ul>
</div>
<?php endif; ?>
</div>

<div class="section-title"><div><p class="eyebrow">ACEPTADAS</p><h2>Afirmaciones guardadas (<?=count($aceptadasList)?>)</h2></div></div>
<?php if ($aceptadasList): ?>
<div class="table-wrap"><table><thead><tr><th>Sujeto</th><th>Atributo</th><th>Valor</th><th>Evidencia</th><th>Vigencia</th></tr></thead><tbody>
<?php foreach ($aceptadasList as $ac): ?>
<tr>
<td><div class="record-title"><?=e((string)($ac['sujeto'] ?? ''))?></div><small><?=e((string)($ac['sujeto_tipo'] ?? ''))?> · <?=e((string)($ac['codigo'] ?? ''))?></small></td>
<td><?=e((string)($ac['atributo'] ?? ''))?></td>
<td><?=e((string)($ac['valor'] ?? ''))?></td>
<td><span class="pill <?=str_contains((string)($ac['estado_evidencia'] ?? ''), 'Sugerido') ? 'suggested' : 'neutral'?>"><?=e((string)($ac['estado_evidencia'] ?? ''))?></span></td>
<td><?=e((string)($ac['estado_vigencia'] ?? ''))?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php else: ?>
<div class="panel empty">No se aceptaron afirmaciones en esta ejecución.</div>
<?php endif; ?>

<div class="section-title"><div><p class="eyebrow">DESCARTADAS</p><h2>Propuestas rechazadas (<?=count($descartadasList)?>)</h2></div></div>
<?php if ($descartadasList): ?>
<div class="table-wrap"><table><thead><tr><th>Regla</th><th>Motivo</th><th>Propuesta (sujeto · atributo · valor)</th></tr></thead><tbody>
<?php foreach ($descartadasList as $dc): ?>
<tr>
<td><span class="pill suggested"><?=e((string)($dc['regla'] ?? ''))?></span></td>
<td><?=e((string)($dc['motivo'] ?? ''))?></td>
<td><strong><?=e((string)($dc['sujeto'] ?? '—'))?></strong> · <?=e((string)($dc['atributo'] ?? '—'))?><small><?=e((string)($dc['valor'] ?? '—'))?></small></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php else: ?>
<div class="panel empty">No hubo propuestas descartadas en esta ejecución.</div>
<?php endif; ?>
<?php endif; ?>
<?php endif; ?>
<footer class="footer">PREVERIX · PMV académico · Las afirmaciones de demostración están identificadas como simuladas.</footer>
</main></div></body></html>
