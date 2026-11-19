<?php if( $coverageError ): ?>
<p class="text-danger mb-0"><?= htmlspecialchars($coverageError) ?></p>
<?php elseif( !$coverageLoads ): ?>
<p class="text-muted mb-0">No hay información de cobertura cargada. <?php if( is_super_admin() ): ?><a href="<?= url('coberturas-transportadoras') ?>">Cargar archivo</a><?php endif ?></p>
<?php else: ?>
<?php foreach($coverageLoads as $load): ?>
<?php $matches = array_filter($coverageResults, function($result) use ($load) { return (int) $result->transportadora_id === (int) $load->transportadora_id; }) ?>
<?php $displayColumns = $coverageDisplayConfigurations[$load->transportadora_id] ?? \Models\TransportCoverage::DEFAULT_DISPLAY_COLUMNS ?>
<h6><?= htmlspecialchars($load->transportadora_nombre) ?> <small class="text-muted">Última carga <?= $load->tipo_carga === 'parcial' ? 'parcial' : 'completa' ?>: <?= htmlspecialchars($load->cargado_at) ?></small></h6>
<?php if( !$matches ): ?>
<p class="text-muted">Sin información para este código postal en el archivo cargado.</p>
<?php else: ?>
<div class="table-responsive mb-3">
    <table class="table table-sm table-bordered small mb-0">
        <thead><tr><?php foreach($displayColumns as $column): ?><th><?= htmlspecialchars(\Models\TransportCoverage::DISPLAY_COLUMNS[$column]) ?></th><?php endforeach ?></tr></thead>
        <tbody>
        <?php foreach($matches as $result): ?>
        <tr>
            <?php foreach($displayColumns as $column): ?>
            <?php $value = $result->$column; if( $column === 'cobertura' && $value === '' ) $value = 'No especificada'; elseif( $column === 'dias' && $value === '' ) $value = 'No especificados'; elseif( $column === 'actualizado_at' && $value === null ) $value = 'No disponible'; ?>
            <td><?= htmlspecialchars((string) $value) ?></td>
            <?php endforeach ?>
        </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
<?php endif ?>
<?php endforeach ?>
<?php endif ?>
