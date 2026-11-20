<fieldset id="address_ally" <?= $is_ally_coverage ? '' : 'style="display:none" disabled' ?>>
    <div class="form-group">
        <label for="ally_search">Buscar aliado por nombre o ciudad</label>
        <input type="search" id="ally_search" class="form-control" autocomplete="off"
               placeholder="Escribe el nombre o la ciudad del aliado" aria-describedby="ally_search_help">
        <small id="ally_search_help" class="form-text text-muted">Selecciona un aliado de los resultados.</small>
    </div>
    <div class="form-group">
        <label for="ally_id">Aliados disponibles</label>
        <select name="aliado_domicilio" id="ally_id" class="form-control" size="5" aria-describedby="ally_search_help ally_no_results">
            <option value="" <?= !$selected_ally_id ? 'selected' : '' ?>>Selecciona un aliado</option>
            <?php foreach($allies as $ally): ?>
            <?php $selected = (int) $ally->id === (int) $selected_ally_id ? 'selected' : '' ?>
            <option value="<?= (int) $ally->id ?>" <?= $selected ?>
                    data-name="<?= htmlspecialchars($ally->nombre, ENT_QUOTES, 'UTF-8') ?>"
                    data-address="<?= htmlspecialchars($ally->direccion, ENT_QUOTES, 'UTF-8') ?>"
                    data-postal="<?= htmlspecialchars((string) $ally->postal, ENT_QUOTES, 'UTF-8') ?>"
                    data-city="<?= htmlspecialchars($ally->ciudad, ENT_QUOTES, 'UTF-8') ?>"
                    data-state="<?= htmlspecialchars($ally->estado, ENT_QUOTES, 'UTF-8') ?>"
                    data-country="<?= htmlspecialchars($ally->pais, ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($ally->nombre, ENT_QUOTES, 'UTF-8') ?> — <?= htmlspecialchars($ally->ciudad, ENT_QUOTES, 'UTF-8') ?><?= !$ally->activo ? ' (Inactivo)' : '' ?>
            </option>
            <?php endforeach ?>
        </select>
        <small id="ally_no_results" class="form-text text-muted" role="status" <?= $allies ? 'hidden' : '' ?>>
            <?= $allies ? 'No hay aliados que coincidan con la búsqueda.' : 'No hay aliados activos con transportadoras asignadas.' ?>
        </small>
    </div>
    <div class="form-row">
        <div class="col-sm-12 form-group">
            <label for="ally_address">Dirección</label>
            <input id="ally_address" type="text" class="form-control" readonly>
        </div>
        <div class="col-sm form-group">
            <label for="ally_postal">Código postal</label>
            <input id="ally_postal" type="text" class="form-control" readonly>
        </div>
        <div class="col-sm form-group">
            <label for="ally_city">Ciudad</label>
            <input id="ally_city" type="text" class="form-control" readonly>
        </div>
        <div class="col-sm form-group">
            <label for="ally_state">Estado</label>
            <input id="ally_state" type="text" class="form-control" readonly>
        </div>
        <div class="col-sm form-group">
            <label for="ally_country">País</label>
            <input id="ally_country" type="text" class="form-control" readonly>
        </div>
    </div>
</fieldset>
