<?php

define('DS', DIRECTORY_SEPARATOR);
require dirname(__DIR__).'/vendor/autoload.php';

function config($file, $key = null)
{
    return ['domicilio' => 'Domicilio', 'ocurre' => 'Ocurre', 'domicilio_aliado' => 'Domicilio Aliado (O)'];
}

function verify($condition, $message)
{
    if( !$condition )
        throw new RuntimeException($message);
}

class CoverageReportFixture extends \Models\CoverageReport
{
    public function __construct() {}

    public function coverageByPostals(array $postals)
    {
        return [
            '01000' => ['PAQUETEXPRESS', 'ZONA PLUS'],
            '22222' => ['PAQUETEXPRESS'],
            '33333' => ['ZONA PLUS ESPECIAL'],
        ];
    }

    public function paquetexpressLoads()
    {
        return [(object) ['nombre' => 'Paquetexpress', 'cargado_at' => '2026-01-01', 'tipo_carga' => 'parcial']];
    }
}

$controller = (new ReflectionClass(\Controllers\CoverageReportController::class))->newInstanceWithoutConstructor();
$invoke = function($method, ...$args) use ($controller) {
    $reflection = new ReflectionMethod($controller, $method);
    $reflection->setAccessible(true);
    return $reflection->invoke($controller, ...$args);
};
$base = [
    'consolidado' => 'C1', 'cliente' => 'Cliente', 'entrada' => 'E1', 'rastreo' => 'R1',
    'destinatario_postal' => '1000', 'cobertura' => 'ocurre',
    'direccion' => 'Dirección ocurre', 'postal' => '01234', 'ciudad' => 'Ciudad',
    'estado' => 'Estado', 'pais' => 'México', 'transportadora' => 'Paquetexpress',
    'aliado' => null, 'aliado_postal' => null, 'aliado_direccion' => null,
    'aliado_ciudad' => null, 'aliado_estado' => null, 'aliado_pais' => null,
];
$entry = (object) $base;
$ally = (object) array_merge($base, [
    'entrada' => 'E2', 'destinatario_postal' => '22222', 'cobertura' => 'domicilio_aliado',
    'aliado' => 'Aliado', 'aliado_postal' => '33333', 'aliado_direccion' => 'Dirección aliado',
]);
$unknown = (object) array_merge($base, ['entrada' => 'E3', 'destinatario_postal' => '99999', 'cobertura' => 'domicilio']);
$normal = (object) array_merge($base, ['entrada' => 'E4', 'destinatario_postal' => '22222', 'cobertura' => 'domicilio']);
$withoutExit = (object) array_merge($base, ['entrada' => 'E5', 'cobertura' => null, 'rastreo' => null, 'transportadora' => null]);

[$headers, $rows] = $invoke('outgoingReport', [$entry, $ally, $withoutExit]);
verify(count($rows) === 3 && strpos($rows[0][3], 'ocurre') !== false && strpos($rows[1][3], 'aliado') !== false, 'Las direcciones deben corresponder al tipo de salida.');
verify($rows[2][1] === 'Sin rastreo' && $rows[2][2] === 'Sin salida', 'Las entradas sin salida deben permanecer en el reporte.');

$home = (object) array_merge($base, ['entrada' => 'E6', 'cobertura' => 'domicilio']);
$allyNormal = (object) array_merge($base, [
    'entrada' => 'E7', 'cobertura' => 'domicilio_aliado', 'aliado' => 'Aliado normal', 'aliado_postal' => '22222',
]);
$allyUnknown = (object) array_merge($base, [
    'entrada' => 'E8', 'cobertura' => 'domicilio_aliado', 'aliado' => 'Aliado sin cobertura', 'aliado_postal' => '99999',
]);
[$headers, $rows, $notes] = $invoke('zoneReport', new CoverageReportFixture, [$entry, $home, $ally, $allyNormal, $allyUnknown, $unknown, $normal]);
verify(count($rows) === 2, 'Solo deben aparecer las guías con Zona Plus o Zona Plus Especial.');
verify(!in_array('Rastreo', $headers, true) && count($headers) === count($rows[0]), 'El reporte de Zona Plus no debe incluir rastreo.');
verify($rows[0][2] === 'E6' && $rows[1][2] === 'E2', 'Ocurre y aliados sin Zona Plus no deben incluirse aunque el destinatario sea Zona Plus.');
verify($rows[0][3] === '01000' && strpos($rows[0][4], 'verificar colonia') !== false, 'El CP debe completarse y las coberturas mixtas deben advertirse.');
verify($rows[1][4] === 'No aplica' && $rows[1][5] === 'Aliado' && $rows[1][7] === 'ZONA PLUS ESPECIAL', 'Debe revisarse únicamente el CP del aliado seleccionado.');
verify(strpos(implode(' ', $notes), 'especificada: 2') !== false && strpos(implode(' ', $notes), 'parcial') !== false, 'Debe advertirse sobre CP de entrega desconocidos y cargas parciales.');
verify(strpos(implode(' ', $notes), 'ocurre no se incluyen') !== false, 'El reporte debe explicar cómo trata las salidas ocurre.');
verify(\Models\CoverageReport::zone('xyz', [])['unknown'], 'Un CP inválido no debe tratarse como cobertura normal.');
verify(\Models\CoverageReport::dateRangeError('2026-01-01', '2026-01-01') === '', 'El rango de un día debe ser válido.');
verify(\Models\CoverageReport::dateRangeError('2026-02-29', '2026-03-01') !== '', 'Una fecha inexistente debe rechazarse.');
verify(\Models\CoverageReport::dateRangeError('2026-02-01', '') !== '', 'Las dos fechas son obligatorias.');
verify(\Models\CoverageReport::dateRangeError('2026-03-01', '2026-02-01') !== '', 'Un rango invertido debe rechazarse.');
verify(\Models\CoverageReport::dateRangeError([], '2026-02-01') !== '', 'Un valor de fecha no textual debe rechazarse.');

ob_start();
$invoke('download', 'salidas', ['Rastreo'], [['=FORMULA'], ['  +CMD'], [" \tvalue"], ['01234']], []);
$csv = ob_get_clean();
verify(strpos($csv, "'=FORMULA") !== false && strpos($csv, "'  +CMD") !== false && strpos($csv, "' \tvalue") !== false, 'El CSV debe proteger las celdas que Excel podría interpretar como fórmulas.');
verify(strpos($csv, '01234') !== false, 'El CSV debe preservar los ceros iniciales.');

ob_start();
$invoke('download', 'zona_plus', $headers, $rows, $notes);
$zoneCsv = ob_get_clean();
verify(strpos($zoneCsv, 'E6') !== false && strpos($zoneCsv, 'E2') !== false && strpos($zoneCsv, 'E7') === false && strpos($zoneCsv, 'No aplica') !== false, 'El CSV debe reflejar las mismas reglas de Zona Plus.');

echo "Pruebas de reportes correctas.\n";
