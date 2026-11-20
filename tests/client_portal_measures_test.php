<?php

define('DS', DIRECTORY_SEPARATOR);
require dirname(__DIR__).'/vendor/autoload.php';

function verify($condition, $message)
{
    if( !$condition )
        throw new RuntimeException($message);
}

verify(\Models\Client::portalMeasurePermissionData([]) === [
    'ver_medidas_bodega_usa' => 0,
    'ver_medidas_bodega_mex' => 0,
], 'Las opciones ausentes deben guardar permisos desactivados.');
verify(\Models\Client::portalMeasurePermissionData([
    'ver_medidas_bodega_usa' => '1',
]) === [
    'ver_medidas_bodega_usa' => 1,
    'ver_medidas_bodega_mex' => 0,
], 'Las opciones deben poder habilitarse de forma independiente.');
foreach( [['ver_medidas_bodega_usa' => 'on'], ['ver_medidas_bodega_mex' => ['1']]] as $invalid )
{
    try {
        \Models\Client::portalMeasurePermissionData($invalid);
        verify(false, 'Debe rechazarse un valor de permiso inválido.');
    } catch (InvalidArgumentException $exception) {
        verify(strpos($exception->getMessage(), 'no es válida') !== false, 'El error de permiso inválido debe ser explícito.');
    }
}

class ClientPortalMeasureFixture extends \Models\Measure
{
    public function __construct(PDO $pdo) { $this->pdo = $pdo; }
}
$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('CREATE TABLE entradas (id INTEGER, cliente_id INTEGER);
    CREATE TABLE entrada_medidas (id INTEGER, entrada_id INTEGER, etapa TEXT, peso TEXT, medida_peso TEXT, ancho TEXT, altura TEXT, profundidad TEXT, medida_volumen TEXT, updated_at TEXT);
    INSERT INTO entradas VALUES (10, 7), (11, 8);
    INSERT INTO entrada_medidas VALUES
        (1, 10, "bodega_usa", "10.5", "libras", "12", "8", "6", "pulgadas", "2026-01-02"),
        (2, 10, "bodega_mex_entrada", "5", "kilogramos", NULL, NULL, NULL, NULL, "2026-01-03"),
        (3, 10, "bodega_mex_salida", "4", "kilogramos", NULL, NULL, NULL, NULL, "2026-01-04"),
        (4, 10, "cliente", "99", "libras", NULL, NULL, NULL, NULL, "2026-01-01"),
        (5, 11, "bodega_usa", "100", "libras", NULL, NULL, NULL, NULL, "2026-01-01");');
$model = new ClientPortalMeasureFixture($db);
$usa = $model->forClientPortalEntry(10, 7, ['bodega_usa']);
verify(count($usa) === 1 && $usa[0]->etapa === 'bodega_usa' && $usa[0]->peso === '10.5', 'La consulta de medidas debe respetar las etapas permitidas.');
$mex = $model->forClientPortalEntry(10, 7, ['bodega_mex_entrada', 'bodega_mex_salida']);
verify(count($mex) === 2 && $mex[0]->etapa === 'bodega_mex_entrada' && $mex[1]->etapa === 'bodega_mex_salida', 'El permiso de México debe recuperar sus etapas de entrada y salida.');
verify($model->forClientPortalEntry(10, 8, ['bodega_usa']) === [], 'No se deben revelar medidas de una guía a otro cliente.');
verify($model->forClientPortalEntry(10, 7, []) === [], 'Sin etapas habilitadas no se deben recuperar medidas.');
try {
    $model->forClientPortalEntry(10, 7, ['cliente']);
    verify(false, 'El portal no debe permitir solicitar las etapas del cliente o transportadora.');
} catch (InvalidArgumentException $exception) {
    verify(strpos($exception->getMessage(), 'no es válida') !== false, 'Debe informarse una etapa no permitida.');
}

$migration = file_get_contents(dirname(__DIR__).'/database/client_portal_measures.sql');
verify(strpos($migration, 'ver_medidas_bodega_usa') !== false && strpos($migration, 'ver_medidas_bodega_mex') !== false
    && substr_count($migration, "DEFAULT '0'") === 2, 'La migración debe crear permisos independientes desactivados por defecto.');

echo "Pruebas de permisos y medidas del portal correctas.\n";
