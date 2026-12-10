<?php $template->fill('content') ?>
<?php $template->insert('partials/alert') ?>
<?php $template->insert('partials/validation') ?>
<div class="card">
    <div class="card-header">
        <p class="m-0 lead">Editar tarea asignada</p>
    </div>
    <div class="card-body">
        <form action="<?= url('tareas/actualizar/'.$task->id) ?>" method="post">
            <div class="form-group">
                <label for="entrada">Número de entrada</label>
                <input id="entrada" type="text" class="form-control" value="<?= htmlspecialchars($entry->numero) ?>" readonly>
            </div>
            <div class="form-group">
                <label for="documentador">Documentador</label>
                <select id="documentador" name="documentador" class="form-control" required>
                    <option value="" disabled>
                        Seleccione un documentador activo...
                    </option>
                    <?php foreach($documenters as $user): ?>
                    <option value="<?= $user->id ?>" <?= (string) $task->usuario_id === (string) $user->id ? 'selected' : '' ?>>
                        <?= htmlspecialchars($user->nombre) ?>
                    </option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="form-group">
                <label for="descripcion">Necesidad / tarea</label>
                <input id="descripcion" name="descripcion" type="text" maxlength="255" class="form-control" value="<?= htmlspecialchars($task->descripcion) ?>" required>
            </div>
            <button class="btn btn-warning" type="submit">Guardar cambios</button>
            <a href="<?= url('tareas') ?>" class="btn btn-secondary">Cancelar</a>
        </form>
    </div>
</div>
<?php $template->stop() ?>
<?php $template->expand('layouts/main') ?>
