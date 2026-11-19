<?php $template->fill('content') ?>
<div class="card mb-3">
    <div class="card-header"><span class="lead">Consulta de cobertura</span></div>
    <div class="card-body">
        <p class="small text-muted">Consulta por código postal sin abrir una entrada.</p>
        <form action="<?= url('consulta-cobertura') ?>" method="get">
            <div class="form-row align-items-end">
                <div class="form-group col-sm-6 col-lg-3 mb-sm-0">
                    <label for="coverage_postal" class="small mb-1">Código postal</label>
                    <input id="coverage_postal" name="postal" type="text" inputmode="numeric" pattern="[0-9]{5}" maxlength="5" class="form-control form-control-sm" value="<?= htmlspecialchars($postal) ?>" required>
                </div>
                <div class="col-sm-auto">
                    <button class="btn btn-primary btn-sm" type="submit">Consultar</button>
                </div>
            </div>
        </form>
    </div>
</div>
<?php if( $submitted ): ?>
<div class="card">
    <div class="card-header"><span class="lead">Resultados<?= !$coverageError ? ' para C.P. '.htmlspecialchars(trim($postal)) : '' ?></span></div>
    <div class="card-body">
        <?php $template->insert('partials/coverage_results', compact('coverageError', 'coverageLoads', 'coverageResults', 'coverageDisplayConfigurations')) ?>
    </div>
</div>
<?php endif ?>
<?php $template->stop() ?>
<?php $template->expand('layouts/main') ?>
