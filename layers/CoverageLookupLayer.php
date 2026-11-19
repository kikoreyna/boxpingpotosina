<?php namespace Layers;

use System\Core\Layer;

class CoverageLookupLayer extends Layer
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
