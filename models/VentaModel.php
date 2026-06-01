<?php
// ============================================================
// CREMERÍA FRANCIS — Modelo Ventas
// /models/VentaModel.php
// ============================================================

class VentaModel extends Model
{
    protected string $table = 'ventas';

    // Registrar venta completa (transacción)
    public function registrarVenta(array $venta, array $items): int|false
    {
        $this->db->beginTransaction();
        try {
            // 1. Insertar cabecera de venta
            $stmtV = $this->db->prepare("
                INSERT INTO ventas
                  (folio, usuario_id, subtotal, iva, total, metodo_pago, monto_recibido, cambio, notas)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmtV->execute([
                $venta['folio'],
                $venta['usuario_id'],
                $venta['subtotal'],
                $venta['iva'],
                $venta['total'],
                $venta['metodo_pago'],
                $venta['monto_recibido'],
                $venta['cambio'],
                $venta['notas'] ?? null,
            ]);
            $ventaId = (int)$this->db->lastInsertId();

            // 2. Insertar detalle y decrementar stock
            $stmtD = $this->db->prepare("
                INSERT INTO detalle_ventas (venta_id, producto_id, cantidad, precio_unitario, subtotal)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmtStock = $this->db->prepare("
                UPDATE productos SET stock = stock - ? WHERE id = ? AND stock >= ?
            ");
            $stmtMov = $this->db->prepare("
                INSERT INTO movimientos_inventario
                  (producto_id, usuario_id, tipo_movimiento, cantidad, stock_anterior, stock_nuevo, motivo)
                SELECT ?, ?, 'salida', ?, stock + ?, stock, CONCAT('Venta folio: ', ?)
                FROM productos WHERE id = ?
            ");

            foreach ($items as $item) {
                $stmtD->execute([
                    $ventaId,
                    $item['producto_id'],
                    $item['cantidad'],
                    $item['precio_unitario'],
                    $item['subtotal'],
                ]);

                $result = $stmtStock->execute([
                    $item['cantidad'],
                    $item['producto_id'],
                    $item['cantidad'],
                ]);
                if (!$result || $stmtStock->rowCount() === 0) {
                    throw new RuntimeException("Stock insuficiente para producto ID: {$item['producto_id']}");
                }

                // Registrar movimiento de inventario
                $stmtMov->execute([
                    $item['producto_id'],
                    $venta['usuario_id'],
                    $item['cantidad'],
                    $item['cantidad'], // stock_anterior = stock_nuevo + cantidad
                    $venta['folio'],
                    $item['producto_id'],
                ]);
            }

            $this->db->commit();
            return $ventaId;

        } catch (Throwable $e) {
            $this->db->rollBack();
            if (APP_ENV === 'development') error_log($e->getMessage());
            return false;
        }
    }

    // Obtener venta completa con detalle
    public function getConDetalle(int $id): array|false
    {
        $stmt = $this->db->prepare("
            SELECT v.*, u.nombre AS vendedor
            FROM ventas v
            JOIN usuarios u ON u.id = v.usuario_id
            WHERE v.id = ? LIMIT 1
        ");
        $stmt->execute([$id]);
        $venta = $stmt->fetch();
        if (!$venta) return false;

        $stmtD = $this->db->prepare("
            SELECT dv.*, p.nombre AS producto_nombre, p.codigo_barras
            FROM detalle_ventas dv
            JOIN productos p ON p.id = dv.producto_id
            WHERE dv.venta_id = ?
        ");
        $stmtD->execute([$id]);
        $venta['items'] = $stmtD->fetchAll();
        return $venta;
    }

    // Listar ventas con filtros
    public function listar(array $filtros = [], int $offset = 0, int $limit = ITEMS_PER_PAGE): array
    {
        $where  = [];
        $params = [];

        if (!empty($filtros['fecha_desde'])) {
            $where[]  = 'DATE(v.fecha) >= ?';
            $params[] = $filtros['fecha_desde'];
        }
        if (!empty($filtros['fecha_hasta'])) {
            $where[]  = 'DATE(v.fecha) <= ?';
            $params[] = $filtros['fecha_hasta'];
        }
        if (!empty($filtros['usuario_id'])) {
            $where[]  = 'v.usuario_id = ?';
            $params[] = (int)$filtros['usuario_id'];
        }
        if (!empty($filtros['metodo_pago'])) {
            $where[]  = 'v.metodo_pago = ?';
            $params[] = $filtros['metodo_pago'];
        }

        $cond = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $stmt = $this->db->prepare("
            SELECT v.*, u.nombre AS vendedor
            FROM ventas v
            JOIN usuarios u ON u.id = v.usuario_id
            $cond
            ORDER BY v.fecha DESC
            LIMIT ? OFFSET ?
        ");
        $params[] = $limit;
        $params[] = $offset;
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // KPIs
    public function totalHoy(): float
    {
        $stmt = $this->db->query(
            "SELECT COALESCE(SUM(total),0) FROM ventas WHERE DATE(fecha) = CURDATE()"
        );
        return (float)$stmt->fetchColumn();
    }

    public function totalSemana(): float
    {
        $stmt = $this->db->query(
            "SELECT COALESCE(SUM(total),0) FROM ventas
             WHERE fecha >= DATE_SUB(NOW(), INTERVAL 7 DAY)"
        );
        return (float)$stmt->fetchColumn();
    }

    public function totalMes(): float
    {
        $stmt = $this->db->query(
            "SELECT COALESCE(SUM(total),0) FROM ventas
             WHERE MONTH(fecha) = MONTH(NOW()) AND YEAR(fecha) = YEAR(NOW())"
        );
        return (float)$stmt->fetchColumn();
    }

    public function ventasHoyCount(): int
    {
        $stmt = $this->db->query(
            "SELECT COUNT(*) FROM ventas WHERE DATE(fecha) = CURDATE()"
        );
        return (int)$stmt->fetchColumn();
    }

    // Ventas por día (últimos 30 días) para gráfica
    public function ventasPorDia(int $dias = 30): array
    {
        $stmt = $this->db->prepare("
            SELECT DATE(fecha) AS dia, COUNT(*) AS num_ventas, COALESCE(SUM(total),0) AS total_dia
            FROM ventas
            WHERE fecha >= DATE_SUB(NOW(), INTERVAL ? DAY)
            GROUP BY DATE(fecha)
            ORDER BY dia ASC
        ");
        $stmt->execute([$dias]);
        return $stmt->fetchAll();
    }

    // Ventas por método de pago
    public function porMetodoPago(): array
    {
        $stmt = $this->db->query("
            SELECT metodo_pago, COUNT(*) AS num, SUM(total) AS total
            FROM ventas
            WHERE MONTH(fecha) = MONTH(NOW()) AND YEAR(fecha) = YEAR(NOW())
            GROUP BY metodo_pago
        ");
        return $stmt->fetchAll();
    }

    // Últimas N ventas
    public function ultimas(int $n = 10): array
    {
        $stmt = $this->db->prepare("
            SELECT v.id, v.folio, v.total, v.metodo_pago, v.fecha, u.nombre AS vendedor
            FROM ventas v
            JOIN usuarios u ON u.id = v.usuario_id
            ORDER BY v.fecha DESC
            LIMIT ?
        ");
        $stmt->execute([$n]);
        return $stmt->fetchAll();
    }

    // Ventas por vendedor
    public function porVendedor(string $desde, string $hasta): array
    {
        $stmt = $this->db->prepare("
            SELECT u.nombre AS vendedor, COUNT(v.id) AS num_ventas,
                   SUM(v.total) AS total_vendido
            FROM ventas v
            JOIN usuarios u ON u.id = v.usuario_id
            WHERE DATE(v.fecha) BETWEEN ? AND ?
            GROUP BY v.usuario_id
            ORDER BY total_vendido DESC
        ");
        $stmt->execute([$desde, $hasta]);
        return $stmt->fetchAll();
    }
}
