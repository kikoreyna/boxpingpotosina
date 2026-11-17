<?php

namespace System\Core {
    class Controller {
        protected $request;
        public function __construct() { $this->request = new Request; }
    }

    class Request {
        public function has($key, $method) { return array_key_exists($key, $_GET); }
        public function get($key, $method) { return $_GET[$key]; }
    }

    class Connection {
        public static function getInstance() { return new self; }
        public function quote($value) { return "'".str_replace("'", "''", $value)."'"; }
    }
}

namespace Models {
    class Entry {
        public static $queries = [];

        public function raw($query, $objects)
        {
            self::$queries[] = $query;
            if( strpos($query, 'FROM clientes') !== false )
                return [(object) ['id' => 7]];
            if( strpos($query, 'FROM consolidados cs') !== false ) {
                $open = (object) ['id' => 1, 'numero' => 'OPEN', 'created_at' => '2026-01-01', 'cerrado_at' => null, 'entries_count' => 1];
                $closed = (object) ['id' => 2, 'numero' => 'CLOSED', 'created_at' => '2026-01-01', 'cerrado_at' => '2026-01-02', 'entries_count' => 1];
                return strpos($query, 'cs.cerrado_at IS NULL') !== false ? [$open] : [$open, $closed];
            }
            if( strpos($query, 'FROM entradas e') !== false )
                return [(object) [
                    'id' => 10, 'numero' => 'GUIA-10', 'consolidado_numero' => 'CLOSED',
                    'transportadora' => null, 'rastreo' => null, 'status' => null, 'created_at' => '2026-01-01',
                ]];
            throw new \RuntimeException('Consulta inesperada');
        }
    }
}

namespace {
    function session_get($group, $key) { return 3; }
    function url($route) { return '/'.$route; }
    function view($name, $data) { return $data; }

    class ClientPortalTestTemplate {
        public function fill($name) {}
        public function insert($name) {}
        public function stop() {}
        public function expand($name) {}
    }

    function verify($condition, $message) {
        if( !$condition )
            throw new \RuntimeException($message);
    }

    function renderPortal($data) {
        extract($data);
        $template = new ClientPortalTestTemplate;
        ob_start();
        require dirname(__DIR__).'/views/portal/index.php';
        return ob_get_clean();
    }

    require dirname(__DIR__).'/controllers/ClientPortalController.php';
    $controller = new \Controllers\ClientPortalController;

    foreach( [[], ['q' => '   ']] as $params ) {
        $_GET = $params;
        \Models\Entry::$queries = [];
        $data = $controller->index();
        $html = renderPortal($data);
        verify(count($data['consolidated']) === 1 && $data['consolidated'][0]->numero === 'OPEN', 'Solo deben listarse consolidados abiertos.');
        verify(count(\Models\Entry::$queries) === 2 && $data['entries'] === [], 'Sin búsqueda no debe consultarse el listado de guías.');
        verify(strpos($html, 'name="q"') !== false && strpos($html, '<th>GUÍA</th>') === false, 'Sin búsqueda debe mostrarse el buscador, pero no la tabla de guías.');
    }

    $_GET = ['q' => ' GUIA-10 '];
    \Models\Entry::$queries = [];
    $data = $controller->index();
    $html = renderPortal($data);
    $query = end(\Models\Entry::$queries);
    verify(strpos($query, 'e.cliente_id = 7') !== false && strpos($query, "e.numero LIKE '%GUIA-10%'") !== false, 'La búsqueda debe limitarse al cliente y al término indicado.');
    verify(strpos($query, 'cerrado_at IS NULL') === false && strpos($html, 'GUIA-10') !== false && strpos($html, 'CLOSED') !== false, 'La búsqueda debe mostrar guías de consolidados cerrados.');
    verify(strpos($html, '/cliente/entradas/mostrar/10') !== false, 'El resultado debe permitir abrir el detalle de la guía.');

    $data['entries'] = [];
    verify(strpos(renderPortal($data), 'Sin guías para esta búsqueda') !== false, 'Una búsqueda sin resultados debe indicarlo.');
    echo "Pruebas del portal de clientes correctas.\n";
}
