<?php
// ============================================================
// CREMERÍA FRANCIS — Modelo Inventario
// /models/InventarioModel.php
// ============================================================

class InventarioModel extends Model
{
    protected string $table = 'movimientos_inventario';

    // Registrar movimiento manual
    public function registrarMovimiento(array $data): bool
    {
        $this->db->beginTransaction();

        try {
            // Obtener stock actual
            $stmtP = $this->db->prepare(
                "SELECT stock FROM productos WHERE id = ?"
            );

            $stmtP->execute([$data['producto_id']]);

            $producto = $stmtP->fetch();

            if (!$producto) {
                throw new RuntimeException("Producto no encontrado");
            }

            $stockAnterior = (int)$producto['stock'];
            $cantidad      = (int)$data['cantidad'];
            $tipo          = $data['tipo_movimiento'];

            $stockNuevo = match ($tipo) {
                'entrada' => $stockAnterior + $cantidad,
                'salida'  => $stockAnterior - $cantidad,
                'ajuste'  => $cantidad,
                default   => throw new RuntimeException('Tipo de movimiento inválido'),
            };

            if ($stockNuevo < 0) {
                throw new RuntimeException('Stock no puede ser negativo');
            }

            // Actualizar stock
            $stmtU = $this->db->prepare(
                "UPDATE productos SET stock = ? WHERE id = ?"
            );

            $stmtU->execute([
                $stockNuevo,
                $data['producto_id']
            ]);

            // Registrar movimiento
            $stmtM = $this->db->prepare("
                INSERT INTO movimientos_inventario
                (
                    producto_id,
                    usuario_id,
                    tipo_movimiento,
                    cantidad,
                    stock_anterior,
                    stock_nuevo,
                    motivo
                )
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            $stmtM->execute([
                $data['producto_id'],
                $data['usuario_id'],
                $tipo,
                $tipo === 'ajuste'
                    ? abs($stockNuevo - $stockAnterior)
                    : $cantidad,
                $stockAnterior,
                $stockNuevo,
                $data['motivo'] ?? null,
            ]);

            $this->db->commit();

            return true;

        } catch (Throwable $e) {

            $this->db->rollBack();

            if (APP_ENV === 'development') {
                error_log($e->getMessage());
            }

            return false;
        }
    }

    // Historial con filtros
    public function historial(
        array $filtros = [],
        int $offset = 0,
        int $limit = ITEMS_PER_PAGE
    ): array {

        $where  = [];
        $params = [];

        if (!empty($filtros['producto_id'])) {
            $where[]  = 'm.producto_id = ?';
            $params[] = (int)$filtros['producto_id'];
        }

        if (!empty($filtros['tipo'])) {
            $where[]  = 'm.tipo_movimiento = ?';
            $params[] = $filtros['tipo'];
        }

        if (!empty($filtros['fecha_desde'])) {
            $where[]  = 'DATE(m.fecha) >= ?';
            $params[] = $filtros['fecha_desde'];
        }

        if (!empty($filtros['fecha_hasta'])) {
            $where[]  = 'DATE(m.fecha) <= ?';
            $params[] = $filtros['fecha_hasta'];
        }

        $cond = $where
            ? 'WHERE ' . implode(' AND ', $where)
            : '';

        $stmt = $this->db->prepare("
            SELECT
                m.*,
                p.nombre AS producto_nombre,
                u.nombre AS usuario_nombre
            FROM movimientos_inventario m
            JOIN productos p
                ON p.id = m.producto_id
            JOIN usuarios u
                ON u.id = m.usuario_id
            $cond
            ORDER BY m.fecha DESC
            LIMIT ? OFFSET ?
        ");

        $params[] = $limit;
        $params[] = $offset;

        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    // Contar historial
    public function contarHistorial(array $filtros = []): int
    {
        $where  = [];
        $params = [];

        if (!empty($filtros['producto_id'])) {
            $where[]  = 'm.producto_id = ?';
            $params[] = (int)$filtros['producto_id'];
        }

        if (!empty($filtros['tipo'])) {
            $where[]  = 'm.tipo_movimiento = ?';
            $params[] = $filtros['tipo'];
        }

        if (!empty($filtros['fecha_desde'])) {
            $where[]  = 'DATE(m.fecha) >= ?';
            $params[] = $filtros['fecha_desde'];
        }

        if (!empty($filtros['fecha_hasta'])) {
            $where[]  = 'DATE(m.fecha) <= ?';
            $params[] = $filtros['fecha_hasta'];
        }

        $cond = $where
            ? 'WHERE ' . implode(' AND ', $where)
            : '';

        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM movimientos_inventario m
            $cond
        ");

        $stmt->execute($params);

        return (int)$stmt->fetchColumn();
    }
}