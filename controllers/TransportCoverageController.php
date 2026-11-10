<?php namespace Controllers;

use Models\Transport;
use Models\TransportCoverage;
use System\Core\Controller;

class TransportCoverageController extends Controller
{
    public function index()
    {
        $transports = (new Transport)->whereUpLow('nombre', '=', 'PAQUETEXPRESS');
        $loads = (new TransportCoverage)->loads();
        return view('transport-coverage/index', compact('transports', 'loads'));
    }

    public function store()
    {
        $transports = (new Transport)->whereUpLow('nombre', '=', 'PAQUETEXPRESS');
        if( count($transports) !== 1 )
        {
            $this->message(['danger', 'Debe existir exactamente una transportadora llamada Paquetexpress.']);
            return redirect('coberturas-transportadoras');
        }

        if( !isset($_FILES['archivo']) || $_FILES['archivo']['error'] !== UPLOAD_ERR_OK )
        {
            $this->message(['danger', 'No se pudo recibir el Excel. Verifica que el archivo no exceda el límite de carga del servidor.']);
            return redirect('coberturas-transportadoras');
        }
        $upload = $_FILES['archivo'];
        if( !is_uploaded_file($upload['tmp_name']) || strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION)) !== 'xlsx' || $upload['size'] > 16 * 1024 * 1024 )
        {
            $this->message(['danger', 'Selecciona un archivo XLSX válido de hasta 16 MB.']);
            return redirect('coberturas-transportadoras');
        }

        try {
            $filename = mb_substr(basename(str_replace('\\', '/', $upload['name'])), 0, 255, 'UTF-8');
            $count = (new TransportCoverage)->replace($transports[0]->id, $upload['tmp_name'], $filename, session_get('user', 'id'));
            $this->message(['success', "Cobertura Paquetexpress actualizada: {$count} registros importados."]);
        }
        catch( \PDOException $exception )
        {
            error_log('Error al importar cobertura Paquetexpress: '.$exception->getMessage());
            $this->message(['danger', 'No se pudo actualizar la cobertura; revisa el registro de errores.']);
        }
        catch( \RuntimeException $exception )
        {
            error_log('Error al importar cobertura Paquetexpress: '.$exception->getMessage());
            $this->message(['danger', 'No se actualizó la cobertura: '.$exception->getMessage()]);
        }
        catch( \Throwable $exception )
        {
            error_log('Error al importar cobertura Paquetexpress: '.$exception->getMessage());
            $this->message(['danger', 'No se pudo actualizar la cobertura; revisa el registro de errores.']);
        }
        return redirect('coberturas-transportadoras');
    }
}
