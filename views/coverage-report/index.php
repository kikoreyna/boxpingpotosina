<?php $template->fill('content') ?>
<div class="card mb-3">
    <div class="card-header"><span class="lead">Reportes</span></div>
    <div class="card-body">
        <div class="row">
            <div class="col-lg-6 mb-3">
                <h5>Salidas por consolidado</h5>
                <p>Rastreo, cobertura, dirección de ocurre o aliado y transportadora.</p>
                <form action="<?= url('reportes-cobertura') ?>" method="get">
                    <input type="hidden" name="reporte" value="salidas">
                    <div class="form-group">
                        <label for="salidas_consolidado">Consolidado</label>
                        <select id="salidas_consolidado" name="consolidado" class="form-control" required>
                            <option value="">Selecciona un consolidado</option>
                            <?php foreach($consolidations as $item): ?>
                            <option value="<?= (int) $item->id ?>" <?= $report === 'salidas' && (string) $item->id === $consolidatedId ? 'selected' : '' ?>><?= htmlspecialchars($item->numero.' — '.$item->cliente) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <button class="btn btn-primary" type="submit">Consultar salidas</button>
                </form>
            </div>
            <?php if( is_super_admin() ): ?>
            <div class="col-lg-6 mb-3">
                <h5>Zona Plus de Paquetexpress</h5>
                <p>Selecciona un cliente o un consolidado. Se revisa el CP del destinatario para domicilio y el del aliado para domicilio aliado; ocurre no se incluye.</p>
                <form action="<?= url('reportes-cobertura') ?>" method="get">
                    <input type="hidden" name="reporte" value="zona_plus">
                    <div class="form-group">
                        <label for="zona_cliente">Cliente</label>
                        <select id="zona_cliente" name="cliente" class="form-control">
                            <option value="">Sin seleccionar</option>
                            <?php foreach($clients as $item): ?>
                            <option value="<?= (int) $item->id ?>" <?= $report === 'zona_plus' && (string) $item->id === $clientId ? 'selected' : '' ?>><?= htmlspecialchars($item->nombre.($item->alias ? ' ('.$item->alias.')' : '')) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="zona_consolidado">O consolidado</label>
                        <select id="zona_consolidado" name="consolidado" class="form-control">
                            <option value="">Sin seleccionar</option>
                            <?php foreach($consolidations as $item): ?>
                            <option value="<?= (int) $item->id ?>" <?= $report === 'zona_plus' && (string) $item->id === $consolidatedId ? 'selected' : '' ?>><?= htmlspecialchars($item->numero.' — '.$item->cliente) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-sm-6">
                            <label for="zona_desde">Fecha de entrada desde</label>
                            <input id="zona_desde" name="desde" type="date" class="form-control" value="<?= htmlspecialchars($from) ?>">
                        </div>
                        <div class="form-group col-sm-6">
                            <label for="zona_hasta">Fecha de entrada hasta</label>
                            <input id="zona_hasta" name="hasta" type="date" class="form-control" value="<?= htmlspecialchars($to) ?>">
                        </div>
                    </div>
                    <p class="small text-muted">El rango es obligatorio al seleccionar un cliente e incluye ambos días. No se aplica al consultar por consolidado.</p>
                    <button class="btn btn-primary" type="submit">Consultar Zona Plus</button>
                </form>
            </div>
            <div class="col-lg-6 mb-3">
                <h5>Peso y medidas por etapa</h5>
                <p>Selecciona un cliente o un consolidado y el rango de fechas de creación de las entradas.</p>
                <form action="<?= url('reportes-cobertura') ?>" method="get">
                    <input type="hidden" name="reporte" value="medidas">
                    <div class="form-group">
                        <label for="medidas_cliente">Cliente</label>
                        <select id="medidas_cliente" name="cliente" class="form-control">
                            <option value="">Sin seleccionar</option>
                            <?php foreach($clients as $item): ?>
                            <option value="<?= (int) $item->id ?>" <?= $report === 'medidas' && (string) $item->id === $clientId ? 'selected' : '' ?>><?= htmlspecialchars($item->nombre.($item->alias ? ' ('.$item->alias.')' : '')) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="medidas_consolidado">O consolidado</label>
                        <select id="medidas_consolidado" name="consolidado" class="form-control">
                            <option value="">Sin seleccionar</option>
                            <?php foreach($consolidations as $item): ?>
                            <option value="<?= (int) $item->id ?>" <?= $report === 'medidas' && (string) $item->id === $consolidatedId ? 'selected' : '' ?>><?= htmlspecialchars($item->numero.' — '.$item->cliente) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="medidas_etapa">Etapa</label>
                        <select id="medidas_etapa" name="etapa" class="form-control">
                            <option value="">Todas las etapas</option>
                            <?php foreach($measureStages as $stageValue => $label): ?>
                            <option value="<?= htmlspecialchars($stageValue) ?>" <?= $report === 'medidas' && $stageValue === $stage ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-sm-6">
                            <label for="medidas_desde">Fecha de entrada desde</label>
                            <input id="medidas_desde" name="desde" type="date" class="form-control" value="<?= $report === 'medidas' ? htmlspecialchars($from) : '' ?>" required>
                        </div>
                        <div class="form-group col-sm-6">
                            <label for="medidas_hasta">Fecha de entrada hasta</label>
                            <input id="medidas_hasta" name="hasta" type="date" class="form-control" value="<?= $report === 'medidas' ? htmlspecialchars($to) : '' ?>" required>
                        </div>
                    </div>
                    <p class="small text-muted">El rango incluye ambos días. Las medidas mostradas son las registradas actualmente.</p>
                    <button class="btn btn-primary" type="submit">Consultar medidas</button>
                </form>
            </div>
            <?php endif ?>
        </div>
    </div>
</div>
<?php if( $error ): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div><?php endif ?>
<?php if( $generated ): ?>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="lead"><?= $report === 'salidas' ? 'Salidas por consolidado' : ($report === 'medidas' ? 'Peso y medidas por etapa' : 'Zona Plus de Paquetexpress') ?> — <?= count($rows) ?> resultados</span>
        <a class="btn btn-outline-success btn-sm" href="<?= htmlspecialchars(url('reportes-cobertura').'?'.http_build_query(array_merge(['reporte' => $report, 'cliente' => $clientId, 'consolidado' => $consolidatedId, 'desde' => $from, 'hasta' => $to, 'formato' => $report === 'zona_plus' ? 'csv' : 'xlsx'], $report === 'medidas' ? ['etapa' => $stage] : []))) ?>">Descargar <?= $report === 'zona_plus' ? 'CSV' : 'Excel' ?></a>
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
                <?php foreach($rows as $row): ?><tr><?php foreach($row as $value): ?><td><?= htmlspecialchars($value) ?></td><?php endforeach ?></tr><?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?php else: ?><div class="card-body text-muted">No se encontraron resultados para la selección.</div><?php endif ?>
</div>
<?php endif ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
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
