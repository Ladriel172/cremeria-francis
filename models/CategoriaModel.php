<?php

class CategoriaModel extends Model
{
    protected string $table = 'categorias';

    public function getActivas(): array
    {
        $stmt = $this->db->query(
            "SELECT * FROM categorias
             WHERE activo = 1
             ORDER BY nombre ASC"
        );

        return $stmt->fetchAll();
    }

    public function getAll(): array
{
    $stmt = $this->db->query("
        SELECT
            c.*,
            COUNT(p.id) AS total_productos
        FROM categorias c
        LEFT JOIN productos p
            ON p.categoria_id = c.id
        GROUP BY c.id
        ORDER BY c.nombre ASC
    ");

    return $stmt->fetchAll();
}

// Verificar si una categoría ya existe
public function existe(string $nombre): bool
{
    $stmt = $this->db->prepare(
        "SELECT COUNT(*) FROM categorias WHERE nombre = ?"
    );

    $stmt->execute([trim($nombre)]);

    return (int)$stmt->fetchColumn() > 0;
}
}