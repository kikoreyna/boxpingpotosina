<?php $template->fill('content') ?>
<?php $template->insert('partials/validation') ?>
<?php $template->insert('partials/alert') ?>

<div class="card">
    <div class="card-header"><span class="lead">Editar aliado de domicilio</span></div>
    <div class="card-body">
        <form action="<?= url('aliados-domicilio/actualizar/'.$ally->id) ?>" method="post">
            <div class="form-row">
                <div class="form-group col-sm-6">
                    <label>Nombre</label>
                    <input name="nombre" type="text" maxlength="100" value="<?= htmlspecialchars($ally->nombre) ?>" class="form-control" required>
                </div>
                <div class="form-group col-sm-6">
                    <label>Teléfono</label>
                    <input name="telefono" type="text" maxlength="40" value="<?= htmlspecialchars((string) $ally->telefono) ?>" class="form-control">
                </div>
                <div class="form-group col-sm-8">
                    <label>Dirección</label>
                    <input name="direccion" type="text" maxlength="180" value="<?= htmlspecialchars($ally->direccion) ?>" class="form-control" required>
                </div>
                <div class="form-group col-sm-4">
                    <label>Código postal</label>
                    <input name="postal" type="text" maxlength="12" value="<?= htmlspecialchars($ally->postal) ?>" class="form-control" required>
                </div>
                <div class="form-group col-sm-4">
                    <label>Ciudad</label>
                    <input name="ciudad" type="text" maxlength="80" value="<?= htmlspecialchars($ally->ciudad) ?>" class="form-control" required>
                </div>
                <div class="form-group col-sm-4">
                    <label>Estado</label>
                    <input name="estado" type="text" maxlength="80" value="<?= htmlspecialchars($ally->estado) ?>" class="form-control" required>
                </div>
                <div class="form-group col-sm-4">
                    <label>País</label>
                    <input name="pais" type="text" maxlength="40" value="<?= htmlspecialchars($ally->pais) ?>" class="form-control" required>
                </div>
            </div>
            <div class="form-group">
                <label class="d-block">Transportadoras permitidas</label>
                <?php foreach($transports as $transport): ?>
                <?php $checked = in_array((int) $transport->id, $ally->transportadora_ids, true) ? 'checked' : '' ?>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="transportadoras[]" id="transport_<?= $transport->id ?>" value="<?= $transport->id ?>" <?= $checked ?>>
                    <label class="form-check-label" for="transport_<?= $transport->id ?>"><?= htmlspecialchars($transport->nombre) ?></label>
                </div>
                <?php endforeach ?>
            </div>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="activo" value="1" id="activo" <?= $ally->activo ? 'checked' : '' ?>>
                <label class="form-check-label" for="activo">Activo</label>
            </div>
            <button class="btn btn-warning" type="submit">Actualizar aliado</button>
            <a href="<?= url('aliados-domicilio') ?>" class="btn btn-secondary">Cancelar</a>
        </form>
    </div>
</div>
<?php $template->stop() ?>
<?php $template->expand('layouts/main') ?>
