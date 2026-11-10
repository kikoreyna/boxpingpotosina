<?php $template->fill('content') ?>
<?php $template->insert('partials/alert') ?>

<div class="card">
    <div class="card-header"><span class="lead">Cobertura por transportadora</span></div>
    <div class="card-body">
        <p>Selecciona la transportadora, el archivo y el tipo de actualización. Si la carga contiene errores, se conserva la información vigente.</p>
        <form id="coverage-upload" action="<?= url('coberturas-transportadoras/guardar') ?>" method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label for="coverage_transport">Transportadora</label>
                <select id="coverage_transport" name="transportadora" class="form-control" required>
                    <option value="" selected disabled>Selecciona una transportadora</option>
                    <?php foreach($transports as $transport): ?>
                    <option value="<?= (int) $transport->id ?>"><?= htmlspecialchars($transport->nombre) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="form-group">
                <label for="coverage_file">Archivo de cobertura</label>
                <input type="file" id="coverage_file" name="archivo" accept=".csv,.xlsx" class="form-control-file" required>
                <small class="form-text text-muted">CSV para cualquier transportadora; XLSX únicamente en el formato original de Paquetexpress. Máximo 16 MB; límite del servidor: <?= htmlspecialchars(ini_get('upload_max_filesize')) ?>.</small>
            </div>
            <div class="form-group">
                <label for="coverage_mode">Tipo de actualización</label>
                <select id="coverage_mode" name="modo" class="form-control" required>
                    <option value="completo">Completa: reemplazar toda la cobertura</option>
                    <option value="parcial">Parcial: reemplazar todos los registros de los códigos postales incluidos</option>
                </select>
            </div>
            <fieldset id="csv_config" disabled hidden>
                <legend class="h6">Configuración del CSV</legend>
                <div class="form-row">
                    <div class="form-group col-sm-6">
                        <label for="csv_separator">Separador</label>
                        <select id="csv_separator" name="separador" class="form-control">
                            <option value="coma">Coma</option><option value="punto_coma">Punto y coma</option><option value="tabulador">Tabulación</option>
                        </select>
                    </div>
                    <div class="form-group col-sm-6">
                        <label for="csv_encoding">Codificación</label>
                        <select id="csv_encoding" name="codificacion" class="form-control">
                            <option value="UTF-8">UTF-8</option><option value="Windows-1252">Windows-1252</option>
                        </select>
                    </div>
                </div>
                <p class="small text-muted">Selecciona la columna de cada dato. Código postal y al menos cobertura o días son obligatorios. Los códigos de menos de 5 dígitos se completan con ceros a la izquierda. La configuración se guarda al completar la carga.</p>
                <div id="csv_header_error" class="text-danger mb-2" role="alert" hidden></div>
                <div class="form-row">
                    <?php foreach(['postal' => 'Código postal', 'cobertura' => 'Cobertura', 'dias' => 'Días de entrega', 'ciudad' => 'Ciudad / destino', 'colonia' => 'Colonia', 'municipio' => 'Municipio', 'estado' => 'Estado', 'sucursal' => 'Sucursal', 'plaza' => 'Plaza'] as $field => $label): ?>
                    <div class="form-group col-sm-4">
                        <label for="csv_<?= $field ?>"><?= $label ?></label>
                        <select id="csv_<?= $field ?>" name="columnas[<?= $field ?>]" data-field="<?= $field ?>" class="form-control csv-column">
                            <option value="">No disponible</option>
                        </select>
                    </div>
                    <?php endforeach ?>
                </div>
            </fieldset>
            <button type="submit" class="btn btn-primary">Actualizar cobertura</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead><tr><th>TRANSPORTADORA</th><th>ARCHIVO</th><th>REGISTROS</th><th>FECHA DE CARGA</th></tr></thead>
            <tbody>
            <?php foreach($loads as $load): ?>
            <tr>
                <td><?= htmlspecialchars($load->transportadora_nombre) ?></td>
                <td><?= htmlspecialchars($load->archivo) ?></td>
                <td><?= (int) $load->registros ?></td>
                <td><?= htmlspecialchars($load->cargado_at) ?></td>
            </tr>
            <?php endforeach ?>
            <?php if( !$loads ): ?>
            <tr><td colspan="4" class="text-muted">Aún no se ha cargado cobertura.</td></tr>
            <?php endif ?>
            </tbody>
        </table>
    </div>
</div>
<div class="card mt-4">
    <div class="card-header"><span class="lead">Columnas visibles en la consulta</span></div>
    <div class="card-body">
        <p>Selecciona las columnas que aparecerán para cada transportadora en el modal de cobertura de la guía. Esto no modifica los datos importados ni requiere cargar otro archivo.</p>
        <?php foreach($transports as $transport): ?>
        <?php $selectedColumns = $displayConfigurations[$transport->id] ?? \Models\TransportCoverage::DEFAULT_DISPLAY_COLUMNS ?>
        <details class="border rounded p-3 mb-2">
            <summary><?= htmlspecialchars($transport->nombre) ?></summary>
            <form action="<?= url('coberturas-transportadoras/guardar-vista') ?>" method="post" class="mt-3">
                <input type="hidden" name="transportadora" value="<?= (int) $transport->id ?>">
                <div class="form-row">
                    <?php foreach(\Models\TransportCoverage::DISPLAY_COLUMNS as $field => $label): ?>
                    <div class="col-sm-4 mb-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="columnas[]" id="display_<?= (int) $transport->id ?>_<?= $field ?>" value="<?= $field ?>" <?= in_array($field, $selectedColumns, true) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="display_<?= (int) $transport->id ?>_<?= $field ?>"><?= htmlspecialchars($label) ?></label>
                        </div>
                    </div>
                    <?php endforeach ?>
                </div>
                <button type="submit" class="btn btn-primary btn-sm mt-2">Guardar columnas</button>
            </form>
        </details>
        <?php endforeach ?>
        <?php if( !$transports ): ?><p class="text-muted mb-0">No hay transportadoras registradas.</p><?php endif ?>
    </div>
</div>
<script id="coverage-configurations" type="application/json"><?= json_encode($configurations, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?></script>
<script src="<?= asset('js/coverage-upload.js?v=1.0') ?>" defer></script>
<?php $template->stop() ?>
<?php $template->expand('layouts/main') ?>
