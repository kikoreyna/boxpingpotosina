<?php namespace Models;

use System\Core\Model;

class TransportCoverage extends Model
{
    protected $table = 'transportadora_coberturas';

    public function replace($transportId, $file, $filename, $userId)
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('DELETE FROM transportadora_coberturas WHERE transportadora_id = ?');
            $stmt->execute([$transportId]);

            $batch = [];
            $count = 0;
            foreach( \System\Core\PaquetexpressCoverageReader::rows($file) as $row )
            {
                $batch[] = array_merge([$transportId], $row);
                $count++;
                if( count($batch) === 500 )
                {
                    $this->insertBatch($batch);
                    $batch = [];
                }
            }
            if( $batch )
                $this->insertBatch($batch);

            $stmt = $this->pdo->prepare(
                'INSERT INTO transportadora_coberturas_cargas (transportadora_id, archivo, registros, cargado_por, cargado_at)
                 VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE archivo = VALUES(archivo), registros = VALUES(registros),
                     cargado_por = VALUES(cargado_por), cargado_at = VALUES(cargado_at)'
            );
            $stmt->execute([$transportId, $filename, $count, $userId, DATETIME_NOW]);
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
        $placeholders = implode(',', array_fill(0, count($batch), '(?,?,?,?,?,?,?,?,?)'));
        $values = [];
        foreach( $batch as $row )
            foreach( $row as $value )
                $values[] = $value;
        $stmt = $this->pdo->prepare(
            'INSERT INTO transportadora_coberturas
             (transportadora_id, postal, sucursal, plaza, estado, municipio, ciudad, colonia, cobertura)
             VALUES '.$placeholders
        );
        $stmt->execute($values);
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
            'SELECT t.id AS transportadora_id, t.nombre AS transportadora_nombre, c.postal, c.estado, c.municipio, c.ciudad,
                    c.colonia, c.cobertura, l.cargado_at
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
