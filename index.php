<?php
session_start();
require __DIR__ . '/config/database.php';

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    try {
        if ($accion === 'crear_producto') {
            $nombre = trim($_POST['nombre'] ?? '');
            $categoria = trim($_POST['categoria'] ?? '');
            $precio = (float)($_POST['precio'] ?? 0);
            $stock = (int)($_POST['stock'] ?? 0);
            $minimo = (int)($_POST['stock_minimo'] ?? 5);
            if ($nombre === '' || $precio < 0 || $stock < 0 || $minimo < 0) throw new Exception('Verifica los datos del producto.');
            $q = $pdo->prepare('INSERT INTO productos(nombre,categoria,precio,stock,stock_minimo) VALUES(?,?,?,?,?)');
            $q->execute([$nombre,$categoria,$precio,$stock,$minimo]);
            $mensaje = 'Producto registrado correctamente.';
        } elseif ($accion === 'movimiento') {
            $id = (int)$_POST['producto_id']; $tipo = $_POST['tipo'];
            $cantidad = (int)$_POST['cantidad']; $obs = trim($_POST['observacion'] ?? '');
            if ($cantidad < 1 || !in_array($tipo,['ENTRADA','SALIDA'],true)) throw new Exception('Movimiento no válido.');
            $pdo->beginTransaction();
            $q = $pdo->prepare('SELECT stock FROM productos WHERE id=? FOR UPDATE'); $q->execute([$id]);
            $p = $q->fetch(); if (!$p) throw new Exception('Producto no encontrado.');
            if ($tipo === 'SALIDA' && $p['stock'] < $cantidad) throw new Exception('No hay existencias suficientes.');
            $nuevo = $tipo === 'ENTRADA' ? $p['stock'] + $cantidad : $p['stock'] - $cantidad;
            $pdo->prepare('UPDATE productos SET stock=? WHERE id=?')->execute([$nuevo,$id]);
            $pdo->prepare('INSERT INTO movimientos_inventario(producto_id,tipo,cantidad,observacion) VALUES(?,?,?,?)')->execute([$id,$tipo,$cantidad,$obs]);
            $pdo->commit(); $mensaje = 'Movimiento de inventario guardado.';
        } elseif ($accion === 'venta') {
            $id = (int)$_POST['producto_id']; $cantidad = (int)$_POST['cantidad'];
            if ($cantidad < 1) throw new Exception('La cantidad debe ser mayor que cero.');
            $pdo->beginTransaction();
            $q = $pdo->prepare('SELECT * FROM productos WHERE id=? FOR UPDATE'); $q->execute([$id]);
            $p = $q->fetch(); if (!$p) throw new Exception('Producto no encontrado.');
            if ($p['stock'] < $cantidad) throw new Exception('Stock insuficiente para completar la venta.');
            $subtotal = $cantidad * (float)$p['precio'];
            $pdo->prepare('INSERT INTO ventas(total) VALUES(?)')->execute([$subtotal]);
            $ventaId = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO detalle_ventas(venta_id,producto_id,cantidad,precio_unitario,subtotal) VALUES(?,?,?,?,?)')->execute([$ventaId,$id,$cantidad,$p['precio'],$subtotal]);
            $pdo->prepare('UPDATE productos SET stock=stock-? WHERE id=?')->execute([$cantidad,$id]);
            $pdo->prepare("INSERT INTO movimientos_inventario(producto_id,tipo,cantidad,observacion) VALUES(?,'SALIDA',?,?)")->execute([$id,$cantidad,'Salida por venta #'.$ventaId]);
            $pdo->commit(); $mensaje = 'Venta registrada. Total: $'.number_format($subtotal,0,',','.');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = $e->getMessage();
    }
}

$productos = $pdo->query('SELECT * FROM productos ORDER BY nombre')->fetchAll();
$totalProductos = (int)$pdo->query('SELECT COUNT(*) FROM productos')->fetchColumn();
$stockBajo = (int)$pdo->query('SELECT COUNT(*) FROM productos WHERE stock <= stock_minimo')->fetchColumn();
$ventasHoy = (float)$pdo->query('SELECT COALESCE(SUM(total),0) FROM ventas WHERE DATE(fecha)=CURDATE()')->fetchColumn();
$ventas = $pdo->query('SELECT v.id,v.total,v.fecha,p.nombre,d.cantidad FROM ventas v JOIN detalle_ventas d ON d.venta_id=v.id JOIN productos p ON p.id=d.producto_id ORDER BY v.id DESC LIMIT 8')->fetchAll();
$movimientos = $pdo->query('SELECT m.*,p.nombre FROM movimientos_inventario m JOIN productos p ON p.id=m.producto_id ORDER BY m.id DESC LIMIT 8')->fetchAll();
?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Gestión Comercial Pasca</title>
<style>
:root{--navy:#16324f;--blue:#2364aa;--bg:#f3f6fa;--green:#16835d;--red:#b93838}
*{box-sizing:border-box}body{margin:0;font-family:Arial,sans-serif;background:var(--bg);color:#243447}
header{background:var(--navy);color:white;padding:22px 5%;display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap}
header h1{font-size:22px;margin:0}header small{opacity:.85}.wrap{max-width:1180px;margin:26px auto;padding:0 18px}
.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:16px}.card,.panel{background:white;border-radius:12px;padding:20px;box-shadow:0 3px 14px #18324a12}
.metric{font-size:28px;font-weight:bold;color:var(--blue);margin-top:8px}.layout{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-top:20px}
h2{font-size:18px;margin:0 0 15px;color:var(--navy)}label{display:block;font-size:13px;font-weight:bold;margin:10px 0 5px}
input,select{width:100%;padding:10px;border:1px solid #ccd5df;border-radius:7px;background:white}button{background:var(--blue);color:white;border:0;padding:11px 15px;border-radius:7px;cursor:pointer;margin-top:12px;font-weight:bold}
button:hover{filter:brightness(.92)}table{width:100%;border-collapse:collapse;font-size:13px}th,td{text-align:left;padding:10px 8px;border-bottom:1px solid #e7edf3}th{color:#536779}
.alert{padding:12px;border-radius:8px;margin-bottom:15px;background:#e4f5ed;color:#126344}.error{background:#fdeaea;color:#962c2c}.tag{padding:4px 8px;border-radius:20px;background:#fff1d6;color:#805600;font-size:12px}
.full{grid-column:1/-1}.muted{color:#718096;font-size:13px}
@media(max-width:760px){.layout{grid-template-columns:1fr}header{padding:18px}.full{grid-column:auto}}
</style></head><body>
<header><div><h1>Gestión Comercial Pasca</h1><small>Sistema web de inventario y ventas para pequeños comercios</small></div><div>Panel administrativo</div></header>
<main class="wrap">
<?php if($mensaje): ?><div class="alert"><?=h($mensaje)?></div><?php endif; ?>
<?php if($error): ?><div class="alert error"><?=h($error)?></div><?php endif; ?>
<section class="cards">
<div class="card"><div class="muted">Productos registrados</div><div class="metric"><?=$totalProductos?></div></div>
<div class="card"><div class="muted">Productos con stock bajo</div><div class="metric"><?=$stockBajo?></div></div>
<div class="card"><div class="muted">Ventas de hoy</div><div class="metric">$<?=number_format($ventasHoy,0,',','.')?></div></div>
<div class="card"><div class="muted">Fecha del sistema</div><div class="metric" style="font-size:20px"><?=date('d/m/Y')?></div></div>
</section>
<section class="layout">
<div class="panel"><h2>Registrar producto</h2><form method="post"><input type="hidden" name="accion" value="crear_producto">
<label>Nombre del producto</label><input name="nombre" required placeholder="Ej. Café 500 g">
<label>Categoría</label><input name="categoria" placeholder="Abarrotes">
<label>Precio de venta (COP)</label><input type="number" name="precio" min="0" step="100" required>
<label>Stock inicial</label><input type="number" name="stock" min="0" value="0" required>
<label>Stock mínimo</label><input type="number" name="stock_minimo" min="0" value="5" required>
<button>Guardar producto</button></form></div>
<div class="panel"><h2>Registrar movimiento de inventario</h2><form method="post"><input type="hidden" name="accion" value="movimiento">
<label>Producto</label><select name="producto_id" required><?php foreach($productos as $p):?><option value="<?=$p['id']?>"><?=h($p['nombre'])?> (stock: <?=$p['stock']?>)</option><?php endforeach;?></select>
<label>Tipo de movimiento</label><select name="tipo"><option value="ENTRADA">Entrada</option><option value="SALIDA">Salida</option></select>
<label>Cantidad</label><input type="number" name="cantidad" min="1" required>
<label>Observación</label><input name="observacion" placeholder="Compra, ajuste, devolución...">
<button>Guardar movimiento</button></form></div>
<div class="panel"><h2>Registrar venta</h2><form method="post"><input type="hidden" name="accion" value="venta">
<label>Producto</label><select name="producto_id" required><?php foreach($productos as $p):?><option value="<?=$p['id']?>"><?=h($p['nombre'])?> — $<?=number_format($p['precio'],0,',','.')?> (stock: <?=$p['stock']?>)</option><?php endforeach;?></select>
<label>Cantidad vendida</label><input type="number" name="cantidad" min="1" required>
<button>Registrar venta</button></form><p class="muted">La venta descuenta automáticamente las existencias y registra el movimiento.</p></div>
<div class="panel"><h2>Inventario actual</h2><table><thead><tr><th>Producto</th><th>Precio</th><th>Stock</th><th>Estado</th></tr></thead><tbody>
<?php foreach($productos as $p):?><tr><td><?=h($p['nombre'])?></td><td>$<?=number_format($p['precio'],0,',','.')?></td><td><?=$p['stock']?></td><td><?=$p['stock'] <= $p['stock_minimo']?'<span class="tag">Stock bajo</span>':'Disponible'?></td></tr><?php endforeach;?>
<?php if(!$productos):?><tr><td colspan="4">Aún no hay productos.</td></tr><?php endif;?></tbody></table></div>
<div class="panel"><h2>Ventas recientes</h2><table><thead><tr><th>N.º</th><th>Producto</th><th>Cant.</th><th>Total</th></tr></thead><tbody>
<?php foreach($ventas as $v):?><tr><td>#<?=$v['id']?></td><td><?=h($v['nombre'])?></td><td><?=$v['cantidad']?></td><td>$<?=number_format($v['total'],0,',','.')?></td></tr><?php endforeach;?>
<?php if(!$ventas):?><tr><td colspan="4">No hay ventas registradas.</td></tr><?php endif;?></tbody></table></div>
<div class="panel"><h2>Movimientos recientes</h2><table><thead><tr><th>Producto</th><th>Tipo</th><th>Cant.</th><th>Fecha</th></tr></thead><tbody>
<?php foreach($movimientos as $m):?><tr><td><?=h($m['nombre'])?></td><td><?=h($m['tipo'])?></td><td><?=$m['cantidad']?></td><td><?=date('d/m/Y H:i',strtotime($m['fecha']))?></td></tr><?php endforeach;?>
<?php if(!$movimientos):?><tr><td colspan="4">No hay movimientos registrados.</td></tr><?php endif;?></tbody></table></div>
</section>
<p class="muted" style="text-align:center;margin:24px 0">Prototipo académico — Proyecto Aplicado UNAD · Pasca, Cundinamarca</p>
</main></body></html>
