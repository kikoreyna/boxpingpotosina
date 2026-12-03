<?php

define('DS', DIRECTORY_SEPARATOR);
require dirname(__DIR__).'/vendor/autoload.php';

function config($name)
{
    return require dirname(__DIR__).'/config/'.$name.'.php';
}

set_error_handler(function($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

foreach( [
    [[], 'DashboardController', 'index', [], []],
    [['url' => ''], 'DashboardController', 'index', [], []],
    [['url' => 'consolidados/mostrar/123', 'cliente' => '4'], 'ConsolidatedController', 'show', ['123'], ['cliente' => '4']],
    [['url' => 'entradas/escaneo'], 'EntryController', 'quickScanSelect', [], []],
    [['url' => 'entradas/escanear/123'], 'EntryController', 'quickScan', ['123'], []],
    [['url' => 'entradas/guardar_escaneo/123'], 'EntryController', 'storeQuickScan', ['123'], []],
    [['url' => 'consolidados', 'pagina' => '2'], 'ConsolidatedController', 'index', [], ['pagina' => '2']],
    [['url' => 'consulta-cobertura', 'postal' => '01000'], 'CoverageLookupController', 'index', [], ['postal' => '01000']],
] as [$query, $controller, $method, $arguments, $remaining] )
{
    $_GET = $query;
    $route = new \System\Core\Route;
    if( $route->getController() !== $controller || $route->getMethod() !== $method
        || $route->getArguments() !== $arguments || $_GET !== $remaining )
        throw new RuntimeException('La ruta no se resolvió como se esperaba.');
}

restore_error_handler();
echo "Pruebas de rutas correctas.\n";
