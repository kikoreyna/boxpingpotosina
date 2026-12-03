<?php $template->fill('content') ?>
<div class="card">
    <div class="card-header"><span class="lead">Escaneo rápido de cajas</span></div>
    <div class="card-body">
        <p>Consolidado: <strong><?= htmlspecialchars($consolidated->numero, ENT_QUOTES, 'UTF-8') ?></strong><br>
        Cliente: <strong><?= htmlspecialchars($consolidated->cliente_nombre, ENT_QUOTES, 'UTF-8') ?></strong></p>
        <form action="<?= url('entradas/guardar_escaneo/'.$consolidated->id) ?>" method="post" autocomplete="off">
            <div class="form-group">
                <label for="observacion">Observación opcional para la siguiente caja</label>
                <input type="text" class="form-control" id="observacion" name="observacion" maxlength="2000">
            </div>
            <div class="sticky-top" role="status" aria-live="polite">
                <?php $template->insert('partials/alert') ?>
            </div>
            <div class="form-group">
                <label for="numero">Escanear número de entrada</label>
                <input type="text" class="form-control" id="numero" name="numero" maxlength="48" autofocus required>
                <small class="form-text text-muted">El lector debe enviar Enter al terminar el escaneo.</small>
            </div>
            <button type="submit" class="btn btn-success">Guardar entrada</button>
            <a href="<?= url('entradas/escaneo') ?>" class="btn btn-secondary">Cambiar consolidado</a>
        </form>
    </div>
</div>
<?php $template->stop() ?>
<?php $template->expand('layouts/navless') ?>
