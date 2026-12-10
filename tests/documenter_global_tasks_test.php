<?php

namespace Models {
    class Task
    {
        public static $calls = [];
        public static $tasks = [];

        public function withRelations(array $filters = [])
        {
            self::$calls[] = $filters;
            return self::$tasks;
        }
    }
}

namespace {
    function config($name, $key = null) { return $name === 'app' && $key === 'lang' ? 'es' : ''; }
    function asset($path) { return '/'.$path; }
    function url($path) { return '/'.$path; }
    function session_has($key) { return $GLOBALS['userType'] !== ''; }
    function session_get($key, $field) { return $field === 'type' ? $GLOBALS['userType'] : 42; }

    function verify($condition, $message)
    {
        if( !$condition )
            throw new \RuntimeException($message);
    }

    class DocumenterTasksLayoutTemplate
    {
        public function insert($view, array $data = null)
        {
            if( $view === 'partials/documenter_pending_tasks' )
            {
                extract($data);
                include dirname(__DIR__).'/views/partials/documenter_pending_tasks.php';
            }
        }

        public function space($name) { return ''; }
    }

    function renderMainLayout()
    {
        $template = new DocumenterTasksLayoutTemplate;
        ob_start();
        include dirname(__DIR__).'/views/layouts/main.php';
        return ob_get_clean();
    }

    $GLOBALS['userType'] = 'documentador';
    \Models\Task::$tasks = [(object) [
        'id' => 3, 'entrada_id' => 10, 'entrada_numero' => '<GUIA-10>',
        'descripcion' => 'Revisar <dirección>', 'created_at' => '2026-01-01',
        'asignado_por_nombre' => 'Administrador',
        'atrasada' => 1,
    ]];
    $html = renderMainLayout();
    verify(\Models\Task::$calls === [[
        'user_id' => 42,
        'status' => 'pendiente',
    ]], 'El layout debe cargar únicamente tareas pendientes asignadas al documentador actual.');
    verify(strpos($html, 'Mis entradas pendientes de revisión') !== false
        && strpos($html, '/entradas/mostrar/10') !== false
        && strpos($html, 'Revisar &lt;dirección&gt;') !== false
        && strpos($html, 'table-danger') !== false
        && strpos($html, 'Más de 3 días pendiente') !== false
        && strpos($html, '/tareas/completar/3') !== false,
        'Las pantallas deben mostrar las tareas del documentador con enlaces y texto seguro.');

    $GLOBALS['userType'] = 'administrador';
    \Models\Task::$calls = [];
    $html = renderMainLayout();
    verify(\Models\Task::$calls === [] && strpos($html, 'Mis entradas pendientes de revisión') === false,
        'El resumen global de tareas no debe consultar ni mostrarse a otros roles.');

    echo "Pruebas de tareas globales del documentador correctas.\n";
}
