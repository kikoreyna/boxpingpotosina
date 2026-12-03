<?php namespace Models;

use System\Core\Model;
use \PDO;

class Client extends Model
{
    protected $table = 'clientes';
    protected $timestamps = true;

    public static function quickScanPermissionData(array $post)
    {
        if( array_key_exists('captura_rapida', $post) && $post['captura_rapida'] !== '1' && $post['captura_rapida'] !== 1 )
            throw new \InvalidArgumentException('La configuración de captura rápida no es válida.');
        return ['captura_rapida' => isset($post['captura_rapida']) ? 1 : 0];
    }

    public static function portalMeasurePermissionData(array $post)
    {
        $permissions = [];
        foreach( ['bodega_usa', 'bodega_mex'] as $location )
        {
            $field = 'ver_medidas_'.$location;
            if( array_key_exists($field, $post) && $post[$field] !== '1' && $post[$field] !== 1 )
                throw new \InvalidArgumentException('La configuración de medidas del portal no es válida.');
            $permissions[$field] = isset($post[$field]) ? 1 : 0;
        }
        return $permissions;
    }
    
    public function allWithRelations()
    {
        $query = "SELECT c.*,
                    u.id AS 'cliente_usuario_id', u.email AS 'cliente_usuario_email', u.updated_at AS 'cliente_usuario_updated_at'
                FROM {$this->table} AS c
                LEFT JOIN usuarios AS u
                ON c.usuario_id = u.id AND u.tipo = 'cliente'
                WHERE c.deleted_at IS NULL ORDER BY c.id DESC";
        return $this->raw($query, true);        
    }

    public function withRelations($id, $column = 'id')
    {
        $query = "SELECT c.*,
                    u.id AS 'cliente_usuario_id', u.email AS 'cliente_usuario_email', u.updated_at AS 'cliente_usuario_updated_at'
                FROM {$this->table} AS c
                LEFT JOIN usuarios AS u
                ON c.usuario_id = u.id
                AND u.tipo = 'cliente'
                WHERE c.id = {$id} LIMIT 1";
        $result = $this->raw($query, true);
        return array_pop( $result );  
    }

    public function save($data)
    {
        $this->query = "INSERT INTO {$this->table} (nombre,alias,direccion,ciudad,estado,pais,telefono,correo,notas)
                        VALUES (:nombre,:alias,:direccion,:ciudad,:estado,:pais,:telefono,:correo,:notas)";
        $stmt = $this->pdo->prepare( $this->query );
        $stmt->bindValue(':nombre', $data['nombre']);
        $stmt->bindValue(':alias', $data['alias']);
        $stmt->bindValue(':direccion', $data['direccion']);
        $stmt->bindValue(':ciudad', $data['ciudad']);
        $stmt->bindValue(':estado', $data['estado']);
        $stmt->bindValue(':pais', $data['pais']);
        $stmt->bindValue(':telefono', $data['telefono']);
        $stmt->bindValue(':correo', $data['correo']);
        $stmt->bindValue(':notas', $data['notas']);
        
        if( $result = $stmt->execute() )
        {
            $id = $this->pdo->lastInsertId();
            \Models\ActivityLog::record('creacion', $this->table, $id, $data);
            return $id;
        }
        
        return $result;
    }
}