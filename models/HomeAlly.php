<?php namespace Models;

use System\Core\Model;

class HomeAlly extends Model
{
    protected $table = 'aliados_domicilio';
    protected $timestamps = true;

    public function allWithTransports($activeOnly = false, $includeInactiveId = null)
    {
        $where = '';
        if( $activeOnly )
        {
            $where = 'WHERE a.activo = 1';
            if( !is_null($includeInactiveId) )
                $where = 'WHERE (a.activo = 1 OR a.id = '.(int) $includeInactiveId.')';
        }

        $query = "SELECT a.*,
                    GROUP_CONCAT(DISTINCT t.nombre ORDER BY t.nombre SEPARATOR ', ') AS transportadoras_nombres,
                    GROUP_CONCAT(DISTINCT hat.transportadora_id ORDER BY hat.transportadora_id) AS transportadora_ids
                  FROM aliados_domicilio AS a
                  LEFT JOIN aliados_domicilio_transportadoras AS hat ON a.id = hat.aliado_domicilio_id
                  LEFT JOIN transportadoras AS t ON hat.transportadora_id = t.id
                  {$where}
                  GROUP BY a.id
                  ORDER BY a.nombre ASC";

        return $this->raw($query, true);
    }

    public function withTransports($id)
    {
        $stmt = $this->pdo->prepare(
            'SELECT transportadora_id FROM aliados_domicilio_transportadoras WHERE aliado_domicilio_id = :id'
        );
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();

        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    public function saveWithTransports(array $data, array $transportIds, $id = null)
    {
        $this->pdo->beginTransaction();
        try {
            if( is_null($id) )
            {
                $data['created_at'] = DATETIME_NOW;
                $data['updated_at'] = DATETIME_NOW;
                $stmt = $this->pdo->prepare(
                    'INSERT INTO aliados_domicilio (nombre, direccion, postal, ciudad, estado, pais, telefono, activo, created_at, updated_at)
                     VALUES (:nombre, :direccion, :postal, :ciudad, :estado, :pais, :telefono, :activo, :created_at, :updated_at)'
                );
                $stmt->execute($data);
                $id = (int) $this->pdo->lastInsertId();
            }
            else
            {
                $data['updated_at'] = DATETIME_NOW;
                $data['id'] = $id;
                $stmt = $this->pdo->prepare(
                    'UPDATE aliados_domicilio
                     SET nombre = :nombre, direccion = :direccion, postal = :postal, ciudad = :ciudad,
                         estado = :estado, pais = :pais, telefono = :telefono, activo = :activo, updated_at = :updated_at
                     WHERE id = :id'
                );
                $stmt->execute($data);
                $stmt = $this->pdo->prepare(
                    'DELETE FROM aliados_domicilio_transportadoras WHERE aliado_domicilio_id = :id'
                );
                $stmt->execute(['id' => $id]);
            }

            $stmt = $this->pdo->prepare(
                'INSERT INTO aliados_domicilio_transportadoras (aliado_domicilio_id, transportadora_id) VALUES (:ally, :transport)'
            );
            foreach( $transportIds as $transportId )
                $stmt->execute(['ally' => $id, 'transport' => $transportId]);

            $this->pdo->commit();
            return $id;
        }
        catch( \Throwable $exception )
        {
            if( $this->pdo->inTransaction() )
                $this->pdo->rollBack();
            throw $exception;
        }
    }

    public function isUsedByWayout($id)
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM salidas WHERE aliado_domicilio_id = :id'
        );
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetchColumn() > 0;
    }

    public function deleteWithTransports($id)
    {
        if( $this->isUsedByWayout($id) )
            return false;

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'DELETE FROM aliados_domicilio_transportadoras WHERE aliado_domicilio_id = :id'
            );
            $stmt->execute(['id' => $id]);
            $stmt = $this->pdo->prepare('DELETE FROM aliados_domicilio WHERE id = :id');
            $stmt->execute(['id' => $id]);
            $deleted = $stmt->rowCount() > 0;
            $this->pdo->commit();
            return $deleted;
        }
        catch( \Throwable $exception )
        {
            if( $this->pdo->inTransaction() )
                $this->pdo->rollBack();
            throw $exception;
        }
    }
}
