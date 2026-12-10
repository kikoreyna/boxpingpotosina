<div class="card mb-3 <?= $tasks ? 'border-warning' : '' ?>">
    <div class="card-header d-flex justify-content-between align-items-center py-2">
        <span class="font-weight-bold">Mis entradas pendientes de revisión <span class="badge badge-warning badge-pill"><?= count($tasks) ?></span></span>
        <a href="<?= url('tareas') ?>" class="btn btn-sm btn-outline-secondary">Ver tareas</a>
    </div>
    <?php if( $tasks ): ?>
    <div class="table-responsive" style="max-height: 240px; overflow-y: auto;">
        <table class="table table-sm table-hover mb-0">
            <tbody>
                <?php foreach($tasks as $task): ?>
                <tr class="<?= !empty($task->atrasada) ? 'table-danger' : '' ?>">
                    <td class="pl-3"><a href="<?= url('entradas/mostrar/'.$task->entrada_id) ?>"><?= htmlspecialchars($task->entrada_numero) ?></a></td>
                    <td><?= htmlspecialchars($task->descripcion) ?></td>
                    <td class="small <?= !empty($task->atrasada) ? 'text-danger font-weight-bold' : 'text-muted' ?>">
                        <?= !empty($task->atrasada) ? 'Más de 3 días pendiente. ' : '' ?>
                        Asignada <?= htmlspecialchars($task->created_at) ?> por <?= htmlspecialchars($task->asignado_por_nombre) ?>
                    </td>
                    <td class="text-right pr-3">
                        <form action="<?= url('tareas/completar/'.$task->id) ?>" method="post" class="d-inline">
                            <button type="submit" class="btn btn-sm btn-success" title="Marcar como completada"><i class="fas fa-check"></i></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="card-body text-muted small py-2">No tienes entradas pendientes.</div>
    <?php endif ?>
</div>
