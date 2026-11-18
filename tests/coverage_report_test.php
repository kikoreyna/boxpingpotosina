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

class MeasuresReportFixture extends \Models\CoverageReport
{
    public function __construct(PDO $pdo) { $this->pdo = $pdo; }
}
$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('CREATE TABLE clientes (id INTEGER, nombre TEXT, alias TEXT);
    CREATE TABLE consolidados (id INTEGER, numero TEXT, cliente_id INTEGER);
    CREATE TABLE entradas (id INTEGER, numero TEXT, created_at TEXT, cliente_id INTEGER, consolidado_id INTEGER);
    CREATE TABLE entrada_medidas (id INTEGER, entrada_id INTEGER, etapa TEXT, peso TEXT, medida_peso TEXT, ancho TEXT, altura TEXT, profundidad TEXT, medida_volumen TEXT);
    INSERT INTO clientes VALUES (1, "Cliente A", NULL), (2, "Cliente B", NULL);
    INSERT INTO consolidados VALUES (1, "C1", 1), (2, "C2", 2);
    INSERT INTO entradas VALUES
        (1, "E1", "2026-01-01 00:00:00", 1, 1),
        (2, "E2", "2026-01-02 23:59:59", 1, 1),
        (3, "E3", "2026-01-03 00:00:00", 1, 1),
        (4, "E4", "2026-01-02 12:00:00", 2, 2),
        (5, "E5", "2026-01-02 12:00:00", 1, 2);
    INSERT INTO entrada_medidas VALUES
        (1, 1, "cliente", "0", "libras", "10", "20", "30", "pulgadas"),
        (2, 1, "bodega_usa", "12.5", "kilogramos", "25", "30", "40", "centimetros"),
        (3, 1, "cliente", "2", "libras", NULL, NULL, NULL, "pulgadas");');
$measureModel = new MeasuresReportFixture($db);
$records = $measureModel->measures('consolidado', 1, '2026-01-01', '2026-01-02');
[$measureHeaders, $measureRows, $measureNotes] = $invoke('measuresReport', $records);
verify(count($measureRows) === 11, 'Deben incluirse ambos extremos del rango, las cinco etapas y los registros duplicados.');
verify($measureRows[0] === ['C1', 'Cliente A', 'E1', '2026-01-01 00:00:00', 'Cliente', '0', 'libras', '10', '20', '30', 'pulgadas'], 'Las medidas y sus unidades deben conservarse, incluido el peso cero.');
verify($measureRows[2][4] === 'Bodega USA' && $measureRows[2][5] === '12.5' && $measureRows[2][10] === 'centimetros', 'Cada medida debe aparecer en su etapa y unidad.');
verify($measureRows[3][4] === 'Bodega México entrada' && $measureRows[3][5] === '', 'Una etapa sin medidas debe mostrarse vacía.');
verify($measureRows[6][2] === 'E2' && $measureRows[10][4] === 'Transportadora', 'Las entradas sin registros de medidas deben mostrar todas las etapas.');
verify(count($measureHeaders) === count($measureRows[0]) && strpos(implode(' ', $measureNotes), 'varios registros') !== false, 'El reporte debe describir sus columnas y registros duplicados.');
ob_start();
$invoke('downloadExcel', $measureHeaders, $measureRows, $measureNotes, 'medidas');
$measureXlsx = ob_get_clean();
$measureFile = tempnam(sys_get_temp_dir(), 'medidas_test_');
if( $measureFile === false )
    throw new RuntimeException('No se pudo crear el archivo temporal de prueba.');
try {
    file_put_contents($measureFile, $measureXlsx);
    $zip = new ZipArchive;
    verify($zip->open($measureFile) === true, 'La descarga de medidas debe ser un archivo Excel válido.');
    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    verify(strpos($sheet, 'Bodega USA') !== false && strpos($sheet, '12.5') !== false && strpos($sheet, 'centimetros') !== false, 'El Excel debe conservar las etapas, medidas y unidades.');
} finally {
    unlink($measureFile);
}
$clientRecords = $measureModel->measures('cliente', 1, '2026-01-02', '2026-01-02');
[$unused, $clientRows] = $invoke('measuresReport', $clientRecords);
verify(count($clientRows) === 10 && $clientRows[0][2] === 'E2' && $clientRows[5][2] === 'E5', 'El filtro por cliente debe incluir sus consolidados y excluir otros clientes y fechas.');
try {
    $measureModel->measures('consolidado', 1, '2026-01-03', '2026-01-02');
    verify(false, 'Un rango invertido debe rechazarse también para consolidados.');
} catch (InvalidArgumentException $e) {
    verify(strpos($e->getMessage(), 'fecha inicial') !== false, 'Debe informarse el error del rango.');
}

ob_start();
$invoke('download', 'salidas', ['Rastreo'], [['=FORMULA'], ['  +CMD'], [" \tvalue"], ['01234']], []);
$csv = ob_get_clean();
verify(strpos($csv, "'=FORMULA") !== false && strpos($csv, "'  +CMD") !== false && strpos($csv, "' \tvalue") !== false, 'El CSV debe proteger las celdas que Excel podría interpretar como fórmulas.');
verify(strpos($csv, '01234') !== false, 'El CSV debe preservar los ceros iniciales.');

ob_start();
$invoke('downloadExcel', ['Entrada', 'Rastreo'], [
    ['E1', '00123456789012345678'],
    ['E2', '=FORMULA'],
    ['E3', 'Sin rastreo'],
], ['Consolidado: C1']);
$xlsx = ob_get_clean();
$file = tempnam(sys_get_temp_dir(), 'reporte_test_');
if( $file === false )
    throw new RuntimeException('No se pudo crear el archivo temporal de prueba.');
try {
    file_put_contents($file, $xlsx);
    $zip = new ZipArchive;
    verify($zip->open($file) === true, 'La descarga debe ser un archivo Excel válido.');
    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    $xml = simplexml_load_string($sheet);
    $xml->registerXPathNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
    $cells = $xml->xpath('//x:c[@r="B2" or @r="B3" or @r="B4"]');
    verify(count($cells) === 3 && (string) $cells[0]['t'] === 'inlineStr' && (string) $cells[0]->is->t === '00123456789012345678', 'El rastreo largo y sus ceros iniciales deben conservarse como texto.');
    verify((string) $cells[1]['t'] === 'inlineStr' && (string) $cells[1]->is->t === '=FORMULA', 'Los rastreos no deben interpretarse como fórmulas.');
    verify((string) $cells[2]->is->t === 'Sin rastreo' && strpos($sheet, 'Consolidado: C1') !== false, 'El Excel debe conservar los textos y notas del reporte.');
} finally {
    unlink($file);
}

ob_start();
$invoke('download', 'zona_plus', $headers, $rows, $notes);
$zoneCsv = ob_get_clean();
verify(strpos($zoneCsv, 'E6') !== false && strpos($zoneCsv, 'E2') !== false && strpos($zoneCsv, 'E7') === false && strpos($zoneCsv, 'No aplica') !== false, 'El CSV debe reflejar las mismas reglas de Zona Plus.');

function url($route) { return '/'.$route; }
function is_super_admin() { return $GLOBALS['superAdmin']; }
function view($name, $data) { return $data; }
$superAdmin = true;
class CoverageReportTestTemplate {
    public function fill($name) {}
    public function stop() {}
    public function expand($name) {}
}
$template = new CoverageReportTestTemplate;
$clients = $consolidations = $headers = $rows = $notes = [];
$clientId = $consolidatedId = $from = $to = $stage = $error = '';
$measureStages = ['cliente' => 'Cliente', 'bodega_usa' => 'Bodega USA', 'bodega_mex_entrada' => 'Bodega México entrada', 'bodega_mex_salida' => 'Bodega México salida', 'transportadora' => 'Transportadora'];
$generated = true;
foreach( ['salidas' => 'xlsx', 'zona_plus' => 'csv', 'medidas' => 'xlsx'] as $report => $format ) {
    ob_start();
    require dirname(__DIR__).'/views/coverage-report/index.php';
    $html = ob_get_clean();
    verify(strpos($html, 'formato='.$format) !== false, 'El botón debe descargar el formato correspondiente al reporte.');
    if( $report === 'medidas' )
        verify(strpos($html, 'medidas_desde') !== false && strpos($html, 'medidas_hasta') !== false && strpos($html, 'Consultar medidas') !== false, 'El formulario debe permitir consultar medidas por rango.');
}

$superAdmin = false;
$generated = false;
ob_start();
require dirname(__DIR__).'/views/coverage-report/index.php';
$html = ob_get_clean();
verify(strpos($html, 'Consultar medidas') === false && strpos($html, 'Consultar Zona Plus') === false && strpos($html, 'Consultar salidas') !== false, 'Solo el superadministrador debe ver los reportes restringidos; salidas sigue disponible.');

$connectionClass = new ReflectionClass(\System\Core\Connection::class);
$connection = $connectionClass->newInstanceWithoutConstructor();
$connection->connection = $db;
$instance = $connectionClass->getProperty('instance');
$instance->setAccessible(true);
$instance->setValue(null, $connection);
$_SERVER['REQUEST_METHOD'] = 'GET';
foreach( ['', 'csv', 'xlsx'] as $format ) {
    $_GET = ['reporte' => 'medidas', 'cliente' => '1', 'desde' => '2026-01-01', 'hasta' => '2026-01-02', 'formato' => $format, 'etapa' => 'bodega_usa'];
    ob_start();
    $result = (new \Controllers\CoverageReportController)->index();
    $output = ob_get_clean();
    verify($output === '' && !$result['generated'] && $result['rows'] === [] && $result['error'] === 'No tienes permiso para consultar este reporte.', 'El acceso directo y las descargas de medidas deben rechazarse para otros usuarios.');
}
$superAdmin = true;
$_GET['formato'] = '';
unset($_GET['etapa']);
$result = (new \Controllers\CoverageReportController)->index();
verify($result['generated'] && count($result['rows']) === 16 && $result['error'] === '', 'El superadministrador debe poder generar el reporte de medidas.');

$_GET['etapa'] = 'bodega_usa';
$result = (new \Controllers\CoverageReportController)->index();
verify($result['generated'] && count($result['rows']) === 3 && $result['rows'][0][4] === 'Bodega USA' && $result['rows'][0][5] === '12.5' && $result['rows'][1][5] === '', 'El filtro debe mostrar solo la etapa elegida, incluso para entradas sin medición.');
extract($result);
ob_start();
require dirname(__DIR__).'/views/coverage-report/index.php';
$html = ob_get_clean();
verify(strpos($html, 'value="bodega_usa" selected') !== false && strpos($html, 'etapa=bodega_usa') !== false, 'La etapa elegida debe permanecer seleccionada y acompañar la descarga.');

$_GET['formato'] = 'xlsx';
ob_start();
(new \Controllers\CoverageReportController)->index();
$filteredXlsx = ob_get_clean();
$filteredFile = tempnam(sys_get_temp_dir(), 'etapa_test_');
if( $filteredFile === false )
    throw new RuntimeException('No se pudo crear el archivo temporal de prueba.');
try {
    file_put_contents($filteredFile, $filteredXlsx);
    $zip = new ZipArchive;
    verify($zip->open($filteredFile) === true, 'La descarga filtrada debe ser un archivo Excel válido.');
    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    verify(strpos($sheet, 'Bodega USA') !== false && strpos($sheet, '12.5') !== false && strpos($sheet, 'Bodega México salida') === false, 'El Excel debe incluir solo la etapa seleccionada.');
} finally {
    unlink($filteredFile);
}
$_GET = ['reporte' => 'medidas', 'consolidado' => '1', 'desde' => '2026-01-01', 'hasta' => '2026-01-02', 'etapa' => 'cliente'];
$result = (new \Controllers\CoverageReportController)->index();
verify(count($result['rows']) === 3 && $result['rows'][0][4] === 'Cliente' && $result['rows'][1][5] === '2', 'El filtro por consolidado debe conservar todos los registros de la etapa elegida.');
foreach( ['incorrecta', ['bodega_usa']] as $invalidStage ) {
    $_GET['etapa'] = $invalidStage;
    $result = (new \Controllers\CoverageReportController)->index();
    verify(!$result['generated'] && $result['error'] === 'Selecciona una etapa válida.', 'Una etapa inválida debe rechazarse.');
}

echo "Pruebas de reportes correctas.\n";
