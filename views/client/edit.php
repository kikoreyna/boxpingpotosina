<?php $template->fill('content') ?>
<?php $template->insert('partials/validation') ?>
<?php $template->insert('partials/alert') ?>
<div class="card">
    <div class="card-header">
        <p class="m-0 lead">Editar cliente</p>
    </div>
    <div class="card-body">
        <form action="<?= url('clientes/actualizar/'.$cliente->id) ?>" method="post">
            <div class="row">
                <div class="col-sm col-md-8">
                    <div class="form-group">
                        <label for="">Nombre</label>
                        <input type="text" class="form-control" name="nombre" value="<?= $cliente->nombre ?>" required>
                    </div>            
                </div>
                <div class="col-sm">
                    <div class="form-group">
                        <label for="">Alias</label>
                        <input type="text" class="form-control" name="alias" value="<?= $cliente->alias ?>" required>
                        <p class="m-0 small text-muted">Debe ser único.</p>
                    </div>           
                </div>
                <div class="col-sm col-md-6">
                    <div class="form-group">
                        <label for="">Teléfono</label>
                        <input type="text" class="form-control" name="telefono" value="<?= $cliente->telefono ?>" required>
                    </div>            
                </div>
                <div class="col-sm col-md-6">
                    <div class="form-group">
                        <label for="">Correo electrónico</label>
                        <input type="email" class="form-control" name="correo" value="<?= $cliente->correo ?>">
                    </div>
                </div>
                <div class="col-sm col-md-12">
                    <div class="form-group">
                        <label for="">Direccion</label>
                        <input type="text" class="form-control" name="direccion" value="<?= $cliente->direccion ?>">
                    </div>
                </div>
                <div class="col-sm">
                    <div class="form-group">
                        <label for="">Ciudad</label>
                        <input type="text" class="form-control" name="ciudad" value="<?= $cliente->ciudad ?>" required>
                    </div>
                </div>
                <div class="col-sm">
                    <div class="form-group">
                        <label for="">Estado</label>
                        <input type="text" class="form-control" name="estado" value="<?= $cliente->estado ?>" required>
                    </div>         
                </div>
                <div class="col-sm">
                    <div class="form-group">
                        <label for="">Pais</label>
                        <input type="text" class="form-control" name="pais" value="<?= $cliente->pais ?>" required>
                    </div>         
                </div>
            </div>
            <div class="form-group">
                <label for="">Notas</label>
                <textarea name="notas" rows="5" class="form-control"><?= $cliente->notas ?></textarea>
            </div>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" id="captura_rapida" name="captura_rapida" value="1" <?= !empty($cliente->captura_rapida) ? 'checked' : '' ?>>
                <label class="form-check-label" for="captura_rapida">Permitir escaneo rápido de cajas en consolidados</label>
            </div>
            <fieldset class="border rounded p-3 mb-3">
                <legend class="h6 px-1">Medidas visibles en el portal del cliente</legend>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="ver_medidas_bodega_usa" name="ver_medidas_bodega_usa" value="1" <?= !empty($cliente->ver_medidas_bodega_usa) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="ver_medidas_bodega_usa">Mostrar peso y medidas de Bodega USA</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="ver_medidas_bodega_mex" name="ver_medidas_bodega_mex" value="1" <?= !empty($cliente->ver_medidas_bodega_mex) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="ver_medidas_bodega_mex">Mostrar peso y medidas de Bodega México (entrada y salida)</label>
                </div>
                <small class="form-text text-muted">Las opciones desmarcadas ocultan estas medidas a los usuarios del portal de este cliente.</small>
            </fieldset>
            <button class="btn btn-warning" type="submit">Actualizar cliente</button>
            <a href="<?= url('clientes/mostrar/'.$cliente->id) ?>" class="btn btn-secondary">Regresar</a>
        </form>
    </div>
</div>
<?php $template->stop() ?>
<?php $template->expand('layouts/main') ?>