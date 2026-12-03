<?php

define('DS', DIRECTORY_SEPARATOR);
define('DATETIME_NOW', '2026-01-02 12:00:00');
require dirname(__DIR__).'/vendor/autoload.php';

function config($name, $key = null)
{
    $values = require dirname(__DIR__).'/config/'.$name.'.php';
    return $key === null ? $values : $values[$key];
}

function verify($condition, $message)
{
    if( !$condition )
        throw new RuntimeException($message);
}

class QuickScanFixture extends \Models\Entry
{
    public function __construct(PDO $pdo) { $this->pdo = $pdo; }
    protected function lockQuickScan() {}
    protected function unlockQuickScan() {}
    protected function beginQuickScan() { $this->pdo->beginTransaction(); }
    protected function quickScanNumberExists($number)
    {
        $stmt = $this->pdo->prepare('SELECT id FROM entradas WHERE UPPER(numero) = UPPER(?) LIMIT 1');
        $stmt->execute([$number]);
        return $stmt->fetchColumn() !== false;
    }
}

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$connection = (new ReflectionClass(\System\Core\Connection::class))->newInstanceWithoutConstructor();
$connection->connection = $db;
$instance = new ReflectionProperty(\System\Core\Connection::class, 'instance');
$instance->setAccessible(true);
$instance->setValue(null, $connection);
$db->exec('CREATE TABLE clientes (id INTEGER PRIMARY KEY, captura_rapida INTEGER, deleted_at TEXT);
    CREATE TABLE consolidados (id INTEGER PRIMARY KEY, cliente_id INTEGER, cerrado_at TEXT);
    CREATE TABLE entradas (id INTEGER PRIMARY KEY, numero TEXT, observaciones TEXT, alias_cliente_numero INTEGER,
        cliente_id INTEGER, consolidado_id INTEGER, en_bodega_usa_by INTEGER, en_bodega_mex_by INTEGER,
        creado_by INTEGER, actualizado_by INTEGER, created_at TEXT, updated_at TEXT);
    CREATE TABLE entrada_remitente (id INTEGER PRIMARY KEY, entrada_id INTEGER, actualizado_by INTEGER, created_at TEXT, updated_at TEXT);
    CREATE TABLE entrada_destinatario (id INTEGER PRIMARY KEY, entrada_id INTEGER, actualizado_by INTEGER, created_at TEXT, updated_at TEXT);
    CREATE TABLE entrada_medidas (id INTEGER PRIMARY KEY, entrada_id INTEGER, actualizado_by INTEGER, etapa TEXT, peso TEXT,
        medida_peso TEXT, ancho TEXT, altura TEXT, profundidad TEXT, medida_volumen TEXT, created_at TEXT, updated_at TEXT);
    CREATE TABLE bitacora (accion TEXT, tabla TEXT, registro_id INTEGER, detalle TEXT, cambios TEXT, usuario_id INTEGER,
        usuario_nombre TEXT, usuario_tipo TEXT, ip TEXT, created_at TEXT);
    INSERT INTO clientes VALUES (1, 1, NULL), (2, 0, NULL);
    INSERT INTO consolidados VALUES (1, 1, NULL), (2, 2, NULL), (3, 1, "2026-01-01");
    INSERT INTO entradas (id, numero, cliente_id) VALUES (10, "EXISTENTE", 2);');

verify(\Models\Client::quickScanPermissionData([]) === ['captura_rapida' => 0], 'La captura rápida debe iniciar desactivada.');
verify(\Models\Client::quickScanPermissionData(['captura_rapida' => '1']) === ['captura_rapida' => 1], 'Debe poder habilitarse por cliente.');
try {
    \Models\Client::quickScanPermissionData(['captura_rapida' => 'otro']);
    verify(false, 'Debe rechazarse un permiso inválido.');
} catch (InvalidArgumentException $exception) {}

$model = new QuickScanFixture($db);
$user = ['id' => 7, 'name' => 'Operador', 'type' => 'bodega_usa'];
$id = $model->storeQuickScan('1', ' caja-123 ', 'Caja dañada', $user);
$entry = $db->query("SELECT * FROM entradas WHERE id = $id")->fetch(PDO::FETCH_ASSOC);
verify($entry['numero'] === 'caja-123' && (int) $entry['cliente_id'] === 1 && (int) $entry['consolidado_id'] === 1, 'Debe guardar número, cliente y consolidado.');
verify((int) $entry['en_bodega_usa_by'] === 7 && $entry['en_bodega_mex_by'] === null, 'Debe registrar la bodega del usuario.');
$observations = json_decode($entry['observaciones'], true);
verify($observations[0]['observacion'] === 'Caja dañada' && $observations[0]['usuario'] === 7, 'Debe guardar la observación con el formato existente.');
verify((int) $db->query("SELECT COUNT(*) FROM entrada_remitente WHERE entrada_id = $id")->fetchColumn() === 1, 'Debe crear el remitente vacío.');
verify((int) $db->query("SELECT COUNT(*) FROM entrada_destinatario WHERE entrada_id = $id")->fetchColumn() === 1, 'Debe crear el destinatario vacío.');
verify((int) $db->query("SELECT COUNT(*) FROM entrada_medidas WHERE entrada_id = $id AND peso IS NULL")->fetchColumn() === count(config('stages')), 'Debe crear las etapas sin peso.');

$user['type'] = 'bodega_mex';
$mexId = $model->storeQuickScan('1', 'otra', '', $user);
$mex = $db->query("SELECT * FROM entradas WHERE id = $mexId")->fetch(PDO::FETCH_ASSOC);
verify((int) $mex['en_bodega_mex_by'] === 7 && $mex['observaciones'] === null, 'Debe registrar México y permitir observación vacía.');

foreach( [['1', 'existente'], ['1', 'CAJA-123'], ['2', 'nuevo'], ['3', 'nuevo'], ['1', '   ']] as [$consolidated, $number] )
{
    try {
        $model->storeQuickScan($consolidated, $number, '', $user);
        verify(false, 'Debe rechazarse el escaneo duplicado o inválido.');
    } catch (InvalidArgumentException $exception) {}
}
verify((int) $db->query('SELECT COUNT(*) FROM entradas')->fetchColumn() === 3, 'Los escaneos rechazados no deben crear entradas.');

$db->exec("CREATE TRIGGER fail_measure BEFORE INSERT ON entrada_medidas BEGIN SELECT RAISE(ABORT, 'fallo de prueba'); END");
try {
    $model->storeQuickScan('1', 'fallo', '', $user);
    verify(false, 'Debe informarse un fallo al crear las medidas.');
} catch (PDOException $exception) {}
verify((int) $db->query("SELECT COUNT(*) FROM entradas WHERE numero = 'fallo'")->fetchColumn() === 0, 'Un fallo auxiliar debe revertir la entrada.');

echo "Pruebas de escaneo rápido correctas.\n";
