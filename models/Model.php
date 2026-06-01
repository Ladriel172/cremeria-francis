<?php
// ============================================================
// CREMERÍA FRANCIS — Modelo Base
// /models/Model.php
// ============================================================

abstract class Model
{
    protected PDO $db;
    protected string $table = '';
    protected string $primaryKey = 'id';

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // Buscar por ID
    public function find(int $id): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM `{$this->table}` WHERE `{$this->primaryKey}` = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    // Contar registros
    public function count(string $where = '1', array $params = []): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM `{$this->table}` WHERE $where");
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    // Insertar registro
    public function insert(array $data): int|false
    {
        $cols   = implode('`, `', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $stmt = $this->db->prepare(
            "INSERT INTO `{$this->table}` (`$cols`) VALUES ($placeholders)"
        );
        if ($stmt->execute(array_values($data))) {
            return (int)$this->db->lastInsertId();
        }
        return false;
    }

    // Actualizar por ID
    public function update(int $id, array $data): bool
    {
        $sets = implode(' = ?, ', array_map(fn($k) => "`$k`", array_keys($data))) . ' = ?';
        $stmt = $this->db->prepare(
            "UPDATE `{$this->table}` SET $sets WHERE `{$this->primaryKey}` = ?"
        );
        return $stmt->execute([...array_values($data), $id]);
    }

    // Eliminar por ID
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare(
            "DELETE FROM `{$this->table}` WHERE `{$this->primaryKey}` = ?"
        );
        return $stmt->execute([$id]);
    }

    // Soft delete (marcar como inactivo)
    public function softDelete(int $id): bool
    {
        return $this->update($id, ['activo' => 0]);
    }
}
