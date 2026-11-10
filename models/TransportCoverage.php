<?php namespace Models;

use System\Core\Model;

class TransportCoverage extends Model
{
    protected $table = 'transportadora_coberturas';

    const DISPLAY_COLUMNS = [
        'cobertura' => 'Cobertura',
        'dias' => 'Días de entrega',
        'colonia' => 'Colonia',
        'ciudad' => 'Ciudad / destino',
        'municipio' => 'Municipio',
        'estado' => 'Estado',
        'sucursal' => 'Sucursal',
        'plaza' => 'Plaza',
        'actualizado_at' => 'Actualizado',
    ];
    const DEFAULT_DISPLAY_COLUMNS = ['cobertura', 'dias', 'colonia', 'ciudad', 'municipio', 'estado', 'actualizado_at'];

    public function displayConfigurations()
    {
        $rows = $this->pdo->query('SELECT transportadora_id, columnas FROM transportadora_coberturas_vista')->fetchAll(\PDO::FETCH_OBJ);
        $result = [];
        foreach( $rows as $row )
        {
            $columns = json_decode($row->columnas, true, 512, JSON_THROW_ON_ERROR);
            $result[$row->transportadora_id] = self::validateDisplayColumns($columns);
        }
        return $result;
    }

    public function saveDisplayColumns($transportId, $columns)
    {
        $columns = self::validateDisplayColumns($columns);
        $stmt = $this->pdo->prepare('INSERT INTO transportadora_coberturas_vista (transportadora_id, columnas) VALUES (?, ?) ON DUPLICATE KEY UPDATE columnas = VALUES(columnas)');
        $stmt->execute([$transportId, json_encode($columns, JSON_THROW_ON_ERROR)]);
    }

    private static function validateDisplayColumns($columns)
    {
        if( !is_array($columns) || !$columns )
            throw new \RuntimeException('Selecciona al menos una columna para mostrar.');
        foreach( $columns as $column )
        {
            if( !is_string($column) || !array_key_exists($column, self::DISPLAY_COLUMNS) )
                throw new \RuntimeException('La selección de columnas no es válida.');
        }
        return array_values(array_intersect(array_keys(self::DISPLAY_COLUMNS), $columns));
    }

    public function import($transportId, callable $reader, $filename, $userId, $mode, $config = null)
    {
        if( !in_array($mode, ['completo', 'parcial'], true) )
            throw new \RuntimeException('Selecciona un tipo de actualización válido.');
        $postals = [];
        if( $mode === 'parcial' )
        {
            foreach( $reader() as $row )
                $postals[$row[0]] = true;
        }
        $this->pdo->beginTransaction();
        try {
            if( $mode === 'completo' )
            {
                $stmt = $this->pdo->prepare('DELETE FROM transportadora_coberturas WHERE transportadora_id = ?');
                $stmt->execute([$transportId]);
            }
            else
            {
                foreach( array_chunk(array_keys($postals), 500) as $chunk )
                {
                    $stmt = $this->pdo->prepare('DELETE FROM transportadora_coberturas WHERE transportadora_id = ? AND postal IN ('.implode(',', array_fill(0, count($chunk), '?')).')');
                    $stmt->execute(array_merge([$transportId], $chunk));
                }
            }

            $batch = [];
            $count = 0;
            foreach( $reader() as $row )
            {
                if( count($row) === 8 )
                    $row[] = '';
                $batch[] = array_merge([$transportId], $row, [DATETIME_NOW]);
                $count++;
                if( count($batch) === 500 )
                {
                    $this->insertBatch($batch);
                    $batch = [];
                }
            }
            if( $batch )
                $this->insertBatch($batch);

            $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM transportadora_coberturas WHERE transportadora_id = ?');
            $stmt->execute([$transportId]);
            $total = (int) $stmt->fetchColumn();
            $stmt = $this->pdo->prepare(
                'INSERT INTO transportadora_coberturas_cargas (transportadora_id, archivo, registros, cargado_por, cargado_at, tipo_carga)
                 VALUES (?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE archivo = VALUES(archivo), registros = VALUES(registros),
                     cargado_por = VALUES(cargado_por), cargado_at = VALUES(cargado_at), tipo_carga = VALUES(tipo_carga)'
            );
            $stmt->execute([$transportId, $filename, $total, $userId, DATETIME_NOW, $mode]);
            if( $config !== null )
            {
                $stmt = $this->pdo->prepare('INSERT INTO transportadora_coberturas_config (transportadora_id, configuracion) VALUES (?, ?) ON DUPLICATE KEY UPDATE configuracion = VALUES(configuracion)');
                $stmt->execute([$transportId, json_encode($config, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
            }
            $this->pdo->commit();
            return $count;
        }
        catch( \Throwable $exception )
        {
            if( $this->pdo->inTransaction() )
                $this->pdo->rollBack();
            throw $exception;
        }
    }

    private function insertBatch(array $batch)
    {
        $placeholders = implode(',', array_fill(0, count($batch), '(?,?,?,?,?,?,?,?,?,?,?)'));
        $values = [];
        foreach( $batch as $row )
            foreach( $row as $value )
                $values[] = $value;
        $stmt = $this->pdo->prepare(
            'INSERT INTO transportadora_coberturas
             (transportadora_id, postal, sucursal, plaza, estado, municipio, ciudad, colonia, cobertura, dias, actualizado_at)
             VALUES '.$placeholders
        );
        $stmt->execute($values);
    }

    public function configurations()
    {
        $rows = $this->pdo->query('SELECT transportadora_id, configuracion FROM transportadora_coberturas_config')->fetchAll(\PDO::FETCH_OBJ);
        $result = [];
        foreach( $rows as $row )
            $result[$row->transportadora_id] = json_decode($row->configuracion, true, 512, JSON_THROW_ON_ERROR);
        return $result;
    }

    public function loads()
    {
        $stmt = $this->pdo->query(
            'SELECT c.*, t.nombre AS transportadora_nombre
             FROM transportadora_coberturas_cargas c
             INNER JOIN transportadoras t ON t.id = c.transportadora_id ORDER BY t.nombre'
        );
        return $stmt->fetchAll(\PDO::FETCH_OBJ);
    }

    public function findByPostal($postal)
    {
        $stmt = $this->pdo->prepare(
            'SELECT t.id AS transportadora_id, t.nombre AS transportadora_nombre, c.postal, c.estado, c.municipio, c.ciudad, c.sucursal, c.plaza,
                    c.colonia, c.cobertura, c.dias, c.actualizado_at
             FROM transportadora_coberturas c
             INNER JOIN transportadoras t ON t.id = c.transportadora_id
             INNER JOIN transportadora_coberturas_cargas l ON l.transportadora_id = c.transportadora_id
             WHERE c.postal = ?
             ORDER BY t.nombre, c.estado, c.municipio, c.ciudad, c.colonia, c.cobertura'
        );
        $stmt->execute([$postal]);
        return $stmt->fetchAll(\PDO::FETCH_OBJ);
    }
}
