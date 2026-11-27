<?php
declare(strict_types=1);

class ProductoModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::conectar();
    }

    /**
     * Atributos y valores ÚNICOS usados por los productos de una categoría.
     *
     * @return array<int, array{id:int, nombre:string, valores:string[]}>
     */
    public function obtenerFiltrosPorCategoria(int $categoriaId): array
    {
        $sql = 'SELECT DISTINCT a.id, a.nombre, vp.valor
                  FROM valores_productos vp
                  JOIN atributos a ON a.id = vp.atributo_id
                  JOIN productos p ON p.id = vp.producto_id
                 WHERE p.id_categoria = :categoria
                 ORDER BY a.id, vp.valor';

        $st = $this->db->prepare($sql);
        $st->execute([':categoria' => $categoriaId]);

        // Agrupar filas planas (atributo, valor) en { atributo: [valores...] }
        $filtros = [];
        foreach ($st as $fila) {
            $id = (int) $fila['id'];
            $filtros[$id] ??= ['id' => $id, 'nombre' => $fila['nombre'], 'valores' => []];
            $filtros[$id]['valores'][] = $fila['valor'];
        }
        return array_values($filtros);
    }

    /**
     * Búsqueda con filtros dinámicos EAV.
     *
     * @param int|null              $categoriaId null = todas las categorías
     * @param string                $texto       busca en el nombre y en los valores
     * @param array<int, string>    $filtros     [atributo_id => valor]
     * @return array<int, array{id:int, nombre:string, categoria:string, atributos:array}>
     */
    public function buscar(?int $categoriaId, string $texto, array $filtros): array
    {
        $sql = 'SELECT p.id, p.nombre, c.nombre AS categoria
                  FROM productos p
                  JOIN categorias c ON c.id = p.id_categoria
                 WHERE 1 = 1';
        $params = [];

        if ($categoriaId !== null) {
            $sql .= ' AND p.id_categoria = :categoria';
            $params[':categoria'] = $categoriaId;
        }

        if ($texto !== '') {
            $sql .= ' AND (p.nombre LIKE :q1
                          OR EXISTS (SELECT 1 FROM valores_productos vq
                                      WHERE vq.producto_id = p.id AND vq.valor LIKE :q2))';
            $like = '%' . addcslashes($texto, '%_\\') . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
        }

        // Un EXISTS por cada filtro seleccionado (AND entre filtros)
        $i = 0;
        foreach ($filtros as $atributoId => $valor) {
            $sql .= " AND EXISTS (SELECT 1 FROM valores_productos v$i
                                   WHERE v$i.producto_id = p.id
                                     AND v$i.atributo_id = :a$i
                                     AND v$i.valor = :v$i)";
            $params[":a$i"] = $atributoId;
            $params[":v$i"] = $valor;
            $i++;
        }

        $sql .= ' ORDER BY p.nombre LIMIT 100';

        $st = $this->db->prepare($sql);
        $st->execute($params);
        $productos = $st->fetchAll();

        if (!$productos) {
            return [];
        }

        // Segunda consulta: atributos de los productos encontrados
        $ids = array_map(fn($p) => (int) $p['id'], $productos);
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $st = $this->db->prepare(
            "SELECT vp.producto_id, a.nombre, vp.valor
               FROM valores_productos vp
               JOIN atributos a ON a.id = vp.atributo_id
              WHERE vp.producto_id IN ($marcas)
              ORDER BY a.id"
        );
        $st->execute($ids);

        $atributos = [];
        foreach ($st as $fila) {
            $atributos[(int) $fila['producto_id']][] = [
                'nombre' => $fila['nombre'],
                'valor'  => $fila['valor'],
            ];
        }

        return array_map(fn($p) => [
            'id'        => (int) $p['id'],
            'nombre'    => $p['nombre'],
            'categoria' => $p['categoria'],
            'atributos' => $atributos[(int) $p['id']] ?? [],
        ], $productos);
    }
}
