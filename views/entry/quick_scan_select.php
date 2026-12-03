<?php $template->fill('content') ?>
<?php $template->insert('partials/alert') ?>
<div class="card">
    <div class="card-header"><span class="lead">Escaneo rápido: seleccionar consolidado</span></div>
    <div class="card-body">
        <?php if( $recent_only ): ?>
        <p class="text-muted">Se muestran los consolidados abiertos creados durante el último mes hasta hoy.</p>
        <?php endif ?>
        <?php if( !$consolidated ): ?>
        <p>No hay consolidados abiertos de clientes con escaneo rápido habilitado<?= $recent_only ? ' en este periodo' : '' ?>.</p>
        <?php else: ?>
        <div class="list-group">
            <?php foreach( $consolidated as $item ): ?>
            <a class="list-group-item list-group-item-action" href="<?= url('entradas/escanear/'.$item->id) ?>">
                <?= htmlspecialchars($item->numero, ENT_QUOTES, 'UTF-8') ?> — <?= htmlspecialchars($item->cliente_nombre, ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($item->cliente_alias, ENT_QUOTES, 'UTF-8') ?>)
            </a>
            <?php endforeach ?>
        </div>
        <?php endif ?>
    </div>
</div>
<?php $template->stop() ?>
<?php $template->expand('layouts/navless') ?>
