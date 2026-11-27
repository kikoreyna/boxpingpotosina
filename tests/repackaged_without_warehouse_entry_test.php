<?php

namespace System\Core {
    class Controller {
        protected $request;
        public function __construct() { $this->request = new Request; }
        protected function validate($post, $rules) {}
        protected function message($message) { $GLOBALS['messages'][] = $message; }
    }

    class Request {
        public function all() { return $GLOBALS['post']; }
    }
}

namespace Models {
    class Entry {
        public static $entries = [];
        public static $updates = [];
        public function where($column, $operator, $value, $unused) {
            return array_values(array_filter(self::$entries, function($entry) use ($column, $value) {
                return $entry->$column == $value;
            }));
        }
        public function update($patch, $id) {
            self::$updates[] = [$patch, $id];
            return true;
        }
    }

    class Auth {
        public static function hashToCode($value) { return $value; }
    }

    class Repacker {
        public function find($passcode, $column) {
            return $passcode === 'correcta' ? (object) ['id' => 7] : null;
        }
    }
}

namespace {
    define('DATETIME_NOW', '2026-11-27 12:00:00');
    function session_has($key) { return isset($GLOBALS['session'][$key]); }
    function session_set($key, $value) { $GLOBALS['session'][$key] = $value; }
    function session_erase($key) { unset($GLOBALS['session'][$key]); }
    function back() { throw new \RuntimeException('back'); }
    function redirect($url) { throw new \RuntimeException($url); }
    function verify($condition, $message) {
        if( !$condition ) throw new \RuntimeException($message);
    }
    function submit($controller, $field) {
        try {
            $controller->update($field);
        } catch( \RuntimeException $exception ) {
            return $exception->getMessage();
        }
        throw new \RuntimeException('Se esperaba una redirección');
    }

    require dirname(__DIR__).'/controllers/RepackagedController.php';
    $controller = new \Controllers\RepackagedController;
    $GLOBALS['session'] = [];
    $GLOBALS['messages'] = [];
    $GLOBALS['post'] = ['numero' => 'GUIA-1', 'codigo_reempacado' => 3, 'clave' => 'correcta'];
    \Models\Entry::$entries = [(object) ['id' => 10, 'numero' => 'GUIA-1', 'en_bodega_mex_by' => null]];

    verify(submit($controller, 'numero') === 'back', 'Debe regresar después de actualizar.');
    verify(\Models\Entry::$updates === [[[
        'reempacador_id' => 7, 'codigor_id' => 3, 'reempacado_at' => DATETIME_NOW,
    ], 10]], 'Debe guardar el reempacado sin entrada ni medidas en bodega México.');

    \Models\Entry::$updates = [];
    \Models\Entry::$entries[0]->en_bodega_mex_by = 5;
    submit($controller, 'numero');
    verify(count(\Models\Entry::$updates) === 1 && \Models\Entry::$updates[0][1] === 10,
        'Una guía con entrada en bodega debe seguir permitiendo el reempacado.');

    \Models\Entry::$updates = [];
    \Models\Entry::$entries[0]->en_bodega_mex_by = null;
    \Models\Entry::$entries[] = (object) ['id' => 11, 'numero' => 'GUIA-1', 'en_bodega_mex_by' => null];
    verify(submit($controller, 'numero') === 'reempacado/seleccionar/GUIA-1/?codigo_reempacado=3',
        'Las guías duplicadas deben seguir requiriendo selección.');
    verify(\Models\Entry::$updates === [], 'No se debe actualizar antes de seleccionar una guía.');
    $GLOBALS['post']['numero'] = 11;
    verify(submit($controller, 'id') === 'back', 'Debe regresar después de seleccionar la guía.');
    verify(count(\Models\Entry::$updates) === 1 && \Models\Entry::$updates[0][1] === 11
        && !session_has('repacker_passcode'), 'La guía seleccionada debe actualizarse y limpiar la clave temporal.');

    \Models\Entry::$updates = [];
    $GLOBALS['post']['clave'] = 'incorrecta';
    submit($controller, 'id');
    verify(\Models\Entry::$updates === [] && end($GLOBALS['messages'])[1] === 'Clave de reempacador incorrecto',
        'Una clave incorrecta no debe permitir el reempacado.');
    $GLOBALS['post']['clave'] = 'correcta';
    $GLOBALS['post']['numero'] = 99;
    submit($controller, 'id');
    verify(\Models\Entry::$updates === [] && strpos(end($GLOBALS['messages'])[1], 'no ha sido registrada') !== false,
        'Una guía inexistente no debe permitir el reempacado.');

    echo "OK\n";
}
