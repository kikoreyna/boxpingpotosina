<?php namespace Models;

use System\Core\Model;

class Transport extends Model
{
    protected $table = 'transportadoras';
    protected $timestamps = true;

    public function allForCoverage()
    {
        return $this->raw('SELECT * FROM transportadoras ORDER BY nombre, id', true);
    }
}