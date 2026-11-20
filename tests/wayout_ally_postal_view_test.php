<?php

function url($route) { return '/'.$route; }
function config($group, $key) { return ['domicilio_aliado' => 'Domicilio Aliado (O)']; }

class WayoutPostalTestTemplate
{
    public function fill($name) {}
    public function insert($name, $data = null) {}
    public function stop() {}
    public function expand($name) {}
}

$template = new WayoutPostalTestTemplate;
$wayout = (object) [
    'id' => 1, 'rastreo' => '', 'confirmacion' => '', 'cobertura' => 'domicilio_aliado',
    'transportadora_web' => '', 'transportadora_nombre' => '', 'aliado_domicilio_direccion' => 'Calle',
    'aliado_domicilio_postal' => '01234', 'aliado_domicilio_ciudad' => 'Ciudad',
    'aliado_domicilio_estado' => 'Estado', 'aliado_domicilio_pais' => 'México',
    'entrada_alias_cliente_numero' => false, 'entrada_numero' => '1', 'entrada_id' => 1,
    'consolidado_id' => null, 'status' => null, 'incidente' => 'ninguna',
    'destinatario_nombre' => 'Destinatario', 'cliente_alias' => 'C',
];
$wayouts = [$wayout];
$filters = [];
$inputs = [];
$measure = (object) ['peso' => 1, 'peso_kg' => 1];

foreach( ['index', 'print'] as $view )
{
    ob_start();
    require dirname(__DIR__).'/views/wayout/'.$view.'.php';
    $html = ob_get_clean();
    if( strpos($html, 'C.P. 01234') === false )
        throw new RuntimeException("La vista {$view} debe mostrar el código postal del aliado.");
}

$is_ally_coverage = true;
$selected_ally_id = 1;
$allies = [(object) [
    'id' => 1, 'nombre' => 'Aliado', 'direccion' => 'Calle', 'postal' => '01234',
    'ciudad' => 'Ciudad', 'estado' => 'Estado', 'pais' => 'México', 'activo' => true,
]];
ob_start();
require dirname(__DIR__).'/views/wayout/ally_fields.php';
$html = ob_get_clean();
if( strpos($html, 'data-postal="01234"') === false || strpos($html, 'id="ally_postal"') === false )
    throw new RuntimeException('El formulario debe incluir el código postal del aliado y su campo de lectura.');

echo "Prueba de código postal del aliado correcta.\n";
