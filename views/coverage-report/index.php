<?php $template->fill('content') ?>
<?php $activeReport = in_array($report, ['observaciones', 'complementario', 'entradas_mex'], true) || (is_super_admin() && in_array($report, ['zona_plus', 'medidas'], true)) ? $report : 'salidas' ?>
<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="lead">Reportes</span>
        <button class="btn btn-outline-secondary btn-sm" type="button" data-toggle="collapse" data-target="#report-filters" aria-expanded="true" aria-controls="report-filters">Mostrar / ocultar filtros</button>
    </div>
    <div id="report-filters" class="collapse show">
        <div class="card-body py-3">
            <ul class="nav nav-tabs mb-3" role="tablist">
                <li class="nav-item">
                    <a class="nav-link <?= $activeReport === 'salidas' ? 'active' : '' ?>" id="tab-salidas" data-toggle="tab" href="#filtros-salidas" role="tab" aria-controls="filtros-salidas" aria-selected="<?= $activeReport === 'salidas' ? 'true' : 'false' ?>">Salidas</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activeReport === 'observaciones' ? 'active' : '' ?>" id="tab-observaciones" data-toggle="tab" href="#filtros-observaciones" role="tab" aria-controls="filtros-observaciones" aria-selected="<?= $activeReport === 'observaciones' ? 'true' : 'false' ?>">Observaciones</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activeReport === 'entradas_mex' ? 'active' : '' ?>" id="tab-entradas-mex" data-toggle="tab" href="#filtros-entradas-mex" role="tab" aria-controls="filtros-entradas-mex" aria-selected="<?= $activeReport === 'entradas_mex' ? 'true' : 'false' ?>">Entradas Bodega MEX</a>
                </li>
                <?php if( is_super_admin() ): ?>
                <li class="nav-item">
                    <a class="nav-link <?= $activeReport === 'zona_plus' ? 'active' : '' ?>" id="tab-zona" data-toggle="tab" href="#filtros-zona" role="tab" aria-controls="filtros-zona" aria-selected="<?= $activeReport === 'zona_plus' ? 'true' : 'false' ?>">Zona Plus</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $activeReport === 'medidas' ? 'active' : '' ?>" id="tab-medidas" data-toggle="tab" href="#filtros-medidas" role="tab" aria-controls="filtros-medidas" aria-selected="<?= $activeReport === 'medidas' ? 'true' : 'false' ?>">Peso y medidas</a>
                </li>
                <?php endif ?>
                <li class="nav-item">
                    <a class="nav-link <?= $activeReport === 'complementario' ? 'active' : '' ?>" id="tab-complementario" data-toggle="tab" href="#filtros-complementario" role="tab" aria-controls="filtros-complementario" aria-selected="<?= $activeReport === 'complementario' ? 'true' : 'false' ?>">Peso y medidas complementarias</a>
                </li>
            </ul>
            <div class="tab-content">
            <div class="tab-pane <?= $activeReport === 'salidas' ? 'active' : '' ?>" id="filtros-salidas" role="tabpanel" aria-labelledby="tab-salidas">
                <p class="small text-muted mb-2">Rastreo, cobertura, dirección de ocurre o aliado y transportadora.</p>
                <form action="<?= url('reportes-cobertura') ?>" method="get">
                    <input type="hidden" name="reporte" value="salidas">
                    <div class="form-row align-items-end">
                    <div class="form-group col-12 col-sm-8 col-lg-4 col-xl-3">
                        <label for="salidas_consolidado" class="small mb-1">Consolidado</label>
                        <select id="salidas_consolidado" name="consolidado" class="form-control form-control-sm" required>
                            <option value="">Selecciona un consolidado</option>
                            <?php foreach($consolidations as $item): ?>
                            <option value="<?= (int) $item->id ?>" <?= $report === 'salidas' && (string) $item->id === $consolidatedId ? 'selected' : '' ?>><?= htmlspecialchars($item->numero.' — '.$item->cliente) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    </div>
                    <button class="btn btn-primary btn-sm" type="submit">Consultar salidas</button>
                </form>
            </div>
            <div class="tab-pane <?= $activeReport === 'observaciones' ? 'active' : '' ?>" id="filtros-observaciones" role="tabpanel" aria-labelledby="tab-observaciones">
                <p class="small text-muted mb-2">Consulta las observaciones de las entradas por cliente o consolidado.</p>
                <form action="<?= url('reportes-cobertura') ?>" method="get">
                    <input type="hidden" name="reporte" value="observaciones">
                    <div class="form-row align-items-end">
                    <div class="form-group col-12 col-sm-6 col-lg-3">
                        <label for="observaciones_cliente" class="small mb-1">Cliente</label>
                        <select id="observaciones_cliente" name="cliente" class="form-control form-control-sm">
                            <option value="">Sin seleccionar</option>
                            <?php foreach($clients as $item): ?>
                            <option value="<?= (int) $item->id ?>" <?= $report === 'observaciones' && (string) $item->id === $clientId ? 'selected' : '' ?>><?= htmlspecialchars($item->nombre.($item->alias ? ' ('.$item->alias.')' : '')) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="form-group col-12 col-sm-6 col-lg-3">
                        <label for="observaciones_consolidado" class="small mb-1">O consolidado</label>
                        <select id="observaciones_consolidado" name="consolidado" class="form-control form-control-sm">
                            <option value="">Sin seleccionar</option>
                            <?php foreach($consolidations as $item): ?>
                            <option value="<?= (int) $item->id ?>" <?= $report === 'observaciones' && (string) $item->id === $consolidatedId ? 'selected' : '' ?>><?= htmlspecialchars($item->numero.' — '.$item->cliente) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="form-group col-12 col-sm-6 col-lg-3">
                        <label for="observaciones_desde" class="small mb-1">Fecha de entrada desde</label>
                        <input id="observaciones_desde" name="desde" type="date" class="form-control form-control-sm" value="<?= $report === 'observaciones' ? htmlspecialchars($from) : '' ?>">
                    </div>
                    <div class="form-group col-12 col-sm-6 col-lg-3">
                        <label for="observaciones_hasta" class="small mb-1">Fecha de entrada hasta</label>
                        <input id="observaciones_hasta" name="hasta" type="date" class="form-control form-control-sm" value="<?= $report === 'observaciones' ? htmlspecialchars($to) : '' ?>">
                    </div>
                    </div>
                    <p class="small text-muted mb-2">El rango es opcional, filtra por fecha de creación de entrada e incluye ambos días. Si lo usas, selecciona ambas fechas.</p>
                    <button class="btn btn-primary btn-sm" type="submit">Consultar observaciones</button>
                </form>
            </div>
            <div class="tab-pane <?= $activeReport === 'entradas_mex' ? 'active' : '' ?>" id="filtros-entradas-mex" role="tabpanel" aria-labelledby="tab-entradas-mex">
                <p class="small text-muted mb-2">Consulta las guías recibidas en Bodega MEX, por bodega, cliente y fecha de recepción.</p>
                <form action="<?= url('reportes-cobertura') ?>" method="get">
                    <input type="hidden" name="reporte" value="entradas_mex">
                    <div class="form-row align-items-end">
                        <div class="form-group col-12 col-sm-6 col-lg-3">
                            <label for="entradas_mex_bodega" class="small mb-1">Bodega MEX</label>
                            <select id="entradas_mex_bodega" name="bodega" class="form-control form-control-sm" required>
                                <option value="">Selecciona una bodega</option>
                                <?php foreach($depots as $item): ?>
                                <option value="<?= (int) $item->id ?>" <?= $report === 'entradas_mex' && (string) $item->id === $depotId ? 'selected' : '' ?>><?= htmlspecialchars($item->nombre) ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="form-group col-12 col-sm-6 col-lg-3">
                            <label for="entradas_mex_cliente" class="small mb-1">Cliente</label>
                            <select id="entradas_mex_cliente" name="cliente" class="form-control form-control-sm">
                                <option value="">Todos los clientes</option>
                                <?php foreach($clients as $item): ?>
                                <option value="<?= (int) $item->id ?>" <?= $report === 'entradas_mex' && (string) $item->id === $clientId ? 'selected' : '' ?>><?= htmlspecialchars($item->nombre.($item->alias ? ' ('.$item->alias.')' : '')) ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="form-group col-12 col-sm-6 col-lg-3">
                            <label for="entradas_mex_desde" class="small mb-1">Fecha de entrada desde</label>
                            <input id="entradas_mex_desde" name="desde" type="date" class="form-control form-control-sm" value="<?= $report === 'entradas_mex' ? htmlspecialchars($from) : '' ?>" required>
                        </div>
                        <div class="form-group col-12 col-sm-6 col-lg-3">
                            <label for="entradas_mex_hasta" class="small mb-1">Fecha de entrada hasta</label>
                            <input id="entradas_mex_hasta" name="hasta" type="date" class="form-control form-control-sm" value="<?= $report === 'entradas_mex' ? htmlspecialchars($to) : '' ?>" required>
                        </div>
                    </div>
                    <p class="small text-muted mb-2">El rango incluye ambos días y usa la fecha de recepción registrada de la guía.</p>
                    <button class="btn btn-primary btn-sm" type="submit">Consultar entradas MEX</button>
                </form>
            </div>
            <?php if( is_super_admin() ): ?>
            <div class="tab-pane <?= $activeReport === 'zona_plus' ? 'active' : '' ?>" id="filtros-zona" role="tabpanel" aria-labelledby="tab-zona">
                <p class="small text-muted mb-2">Selecciona un cliente o un consolidado. Se revisa el CP del destinatario para domicilio y el del aliado para domicilio aliado; ocurre no se incluye.</p>
                <form action="<?= url('reportes-cobertura') ?>" method="get">
                    <input type="hidden" name="reporte" value="zona_plus">
                    <div class="form-row align-items-end">
                    <div class="form-group col-12 col-sm-6 col-lg-3">
                        <label for="zona_cliente" class="small mb-1">Cliente</label>
                        <select id="zona_cliente" name="cliente" class="form-control form-control-sm">
                            <option value="">Sin seleccionar</option>
                            <?php foreach($clients as $item): ?>
                            <option value="<?= (int) $item->id ?>" <?= $report === 'zona_plus' && (string) $item->id === $clientId ? 'selected' : '' ?>><?= htmlspecialchars($item->nombre.($item->alias ? ' ('.$item->alias.')' : '')) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="form-group col-12 col-sm-6 col-lg-3">
                        <label for="zona_consolidado" class="small mb-1">O consolidado</label>
                        <select id="zona_consolidado" name="consolidado" class="form-control form-control-sm">
                            <option value="">Sin seleccionar</option>
                            <?php foreach($consolidations as $item): ?>
                            <option value="<?= (int) $item->id ?>" <?= $report === 'zona_plus' && (string) $item->id === $consolidatedId ? 'selected' : '' ?>><?= htmlspecialchars($item->numero.' — '.$item->cliente) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="form-group col-12 col-sm-6 col-lg-3">
                        <label for="zona_desde" class="small mb-1">Fecha de entrada desde</label>
                        <input id="zona_desde" name="desde" type="date" class="form-control form-control-sm" value="<?= $report === 'zona_plus' ? htmlspecialchars($from) : '' ?>">
                    </div>
                    <div class="form-group col-12 col-sm-6 col-lg-3">
                        <label for="zona_hasta" class="small mb-1">Fecha de entrada hasta</label>
                        <input id="zona_hasta" name="hasta" type="date" class="form-control form-control-sm" value="<?= $report === 'zona_plus' ? htmlspecialchars($to) : '' ?>">
                    </div>
                    </div>
                    <p class="small text-muted mb-2">El rango es obligatorio al seleccionar un cliente e incluye ambos días. No se aplica al consultar por consolidado.</p>
                    <button class="btn btn-primary btn-sm" type="submit">Consultar Zona Plus</button>
                </form>
            </div>
            <div class="tab-pane <?= $activeReport === 'medidas' ? 'active' : '' ?>" id="filtros-medidas" role="tabpanel" aria-labelledby="tab-medidas">
                <p class="small text-muted mb-2">Selecciona un cliente o un consolidado y el rango de fechas de creación de las entradas.</p>
                <form action="<?= url('reportes-cobertura') ?>" method="get">
                    <input type="hidden" name="reporte" value="medidas">
                    <div class="form-row align-items-end">
                    <div class="form-group col-12 col-sm-6 col-lg-3">
                        <label for="medidas_cliente" class="small mb-1">Cliente</label>
                        <select id="medidas_cliente" name="cliente" class="form-control form-control-sm">
                            <option value="">Sin seleccionar</option>
                            <?php foreach($clients as $item): ?>
                            <option value="<?= (int) $item->id ?>" <?= $report === 'medidas' && (string) $item->id === $clientId ? 'selected' : '' ?>><?= htmlspecialchars($item->nombre.($item->alias ? ' ('.$item->alias.')' : '')) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="form-group col-12 col-sm-6 col-lg-3">
                        <label for="medidas_consolidado" class="small mb-1">O consolidado</label>
                        <select id="medidas_consolidado" name="consolidado" class="form-control form-control-sm">
                            <option value="">Sin seleccionar</option>
                            <?php foreach($consolidations as $item): ?>
                            <option value="<?= (int) $item->id ?>" <?= $report === 'medidas' && (string) $item->id === $consolidatedId ? 'selected' : '' ?>><?= htmlspecialchars($item->numero.' — '.$item->cliente) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="form-group col-12 col-sm-6 col-lg-2">
                        <label for="medidas_etapa" class="small mb-1">Etapa</label>
                        <select id="medidas_etapa" name="etapa" class="form-control form-control-sm">
                            <option value="">Todas las etapas</option>
                            <?php foreach($measureStages as $stageValue => $label): ?>
                            <option value="<?= htmlspecialchars($stageValue) ?>" <?= $report === 'medidas' && $stageValue === $stage ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="form-group col-12 col-sm-6 col-lg-2">
                        <label for="medidas_desde" class="small mb-1">Fecha de entrada desde</label>
                        <input id="medidas_desde" name="desde" type="date" class="form-control form-control-sm" value="<?= $report === 'medidas' ? htmlspecialchars($from) : '' ?>" required>
                    </div>
                    <div class="form-group col-12 col-sm-6 col-lg-2">
                        <label for="medidas_hasta" class="small mb-1">Fecha de entrada hasta</label>
                        <input id="medidas_hasta" name="hasta" type="date" class="form-control form-control-sm" value="<?= $report === 'medidas' ? htmlspecialchars($to) : '' ?>" required>
                    </div>
                    </div>
                    <p class="small text-muted mb-2">El rango incluye ambos días. Las medidas mostradas son las registradas actualmente.</p>
                    <button class="btn btn-primary btn-sm" type="submit">Consultar medidas</button>
                </form>
            </div>
            <?php endif ?>
            <div class="tab-pane <?= $activeReport === 'complementario' ? 'active' : '' ?>" id="filtros-complementario" role="tabpanel" aria-labelledby="tab-complementario">
                <p class="small text-muted mb-2">Selecciona un cliente o un consolidado. El rango de fechas de creación de entrada es obligatorio por cliente y opcional por consolidado.</p>
                <form action="<?= url('reportes-cobertura') ?>" method="get">
                    <input type="hidden" name="reporte" value="complementario">
                    <div class="form-row align-items-end">
                        <div class="form-group col-12 col-sm-6 col-lg-3">
                            <label for="complementario_cliente" class="small mb-1">Cliente</label>
                            <select id="complementario_cliente" name="cliente" class="form-control form-control-sm">
                                <option value="">Sin seleccionar</option>
                                <?php foreach($clients as $item): ?>
                                <option value="<?= (int) $item->id ?>" <?= $report === 'complementario' && (string) $item->id === $clientId ? 'selected' : '' ?>><?= htmlspecialchars($item->nombre.($item->alias ? ' ('.$item->alias.')' : '')) ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="form-group col-12 col-sm-6 col-lg-3">
                            <label for="complementario_consolidado" class="small mb-1">O consolidado</label>
                            <select id="complementario_consolidado" name="consolidado" class="form-control form-control-sm">
                                <option value="">Sin seleccionar</option>
                                <?php foreach($consolidations as $item): ?>
                                <option value="<?= (int) $item->id ?>" <?= $report === 'complementario' && (string) $item->id === $consolidatedId ? 'selected' : '' ?>><?= htmlspecialchars($item->numero.' — '.$item->cliente) ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="form-group col-12 col-sm-6 col-lg-3">
                            <label for="complementario_desde" class="small mb-1">Fecha de entrada desde</label>
                            <input id="complementario_desde" name="desde" type="date" class="form-control form-control-sm" value="<?= $report === 'complementario' ? htmlspecialchars($from) : '' ?>">
                        </div>
                        <div class="form-group col-12 col-sm-6 col-lg-3">
                            <label for="complementario_hasta" class="small mb-1">Fecha de entrada hasta</label>
                            <input id="complementario_hasta" name="hasta" type="date" class="form-control form-control-sm" value="<?= $report === 'complementario' ? htmlspecialchars($to) : '' ?>">
                        </div>
                    </div>
                    <p class="small text-muted mb-2">Para cada dato se busca primero en la prioridad 1 y, si falta, en las siguientes. Usa «No usar» para excluir etapas. No repitas etapas en una misma lista.</p>
                    <?php foreach(['peso' => 'Peso', 'dimensiones' => 'Dimensiones'] as $priorityKey => $priorityLabel): ?>
                    <?php $priorities = $priorityKey === 'peso' ? ($weightStages ?? array_keys($measureStages)) : ($dimensionStages ?? array_keys($measureStages)) ?>
                    <fieldset>
                        <legend class="small font-weight-bold">Prioridades de <?= strtolower($priorityLabel) ?></legend>
                        <div class="form-row">
                            <?php for($i = 0; $i < count($measureStages); $i++): ?>
                            <div class="form-group col-sm-6 col-lg">
                                <label for="prioridad_<?= $priorityKey ?>_<?= $i ?>" class="small mb-1">Prioridad <?= $i + 1 ?></label>
                                <select id="prioridad_<?= $priorityKey ?>_<?= $i ?>" name="prioridad_<?= $priorityKey ?>[]" class="form-control form-control-sm">
                                    <option value="">No usar</option>
                                    <?php foreach($measureStages as $stageValue => $label): ?>
                                    <option value="<?= htmlspecialchars($stageValue) ?>" <?= ($priorities[$i] ?? '') === $stageValue ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                                    <?php endforeach ?>
                                </select>
                            </div>
                            <?php endfor ?>
                        </div>
                    </fieldset>
                    <?php endforeach ?>
                    <p class="small text-muted mb-2">Si usas un rango, selecciona ambas fechas; incluye ambos días. Se muestran los datos actuales con sus etapas agrupadas, sin conversión de unidades.</p>
                    <button class="btn btn-primary btn-sm" type="submit">Consultar reporte complementario</button>
                </form>
            </div>
            </div>
        </div>
    </div>
</div>
<?php if( $error ): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div><?php endif ?>
<?php if( $generated ): ?>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="lead"><?= $report === 'salidas' ? 'Salidas por consolidado' : ($report === 'medidas' ? 'Peso y medidas por etapa' : ($report === 'complementario' ? 'Peso y medidas complementarias' : ($report === 'observaciones' ? 'Observaciones' : ($report === 'entradas_mex' ? 'Entradas Bodega MEX' : 'Zona Plus de Paquetexpress')))) ?> — <?= count($rows) ?> resultados</span>
        <a class="btn btn-outline-success btn-sm" href="<?= htmlspecialchars(url('reportes-cobertura').'?'.http_build_query(array_merge(['reporte' => $report, 'cliente' => $clientId, 'consolidado' => $consolidatedId, 'desde' => $from, 'hasta' => $to, 'formato' => $report === 'zona_plus' ? 'csv' : 'xlsx'], $report === 'medidas' ? ['etapa' => $stage] : [], $report === 'entradas_mex' ? ['bodega' => $depotId] : [], $report === 'complementario' ? ['prioridad_peso' => $weightStages, 'prioridad_dimensiones' => $dimensionStages] : []))) ?>">Descargar <?= $report === 'zona_plus' ? 'CSV' : 'Excel' ?></a>
    </div>
    <div class="card-body">
        <?php foreach($notes as $note): ?><p class="small text-muted mb-1"><?= htmlspecialchars($note) ?></p><?php endforeach ?>
        <?php if( $report === 'zona_plus' ): ?>
        <p class="small text-muted">Para conservar ceros iniciales, importa los códigos postales como texto en Excel.</p>
        <?php endif ?>
    </div>
    <?php if( $rows ): ?>
    <div class="table-responsive">
        <table class="table table-sm table-bordered mb-0">
            <thead><tr><?php foreach($headers as $header): ?><th><?= htmlspecialchars($header) ?></th><?php endforeach ?></tr></thead>
            <tbody>
                <?php foreach($rows as $row): ?><tr><?php foreach($row as $column => $value): ?><td<?= ($report === 'observaciones' && $column === count($row) - 1) || $report === 'complementario' ? ' class="text-break" style="white-space: pre-wrap;"' : '' ?>><?= htmlspecialchars($value) ?></td><?php endforeach ?></tr><?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?php else: ?><div class="card-body text-muted">No se encontraron resultados para la selección.</div><?php endif ?>
</div>
<?php endif ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const observationDates = [document.getElementById('observaciones_desde'), document.getElementById('observaciones_hasta')]
    function updateObservationDates() {
        const required = observationDates.some(function (input) { return input.value !== '' })
        observationDates.forEach(function (input) { input.required = required })
    }
    observationDates.forEach(function (input) { input.addEventListener('change', updateObservationDates) })
    updateObservationDates()
    const complementaryClient = document.getElementById('complementario_cliente')
    const complementaryDates = [document.getElementById('complementario_desde'), document.getElementById('complementario_hasta')]
    function updateComplementaryDates() {
        const required = complementaryClient.value !== '' || complementaryDates.some(function (input) { return input.value !== '' })
        complementaryDates.forEach(function (input) { input.required = required })
    }
    complementaryClient.addEventListener('change', updateComplementaryDates)
    complementaryDates.forEach(function (input) { input.addEventListener('change', updateComplementaryDates) })
    updateComplementaryDates()
    const client = document.getElementById('zona_cliente')
    const dates = [document.getElementById('zona_desde'), document.getElementById('zona_hasta')]
    if (!client) return
    function updateDates() {
        dates.forEach(function (input) { input.required = client.value !== '' })
    }
    client.addEventListener('change', updateDates)
    updateDates()
})
</script>
<?php $template->stop() ?>
<?php $template->expand('layouts/main') ?>
