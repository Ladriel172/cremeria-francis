<?php

class ConfiguracionModel extends Model
{
    protected string $table = 'configuracion';

    public function get(): array|false
    {
        $stmt = $this->db->query(
            "SELECT * FROM configuracion LIMIT 1"
        );

        return $stmt->fetch();
    }

    public function guardar(array $data): bool
    {
        return $this->update(1, $data);
    }
}