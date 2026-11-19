<?php

define('DS', DIRECTORY_SEPARATOR);
require dirname(__DIR__).'/vendor/autoload.php';

function verify($condition, $message)
{
    if( !$condition )
        throw new RuntimeException($message);
}
function view($name, $data) { return $data; }
function url($route) { return '/'.$route; }
function is_super_admin() { return $GLOBALS['role'] === 'superadministrador'; }
function session_get($key, $field) { return $GLOBALS['role']; }
function redirect($route) { throw new RuntimeException($route); }

$layers = require dirname(__DIR__).'/config/layers.php';
verify(($layers['CoverageLookupController'] ?? '') === 'CoverageLookupLayer', 'La consulta debe tener una capa de permisos.');
foreach( ['administrador', 'documentador', 'superadministrador'] as $role )
    \Layers\CoverageLookupLayer::run('index');
foreach( ['cliente', 'bodega_usa', 'bodega_mex'] as $role ) {
    try {
        \Layers\CoverageLookupLayer::run('index');
        verify(false, 'El rol no debe acceder a la consulta.');
    } catch (RuntimeException $e) {
        verify($e->getMessage() === 'signout', 'Los roles no autorizados deben ser redirigidos.');
    }
}
$role = 'documentador';
$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('CREATE TABLE transportadoras (id INTEGER, nombre TEXT);
    CREATE TABLE transportadora_coberturas_cargas (transportadora_id INTEGER, cargado_at TEXT, tipo_carga TEXT);
    CREATE TABLE transportadora_coberturas_vista (transportadora_id INTEGER, columnas TEXT);
    CREATE TABLE transportadora_coberturas (transportadora_id INTEGER, postal TEXT, estado TEXT, municipio TEXT, ciudad TEXT, sucursal TEXT, plaza TEXT, colonia TEXT, cobertura TEXT, dias TEXT, actualizado_at TEXT);
    INSERT INTO transportadoras VALUES (1, "Primera"), (2, "Segunda");
    INSERT INTO transportadora_coberturas_cargas VALUES (1, "2026-01-01", "parcial"), (2, "2026-01-02", "completo");
    INSERT INTO transportadora_coberturas_vista VALUES (1, \'["colonia","cobertura"]\');
    INSERT INTO transportadora_coberturas VALUES (1, "01000", "Estado", "Municipio", "Ciudad", "Sucursal", "Plaza", "<Colonia>", "ZONA PLUS", "2", "2026-01-01");
    INSERT INTO transportadora_coberturas VALUES (1, "10000", "Estado", "Municipio", "Ciudad", "Sucursal", "Plaza", "Otra", "NORMAL", "3", "2026-01-01");');
$connectionClass = new ReflectionClass(\System\Core\Connection::class);
$connection = $connectionClass->newInstanceWithoutConstructor();
$connection->connection = $db;
$instance = $connectionClass->getProperty('instance');
$instance->setAccessible(true);
$instance->setValue(null, $connection);
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET = [];
$result = (new \Controllers\CoverageLookupController)->index();
verify(!$result['submitted'] && $result['coverageLoads'] === [], 'Al abrir el módulo no debe hacerse una consulta.');
foreach( ['', '1000', '010000', 'ab123', ['01000']] as $invalid ) {
    $_GET = ['postal' => $invalid];
    $result = (new \Controllers\CoverageLookupController)->index();
    verify($result['submitted'] && $result['coverageError'] !== '' && $result['coverageResults'] === [], 'Debe rechazarse un código postal inválido.');
}
$_GET = ['postal' => ' 01000 '];
$result = (new \Controllers\CoverageLookupController)->index();
verify($result['postal'] === '01000' && count($result['coverageResults']) === 1 && count($result['coverageLoads']) === 2, 'La consulta debe conservar el cero inicial y buscar en todas las transportadoras cargadas.');

class CoverageLookupTestTemplate
{
    public function fill($name) {}
    public function stop() {}
    public function expand($name) {}
    public function insert($view, array $data = null)
    {
        if( $data !== null ) extract($data);
        include dirname(__DIR__).'/views/'.$view.'.php';
    }
}
$template = new CoverageLookupTestTemplate;
extract($result);
ob_start();
require dirname(__DIR__).'/views/coverage-lookup/index.php';
$html = ob_get_clean();
verify(strpos($html, 'C.P. 01000') !== false && strpos($html, 'ZONA PLUS') !== false && strpos($html, '&lt;Colonia&gt;') !== false, 'La consulta debe mostrar y escapar los resultados.');
verify(strpos($html, 'Última carga parcial') !== false && strpos($html, 'Sin información para este código postal') !== false && strpos($html, 'Días de entrega') === false, 'Debe mostrar el tipo de carga, los faltantes y las columnas configuradas.');

$_GET = ['postal' => '99999'];
$result = (new \Controllers\CoverageLookupController)->index();
verify($result['coverageResults'] === [] && count($result['coverageLoads']) === 2, 'Un código sin coincidencias debe mantener las transportadoras cargadas.');
$db->exec('DELETE FROM transportadora_coberturas_cargas');
$result = (new \Controllers\CoverageLookupController)->index();
extract($result);
ob_start();
require dirname(__DIR__).'/views/coverage-lookup/index.php';
$html = ob_get_clean();
verify(strpos($html, 'No hay información de cobertura cargada') !== false, 'Debe informarse cuando no hay archivos de cobertura.');

echo "Pruebas de consulta de cobertura correctas.\n";
