<?php $template->fill('content') ?>
<?php $template->insert('partials/alert') ?>

<div class="card">
    <div class="card-header">
        <div class="float-right">
            <a href="<?= url('aliados-domicilio/nuevo') ?>" class="btn btn-sm btn-primary" title="Registrar aliado">
                <i class="fas fa-plus"></i>
            </a>
        </div>
        <span class="lead">Aliados de domicilio</span>
        <span class="badge badge-primary badge-pill"><?= count($allies) ?></span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-sm m-0">
            <thead class="text-secondary small">
                <tr>
                    <th class="pl-3">NOMBRE</th>
                    <th>DIRECCIÓN</th>
                    <th>TRANSPORTADORAS</th>
                    <th>ESTADO</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($allies as $ally): ?>
                <tr>
                    <td class="pl-3"><?= htmlspecialchars($ally->nombre) ?></td>
                    <td>
                        <?= htmlspecialchars($ally->direccion) ?>, <?= htmlspecialchars($ally->ciudad) ?>, <?= htmlspecialchars($ally->estado) ?>
                        <small class="d-block text-muted">C.P. <?= htmlspecialchars($ally->postal) ?> · <?= htmlspecialchars($ally->pais) ?> · <?= htmlspecialchars((string) $ally->telefono) ?></small>
                    </td>
                    <td><?= htmlspecialchars((string) $ally->transportadoras_nombres) ?></td>
                    <td>
                        <span class="badge badge-<?= $ally->activo ? 'success' : 'secondary' ?>">
                            <?= $ally->activo ? 'Activo' : 'Inactivo' ?>
                        </span>
                    </td>
                    <td class="text-right pr-3 text-nowrap">
                        <a href="<?= url('aliados-domicilio/editar/'.$ally->id) ?>" class="btn btn-warning btn-sm" title="Editar">
                            <i class="fas fa-pencil-alt"></i>
                        </a>
                        <form action="<?= url('aliados-domicilio/eliminar/'.$ally->id) ?>" method="post" class="d-inline" onsubmit="return confirm('¿Eliminar este aliado de domicilio?')">
                            <button class="btn btn-danger btn-sm" title="Eliminar"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach ?>
                <?php if( !$allies ): ?>
                <tr><td colspan="5" class="text-center text-muted">Aún no hay aliados de domicilio registrados.</td></tr>
                <?php endif ?>
            </tbody>
        </table>
    </div>
</div>
<?php $template->stop() ?>
<?php $template->expand('layouts/main') ?>
