<?php

require dirname(__DIR__).'/vendor/autoload.php';

class ActiveDocumentersTestUser extends \Models\User
{
    public function __construct()
    {
        $this->pdo = new \PDO('sqlite::memory:');
        $this->pdo->exec('CREATE TABLE usuarios (id INTEGER, nombre TEXT, tipo TEXT, activo INTEGER)');
        $this->pdo->exec("INSERT INTO usuarios VALUES
            (1, 'Activa', 'documentador', 1),
            (2, 'Inactiva', 'documentador', 0),
            (3, 'Administrador', 'administrador', 1)");
    }
}

$documenters = (new ActiveDocumentersTestUser)->activeDocumenters();
$ids = array_map(function($user) { return (int) $user->id; }, $documenters);

if( $ids !== [1] )
    throw new RuntimeException('El listado de asignación debe incluir solo documentadores activos.');

echo "Prueba de documentadores activos correcta.\n";
