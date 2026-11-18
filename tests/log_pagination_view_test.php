<?php

function url($route) { return '/'.$route; }

class LogPaginationTestTemplate
{
    public function fill($name) {}
    public function insert($name, $data = null) {}
    public function stop() {}
    public function expand($name) {}
}

$template = new LogPaginationTestTemplate;
$filters = [
    'table' => 'entradas',
    'action' => 'edicion',
    'user_id' => '7',
    'from' => '2026-10-10',
    'to' => '2026-11-10',
    'q' => 'TEST',
];
$pagination = ['total' => 1200, 'page' => 2, 'pages' => 3, 'perPage' => 500];
$tables = ['entradas' => 'Entrada'];
$actions = ['edicion' => 'Edición'];
$users = [];
$logs = [(object) [
    'created_at' => '2026-11-10 10:00:00',
    'accion' => 'edicion',
    'tabla' => 'entradas',
    'detalle_visible' => 'TEST-1',
    'cambios_visible' => null,
    'usuario_nombre' => 'Usuario',
    'usuario_tipo' => 'administrador',
    'ip' => '127.0.0.1',
]];

ob_start();
require dirname(__DIR__).'/views/log/index.php';
$html = ob_get_clean();

if( strpos($html, '1200</span>') === false || strpos($html, 'Mostrando 501–1000 de 1200') === false )
    throw new RuntimeException('La bitácora debe mostrar el total y el rango de la página actual.');
if( strpos($html, 'tabla=entradas&amp;accion=edicion&amp;usuario=7&amp;desde=2026-10-10&amp;hasta=2026-11-10&amp;buscar=TEST&amp;pagina=1') === false
    || strpos($html, 'pagina=3') === false )
    throw new RuntimeException('Los enlaces de paginación deben conservar los filtros y permitir cambiar de página.');

echo "Prueba de vista de paginación de bitácora correcta.\n";
