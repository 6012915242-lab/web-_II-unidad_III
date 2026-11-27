<?php
declare(strict_types=1);

class ProductosController
{
    private ProductoModel $productos;
    private CategoriaModel $categorias;

    public function __construct()
    {
        try {
            $this->productos  = new ProductoModel();
            $this->categorias = new CategoriaModel();
        } catch (PDOException $e) {
            $this->errorConexion($e);
        }
    }

    /** Vista principal (HTML). */
    public function index(): void
    {
        $categorias = $this->categorias->listar();
        $titulo = APP_NAME;

        require __DIR__ . '/../views/layout/header.php';
        require __DIR__ . '/../views/productos/index.php';
        require __DIR__ . '/../views/layout/footer.php';
    }

    /**
     * FASE 4 — Endpoint JSON.
     * GET index.php?c=productos&a=apiGetFiltros&categoria_id=1
     * Devuelve los atributos y sus valores únicos para la categoría.
     */
    public function apiGetFiltros(): void
    {
        $categoriaId = filter_input(INPUT_GET, 'categoria_id', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if (!$categoriaId) {
            $this->json(['ok' => false, 'error' => 'El parámetro categoria_id es obligatorio y debe ser un entero positivo.'], 400);
        }

        try {
            if (!$this->categorias->existe($categoriaId)) {
                $this->json(['ok' => false, 'error' => 'La categoría no existe.'], 404);
            }

            $this->json([
                'ok'           => true,
                'categoria_id' => $categoriaId,
                'filtros'      => $this->productos->obtenerFiltrosPorCategoria($categoriaId),
            ]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $this->json(['ok' => false, 'error' => 'Error al consultar la base de datos.'], 500);
        }
    }

    /**
     * Búsqueda en tiempo real + filtros dinámicos.
     * GET index.php?c=productos&a=apiBuscar&categoria_id=2&q=sam&filtros[6]=256GB
     */
    public function apiBuscar(): void
    {
        $categoriaId = filter_input(INPUT_GET, 'categoria_id', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]) ?: null;

        $texto = trim((string) ($_GET['q'] ?? ''));
        $texto = mb_substr($texto, 0, 100);

        // Sanear filtros: solo [int atributo_id => string valor no vacío]
        $filtros = [];
        $entrada = $_GET['filtros'] ?? [];
        if (is_array($entrada)) {
            foreach ($entrada as $atributoId => $valor) {
                $atributoId = filter_var($atributoId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($atributoId && is_string($valor) && trim($valor) !== '') {
                    $filtros[$atributoId] = mb_substr(trim($valor), 0, 150);
                }
            }
        }

        try {
            $resultados = $this->productos->buscar($categoriaId, $texto, $filtros);
            $this->json([
                'ok'        => true,
                'total'     => count($resultados),
                'productos' => $resultados,
            ]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $this->json(['ok' => false, 'error' => 'Error al consultar la base de datos.'], 500);
        }
    }

    /** Envía una respuesta JSON y termina la ejecución. */
    private function json(array $datos, int $estado = 200): void
    {
        http_response_code($estado);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($datos, JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function errorConexion(PDOException $e): void
    {
        error_log($e->getMessage());
        $esApi = str_starts_with($_GET['a'] ?? '', 'api');
        if ($esApi) {
            $this->json(['ok' => false, 'error' => 'No se pudo conectar a la base de datos.'], 500);
        }
        http_response_code(500);
        exit('No se pudo conectar a la base de datos. Revisa config/config.php (puerto, usuario, contraseña) y que hayas importado database/eav_tienda.sql.');
    }
}
