<?php namespace Layers;

use System\Core\Layer;

class TransportCoverageLayer extends Layer
{
    static public function run($action)
    {
        if( !self::only(['administrador', 'documentador']) )
        {
            redirect('signout');
            exit;
        }
    }
}
