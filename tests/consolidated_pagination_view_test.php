<?php

function url($route) { return '/'.$route; }
function is_super_admin() { return true; }
function stick($alias, $number) { return $alias.$number; }

class PaginationTestTemplate
{
    public function fill($name) {}
    public function insert($name, $data = null) {}
    public function stop() {}
    public function expand($name) {}
}

$template = new PaginationTestTemplate;
$filters = ['client' => '3', 'from' => '2026-10-10', 'to' => '2026-11-10', 'status' => 'abierto'];
$inputs = [];
$pagination = ['total' => 18, 'page' => 1, 'pages' => 2, 'perPage' => 15];
$consolidated = [];
for( $i = 1; $i <= 15; $i++ )
    $consolidated[] = (object) [
        'id' => $i, 'cliente_alias' => '', 'numero' => 'TEST-'.$i, 'cliente_id' => 3,
        'cliente_nombre' => 'Cliente', 'palets' => 1, 'entries_count' => 20,
        'entries_warehouse_usa' => 0, 'entries_warehouse_mex' => 0, 'entries_repackaged' => 0,
        'pendientes' => 0, 'sin_salida' => 0,
    ];

ob_start();
require dirname(__DIR__).'/views/consolidated/index.php';
$html = ob_get_clean();
if( substr_count($html, 'card-footer') !== 1 || substr_count($html, 'Paginación de consolidados') !== 1 )
    throw new RuntimeException('La paginación debe aparecer una sola vez.');
if( substr_count($html, '<tr>') !== 15 || strpos($html, '</table>') > strpos($html, 'card-footer') )
    throw new RuntimeException('La paginación debe aparecer después de la tabla de 15 consolidados.');
if( strpos($html, 'cliente=3&amp;desde=2026-10-10&amp;hasta=2026-11-10&amp;estatus=abierto&amp;pagina=2') === false )
    throw new RuntimeException('Los enlaces deben conservar los filtros.');
echo "Prueba de vista de paginación correcta.\n";
