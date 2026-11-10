<?php namespace Controllers;

use System\Core\Controller;
use Models\HomeAlly;
use Models\Transport;

class HomeAllyController extends Controller
{
    public function index()
    {
        $allies = (new HomeAlly)->allWithTransports();
        return view('home-ally/index', compact('allies'));
    }

    public function create()
    {
        $transports = (new Transport)->all('ASC');
        return view('home-ally/create', compact('transports'));
    }

    public function store()
    {
        $data = $this->getData();
        if( !$this->isValidData($data) )
        {
            $this->message(['danger', 'Completa los datos obligatorios y verifica la longitud de los campos']);
            return back();
        }
        $transportIds = $this->getTransportIds();
        if( is_null($transportIds) || !$transportIds )
        {
            $this->message(['danger', 'Selecciona al menos una transportadora válida']);
            return back();
        }
        if( !$this->allTransportsExist($transportIds) )
        {
            $this->message(['danger', 'Una o más transportadoras no son válidas']);
            return back();
        }

        (new HomeAlly)->saveWithTransports($data, $transportIds);
        $this->message(['success', 'Aliado de domicilio registrado']);
        return redirect('aliados-domicilio');
    }

    public function edit($id = null)
    {
        $model = new HomeAlly;
        $ally = $model->find($id);
        if( !$ally )
            return redirect('aliados-domicilio');

        $ally->transportadora_ids = $model->withTransports($id);
        $transports = (new Transport)->all('ASC');
        return view('home-ally/edit', compact('ally', 'transports'));
    }

    public function update($id = null)
    {
        $model = new HomeAlly;
        if( !$model->find($id) )
            return redirect('aliados-domicilio');

        $data = $this->getData();
        if( !$this->isValidData($data) )
        {
            $this->message(['danger', 'Completa los datos obligatorios y verifica la longitud de los campos']);
            return back();
        }
        $transportIds = $this->getTransportIds();
        if( is_null($transportIds) || !$transportIds )
        {
            $this->message(['danger', 'Selecciona al menos una transportadora válida']);
            return back();
        }
        if( !$this->allTransportsExist($transportIds) )
        {
            $this->message(['danger', 'Una o más transportadoras no son válidas']);
            return back();
        }

        $model->saveWithTransports($data, $transportIds, (int) $id);
        $this->message(['success', 'Aliado de domicilio actualizado']);
        return redirect('aliados-domicilio');
    }

    public function delete($id = null)
    {
        $model = new HomeAlly;
        if( !$model->find($id) )
            return redirect('aliados-domicilio');

        if( $model->isUsedByWayout($id) )
            $this->message(['danger', 'No se puede eliminar el aliado porque está asignado a una salida']);
        elseif( $model->deleteWithTransports($id) )
            $this->message(['success', 'Aliado de domicilio eliminado']);
        else
            $this->message(['danger', 'Error al eliminar el aliado de domicilio']);

        return redirect('aliados-domicilio');
    }

    private function getData()
    {
        $post = $this->request->all();
        return [
            'nombre' => trim((string) ($post['nombre'] ?? '')),
            'direccion' => trim((string) ($post['direccion'] ?? '')),
            'postal' => trim((string) ($post['postal'] ?? '')),
            'ciudad' => trim((string) ($post['ciudad'] ?? '')),
            'estado' => trim((string) ($post['estado'] ?? '')),
            'pais' => trim((string) ($post['pais'] ?? '')),
            'telefono' => trim((string) ($post['telefono'] ?? '')),
            'activo' => $this->request->has('activo') ? 1 : 0,
        ];
    }

    private function isValidData(array $data)
    {
        $limits = [
            'nombre' => 100,
            'direccion' => 180,
            'postal' => 12,
            'ciudad' => 80,
            'estado' => 80,
            'pais' => 40,
            'telefono' => 40,
        ];

        foreach( $limits as $field => $limit )
        {
            if( strlen($data[$field]) > $limit || ($field !== 'telefono' && $data[$field] === '') )
                return false;
        }

        return true;
    }

    private function getTransportIds()
    {
        $ids = $this->request->has('transportadoras')
            ? $this->request->get('transportadoras')
            : [];
        if( !is_array($ids) )
            return null;

        foreach( $ids as $id )
        {
            if( !is_scalar($id) || !ctype_digit((string) $id) )
                return null;
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    private function allTransportsExist(array $ids)
    {
        $model = new Transport;
        foreach( $ids as $id )
        {
            if( !$model->find($id) )
                return false;
        }
        return true;
    }
}
