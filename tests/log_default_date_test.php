<?php

namespace System\Core {
    class Controller {
        protected $request;
        public function __construct() { $this->request = new Request; }
    }

    class Request {
        public function has($key, $method) { return isset($_GET[$key]); }
        public function get($key, $method) { return $_GET[$key]; }
    }
}

namespace Models {
    class ActivityLog {
        const ACTIONS = [];
        public static $filters;

        public function search(array $filters, $page)
        {
            self::$filters = $filters;
            return ['items' => [], 'total' => 0, 'page' => $page, 'pages' => 1, 'perPage' => 500];
        }

        public static function labels() { return []; }
    }

    class User {
        public function where($column, $operator, $value) { return []; }
    }
}

namespace {
    function view($name, $data) { return $data; }
    function verify($condition, $message) {
        if( !$condition )
            throw new \RuntimeException($message);
    }

    require dirname(__DIR__).'/controllers/LogController.php';
    $controller = new \Controllers\LogController;
    $today = date('Y-m-d');

    $_GET = [];
    $data = $controller->index();
    verify($data['filters']['from'] === $today && $data['filters']['to'] === $today
        && \Models\ActivityLog::$filters === $data['filters'], 'La consulta inicial debe limitarse al día actual.');

    $_GET = ['desde' => '2026-10-10', 'hasta' => '2026-11-10', 'pagina' => '2'];
    $data = $controller->index();
    verify($data['filters']['from'] === '2026-10-10' && $data['filters']['to'] === '2026-11-10'
        && $data['pagination']['page'] === 2, 'Las fechas y página solicitadas deben respetarse.');

    $_GET = ['desde' => '', 'hasta' => ''];
    $data = $controller->index();
    verify($data['filters']['from'] === null && $data['filters']['to'] === null,
        'Al borrar ambas fechas debe poder consultarse todo el historial.');

    echo "Pruebas de fecha inicial de bitácora correctas.\n";
}
