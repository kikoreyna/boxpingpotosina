<?php namespace Controllers;

use Models\CoverageReport;
use Models\Depot;
use System\Core\Controller;

class CoverageReportController extends Controller
{
    private const MEASURE_STAGES = [
        'cliente' => 'Cliente',
        'bodega_usa' => 'Bodega USA',
        'bodega_mex_entrada' => 'Bodega México entrada',
        'bodega_mex_salida' => 'Bodega México salida',
        'transportadora' => 'Transportadora',
    ];

    public function index()
    {
        $model = new CoverageReport;
        $depots = (new Depot)->availables('ASC');
        $depotNames = [];
        foreach( $depots as $depot )
            $depotNames[(int) $depot->id] = $depot->nombre;
        $clients = $model->clients();
        $clientNames = [];
        foreach( $clients as $client )
            $clientNames[(int) $client->id] = $client->nombre;
        $params = $this->request->all('get');
        $report = $params['reporte'] ?? '';
        $clientId = $params['cliente'] ?? '';
        $consolidatedId = $params['consolidado'] ?? '';
        $format = $params['formato'] ?? '';
        $from = $params['desde'] ?? '';
        $to = $params['hasta'] ?? '';
        $depotId = $params['bodega'] ?? '';
        $stage = $params['etapa'] ?? '';
        $weightStages = $params['prioridad_peso'] ?? array_keys(self::MEASURE_STAGES);
        $dimensionStages = $params['prioridad_dimensiones'] ?? array_keys(self::MEASURE_STAGES);
        $error = '';
        $headers = [];
        $rows = [];
        $notes = [];
        $generated = false;

        if( $report !== '' )
        {
            if( !is_string($report) || !in_array($report, ['salidas', 'zona_plus', 'medidas', 'observaciones', 'complementario', 'entradas_mex'], true)
                || !is_string($clientId) || !is_string($consolidatedId) || !is_string($format) || !is_string($from) || !is_string($to)
                || !in_array($format, ['', 'csv', 'xlsx'], true)
                || ($format === 'xlsx' && !in_array($report, ['salidas', 'medidas', 'observaciones', 'complementario', 'entradas_mex'], true)) )
                $error = 'Los parámetros del reporte no son válidos.';
            elseif( in_array($report, ['zona_plus', 'medidas'], true) && !is_super_admin() )
                $error = 'No tienes permiso para consultar este reporte.';
            elseif( $report === 'medidas' && (!is_string($stage) || ($stage !== '' && !array_key_exists($stage, self::MEASURE_STAGES))) )
                $error = 'Selecciona una etapa válida.';
            elseif( $report === 'complementario' && (!$this->validPriorities($weightStages) || !$this->validPriorities($dimensionStages)) )
                $error = 'Selecciona al menos una etapa válida para peso y dimensiones, sin repetir etapas en cada lista.';
            elseif( $report === 'entradas_mex' && (!is_string($depotId) || !ctype_digit($depotId) || (int) $depotId < 1 || !array_key_exists((int) $depotId, $depotNames)) )
                $error = 'Selecciona una bodega MEX válida.';
            elseif( $report === 'entradas_mex' && $clientId !== '' && (!ctype_digit($clientId) || (int) $clientId < 1 || !array_key_exists((int) $clientId, $clientNames)) )
                $error = 'Selecciona un cliente válido.';
            elseif( $report !== 'entradas_mex' && (($clientId === '') === ($consolidatedId === '') || ($report === 'salidas' && $clientId !== '')) )
                $error = $report === 'salidas' ? 'Selecciona un consolidado.' : 'Selecciona un cliente o un consolidado, no ambos.';
            elseif( ($report === 'entradas_mex'
                    || (in_array($report, ['observaciones', 'complementario'], true)
                    && ($from !== '' || $to !== '' || ($report === 'complementario' && $clientId !== '')))
                    || (!in_array($report, ['observaciones', 'complementario'], true) && ($clientId !== '' || $report === 'medidas')))
                && ($dateError = CoverageReport::dateRangeError($from, $to)) )
                $error = $dateError;
            else
            {
                if( $report === 'entradas_mex' )
                {
                    [$headers, $rows] = $this->mexWarehouseEntriesReport(
                        $model->mexWarehouseEntries((int) $depotId, $from, $to, $clientId === '' ? null : (int) $clientId)
                    );
                    $notes = [
                        'Bodega MEX: '.$depotNames[(int) $depotId],
                        'Fecha de recepción registrada: '.$from.' a '.$to.' (ambos días incluidos).',
                    ];
                    if( $clientId !== '' )
                        array_unshift($notes, 'Cliente: '.$clientNames[(int) $clientId]);
                    $generated = true;
                }
                else
                {
                    $type = $clientId !== '' ? 'cliente' : 'consolidado';
                    $id = $clientId !== '' ? $clientId : $consolidatedId;
                    $filterName = ctype_digit($id) && (int) $id > 0 ? $model->filterName($type, (int) $id) : false;
                    if( $filterName === false )
                        $error = 'La selección de cliente o consolidado no es válida.';
                    else
                    {
                        if( $report === 'zona_plus' && !$model->paquetexpressLoads() )
                            $error = 'No hay cobertura de Paquetexpress cargada. Carga el archivo antes de consultar Zona Plus.';
                        else
                        {
                            if( $report === 'medidas' )
                                [$headers, $rows, $notes] = $this->measuresReport($model->measures($type, (int) $id, $from, $to), $stage);
                            elseif( $report === 'complementario' )
                                [$headers, $rows, $notes] = $this->complementaryReport(
                                    $model->complementaryEntries($type, (int) $id, $from, $to),
                                    $model->measures($type, (int) $id, $from, $to, true),
                                    array_values(array_filter($weightStages, 'strlen')),
                                    array_values(array_filter($dimensionStages, 'strlen'))
                                );
                            elseif( $report === 'observaciones' )
                                [$headers, $rows, $notes] = $this->observationsReport($model->observations($type, (int) $id, $from, $to));
                            else
                            {
                                $entries = $model->entries($type, (int) $id, $report === 'zona_plus', $from, $to);
                                if( $report === 'salidas' )
                                    [$headers, $rows, $notes] = $this->outgoingReport($entries);
                                else
                                    [$headers, $rows, $notes] = $this->zoneReport($model, $entries);
                            }
                            array_unshift($notes, ($type === 'cliente' ? 'Cliente: ' : 'Consolidado: ').$filterName);
                            if( (in_array($report, ['observaciones', 'complementario'], true) && $from !== '')
                                || (!in_array($report, ['observaciones', 'complementario'], true) && ($type === 'cliente' || $report === 'medidas')) )
                                $notes[] = 'Fecha de creación de entrada: '.$from.' a '.$to.' (ambos días incluidos).';
                            $generated = true;
                        }
                    }
                }
            }
        }

        if( $generated && $format === 'csv' )
            return $this->download($report, $headers, $rows, $notes);
        if( $generated && $format === 'xlsx' )
        {
            try
            {
                return $this->downloadExcel($headers, $rows, $notes, $report);
            }
            catch( \RuntimeException $e )
            {
                error_log('Error al exportar reporte '.$report.': '.$e->getMessage());
                $error = 'No fue posible generar el archivo Excel.';
            }
        }
        $consolidations = $model->consolidations();
        if( !is_string($from) ) $from = '';
        if( !is_string($to) ) $to = '';
        if( !is_string($stage) ) $stage = '';
        if( !$this->validPriorities($weightStages) ) $weightStages = array_keys(self::MEASURE_STAGES);
        if( !$this->validPriorities($dimensionStages) ) $dimensionStages = array_keys(self::MEASURE_STAGES);
        $weightStages = array_values($weightStages);
        $dimensionStages = array_values($dimensionStages);
        $measureStages = self::MEASURE_STAGES;
        return view('coverage-report/index', compact('clients', 'consolidations', 'depots', 'depotId', 'report', 'clientId', 'consolidatedId', 'from', 'to', 'stage', 'weightStages', 'dimensionStages', 'measureStages', 'error', 'headers', 'rows', 'notes', 'generated'));
    }

    private function mexWarehouseEntriesReport(array $entries)
    {
        $headers = ['Fecha de entrada en Bodega MEX', 'Bodega MEX', 'Guía', 'Consolidado', 'Cliente'];
        $rows = [];
        foreach( $entries as $entry )
            $rows[] = [
                (string) $entry->fecha_entrada,
                (string) $entry->bodega,
                (string) $entry->entrada,
                (string) ($entry->consolidado ?? ''),
                (string) ($entry->cliente ?? ''),
            ];
        return [$headers, $rows];
    }

    private function validPriorities($stages)
    {
        if( !is_array($stages) || count($stages) > count(self::MEASURE_STAGES) )
            return false;
        $selected = [];
        foreach( $stages as $stage )
        {
            if( !is_string($stage) || ($stage !== '' && !array_key_exists($stage, self::MEASURE_STAGES)) )
                return false;
            if( $stage !== '' )
                $selected[] = $stage;
        }
        return count($selected) > 0 && count($selected) === count(array_unique($selected));
    }

    private function complementaryReport(array $records, array $measures, array $weightStages, array $dimensionStages)
    {
        $headers = ['Consolidado', 'Cliente', 'Entrada', 'Fecha de entrada',
            'Peso', 'Ancho', 'Altura', 'Profundidad', 'Etapas utilizadas',
            'Destinatario', 'Teléfono', 'Dirección destinatario', 'CP destinatario', 'Ciudad destinatario',
            'Estado destinatario', 'País destinatario', 'Referencias', 'Verificación destinatario', 'Fecha de verificación',
            'Cobertura de salida', 'Dirección ocurre o aliado', 'Transportadora', 'Rastreo'];
        $byEntry = [];
        $duplicates = [];
        foreach( $measures as $measure )
        {
            if( $measure->etapa === null )
                continue;
            if( isset($byEntry[$measure->entrada_id][$measure->etapa]) )
                $duplicates[$measure->entrada_id] = true;
            // measures() orders by ID; the last record is the most recently created for the stage.
            $byEntry[$measure->entrada_id][$measure->etapa] = $measure;
        }

        $entries = [];
        foreach( $records as $record )
            $entries[$record->entrada_id][] = $record;
        $rows = [];
        $multipleExits = 0;
        $labels = config('wayouts', 'cover_labels');
        foreach( $entries as $id => $exits )
        {
            $entry = $exits[0];
            $row = [(string) ($entry->consolidado ?? ''), (string) ($entry->cliente ?? ''),
                (string) $entry->entrada, (string) $entry->fecha_entrada];
            $stageFields = [];
            foreach( ['peso', 'ancho', 'altura', 'profundidad'] as $field )
            {
                $selected = null;
                foreach( $field === 'peso' ? $weightStages : $dimensionStages as $stage )
                {
                    $candidate = $byEntry[$id][$stage] ?? null;
                    if( $candidate !== null && $candidate->$field !== null && $candidate->$field !== '' )
                    {
                        $selected = $candidate;
                        break;
                    }
                }
                $row[] = $selected === null ? '' : (string) $selected->$field;
                if( $selected !== null )
                    $stageFields[$selected->etapa][] = $field;
            }
            $stagesUsed = [];
            foreach( $stageFields as $stage => $fields )
                $stagesUsed[] = self::MEASURE_STAGES[$stage].': '.implode(', ', $fields);
            $row[] = implode("\n", $stagesUsed);
            array_push($row, (string) ($entry->destinatario_nombre ?? ''), (string) ($entry->destinatario_telefono ?? ''),
                (string) ($entry->destinatario_direccion ?? ''), (string) ($entry->destinatario_postal ?? ''),
                (string) ($entry->destinatario_ciudad ?? ''), (string) ($entry->destinatario_estado ?? ''),
                (string) ($entry->destinatario_pais ?? ''), (string) ($entry->destinatario_referencias ?? ''),
                $entry->destinatario_id === null ? 'Sin destinatario' : ($entry->verificacion_at === null ? 'No verificado' : 'Verificado'),
                (string) ($entry->verificacion_at ?? ''));
            $outgoing = [[], [], [], []];
            if( count($exits) > 1 )
                $multipleExits++;
            foreach( $exits as $index => $exit )
            {
                $address = '';
                if( $exit->cobertura === 'ocurre' )
                    $address = CoverageReport::address([$exit->direccion, $exit->postal, $exit->ciudad, $exit->estado, $exit->pais]);
                elseif( $exit->cobertura === 'domicilio_aliado' )
                    $address = CoverageReport::address([$exit->aliado, $exit->aliado_direccion, $exit->aliado_postal, $exit->aliado_ciudad, $exit->aliado_estado, $exit->aliado_pais]);
                $prefix = count($exits) > 1 ? ($index + 1).'. ' : '';
                $outgoing[0][] = $prefix.($exit->salida_id === null ? 'Sin salida' : ($labels[$exit->cobertura] ?? $exit->cobertura));
                $outgoing[1][] = $prefix.($address !== '' ? $address : (in_array($exit->cobertura, ['ocurre', 'domicilio_aliado'], true) ? 'No registrada' : 'No aplica'));
                $outgoing[2][] = $prefix.($exit->transportadora ?: 'Sin transportadora');
                $outgoing[3][] = $prefix.($exit->rastreo ?: 'Sin rastreo');
            }
            foreach( $outgoing as $values )
                $row[] = implode("\n", $values);
            $rows[] = $row;
        }
        $notes = [
            'Cada fila corresponde a una entrada. Se busca cada dato en las etapas seleccionadas por orden de prioridad; los datos faltantes quedan vacíos. Las etapas utilizadas agrupan los datos que aporta cada una. Los valores se muestran sin conversión y pueden tener unidades distintas.',
            'Prioridad de peso: '.implode(', ', array_map(function($stage) { return self::MEASURE_STAGES[$stage]; }, $weightStages)).'.',
            'Prioridad de dimensiones: '.implode(', ', array_map(function($stage) { return self::MEASURE_STAGES[$stage]; }, $dimensionStages)).'.',
            'Se muestran los datos actuales y el destinatario con el ID más reciente.',
        ];
        if( $duplicates )
            $notes[] = 'Hay '.count($duplicates).' entradas con registros de medidas duplicados en alguna etapa; se utiliza el registro con ID más reciente de cada etapa. Consulta el reporte Peso y medidas para verlos todos.';
        if( $multipleExits )
            $notes[] = 'Hay '.$multipleExits.' entradas con varias salidas; sus datos se enumeran en el mismo orden en cada columna de salida.';
        return [$headers, $rows, $notes];
    }

    private function observationsReport(array $entries)
    {
        $headers = ['Consolidado', 'Cliente', 'Entrada', 'Fecha de entrada', 'Fecha de observación', 'Usuario', 'Observación'];
        $rows = [];
        $unreadable = 0;
        foreach( $entries as $entry )
        {
            if( $entry->observaciones === null || $entry->observaciones === '' )
                continue;
            $observations = json_decode($entry->observaciones);
            if( json_last_error() !== JSON_ERROR_NONE || !is_array($observations) )
            {
                $unreadable++;
                error_log('Observaciones inválidas en entrada ID '.$entry->entrada_id);
                continue;
            }
            $invalid = false;
            foreach( $observations as $observation )
            {
                if( !is_object($observation) || !isset($observation->observacion) || !is_string($observation->observacion)
                    || (isset($observation->nombre) && !is_string($observation->nombre))
                    || (isset($observation->creado_at) && !is_string($observation->creado_at)) )
                {
                    $invalid = true;
                    continue;
                }
                $rows[] = [
                    (string) ($entry->consolidado ?? ''), (string) ($entry->cliente ?? ''),
                    (string) $entry->entrada, (string) $entry->fecha_entrada,
                    (string) ($observation->creado_at ?? ''), (string) ($observation->nombre ?? ''),
                    $observation->observacion,
                ];
            }
            if( $invalid )
            {
                $unreadable++;
                error_log('Observaciones inválidas en entrada ID '.$entry->entrada_id);
            }
        }
        $notes = ['Cada fila corresponde a una observación; las entradas sin observaciones no se incluyen.'];
        if( $unreadable )
            $notes[] = "Hay {$unreadable} entradas con observaciones que no se pudieron leer por completo; consulta al administrador.";
        return [$headers, $rows, $notes];
    }

    private function measuresReport(array $records, $selectedStage = '')
    {
        $headers = ['Consolidado', 'Cliente', 'Entrada', 'Fecha de entrada', 'Etapa', 'Peso', 'Unidad de peso', 'Ancho', 'Altura', 'Profundidad', 'Unidad de dimensiones'];
        $entries = [];
        foreach( $records as $record )
        {
            if( !isset($entries[$record->entrada_id]) )
                $entries[$record->entrada_id] = ['entry' => $record, 'measures' => []];
            if( $record->etapa !== null )
                $entries[$record->entrada_id]['measures'][$record->etapa][] = $record;
        }

        $rows = [];
        foreach( $entries as $item )
        {
            $entry = $item['entry'];
            foreach( self::MEASURE_STAGES as $stage => $label )
            {
                if( $selectedStage !== '' && $stage !== $selectedStage )
                    continue;
                foreach( $item['measures'][$stage] ?? [null] as $measure )
                    $rows[] = [
                        (string) ($entry->consolidado ?? ''), (string) ($entry->cliente ?? ''),
                        (string) $entry->entrada, (string) $entry->fecha_entrada, $label,
                        (string) ($measure->peso ?? ''), (string) ($measure->medida_peso ?? ''),
                        (string) ($measure->ancho ?? ''), (string) ($measure->altura ?? ''),
                        (string) ($measure->profundidad ?? ''), (string) ($measure->medida_volumen ?? ''),
                    ];
            }
        }
        return [$headers, $rows, ['Cada fila corresponde a una etapa de una entrada; los datos no registrados aparecen vacíos. Si hay varios registros para una etapa, se muestran todos.']];
    }

    private function outgoingReport(array $entries)
    {
        $headers = ['Entrada', 'Rastreo', 'Cobertura de salida', 'Dirección de ocurre o aliado', 'Transportadora'];
        $rows = [];
        $labels = config('wayouts', 'cover_labels');
        foreach( $entries as $entry )
        {
            $address = '';
            if( $entry->cobertura === 'ocurre' )
                $address = CoverageReport::address([$entry->direccion, $entry->postal, $entry->ciudad, $entry->estado, $entry->pais]);
            elseif( $entry->cobertura === 'domicilio_aliado' )
                $address = CoverageReport::address([$entry->aliado_direccion, $entry->aliado_postal, $entry->aliado_ciudad, $entry->aliado_estado, $entry->aliado_pais]);
            $rows[] = [
                (string) $entry->entrada,
                (string) ($entry->rastreo ?: 'Sin rastreo'),
                $entry->cobertura ? ($labels[$entry->cobertura] ?? $entry->cobertura) : 'Sin salida',
                $address,
                (string) ($entry->transportadora ?: 'Sin transportadora'),
            ];
        }
        return [$headers, $rows, ['Se incluyen las entradas sin salida o sin número de rastreo.']];
    }

    private function zoneReport(CoverageReport $model, array $entries)
    {
        $headers = ['Consolidado', 'Cliente', 'Entrada', 'CP destinatario', 'Zona destinatario', 'Aliado', 'CP aliado', 'Zona aliado'];
        $postals = [];
        foreach( $entries as $entry )
        {
            if( $entry->cobertura === 'domicilio' )
                $postal = CoverageReport::postal($entry->destinatario_postal);
            elseif( $entry->cobertura === 'domicilio_aliado' )
                $postal = CoverageReport::postal($entry->aliado_postal);
            else
                continue;
            if( $postal !== null )
                $postals[] = $postal;
        }
        $coverage = $model->coverageByPostals($postals);
        $rows = [];
        $unknown = 0;
        foreach( $entries as $entry )
        {
            $destination = $entry->cobertura === 'domicilio' ? CoverageReport::zone($entry->destinatario_postal, $coverage) : null;
            $ally = $entry->cobertura === 'domicilio_aliado' ? CoverageReport::zone($entry->aliado_postal, $coverage) : null;
            $zone = $destination ?: $ally;
            if( !$zone )
                continue;
            if( $zone['unknown'] )
                $unknown++;
            if( !$zone['plus'] )
                continue;
            $rows[] = [
                (string) ($entry->consolidado ?? ''),
                (string) ($entry->cliente ?? ''),
                (string) $entry->entrada,
                (string) (CoverageReport::postal($entry->destinatario_postal) ?? $entry->destinatario_postal ?? ''),
                $destination ? $destination['text'] : 'No aplica',
                (string) ($entry->aliado ?? ''),
                $ally ? (string) (CoverageReport::postal($entry->aliado_postal) ?? $entry->aliado_postal ?? '') : '',
                $ally ? $ally['text'] : '',
            ];
        }
        $notes = [
            'Solo salidas de Paquetexpress. Para domicilio se revisa el CP del destinatario; para domicilio aliado, el CP del aliado. Las salidas ocurre no se incluyen.',
            'Si un CP tiene varias coberturas, verifica la colonia. La información corresponde a las coberturas cargadas actualmente, no necesariamente a las vigentes al crear la guía.',
            "Salidas de Paquetexpress: ".count($entries).". Salidas a domicilio o aliado con CP inválido, sin información o sin cobertura especificada: {$unknown}. Estas salidas requieren revisión y podrían no aparecer en la lista.",
        ];
        foreach( $model->paquetexpressLoads() as $load )
            $notes[] = 'Última carga de '.$load->nombre.': '.$load->cargado_at.' ('.$load->tipo_carga.').';
        return [$headers, $rows, $notes];
    }

    private function downloadExcel(array $headers, array $rows, array $notes, $report = 'salidas')
    {
        $export = array_merge([$headers], $rows, [[]]);
        foreach( $notes as $note )
            $export[] = [$note];

        $file = \System\Core\Spreadsheet::create($export);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="reporte-'.$report.'.xlsx"');
        header('Content-Length: '.filesize($file));
        if( readfile($file) === false )
            error_log('Error al enviar el archivo Excel del reporte '.$report);
        if( !unlink($file) )
            error_log('Error al eliminar el archivo temporal del reporte '.$report);
    }

    private function download($report, array $headers, array $rows, array $notes)
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="reporte-'.$report.'.csv"');
        $stream = fopen('php://output', 'wb');
        if( !$stream )
            throw new \RuntimeException('No se pudo generar el archivo CSV.');
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, $headers, ',', '"', '');
        foreach( $rows as $row )
        {
            $safe = array_map(function($value) {
                return preg_match('/^(?:[ \x00-\x1f]*[\x00-\x1f]|[ ]*[=+\-@])/', $value) ? "'".$value : $value;
            }, $row);
            fputcsv($stream, $safe, ',', '"', '');
        }
        fputcsv($stream, [], ',', '"', '');
        foreach( $notes as $note )
            fputcsv($stream, [$note], ',', '"', '');
        fclose($stream);
    }
}
