<?php namespace Models;

use System\Core\Model;

class User extends Model
{
    protected $table = 'usuarios';
    protected $timestamps = true;

    public function activeDocumenters()
    {
        return $this->raw(
            "SELECT * FROM {$this->table}
            WHERE tipo = 'documentador' AND activo = 1
            ORDER BY nombre",
            true
        );
    }
}