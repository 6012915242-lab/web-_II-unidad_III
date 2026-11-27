<?php
/**
 * Front controller / enrutador del MVC.
 * Rutas: index.php?c=<controlador>&a=<acción>
 *   index.php                                   -> ProductosController::index()
 *   index.php?c=productos&a=apiGetFiltros&categoria_id=1
 *   index.php?c=productos&a=apiBuscar&categoria_id=2&q=sam&filtros[6]=256GB
 */
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

spl_autoload_register(function (string $clase): void {
    foreach (['controllers', 'models', 'config'] as $dir) {
        $archivo = __DIR__ . "/$dir/$clase.php";
        if (is_file($archivo)) {
            require_once $archivo;
            return;
        }
    }
});

$c = preg_replace('/[^a-z]/', '', strtolower($_GET['c'] ?? 'productos'));
$a = preg_replace('/[^a-zA-Z]/', '', $_GET['a'] ?? 'index');

$controlador = ucfirst($c) . 'Controller';

if (!class_exists($controlador)) {
    http_response_code(404);
    exit('Controlador no encontrado');
}

$instancia = new $controlador();

if (!is_callable([$instancia, $a])) {
    http_response_code(404);
    exit('Acción no encontrada');
}

$instancia->$a();
