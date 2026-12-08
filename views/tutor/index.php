<?php include_once __DIR__ . '/../templates/header-panel.php' ?>

<div class="contenedor-md">
    <?php
    $tuteladosFiltro = $tutelados;
    $chipsEstado = [
        [
            'id' => 'porRevisar',
            'label' => 'Por revisar',
            'desc' => 'Tu turno: el tutelado ya marcó partes como hechas y esperan tu revisión.',
        ],
        [
            'id' => 'pendientes',
            'label' => 'Sin entregar',
            'desc' => 'Turno del tutelado: tareas con partes que aún no ha marcado como hechas.',
        ],
        [
            'id' => 'devueltas',
            'label' => 'Devueltas',
            'desc' => 'Tareas con partes que devolviste con correcciones y esperan reenvío.',
        ],
        [
            'id' => 'completas',
            'label' => 'Completas',
            'desc' => 'Todas las partes de la tarea han sido aprobadas.',
        ],
        [
            'id' => 'todas',
            'label' => 'Todas',
            'desc' => 'Muestra todas las tareas asignadas sin filtrar por estado.',
        ],
    ];
    include __DIR__ . '/../templates/filtros-tareas.php';
    ?>

    <div id="tareas" class="lista-tareas" aria-live="polite"></div>
</div>

<!-- Editar tarea -->
<dialog id="dlg-editar" class="modal-dialogo">
    <div class="modal-cab">
        <h3>Editar tarea</h3>
        <button type="button" class="btn-cerrar-modal" data-act="cerrar" aria-label="Cerrar">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>
        </button>
    </div>
    <form id="form-editar" method="dialog" class="formulario">
        <input type="hidden" name="url">
        <div class="campo"><label for="ed-titulo">Título</label><input id="ed-titulo" type="text" name="titulo" required></div>
        <div class="campo">
            <label for="ed-materia">Materia</label>
            <select id="ed-materia" name="materia_id">
                <option value="">Sin materia (general)</option>
                <?php foreach ($todasMaterias ?? [] as $m): ?>
                    <option value="<?= (int) $m->id ?>"><?= s($m->nombre) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="campo"><label for="ed-desc">Descripción</label><textarea id="ed-desc" name="descripcion" rows="3"></textarea></div>
        <div class="campo"><label for="ed-fecha">Fecha límite</label><input id="ed-fecha" type="date" name="fecha_limite"></div>
        <div class="campo">
            <label>Partes</label>
            <div id="editar-partes"></div>
            <button type="button" class="btn-sec btn-sm" data-act="add-parte-edit">+ Añadir parte</button>
        </div>
        <div class="acciones-modal">
            <button type="button" class="btn-sec" data-act="cerrar">Cancelar</button>
            <button type="submit" class="btn-prim">Guardar cambios</button>
        </div>
    </form>
</dialog>

<!-- Duplicar tarea -->
<dialog id="dlg-duplicar" class="modal-dialogo">
    <div class="modal-cab">
        <h3>Duplicar tarea</h3>
        <button type="button" class="btn-cerrar-modal" data-act="cerrar" aria-label="Cerrar">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>
        </button>
    </div>
    <form id="form-duplicar" method="dialog" class="formulario">
        <input type="hidden" name="url">
        <p class="modal-nota">Elige a qué tutelados se les copiará esta tarea:</p>
        <div class="lista-checks">
            <?php foreach ($tutelados as $al): ?>
                <label class="check">
                    <input type="checkbox" name="destinos[]" value="<?= (int) $al->id ?>">
                    <span><?= s($al->nombre) ?> <small>(<?= s($al->alias) ?>)<?= $al->curso ? ' · ' . s($al->curso) : '' ?></small></span>
                </label>
            <?php endforeach; ?>
        </div>
        <div class="acciones-modal">
            <button type="button" class="btn-sec" data-act="cerrar">Cancelar</button>
            <button type="submit" class="btn-prim">Duplicar</button>
        </div>
    </form>
</dialog>

<!-- Historial -->
<dialog id="dlg-historial" class="modal-dialogo">
    <div class="modal-cab">
        <h3>Historial de actividad</h3>
        <button type="button" class="btn-cerrar-modal" data-act="cerrar" aria-label="Cerrar">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>
        </button>
    </div>
    <ul id="lista-historial" class="historial"></ul>
    <div class="acciones-modal">
        <button type="button" class="btn-sec" data-act="cerrar">Cerrar</button>
    </div>
</dialog>

<?php
$script = vite_script('src/js/tutor.js');
include_once __DIR__ . '/../templates/footer-panel.php';
