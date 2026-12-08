<?php
include_once __DIR__ . '/../templates/header-panel.php';
$materias = $materias ?? [];
$extras = array_values(array_filter($materias, fn($m) => (int) $m->es_base === 0));
$base = array_values(array_filter($materias, fn($m) => (int) $m->es_base === 1));
?>

<div class="contenedor-sm">
    <div class="card-form">
        <form id="form-tarea" class="formulario" novalidate>
            <div class="campo">
                <label for="titulo">Título</label>
                <input type="text" id="titulo" name="titulo" placeholder="Ej. Preparar el examen" required>
            </div>
            <?php if ($materias): ?>
                <div class="campo">
                    <label for="materia_id">Materia <span class="label-opc">(opcional)</span></label>
                    <?php if ($extras): ?>
                        <div id="materia-chips-rapidos" class="materia-chips-rapidos" role="group" aria-label="Mis materias extra">
                            <?php foreach ($extras as $m): ?>
                                <button
                                    type="button"
                                    class="materia-chip-btn"
                                    data-materia-id="<?= (int) $m->id ?>"
                                    data-color="<?= s($m->color) ?>"
                                    aria-pressed="false"
                                >
                                    <i class="materia-dot" aria-hidden="true"></i>
                                    <span><?= s($m->nombre) ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <select id="materia_id" name="materia_id">
                        <option value="">Sin materia (general)</option>
                        <?php if ($extras): ?>
                            <optgroup label="Mis materias extra">
                                <?php foreach ($extras as $m): ?>
                                    <option value="<?= (int) $m->id ?>"><?= s($m->nombre) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                        <?php if ($base): ?>
                            <optgroup label="Materias de Bolivia">
                                <?php foreach ($base as $m): ?>
                                    <option value="<?= (int) $m->id ?>"><?= s($m->nombre) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                    </select>
                </div>
            <?php endif; ?>
            <div class="campo">
                <label for="descripcion">Descripción</label>
                <textarea id="descripcion" name="descripcion" rows="3" placeholder="Notas (opcional)"></textarea>
            </div>
            <div class="campo">
                <label for="fecha_limite">Fecha límite</label>
                <input type="date" id="fecha_limite" name="fecha_limite">
            </div>
            <div class="campo">
                <label>Partes</label>
                <div id="partes"></div>
                <button type="button" class="btn-sec btn-sm" id="add-parte">+ Añadir parte</button>
                <small class="nota">Consejo: pulsa Enter dentro de una parte para añadir otra rápido.</small>
            </div>
            <div id="msg" class="alerta" hidden></div>
            <input type="submit" class="boton" value="Crear tarea">
        </form>
    </div>
</div>

<?php
$script = vite_script('src/js/personal-nueva.js');
include_once __DIR__ . '/../templates/footer-panel.php';
