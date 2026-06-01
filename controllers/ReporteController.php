<?php
// ============================================================
// CREMERÍA FRANCIS — Controlador Reportes (exportación CSV)
// /controllers/ReporteController.php
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/helpers.php';
require_once __DIR__ . '/../models/Model.php';
require_once __DIR__ . '/../models/VentaModel.php';
require_once __DIR__ . '/../models/ProductoModel.php';
require_once __DIR__ . '/../models/InventarioModel.php';

session_init();
auth_admin();

$action   = $_GET['action'] ?? '';
$tab      = clean_get('tab', 'ventas');
$fechaD   = clean_get('fecha_desde', date('Y-m-01'));
$fechaH   = clean_get('fecha_hasta', date('Y-m-d'));

switch ($action) {

  case 'exportar_csv':
    $filename = 'reporte_' . $tab . '_' . date('Ymd') . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    echo "\xEF\xBB\xBF"; // BOM UTF-8 para Excel

    $out = fopen('php://output', 'w');

    switch ($tab) {

      case 'ventas':
        $ventaM = new VentaModel();
        $ventas = $ventaM->listar(['fecha_desde' => $fechaD, 'fecha_hasta' => $fechaH], 0, 99999);
        fputcsv($out, ['Folio','Vendedor','Fecha','Método pago','Subtotal','IVA','Total']);
        foreach ($ventas as $v) {
            fputcsv($out, [
                $v['folio'], $v['vendedor'],
                date('d/m/Y H:i', strtotime($v['fecha'])),
                ucfirst($v['metodo_pago']),
                number_format($v['subtotal'],2),
                number_format($v['iva'],2),
                number_format($v['total'],2),
            ]);
        }
        break;

      case 'vendedores':
        $ventaM = new VentaModel();
        $datos  = $ventaM->porVendedor($fechaD, $fechaH);
        fputcsv($out, ['Vendedor','Núm. ventas','Total vendido']);
        foreach ($datos as $d) {
            fputcsv($out, [$d['vendedor'], $d['num_ventas'], number_format($d['total_vendido'],2)]);
        }
        break;

      case 'productos':
        $prodM = new ProductoModel();
        $datos = $prodM->masVendidos(100);
        fputcsv($out, ['Posición','Producto','Unidades vendidas','Ingresos']);
        foreach ($datos as $i => $p) {
            fputcsv($out, [$i+1, $p['nombre'], $p['total_vendido'], number_format($p['total_ingresos'],2)]);
        }
        break;

      case 'inventario':
        $prodM = new ProductoModel();
        $datos = $prodM->inventarioCompleto();
        fputcsv($out, ['Código','Nombre','Categoría','P.Compra','P.Venta','Stock','Stock mín.','Valor inventario','Estado']);
        foreach ($datos as $p) {
            $est = $p['stock'] == 0 ? 'Agotado' : ($p['stock'] <= $p['stock_minimo'] ? 'Bajo stock' : 'OK');
            fputcsv($out, [
                $p['codigo_barras'] ?? '',
                $p['nombre'], $p['categoria'],
                number_format($p['precio_compra'],2),
                number_format($p['precio_venta'],2),
                $p['stock'], $p['stock_minimo'],
                number_format($p['valor_inventario'],2),
                $est,
            ]);
        }
        break;
    }

    fclose($out);
    exit;

  default:
    redirect(APP_URL . '/views/reportes/index.php');
}
