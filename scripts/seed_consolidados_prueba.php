<?php

$config = require dirname(__DIR__).'/config/database.php';
if( !in_array($config['host'], ['localhost', '127.0.0.1', '::1'], true) || $config['name'] !== 'boxpingpotosina' )
    throw new RuntimeException('Este seeder solo se permite en la base local boxpingpotosina.');

$apply = in_array('--apply', $argv, true);
$check = in_array('--check', $argv, true);
if( !$apply && !$check )
{
    echo "Vista previa: 50 consolidados abiertos y 1000 guías de prueba entre los clientes activos, desde hace un mes hasta hoy.\n";
    echo "Usa --check para probar con rollback o --apply para crear los registros.\n";
    exit;
}
if( $apply && $check )
    throw new RuntimeException('Selecciona --check o --apply, no ambos.');

$pdo = new PDO($config['driver'].':host='.$config['host'].';port='.$config['port'].';dbname='.$config['name'].';charset='.$config['char'],
    $config['user'], $config['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$tables = ['consolidados', 'entradas', 'entrada_remitente', 'entrada_destinatario', 'entrada_medidas', 'entradas_drop_off_stage', 'salidas'];
foreach( $tables as $table )
{
    $stmt = $pdo->prepare('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?');
    $stmt->execute([$config['name'], $table]);
    if( strtoupper((string) $stmt->fetchColumn()) !== 'INNODB' )
        throw new RuntimeException("La tabla {$table} debe usar InnoDB para permitir rollback.");
}
$clients = $pdo->query('SELECT id FROM clientes WHERE deleted_at IS NULL AND id <= 255 ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
$user = $pdo->query("SELECT id FROM usuarios WHERE tipo IN ('administrador', 'superadministrador') AND id <= 127 ORDER BY id LIMIT 1")->fetchColumn();
$transports = $pdo->query('SELECT id FROM transportadoras WHERE id <= 255 ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
$allies = $pdo->query('SELECT a.id, at.transportadora_id FROM aliados_domicilio a INNER JOIN aliados_domicilio_transportadoras at ON at.aliado_domicilio_id = a.id INNER JOIN transportadoras t ON t.id = at.transportadora_id WHERE a.activo = 1 AND t.id <= 255 ORDER BY a.id, t.id')->fetchAll(PDO::FETCH_ASSOC);
$repackers = $pdo->query('SELECT id FROM reempacadores WHERE deleted_at IS NULL AND id <= 255 ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
$codes = $pdo->query('SELECT id FROM codigos_reempacado WHERE deleted_at IS NULL ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
if( !$clients || !$user || !$transports || !$allies || !$repackers || !$codes )
    throw new RuntimeException('Se necesitan clientes activos, usuario administrador, transportadoras, aliados activos con transportadora, reempacadores y códigos de reempacado.');

$prefix = 'PRUEBA-'.strtoupper(bin2hex(random_bytes(4)));
$zone = new DateTimeZone('America/Chicago');
$now = new DateTimeImmutable('now', $zone);
$start = $now->modify('-1 month');
$range = $now->getTimestamp() - $start->getTimestamp();
$stages = ['cliente', 'bodega_usa', 'bodega_mex_entrada', 'bodega_mex_salida', 'transportadora'];
$statuses = ['en espera', 'en ruta', 'arribo', 'entregado', 'investigacion realizada'];
$incidents = (require dirname(__DIR__).'/config/wayouts.php')['incidents'];
$insert = function($table, array $data) use ($pdo) {
    $columns = array_keys($data);
    $stmt = $pdo->prepare('INSERT INTO `'.$table.'` (`'.implode('`,`', $columns).'`) VALUES ('.implode(',', array_fill(0, count($columns), '?')).')');
    $stmt->execute(array_values($data));
    return (int) $pdo->lastInsertId();
};

$pdo->beginTransaction();
try {
    for( $i = 0; $i < 50; $i++ )
    {
        $timestamp = (new DateTimeImmutable('@'.($start->getTimestamp() + (int) floor($range * $i / 49))))->setTimezone($zone)->format('Y-m-d H:i:s');
        $client = (int) $clients[$i % count($clients)];
        $consolidated = $insert('consolidados', [
            'numero' => $prefix.'-C'.str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT),
            'cliente_id' => $client, 'palets' => ($i % 8) + 1, 'cerrado_at' => null,
            'created_at' => $timestamp, 'updated_at' => $timestamp,
        ]);
        for( $j = 0; $j < 20; $j++ )
        {
            $n = $i * 20 + $j;
            $number = $prefix.'-G'.str_pad((string) ($n + 1), 4, '0', STR_PAD_LEFT);
            $progress = $j % 5;
            $entry = $insert('entradas', [
                'numero' => $number, 'observaciones' => null, 'cliente_id' => $client, 'consolidado_id' => $consolidated,
                'en_bodega_usa_by' => $progress >= 1 ? $user : null,
                'en_bodega_mex_by' => $progress >= 2 ? $user : null,
                'reempacador_id' => $progress >= 3 ? $repackers[$n % count($repackers)] : null,
                'codigor_id' => $progress >= 3 ? $codes[$n % count($codes)] : null,
                'reempacado_at' => $progress >= 3 ? $timestamp : null,
                'recibido_at' => $progress >= 4 ? $timestamp : null,
                'creado_by' => $user, 'actualizado_by' => $user, 'created_at' => $timestamp, 'updated_at' => $timestamp,
            ]);
            $common = ['entrada_id' => $entry, 'created_at' => $timestamp, 'updated_at' => $timestamp];
            $insert('entrada_remitente', array_merge($common, [
                'nombre' => 'Remitente '.$number, 'direccion' => 'Dirección de prueba', 'postal' => '78000',
                'ciudad' => 'Laredo', 'estado' => 'Texas', 'pais' => 'Estados Unidos', 'actualizado_by' => $user,
            ]));
            $postals = ['01000', '41300', '78000', '99999'];
            $insert('entrada_destinatario', array_merge($common, [
                'nombre' => 'Destinatario '.$number, 'direccion' => 'Dirección de prueba', 'postal' => $postals[$n % count($postals)],
                'ciudad' => 'Ciudad de prueba', 'estado' => 'Estado de prueba', 'pais' => 'México',
                'verificacion_at' => $j % 4 === 0 ? null : $timestamp, 'actualizado_by' => $user,
            ]));
            for( $stage = 0; $stage <= $progress; $stage++ )
                $insert('entrada_medidas', array_merge($common, [
                    'etapa' => $stages[$stage], 'peso' => 5 + ($n % 20), 'medida_peso' => $n % 2 ? 'libras' : 'kilogramos',
                    'ancho' => 10 + ($n % 10), 'altura' => 15, 'profundidad' => 20,
                    'medida_volumen' => $n % 2 ? 'pulgadas' : 'centimetros', 'actualizado_by' => $user,
                ]));
            if( $progress >= 2 )
                $insert('entradas_drop_off_stage', array_merge($common, [
                    'fecha_carga' => $timestamp, 'fecha_descarga' => $progress >= 3 ? $timestamp : null,
                    'creado_por' => $user, 'actualizado_por' => $user,
                ]));
            if( $j % 5 === 0 )
                continue;
            $cover = ['domicilio', 'ocurre', 'domicilio_aliado'][$n % 3];
            $ally = $allies[$n % count($allies)];
            $insert('salidas', array_merge($common, [
                'rastreo' => $j % 4 === 1 ? null : $prefix.'-R'.str_pad((string) ($n + 1), 4, '0', STR_PAD_LEFT),
                'status' => $statuses[($i + $j) % count($statuses)],
                'incidente' => $j % 3 === 0 ? $incidents[$n % count($incidents)] : null,
                'cobertura' => $cover, 'aliado_domicilio_id' => $cover === 'domicilio_aliado' ? $ally['id'] : null,
                'direccion' => $cover === 'ocurre' ? 'Sucursal de prueba' : null,
                'postal' => $cover === 'ocurre' ? '78000' : null,
                'ciudad' => $cover === 'ocurre' ? 'Ciudad de prueba' : null,
                'estado' => $cover === 'ocurre' ? 'Estado de prueba' : null,
                'pais' => $cover === 'ocurre' ? 'México' : null,
                'transportadora_id' => $cover === 'domicilio_aliado' ? $ally['transportadora_id'] : $transports[$n % count($transports)],
                'actualizado_by' => $user, 'notas' => 'Datos de prueba.',
            ]));
        }
    }
    $stmt = $pdo->prepare('SELECT COUNT(*), COUNT(DISTINCT cliente_id) FROM consolidados WHERE numero LIKE ?');
    $stmt->execute([$prefix.'-C%']);
    [$consolidatedCount, $clientCount] = $stmt->fetch(PDO::FETCH_NUM);
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM entradas WHERE numero LIKE ?');
    $stmt->execute([$prefix.'-G%']);
    $entryCount = (int) $stmt->fetchColumn();
    if( (int) $consolidatedCount !== 50 || $entryCount !== 1000 || (int) $clientCount !== min(50, count($clients)) )
        throw new RuntimeException('La verificación de cantidades o clientes falló.');
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM (SELECT c.id FROM consolidados c LEFT JOIN entradas e ON e.consolidado_id = c.id WHERE c.numero LIKE ? GROUP BY c.id HAVING COUNT(e.id) <> 20) invalid');
    $stmt->execute([$prefix.'-C%']);
    if( (int) $stmt->fetchColumn() !== 0 )
        throw new RuntimeException('Cada consolidado debe tener exactamente 20 guías.');
    if( $check )
        $pdo->rollBack();
    else
        $pdo->commit();
    echo ($check ? 'Prueba revertida' : 'Registros creados').": {$prefix}, 50 consolidados, {$entryCount} guías, {$clientCount} clientes.\n";
    echo 'Fechas: '.$start->format('Y-m-d').' a '.$now->format('Y-m-d').".\n";
}
catch( Throwable $exception )
{
    if( $pdo->inTransaction() )
        $pdo->rollBack();
    throw $exception;
}
