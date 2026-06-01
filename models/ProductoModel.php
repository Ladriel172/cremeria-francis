<?php
// ============================================================
// CREMERÍA FRANCIS — Modelo Productos
// /models/ProductoModel.php
// ============================================================

class ProductoModel extends Model
{
    protected string $table = 'productos';

    // Listar con categoría + paginación
    public function listar(int $offset = 0, int $limit = ITEMS_PER_PAGE,
                           string $buscar = '', int $categoria = 0,
                           string $estado = ''): array
    {
        $where  = [];
        $params = [];

        if ($buscar !== '') {
            $where[]  = '(p.nombre LIKE ? OR p.codigo_barras LIKE ?)';
            $params[] = "%$buscar%";
            $params[] = "%$buscar%";
        }
        if ($categoria > 0) {
            $where[]  = 'p.categoria_id = ?';
            $params[] = $categoria;
        }
        if ($estado === 'activo')   { $where[] = 'p.activo = 1'; }
        if ($estado === 'inactivo') { $where[] = 'p.activo = 0'; }
        if ($estado === 'bajo')     { $where[] = 'p.stock > 0 AND p.stock <= p.stock_minimo'; }
        if ($estado === 'agotado')  { $where[] = 'p.stock = 0'; }

        $cond = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $stmt = $this->db->prepare("
            SELECT p.*, c.nombre AS categoria_nombre
            FROM productos p
            LEFT JOIN categorias c ON c.id = p.categoria_id
            $cond
            ORDER BY p.nombre ASC
            LIMIT ? OFFSET ?
        ");
        $params[] = $limit;
        $params[] = $offset;
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // Contar para paginación
    public function contarFiltrado(string $buscar = '', int $categoria = 0, string $estado = ''): int
    {
        $where  = [];
        $params = [];
        if ($buscar !== '') {
            $where[]  = '(p.nombre LIKE ? OR p.codigo_barras LIKE ?)';
            $params[] = "%$buscar%";
            $params[] = "%$buscar%";
        }
        if ($categoria > 0) { $where[] = 'p.categoria_id = ?'; $params[] = $categoria; }
        if ($estado === 'activo')   $where[] = 'p.activo = 1';
        if ($estado === 'inactivo') $where[] = 'p.activo = 0';
        if ($estado === 'bajo')     $where[] = 'p.stock > 0 AND p.stock <= p.stock_minimo';
        if ($estado === 'agotado')  $where[] = 'p.stock = 0';
        $cond = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM productos p $cond");
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    // Buscar para POS (código o nombre) — retorna activos con stock > 0
    public function buscarPOS(string $query): array
    {
        $stmt = $this->db->prepare("
            SELECT p.id, p.nombre, p.codigo_barras, p.precio_venta, p.stock,
                   p.tipo_medida, p.imagen, c.nombre AS categoria
            FROM productos p
            LEFT JOIN categorias c ON c.id = p.categoria_id
            WHERE p.activo = 1 AND p.stock > 0
              AND (p.nombre LIKE ? OR p.codigo_barras = ?)
            ORDER BY p.nombre ASC
            LIMIT 20
        ");
        $stmt->execute(["%$query%", $query]);
        return $stmt->fetchAll();
    }

    // Por código de barras exacto
    public function porCodigo(string $codigo): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT p.*, c.nombre AS categoria_nombre
             FROM productos p
             LEFT JOIN categorias c ON c.id = p.categoria_id
             WHERE p.codigo_barras = ? AND p.activo = 1 LIMIT 1"
        );
        $stmt->execute([$codigo]);
        return $stmt->fetch();
    }

    // Con categoría
    public function findConCategoria(int $id): array|false
    {
        $stmt = $this->db->prepare("
            SELECT p.*, c.nombre AS categoria_nombre
            FROM productos p
            LEFT JOIN categorias c ON c.id = p.categoria_id
            WHERE p.id = ? LIMIT 1
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    // Crear producto
    public function crear(array $data): int|false
    {
        return $this->insert([
            'codigo_barras' => $data['codigo_barras'] ?: null,
            'nombre'        => $data['nombre'],
            'categoria_id'  => (int)$data['categoria_id'],
            'descripcion'   => $data['descripcion'] ?: null,
            'precio_compra' => (float)$data['precio_compra'],
            'precio_venta'  => (float)$data['precio_venta'],
            'stock'         => (int)$data['stock'],
            'stock_minimo'  => (int)$data['stock_minimo'],
            'tipo_medida'   => $data['tipo_medida'],
            'imagen'        => $data['imagen'] ?? null,
            'activo'        => 1,
        ]);
    }

    // Actualizar producto
    public function actualizar(int $id, array $data): bool
    {
        $fields = [
            'codigo_barras' => $data['codigo_barras'] ?: null,
            'nombre'        => $data['nombre'],
            'categoria_id'  => (int)$data['categoria_id'],
            'descripcion'   => $data['descripcion'] ?: null,
            'precio_compra' => (float)$data['precio_compra'],
            'precio_venta'  => (float)$data['precio_venta'],
            'stock'         => (int)$data['stock'],
            'stock_minimo'  => (int)$data['stock_minimo'],
            'tipo_medida'   => $data['tipo_medida'],
            'activo'        => (int)($data['activo'] ?? 1),
        ];
        if (!empty($data['imagen'])) $fields['imagen'] = $data['imagen'];
        return $this->update($id, $fields);
    }

    // Actualizar stock directamente
    public function actualizarStock(int $id, int $nuevoStock): bool
    {
        $stmt = $this->db->prepare("UPDATE productos SET stock = ? WHERE id = ?");
        return $stmt->execute([$nuevoStock, $id]);
    }

    // Decrementar stock al vender
    public function decrementarStock(int $id, int $cantidad): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE productos SET stock = stock - ? WHERE id = ? AND stock >= ?"
        );
        return $stmt->execute([$cantidad, $id, $cantidad]);
    }

    // KPIs dashboard
    public function totalRegistrados(): int
    {
        return $this->count('activo = 1');
    }

    public function totalBajoStock(): int
    {
        return $this->count('activo = 1 AND stock > 0 AND stock <= stock_minimo');
    }

    public function totalAgotados(): int
    {
        return $this->count('activo = 1 AND stock = 0');
    }

    // Más vendidos (JOIN con detalle_ventas)
    public function masVendidos(int $limite = 5, string $periodo = 'mes'): array
    {
        $desde = match($periodo) {
            'dia'     => 'CURDATE()',
            'semana'  => 'DATE_SUB(NOW(), INTERVAL 7 DAY)',
            'mes'     => 'DATE_SUB(NOW(), INTERVAL 30 DAY)',
            default   => 'DATE_SUB(NOW(), INTERVAL 30 DAY)',
        };
        $stmt = $this->db->prepare("
            SELECT p.nombre, p.imagen, SUM(dv.cantidad) AS total_vendido,
                   SUM(dv.subtotal) AS total_ingresos
            FROM detalle_ventas dv
            JOIN productos p ON p.id = dv.producto_id
            JOIN ventas v ON v.id = dv.venta_id
            WHERE v.fecha >= $desde
            GROUP BY p.id
            ORDER BY total_vendido DESC
            LIMIT ?
        ");
        $stmt->execute([$limite]);
        return $stmt->fetchAll();
    }

    // Inventario completo (para reporte)
    public function inventarioCompleto(): array
    {
        $stmt = $this->db->query("
            SELECT p.id, p.codigo_barras, p.nombre, c.nombre AS categoria,
                   p.precio_compra, p.precio_venta, p.stock, p.stock_minimo,
                   p.tipo_medida, p.activo,
                   (p.stock * p.precio_compra) AS valor_inventario
            FROM productos p
            LEFT JOIN categorias c ON c.id = p.categoria_id
            ORDER BY c.nombre, p.nombre
        ");
        return $stmt->fetchAll();
    }
}
