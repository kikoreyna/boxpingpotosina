<?php

class QuickScanViewTemplate
{
    public function fill($name) {}
    public function stop() {}
    public function expand($name) {}
    public function insert($name)
    {
        require dirname(__DIR__).'/views/'.$name.'.php';
    }
}

function url($route) { return '/'.$route; }
function session_has($key, $subkey) { return isset($GLOBALS['flash'][$subkey]); }
function session_get($key, $subkey) { return $GLOBALS['flash'][$subkey]; }
function session_erase($key) { $GLOBALS['flash'] = []; }

$template = new QuickScanViewTemplate;
$consolidated = (object) ['id' => 1, 'numero' => 'C1', 'cliente_nombre' => 'Cliente'];
foreach( ['success' => 'Entrada guardada', 'danger' => 'Número duplicado'] as $status => $message )
{
    $GLOBALS['flash'] = ['message' => ['status' => $status, 'text' => $message]];
    ob_start();
    require dirname(__DIR__).'/views/entry/quick_scan.php';
    $html = ob_get_clean();
    $observation = strpos($html, 'id="observacion"');
    $alert = strpos($html, 'alert alert-'.$status);
    $number = strpos($html, 'id="numero"');
    if( $observation === false || $alert === false || $number === false
        || !($observation < $alert && $alert < $number)
        || strpos($html, 'class="sticky-top" role="status"') === false
        || strpos($html, $message) === false
        || strpos($html, 'autofocus required') === false )
        throw new RuntimeException('El aviso debe permanecer junto al campo de escaneo y conservar su enfoque.');
}
echo "Prueba de avisos de escaneo rápido correcta.\n";
