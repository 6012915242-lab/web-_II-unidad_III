<?php
declare(strict_types=1);

class CategoriaModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::conectar();
    }

    /** @return array<int, array{id:int, nombre:string}> */
    public function listar(): array
    {
        return $this->db
            ->query('SELECT id, nombre FROM categorias ORDER BY nombre')
            ->fetchAll();
    }

    public function existe(int $id): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM categorias WHERE id = ?');
        $st->execute([$id]);
        return (bool) $st->fetchColumn();
    }
}
