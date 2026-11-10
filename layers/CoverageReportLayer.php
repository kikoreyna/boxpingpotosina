<?php namespace Layers;

use System\Core\Layer;

class CoverageReportLayer extends Layer
{
    static public function run($action)
    {
        if( !self::only(['superadministrador']) )
        {
            redirect('signout');
            exit;
        }
    }
}
