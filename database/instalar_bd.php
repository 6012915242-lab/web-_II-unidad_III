<?php
/**
 * Instalador de la BD: ejecuta database/eav_tienda.sql y muestra el conteo de registros.
 * Abrir en el navegador: http://localhost:8080/lab-ajax-eav/database/instalar_bd.php
 * (Alternativa: importar eav_tienda.sql desde phpMyAdmin.)
 */
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';

header('Content-Type: text/html; charset=utf-8');

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%s;charset=utf8mb4', DB_HOST, DB_PORT),
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => true]
    );

    $sql = file_get_contents(__DIR__ . '/eav_tienda.sql');
    // Quitar comentarios de línea y ejecutar sentencia por sentencia
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $sentencia) {
        $pdo->exec($sentencia);
    }

    $pdo->exec('USE ' . DB_NAME);
    $conteo = [];
    foreach (['categorias', 'productos', 'atributos', 'valores_productos'] as $tabla) {
        $conteo[$tabla] = (int) $pdo->query("SELECT COUNT(*) FROM $tabla")->fetchColumn();
    }

    echo '<h2>Base de datos <code>' . DB_NAME . '</code> instalada correctamente</h2><ul>';
    foreach ($conteo as $tabla => $n) {
        echo "<li><b>$tabla</b>: $n registros</li>";
    }
    echo '</ul><p><a href="../index.php">Ir a la aplicación</a></p>';
} catch (PDOException $e) {
    http_response_code(500);
    echo '<h2>Error al instalar la BD</h2><pre>' . htmlspecialchars($e->getMessage()) . '</pre>';
    echo '<p>Revisa el puerto, usuario y contraseña en <code>config/config.php</code>.</p>';
}
