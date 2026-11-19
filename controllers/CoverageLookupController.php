<?php namespace Controllers;

use Models\TransportCoverage;
use System\Core\Controller;

class CoverageLookupController extends Controller
{
    public function index()
    {
        $params = $this->request->all('get');
        $submitted = array_key_exists('postal', $params);
        $postal = $params['postal'] ?? '';
        $coverageError = '';
        $coverageLoads = [];
        $coverageResults = [];
        $coverageDisplayConfigurations = [];

        if( $submitted )
        {
            if( !is_string($postal) || !preg_match('/^[0-9]{5}$/', trim($postal)) )
                $coverageError = 'El código postal debe contener 5 dígitos.';
            else
            {
                $postal = trim($postal);
                $model = new TransportCoverage;
                $coverageLoads = $model->loads();
                $coverageResults = $model->findByPostal($postal);
                $coverageDisplayConfigurations = $model->displayConfigurations();
            }
        }
        if( !is_string($postal) ) $postal = '';

        return view('coverage-lookup/index', compact('postal', 'submitted', 'coverageError', 'coverageLoads', 'coverageResults', 'coverageDisplayConfigurations'));
    }
}
