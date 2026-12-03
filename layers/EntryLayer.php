<?php namespace Layers;

class EntryLayer extends \System\Core\Layer
{
    static public function run( $action )
    {
        if( in_array($action, ['quickScanSelect', 'quickScan', 'storeQuickScan'], true)
            && self::only(['bodega_usa', 'bodega_mex']) )
            return;
        if(! self::only(['administrador','documentador']) )
            return redirect('signout');
    }
}