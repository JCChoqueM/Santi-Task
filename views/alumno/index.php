<?php include_once __DIR__ . '/../templates/header-panel.php' ?>

<div class="contenedor-md">
    <?php
    $tuteladosFiltro = null;
    $chipsEstado = [
        [
            'id' => 'pendientes',
            'label' => 'Por hacer',
            'desc' => 'Tareas con partes que todavía te falta marcar como hechas.',
        ],
        [
            'id' => 'devueltas',
            'label' => 'Por corregir',
            'desc' => 'Tareas en las que tu tutor pidió correcciones.',
        ],
        [
            'id' => 'enRevision',
            'label' => 'Esperando al tutor',
            'desc' => 'Tareas con partes que ya entregaste y están pendientes de revisión.',
        ],
        [
            'id' => 'completas',
            'label' => 'Completas',
            'desc' => 'Tareas con todas sus partes aprobadas por tu tutor.',
        ],
        [
            'id' => 'todas',
            'label' => 'Todas',
            'desc' => 'Muestra todas tus tareas asignadas.',
        ],
    ];
    include __DIR__ . '/../templates/filtros-tareas.php';
    ?>

    <div id="tareas" class="lista-tareas" aria-live="polite"></div>
</div>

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
$script = vite_script('src/js/alumno.js');
include_once __DIR__ . '/../templates/footer-panel.php';
