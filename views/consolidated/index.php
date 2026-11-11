<?php $template->fill('content') ?>
<?php $template->insert('partials/alert') ?>

<div class="form-row">
    <div class="col-sm mb-3">
        <div class="card">
            <div class="card-header">
                <div class='float-right'>
                    <a href="<?= url('consolidados/crear') ?>" class="btn btn-sm btn-primary" data-toggle="tooltip" data-placement="left" title="Nuevo consolidado">
                        <i class="fas fa-plus"></i>
                    </a>
                </div>
                <p class="lead m-0">
                    <span>Consolidados</span>
                    <span class="badge badge-primary badge-pill"><?= $pagination['total'] ?></span>
                </p>
            </div>
            
            <?php if( $consolidated ): ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover m-0">
                        <thead class="text-secondary small">
                            <tr class="">
                                <th class="border-0 pl-3">NÚMERO</th>
                                <th class="border-0">CLIENTE</th>
                                <th class="border-0">PALETS</th>
                                <th class="border-0">ENTRADAS</th>
                                <th class="border-0">EN BODEGA USA</th>
                                <th class="border-0">EN BODEGA MEX</th>
                                <th class="border-0">REEMPACADOS</th>
                                <th class="border-0">PENDIENTES</th>
                                <?php if( is_super_admin() ): ?><th class="border-0" title="Verificadas con salida y sin rastreo">SIN RASTREO</th><?php endif ?>
                                <th class="border-0 d-none">SALIDA</th>
                                
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($consolidated as $cs): ?>
                            <tr>
                                <td class="pl-3">
                                    <?php $alias_numero = $cs->cliente_alias ? stick($cs->cliente_alias, $cs->numero) : $cs->numero ?>
                                    <a href="<?= url('consolidados/mostrar/'.$cs->id) ?>"><?= $alias_numero ?></a>
                                </td>
                                <td>
                                    <a href="<?= url('clientes/mostrar/'.$cs->cliente_id) ?>"><?= $cs->cliente_nombre ?></a>
                                </td>
                                <td><?= $cs->palets ?></td>
                                <td><?= $cs->entries_count ?></td>
                                <td><?= $cs->entries_warehouse_usa ?></td>
                                <td><?= $cs->entries_warehouse_mex ?></td>
                                <td><?= $cs->entries_repackaged ?></td>
                                <td>
                                    <?php if( is_super_admin() && $cs->pendientes ): ?>
                                    <a href="<?= url('consolidados/mostrar/'.$cs->id) ?>?verificacion=1"><?= $cs->pendientes ?></a>
                                    <?php else: ?><?= $cs->pendientes ?><?php endif ?>
                                </td>
                                <?php if( is_super_admin() ): ?>
                                <td>
                                    <?php if( $cs->sin_salida ): ?>
                                    <a href="<?= url('consolidados/mostrar/'.$cs->id) ?>?sin_salida=1"><?= $cs->sin_salida ?></a>
                                    <?php else: ?>0<?php endif ?>
                                </td>
                                <?php endif ?>
                                <td class="d-none"><?= $cs->salida ?? '' ?></td>
                            </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            <?php endif ?>
            <?php if( $pagination['total'] ): ?>
            <div class="card-footer d-flex flex-wrap justify-content-between align-items-center">
                <span class="small text-muted">Mostrando <?= ($pagination['page'] - 1) * $pagination['perPage'] + 1 ?>–<?= min($pagination['page'] * $pagination['perPage'], $pagination['total']) ?> de <?= $pagination['total'] ?> · Página <?= $pagination['page'] ?> de <?= $pagination['pages'] ?></span>
                <?php if( $pagination['pages'] > 1 ): ?>
                <?php $pageFilters = ['cliente' => $filters['client'] ?? 'todos', 'desde' => $filters['from'], 'hasta' => $filters['to'], 'estatus' => $filters['status']] ?>
                <nav aria-label="Paginación de consolidados">
                    <ul class="pagination pagination-sm mb-0">
                        <?php if( $pagination['page'] > 1 ): ?>
                        <li class="page-item"><a class="page-link" href="<?= htmlspecialchars(url('consolidados').'?'.http_build_query(array_merge($pageFilters, ['pagina' => $pagination['page'] - 1]))) ?>">Anterior</a></li>
                        <?php endif ?>
                        <?php for( $p = max(1, $pagination['page'] - 2); $p <= min($pagination['pages'], $pagination['page'] + 2); $p++ ): ?>
                        <li class="page-item <?= $p === $pagination['page'] ? 'active' : '' ?>"><a class="page-link" <?= $p === $pagination['page'] ? 'aria-current="page"' : '' ?> href="<?= htmlspecialchars(url('consolidados').'?'.http_build_query(array_merge($pageFilters, ['pagina' => $p]))) ?>"><?= $p ?></a></li>
                        <?php endfor ?>
                        <?php if( $pagination['page'] < $pagination['pages'] ): ?>
                        <li class="page-item"><a class="page-link" href="<?= htmlspecialchars(url('consolidados').'?'.http_build_query(array_merge($pageFilters, ['pagina' => $pagination['page'] + 1]))) ?>">Siguiente</a></li>
                        <?php endif ?>
                    </ul>
                </nav>
                <?php endif ?>
            </div>
            <?php endif ?>
        </div>
    </div>

    <div class="col-sm col-sm-2">
        <?php $template->insert('consolidated/index_filters', compact('inputs', 'filters')) ?>
    </div>
</div>
<?php $template->stop() ?>
<?php $template->expand('layouts/main') ?>