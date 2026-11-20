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
        public static $portalPermissions = ['usa' => 0, 'mex' => 0];

        public function raw($query, $objects)
        {
            self::$queries[] = $query;
            if( strpos($query, 'FROM clientes') !== false )
                return [(object) ['id' => 7]];
            if( strpos($query, 'e.cruce_at') !== false )
                return [(object) array_merge([
                    'id' => 10, 'numero' => 'GUIA-10', 'created_at' => '2026-01-01',
                    'cruce_at' => null, 'reempacado_at' => null, 'recibido_at' => null,
                    'en_bodega_usa' => 1, 'en_bodega_mex' => 1, 'consolidado_id' => null, 'consolidado_numero' => null,
                    'remitente_nombre' => 'Remitente', 'remitente_telefono' => '', 'remitente_direccion' => '',
                    'remitente_ciudad' => '', 'remitente_estado' => '', 'remitente_pais' => '',
                    'destinatario_nombre' => 'Destinatario', 'destinatario_telefono' => '', 'destinatario_direccion' => '',
                    'destinatario_ciudad' => '', 'destinatario_estado' => '', 'destinatario_pais' => '',
                    'rastreo' => null, 'status' => null, 'confirmacion' => null, 'cobertura' => null,
                    'salida_direccion' => null, 'salida_postal' => null, 'salida_ciudad' => null,
                    'salida_estado' => null, 'salida_pais' => null, 'transportadora' => null,
                ], [
                    'ver_medidas_bodega_usa' => self::$portalPermissions['usa'],
                    'ver_medidas_bodega_mex' => self::$portalPermissions['mex'],
                ])];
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

    class Measure {
        public static $calls = [];
        public static $results = [];
        public function forClientPortalEntry($entryId, $clientId, array $stages) {
            self::$calls[] = [$entryId, $clientId, $stages];
            return array_values(array_filter(self::$results, function($measure) use ($stages) {
                return in_array($measure->etapa, $stages, true);
            }));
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

    function renderPortalEntry($data) {
        extract($data);
        $template = new ClientPortalTestTemplate;
        ob_start();
        require dirname(__DIR__).'/views/portal/entry.php';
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

    $_GET = [];
    \Models\Measure::$calls = [];
    \Models\Measure::$results = [
        (object) ['etapa' => 'bodega_usa', 'peso' => '10.5', 'medida_peso' => 'libras', 'ancho' => '12', 'altura' => '8', 'profundidad' => '6', 'medida_volumen' => 'pulgadas', 'updated_at' => '2026-01-02'],
        (object) ['etapa' => 'bodega_mex_entrada', 'peso' => '5', 'medida_peso' => 'kilogramos', 'ancho' => null, 'altura' => null, 'profundidad' => null, 'medida_volumen' => null, 'updated_at' => '2026-01-03'],
    ];
    \Models\Entry::$portalPermissions = ['usa' => 1, 'mex' => 0];
    $entryData = $controller->showEntry(10);
    $entryQuery = end(\Models\Entry::$queries);
    verify(strpos($entryQuery, 'e.id = 10 AND e.cliente_id = 7') !== false && strpos($entryQuery, 'cl.ver_medidas_bodega_usa') !== false, 'Las opciones deben leerse solo desde el cliente propietario de la guía.');
    verify(\Models\Measure::$calls === [[10, 7, ['bodega_usa']]] && count($entryData['portalMeasures']) === 1, 'Solo se deben solicitar las etapas que el cliente tenga habilitadas.');
    $entryHtml = renderPortalEntry($entryData);
    verify(strpos($entryHtml, 'Peso y medidas de bodegas') !== false && strpos($entryHtml, '10.5 libras') !== false && strpos($entryHtml, 'Bodega México (entrada)') === false, 'El portal debe mostrar las medidas autorizadas y no mostrar otras etapas.');

    \Models\Entry::$portalPermissions = ['usa' => 0, 'mex' => 1];
    $entryData = $controller->showEntry(10);
    verify(end(\Models\Measure::$calls) === [10, 7, ['bodega_mex_entrada', 'bodega_mex_salida']], 'La opción de México debe habilitar entrada y salida sin habilitar USA.');
    $entryHtml = renderPortalEntry($entryData);
    verify(strpos($entryHtml, 'Bodega USA</td>') === false && strpos($entryHtml, 'Bodega México (entrada)') !== false, 'El portal debe mostrar únicamente las etapas mexicanas autorizadas.');

    \Models\Entry::$portalPermissions = ['usa' => 0, 'mex' => 0];
    $entryData = $controller->showEntry(10);
    verify(\Models\Measure::$calls === [[10, 7, ['bodega_usa']], [10, 7, ['bodega_mex_entrada', 'bodega_mex_salida']]]
        && $entryData['portalMeasures'] === [] && $entryData['portalMeasureStages'] === [], 'Sin permisos no se deben consultar ni devolver medidas del portal.');
    $entryHtml = renderPortalEntry($entryData);
    verify(strpos($entryHtml, 'Peso y medidas de bodegas') === false, 'Sin permisos no se debe renderizar la sección de medidas.');

    echo "Pruebas del portal de clientes correctas.\n";
}
