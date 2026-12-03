<?php

define('DS', DIRECTORY_SEPARATOR);
require dirname(__DIR__).'/vendor/autoload.php';

function verify($condition, $message)
{
    if( !$condition )
        throw new RuntimeException($message);
}
function session_get($key, $subkey) { return $GLOBALS['user_type']; }
function view($name, $data) { return $data; }

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$connection = (new ReflectionClass(\System\Core\Connection::class))->newInstanceWithoutConstructor();
$connection->connection = $db;
$instance = new ReflectionProperty(\System\Core\Connection::class, 'instance');
$instance->setAccessible(true);
$instance->setValue(null, $connection);
$db->exec("CREATE TABLE clientes (id INTEGER, nombre TEXT, alias TEXT, captura_rapida INTEGER, deleted_at TEXT);
    CREATE TABLE consolidados (id INTEGER, numero TEXT, cliente_id INTEGER, cerrado_at TEXT, created_at TEXT);
    INSERT INTO clientes VALUES (1, 'Cliente', 'CLI', 1, NULL), (2, 'Otro', 'OTR', 0, NULL);
    INSERT INTO consolidados VALUES
        (1, 'anterior', 1, NULL, '2026-02-27 23:59:59'),
        (2, 'limite', 1, NULL, '2026-02-28 00:00:00'),
        (3, 'hoy', 1, NULL, '2026-03-31 23:59:59'),
        (4, 'futuro', 1, NULL, '2026-04-01 00:00:00'),
        (5, 'cerrado', 1, '2026-03-20', '2026-03-01 00:00:00'),
        (6, 'deshabilitado', 2, NULL, '2026-03-01 00:00:00');");

$model = new \Models\Consolidated;
$ids = function($rows) { return array_map(function($row) { return (int) $row->id; }, $rows); };
verify($ids($model->availableForQuickScan(new DateTimeImmutable('2026-03-31'))) === [3, 2],
    'México debe incluir los extremos del mes y excluir consolidados antiguos, futuros, cerrados o deshabilitados.');
verify($ids($model->availableForQuickScan()) === [4, 3, 2, 1],
    'Sin filtro de fecha deben conservarse todos los consolidados abiertos habilitados.');

$today = new DateTimeImmutable('today');
$old = $today->modify('-2 months')->format('Y-m-d H:i:s');
$now = $today->format('Y-m-d H:i:s');
$db->exec('DELETE FROM consolidados');
$stmt = $db->prepare('INSERT INTO consolidados VALUES (?, ?, 1, NULL, ?)');
$stmt->execute([10, 'antiguo', $old]);
$stmt->execute([11, 'reciente', $now]);
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET = $_POST = $_COOKIE = [];
$controller = new \Controllers\EntryController;
$GLOBALS['user_type'] = 'bodega_mex';
$mex = $controller->quickScanSelect();
verify($mex['recent_only'] && $ids($mex['consolidated']) === [11], 'Bodega México debe recibir solo los consolidados recientes.');
$GLOBALS['user_type'] = 'bodega_usa';
$usa = $controller->quickScanSelect();
verify(!$usa['recent_only'] && $ids($usa['consolidated']) === [11, 10], 'Bodega USA debe conservar su listado anterior.');

echo "Pruebas del listado de escaneo rápido correctas.\n";
