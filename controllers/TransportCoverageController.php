<?php namespace Controllers;

use Models\Transport;
use Models\TransportCoverage;
use System\Core\Controller;

class TransportCoverageController extends Controller
{
    public function index()
    {
        $transportModel = new Transport;
        $transports = $transportModel->allForCoverage();
        $coverageModel = new TransportCoverage;
        $loads = $coverageModel->loads();
        $configurations = $coverageModel->configurations();
        $displayConfigurations = $coverageModel->displayConfigurations();
        return view('transport-coverage/index', compact('transports', 'loads', 'configurations', 'displayConfigurations'));
    }

    public function saveDisplay()
    {
        $post = $this->request->all();
        $id = $post['transportadora'] ?? null;
        if( !is_string($id) || !ctype_digit($id) || (int) $id < 1 || !(new Transport)->find((int) $id) )
        {
            $this->message(['danger', 'Selecciona una transportadora válida.']);
            return redirect('coberturas-transportadoras');
        }
        try {
            (new TransportCoverage)->saveDisplayColumns((int) $id, $post['columnas'] ?? []);
            $this->message(['success', 'Se guardaron las columnas visibles de la transportadora.']);
        }
        catch( \PDOException $exception )
        {
            error_log('Error al guardar columnas de cobertura: '.$exception->getMessage());
            $this->message(['danger', 'No se pudieron guardar las columnas; revisa el registro de errores.']);
        }
        catch( \RuntimeException $exception )
        {
            $this->message(['danger', $exception->getMessage()]);
        }
        return redirect('coberturas-transportadoras');
    }

    public function store()
    {
        $selectedId = $this->request->has('transportadora') ? $this->request->get('transportadora') : null;
        if( !is_string($selectedId) || !ctype_digit($selectedId) || (int) $selectedId < 1 )
        {
            $this->message(['danger', 'Selecciona una transportadora válida.']);
            return redirect('coberturas-transportadoras');
        }

        $transport = (new Transport)->find((int) $selectedId);
        if( !$transport )
        {
            $this->message(['danger', 'La transportadora seleccionada no existe.']);
            return redirect('coberturas-transportadoras');
        }
        $post = $this->request->all();
        $mode = $post['modo'] ?? '';
        if( !is_string($mode) || !in_array($mode, ['completo', 'parcial'], true) )
        {
            $this->message(['danger', 'Selecciona un tipo de actualización válido.']);
            return redirect('coberturas-transportadoras');
        }

        if( !isset($_FILES['archivo']) || $_FILES['archivo']['error'] !== UPLOAD_ERR_OK )
        {
            $this->message(['danger', 'No se pudo recibir el archivo. Verifica que no exceda el límite de carga del servidor.']);
            return redirect('coberturas-transportadoras');
        }
        $upload = $_FILES['archivo'];
        $extension = strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION));
        if( !is_uploaded_file($upload['tmp_name']) || !in_array($extension, ['xlsx', 'csv'], true) || $upload['size'] > 16 * 1024 * 1024 )
        {
            $this->message(['danger', 'Selecciona un archivo CSV o XLSX válido de hasta 16 MB.']);
            return redirect('coberturas-transportadoras');
        }

        try {
            $config = null;
            if( $extension === 'xlsx' )
            {
                if( strtoupper(trim($transport->nombre)) !== 'PAQUETEXPRESS' )
                    throw new \RuntimeException('El formato XLSX está disponible únicamente para Paquetexpress. Para otras transportadoras utiliza CSV.');
                $reader = function() use ($upload) { return \System\Core\PaquetexpressCoverageReader::rows($upload['tmp_name']); };
            }
            else
            {
                $mapping = $post['columnas'] ?? [];
                $separators = ['coma' => ',', 'punto_coma' => ';', 'tabulador' => "\t"];
                $separatorKey = $post['separador'] ?? '';
                $encoding = $post['codificacion'] ?? '';
                if( !is_array($mapping) || !is_string($separatorKey) || !isset($separators[$separatorKey]) || !is_string($encoding) )
                    throw new \RuntimeException('Selecciona una configuración de CSV válida.');
                $config = ['columnas' => $mapping, 'separador' => $separatorKey, 'codificacion' => $encoding];
                $separator = $separators[$separatorKey];
                $reader = function() use ($upload, $mapping, $separator, $encoding) {
                    return \System\Core\CsvCoverageReader::rows($upload['tmp_name'], $mapping, $separator, $encoding);
                };
            }
            $filename = mb_substr(basename(str_replace('\\', '/', $upload['name'])), 0, 255, 'UTF-8');
            $count = (new TransportCoverage)->import($selectedId, $reader, $filename, session_get('user', 'id'), $mode, $config);
            $this->message(['success', "Cobertura de {$transport->nombre} actualizada: {$count} registros importados."]);
        }
        catch( \PDOException $exception )
        {
            error_log('Error al importar cobertura: '.$exception->getMessage());
            $this->message(['danger', 'No se pudo actualizar la cobertura; revisa el registro de errores.']);
        }
        catch( \RuntimeException $exception )
        {
            error_log('Error al importar cobertura: '.$exception->getMessage());
            $this->message(['danger', 'No se actualizó la cobertura: '.$exception->getMessage()]);
        }
        catch( \Throwable $exception )
        {
            error_log('Error al importar cobertura: '.$exception->getMessage());
            $this->message(['danger', 'No se pudo actualizar la cobertura; revisa el registro de errores.']);
        }
        return redirect('coberturas-transportadoras');
    }
}
