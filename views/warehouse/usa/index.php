<?php $template->fill('content') ?>
<?php $template->insert('partials/alert') ?>
<?php $template->insert('partials/validation') ?>
<div class="card">
    <div class="card-header">
        <span class="lead">Bodega USA | Entrada</span>
        <a href="<?= url('entradas/escaneo') ?>" class="btn btn-success btn-sm float-right">Escaneo rápido de consolidado</a>
    </div>
    <div class="card-body">
        <form id="frm-registrar" action="<?= url('bodega/registrar/numero/entrada') ?>" method="post" autocomplete="off">
            <div class="form-group">
                <label class="d-block">Tipo de entrada</label>
                <div class="custom-control custom-radio custom-control-inline">
                    <input type="radio" id="modo-medidas" name="modo" value="medidas" class="custom-control-input" <?= $mode === 'medidas' ? 'checked' : '' ?>>
                    <label class="custom-control-label" for="modo-medidas">Con peso y medidas</label>
                </div>
                <div class="custom-control custom-radio custom-control-inline">
                    <input type="radio" id="modo-escaneo" name="modo" value="escaneo" class="custom-control-input" <?= $mode === 'escaneo' ? 'checked' : '' ?>>
                    <label class="custom-control-label" for="modo-escaneo">Solo escanear (recibido)</label>
                </div>
            </div>
            <div class="form-group">
                <label>Numero de guia</label>
                <input type="text" class="form-control" name="numero" autofocus required>
            </div>
            <div class="form-group">
                <label for="">Observaciones</label>
                <textarea name="observaciones" id="observaciones" cols="30" rows="5" class="form-control"></textarea>
            </div>
        </form>
    </div>
    <div class="card-footer text-right">
        <button class="btn btn-success" type="submit" form="frm-registrar">Registrar</button>
    </div>
</div>
<?php $template->stop() ?>
<?php $template->expand('layouts/navless') ?>
