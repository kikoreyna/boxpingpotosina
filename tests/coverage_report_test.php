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
$db->exec('ALTER TABLE entradas ADD COLUMN bodega_mex_id INTEGER;
    ALTER TABLE entradas ADD COLUMN en_bodega_mex_by INTEGER;
    ALTER TABLE entradas ADD COLUMN recibido_at TEXT;
    CREATE TABLE bodegas_mex (id INTEGER, nombre TEXT, deleted_at TEXT);
    INSERT INTO bodegas_mex VALUES (1, "Bodega Centro", NULL), (2, "Bodega Norte", NULL), (3, "Bodega Baja", "2026-01-01");
    UPDATE entradas SET bodega_mex_id = 1, en_bodega_mex_by = 11, recibido_at = "2026-01-02 23:59:59" WHERE id = 1;
    UPDATE entradas SET bodega_mex_id = 2, en_bodega_mex_by = 12, recibido_at = "2026-01-02 00:00:00" WHERE id = 2;
    UPDATE entradas SET bodega_mex_id = 1, en_bodega_mex_by = 11, recibido_at = "2026-01-03 00:00:00" WHERE id = 3;
    UPDATE entradas SET bodega_mex_id = 1, en_bodega_mex_by = 11, recibido_at = "2026-01-02 12:00:00" WHERE id = 4;
    UPDATE entradas SET bodega_mex_id = 1, recibido_at = "2026-01-02 12:00:00" WHERE id = 5;');
$measureModel = new MeasuresReportFixture($db);
$warehouseEntries = $measureModel->mexWarehouseEntries(1, '2026-01-02', '2026-01-02');
verify(count($warehouseEntries) === 2 && $warehouseEntries[0]->entrada === 'E4' && $warehouseEntries[1]->entrada === 'E1', 'El reporte MEX debe incluir los extremos del día, filtrar por bodega y excluir guías no recibidas en MEX.');
verify($warehouseEntries[0]->bodega === 'Bodega Centro' && $warehouseEntries[0]->cliente === 'Cliente B', 'El reporte debe identificar la bodega y conservar datos de la guía sin limitarse a cliente o consolidado.');
$clientWarehouseEntries = $measureModel->mexWarehouseEntries(1, '2026-01-02', '2026-01-02', 1);
verify(count($clientWarehouseEntries) === 1 && $clientWarehouseEntries[0]->entrada === 'E1', 'El filtro opcional de cliente debe limitar las guías de la bodega seleccionada.');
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
$clients = [(object) ['id' => 1, 'nombre' => 'Cliente A', 'alias' => null], (object) ['id' => 2, 'nombre' => 'Cliente B', 'alias' => null]];
$consolidations = $headers = $rows = $notes = [];
$depots = [(object) ['id' => 1, 'nombre' => 'Bodega Centro']];
$clientId = $consolidatedId = $from = $to = $stage = $error = '';
$depotId = '1';
$measureStages = ['cliente' => 'Cliente', 'bodega_usa' => 'Bodega USA', 'bodega_mex_entrada' => 'Bodega México entrada', 'bodega_mex_salida' => 'Bodega México salida', 'transportadora' => 'Transportadora'];
$generated = true;
foreach( ['salidas' => 'xlsx', 'zona_plus' => 'csv', 'medidas' => 'xlsx', 'observaciones' => 'xlsx', 'entradas_mex' => 'xlsx'] as $report => $format ) {
    $clientId = $report === 'entradas_mex' ? '1' : '';
    ob_start();
    require dirname(__DIR__).'/views/coverage-report/index.php';
    $html = ob_get_clean();
    verify(strpos($html, 'formato='.$format) !== false, 'El botón debe descargar el formato correspondiente al reporte.');
    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="UTF-8">'.$html);
    $xpath = new DOMXPath($document);
    $tabId = $report === 'zona_plus' ? 'zona' : ($report === 'entradas_mex' ? 'entradas-mex' : $report);
    verify($xpath->query('//*[@id="tab-'.$tabId.'" and contains(concat(" ", normalize-space(@class), " "), " active ") and @aria-selected="true"]')->length === 1
        && $xpath->query('//*[@id="filtros-'.$tabId.'" and contains(concat(" ", normalize-space(@class), " "), " active ")]')->length === 1,
        'El reporte consultado debe mantener su pestaña y filtros activos.');
    verify($xpath->query('//*[@data-target="#report-filters" and @aria-controls="report-filters"]')->length === 1, 'Debe poder ocultarse el panel de filtros.');
    if( $report === 'medidas' )
        verify(strpos($html, 'medidas_desde') !== false && strpos($html, 'medidas_hasta') !== false && strpos($html, 'Consultar medidas') !== false, 'El formulario debe permitir consultar medidas por rango.');
    if( $report === 'entradas_mex' )
        verify(strpos($html, 'entradas_mex_bodega') !== false && strpos($html, 'entradas_mex_cliente') !== false && strpos($html, 'Todos los clientes') !== false
            && strpos($html, 'value="1" selected') !== false && strpos($html, 'entradas_mex_desde') !== false && strpos($html, 'entradas_mex_hasta') !== false
            && strpos($html, 'bodega=1') !== false && strpos($html, 'cliente=1') !== false, 'El formulario y la descarga deben conservar bodega, cliente y rango de fechas.');
}

$superAdmin = false;
$generated = false;
$clientId = '';
ob_start();
require dirname(__DIR__).'/views/coverage-report/index.php';
$html = ob_get_clean();
verify(strpos($html, 'Consultar medidas') === false && strpos($html, 'Consultar Zona Plus') === false && strpos($html, 'Consultar salidas') !== false, 'Solo el superadministrador debe ver los reportes restringidos; salidas sigue disponible.');
verify(strpos($html, 'id="tab-medidas"') === false && strpos($html, 'id="tab-zona"') === false && strpos($html, 'id="tab-salidas"') !== false, 'Las pestañas restringidas deben ocultarse a otros usuarios.');
verify(strpos($html, 'id="tab-observaciones"') !== false && strpos($html, 'Consultar observaciones') !== false, 'Los usuarios de reportes deben ver el formulario de observaciones.');

$connectionClass = new ReflectionClass(\System\Core\Connection::class);
$connection = $connectionClass->newInstanceWithoutConstructor();
$connection->connection = $db;
$instance = $connectionClass->getProperty('instance');
$instance->setAccessible(true);
$instance->setValue(null, $connection);
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET = ['reporte' => 'entradas_mex', 'bodega' => '1', 'desde' => '2026-01-02', 'hasta' => '2026-01-02'];
$result = (new \Controllers\CoverageReportController)->index();
verify($result['generated'] && $result['error'] === '' && count($result['rows']) === 2 && $result['rows'][0][2] === 'E4', 'El reporte debe consultarse por recepción, bodega y rango indicado.');
$_GET['cliente'] = '1';
$result = (new \Controllers\CoverageReportController)->index();
verify($result['generated'] && count($result['rows']) === 1 && $result['rows'][0][2] === 'E1' && in_array('Cliente: Cliente A', $result['notes'], true), 'El filtro opcional de cliente debe aplicarse y mostrarse en el resultado.');
foreach( [
    ['reporte' => 'entradas_mex', 'bodega' => '3', 'desde' => '2026-01-02', 'hasta' => '2026-01-02'],
    ['reporte' => 'entradas_mex', 'bodega' => '1', 'cliente' => '999', 'desde' => '2026-01-02', 'hasta' => '2026-01-02'],
    ['reporte' => 'entradas_mex', 'bodega' => '1', 'desde' => '2026-01-03', 'hasta' => '2026-01-02'],
] as $invalidMexReport ) {
    $_GET = $invalidMexReport;
    $result = (new \Controllers\CoverageReportController)->index();
    verify(!$result['generated'] && $result['error'] !== '', 'El reporte MEX debe rechazar bodegas no disponibles y rangos inválidos.');
}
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
extract($result);
ob_start();
require dirname(__DIR__).'/views/coverage-report/index.php';
$html = ob_get_clean();
verify(strpos($html, 'id="tab-medidas" data-toggle="tab"') !== false
    && strpos($html, 'class="tab-pane active" id="filtros-medidas"') !== false
    && strpos($html, 'Selecciona una etapa válida.') !== false, 'Tras un error deben permanecer visibles los filtros del reporte solicitado.');

$db->exec('ALTER TABLE entradas ADD COLUMN observaciones TEXT');
$saveObservation = $db->prepare('UPDATE entradas SET observaciones = ? WHERE id = ?');
$saveObservation->execute([json_encode([
    ['observacion' => "Caja dañada\nrevisar", 'nombre' => 'Operador', 'creado_at' => '2026-02-01 10:00:00'],
    ['observacion' => '=nota', 'nombre' => 'Otro', 'creado_at' => '2026-02-02 11:00:00'],
]), 1]);
$saveObservation->execute([json_encode([['observacion' => 'Posterior', 'nombre' => 'Operador', 'creado_at' => '2026-01-03 10:00:00']]), 3]);
$saveObservation->execute([json_encode([['observacion' => 'Otro cliente', 'nombre' => 'Operador', 'creado_at' => '2026-01-02 10:00:00']]), 4]);
$saveObservation->execute([json_encode([['observacion' => 'Otro consolidado', 'nombre' => 'Operador', 'creado_at' => '2026-01-02 10:00:00']]), 5]);
$superAdmin = false;
$_GET = ['reporte' => 'observaciones', 'cliente' => '1'];
$result = (new \Controllers\CoverageReportController)->index();
verify($result['generated'] && count($result['rows']) === 4 && $result['rows'][0] === ['C1', 'Cliente A', 'E1', '2026-01-01 00:00:00', '2026-02-01 10:00:00', 'Operador', "Caja dañada\nrevisar"], 'Sin rango deben mostrarse todas las observaciones del cliente con sus datos.');
$_GET = ['reporte' => 'observaciones', 'consolidado' => '1', 'desde' => '2026-01-01', 'hasta' => '2026-01-02'];
$result = (new \Controllers\CoverageReportController)->index();
verify($result['generated'] && count($result['rows']) === 2 && $result['rows'][1][6] === '=nota', 'El rango de entrada debe filtrar el consolidado e incluir todas las observaciones correspondientes.');
verify(strpos(implode(' ', $result['notes']), 'ambos días incluidos') !== false, 'El reporte debe describir el rango aplicado.');
extract($result);
ob_start();
require dirname(__DIR__).'/views/coverage-report/index.php';
$html = ob_get_clean();
verify(strpos($html, 'class="tab-pane active" id="filtros-observaciones"') !== false && strpos($html, 'formato=xlsx') !== false && strpos($html, 'Caja dañada') !== false, 'La vista debe mostrar los resultados y su descarga Excel.');
verify(strpos($html, 'white-space: pre-wrap;') !== false && strpos($html, "Caja dañada\nrevisar") !== false, 'La vista debe conservar los saltos de línea de las observaciones.');
$_GET['formato'] = 'xlsx';
ob_start();
(new \Controllers\CoverageReportController)->index();
$observationsXlsx = ob_get_clean();
$observationFile = tempnam(sys_get_temp_dir(), 'observaciones_test_');
if( $observationFile === false )
    throw new RuntimeException('No se pudo crear el archivo temporal de prueba.');
try {
    file_put_contents($observationFile, $observationsXlsx);
    $zip = new ZipArchive;
    verify($zip->open($observationFile) === true, 'La descarga de observaciones debe ser un Excel válido.');
    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    verify(strpos($sheet, 'Caja dañada') !== false && strpos($sheet, '=nota') !== false && strpos($sheet, '<f>') === false && strpos($sheet, 'Posterior') === false, 'El Excel debe conservar el texto, evitar fórmulas y respetar el rango.');
} finally {
    unlink($observationFile);
}
unset($_GET['formato']);
$_GET['hasta'] = '';
$result = (new \Controllers\CoverageReportController)->index();
verify(!$result['generated'] && $result['error'] !== '', 'Un rango parcial debe rechazarse.');
$_GET['hasta'] = '2025-12-31';
$result = (new \Controllers\CoverageReportController)->index();
verify(!$result['generated'] && $result['error'] !== '', 'Un rango invertido debe rechazarse.');
$_GET['cliente'] = '1';
$result = (new \Controllers\CoverageReportController)->index();
verify(!$result['generated'] && strpos($result['error'], 'no ambos') !== false, 'No se deben aceptar cliente y consolidado al mismo tiempo.');
$saveObservation->execute(['{invalid', 2]);
$_GET = ['reporte' => 'observaciones', 'consolidado' => '1'];
$result = (new \Controllers\CoverageReportController)->index();
verify($result['generated'] && count($result['rows']) === 3 && strpos(implode(' ', $result['notes']), '1 entradas con observaciones') !== false, 'Los datos ilegibles deben señalarse sin ocultar las observaciones válidas.');

$db->exec('CREATE TABLE entrada_destinatario (id INTEGER, entrada_id INTEGER, nombre TEXT, telefono TEXT, direccion TEXT, postal TEXT, referencias TEXT, ciudad TEXT, estado TEXT, pais TEXT, verificacion_at TEXT);
    CREATE TABLE salidas (id INTEGER, entrada_id INTEGER, rastreo TEXT, cobertura TEXT, direccion TEXT, postal TEXT, ciudad TEXT, estado TEXT, pais TEXT, transportadora_id INTEGER, aliado_domicilio_id INTEGER);
    CREATE TABLE transportadoras (id INTEGER, nombre TEXT);
    CREATE TABLE aliados_domicilio (id INTEGER, nombre TEXT, direccion TEXT, postal TEXT, ciudad TEXT, estado TEXT, pais TEXT);
    INSERT INTO entrada_destinatario VALUES
        (1, 1, "Anterior", "", "", "", "", "", "", "", NULL),
        (2, 1, "Destinatario", "555", "Calle 1", "00123", "Puerta azul", "Ciudad", "Estado", "México", "2026-01-03 10:00:00"),
        (3, 2, "Sin verificar", "", "", "", "", "", "", "", NULL);
    INSERT INTO transportadoras VALUES (1, "Paquetería");
    INSERT INTO aliados_domicilio VALUES (1, "Aliado", "Calle aliado", "00555", "Ciudad", "Estado", "México");
    INSERT INTO salidas VALUES
        (1, 1, "00123", "ocurre", "Sucursal", "00444", "Ciudad", "Estado", "México", 1, NULL),
        (2, 1, "00456", "domicilio_aliado", NULL, NULL, NULL, NULL, NULL, 1, 1);
    INSERT INTO entrada_medidas VALUES
        (4, 2, "bodega_usa", NULL, NULL, "10", NULL, "30", "pulgadas"),
        (5, 2, "bodega_mex_entrada", "0", "kilogramos", NULL, "20", NULL, "centimetros");');

$superAdmin = true;
$_GET = ['reporte' => 'complementario', 'consolidado' => '1', 'desde' => '2026-01-01', 'hasta' => '2026-01-02',
    'prioridad_peso' => ['bodega_mex_entrada', 'bodega_usa', 'cliente', '', ''],
    'prioridad_dimensiones' => ['bodega_usa', 'bodega_mex_entrada', 'cliente', '', '']];
$result = (new \Controllers\CoverageReportController)->index();
verify($result['generated'] && count($result['rows']) === 2, 'El reporte complementario debe incluir una fila por entrada dentro del rango.');
$first = array_combine($result['headers'], $result['rows'][0]);
$second = array_combine($result['headers'], $result['rows'][1]);
verify($first['Peso'] === '12.5' && $first['Ancho'] === '25' && $first['Etapas utilizadas'] === 'Bodega USA: peso, ancho, altura, profundidad', 'La misma etapa debe agrupar todos los datos que aporta.');
verify($second['Peso'] === '0' && $second['Ancho'] === '10' && $second['Altura'] === '20' && $second['Etapas utilizadas'] === "Bodega México entrada: peso, altura\nBodega USA: ancho, profundidad", 'Las etapas distintas deben agrupar sus datos, incluido el peso cero.');
verify(!in_array('Etapa de peso', $result['headers'], true) && !in_array('Etapa de ancho', $result['headers'], true), 'No deben mostrarse columnas de etapa por dato.');
verify(!array_filter($result['headers'], function($header) { return strpos($header, 'Unidad') !== false; })
    && count($result['headers']) === count($result['rows'][0]), 'El reporte complementario no debe mostrar columnas de unidades.');
verify($first['Destinatario'] === 'Destinatario' && $first['CP destinatario'] === '00123' && $first['Verificación destinatario'] === 'Verificado' && $second['Verificación destinatario'] === 'No verificado', 'Debe mostrarse el destinatario más reciente y su verificación.');
verify(strpos($first['Dirección ocurre o aliado'], 'Sucursal, 00444') !== false && strpos($first['Dirección ocurre o aliado'], 'Aliado, Calle aliado') !== false && strpos($first['Transportadora'], "1. Paquetería\n2. Paquetería") !== false, 'Todas las salidas y sus transportadoras deben conservarse en orden.');
verify(strpos(implode(' ', $result['notes']), 'duplicados') !== false && strpos(implode(' ', $result['notes']), 'varias salidas') !== false && $second['Cobertura de salida'] === 'Sin salida', 'Deben advertirse los duplicados y las salidas múltiples e incluir entradas sin salida.');
verify(strpos(implode(' ', $result['notes']), '2026-01-01 a 2026-01-02') !== false, 'El rango opcional debe reflejarse cuando se utiliza.');
extract($result);
ob_start();
require dirname(__DIR__).'/views/coverage-report/index.php';
$html = ob_get_clean();
verify(strpos($html, 'id="filtros-complementario"') !== false && strpos($html, 'prioridad_peso%5B0%5D=bodega_mex_entrada') !== false && strpos($html, 'prioridad_dimensiones%5B0%5D=bodega_usa') !== false, 'La vista y la descarga deben conservar ambas prioridades.');
verify(strpos($html, '<th>Unidad de peso</th>') === false && strpos($html, '<th>Unidad de ancho</th>') === false, 'La tabla no debe mostrar las columnas de unidades.');
$_GET['formato'] = 'xlsx';
ob_start();
(new \Controllers\CoverageReportController)->index();
$complementaryXlsx = ob_get_clean();
$complementaryFile = tempnam(sys_get_temp_dir(), 'complementario_test_');
if( $complementaryFile === false ) throw new RuntimeException('No se pudo crear el archivo temporal de prueba.');
try {
    file_put_contents($complementaryFile, $complementaryXlsx);
    $zip = new ZipArchive;
    verify($zip->open($complementaryFile) === true, 'La descarga complementaria debe ser un Excel válido.');
    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    verify(strpos($sheet, 'Sucursal') !== false && strpos($sheet, '00123') !== false && strpos($sheet, 'Bodega México entrada') !== false && strpos($sheet, '>E3<') === false, 'El Excel debe conservar datos de destino, etapas y filtros.');
    verify(strpos($sheet, 'Unidad de peso') === false && strpos($sheet, 'Unidad de ancho') === false && strpos($sheet, '>kilogramos<') === false && strpos($sheet, '>pulgadas<') === false, 'El Excel complementario no debe incluir columnas ni valores de unidades.');
    verify(strpos($sheet, 'Etapas utilizadas') !== false && strpos($sheet, 'Bodega USA: peso, ancho, altura, profundidad') !== false && strpos($sheet, 'Etapa de peso') === false, 'El Excel debe agrupar las etapas y sus datos en una sola columna.');
} finally {
    unlink($complementaryFile);
}
unset($_GET['formato']);
$db->exec('INSERT INTO entrada_medidas VALUES (6, 3, "cliente", "7", "libras", NULL, NULL, NULL, "pulgadas")');
$rangeQuery = $_GET;
unset($_GET['desde'], $_GET['hasta']);
$result = (new \Controllers\CoverageReportController)->index();
verify($result['generated'] && count($result['rows']) === 3 && $result['rows'][2][2] === 'E3' && $result['rows'][2][4] === '7', 'Sin fechas deben incluirse todas las entradas y medidas del consolidado.');
verify(strpos(implode(' ', $result['notes']), 'Fecha de creación de entrada:') === false, 'No debe mostrarse un rango inexistente.');
extract($result);
ob_start();
require dirname(__DIR__).'/views/coverage-report/index.php';
$html = ob_get_clean();
$document = new DOMDocument;
@$document->loadHTML('<?xml encoding="UTF-8">'.$html);
$xpath = new DOMXPath($document);
verify($xpath->query('//*[@id="complementario_desde" and @required]')->length === 0 && $xpath->query('//*[@id="complementario_hasta" and @required]')->length === 0, 'Las fechas no deben ser obligatorias inicialmente para consultar por consolidado.');
verify(strpos($html, 'opcional por consolidado') !== false && strpos($html, 'prioridad_peso%5B0%5D=bodega_mex_entrada') !== false, 'La vista debe explicar el rango opcional y conservar prioridades en la descarga.');
$_GET['formato'] = 'xlsx';
ob_start();
(new \Controllers\CoverageReportController)->index();
$allXlsx = ob_get_clean();
$allFile = tempnam(sys_get_temp_dir(), 'consolidado_sin_fecha_');
if( $allFile === false ) throw new RuntimeException('No se pudo crear el archivo temporal de prueba.');
try {
    file_put_contents($allFile, $allXlsx);
    $zip = new ZipArchive;
    verify($zip->open($allFile) === true, 'La descarga sin fechas debe ser un Excel válido.');
    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    verify(strpos($sheet, '>E3<') !== false && strpos($sheet, '>7<') !== false, 'El Excel sin fechas debe incluir todas las entradas y sus medidas.');
} finally {
    unlink($allFile);
}
unset($_GET['formato']);
$_GET['desde'] = '2026-01-01';
$result = (new \Controllers\CoverageReportController)->index();
verify(!$result['generated'] && $result['error'] !== '', 'Un rango parcial por consolidado debe rechazarse.');
$_GET['hasta'] = '2025-12-31';
$result = (new \Controllers\CoverageReportController)->index();
verify(!$result['generated'] && strpos($result['error'], 'fecha inicial') !== false, 'Un rango invertido por consolidado debe rechazarse.');
$_GET = $rangeQuery;
unset($_GET['consolidado'], $_GET['desde'], $_GET['hasta']);
$_GET['cliente'] = '1';
$result = (new \Controllers\CoverageReportController)->index();
verify(!$result['generated'] && $result['error'] !== '', 'El rango debe seguir siendo obligatorio por cliente.');
$_GET = $rangeQuery;
$_GET['prioridad_peso'] = ['cliente', 'cliente'];
$result = (new \Controllers\CoverageReportController)->index();
verify(!$result['generated'] && strpos($result['error'], 'sin repetir') !== false, 'Las prioridades duplicadas deben rechazarse.');
$_GET['prioridad_peso'] = [['cliente']];
$result = (new \Controllers\CoverageReportController)->index();
verify(!$result['generated'] && $result['error'] !== '', 'Las prioridades inválidas deben rechazarse.');
$_GET['prioridad_peso'] = ['', ''];
$result = (new \Controllers\CoverageReportController)->index();
verify(!$result['generated'] && $result['error'] !== '', 'Debe seleccionarse al menos una etapa para cada grupo.');
$_GET['prioridad_peso'] = ['cliente'];
$_GET['prioridad_dimensiones'] = ['cliente'];
$result = (new \Controllers\CoverageReportController)->index();
$excluded = array_combine($result['headers'], $result['rows'][0]);
verify($excluded['Peso'] === '2' && $excluded['Ancho'] === '', 'No deben usarse etapas excluidas ni datos de registros anteriores de la misma etapa.');
$_GET['cliente'] = '1';
$result = (new \Controllers\CoverageReportController)->index();
verify(!$result['generated'] && strpos($result['error'], 'no ambos') !== false, 'No se deben combinar cliente y consolidado.');
unset($_GET['consolidado']);
$_GET['desde'] = '2026-01-02';
$_GET['hasta'] = '2026-01-02';
$result = (new \Controllers\CoverageReportController)->index();
verify($result['generated'] && count($result['rows']) === 2 && $result['rows'][0][2] === 'E2' && $result['rows'][1][2] === 'E5', 'El filtro por cliente debe respetar el rango y todos sus consolidados.');
$missing = array_combine($result['headers'], $result['rows'][1]);
verify($missing['Verificación destinatario'] === 'Sin destinatario' && $missing['Peso'] === '' && $missing['Cobertura de salida'] === 'Sin salida', 'Los datos ausentes deben mostrarse sin inventar valores.');
$_GET['desde'] = '2026-01-01';
$_GET['hasta'] = '2026-01-01';
$result = (new \Controllers\CoverageReportController)->index();
$latest = array_combine($result['headers'], $result['rows'][0]);
verify($latest['Peso'] === '2' && $latest['Etapas utilizadas'] === 'Cliente: peso', 'En una etapa duplicada debe usarse el registro de ID más reciente.');
$_GET['desde'] = '2026-01-03';
$result = (new \Controllers\CoverageReportController)->index();
verify(!$result['generated'] && strpos($result['error'], 'fecha inicial') !== false, 'El rango invertido debe rechazarse.');
function session_get($key, $field = null) { return $GLOBALS['reportRole']; }
$_GET['desde'] = '2026-01-01';
foreach( ['administrador', 'documentador', 'superadministrador'] as $reportRole ) {
    $superAdmin = $reportRole === 'superadministrador';
    \Layers\CoverageReportLayer::run('index');
    unset($_GET['formato']);
    $result = (new \Controllers\CoverageReportController)->index();
    verify($result['generated'] && $result['error'] === '' && count($result['rows']) === 1, 'Los roles autorizados deben poder consultar el reporte complementario.');
    extract($result);
    ob_start();
    require dirname(__DIR__).'/views/coverage-report/index.php';
    $html = ob_get_clean();
    verify(strpos($html, 'id="tab-complementario"') !== false && strpos($html, 'class="tab-pane active" id="filtros-complementario"') !== false, 'El reporte debe ser visible y permanecer activo para los roles autorizados.');
    if( !$superAdmin )
        verify(strpos($html, 'id="tab-medidas"') === false && strpos($html, 'id="tab-zona"') === false, 'Los demás reportes restringidos deben permanecer ocultos.');
    foreach( ['csv', 'xlsx'] as $format ) {
        $_GET['formato'] = $format;
        ob_start();
        (new \Controllers\CoverageReportController)->index();
        $output = ob_get_clean();
        verify($format === 'xlsx' ? substr($output, 0, 2) === 'PK' : strpos($output, 'E1') !== false, 'Los roles autorizados deben poder descargar el reporte.');
    }
}
foreach( ['cliente', 'bodega_usa', 'bodega_mex'] as $reportRole )
    verify(!\Layers\CoverageReportLayer::only(['administrador', 'documentador']), 'Los demás roles no deben tener acceso al módulo de reportes.');

echo "Pruebas de reportes correctas.\n";
