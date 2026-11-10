<?php $template->fill('content') ?>
<?php $template->insert('partials/alert') ?>

<div class="card">
    <div class="card-header"><span class="lead">Cobertura por transportadora</span></div>
    <div class="card-body">
        <p>Sube el archivo completo de Paquetexpress en formato XLSX. Una carga correcta reemplaza toda su cobertura anterior; si el archivo tiene errores, se conserva la información vigente.</p>
        <?php if( count($transports) !== 1 ): ?>
        <div class="alert alert-warning">Debe existir exactamente una transportadora llamada Paquetexpress para cargar su cobertura.</div>
        <?php else: ?>
        <form action="<?= url('coberturas-transportadoras/guardar') ?>" method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label for="coverage_file">Archivo completo de Paquetexpress</label>
                <input type="file" id="coverage_file" name="archivo" accept=".xlsx" class="form-control-file" required>
                <small class="form-text text-muted">Máximo 16 MB; límite configurado en el servidor: <?= htmlspecialchars(ini_get('upload_max_filesize')) ?>. La hoja debe llamarse COBERTURA COMERCIAL y conservar sus columnas originales.</small>
            </div>
            <button type="submit" class="btn btn-primary" onclick="return confirm('La carga reemplazará la cobertura vigente de Paquetexpress. ¿Continuar?')">Actualizar cobertura</button>
        </form>
        <?php endif ?>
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
<?php $template->stop() ?>
<?php $template->expand('layouts/main') ?>
