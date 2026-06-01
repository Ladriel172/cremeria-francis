<?php
// ============================================================
// CREMERÍA FRANCIS — Modelo Usuarios
// /models/UsuarioModel.php
// ============================================================

class UsuarioModel extends Model
{
    protected string $table = 'usuarios';

    // Autenticar usuario
    public function autenticar(string $correo, string $password): array|false
{
    $stmt = $this->db->prepare(
        "SELECT * FROM usuarios WHERE correo = ? AND activo = 1 LIMIT 1"
    );

    $stmt->execute([trim($correo)]);
    $user = $stmt->fetch();

    if (!$user) {
        return false;
    }

    return $user;
}

    // Obtener todos activos
    public function getAll(): array
    {
        $stmt = $this->db->query(
            "SELECT id, nombre, correo, rol, activo, created_at
             FROM usuarios ORDER BY nombre ASC"
        );
        return $stmt->fetchAll();
    }

    // Crear usuario
    public function crear(array $data): int|false
    {
        $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        return $this->insert([
            'nombre'  => $data['nombre'],
            'correo'  => $data['correo'],
            'password'=> $data['password'],
            'rol'     => $data['rol'],
            'activo'  => 1,
        ]);
    }

    // Actualizar usuario (sin cambiar password si está vacío)
    public function actualizar(int $id, array $data): bool
    {
        $fields = [
            'nombre' => $data['nombre'],
            'correo' => $data['correo'],
            'rol'    => $data['rol'],
            'activo' => (int)($data['activo'] ?? 1),
        ];
        if (!empty($data['password'])) {
            $fields['password'] = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        }
        return $this->update($id, $fields);
    }

    // Verificar correo duplicado
    public function correoExiste(string $correo, int $exceptId = 0): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM usuarios WHERE correo = ? AND id != ?"
        );
        $stmt->execute([$correo, $exceptId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    // Cambiar contraseña
    public function cambiarPassword(int $id, string $nuevaPassword): bool
    {
        $hash = password_hash($nuevaPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        return $this->update($id, ['password' => $hash]);
    }

    // Total de vendedores activos
    public function totalActivos(): int
    {
        return $this->count('activo = 1');
    }
}
