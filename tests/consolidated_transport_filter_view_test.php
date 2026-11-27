<?php

$inputs_filter = [
    'warehouses' => [], 'repackaged' => [], 'covers' => [],
    'transports' => [(object) ['id' => 1, 'nombre' => 'Primera'], (object) ['id' => 2, 'nombre' => 'Segunda']],
    'incidents' => [], 'weighings' => [],
];
$filters = [
    'warehouse' => null, 'missing' => null, 'repackaged' => null, 'cover' => null,
    'transport' => null, 'incident' => null, 'verification' => false, 'no_wayout' => false,
    'no_exit_weighing' => false, 'weighing' => null, 'weighing_from' => null, 'weighing_to' => null,
];

foreach( ['1' => 1, '2' => 2, 'cualquier' => null] as $requested => $selectedId ) {
    $filters['transport'] = (string) $requested;
    ob_start();
    require dirname(__DIR__).'/views/consolidated/show_filters.php';
    $html = ob_get_clean();

    foreach( $inputs_filter['transports'] as $transport ) {
        $selected = strpos($html, '<option value="'.$transport->id.'" selected>') !== false;
        if( $selected !== ($transport->id === $selectedId) )
            throw new RuntimeException('El filtro debe mantener solo la transportadora seleccionada.');
    }
}

echo "Prueba de filtro de transportadora correcta.\n";
